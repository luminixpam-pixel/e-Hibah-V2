<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Helpers\ParseJumlah;
use App\Models\ActivityLog;
use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\MonevFinding;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Skema;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProposalController extends Controller
{
    /**
     * Nama anggota yang dibuang resolveAnggota() karena ternyata ketua
     * proposal (B8): ketua tidak boleh tercatat sebagai anggota tim
     * proposalnya sendiri. Diisi ulang setiap kali resolveAnggota()
     * dipanggil; dibaca store()/update() untuk memberi tahu pengguna
     * lewat pesan flash, agar pembuangan itu tidak lagi diam-diam.
     *
     * @var array<int, string>
     */
    private array $anggotaKetuaDibuang = [];

    /**
     * Helper internal untuk mencatat log aktivitas pengguna
     */
    private function logActivity($activity)
    {
        ActivityLog::create([
            'user_id' => auth()->user()->id,
            'activity' => $activity,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Periode hibah yang sedang berjalan (dipakai mengisi proposals.periode_id).
     *
     * Bila ada beberapa periode aktif yang tumpang tindih, pilih secara
     * deterministik: start_date terbaru dulu, lalu end_date terbaru, lalu
     * id terbesar sebagai penentu akhir. Tanpa orderBy eksplisit, periode
     * yang terpilih bergantung pada urutan baris di database (tidak tentu).
     */
    private function activePeriod(): ?HibahPeriod
    {
        return HibahPeriod::whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->orderByDesc('start_date')
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Status proposal yang masih boleh diubah lewat form edit
     * (edit/update). Proposal yang sudah Dikirim dan seterusnya
     * tidak boleh lagi diubah isinya — sebelumnya update() menerima
     * PUT untuk status apa pun selama pengirimnya pemilik, sehingga
     * isi proposal yang sedang diverifikasi/direview bisa diubah
     * diam-diam tanpa mengubah statusnya.
     */
    private const STATUS_DAPAT_DIEDIT = ['Draft', 'Revisi Verifikasi Fakultas', 'Direvisi'];

    /**
     * Aturan akses baca proposal (A1): ketua pengusul, anggota tim
     * (status keanggotaan Menunggu/Diterima — yang Ditolak sudah
     * bukan anggota lagi, selaras dengan ProposalMemberController@show),
     * reviewer yang ditugaskan pada proposal itu, dan staf
     * (lppm, dekan, kepala_lppm, admin). Selain itu 403.
     * Dipakai download(), preview(), tinjau(), dan downloadReviewPdf().
     * Batch 3: peran verifikator dihapus — Dekan menggantikannya
     * sebagai pemeriksa fakultas.
     */
    private function dapatMengaksesProposal(Proposal $proposal, User $user): bool
    {
        if (in_array($user->role, ['admin', 'lppm', 'kepala_lppm'], true)) {
            return true;
        }

        // Dekan hanya boleh mengakses proposal dari fakultasnya
        // sendiri (perbaikan uji manual menyeluruh 8 Des 2026,
        // butir 5: sebelumnya SEMUA dekan lolos di sini, sehingga
        // Dekan Sekolah Pascasarjana bisa membuka tinjau proposal
        // FTI — bocor baca lintas fakultas). Dekan tanpa
        // fakultas_id tidak punya cakupan (seperti
        // VerificationController@store). Bila fakultasnya tidak
        // cocok, lanjut ke cek pemilik/anggota/reviewer di bawah —
        // Dekan yang menjadi anggota tim proposal itu tetap boleh
        // membukanya sebagai anggota.
        if ($user->role === 'dekan' && $user->fakultas_id
            && (int) $proposal->fakultas_prodi === (int) $user->fakultas_id) {
            return true;
        }

        if ((int) $proposal->user_id === (int) $user->id) {
            return true;
        }

        if ($proposal->members()->where('user_id', $user->id)->whereIn('status_konfirmasi', ['Menunggu', 'Diterima'])->exists()) {
            return true;
        }

        return $proposal->reviewers()->where('proposal_reviewers.reviewer_id', $user->id)->exists();
    }

    /**
     * Role staf untuk halaman daftar monitoring (keputusan audit #10):
     * admin, lppm, dekan, dan kepala_lppm melihat semua
     * proposal di halaman tersebut. Batch 3: verifikator dihapus.
     */
    private const ROLE_STAF_MONITORING = ['admin', 'lppm', 'dekan', 'kepala_lppm'];

    /**
     * Batasi query daftar monitoring menurut role (keputusan audit #10).
     * Staf (ROLE_STAF_MONITORING) melihat semua proposal; pengaju
     * hanya proposalnya sendiri — sebagai ketua, atau sebagai anggota
     * tim yang undangannya sudah Diterima (16 Des 2026: undangan
     * yang masih Menunggu tidak boleh membuat proposal muncul di
     * daftar penerima undangan; proposal itu hanya tampil di
     * "Proposal yang Saya Ikuti" untuk dijawab undangannya);
     * reviewer hanya proposal yang ditugaskan kepadanya, ATAU yang
     * diikutinya sebagai anggota tim (Diterima) — keanggotaan dicek
     * lewat proposal_members,
     * bukan lewat role (T3 uji manual regresi #12). Halaman yang murni
     * antrean kerja staf (perluDireview, proposalSedangDireview,
     * daftarReview) tidak memakai helper ini — pengaju ditolak 403
     * di sana.
     */
    private function batasiDaftarMonitoring($query)
    {
        $user = auth()->user();

        if (in_array($user->role, self::ROLE_STAF_MONITORING, true)) {
            // Dekan hanya fakultasnya sendiri, sama seperti
            // dashboard dan Daftar Proposal-nya (16 Des 2026):
            // tanpa batas ini halaman Disetujui menampilkan semua
            // fakultas padahal kartu dashboard menghitung 8.
            if ($user->role === 'dekan' && $user->fakultas_id) {
                return $query->where('fakultas_prodi', $user->fakultas_id);
            }

            return $query;
        }

        if ($user->role === 'pengaju') {
            return $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('members', function ($m) use ($user) {
                        $m->where('user_id', $user->id)
                            ->where('status_konfirmasi', 'Diterima');
                    });
            });
        }

        return $query->where(function ($q) use ($user) {
            $q->whereHas('reviewers', function ($r) use ($user) {
                $r->where('proposal_reviewers.reviewer_id', $user->id);
            })->orWhereHas('members', function ($m) use ($user) {
                $m->where('user_id', $user->id)
                    ->where('status_konfirmasi', 'Diterima');
            });
        });
    }

    /**
     * Tahun filter yang aman untuk index()/dikirim(): hanya angka
     * 4 digit yang masuk akal; nilai lain kembali ke tahun berjalan.
     */
    private function tahunFilter(Request $request): int
    {
        $tahun = (int) $request->get('tahun', date('Y'));

        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        return $tahun;
    }

    /**
     * Nomor pengajuan sementara: EH-TAHUN-ID (berurutan dari ID proposal).
     *
     * TODO: Format resmi nomor pengajuan menunggu konfirmasi LPPM.
     * Jangan menganggap format ini final.
     */
    private function generateNoPengajuan(Proposal $proposal): string
    {
        return sprintf('EH-%d-%04d', $proposal->created_at->year, $proposal->id);
    }

    /**
     * Pesan validasi Bahasa Indonesia untuk alur pengajuan/edit proposal
     * (store + update). Locale aplikasi masih 'en' dan tidak ada
     * lang/id/validation.php, jadi pesan kustom ini yang dipakai —
     * selaras dengan pesan kustom di assignReviewer().
     * Aturan validasi tidak diubah, hanya bahasanya.
     *
     * @return array<string, string>
     */
    private function pesanValidasiPengajuan(): array
    {
        return [
            'judul.required' => 'Judul proposal wajib diisi.',
            'judul.string' => 'Judul proposal harus berupa teks.',
            'judul.max' => 'Judul proposal maksimal 255 karakter.',
            'nama_ketua.required' => 'Nama ketua wajib diisi.',
            'nama_ketua.string' => 'Nama ketua harus berupa teks.',
            'nama_ketua.max' => 'Nama ketua maksimal 255 karakter.',
            'target_luaran.required' => 'Target luaran wajib dipilih sebelum mengirim pengajuan.',
            'target_luaran.string' => 'Target luaran harus berupa teks.',
            'target_luaran.max' => 'Target luaran maksimal 255 karakter.',
            'target_luaran.in' => 'Target luaran yang dipilih tidak valid.',
            'fakultas_prodi.required' => 'Fakultas/program studi wajib dipilih.',
            'fakultas_prodi.exists' => 'Fakultas/program studi yang dipilih tidak valid.',
            'skema_id.required' => 'Skema hibah wajib dipilih.',
            'skema_id.exists' => 'Skema hibah yang dipilih tidak valid.',
            'file.required' => 'File proposal wajib diunggah.',
            'file.file' => 'File proposal harus berupa berkas.',
            'file.mimes' => 'File proposal harus berformat PDF, DOC, atau DOCX.',
            'file.extensions' => 'File proposal harus berformat PDF, DOC, atau DOCX.',
            'file.max' => 'Ukuran file proposal maksimal 8 MB.',
            'rab.required' => 'RAB wajib diisi minimal satu komponen.',
            'rab.array' => 'RAB harus berupa daftar komponen.',
            'rab.min' => 'Isi minimal satu komponen RAB.',
            'rab.*.nama_komponen.required' => 'Nama komponen RAB wajib diisi.',
            'rab.*.nama_komponen.string' => 'Nama komponen RAB harus berupa teks.',
            'rab.*.nama_komponen.max' => 'Nama komponen RAB maksimal 255 karakter.',
            'rab.*.jumlah.required' => 'Jumlah RAB wajib diisi.',
            'rab.*.jumlah.numeric' => 'Jumlah RAB harus berupa angka.',
            'rab.*.jumlah.min' => 'Jumlah RAB tidak boleh kurang dari 0.',
            'rab.*.satuan.string' => 'Satuan RAB harus berupa teks.',
            'rab.*.satuan.max' => 'Satuan RAB maksimal 50 karakter.',
            'rab.*.satuan.in' => 'Satuan RAB harus dipilih dari daftar yang tersedia.',
            'rab.*.volume.numeric' => 'Volume RAB harus berupa angka.',
            'rab.*.volume.min' => 'Volume RAB tidak boleh kurang dari 0.',
            'rab.*.harga_satuan.numeric' => 'Harga satuan RAB harus berupa angka.',
            'rab.*.harga_satuan.min' => 'Harga satuan RAB tidak boleh kurang dari 0.',
            'rab.*.keterangan.string' => 'Keterangan RAB harus berupa teks.',
            'rab.*.keterangan.max' => 'Keterangan RAB maksimal 500 karakter.',
            // Field pengajuan PkM (Tier 2, Tugas C): wajib saat submit
            // track PkM, boleh kosong saat draft.
            'jalur_koordinasi.required' => 'Jalur koordinasi wajib dipilih untuk proposal PkM.',
            'jalur_koordinasi.in' => 'Jalur koordinasi yang dipilih tidak valid.',
            'mitra_nama.required' => 'Nama mitra wajib diisi untuk proposal PkM.',
            'mitra_nama.string' => 'Nama mitra harus berupa teks.',
            'mitra_nama.max' => 'Nama mitra maksimal 255 karakter.',
            'mitra_kontribusi.required' => 'Kontribusi mitra wajib diisi untuk proposal PkM.',
            'mitra_kontribusi.string' => 'Kontribusi mitra harus berupa teks.',
            'surat_mitra.required' => 'Surat kesediaan mitra wajib diunggah untuk proposal PkM.',
            'surat_mitra.file' => 'Surat kesediaan mitra harus berupa berkas.',
            'surat_mitra.mimes' => 'Surat kesediaan mitra harus berformat PDF, DOC, atau DOCX.',
            'surat_mitra.extensions' => 'Surat kesediaan mitra harus berformat PDF, DOC, atau DOCX.',
            'surat_mitra.max' => 'Ukuran surat kesediaan mitra maksimal 8 MB.',
            'sdg.required' => 'SDG wajib diisi untuk proposal PkM.',
            'sdg.string' => 'SDG harus berupa teks.',
            'sdg.max' => 'SDG maksimal 255 karakter.',
            'sdg_target.required' => 'Target SDG wajib diisi untuk proposal PkM.',
            'sdg_target.string' => 'Target SDG harus berupa teks.',
            'sdg_target.max' => 'Target SDG maksimal 500 karakter.',
            'tema_unggulan.required' => 'Tema unggulan roadmap wajib dipilih untuk proposal PkM.',
            'tema_unggulan.in' => 'Tema unggulan yang dipilih tidak valid.',
            'mahasiswa_jumlah.required' => 'Jumlah mahasiswa wajib diisi untuk proposal PkM.',
            'mahasiswa_jumlah.integer' => 'Jumlah mahasiswa harus berupa bilangan bulat.',
            'mahasiswa_jumlah.min' => 'Jumlah mahasiswa minimal 1 orang untuk proposal PkM.',
            'mahasiswa_peran.required' => 'Peran mahasiswa wajib diisi untuk proposal PkM.',
            'mahasiswa_peran.string' => 'Peran mahasiswa harus berupa teks.',
        ];
    }

    /**
     * Buang baris RAB yang sepenuhnya kosong (nama, jumlah, satuan,
     * volume, harga satuan, dan keterangan semuanya kosong) sebelum
     * validasi (bug #7). Baris seperti itu muncul dari klik "Tambah
     * Komponen" yang belum diisi; sebelumnya baris itu ikut
     * divalidasi sehingga submit gagal dengan "Nama komponen RAB
     * wajib diisi." / "Jumlah RAB wajib diisi.". Baris yang terisi
     * sebagian tetap dipertahankan agar divalidasi normal.
     */
    private function saringBarisRabKosong(Request $request): void
    {
        $rab = (array) $request->input('rab', []);

        $bersih = array_values(array_filter($rab, function ($item) {
            $item = is_array($item) ? $item : [];

            return trim((string) ($item['nama_komponen'] ?? '')) !== ''
                || trim((string) ($item['jumlah'] ?? '')) !== ''
                || trim((string) ($item['satuan'] ?? '')) !== ''
                || trim((string) ($item['volume'] ?? '')) !== ''
                || trim((string) ($item['harga_satuan'] ?? '')) !== ''
                || trim((string) ($item['keterangan'] ?? '')) !== '';
        }));

        $request->merge(['rab' => $bersih]);
    }

    /**
     * Normalisasi jumlah RAB sebelum validasi (keputusan audit #15).
     * Nilai yang bisa dipahami ParseJumlah (notasi ilmiah, format
     * Indonesia '1.000.000', awalan 'Rp') diubah menjadi angka biasa
     * agar lolos aturan numeric|min:0; nilai yang tidak bisa dipahami
     * ('1,5 juta', 'satu juta') dibiarkan apa adanya supaya validasi
     * menolaknya dengan 'Jumlah RAB harus berupa angka.'. Volume dan
     * harga satuan dinormalisasi dengan cara yang sama (Batch 2 C1).
     * Dipanggil di store()/update() tepat setelah
     * saringBarisRabKosong() dan sebelum validate(), sehingga total
     * RAB, plafon, dan item yang disimpan semuanya memakai nilai
     * yang sama.
     */
    private function normalisasiJumlahRab(Request $request): void
    {
        $rab = (array) $request->input('rab', []);

        foreach ($rab as $i => $item) {
            if (! is_array($item)) {
                continue;
            }
            foreach (['jumlah', 'volume', 'harga_satuan'] as $field) {
                if (! array_key_exists($field, $item)) {
                    continue;
                }
                $parsed = ParseJumlah::parse($item[$field]);
                if ($parsed !== null) {
                    $rab[$i][$field] = $parsed;
                }
            }
        }

        $request->merge(['rab' => $rab]);
    }

    /**
     * Jumlah rupiah bulat satu baris RAB (Batch 2 C1). Bila volume
     * DAN harga satuan keduanya terisi angka >= 0, jumlah dihitung
     * sebagai volume x harga satuan (dibulatkan ke rupiah); bila
     * salah satunya tidak ada atau tidak valid, pakai nilai
     * `jumlah` apa adanya (kompatibel dengan baris RAB lama dan
     * tes yang sudah ada).
     *
     * @param  array{nama_komponen?: string, jumlah?: mixed, volume?: mixed, harga_satuan?: mixed}  $item
     */
    private function jumlahRabItemTerhitung(array $item): float
    {
        $volume = ParseJumlah::parse($item['volume'] ?? null);
        $hargaSatuan = ParseJumlah::parse($item['harga_satuan'] ?? null);

        if ($volume !== null && $hargaSatuan !== null && $volume >= 0 && $hargaSatuan >= 0) {
            return (float) round($volume * $hargaSatuan);
        }

        return ParseJumlah::parse($item['jumlah'] ?? 0) ?? 0;
    }

    /**
     * Isi `jumlah` dari volume x harga satuan sebelum validasi
     * (Batch 2 C1). Baris yang volume dan harga satuannya keduanya
     * terisi angka >= 0 mendapat jumlah terhitung, sehingga aturan
     * `rab.*.jumlah` required di submit tetap terpenuhi tanpa
     * pengguna mengetik jumlah manual — dan total RAB, plafon, dan
     * cek batas per bucket semuanya memakai nilai terhitung yang
     * sama dengan yang disimpan saveRabItems(). Baris tanpa rincian
     * per item tidak disentuh (jumlah input dipertahankan).
     */
    private function isiJumlahRabDariPerItem(Request $request): void
    {
        $rab = (array) $request->input('rab', []);

        foreach ($rab as $i => $item) {
            if (! is_array($item)) {
                continue;
            }
            $volume = ParseJumlah::parse($item['volume'] ?? null);
            $hargaSatuan = ParseJumlah::parse($item['harga_satuan'] ?? null);

            if ($volume !== null && $hargaSatuan !== null && $volume >= 0 && $hargaSatuan >= 0) {
                $rab[$i]['jumlah'] = (float) round($volume * $hargaSatuan);
            }
        }

        $request->merge(['rab' => $rab]);
    }

    /**
     * Kegagalan unggah tingkat PHP (UPLOAD_ERR_INI_SIZE): berkas
     * melewati upload_max_filesize (8 MB) sehingga validasi aplikasi
     * tidak pernah berjalan dan yang tampil hanya pesan Inggris
     * "The file failed to upload.". Dipanggil di store()/update()
     * sebelum validate() agar pengaju mendapat pesan Bahasa Indonesia
     * yang menyebut batasnya. Berlaku untuk dokumen proposal ('file')
     * dan surat kesediaan mitra ('surat_mitra') — keduanya dibatasi
     * 8 MB, sama seperti aturan max aplikasi.
     *
     * @return \Illuminate\Http\RedirectResponse|null redirect-back dengan pesan bila gagal di tingkat PHP, null bila unggahan normal/tidak ada
     */
    private function cekBatasUnggahPhp(Request $request): ?\Illuminate\Http\RedirectResponse
    {
        foreach (['file' => 'Ukuran file maksimal 8 MB.', 'surat_mitra' => 'Ukuran surat kesediaan mitra maksimal 8 MB.'] as $field => $pesan) {
            $unggahan = $request->file($field);

            if ($unggahan && ! $unggahan->isValid() && $unggahan->getError() === UPLOAD_ERR_INI_SIZE) {
                return redirect()->back()->withInput()->withErrors([$field => $pesan]);
            }
        }

        return null;
    }

    /**
     * Simpan berkas proposal yang baru diunggah ke disk LEBIH AWAL,
     * sebelum validasi dan cek pengajuan (bug #5). Sebelumnya berkas
     * baru disimpan di dalam transaksi di akhir store()/update(),
     * sehingga setiap redirect-back karena validasi / tanggungan /
     * plafon membuang berkas — browser tidak bisa mengisi ulang
     * input file — dan pengguna harus mengunggah ulang. Path hasil
     * penyimpanan awal dibawa lewat flash `file_tersimpan` (lihat
     * sertakanFileTersimpan()) dan dipakai ulang saat kirim ulang.
     *
     * Hanya berkas yang lolos aturan dasar (format PDF/DOC/DOCX,
     * maks 8 MB) yang disimpan; berkas yang tidak valid dibiarkan
     * gagal di $request->validate() dengan pesan Indonesianya.
     * Bila ada berkas tersimpan dari percobaan sebelumnya
     * (`file_tersimpan`) dan kini ada unggahan baru, berkas lama yang
     * tergantikan dihapus agar tidak menjadi orphan.
     *
     * @return string|null path berkas di disk privat, atau null bila tidak ada unggahan baru yang valid
     */
    private function simpanFileUnggahanAwal(Request $request): ?string
    {
        if (! $request->hasFile('file') || ! $request->file('file')->isValid()) {
            return null;
        }

        $file = $request->file('file');
        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, ['pdf', 'doc', 'docx'], true)
            || validator(['berkas' => $file], ['berkas' => 'file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192'])->fails()) {
            return null;
        }

        $cleanName = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request->input('judul', ''));
        $finalName = substr($cleanName, 0, 50).'_'.time().'_'.bin2hex(random_bytes(3)).'.'.$ekstensi;
        $path = $file->storeAs('proposal_files', $finalName, 'hibah');
        $request->session()->put('unggahan_pending.'.sha1($path), $request->user()->id);

        $lama = $this->fileTersimpanSebelumnya($request);
        if ($lama && $lama !== $path) {
            $this->diskBerkas($lama)->delete($lama);
        }

        return $path;
    }

    /**
     * Path berkas dari percobaan submit sebelumnya (hidden input
     * `file_tersimpan`), bila berkasnya masih ada di disk. Path
     * dibatasi ke folder proposal_files agar nilai dari client tidak
     * bisa menunjuk berkas lain (bug #5).
     */
    private function fileTersimpanSebelumnya(Request $request): ?string
    {
        $path = $request->input('file_tersimpan');
        if (! is_string($path) || $request->session()->get('unggahan_pending.'.sha1($path)) !== $request->user()->id
            || Proposal::where('file_path', $path)->exists()) {
            return null;
        }

        if ($path === '' || ! str_starts_with($path, 'proposal_files/') || str_contains($path, '..')) {
            return null;
        }

        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'doc', 'docx'], true)) {
            return null;
        }

        return Storage::disk('hibah')->exists($path) ? $path : null;
    }

    /**
     * Lampirkan path berkas yang sudah tersimpan ke redirect-back
     * (flash `file_tersimpan`) agar form menampilkannya dan kirim
     * ulang bisa memakai berkas itu tanpa unggah ulang (bug #5/#6).
     * Parameter ketiga melakukan hal yang sama untuk surat kesediaan
     * mitra PkM (flash `surat_mitra_tersimpan`).
     */
    private function sertakanFileTersimpan(\Illuminate\Http\RedirectResponse $redirect, ?string $filePathAwal, ?string $suratMitraPathAwal = null): \Illuminate\Http\RedirectResponse
    {
        if ($filePathAwal) {
            $redirect->with('file_tersimpan', $filePathAwal);
        }

        if ($suratMitraPathAwal) {
            $redirect->with('surat_mitra_tersimpan', $suratMitraPathAwal);
        }

        return $redirect;
    }

    /**
     * Simpan surat kesediaan mitra PkM yang baru diunggah ke disk
     * LEBIH AWAL, sebelum validasi dan cek pengajuan — cermin
     * simpanFileUnggahanAwal() (bug #5) untuk berkas proposal: bila
     * request kemudian gagal dan form di-reload, surat tidak hilang
     * sehingga pengguna tidak perlu mengunggah ulang. Hanya berkas
     * yang lolos aturan dasar (format PDF/DOC/DOCX, maks 8 MB)
     * yang disimpan.
     *
     * @return string|null path berkas di disk privat, atau null bila tidak ada unggahan baru yang valid
     */
    private function simpanSuratMitraAwal(Request $request): ?string
    {
        if (! $request->hasFile('surat_mitra') || ! $request->file('surat_mitra')->isValid()) {
            return null;
        }

        $file = $request->file('surat_mitra');
        $ekstensi = strtolower($file->getClientOriginalExtension());

        if (! in_array($ekstensi, ['pdf', 'doc', 'docx'], true)
            || validator(['berkas' => $file], ['berkas' => 'file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192'])->fails()) {
            return null;
        }

        $finalName = 'surat-mitra_'.time().'_'.bin2hex(random_bytes(3)).'.'.$ekstensi;
        $path = $file->storeAs('surat_mitra', $finalName, 'hibah');
        $request->session()->put('unggahan_pending.'.sha1($path), $request->user()->id);

        $lama = $this->suratMitraTersimpanSebelumnya($request);
        if ($lama && $lama !== $path) {
            $this->diskBerkas($lama)->delete($lama);
        }

        return $path;
    }

    /**
     * Path surat mitra dari percobaan submit sebelumnya (hidden input
     * `surat_mitra_tersimpan`), bila berkasnya masih ada di disk.
     * Path dibatasi ke folder surat_mitra agar nilai dari client
     * tidak bisa menunjuk berkas lain (bug #5).
     */
    private function suratMitraTersimpanSebelumnya(Request $request): ?string
    {
        $path = $request->input('surat_mitra_tersimpan');
        if (! is_string($path) || $request->session()->get('unggahan_pending.'.sha1($path)) !== $request->user()->id
            || Proposal::where('surat_mitra_path', $path)->exists()) {
            return null;
        }

        if ($path === '' || ! str_starts_with($path, 'surat_mitra/') || str_contains($path, '..')) {
            return null;
        }

        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'doc', 'docx'], true)) {
            return null;
        }

        return Storage::disk('hibah')->exists($path) ? $path : null;
    }

    /**
     * Aturan validasi field pengajuan PkM (Tier 2, Tugas C; DRAF
     * Panduan PkM 2027 Bab IV–V). Draft ($isSubmit false): semua
     * nullable, hanya format yang divalidasi bila diisi. Submit:
     * semua wajib — jalur koordinasi, mitra + kontribusinya, surat
     * kesediaan mitra, SDG + target, tema unggulan roadmap, dan
     * mahasiswa (jumlah + peran). Surat mitra ($wajibSurat) hanya
     * wajib bila belum ada berkasnya dari percobaan sebelumnya /
     * proposal yang sudah tersimpan — kehadiran berkas lama dicek
     * terpisah di alur kirim (update()/submit()).
     *
     * @return array<string, mixed>
     */
    private function aturanFieldPkm(bool $isSubmit, bool $wajibSurat): array
    {
        if (! $isSubmit) {
            return [
                'jalur_koordinasi' => 'nullable|in:Fakultas/SPS,PPKS,YARSI TB Care',
                'mitra_nama' => 'nullable|string|max:255',
                'mitra_kontribusi' => 'nullable|string',
                'surat_mitra' => 'nullable|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192',
                'sdg' => 'nullable|string|max:255',
                'sdg_target' => 'nullable|string|max:500',
                'tema_unggulan' => ['nullable', 'string', Rule::in(Proposal::TEMA_UNGGULAN)],
                'mahasiswa_jumlah' => 'nullable|integer|min:0',
                'mahasiswa_peran' => 'nullable|string',
            ];
        }

        return [
            'jalur_koordinasi' => 'required|in:Fakultas/SPS,PPKS,YARSI TB Care',
            'mitra_nama' => 'required|string|max:255',
            'mitra_kontribusi' => 'required|string',
            'surat_mitra' => ($wajibSurat ? 'required' : 'nullable').'|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192',
            'sdg' => 'required|string|max:255',
            'sdg_target' => 'required|string|max:500',
            'tema_unggulan' => ['required', 'string', Rule::in(Proposal::TEMA_UNGGULAN)],
            'mahasiswa_jumlah' => 'required|integer|min:1',
            'mahasiswa_peran' => 'required|string',
        ];
    }

    /**
     * Data field PkM dari request untuk disimpan ke proposal. Bila
     * skema BUKAN PkM, semua field dikembalikan null — supaya data
     * PkM tidak tertinggal diam-diam bila pengguna mengganti skema
     * dari PkM ke penelitian di form edit. Surat mitra (path berkas)
     * tidak diisi di sini: ditangani pemanggil karena butuh hapus
     * berkas lama bila diganti.
     *
     * @return array<string, mixed>
     */
    private function dataFieldPkm(Request $request, ?Skema $skema): array
    {
        $kosong = [
            'jalur_koordinasi' => null,
            'mitra_nama' => null,
            'mitra_kontribusi' => null,
            'sdg' => null,
            'sdg_target' => null,
            'tema_unggulan' => null,
            'mahasiswa_jumlah' => null,
            'mahasiswa_peran' => null,
        ];

        if (! $skema || $skema->kategori !== 'PkM') {
            return $kosong;
        }

        return [
            'jalur_koordinasi' => $request->jalur_koordinasi,
            'mitra_nama' => $request->mitra_nama,
            'mitra_kontribusi' => $request->mitra_kontribusi,
            'sdg' => $request->sdg,
            'sdg_target' => $request->sdg_target,
            'tema_unggulan' => $request->tema_unggulan,
            'mahasiswa_jumlah' => $request->mahasiswa_jumlah !== null && $request->mahasiswa_jumlah !== '' ? (int) $request->mahasiswa_jumlah : null,
            'mahasiswa_peran' => $request->mahasiswa_peran,
        ];
    }

    /**
     * Peringatan dinamis bila pengaju saat ini diblokir mengajukan
     * proposal baru (blacklist / tanggungan laporan) — ditampilkan di
     * form buat/edit sebagai pengganti spanduk statis saja (bug #6).
     * Kalimatnya sama dengan yang dikembalikan checkPengajuan(),
     * yang dikunci TanggunganTest / KuotaNolTanggunganTest.
     */
    private function peringatanTanggungan(User $user, ?int $exceptProposalId = null): ?string
    {
        if ($user->is_blacklisted) {
            return 'Akun Anda ditandai memiliki tanggungan laporan (blacklist) sehingga tidak dapat mengajukan proposal baru. Silakan hubungi LPPM.';
        }

        if ($this->hasTanggunganLaporan($user->id, $exceptProposalId)) {
            return 'Anda masih memiliki tanggungan laporan (laporan akhir belum diunggah atau temuan Monev masih terbuka) sehingga tidak dapat mengajukan proposal baru. Silakan selesaikan kewajiban pelaporan Anda atau hubungi LPPM.';
        }

        return null;
    }

    /**
     * Selesaikan nama anggota (teks bebas dari form) menjadi user terdaftar.
     * Nama yang tidak cocok dengan akun dosen tetap dicatat (user_id null)
     * dan hanya tersimpan di kolom JSON `anggota` proposal.
     *
     * @return array<int, array{user_id: ?int, nama: string}>
     */
    private function resolveAnggota(array $names, ?int $ketuaId = null): array
    {
        $resolved = [];
        $seen = [];

        // Catatan pembuangan ketua dihitung ulang per panggilan.
        $this->anggotaKetuaDibuang = [];

        foreach ($names as $nama) {
            $nama = trim((string) $nama);
            if ($nama === '' || isset($seen[mb_strtolower($nama)])) {
                continue;
            }
            $seen[mb_strtolower($nama)] = true;

            $user = User::whereIn('role', ['pengaju', 'reviewer'])->where('name', $nama)->first();

            // Ketua tidak dicatat lagi sebagai anggota tim. Nama yang
            // dibuang dicatat agar store()/update() bisa memberi tahu
            // pengguna (B8) — sebelumnya pembuangan ini diam-diam.
            if ($user && $ketuaId && (int) $user->id === (int) $ketuaId) {
                $this->anggotaKetuaDibuang[] = $nama;

                continue;
            }

            $resolved[] = ['user_id' => $user?->id, 'nama' => $nama];
        }

        return $resolved;
    }

    /**
     * Kalimat catatan untuk pesan flash bila ada anggota yang dibuang
     * resolveAnggota() karena ia ketua proposal (B8). String kosong
     * bila tidak ada yang dibuang.
     */
    private function catatanAnggotaKetua(): string
    {
        if ($this->anggotaKetuaDibuang === []) {
            return '';
        }

        $nama = implode(', ', $this->anggotaKetuaDibuang);

        return ' Catatan: '.$nama.' adalah ketua proposal ini sehingga tidak dicatat sebagai anggota tim.';
    }

    /**
     * Hitung keikutsertaan seorang dosen pada satu skema (sebagai ketua
     * + sebagai anggota). Hanya proposal yang sudah dikirim yang dihitung;
     * draft belum menghabiskan kuota. Anggota lama (JSON `anggota` sebelum
     * Fase 2) tidak tercatat di proposal_members sehingga tidak terhitung.
     */
    private function countParticipation(int $userId, int $skemaId, ?int $exceptProposalId = null): int
    {
        $sebagaiKetua = Proposal::where('user_id', $userId)
            ->where('skema_id', $skemaId)
            ->where('status', '!=', 'Draft')
            ->when($exceptProposalId, fn ($q) => $q->where('id', '!=', $exceptProposalId))
            ->count();

        $sebagaiAnggota = ProposalMember::where('user_id', $userId)
            ->whereHas('proposal', function ($q) use ($skemaId, $exceptProposalId) {
                $q->where('skema_id', $skemaId)->where('status', '!=', 'Draft');
                if ($exceptProposalId) {
                    $q->where('id', '!=', $exceptProposalId);
                }
            })
            ->count();

        return $sebagaiKetua + $sebagaiAnggota;
    }

    /**
     * Cek apakah seorang dosen masih punya tanggungan laporan.
     *
     * Aturan awal (bisa diubah LPPM — jawaban LPPM atas pertanyaan
     * "aturan tanggungan" masih ditunggu): pengaju dianggap bertanggungan
     * bila punya proposal berstatus 'Disetujui' (kecuali
     * $exceptProposalId) yang (i) belum mengunggah laporan akhir
     * (kolom proposals.file_laporan_akhir null/kosong), ATAU (ii) masih
     * punya temuan Monev berstatus Open atau In_Review (tabel
     * monev_findings, kolom status_temuan).
     *
     * Catatan: keputusan() menulis kolom status dan status_pendanaan
     * dengan nilai yang sama, jadi cukup cek kolom status.
     */
    private function hasTanggunganLaporan(int $userId, ?int $exceptProposalId = null): bool
    {
        $proposalIds = Proposal::where('user_id', $userId)
            ->where('status', 'Disetujui')
            ->when($exceptProposalId, fn ($q) => $q->where('id', '!=', $exceptProposalId))
            ->pluck('id');

        if ($proposalIds->isEmpty()) {
            return false;
        }

        // (i) Ada proposal Disetujui yang laporan akhirnya belum diunggah.
        $belumLapor = Proposal::whereIn('id', $proposalIds)
            ->where(function ($q) {
                $q->whereNull('file_laporan_akhir')->orWhere('file_laporan_akhir', '');
            })
            ->exists();

        if ($belumLapor) {
            return true;
        }

        // (ii) Masih ada temuan Monev berstatus Open atau In_Review.
        return MonevFinding::whereIn('proposal_id', $proposalIds)
            ->whereIn('status_temuan', ['Open', 'In_Review'])
            ->exists();
    }

    /**
     * Cek aturan pengajuan untuk satu skema: blacklist + tanggungan
     * laporan + kuota. Mengembalikan pesan error, atau null bila boleh
     * dilanjutkan.
     *
     * Cek tanggungan sudah diimplementasikan (Fase 5, story 12):
     * pengusul/anggota yang punya proposal 'Disetujui' tanpa laporan
     * akhir atau dengan temuan Monev Open/In_Review tidak boleh
     * mengajukan baru. Aturan awalnya ada di hasTanggunganLaporan().
     */
    private function checkPengajuan(User $user, Skema $skema, array $memberUserIds, ?int $exceptProposalId = null): ?string
    {
        if ($user->is_blacklisted) {
            return 'Akun Anda ditandai memiliki tanggungan laporan (blacklist) sehingga tidak dapat mengajukan proposal baru. Silakan hubungi LPPM.';
        }

        if ($this->hasTanggunganLaporan($user->id, $exceptProposalId)) {
            return 'Anda masih memiliki tanggungan laporan (laporan akhir belum diunggah atau temuan Monev masih terbuka) sehingga tidak dapat mengajukan proposal baru. Silakan selesaikan kewajiban pelaporan Anda atau hubungi LPPM.';
        }

        // Kuota 0 berarti batas belum ditetapkan — lewati pengecekan
        // kuota SAJA. Cek blacklist + tanggungan anggota di bawah tetap
        // berjalan (sebelumnya early-return di sini membuat keduanya
        // terlewat bila kuota skema = 0).
        $cekKuota = (int) $skema->kuota > 0;

        if ($cekKuota && $this->countParticipation($user->id, $skema->id, $exceptProposalId) >= (int) $skema->kuota) {
            return "Anda sudah mencapai kuota skema {$skema->label()} ({$skema->kuota} keikutsertaan).";
        }

        foreach ($memberUserIds as $memberId) {
            $member = User::find($memberId);
            if (! $member) {
                continue;
            }
            if ($member->is_blacklisted) {
                return "Anggota {$member->name} ditandai memiliki tanggungan laporan (blacklist) sehingga tidak dapat diikutsertakan.";
            }
            if ($this->hasTanggunganLaporan($member->id, $exceptProposalId)) {
                return "Anggota {$member->name} masih memiliki tanggungan laporan (laporan akhir belum diunggah atau temuan Monev masih terbuka) sehingga tidak dapat diikutsertakan.";
            }
            if ($cekKuota && $this->countParticipation($member->id, $skema->id, $exceptProposalId) >= (int) $skema->kuota) {
                return "Anggota {$member->name} sudah mencapai kuota skema {$skema->label()} ({$skema->kuota} keikutsertaan).";
            }
        }

        return null;
    }

    /**
     * Cek batas ukuran tim skema menurut angka resmi LPPM (27 Nov 2026).
     *
     * Sistem hanya memodelkan 1 ketua (proposals.user_id) + anggota,
     * tanpa konsep ketua ganda — jadi yang dihitung adalah total ukuran
     * tim = 1 ketua + jumlah anggota. Kompetisi maks 3 orang (2 ketua +
     * 1 anggota atau sebaliknya, total 3); Khusus maks 1 orang (hanya
     * ketua, tanpa anggota). Pembinaan belum ditetapkan LPPM sehingga
     * tidak dibatasi (maksUkuranTim() null).
     *
     * Dipanggil juga saat simpan draft (temuan B1 uji #22 Fase B):
     * draf yang melewati batas tidak bisa tersimpan sampai jumlah
     * anggota dikurangi. Draf lama yang sudah melewati batas tidak
     * diubah diam-diam — penegakan berlaku saat simpan berikutnya.
     *
     * @param  int  $jumlahAnggota  jumlah nama anggota yang diselesaikan (resolveAnggota)
     */
    private function cekBatasTim(Skema $skema, int $jumlahAnggota): ?string
    {
        $maks = $skema->maksUkuranTim();

        if ($maks === null) {
            return null;
        }

        $ukuranTim = 1 + $jumlahAnggota;

        if ($ukuranTim <= $maks) {
            return null;
        }

        if ($skema->kategori === 'Khusus') {
            return "Skema Khusus hanya boleh diajukan oleh 1 orang (ketua saja, tanpa anggota). Tim saat ini {$ukuranTim} orang.";
        }

        return "Skema {$skema->label()} maksimal {$maks} orang per tim (ketua + anggota). Tim saat ini {$ukuranTim} orang.";
    }

    /**
     * Anggota wajib (17 Des 2026, Panduan Penelitian Edisi II LPPM
     * YARSI): hanya skema Kompetisi yang wajib menyertakan anggota
     * (ketua + 1 atau 2 anggota, maks 3 total — batas maks di
     * cekBatasTim). Pembinaan boleh peneliti tunggal, Khusus ketua
     * saja, dan PkM tidak punya angka minimal anggota dosen yang
     * tegas di draf panduannya. Hanya ditegakkan saat kirim
     * pengajuan; draft boleh belum ada anggota.
     */
    private function cekAnggotaWajib(Skema $skema, int $jumlahAnggota): ?string
    {
        if ($skema->kategori === 'Kompetisi' && $jumlahAnggota < 1) {
            return 'Skema Kompetisi wajib menyertakan minimal 1 anggota tim (ketua + 1 atau 2 anggota). Tambahkan anggota sebelum mengirim pengajuan.';
        }

        return null;
    }

    /**
     * Gate track periode (Tier 2, Tugas C): track skema harus
     * diizinkan periode aktif (HibahPeriod::izinkanTrack). Periode
     * 'penelitian' menolak skema PkM, periode 'pkm' menolak skema
     * penelitian, periode 'semua' menerima keduanya. Hanya dipakai
     * saat submit/kirim — simpan draft tidak di-gate (selaras dengan
     * cek plafon / kuota / batas RAB yang juga hanya saat submit).
     * Track skema diturunkan dari kategori via
     * Setting::trackDariKategori ('PkM' → pkm, lainnya termasuk
     * Khusus → penelitian): periode hanya mengenal track
     * penelitian|pkm|semua, jadi Khusus ikut periode penelitian.
     */
    private function cekTrackPeriode(?Skema $skema, ?HibahPeriod $periode): ?string
    {
        if (! $skema || ! $periode) {
            return null;
        }

        $trackSkema = Setting::trackDariKategori($skema->kategori);

        if ($periode->izinkanTrack($trackSkema)) {
            return null;
        }

        return $trackSkema === 'pkm'
            ? 'Skema PkM belum dibuka pada periode ini.'
            : 'Skema penelitian belum dibuka pada periode ini.';
    }

    /**
     * Aturan maks 2 usulan PkM per dosen per periode (DRAF Panduan
     * PkM 2027 Bab IV): tiap dosen maks 2 usulan (1 ketua + 1 anggota,
     * atau 2 anggota), kumulatif semua jalur dalam satu periode.
     * Ditegakkan saat submit/kirim PkM (bukan saat simpan draft),
     * untuk ketua pengusul DAN tiap anggota tim.
     *
     * Aturan hitung yang dipakai di sini: ketua = proposals.user_id;
     * anggota = baris ProposalMember berstatus_konfirmasi 'Diterima'
     * (anggota yang masih 'Menunggu' belum mengonfirmasi dan yang
     * 'Ditolak' sudah bukan anggota, jadi keduanya tidak dihitung —
     * selaras dengan Proposal::isAnggotaDiterima()). Hanya proposal
     * PkM yang sudah dikirim (bukan Draft) pada periode yang sama
     * yang dihitung; proposal yang sedang diedit/dikirim
     * dikecualikan. Catatan: ini berbeda dari countParticipation()
     * (kuota skema) yang menghitung anggota tanpa memandang status
     * konfirmasi — sengaja, karena kuota skema dan batas usulan PkM
     * adalah dua aturan berbeda.
     */
    private function cekBatasUsulanPkm(User $user, array $memberUserIds, ?HibahPeriod $periode, ?int $exceptProposalId = null): ?string
    {
        if (! $periode) {
            return null;
        }

        $hitung = function (int $dosenId) use ($periode, $exceptProposalId): int {
            $sebagaiKetua = Proposal::where('user_id', $dosenId)
                ->where('periode_id', $periode->id)
                ->where('status', '!=', 'Draft')
                ->whereHas('skema', fn ($q) => $q->where('kategori', 'PkM'))
                ->when($exceptProposalId, fn ($q) => $q->where('id', '!=', $exceptProposalId))
                ->count();

            $sebagaiAnggota = ProposalMember::where('user_id', $dosenId)
                ->where('status_konfirmasi', 'Diterima')
                ->whereHas('proposal', function ($q) use ($periode, $exceptProposalId) {
                    $q->where('periode_id', $periode->id)
                        ->where('status', '!=', 'Draft')
                        ->whereHas('skema', fn ($s) => $s->where('kategori', 'PkM'));
                    if ($exceptProposalId) {
                        $q->where('id', '!=', $exceptProposalId);
                    }
                })
                ->count();

            return $sebagaiKetua + $sebagaiAnggota;
        };

        if ($hitung((int) $user->id) >= 2) {
            return 'Anda sudah mencapai batas 2 usulan PkM pada periode ini (sebagai ketua atau anggota).';
        }

        foreach ($memberUserIds as $memberId) {
            $member = User::find($memberId);
            if (! $member) {
                continue;
            }
            if ($hitung((int) $member->id) >= 2) {
                return "Anggota {$member->name} sudah mencapai batas 2 usulan PkM pada periode ini (sebagai ketua atau anggota).";
            }
        }

        return null;
    }

    /**
     * Kelengkapan field PkM pada proposal yang sudah tersimpan
     * (dipakai submit() — kirim draft dari daftar, tanpa isi ulang
     * form). Mengembalikan pesan error, atau null bila lengkap.
     * Surat mitra dicek dari kolom surat_mitra_path (bukan input
     * file — di jalur ini tidak ada unggahan baru).
     */
    private function cekKelengkapanPkm(Proposal $proposal): ?string
    {
        if ($proposal->skema?->kategori !== 'PkM') {
            return null;
        }

        $kosong = trim((string) $proposal->jalur_koordinasi) === ''
            || trim((string) $proposal->mitra_nama) === ''
            || trim((string) $proposal->mitra_kontribusi) === ''
            || trim((string) $proposal->surat_mitra_path) === ''
            || trim((string) $proposal->sdg) === ''
            || trim((string) $proposal->sdg_target) === ''
            || trim((string) $proposal->tema_unggulan) === ''
            || $proposal->mahasiswa_jumlah === null
            || (int) $proposal->mahasiswa_jumlah < 1
            || trim((string) $proposal->mahasiswa_peran) === '';

        if ($kosong) {
            return 'Lengkapi data PkM (jalur koordinasi, mitra, surat kesediaan mitra, SDG, tema unggulan, dan mahasiswa) sebelum mengirim pengajuan.';
        }

        return null;
    }

    /**
     * Normalisasi baris RAB menjadi daftar nama + jumlah rupiah bulat
     * untuk cek batas per bucket (Setting::cekBatasRab). Dipakai
     * store()/update() dari input form (jumlah masih bisa berbentuk
     * '1e5' / '1.000.000' — sudah dinormalisasi ParseJumlah). Jumlah
     * yang dipakai adalah jumlah TERHITUNG (volume x harga satuan
     * bila keduanya terisi — Batch 2 C1), supaya cek batas berjalan
     * di atas nilai yang sama dengan yang disimpan.
     *
     * @param  array<int, array{nama_komponen?: string, jumlah?: mixed, volume?: mixed, harga_satuan?: mixed}>  $rabInput
     * @return array<int, array{nama_komponen: string, jumlah: int}>
     */
    private function itemsRabUntukCekBatas(array $rabInput): array
    {
        $items = [];
        foreach ($rabInput as $item) {
            $items[] = [
                'nama_komponen' => trim((string) ($item['nama_komponen'] ?? '')),
                'jumlah' => (int) round($this->jumlahRabItemTerhitung(is_array($item) ? $item : [])),
            ];
        }

        return $items;
    }

    /**
     * Simpan ulang item RAB dari input form. Mengembalikan total RAB.
     * Bila volume dan harga satuan keduanya terisi, jumlah yang
     * disimpan adalah hasil volume x harga satuan (Batch 2 C1);
     * bila tidak, jumlah input dipakai apa adanya.
     */
    private function saveRabItems(Proposal $proposal, array $rabInput): float
    {
        $proposal->rabItems()->delete();

        $total = 0;
        foreach ($rabInput as $item) {
            $item = is_array($item) ? $item : [];
            $nama = trim((string) ($item['nama_komponen'] ?? ''));
            $jumlah = $this->jumlahRabItemTerhitung($item);
            if ($nama === '' && $jumlah <= 0) {
                continue;
            }

            $volume = ParseJumlah::parse($item['volume'] ?? null);
            $hargaSatuan = ParseJumlah::parse($item['harga_satuan'] ?? null);

            $proposal->rabItems()->create([
                'nama_komponen' => $nama !== '' ? $nama : 'Komponen RAB',
                'satuan' => trim((string) ($item['satuan'] ?? '')) !== '' ? trim((string) $item['satuan']) : null,
                'volume' => $volume,
                'harga_satuan' => $hargaSatuan,
                'jumlah' => $jumlah,
                'keterangan' => $item['keterangan'] ?? null,
            ]);
            $total += $jumlah;
        }

        return $total;
    }

    /**
     * Sinkronkan anggota tim dari daftar nama yang sudah diselesaikan
     * (resolveAnggota). Baris yang sudah ada dipertahankan status
     * konfirmasinya; baris yang tidak lagi tercantum dihapus.
     */
    private function syncMembers(Proposal $proposal, array $anggotaResolved): void
    {
        $desiredUserIds = array_values(array_filter(array_column($anggotaResolved, 'user_id')));
        $existingIds = $proposal->members()->whereNotNull('user_id')->pluck('user_id')->all();

        // Hapus anggota yang tidak lagi tercantum. Baris tanpa user
        // (anggota tanpa akun) hanya tercatat di kolom JSON `anggota`,
        // jadi selalu dibuat ulang dari daftar nama saat ini.
        $proposal->members()->whereNotNull('user_id')->whereNotIn('user_id', $desiredUserIds)->delete();
        $proposal->members()->whereNull('user_id')->delete();

        foreach ($desiredUserIds as $userId) {
            if (! in_array($userId, $existingIds)) {
                $proposal->members()->create([
                    'user_id' => $userId,
                    'peran' => 'Anggota',
                    'status_konfirmasi' => 'Menunggu',
                ]);
            }
        }
    }

    /**
     * Kirim undangan keanggotaan ke semua anggota yang statusnya masih
     * 'Menunggu'. Sudah diundang sebelumnya tidak dikirim ulang.
     */
    private function sendMemberInvitations(Proposal $proposal): void
    {
        $members = $proposal->members()
            ->where('status_konfirmasi', 'Menunggu')
            ->whereNotNull('user_id')
            ->get();

        foreach ($members as $member) {
            $sudahDiundang = \App\Models\Notification::where('user_id', $member->user_id)
                ->where('proposal_id', $proposal->id)
                ->where('title', 'Undangan Anggota Tim Proposal')
                ->exists();

            if ($sudahDiundang) {
                continue;
            }

            NotificationHelper::send(
                (int) $member->user_id,
                'Undangan Anggota Tim Proposal',
                'Anda diundang menjadi anggota tim proposal "'.($proposal->judul ?? '-').'" oleh '.($proposal->nama_ketua ?? '-').'. Buka menu Undangan Keanggotaan di dasbor untuk konfirmasi.',
                'info',
                $proposal->id
            );
        }
    }

    /**
     * Menampilkan form pengajuan proposal baru.
     * (Route GET /proposal/create — dulu method ini tidak ada, route 500.)
     */
    public function create()
    {
        if (! in_array(auth()->user()->role, ['pengaju', 'reviewer'])) {
            abort(403, 'Anda tidak memiliki izin untuk mengajukan proposal.');
        }

        // Di luar masa hibah tidak ada pengajuan baru.
        if (! $this->activePeriod()) {
            return redirect()->back()->with('error', 'Masa pengajuan proposal telah berakhir.');
        }

        $list_fakultas = \App\Models\Fakultas::all();
        // Dropdown skema: skema PkM SELALU ditampilkan (T2 uji manual
        // regresi #12) — dengan penanda DRAF di blade bila periode
        // aktif belum membukanya — supaya ke-9 field PkM tampil saat
        // dipilih (JS updateSkemaInfo) dan draf PkM bisa disimpan.
        // Gate submit (cekTrackPeriode di store/update/submit) TIDAK
        // dilonggarkan: kirim PkM saat periode penelitian tetap
        // ditolak. Periode 'pkm'/'semua' tidak berubah perilakunya.
        $periodeAktif = $this->activePeriod();
        $list_skema = \App\Models\Skema::orderBy('kategori')->orderBy('bidang')->get();

        if ($periodeAktif && $periodeAktif->track !== 'semua') {
            $list_skema = $list_skema->filter(
                fn ($s) => Setting::trackDariKategori($s->kategori) === $periodeAktif->track
                    || Setting::trackDariKategori($s->kategori) === 'pkm'
            )->values();
        }
        $all_dosen = \App\Models\User::whereIn('role', ['pengaju', 'reviewer'])
            ->orderBy('name')
            ->get();
        // Pilihan nama komponen RAB: bawaan + kustom dari settings
        // (key 'rab_komponen_kustom'); dipakai datalist di form.
        $daftarKomponenRab = Setting::daftarKomponenRab();
        // Peringatan dinamis bila pengaju diblokir tanggungan/blacklist
        // (bug #6): tampil di form, bukan hanya spanduk statis.
        $peringatanTanggungan = $this->peringatanTanggungan(auth()->user());

        return view('proposal.create', compact('list_fakultas', 'list_skema', 'all_dosen', 'daftarKomponenRab', 'peringatanTanggungan', 'periodeAktif'));
    }

    /**
     * Halaman pengumuman pendanaan — daftar proposal yang disetujui.
     * (Route GET /pengumuman-pendanaan — dulu method ini tidak ada, route 500.)
     */
    public function pengumumanPendanaan()
    {
        $proposals = \App\Models\Proposal::with('user')
            ->where('status_pendanaan', 'Disetujui')
            ->latest()
            ->get();

        return view('proposal.pengumuman', compact('proposals'));
    }

    /**
     * Halaman cek kuota dosen — keikutsertaan per kategori skema
     * (sebagai ketua atau anggota) dibanding kuota skema tersebut.
     * Hanya proposal yang sudah dikirim yang dihitung; draft tidak
     * menghabiskan kuota.
     */
    public function cekKuota()
    {
        $user = auth()->user();

        $kuotaPerSkema = Skema::orderBy('kategori')->orderBy('bidang')->get()->map(function ($skema) use ($user) {
            $sebagaiKetua = Proposal::where('user_id', $user->id)
                ->where('skema_id', $skema->id)
                ->where('status', '!=', 'Draft')
                ->count();
            $sebagaiAnggota = ProposalMember::where('user_id', $user->id)
                ->whereHas('proposal', function ($q) use ($skema) {
                    $q->where('skema_id', $skema->id)->where('status', '!=', 'Draft');
                })
                ->count();

            return [
                'skema' => $skema,
                'sebagaiKetua' => $sebagaiKetua,
                'sebagaiAnggota' => $sebagaiAnggota,
                'total' => $sebagaiKetua + $sebagaiAnggota,
                'kuota' => (int) $skema->kuota,
                'sisa' => max(0, (int) $skema->kuota - $sebagaiKetua - $sebagaiAnggota),
            ];
        });

        return view('proposal.cek-kuota', compact('user', 'kuotaPerSkema'));
    }

    /**
     * Menampilkan daftar proposal & Dropdown Fakultas
     */
    public function index(Request $request)
    {
        $tahun = $this->tahunFilter($request);
        $user = auth()->user();
        $role = $user->role;

        $list_fakultas = \App\Models\Fakultas::all();
        $all_dosen = \App\Models\User::whereIn('role', ['pengaju', 'reviewer'])->get();

        // --- LOGIKA MASA HIBAH ---
        $now = now();
        $isMasaHibah = \Illuminate\Support\Facades\DB::table('hibah_periods')
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->exists();
        // -------------------------

        $query = \App\Models\Proposal::with(['fakultas', 'user', 'skema'])
            ->whereYear('created_at', $tahun);

        if ($role === 'pengaju' || $role === 'reviewer') {
            // T3 uji manual regresi #12: samakan dengan
            // batasiDaftarMonitoring() — pengaju/reviewer melihat
            // proposal yang diketuai, yang ditugaskan (reviewer), DAN
            // yang diikuti sebagai anggota tim, bukan hanya yang
            // diketuai.
            $query = $this->batasiDaftarMonitoring($query);
        } elseif ($role === 'dekan') {
            // F11: samakan dengan dashboard dekan
            // (RoleDashboardController::dekan): dekan hanya melihat
            // proposal fakultasnya. Bila fakultas_id kosong,
            // tampilkan semua (perilaku lama dashboard dekan).
            if ($user->fakultas_id) {
                $query->where('fakultas_prodi', $user->fakultas_id);
            }
            // Draft milik pengusul belum masuk fakultas: tidak
            // ditampilkan ke dekan, sama seperti kartu Proposal
            // Fakultas di dashboard yang tidak menghitungnya
            // (16 Des 2026 — kartu 15, daftar sempat 21).
            $query->where('status', '!=', 'Draft');
        }

        // Pengelompokan daftar proposal (16 Des 2026): urut per
        // kelompok status — Draft, Dikirim & Proses, Disetujui,
        // Ditolak — lalu terbaru di dalam kelompoknya, supaya
        // daftar tidak tercampur acak berdasarkan tanggal saja.
        // Urutan status mengikuti alur pengajuan, supaya di dalam
        // kelompok besar proposal juga terpisah per status persis
        // (Dikirim, Lolos Verifikasi Fakultas, Sedang Direview,
        // dst.) dan Disetujui/Ditolak terpisah di paling bawah.
        $urutanKelompok = [
            'Draft' => 0,
            'Dikirim' => 1,
            'Revisi Verifikasi Fakultas' => 2,
            'Lolos Verifikasi Fakultas' => 3,
            'Perlu Direview' => 4,
            'Sedang Direview' => 5,
            'Review Selesai' => 6,
            'Hasil Revisi' => 7,
            'Direvisi' => 8,
            'Menunggu Keputusan' => 9,
            'Disetujui' => 10,
            'Ditolak' => 11,
        ];

        $semuaProposal = $query->latest()->get()
            ->sortBy(fn ($proposal) => $urutanKelompok[$proposal->status] ?? 5)
            ->values();

        // Satu halaman satu kelompok status (16 Des 2026): chip
        // Draft / Dikirim & Proses / Disetujui / Ditolak membuka
        // halaman kelompok itu saja (?kelompok=...). Tanpa pilihan,
        // dibuka kelompok pertama yang ada isinya.
        $kelompokDariStatus = [
            'Draft' => 'draft',
            'Dikirim' => 'proses',
            'Revisi Verifikasi Fakultas' => 'proses',
            'Lolos Verifikasi Fakultas' => 'proses',
            'Perlu Direview' => 'proses',
            'Sedang Direview' => 'proses',
            'Review Selesai' => 'proses',
            'Hasil Revisi' => 'proses',
            'Direvisi' => 'proses',
            'Menunggu Keputusan' => 'proses',
            'Disetujui' => 'disetujui',
            'Ditolak' => 'ditolak',
        ];
        $jumlahKelompok = ['draft' => 0, 'proses' => 0, 'disetujui' => 0, 'ditolak' => 0];
        foreach ($semuaProposal as $p) {
            $jumlahKelompok[$kelompokDariStatus[$p->status] ?? 'proses']++;
        }

        // Langsung masuk halaman proposal sesuai kelompok
        // (16 Des 2026): menu sidebar per kelompok membuka
        // kelompoknya masing-masing. Tanpa pilihan kelompok
        // (mis. kartu "Proposal Saya" di dasbor pengaju, 17 Des
        // 2026) tampilkan SEMUA kelompok dalam satu halaman,
        // terpisah per status dengan badge jumlah masing-masing
        // — untuk semua peran, bukan hanya staf. Sebelumnya
        // pengaju tanpa pilihan hanya melihat kelompok pertama
        // (Draft), sehingga proposal terkirim seolah hilang.
        $tampilPerKelompok = ! array_key_exists($request->query('kelompok'), $jumlahKelompok);
        $kelompokAktif = $tampilPerKelompok ? 'semua' : $request->query('kelompok');

        $proposals = $tampilPerKelompok
            ? $semuaProposal
            : $semuaProposal
                ->filter(fn ($proposal) => ($kelompokDariStatus[$proposal->status] ?? 'proses') === $kelompokAktif)
                ->values();

        // Pastikan semua variabel dipanggil dengan benar di compact()
        return view('proposal.daftar_proposal', compact(
            'proposals',
            'kelompokAktif',
            'tampilPerKelompok',
            'jumlahKelompok',
            'tahun',
            'role',
            'list_fakultas',
            'all_dosen',
            'isMasaHibah'
        ));
    }

    /**
     * Menyimpan proposal baru (draft atau diajukan).
     * Draft boleh dilengkapi bertahap; submit wajib lengkap dan lolos
     * cek kuota per skema + blacklist + plafon RAB.
     */
    public function store(Request $request)
    {
        // 1. Proteksi Role
        if (! in_array(auth()->user()->role, ['pengaju', 'reviewer'])) {
            abort(403, 'Anda tidak memiliki izin untuk mengunggah proposal.');
        }

        // Di luar masa hibah tidak ada pengajuan baru — sebelum file
        // disimpan atau validasi apa pun dijalankan.
        $periodeAktif = $this->activePeriod();
        if (! $periodeAktif) {
            return redirect()->back()->withInput()->with('error', 'Masa pengajuan proposal telah berakhir.');
        }

        $user = auth()->user();
        $aksi = $request->input('aksi', 'submit');
        $isDraft = $aksi === 'draft';

        // Berkas yang baru diunggah disimpan ke disk LEBIH AWAL (bug #5),
        // sebelum validasi dan cek pengajuan, agar tidak hilang bila
        // request kemudian gagal dan form di-reload.
        $filePathAwal = $this->simpanFileUnggahanAwal($request);

        // Surat kesediaan mitra PkM diperlakukan sama (Tier 2, Tugas C).
        $suratMitraPathAwal = $this->simpanSuratMitraAwal($request);

        // Berkas yang gagal di tingkat PHP (melewati 8 MB) ditolak di
        // sini dengan pesan Indonesianya; berkas tersimpan dari
        // percobaan sebelumnya tetap dibawa (bug #5).
        if ($tanggapan = $this->cekBatasUnggahPhp($request)) {
            return $this->sertakanFileTersimpan($tanggapan, $filePathAwal, $suratMitraPathAwal);
        }

        // 2. Akun yang ditandai memiliki tanggungan tidak boleh mengajukan baru.
        if ($user->is_blacklisted) {
            return $this->sertakanFileTersimpan(
                redirect()->back()->withInput()
                    ->with('error', 'Akun Anda ditandai memiliki tanggungan laporan (blacklist) sehingga tidak dapat mengajukan proposal baru. Silakan hubungi LPPM.'),
                $filePathAwal,
                $suratMitraPathAwal
            );
        }

        // Baris RAB yang sepenuhnya kosong diabaikan sebelum validasi (bug #7).
        $this->saringBarisRabKosong($request);

        // Jumlah RAB dinormalisasi sebelum validasi (keputusan audit
        // #15): '1e5' / '1.000.000' / 'Rp 1.500.000' menjadi angka.
        $this->normalisasiJumlahRab($request);

        // Jumlah per baris diisi dari volume x harga satuan sebelum
        // validasi (Batch 2 C1): baris yang rincian per item-nya
        // lengkap tidak perlu mengetik jumlah manual, dan total /
        // plafon / cek batas memakai nilai terhitung yang sama.
        $this->isiJumlahRabDariPerItem($request);

        // 3. Validasi form (draft boleh dilengkapi bertahap, submit harus lengkap).
        // Nama komponen RAB bebas diketik: yang tidak ada di daftar
        // bawaan + kustom masuk bucket fallback (Penelitian untuk track
        // penelitian, Lainnya untuk PkM) — temuan B5 uji #22 Fase B.
        // Sebelumnya ada Rule::in() di sini yang menolak komponen tak
        // dikenal di server, padahal form dan JS menghitungnya tanpa
        // peringatan dan catatan form menjanjikan hal yang sama.
        // Bila berkas sudah tersimpan dari percobaan sebelumnya
        // (`file_tersimpan`), unggahan baru tidak wajib diulang (bug #5).
        $fileSudahTersimpan = $this->fileTersimpanSebelumnya($request);

        // Skema sudah diketahui sebelum validasi agar aturan field PkM
        // bisa digabung (wajib saat submit PkM, nullable saat draft).
        // Surat mitra wajib diunggah bila belum ada berkasnya dari
        // percobaan sebelumnya maupun unggahan baru saat ini.
        $skemaDipilih = $request->filled('skema_id') ? Skema::find($request->skema_id) : null;
        $isPkm = $skemaDipilih?->kategori === 'PkM';
        $wajibSuratMitra = $isPkm && $suratMitraPathAwal === null && $this->suratMitraTersimpanSebelumnya($request) === null;
        $aturanPkmDraft = $isPkm ? $this->aturanFieldPkm(false, false) : [];
        $aturanPkmSubmit = $isPkm ? $this->aturanFieldPkm(true, $wajibSuratMitra) : [];

        // MARS (uji manual #22 Fase B): opsi "S2 - Administrasi Rumah
        // Sakit" di form mengirim nama prodi, bukan id fakultas —
        // petakan ke id Sekolah Pascasarjana lewat
        // Fakultas::idForPenempatan() sebelum validasi (exists:
        // fakultas,id). Bila SPS belum ada di DB, hasilnya null dan
        // validasi menolak dengan pesan fakultas tidak valid.
        if ($request->input('fakultas_prodi') === 'S2 - Administrasi Rumah Sakit') {
            $request->merge(['fakultas_prodi' => Fakultas::idForPenempatan('S2 - Administrasi Rumah Sakit')]);
        }

        try {
            if ($isDraft) {
                $request->validate(array_merge([
                    'judul' => 'required|string|max:255',
                    'nama_ketua' => 'nullable|string|max:255',
                    'fakultas_prodi' => 'nullable|exists:fakultas,id',
                    'skema_id' => 'nullable|exists:skemas,id',
                    // F1 (Batch 1): target luaran boleh kosong di draft.
                    'target_luaran' => 'nullable|string|max:255',
                    'file' => 'nullable|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192',
                    'anggota' => 'nullable|array',
                    'rab' => 'nullable|array',
                    'rab.*.nama_komponen' => ['nullable', 'string', 'max:255'],
                    'rab.*.jumlah' => 'nullable|numeric|min:0',
                    'rab.*.satuan' => 'nullable|string|max:50',
                    'rab.*.keterangan' => 'nullable|string|max:500',
                ], $aturanPkmDraft), $this->pesanValidasiPengajuan());
            } else {
                $request->validate(array_merge([
                    'judul' => 'required|string|max:255',
                    // E1 (Batch 1): nama ketua diabaikan dari kiriman —
                    // selalu diambil dari akun login di bawah — jadi
                    // tidak lagi wajib di sini.
                    'nama_ketua' => 'nullable|string|max:255',
                    'fakultas_prodi' => 'required|exists:fakultas,id',
                    'skema_id' => 'required|exists:skemas,id',
                    // F1 (Batch 1): target luaran wajib saat kirim.
                    'target_luaran' => ['required', 'string', Rule::in(Proposal::daftarTargetLuaran())],
                    'file' => ($fileSudahTersimpan ? 'nullable' : 'required').'|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192', // Maks 8 MB
                    'anggota' => 'nullable|array',
                    'rab' => 'required|array|min:1',
                    'rab.*.nama_komponen' => ['required', 'string', 'max:255'],
                    'rab.*.jumlah' => 'required|numeric|min:0',
                    // Batch 2 C1: volume & harga satuan hanya
                    // divalidasi saat submit (draft dibebaskan,
                    // selaras dengan cek plafon/batas per bucket).
                    // Satuan RAB wajib salah satu dari 20 opsi dropdown
                    // (perubahan 8 Des 2026) — juga hanya saat submit;
                    // draft lama bertulisan bebas tetap bisa disimpan.
                    'rab.*.satuan' => ['nullable', 'string', Rule::in(Proposal::daftarSatuanRab())],
                    'rab.*.volume' => 'nullable|numeric|min:0',
                    'rab.*.harga_satuan' => 'nullable|numeric|min:0',
                    'rab.*.keterangan' => 'nullable|string|max:500',
                ], $aturanPkmSubmit), $this->pesanValidasiPengajuan());
            }
        } catch (ValidationException $e) {
            // Validasi gagal: bawa berkas yang sudah tersimpan agar form
            // menampilkannya dan kirim ulang tidak perlu unggah ulang
            // (bug #5). Berkas yang gagal validasi format/ukuran tidak
            // ikut dibawa — pengguna harus memilih berkas yang valid.
            $redirect = redirect()->back()->withInput()->withErrors($e->errors());
            if ($filePathAwal && ! isset($e->errors()['file'])) {
                $redirect->with('file_tersimpan', $filePathAwal);
            }
            if ($suratMitraPathAwal && ! isset($e->errors()['surat_mitra'])) {
                $redirect->with('surat_mitra_tersimpan', $suratMitraPathAwal);
            }

            return $redirect;
        }

        $skema = $skemaDipilih;

        // 4. Selesaikan nama anggota menjadi user (bila terdaftar).
        $anggotaInput = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), (array) $request->input('anggota', []))
        ));
        $anggotaResolved = $this->resolveAnggota($anggotaInput, $user->id);
        $memberUserIds = array_values(array_filter(array_column($anggotaResolved, 'user_id')));

        // 5. Batas ukuran tim (temuan B1 uji #22 Fase B): ditegakkan juga
        // saat simpan draft, bukan hanya saat submit — draf yang sudah
        // tersimpan dan melewati batas gagal simpan sampai anggota
        // dikurangi (anggota lama tidak dihapus diam-diam). Gagal di
        // sini tetap membawa berkas yang sudah tersimpan (bug #5/#6).
        if ($skema && ($error = $this->cekBatasTim($skema, count($anggotaResolved)))) {
            return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathAwal, $suratMitraPathAwal);
        }

        // Anggota wajib Kompetisi: hanya saat kirim, draft bebas.
        if (! $isDraft && $skema && ($error = $this->cekAnggotaWajib($skema, count($anggotaResolved)))) {
            return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathAwal, $suratMitraPathAwal);
        }

        // Cek kuota per skema + blacklist anggota (hanya saat submit).
        // Gate track periode + batas 2 usulan PkM (Tier 2, Tugas C)
        // juga hanya saat submit.
        if (! $isDraft && $skema) {
            if ($error = $this->cekTrackPeriode($skema, $periodeAktif)) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathAwal, $suratMitraPathAwal);
            }
            $error = $this->checkPengajuan($user, $skema, $memberUserIds);
            if ($error) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathAwal, $suratMitraPathAwal);
            }
            if ($isPkm && ($error = $this->cekBatasUsulanPkm($user, $memberUserIds, $periodeAktif))) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathAwal, $suratMitraPathAwal);
            }
        }

        // 6. Hitung total RAB dan validasi terhadap plafon skema (hanya saat submit).
        // Total memakai jumlah TERHITUNG per baris (volume x harga
        // satuan bila keduanya terisi — Batch 2 C1).
        $rabTotal = 0;
        foreach ((array) $request->input('rab', []) as $item) {
            $rabTotal += $this->jumlahRabItemTerhitung(is_array($item) ? $item : []);
        }
        if (! $isDraft && $skema && $skema->plafonBulat() > 0 && $rabTotal > $skema->plafonBulat()) {
            return $this->sertakanFileTersimpan(
                redirect()->back()->withInput()
                    ->with('error', 'Total RAB Rp '.number_format($rabTotal, 0, ',', '.').' sudah melebihi plafon skema '.$skema->label().' (Rp '.number_format($skema->plafonBulat(), 0, ',', '.').') sebesar Rp '.number_format($rabTotal - $skema->plafonBulat(), 0, ',', '.').'.'),
                $filePathAwal,
                $suratMitraPathAwal
            );
        }

        // Pengajuan wajib punya nilai RAB lebih dari 0: RAB yang semua
        // komponennya 0 sebelumnya lolos (validasi hanya min:0 per
        // komponen) sehingga proposal bernilai Rp0 bisa terkirim.
        if (! $isDraft && $rabTotal <= 0) {
            return $this->sertakanFileTersimpan(
                redirect()->back()->withInput()
                    ->with('error', 'Total RAB harus lebih dari 0. Isi minimal satu komponen RAB dengan jumlah lebih dari 0.'),
                $filePathAwal,
                $suratMitraPathAwal
            );
        }

        // Batas per bucket RAB (Tier 2, Tugas B): hanya saat submit,
        // draft dibebaskan — selaras dengan cek plafon di atas.
        // Denominator persentase adalah total RAB proposal sendiri.
        if (! $isDraft && $skema) {
            $errorRab = Setting::cekBatasRab(
                $this->itemsRabUntukCekBatas((array) $request->input('rab', [])),
                Setting::trackSkema($skema)
            );
            if ($errorRab) {
                return $this->sertakanFileTersimpan(
                    redirect()->back()->withInput()->with('error', $errorRab),
                    $filePathAwal,
                    $suratMitraPathAwal
                );
            }
        }

        try {
            $proposal = DB::transaction(function () use ($request, $user, $isDraft, $skema, $anggotaResolved, $rabTotal, $filePathAwal, $suratMitraPathAwal, $periodeAktif) {
                // Berkas sudah disimpan di awal request (bug #5); bila
                // tidak ada unggahan baru, pakai berkas dari percobaan
                // submit sebelumnya (hidden input `file_tersimpan`).
                // Upload File (wajib saat submit, opsional saat draft).
                $filePath = $filePathAwal ?? $this->fileTersimpanSebelumnya($request);

                // Surat mitra PkM: pola yang sama (hidden input
                // `surat_mitra_tersimpan`).
                $suratMitraPath = $suratMitraPathAwal ?? $this->suratMitraTersimpanSebelumnya($request);

                $proposal = Proposal::create(array_merge([
                    'judul' => $request->judul,
                    // Nama ketua dari nama lengkap profil (16 Des
                    // 2026): pop-up wajib di halaman ajukan
                    // memastikan nama_lengkap terisi sebelum
                    // proposal dibuat.
                    'nama_ketua' => $user->nama_lengkap ?: $user->name,
                    'target_luaran' => $request->target_luaran,
                    'fakultas_prodi' => $request->fakultas_prodi,
                    'file_path' => $filePath,
                    'anggota' => array_column($anggotaResolved, 'nama'),
                    'biaya' => $rabTotal,
                    'status' => $isDraft ? 'Draft' : 'Dikirim',
                    'user_id' => $user->id,
                    'skema_id' => $skema?->id,
                    'periode_id' => $periodeAktif?->id,
                ], $this->dataFieldPkm($request, $skema), [
                    'surat_mitra_path' => $skema?->kategori === 'PkM' ? $suratMitraPath : null,
                ]));

                $this->saveRabItems($proposal, (array) $request->input('rab', []));
                $this->syncMembers($proposal, $anggotaResolved);

                if (! $isDraft) {
                    $proposal->update(['no_pengajuan' => $this->generateNoPengajuan($proposal)]);
                    $this->sendMemberInvitations($proposal);
                    NotificationController::notifyProposalSubmitted($user->id);
                    $this->logActivity("Mengajukan proposal ID {$proposal->id} (status: Dikirim)");
                }

                return $proposal;
            });

            if ($isDraft) {
                return redirect()->route('proposal.index')
                    ->with('success', 'Draft proposal berhasil disimpan. Anda dapat melengkapinya kembali sebelum dikirim.'.$this->catatanAnggotaKetua());
            }

            return redirect()->route('proposal.index')
                ->with('success', 'Proposal berhasil diajukan! Nomor pengajuan: '.$proposal->no_pengajuan.$this->catatanAnggotaKetua());
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $this->pesanGangguan($e, 'Proposal belum berhasil disimpan.'));
        }
    }

    /**
     * Halaman Edit Proposal
     */
    public function edit($id)
    {
        // 1. Ambil data proposal yang akan diedit
        $proposal = \App\Models\Proposal::with(['rabItems', 'members', 'skema'])->findOrFail($id);

        // Hanya pemilik proposal yang boleh membukanya untuk diubah.
        // Admin tidak boleh mengedit isi pengajuan pengaju (keputusan
        // 15 Des 2026; daftar kebutuhan, wawancara, dan rapat Zoom
        // LPPM tidak pernah meminta admin mengedit proposal).
        // auth()->id() = username, bukan users.id — pakai auth()->user()->id.
        if ((int) $proposal->user_id !== (int) auth()->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah proposal ini.');
        }

        // Hanya Draft, Revisi Verifikasi Fakultas, dan Direvisi yang boleh
        // dibuka untuk diubah; proposal yang sudah Dikirim dan
        // seterusnya tidak bisa lagi diedit isinya (lihat
        // STATUS_DAPAT_DIEDIT). 'Direvisi' bisa diedit pengaju untuk
        // mengirim revisi (F2).
        if (! in_array($proposal->status, self::STATUS_DAPAT_DIEDIT, true)) {
            return redirect()->back()->with('error', 'Proposal dengan status '.$proposal->status.' sudah tidak bisa diubah.');
        }

        // 2. Ambil data dosen/pengaju (untuk list anggota di datalist) —
        // selaras dengan form buat proposal (hanya pengaju + reviewer
        // yang bisa menjadi anggota tim).
        $users = \App\Models\User::whereIn('role', ['pengaju', 'reviewer'])
            ->orderBy('name')
            ->get();
        // Dropdown skema difilter ke track periode aktif (Tier 2,
        // Tugas C) — sama seperti create(), tetapi skema proposal ini
        // sendiri selalu ditampilkan agar tetap bisa disimpan walau
        // track-nya kini tidak lagi dibuka periode aktif. Skema PkM
        // juga selalu ditampilkan (T2 uji manual regresi #12),
        // dengan penanda DRAF di blade bila periode belum membukanya.
        $list_skema = Skema::orderBy('kategori')->orderBy('bidang')->get();
        $periodeAktif = $this->activePeriod();
        if ($periodeAktif && $periodeAktif->track !== 'semua') {
            $list_skema = $list_skema->filter(
                fn ($s) => (int) $s->id === (int) $proposal->skema_id
                    || Setting::trackDariKategori($s->kategori) === $periodeAktif->track
                    || Setting::trackDariKategori($s->kategori) === 'pkm'
            )->values();
        }
        // Pilihan nama komponen RAB: bawaan + kustom dari settings
        // (key 'rab_komponen_kustom'); dipakai datalist di form.
        $daftarKomponenRab = Setting::daftarKomponenRab();

        // 3. Cek Masa Hibah (Keamanan)
        $now = now();
        $isMasaHibah = \Illuminate\Support\Facades\DB::table('hibah_periods')
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->exists();

        if (! $isMasaHibah) {
            return redirect()->back()->with('error', 'Masa pengeditan proposal telah berakhir.');
        }

        // Peringatan dinamis bila pengaju diblokir tanggungan/blacklist
        // (bug #6) — hanya relevan bila proposal masih bisa dikirim.
        $user = auth()->user();
        $peringatanTanggungan = in_array($proposal->status, ['Draft', 'Revisi Verifikasi Fakultas'], true)
            ? $this->peringatanTanggungan($user, (int) $proposal->id)
            : null;

        // 4. Kirim semua variabel ke view
        return view('proposal.edit-proposal', compact('proposal', 'users', 'list_skema', 'daftarKomponenRab', 'peringatanTanggungan', 'periodeAktif'));
    }

    /**
     * Update Data Proposal (lengkapi draft, kirim draft, atau revisi).
     */
    public function update(Request $request, $id)
    {
        $proposal = \App\Models\Proposal::with('members')->findOrFail($id);

        // Hanya pemilik proposal yang boleh mengubahnya; admin tidak
        // boleh mengedit isi pengajuan pengaju (keputusan 15 Des 2026).
        // auth()->id() = username, bukan users.id — pakai auth()->user()->id.
        if ((int) $proposal->user_id !== (int) auth()->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah proposal ini.');
        }

        // Sama seperti edit(): hanya Draft dan Revisi Verifikasi Fakultas
        // yang boleh diubah. Sebelumnya PUT ke proposal Dikirim /
        // Sedang Direview / Disetujui tetap mengubah judul, berkas,
        // RAB, anggota, dan skema tanpa mengubah statusnya.
        if (! in_array($proposal->status, self::STATUS_DAPAT_DIEDIT, true)) {
            return redirect()->back()->withInput()->with('error', 'Proposal dengan status '.$proposal->status.' sudah tidak bisa diubah.');
        }

        // 3. Cek Masa Hibah (Keamanan) — sama seperti edit():
        // update di luar masa hibah ditolak.
        $now = now();
        $isMasaHibah = \Illuminate\Support\Facades\DB::table('hibah_periods')
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->exists();

        if (! $isMasaHibah) {
            return redirect()->back()->withInput()->with('error', 'Masa pengeditan proposal telah berakhir.');
        }

        $user = auth()->user();
        $aksi = $request->input('aksi', 'submit');
        // Kirim ulang hasil Revisi Verifikasi Fakultas dihitung sebagai pengajuan juga,
        // supaya proposal kembali ke antrean verifikasi (status Dikirim).
        $kirimPengajuan = $aksi === 'submit' && in_array($proposal->status, ['Draft', 'Revisi Verifikasi Fakultas']);
        // Kirim revisi atas keputusan Direvisi (F2, 1 Des 2026):
        // pengaju mengirim hasil revisi → status 'Hasil Revisi', BUKAN
        // 'Dikirim' (tidak kembali ke verifikasi; langsung antre
        // dikembalikan ke reviewer). Semua cek pengiriman (RAB,
        // plafon, kuota, blacklist, track) berlaku sama seperti
        // pengajuan — diwakili $kirim di bawah.
        $kirimRevisi = $aksi === 'submit' && $proposal->status === 'Direvisi';
        $kirim = $kirimPengajuan || $kirimRevisi;

        // Berkas baru disimpan ke disk LEBIH AWAL (bug #5), sebelum
        // validasi dan cek pengajuan, agar tidak hilang bila request
        // kemudian gagal dan form di-reload.
        $filePathBaru = $this->simpanFileUnggahanAwal($request);

        // Surat kesediaan mitra PkM diperlakukan sama (Tier 2, Tugas C).
        $suratMitraBaru = $this->simpanSuratMitraAwal($request);

        // Berkas yang gagal di tingkat PHP (melewati 8 MB) ditolak di
        // sini dengan pesan Indonesianya; berkas tersimpan dari
        // percobaan sebelumnya tetap dibawa (bug #5).
        if ($tanggapan = $this->cekBatasUnggahPhp($request)) {
            return $this->sertakanFileTersimpan($tanggapan, $filePathBaru, $suratMitraBaru);
        }

        // Baris RAB yang sepenuhnya kosong diabaikan sebelum validasi (bug #7).
        $this->saringBarisRabKosong($request);

        // Jumlah RAB dinormalisasi sebelum validasi (keputusan audit
        // #15): '1e5' / '1.000.000' / 'Rp 1.500.000' menjadi angka.
        $this->normalisasiJumlahRab($request);

        // Jumlah per baris diisi dari volume x harga satuan sebelum
        // validasi (Batch 2 C1) — lihat store().
        $this->isiJumlahRabDariPerItem($request);

        // Skema sudah diketahui sebelum validasi agar aturan field PkM
        // bisa digabung: wajib saat kirim PkM, nullable saat simpan
        // draft. Surat mitra tidak diwajibkan di aturan (berkas lama
        // di proposal / dari percobaan sebelumnya sudah cukup) —
        // kehadirannya dicek di blok kirim di bawah.
        $skemaDipilih = $request->filled('skema_id') ? Skema::find($request->skema_id) : $proposal->skema;
        $isPkm = $skemaDipilih?->kategori === 'PkM';
        $aturanPkm = $isPkm ? $this->aturanFieldPkm($kirim, false) : [];

        // MARS (uji manual #22 Fase B): lihat store() — petakan nama
        // prodi "S2 - Administrasi Rumah Sakit" ke id Sekolah
        // Pascasarjana sebelum validasi.
        if ($request->input('fakultas_prodi') === 'S2 - Administrasi Rumah Sakit') {
            $request->merge(['fakultas_prodi' => Fakultas::idForPenempatan('S2 - Administrasi Rumah Sakit')]);
        }

        // Validasi: draft boleh dilengkapi bertahap; pengiriman dan revisi harus lengkap.
        // Nama komponen RAB bebas diketik (bucket fallback, temuan B5) —
        // lihat komentar yang sama di store().
        try {
            $request->validate(array_merge([
                'judul' => 'required|string|max:255',
                'nama_ketua' => 'required|string|max:255',
                'fakultas_prodi' => 'required|exists:fakultas,id',
                'skema_id' => 'nullable|exists:skemas,id',
                // F1 (Batch 1): target luaran wajib saat kirim
                // pengajuan/revisi, boleh kosong saat simpan draft.
                'target_luaran' => $kirim
                    ? ['required', Rule::in(Proposal::daftarTargetLuaran())]
                    : 'nullable|string|max:255',
                'file' => 'nullable|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:8192',
                'anggota' => 'nullable|array',
                'rab' => 'nullable|array',
                'rab.*.nama_komponen' => ['nullable', 'string', 'max:255'],
                'rab.*.jumlah' => 'nullable|numeric|min:0',
                // Batch 2 C1: volume & harga satuan hanya divalidasi
                // saat kirim ($kirim); simpan draft dibebaskan,
                // selaras dengan cek plafon/batas per bucket. Satuan
                // RAB mengikuti pola yang sama: wajib salah satu dari
                // 20 opsi dropdown (perubahan 8 Des 2026) hanya saat
                // kirim; draft lama bertulisan bebas tetap bisa disimpan.
                'rab.*.satuan' => $kirim
                    ? ['nullable', 'string', Rule::in(Proposal::daftarSatuanRab())]
                    : 'nullable|string|max:50',
                'rab.*.volume' => $kirim ? 'nullable|numeric|min:0' : 'nullable',
                'rab.*.harga_satuan' => $kirim ? 'nullable|numeric|min:0' : 'nullable',
                'rab.*.keterangan' => 'nullable|string|max:500',
            ], $aturanPkm), $this->pesanValidasiPengajuan());
        } catch (ValidationException $e) {
            // Validasi gagal: berkas lama tetap tertaut di proposal
            // (tidak disentuh), dan berkas baru yang sudah tersimpan
            // dibawa lewat flash agar tidak perlu diunggah ulang
            // (bug #5). Berkas yang gagal validasi format/ukuran
            // tidak ikut dibawa.
            $redirect = redirect()->back()->withInput()->withErrors($e->errors());
            if ($filePathBaru && ! isset($e->errors()['file'])) {
                $redirect->with('file_tersimpan', $filePathBaru);
            }
            if ($suratMitraBaru && ! isset($e->errors()['surat_mitra'])) {
                $redirect->with('surat_mitra_tersimpan', $suratMitraBaru);
            }

            return $redirect;
        }

        $skema = $skemaDipilih;

        $anggotaInput = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), (array) $request->input('anggota', []))
        ));
        $anggotaResolved = $this->resolveAnggota($anggotaInput, (int) $proposal->user_id);
        $memberUserIds = array_values(array_filter(array_column($anggotaResolved, 'user_id')));

        // Batas ukuran tim (temuan B1 uji #22 Fase B): ditegakkan juga
        // saat simpan draft — lihat store(). Draf lama yang sudah
        // melewati batas gagal simpan sampai anggota dikurangi.
        if ($skema && ($error = $this->cekBatasTim($skema, count($anggotaResolved)))) {
            return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathBaru, $suratMitraBaru);
        }

        // Anggota wajib Kompetisi saat kirim pengajuan (bukan kirim
        // revisi, bukan simpan draft).
        if ($kirimPengajuan && $skema && ($error = $this->cekAnggotaWajib($skema, count($anggotaResolved)))) {
            return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathBaru, $suratMitraBaru);
        }

        // Saat draft dikirim: berlaku semua aturan pengajuan.
        // Gagal di sini tetap membawa berkas yang sudah tersimpan (bug #5/#6).
        if ($kirim) {
            if ($user->is_blacklisted) {
                return $this->sertakanFileTersimpan(
                    redirect()->back()->withInput()
                        ->with('error', 'Akun Anda ditandai memiliki tanggungan laporan (blacklist) sehingga tidak dapat mengajukan proposal baru. Silakan hubungi LPPM.'),
                    $filePathBaru,
                    $suratMitraBaru
                );
            }
            if (! $skema) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', 'Pilih skema hibah terlebih dahulu sebelum mengirim pengajuan.'), $filePathBaru, $suratMitraBaru);
            }
            // Gate track periode (Tier 2, Tugas C): skema PkM hanya
            // bisa dikirim bila periode aktif mengizinkannya.
            if ($error = $this->cekTrackPeriode($skema, $this->activePeriod())) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathBaru, $suratMitraBaru);
            }
            // Pesan disamakan dengan pesan validasi server
            // 'File proposal wajib diunggah.' (bug #4d); berkas bisa
            // berasal dari proposal, unggahan baru, atau percobaan
            // sebelumnya (`file_tersimpan`).
            if (! $proposal->file_path && ! $filePathBaru && ! $this->fileTersimpanSebelumnya($request)) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', 'File proposal wajib diunggah.'), $filePathBaru, $suratMitraBaru);
            }
            // Surat kesediaan mitra PkM: wajib ada — dari proposal,
            // unggahan baru, atau percobaan sebelumnya
            // (`surat_mitra_tersimpan`).
            if ($isPkm && ! $proposal->surat_mitra_path && ! $suratMitraBaru && ! $this->suratMitraTersimpanSebelumnya($request)) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', 'Surat kesediaan mitra wajib diunggah untuk proposal PkM.'), $filePathBaru, $suratMitraBaru);
            }
            // Proposal yang dikirim ulang tidak dihitung sebagai keikutsertaan baru.
            $error = $this->checkPengajuan($user, $skema, $memberUserIds, (int) $proposal->id);
            if ($error) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathBaru, $suratMitraBaru);
            }
            if ($isPkm && ($error = $this->cekBatasUsulanPkm($user, $memberUserIds, $this->activePeriod(), (int) $proposal->id))) {
                return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', $error), $filePathBaru, $suratMitraBaru);
            }
        }

        // Total RAB dari input form (bila ada); bila tidak ada, biaya lama dipertahankan.
        // Total memakai jumlah TERHITUNG per baris (volume x harga
        // satuan bila keduanya terisi — Batch 2 C1).
        $rabInput = (array) $request->input('rab', []);
        $rabTotal = 0;
        $hasRab = false;
        foreach ($rabInput as $item) {
            $item = is_array($item) ? $item : [];
            $namaItem = trim((string) ($item['nama_komponen'] ?? ''));
            $jumlahItem = $this->jumlahRabItemTerhitung($item);
            if ($namaItem !== '' || $jumlahItem > 0) {
                $hasRab = true;
            }
            $rabTotal += $jumlahItem;
        }

        if ($kirim && ! $hasRab) {
            return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', 'Isi minimal satu komponen RAB sebelum mengirim pengajuan.'), $filePathBaru, $suratMitraBaru);
        }
        // RAB yang semua komponennya 0 juga ditolak (selaras dengan store()).
        if ($kirim && $hasRab && $rabTotal <= 0) {
            return $this->sertakanFileTersimpan(redirect()->back()->withInput()->with('error', 'Total RAB harus lebih dari 0. Isi minimal satu komponen RAB dengan jumlah lebih dari 0.'), $filePathBaru, $suratMitraBaru);
        }
        // Plafon hanya dicek saat kirim pengajuan, bukan saat simpan draft —
        // selaras dengan store() (bug #7: simpan draft di form edit dulu
        // menolak RAB di atas plafon karena cek ini tidak dijaga $kirim).
        if ($kirim && $hasRab && $skema && $skema->plafonBulat() > 0 && $rabTotal > $skema->plafonBulat()) {
            return $this->sertakanFileTersimpan(
                redirect()->back()->withInput()
                    ->with('error', 'Total RAB Rp '.number_format($rabTotal, 0, ',', '.').' sudah melebihi plafon skema '.$skema->label().' (Rp '.number_format($skema->plafonBulat(), 0, ',', '.').') sebesar Rp '.number_format($rabTotal - $skema->plafonBulat(), 0, ',', '.').'.'),
                $filePathBaru,
                $suratMitraBaru
            );
        }

        // Batas per bucket RAB (Tier 2, Tugas B): hanya saat kirim
        // pengajuan, draft dibebaskan — selaras dengan cek plafon
        // di atas. Denominator persentase adalah total RAB sendiri.
        if ($kirim && $hasRab && $skema) {
            $errorRab = Setting::cekBatasRab(
                $this->itemsRabUntukCekBatas($rabInput),
                Setting::trackSkema($skema)
            );
            if ($errorRab) {
                return $this->sertakanFileTersimpan(
                    redirect()->back()->withInput()->with('error', $errorRab),
                    $filePathBaru,
                    $suratMitraBaru
                );
            }
        }

        DB::transaction(function () use ($request, $proposal, $user, $kirimPengajuan, $kirimRevisi, $skema, $anggotaResolved, $rabInput, $rabTotal, $hasRab, $filePathBaru, $suratMitraBaru) {
            // Handle File: berkas baru sudah disimpan di awal request
            // (bug #5); bila tidak ada unggahan baru, pakai berkas dari
            // percobaan sebelumnya (`file_tersimpan`). Berkas lama
            // dihapus hanya setelah berkas pengganti pasti ada, dan
            // bila tidak ada pengganti, berkas lama tetap dipertahankan.
            $filePathDipakai = $filePathBaru ?? $this->fileTersimpanSebelumnya($request);
            if ($filePathDipakai) {
                if ($proposal->file_path && $proposal->file_path !== $filePathDipakai) {
                    $this->diskBerkas($proposal->file_path)->delete($proposal->file_path);
                }
                $proposal->file_path = $filePathDipakai;
            }

            // Surat mitra PkM: pola yang sama (hidden input
            // `surat_mitra_tersimpan`). Bila skema bukan lagi PkM,
            // surat lama dihapus dan path-nya dikosongkan.
            $suratMitraDipakai = $suratMitraBaru ?? $this->suratMitraTersimpanSebelumnya($request);
            $suratMitraPathAkhir = $proposal->surat_mitra_path;

            if ($skema?->kategori === 'PkM') {
                if ($suratMitraDipakai) {
                    if ($proposal->surat_mitra_path && $proposal->surat_mitra_path !== $suratMitraDipakai) {
                        $this->diskBerkas($proposal->surat_mitra_path)->delete($proposal->surat_mitra_path);
                    }
                    $suratMitraPathAkhir = $suratMitraDipakai;
                }
            } else {
                if ($proposal->surat_mitra_path) {
                    $this->diskBerkas($proposal->surat_mitra_path)->delete($proposal->surat_mitra_path);
                }
                $suratMitraPathAkhir = null;
            }

            $data = array_merge([
                'judul' => $request->judul,
                // Nama ketua dari nama lengkap profil pemilik
                // (16 Des 2026); belum terisi mempertahankan nama
                // ketua yang tersimpan.
                'nama_ketua' => ($proposal->user->nama_lengkap ?? null) ?: $proposal->nama_ketua,
                'target_luaran' => $request->target_luaran,
                'fakultas_prodi' => $request->fakultas_prodi,
                'anggota' => array_column($anggotaResolved, 'nama'),
                'skema_id' => $skema?->id,
            ], $this->dataFieldPkm($request, $skema), [
                'surat_mitra_path' => $suratMitraPathAkhir,
            ]);
            if ($hasRab) {
                $data['biaya'] = $rabTotal;
            }

            // Status logic
            if ($kirimPengajuan) {
                $data['status'] = 'Dikirim';
                $data['no_pengajuan'] = $this->generateNoPengajuan($proposal);
            } elseif ($kirimRevisi) {
                // Revisi atas keputusan Direvisi: status 'Hasil Revisi'
                // (bukan 'Dikirim') — proposal tidak kembali ke
                // verifikasi; nomor pengajuan lama dipertahankan.
                $data['status'] = 'Hasil Revisi';
            }

            $proposal->update($data);

            if ($hasRab) {
                $this->saveRabItems($proposal, $rabInput);
            }
            $this->syncMembers($proposal, $anggotaResolved);

            if ($kirimPengajuan) {
                $this->sendMemberInvitations($proposal);
                NotificationController::notifyProposalSubmitted($user->id);
                $this->logActivity("Mengirim proposal ID {$proposal->id} (status: Dikirim)");
            } elseif ($kirimRevisi) {
                // Anggota sudah dikonfirmasi di pengajuan pertama —
                // undangan TIDAK dikirim ulang. Pengaju diberi tahu
                // revisinya terkirim; admin/LPPM melihatnya di
                // antrean (baris 'Hasil Revisi').
                NotificationHelper::send(
                    (int) $user->id,
                    'Revisi Dikirim',
                    'Revisi proposal Anda berhasil dikirim dan menunggu penilaian ulang reviewer.',
                    'success',
                    $proposal->id
                );
                $this->logActivity("Mengirim revisi proposal ID {$proposal->id} (status: Hasil Revisi)");
            }
        });

        if ($kirimPengajuan) {
            return redirect()->route('proposal.index')
                ->with('success', 'Proposal berhasil diajukan! Nomor pengajuan: '.$proposal->fresh()->no_pengajuan.$this->catatanAnggotaKetua());
        }

        if ($kirimRevisi) {
            return redirect()->route('proposal.index')
                ->with('success', 'Revisi berhasil dikirim! Proposal kembali ke antrean review (status: Hasil Revisi).');
        }

        // L14 (uji manual #20): tujuan redirect disatukan ke
        // proposal.index (/proposal) — daftar utama pengaju, sama
        // seperti store() saat Simpan Draft dari form buat. Sebelumnya
        // update() mengarah ke /daftar-proposal, dan halaman tujuan
        // tidak menampilkan banner sukses (kini ada banner inline di
        // daftar_proposal.blade.php).
        return redirect()->route('proposal.index')->with('success', 'Proposal diperbarui!'.$this->catatanAnggotaKetua());
    }

    /**
     * Kirim proposal Draft / Revisi Verifikasi Fakultas / Direvisi langsung
     * dari daftar (tombol "Kirim" di /proposal). 'Direvisi' mengirim
     * revisi (status 'Hasil Revisi'), bukan pengajuan baru. Sebelumnya
     * pengajuan hanya bisa lewat form edit, dan tombol "Simpan & Kirim"
     * di form edit tampil juga untuk status yang tidak bisa dikirim —
     * sehingga tombol Kirim terlihat tidak konsisten. Semua pemeriksaan
     * pengiriman di sini sama dengan jalur update() (skema, berkas,
     * RAB, plafon, kuota, blacklist/tanggungan), hanya tanpa
     * mengharuskan isi ulang form.
     */
    public function submit($id)
    {
        $proposal = \App\Models\Proposal::with('members')->findOrFail($id);
        $user = auth()->user();

        // Hanya pemilik proposal yang boleh mengirimkannya.
        if ((int) $proposal->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengirim proposal ini.');
        }

        // Hanya Draft, Revisi Verifikasi Fakultas, dan Direvisi yang bisa dikirim.
        // 'Direvisi' → kirim revisi (status 'Hasil Revisi'), bukan pengajuan baru.
        if (! in_array($proposal->status, ['Draft', 'Revisi Verifikasi Fakultas', 'Direvisi'], true)) {
            return back()->with('error', 'Proposal ini sudah tidak bisa dikirim (status: '.$proposal->status.').');
        }

        // Di luar masa hibah proposal tidak bisa dikirim.
        $periodeAktif = $this->activePeriod();
        if (! $periodeAktif) {
            return back()->with('error', 'Masa pengajuan proposal telah berakhir.');
        }

        if (! $proposal->skema) {
            return back()->with('error', 'Pilih skema hibah terlebih dahulu sebelum mengirim pengajuan.');
        }

        // Gate track periode (Tier 2, Tugas C): skema PkM hanya bisa
        // dikirim bila periode aktif mengizinkannya.
        if ($error = $this->cekTrackPeriode($proposal->skema, $periodeAktif)) {
            return back()->with('error', $error);
        }

        if (! $proposal->file_path) {
            // Disamakan dengan pesan file di pesanValidasiPengajuan() (bug #4):
            // "File proposal wajib diunggah." — tidak dikunci test lama.
            return back()->with('error', 'File proposal wajib diunggah.');
        }

        // F1 (Batch 1): target luaran wajib sebelum dikirim — draft
        // lama yang belum mengisinya harus dilengkapi lewat form edit.
        if (empty($proposal->target_luaran)) {
            return back()->with('error', 'Pilih target luaran terlebih dahulu sebelum mengirim pengajuan.');
        }

        // Data PkM harus lengkap sebelum dikirim (field-fieldnya
        // diisi lewat form edit; di jalur ini tidak ada isi ulang).
        if ($error = $this->cekKelengkapanPkm($proposal)) {
            return back()->with('error', $error);
        }

        $memberUserIds = $proposal->members()->whereNotNull('user_id')->pluck('user_id')->all();

        if ($error = $this->checkPengajuan($user, $proposal->skema, $memberUserIds, (int) $proposal->id)) {
            return back()->with('error', $error);
        }

        // Jumlah anggota = nama di kolom JSON `anggota` (sudah mencakup
        // anggota tanpa akun); bila kosong, pakai baris proposal_members.
        $jumlahAnggota = count((array) $proposal->anggota);
        if ($jumlahAnggota === 0) {
            $jumlahAnggota = $proposal->members()->count();
        }

        if ($error = $this->cekBatasTim($proposal->skema, $jumlahAnggota)) {
            return back()->with('error', $error);
        }

        // Anggota wajib Kompetisi saat kirim pengajuan; kirim revisi
        // (Direvisi) tidak dikunci aturan baru ini.
        if ($proposal->status !== 'Direvisi' && ($error = $this->cekAnggotaWajib($proposal->skema, $jumlahAnggota))) {
            return back()->with('error', $error);
        }

        // Batas 2 usulan PkM per dosen per periode (Tier 2, Tugas C).
        if ($proposal->skema->kategori === 'PkM'
            && ($error = $this->cekBatasUsulanPkm($user, $memberUserIds, $periodeAktif, (int) $proposal->id))
        ) {
            return back()->with('error', $error);
        }

        // Total RAB harus lebih dari 0. Bila ada item RAB, pakai
        // jumlahnya; bila tidak ada, pakai kolom biaya proposal.
        // Sebelumnya proposal bernilai Rp0 lolos selama masih ada
        // satu baris item RAB (berapa pun jumlahnya).
        $totalRab = $proposal->rabItems()->exists()
            ? (float) $proposal->rabItems()->sum('jumlah')
            : (float) $proposal->biaya;

        if ($totalRab <= 0) {
            return back()->with('error', 'Isi minimal satu komponen RAB dengan jumlah lebih dari 0 sebelum mengirim pengajuan.');
        }

        if ($proposal->skema->plafonBulat() > 0 && (float) $proposal->biaya > $proposal->skema->plafonBulat()) {
            return back()->with('error', 'Total RAB Rp '.number_format((float) $proposal->biaya, 0, ',', '.').' sudah melebihi plafon skema '.$proposal->skema->label().' (Rp '.number_format($proposal->skema->plafonBulat(), 0, ',', '.').') sebesar Rp '.number_format((float) $proposal->biaya - $proposal->skema->plafonBulat(), 0, ',', '.').'.');
        }

        // Batas per bucket RAB (Tier 2, Tugas B): dihitung dari item
        // RAB tersimpan. Bila proposal tidak punya item RAB, tidak
        // ada yang bisa dipetakan ke bucket sehingga cek dilewati.
        if ($proposal->rabItems()->exists()) {
            $errorRab = Setting::cekBatasRab(
                $proposal->rabItems()->get(['nama_komponen', 'jumlah'])->toArray(),
                Setting::trackSkema($proposal->skema)
            );
            if ($errorRab) {
                return back()->with('error', $errorRab);
            }
        }

        // Kunci baris proposal selama pengiriman dan periksa ulang
        // statusnya di dalam transaksi: dua kirim cepat berurutan
        // sebelumnya sama-sama membaca status Draft sebelum salah
        // satunya menulis, sehingga pengiriman ganda (undangan dan
        // notifikasi dobel) bisa lolos. Bila status sudah berubah,
        // kembalikan pesan yang sama seperti penjaga di atas.
        $gagal = null;

        DB::transaction(function () use ($proposal, $user, &$gagal) {
            $terkunci = Proposal::where('id', $proposal->id)->lockForUpdate()->firstOrFail();

            if (! in_array($terkunci->status, ['Draft', 'Revisi Verifikasi Fakultas', 'Direvisi'], true)) {
                $gagal = 'Proposal ini sudah tidak bisa dikirim (status: '.$terkunci->status.').';

                return;
            }

            if ($terkunci->status === 'Direvisi') {
                // Kirim revisi (F2): status 'Hasil Revisi', nomor
                // pengajuan lama dipertahankan, undangan anggota
                // TIDAK dikirim ulang (sudah dikonfirmasi).
                $terkunci->update(['status' => 'Hasil Revisi']);

                NotificationHelper::send(
                    (int) $user->id,
                    'Revisi Dikirim',
                    'Revisi proposal Anda berhasil dikirim dan menunggu penilaian ulang reviewer.',
                    'success',
                    $terkunci->id
                );
                $this->logActivity("Mengirim revisi proposal ID {$proposal->id} (status: Hasil Revisi)");

                return;
            }

            $terkunci->update([
                'status' => 'Dikirim',
                'no_pengajuan' => $this->generateNoPengajuan($terkunci),
            ]);

            $this->sendMemberInvitations($terkunci);
            NotificationController::notifyProposalSubmitted($user->id);
            $this->logActivity("Mengirim proposal ID {$proposal->id} (status: Dikirim)");
        });

        if ($gagal) {
            return back()->with('error', $gagal);
        }

        if ($proposal->fresh()->status === 'Hasil Revisi') {
            return redirect()->route('monitoring.proposalDikirim')
                ->with('success', 'Revisi berhasil dikirim! Proposal kembali ke antrean review (status: Hasil Revisi).');
        }

        return redirect()->route('monitoring.proposalDikirim')
            ->with('success', 'Proposal berhasil diajukan! Nomor pengajuan: '.$proposal->fresh()->no_pengajuan);
    }

    /**
     * Download File Proposal
     */
    public function download($id)
    {
        $proposal = \App\Models\Proposal::findOrFail($id);

        // A1: berkas proposal hanya boleh diunduh pihak yang berhak
        // atas proposal itu (ketua, anggota tim, reviewer yang
        // ditugaskan, lppm, dekan, kepala_lppm, admin).
        // Sebelumnya user login mana pun bisa mengunduh berkas
        // proposal orang lain hanya dengan menebak ID-nya.
        if (! $this->dapatMengaksesProposal($proposal, auth()->user())) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh berkas proposal ini.');
        }

        // Cek apakah file ada di disk public
        if (! $proposal->file_path || ! $this->diskBerkas($proposal->file_path)->exists($proposal->file_path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        $this->logActivity('Mendownload file proposal ID: '.$id);

        // Menggunakan Storage download lebih aman daripada response()->download(storage_path(...))
        return $this->diskBerkas($proposal->file_path)->download($proposal->file_path);
    }

    /**
     * Preview File Proposal (inline bila PDF/gambar, unduh bila bukan).
     * Otorisasi sama seperti download() (A1) — sebelumnya preview
     * juga terbuka untuk user login mana pun tanpa cek kepemilikan.
     */
    public function preview($id)
    {
        $proposal = \App\Models\Proposal::findOrFail($id);

        if (! $this->dapatMengaksesProposal($proposal, auth()->user())) {
            abort(403, 'Anda tidak memiliki izin untuk melihat berkas proposal ini.');
        }

        if (! $proposal->file_path) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        $this->logActivity('Melihat preview file proposal ID: '.$id);

        return $this->previewStoredFile(
            $proposal->file_path,
            basename($proposal->file_path),
            'proposal.download',
            ['id' => $id]
        );
    }

    /**
     * Assign Reviewer oleh Admin
     */
    public function assignReviewer(Request $request, $id)
    {
        $proposal = Proposal::findOrFail($id);

        // Gunakan after_or_equal:today agar tidak error gara-gara selisih jam/menit.
        // Batas atas tenggat (T7 uji manual regresi #12): paling lambat
        // 2 tahun dari sekarang — tahun tak wajar (mis. 202623) ditolak
        // validasi. Format yang diterima tidak berubah (datetime-local
        // 'Y-m-d\TH:i' seperti test yang ada).
        $request->validate([
            'reviewer_1' => 'required|exists:users,id',
            'reviewer_2' => 'required|exists:users,id',
            'review_deadline' => 'required|date|after_or_equal:today|before:'.now()->addYears(2)->format('Y-m-d'),
        ], [
            'reviewer_1.required' => 'Reviewer 1 harus dipilih dari list.',
            'reviewer_2.required' => 'Reviewer 2 harus dipilih dari list.',
            'review_deadline.after_or_equal' => 'Tenggat waktu tidak boleh tanggal yang sudah lewat.',
            'review_deadline.before' => 'Tenggat waktu tidak boleh lebih dari 2 tahun dari sekarang.',
        ]);

        // Proteksi tambahan
        // Proposal yang Lolos Verifikasi Fakultas boleh di-plotting, dan
        // proposal yang Sedang Direview boleh diganti reviewernya
        // (T5 uji manual regresi #12) — sebelumnya hanya Lolos
        // Administrasi. Status lain tetap ditolak.
        if (! in_array($proposal->status, ['Lolos Verifikasi Fakultas', 'Sedang Direview'], true)) {
            return back()->withInput()->with('error', 'Hanya proposal yang Lolos Verifikasi Fakultas atau Sedang Direview yang bisa di-plotting/diubah reviewernya (status: '.$proposal->status.').');
        }

        // Penjaga baru (T5): reviewer yang SUDAH mengirim review untuk
        // proposal ini tidak boleh diganti — sync() akan menghapus
        // penugasannya sementara review lamanya menggantung. Yang dicek
        // hanya reviewer yang benar-benar diganti (tidak ada di pasangan
        // baru); pengajuan ulang pasangan yang sama (mis. hanya mengubah
        // tenggat lewat form ini) tetap diizinkan.
        if ($proposal->status === 'Sedang Direview') {
            $reviewerLama = $proposal->reviewers->pluck('id')->all();
            $reviewerBaru = [(int) $request->reviewer_1, (int) $request->reviewer_2];
            $diganti = array_values(array_diff($reviewerLama, $reviewerBaru));

            if ($diganti !== [] && Review::where('proposal_id', $proposal->id)->where('putaran', $proposal->putaran_review)->whereIn('reviewer_id', $diganti)->exists()) {
                return back()->withInput()->with('error', 'Reviewer tidak bisa diganti karena sudah ada review yang masuk untuk proposal ini.');
            }
        }

        if ($request->reviewer_1 == $request->reviewer_2) {
            return back()->withInput()->with('error', 'Reviewer 1 dan 2 tidak boleh orang yang sama.');
        }

        if ($request->reviewer_1 == $proposal->user_id || $request->reviewer_2 == $proposal->user_id) {
            return back()->withInput()->with('error', 'Pemilik proposal tidak boleh menjadi reviewer sendiri.');
        }

        // Anggota tim proposal tidak boleh mereview proposal itu sendiri (blind review).
        $memberIds = $proposal->members()->whereNotNull('user_id')->pluck('user_id')->all();
        if (in_array((int) $request->reviewer_1, $memberIds, true) || in_array((int) $request->reviewer_2, $memberIds, true)) {
            return back()->withInput()->with('error', 'Anggota tim proposal tidak boleh menjadi reviewer proposal itu sendiri.');
        }

        // Kedua yang ditugaskan harus benar-benar berperan reviewer.
        // Sebelumnya validasi hanya exists:users,id sehingga pengaju,
        // admin, atau peran lain bisa ditugaskan sebagai reviewer.
        // Dicek di sini (bukan di Rule validasi) agar pesan errornya
        // tetap berupa flash 'error' seperti penjaga lain di atas.
        $calonReviewer = User::whereIn('id', [$request->reviewer_1, $request->reviewer_2])
            ->where('role', 'reviewer')
            ->count();
        if ($calonReviewer !== 2) {
            return back()->withInput()->with('error', 'Reviewer yang dipilih harus memiliki peran reviewer.');
        }

        // Eksekusi Simpan
        try {
            // Simpan ke tabel pivot
            $proposal->reviewers()->sync([$request->reviewer_1, $request->reviewer_2]);

            // Update data proposal
            $proposal->update([
                'review_deadline' => \Carbon\Carbon::parse($request->review_deadline),
                'status' => 'Sedang Direview',
            ]);

            // ===============================
            // ✅ NOTIF KE REVIEWER (langsung muncul di bell)
            // ===============================
            $deadlineWib = Carbon::parse($proposal->review_deadline)->timezone('Asia/Jakarta');

            $title = 'Tugas Review Proposal';
            $message = 'Anda ditugaskan mereview proposal "'.($proposal->judul ?? '-').'". '.
                'Tenggat penilaian: '.$deadlineWib->translatedFormat('d M Y H:i').' WIB.';

            NotificationHelper::send((int) $request->reviewer_1, $title, $message, 'info', $proposal->id);
            NotificationHelper::send((int) $request->reviewer_2, $title, $message, 'info', $proposal->id);

            // Plotting tercatat di sini juga (endpoint ini yang dipakai
            // halaman plotting LPPM): penugasan 2 reviewer + tenggat.
            $this->logActivity("Menugaskan reviewer untuk proposal ID {$id} (status: Sedang Direview)");

            return back()->with('success', 'Berhasil! Reviewer telah ditugaskan.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal memperpanjang tenggat review proposal ID '.$id.': '.$e->getMessage());

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperpanjang tenggat. Silakan coba lagi.');
        }
    }

    /**
     * Perpanjang tenggat review oleh admin/LPPM.
     *
     * Dipakai bila review_deadline sudah lewat (atau hampir lewat)
     * sementara proposal masih "Sedang Direview": tanpa ini reviewer
     * tidak bisa lagi membuka form isi-review maupun submit, dan
     * proposal mentok di tahap review. Berbeda dengan assignReviewer
     * (T5: plotting ulang dari "Lolos Verifikasi Fakultas" ATAU penggantian
     * reviewer dari "Sedang Direview"), method ini hanya mengubah
     * review_deadline — status, reviewer, dan review yang sudah
     * masuk tidak disentuh.
     */
    public function perpanjangTenggat(Request $request, $id)
    {
        $proposal = Proposal::findOrFail($id);

        // Pertahanan berlapis: route sudah memakai middleware
        // role:admin,lppm, tapi cek di sini juga mengikuti pola
        // setReview() agar pemanggilan langsung tetap tertolak.
        if (! in_array(auth()->user()->role, ['admin', 'lppm'], true)) {
            abort(403, 'Hanya admin atau LPPM yang boleh memperpanjang tenggat review.');
        }

        // Gunakan after_or_equal:today agar tidak error gara-gara selisih jam/menit.
        // Batas atas tenggat (T7 uji manual regresi #12): sama dengan
        // assignReviewer — paling lambat 2 tahun dari sekarang.
        $request->validate([
            'review_deadline' => 'required|date|after_or_equal:today|before:'.now()->addYears(2)->format('Y-m-d'),
        ], [
            'review_deadline.required' => 'Tenggat review baru wajib diisi.',
            'review_deadline.date' => 'Tenggat review baru harus berupa tanggal yang valid.',
            'review_deadline.after_or_equal' => 'Tenggat waktu tidak boleh tanggal yang sudah lewat.',
            'review_deadline.before' => 'Tenggat waktu tidak boleh lebih dari 2 tahun dari sekarang.',
        ]);

        // Hanya proposal yang sedang direview yang tenggatnya bisa
        // diperpanjang. Proposal "Lolos Verifikasi Fakultas" belum punya
        // tenggat berjalan — perpanjangannya lewat plotting ulang
        // via assignReviewer.
        if ($proposal->status !== 'Sedang Direview') {
            if ($proposal->status === 'Lolos Verifikasi Fakultas') {
                return back()->withInput()->with('error', 'Proposal yang Lolos Verifikasi Fakultas belum ditugaskan reviewer — gunakan plotting ulang (assignReviewer) untuk menetapkan tenggat.');
            }

            return back()->withInput()->with('error', 'Hanya proposal yang Sedang Direview yang tenggatnya bisa diperpanjang (status: '.$proposal->status.').');
        }

        $tenggatBaru = Carbon::parse($request->review_deadline);

        // Tenggat baru harus lebih lambat dari tenggat saat ini, bila
        // tenggat saat ini ada. Bila null, cukup tanggal di masa depan
        // (sudah dijamin validasi after_or_equal:today di atas).
        if ($proposal->review_deadline && $tenggatBaru->lessThanOrEqualTo($proposal->review_deadline)) {
            return back()->withInput()->with('error', 'Tenggat baru harus lebih lambat dari tenggat saat ini.');
        }

        $tenggatLama = $proposal->review_deadline
            ? Carbon::parse($proposal->review_deadline)->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB'
            : 'belum ada';

        try {
            // Hanya review_deadline yang diubah: status, reviewer,
            // dan review yang sudah disubmit tidak disentuh.
            $proposal->update([
                'review_deadline' => $tenggatBaru,
            ]);

            // ===============================
            // ✅ NOTIF KE REVIEWER (langsung muncul di bell)
            // ===============================
            $deadlineWib = Carbon::parse($proposal->review_deadline)->timezone('Asia/Jakarta');

            $title = 'Tenggat Review Diperpanjang';
            $message = 'Tenggat penilaian proposal "'.($proposal->judul ?? '-').'" diperpanjang hingga '.
                $deadlineWib->translatedFormat('d M Y H:i').' WIB.';

            foreach ($proposal->reviewers->pluck('id')->all() as $reviewerId) {
                NotificationHelper::send((int) $reviewerId, $title, $message, 'info', $proposal->id);
            }

            $this->logActivity("Memperpanjang tenggat review proposal ID {$id} dari {$tenggatLama} menjadi ".$deadlineWib->translatedFormat('d M Y H:i').' WIB oleh '.auth()->user()->username);

            return back()->with('success', 'Tenggat review berhasil diperpanjang hingga '.$deadlineWib->translatedFormat('d M Y H:i').' WIB.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal memperpanjang tenggat review proposal ID '.$id.': '.$e->getMessage());

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memperpanjang tenggat. Silakan coba lagi.');
        }
    }

    /**
     * Kembalikan proposal 'Hasil Revisi' ke reviewer yang sama untuk
     * dinilai kembali (F2, keputusan user 1 Des 2026).
     *
     * Alur: pengaju mengirim revisi atas keputusan Direvisi (status
     * 'Hasil Revisi') → admin/LPPM menetapkan tenggat baru →
     * proposal kembali 'Sedang Direview' dengan putaran_review +1.
     * Reviewer yang sama tetap ditugaskan; review putaran lama
     * dipertahankan sebagai riwayat (bukan dihapus) dan guard
     * "menilai sekali" + penghitung "Review Selesai" memakai
     * putaran berjalan, sehingga tiap reviewer bisa menilai ulang.
     */
    public function kembalikanKeReviewer(Request $request, $id)
    {
        $proposal = Proposal::findOrFail($id);

        // Pertahanan berlapis: route sudah memakai middleware
        // role:admin,lppm, tapi cek di sini juga mengikuti pola
        // setReview() agar pemanggilan langsung tetap tertolak.
        if (! in_array(auth()->user()->role, ['admin', 'lppm'], true)) {
            abort(403, 'Hanya admin atau LPPM yang boleh mengembalikan proposal ke reviewer.');
        }

        // Batas tenggat sama seperti assignReviewer / perpanjangTenggat.
        $request->validate([
            'review_deadline' => 'required|date|after_or_equal:today|before:'.now()->addYears(2)->format('Y-m-d'),
        ], [
            'review_deadline.required' => 'Tenggat penilaian baru wajib diisi.',
            'review_deadline.date' => 'Tenggat penilaian baru harus berupa tanggal yang valid.',
            'review_deadline.after_or_equal' => 'Tenggat waktu tidak boleh tanggal yang sudah lewat.',
            'review_deadline.before' => 'Tenggat waktu tidak boleh lebih dari 2 tahun dari sekarang.',
        ]);

        if ($proposal->status !== 'Hasil Revisi') {
            return back()->withInput()->with('error', 'Hanya proposal berstatus Hasil Revisi yang bisa dikembalikan ke reviewer (status: '.$proposal->status.').');
        }

        $reviewerIds = $proposal->reviewers->pluck('id')->all();

        if (count($reviewerIds) < 2) {
            return back()->withInput()->with('error', 'Proposal ini belum punya 2 reviewer ditugaskan — gunakan plotting (assignReviewer) untuk menugaskan reviewer terlebih dahulu.');
        }

        $putaranBaru = ((int) $proposal->putaran_review) + 1;
        $tenggatBaru = Carbon::parse($request->review_deadline);

        $proposal->update([
            'status' => 'Sedang Direview',
            'review_deadline' => $tenggatBaru,
            'putaran_review' => $putaranBaru,
        ]);

        $deadlineWib = $tenggatBaru->copy()->timezone('Asia/Jakarta');

        foreach ($reviewerIds as $reviewerId) {
            NotificationHelper::send(
                (int) $reviewerId,
                'Penilaian Ulang Proposal',
                'Proposal "'.($proposal->judul ?? '-').'" telah direvisi pengaju dan dikembalikan untuk dinilai kembali (putaran '.$putaranBaru.'). Tenggat penilaian: '.$deadlineWib->translatedFormat('d M Y H:i').' WIB.',
                'info',
                $proposal->id
            );
        }

        $this->logActivity("Mengembalikan proposal ID {$id} ke reviewer untuk penilaian ulang (putaran {$putaranBaru}, tenggat ".$deadlineWib->translatedFormat('d M Y H:i').' WIB) oleh '.auth()->user()->username);

        return back()->with('success', 'Proposal dikembalikan ke reviewer untuk penilaian ulang (putaran '.$putaranBaru.'). Tenggat baru: '.$deadlineWib->translatedFormat('d M Y H:i').' WIB.');
    }

    /**
     * Buka putaran 2 review untuk proposal PkM (Batch 3, butir 4,
     * revisi pasca-demo LPPM 7 Des 2026 — diputuskan user 8 Des
     * 2026): review PkM tetap 2 putaran. Putaran 1 desk review
     * (online) untuk semua proposal PkM; putaran 2 hanya untuk
     * proposal PkM dengan skor di bawah 6,5 ATAU yang tidak
     * melaporkan laporan kemajuan. Penelitian tetap 1 kali desk
     * review (tidak bisa masuk putaran 2).
     *
     * Syarat kelayakan ada di Proposal::butuhPutaranKeduaPkm():
     * PkM, status 'Review Selesai', putaran_review 1, dan salah
     * satu pemicu (skor rata-rata putaran 1 < 65 — pemetaan 6,5
     * skala 10 ke total skor skala 100, PERLU KONFIRMASI LPPM —
     * atau belum ada laporan kemajuan). Pembukaan putaran 2
     * dilakukan manual oleh LPPM/admin (bukan otomatis saat
     * review selesai), supaya LPPM yang menilai pemicunya.
     *
     * Mekanisme memakai kembali putaran_review (F2): review
     * putaran 1 dipertahankan sebagai riwayat, reviewer yang sama
     * menilai ulang di putaran 2, dan penghitung 'Review Selesai'
     * memakai putaran berjalan.
     */
    public function mulaiPutaranKeduaPkm(Request $request, $id)
    {
        $proposal = Proposal::findOrFail($id);

        // Pertahanan berlapis: route sudah memakai middleware
        // role:admin,lppm, tapi cek di sini juga mengikuti pola
        // setReview() agar pemanggilan langsung tetap tertolak.
        if (! in_array(auth()->user()->role, ['admin', 'lppm'], true)) {
            abort(403, 'Hanya admin atau LPPM yang boleh membuka putaran 2 review PkM.');
        }

        // Batas tenggat sama seperti kembalikanKeReviewer.
        $request->validate([
            'review_deadline' => 'required|date|after_or_equal:today|before:'.now()->addYears(2)->format('Y-m-d'),
        ], [
            'review_deadline.required' => 'Tenggat penilaian putaran 2 wajib diisi.',
            'review_deadline.date' => 'Tenggat penilaian putaran 2 harus berupa tanggal yang valid.',
            'review_deadline.after_or_equal' => 'Tenggat waktu tidak boleh tanggal yang sudah lewat.',
            'review_deadline.before' => 'Tenggat waktu tidak boleh lebih dari 2 tahun dari sekarang.',
        ]);

        if (! $proposal->butuhPutaranKeduaPkm()) {
            return back()->withInput()->with('error', 'Proposal ini tidak memenuhi syarat putaran 2 PkM (hanya proposal PkM yang selesai putaran 1 dengan skor rata-rata di bawah 6,5 atau belum melaporkan laporan kemajuan).');
        }

        $reviewerIds = $proposal->reviewers->pluck('id')->all();

        if (count($reviewerIds) < 1) {
            return back()->withInput()->with('error', 'Proposal ini belum punya reviewer ditugaskan — gunakan plotting (assignReviewer) untuk menugaskan reviewer terlebih dahulu.');
        }

        $putaranBaru = ((int) $proposal->putaran_review) + 1;
        $tenggatBaru = Carbon::parse($request->review_deadline);

        $proposal->update([
            'status' => 'Sedang Direview',
            'review_deadline' => $tenggatBaru,
            'putaran_review' => $putaranBaru,
        ]);

        $deadlineWib = $tenggatBaru->copy()->timezone('Asia/Jakarta');

        foreach ($reviewerIds as $reviewerId) {
            NotificationHelper::send(
                (int) $reviewerId,
                'Penilaian Putaran 2 PkM',
                'Proposal PkM "'.$proposal->judul.'" masuk putaran 2 review (putaran '.$putaranBaru.'). Tenggat penilaian: '.$deadlineWib->translatedFormat('d M Y H:i').' WIB.',
                'info',
                $proposal->id
            );
        }

        NotificationHelper::send(
            (int) $proposal->user_id,
            'Proposal PkM Masuk Putaran 2 Review',
            'Proposal PkM "'.$proposal->judul.'" masuk putaran 2 review.',
            'info',
            $proposal->id
        );

        $this->logActivity("Membuka putaran 2 review PkM untuk proposal ID {$id} (putaran {$putaranBaru}, tenggat ".$deadlineWib->translatedFormat('d M Y H:i').' WIB) oleh '.auth()->user()->username);

        return back()->with('success', 'Putaran 2 review PkM dibuka (putaran '.$putaranBaru.'). Tenggat baru: '.$deadlineWib->translatedFormat('d M Y H:i').' WIB.');
    }

    /**
     * Hapus Proposal
     */
    public function destroy($id)
    {
        $proposal = Proposal::findOrFail($id);
        $user = auth()->user();

        // 1. Jalur Khusus Admin (Admin bisa hapus siapa saja) dan
        // 2. Jalur Pengaju/Reviewer (Hanya bisa hapus milik sendiri).
        // Gunakan != (bukan !==) untuk menghindari bug tipe data String vs Integer.
        $bolehHapus = $user->role === 'admin' || $proposal->user_id == $user->id;

        if (! $bolehHapus) {
            return back()->with('error', "Anda tidak diizinkan menghapus proposal ini (Milik ID: {$proposal->user_id}).");
        }

        // Hanya Draft yang boleh dihapus. Proposal yang sudah berjalan
        // (Dikirim dan seterusnya) punya riwayat verifikasi, review,
        // dan keputusan — sebelumnya pemilik (dan admin) bisa
        // menghapus proposal berstatus apa pun beserta berkasnya.
        if ($proposal->status !== 'Draft') {
            return back()->with('error', 'Proposal dengan status '.$proposal->status.' tidak bisa dihapus.');
        }

        return $this->prosesHapus($proposal);
    }

    /**
     * Helper internal agar kode tidak duplikat
     */
    private function prosesHapus($proposal)
    {
        // Hapus file jika ada
        if ($proposal->file_path && $this->diskBerkas($proposal->file_path)->exists($proposal->file_path)) {
            $this->diskBerkas($proposal->file_path)->delete($proposal->file_path);
        }

        $proposal->delete();

        return back()->with('success', 'Proposal berhasil dihapus.');
    }

    /**
     * Cetak Review ke PDF — hanya pihak yang berhak atas proposal
     * itu (aturan yang sama dengan download berkas proposal).
     * Sebelumnya user login mana pun bisa mengunduh PDF hasil review
     * proposal orang lain hanya dengan menebak ID review-nya.
     */
    public function downloadReviewPdf($id)
    {
        $review = Review::with(['reviewer', 'proposal'])->findOrFail($id);

        if (! $review->proposal || ! $this->dapatMengaksesProposal($review->proposal, auth()->user())) {
            abort(403, 'Anda tidak memiliki izin untuk melihat hasil review ini.');
        }

        $data = ['reviews' => collect([$review]), 'is_pdf' => true];

        $pdf = Pdf::loadView('proposal.admin.hasil-review', $data);

        // Gunakan stream() agar muncul di tab baru browser
        return $pdf->setPaper('a4', 'portrait')->stream('Hasil-Review-'.$id.'.pdf');
    }

    /**
     * Preview PDF hasil review — stream() di downloadReviewPdf sudah
     * inline, jadi preview cukup mendelegasikan ke method itu.
     */
    public function previewReviewPdf($id)
    {
        return $this->downloadReviewPdf($id);
    }

    /**
     * Unduh dokumen gabungan proposal (Batch 2, butir D2, revisi
     * pasca-demo LPPM 7 Des 2026): satu PDF gaya YARSI berisi
     * halaman sistem (cover/identitas, judul, RAB per item, target
     * luaran, anggota), penanda berkas substansi yang diunggah, dan
     * halaman persetujuan LPPM/prodi-unit.
     *
     * BATASAN: DomPDF TIDAK bisa menggabungkan halaman PDF berkas
     * substansi yang sudah diunggah ke dalam dokumen ini — bagian
     * substansi hanya mencantumkan nama berkas + tautan unduhnya
     * (dan catatan itu juga tertulis di dalam dokumen). Menggabung
     * halaman PDF butuh pustaka merge (mis. FPDI/setasign/fpdi)
     * yang tidak ada di composer.lock.
     *
     * Akses: ketua pengusul, admin, lppm. Batch 3: Kepala LPPM
     * dan Dekan (hanya fakultasnya sendiri) juga boleh — keduanya
     * adalah pengesah dokumen ini (Bagian C) dan perlu memeriksa
     * pengesahannya tampil. Reviewer DITOLAK 403 — dokumen ini
     * memuat identitas pengusul (butir 27 / Item 6).
     * Pengaju lain 403; tamu dialihkan ke login (middleware auth).
     */
    public function downloadDokumenGabungan($id)
    {
        $proposal = Proposal::with(['user', 'fakultas', 'skema', 'periode', 'rabItems', 'members.user'])
            ->findOrFail($id);

        $user = auth()->user();

        $bolehUnduh = in_array($user->role, ['admin', 'lppm', 'kepala_lppm'], true)
            || (int) $proposal->user_id === (int) $user->id
            || ($user->role === 'dekan' && $user->fakultas_id
                && (int) $proposal->fakultas_prodi === (int) $user->fakultas_id);

        if (! $bolehUnduh) {
            abort(403, 'Anda tidak memiliki izin untuk mengunduh dokumen gabungan proposal ini.');
        }

        $track = Setting::trackSkema($proposal->skema);
        $batasRab = Setting::batasRab($track);

        // Kelompokkan item RAB per bucket panduan (satu sumber
        // kebenaran yang sama dengan cekBatasRab), lengkap dengan
        // subtotal per bucket. Item tanpa rincian satuan/volume/
        // harga satuan tetap tampil memakai jumlah tersimpannya.
        $rabPerBucket = [];
        foreach ($batasRab['aturan'] as $aturan) {
            $rabPerBucket[$aturan['bucket']] = ['label' => $aturan['label'], 'items' => [], 'subtotal' => 0.0];
        }

        $grandTotal = 0.0;

        foreach ($proposal->rabItems as $item) {
            $jumlah = $item->jumlah !== null
                ? (float) $item->jumlah
                : ((float) ($item->volume ?? 0) * (float) ($item->harga_satuan ?? 0));
            $bucket = Setting::kategoriKomponenRab((string) $item->nama_komponen, $track);

            if (! isset($rabPerBucket[$bucket])) {
                $rabPerBucket[$bucket] = ['label' => $bucket, 'items' => [], 'subtotal' => 0.0];
            }

            $rabPerBucket[$bucket]['items'][] = ['item' => $item, 'jumlah' => $jumlah];
            $rabPerBucket[$bucket]['subtotal'] += $jumlah;
            $grandTotal += $jumlah;
        }

        // Bila belum ada item RAB tersimpan, total memakai kolom biaya.
        if ($proposal->rabItems->isEmpty()) {
            $grandTotal = (float) ($proposal->biaya ?? 0);
        }

        // Riwayat keputusan pendanaan dari log aktivitas admin
        // (pola yang sama dengan tinjau()): tidak ada kolom
        // keputusan_at di proposals, jadi tanggal + pencatat
        // keputusan diambil dari entri log terbaru "Admin mengubah
        // status proposal ID ... menjadi: ...".
        $logKeputusan = ActivityLog::where('activity', 'like', '%proposal ID '.$proposal->id.' menjadi:%')
            ->with('user')
            ->latest()
            ->first();

        $keputusanTercatat = null;
        if ($logKeputusan !== null && preg_match('/menjadi:\s*(.+?)\s*$/', (string) $logKeputusan->activity, $cocok)) {
            $keputusanTercatat = trim($cocok[1]);
        }

        // Kolom string proposals.periode menutupi relasi periode()
        // di akses $proposal->periode, jadi nama periode diambil
        // dari relasi yang sudah di-eager-load (getRelation), lalu
        // jatuh ke kolom string bila relasi tidak ada.
        $periodeLabel = $proposal->getRelation('periode')?->nama
            ?? $proposal->getAttribute('periode')
            ?? '-';

        $pdf = Pdf::loadView('proposal.dokumen-gabungan', [
            'proposal' => $proposal,
            'is_pdf' => true,
            'track' => $track,
            'periodeLabel' => $periodeLabel,
            'rabPerBucket' => $rabPerBucket,
            'rabGrandTotal' => $grandTotal,
            'logKeputusan' => $logKeputusan,
            'keputusanTercatat' => $keputusanTercatat,
        ]);

        $nomor = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) ($proposal->no_pengajuan ?: 'EH-'.$proposal->id));

        return $pdf->setPaper('a4', 'portrait')->stream('Dokumen-Gabungan-'.$nomor.'.pdf');
    }

    // --- View Monitoring Methods ---

    // Sesuaikan nama function dengan Route (perluDireview)
    public function perluDireview()
    {
        $user = auth()->user();

        // Inisialisasi Query
        $query = Proposal::with(['reviewers', 'user']);

        // Halaman antrean plotting/review (keputusan audit #10):
        // staf (admin, lppm, dekan, kepala_lppm) melihat
        // antrean yang perlu diplot / sedang direview; reviewer hanya
        // yang ditugaskan kepadanya. Pengaju ditolak — ia memantau
        // proposalnya lewat Status Proposal. Sebelumnya pengaju (dan
        // staf selain admin) melihat SEMUA proposal di sini karena
        // tidak ada cabang else.
        if (in_array($user->role, self::ROLE_STAF_MONITORING, true)) {
            // Staf bisa melihat semua yang perlu diplot atau sedang direview.
            // 'Lolos Verifikasi Fakultas' wajib ada: endpoint assignReviewer hanya
            // menerima proposal berstatus itu, jadi tanpa status ini form
            // plotting di halaman ini tidak pernah terisi (uji ke-5d butir 8).
            $query->whereIn('status', ['Dikirim', 'Perlu Direview', 'Lolos Verifikasi Fakultas', 'Sedang Direview', 'Hasil Revisi']);
        } elseif ($user->role === 'reviewer') {
            // Reviewer HANYA melihat proposal yang ditugaskan kepadanya
            // DAN belum ia nilai pada putaran berjalan (16 Des 2026):
            // halaman ini adalah antrean "menunggu penilaian saya",
            // jadi yang sudah dinilai tidak tampil lagi di sini
            // (tetap terlihat di Sedang Direview / Daftar Review).
            $query->where('status', 'Sedang Direview')
                ->whereHas('reviewers', function ($q) use ($user) {
                    $q->where('reviewer_id', $user->id);
                })
                ->whereDoesntHave('reviews', function ($q) use ($user) {
                    $q->where('reviewer_id', $user->id)
                        ->whereColumn('reviews.putaran', 'proposals.putaran_review');
                });
        } else {
            abort(403, 'Halaman ini hanya untuk staf LPPM dan reviewer yang ditugaskan.');
        }

        $proposals = $query->latest()->get();
        $reviewers = User::where('role', 'reviewer')->orderBy('name')->get();

        // Kandidat reviewer per proposal (F2 uji manual 29 Nov 2026):
        // form plotting di halaman ini memakai <select> native yang
        // dirender dari $kandidat — pola yang sama dengan
        // ProposalReviewerController@plotting (D2, d65e03b). Sebelumnya
        // halaman ini hanya memakai textbox + autocomplete JS, jadi
        // perbaikan D2 tidak sampai ke sini (terlewat, bukan sengaja
        // berbeda: tidak ada alasan kode yang membedakan kedua form —
        // keduanya POST ke assignReviewer yang sama).
        $kandidat = [];
        $jumlahKandidat = [];
        $penilai = new ProposalReviewerController;
        foreach ($proposals as $proposal) {
            $kandidat[$proposal->id] = $penilai->candidatesFor($proposal);
            $jumlahKandidat[$proposal->id] = $penilai->jumlahKandidat($proposal);

            // Sedang Direview: reviewer yang sedang ditugaskan harus
            // tetap bisa dipilih di form ubah reviewer (T5 uji manual
            // regresi #12) — candidatesFor sengaja mengeluarkan yang
            // sudah ditugaskan.
            if ($proposal->status === 'Sedang Direview') {
                $sudahAda = $kandidat[$proposal->id]->map(fn ($k) => $k['user']->id)->all();
                foreach ($proposal->reviewers as $rev) {
                    if (! in_array($rev->id, $sudahAda, true)) {
                        $kandidat[$proposal->id]->push(['user' => $rev, 'skor' => 0, 'alasan' => ['Reviewer saat ini']]);
                    }
                }
            }
        }

        return view('proposal.proposal-perlu-direview', compact('proposals', 'reviewers', 'kandidat', 'jumlahKandidat'));
    }

    public function proposalSedangDireview()
    {
        // Halaman monitoring review (keputusan audit #10): staf
        // melihat semua yang sedang direview, reviewer hanya yang
        // ditugaskan kepadanya, pengaju ditolak (ia memantau status
        // proposalnya lewat Status Proposal). Sebelumnya halaman ini
        // menampilkan semua proposal ke semua role tanpa pembatasan.
        $user = auth()->user();

        if ($user->role === 'reviewer') {
            $query = Proposal::where('status', 'Sedang Direview')
                ->whereHas('reviewers', function ($q) use ($user) {
                    $q->where('proposal_reviewers.reviewer_id', $user->id);
                });
        } elseif (in_array($user->role, self::ROLE_STAF_MONITORING, true)) {
            $query = Proposal::where('status', 'Sedang Direview');
        } else {
            abort(403, 'Halaman ini hanya untuk staf LPPM dan reviewer yang ditugaskan.');
        }

        $proposals = $query->with(['reviewers', 'reviews'])
            ->latest()
            ->get();

        return view('proposal.proposal-sedang-direview', compact('proposals'));
    }

    public function reviewSelesai()
    {
        // Daftar monitoring (keputusan audit #10): staf melihat
        // semua, pengaju hanya proposalnya sendiri, reviewer hanya
        // yang ditugaskan kepadanya. Kondisi OR dibungkus closure
        // agar pembatasan role (AND) berlaku untuk kedua cabangnya —
        // tanpa bungkus ini, 'Review Selesai' milik siapa pun lolos
        // karena AND mengikat lebih kuat daripada OR.
        // H4 (Batch 2): 'Menunggu Keputusan' ikut tampil di sini —
        // proposal yang sudah diranking LPPM tapi belum diputuskan
        // Yayasan tetap dipantau/diputuskan dari halaman ini (dan
        // status_pendanaan-nya masih 'Proses', jadi cabang orWhereIn
        // di bawah tidak menangkapnya).
        $proposals = $this->batasiDaftarMonitoring(
            Proposal::where(function ($q) {
                $q->whereIn('status', ['Review Selesai', 'Menunggu Keputusan'])
                    ->orWhereIn('status_pendanaan', ['Disetujui', 'Ditolak', 'Direvisi']);
            })
        )
            ->with(['user', 'reviews.reviewer'])
            ->latest('updated_at')
            ->get();

        return view('proposal.proposal-selesai', compact('proposals'));
    }

    public function proposalDitolak()
    {
        // Daftar monitoring (keputusan audit #10): staf melihat
        // semua, pengaju hanya proposalnya sendiri, reviewer hanya
        // yang ditugaskan kepadanya.
        $proposals = $this->batasiDaftarMonitoring(
            Proposal::where('status', 'Ditolak')
        )->latest()->get();

        return view('proposal.proposal-ditolak', compact('proposals'));
    }

    public function proposalDirevisi()
    {
        // Daftar monitoring (keputusan audit #10): staf melihat
        // semua, pengaju hanya proposalnya sendiri, reviewer hanya
        // yang ditugaskan kepadanya.
        $proposals = $this->batasiDaftarMonitoring(
            Proposal::whereIn('status', ['Ditolak', 'Direvisi', 'Revisi Verifikasi Fakultas', 'Revisi'])
        )->latest()->get();

        return view('proposal.proposal-direvisi', compact('proposals'));
    }

    // Fungsi untuk Proposal Disetujui
    public function proposalDisetujui()
    {
        // Halaman monitoring (menu Verifikasi, untuk dekan + admin):
        // menampilkan SEMUA proposal berstatus 'Disetujui', bukan hanya
        // milik pengguna yang login. Sebelumnya query difilter
        // user_id = pengguna login, sehingga dekan — yang tidak
        // pernah menjadi pemilik proposal — selalu melihat halaman kosong
        // ("Belum ada proposal yang disetujui") meski ada proposal
        // Disetujui. Pola ini sama dengan halaman monitoring lain
        // (proposalDitolak, proposalSedangDireview, reviewSelesai) yang
        // tidak memfilter pemilik.
        //
        // Keputusan audit #10: staf tetap melihat semua; pengaju
        // tetap bisa membuka halaman ini (terbukti di uji web:
        // pengaju melihat proposalnya sendiri di sini) tapi HANYA
        // proposalnya sendiri — sebelumnya pengaju melihat proposal
        // Disetujui milik semua orang. Reviewer hanya yang ditugaskan
        // kepadanya.
        $proposals = $this->batasiDaftarMonitoring(
            Proposal::where('status', 'Disetujui')
        )
            ->with(['reviewers', 'user']) // Eager loading untuk menampilkan nama reviewer + pengusul
            ->latest()
            ->get();

        return view('proposal.proposal-disetujui', compact('proposals'));
    }

    // Tambahkan juga fungsi ini jika belum ada (antisipasi error berikutnya)
    public function proposalSelesai()
    {
        // Metode ini tidak punya route (route /proposal-selesai
        // memakai reviewSelesai()), tapi tetap dibatasi sama seperti
        // reviewSelesai (keputusan audit #10) bila suatu saat di-route.
        $proposals = $this->batasiDaftarMonitoring(
            Proposal::whereIn('status', [
                'Review Selesai',
                // H4 (Batch 2): proposal yang sudah diranking tapi
                // belum diputuskan Yayasan tetap tampil di sini.
                'Menunggu Keputusan',
                'Disetujui',
                'Ditolak',
                'Selesai',
            ])
        )
            ->latest()
            ->get();

        return view('proposal.proposal-selesai', compact('proposals'));
    }

    public function hasilRevisi()
    {
        // Daftar monitoring (keputusan audit #10): staf melihat
        // semua, pengaju hanya proposalnya sendiri, reviewer hanya
        // yang ditugaskan kepadanya.
        $proposals = $this->batasiDaftarMonitoring(
            Proposal::where('status', 'Hasil Revisi')
        )->latest()->get();

        return view('proposal.hasil-review', compact('proposals'));
    }

    public function keputusan(Request $request, $id)
    {
        $proposal = Proposal::findOrFail($id);

        // Nilai 'Review Selesai' dikeluarkan dari pilihan yang sah:
        // itu status alur, bukan keputusan pendanaan, dan sebelumnya
        // bisa dipakai untuk menandai review selesai tanpa ada review.
        // 'Menunggu Keputusan' (H4, Batch 2) adalah langkah ranking:
        // LPPM meranking proposal yang sudah selesai direview, lalu
        // admin mencatatnya di sini sebelum Yayasan memutuskan.
        // Batch 3: 'Direvisi' DIHAPUS dari pilihan keputusan akhir
        // (final hanya Disetujui / Ditolak, agar tidak revisi tanpa
        // selesai). Alur revisi saat proses review (status proposal
        // 'Direvisi' → kirim revisi → 'Hasil Revisi' →
        // kembalikanKeReviewer) TETAP ADA untuk proposal yang sudah
        // berstatus Direvisi dari sebelum Batch 3; hanya saja tidak
        // ada lagi keputusan akhir baru yang menciptakannya. Catatan
        // revisi lama tetap tersimpan di kolom catatan_revisi dan
        // tetap tampil di dashboard pengaju.
        $request->validate([
            'status_pendanaan' => 'required|string|in:Disetujui,Ditolak,Menunggu Keputusan',
        ]);

        // H4 (Batch 2, revisi pasca-demo LPPM 7 Des 2026):
        // keputusan pendanaan adalah kewenangan Yayasan — LPPM
        // hanya meranking. Alurnya:
        //   Review Selesai -> Menunggu Keputusan -> Disetujui /
        //   Ditolak.
        // Ranking hanya dari 'Review Selesai'; keputusan akhir
        // boleh dicatat dari 'Review Selesai' (perilaku lama) maupun
        // dari 'Menunggu Keputusan'. Pesan penolakan untuk keputusan
        // akhir dipertahankan verbatim (ada tes yang mengandalkannya).
        $keputusan = $request->status_pendanaan;
        $isRanking = $keputusan === 'Menunggu Keputusan';

        // Batch 3: ranking boleh dilakukan Kepala LPPM (saat itulah
        // ia mengesahkan — lihat bawah), tetapi keputusan akhir
        // tetap kewenangan admin (mencatat keputusan Yayasan).
        // Route sudah mengizinkan admin + kepala_lppm; tolak
        // keputusan akhir dari kepala_lppm di sini.
        if (! $isRanking && auth()->user()->role !== 'admin') {
            abort(403, 'Hanya admin yang boleh mencatat keputusan akhir pendanaan.');
        }

        if ($isRanking) {
            if ($proposal->status !== 'Review Selesai') {
                return redirect()->back()->with('error', 'Proposal hanya bisa diranking setelah review selesai (status saat ini: '.$proposal->status.').');
            }
        } elseif (! in_array($proposal->status, ['Review Selesai', 'Menunggu Keputusan'], true)) {
            return redirect()->back()->with('error', 'Rangkuman pendanaan hanya bisa dicatat setelah review selesai (status saat ini: '.$proposal->status.').');
        }

        // Kedua reviewer yang ditugaskan harus sudah mengirim review
        // (putaran berjalan — review putaran lama tidak dihitung,
        // karena penilaian ulang belum tentu selesai).
        $jumlahReviewer = $proposal->reviewers()->count();
        $jumlahReview = $proposal->reviews()->where('putaran', $proposal->putaran_review)->count();
        if ($jumlahReview < 1 || $jumlahReview < $jumlahReviewer) {
            return redirect()->back()->with('error', 'Rangkuman pendanaan menunggu semua reviewer mengirim review ('.$jumlahReview.' dari '.$jumlahReviewer.' review masuk).');
        }

        // 2. Update status utama agar tidak hilang dari query 'whereIn' halaman Selesai.
        // Ranking (H4): status alur maju ke 'Menunggu Keputusan'
        // sementara status_pendanaan tetap 'Proses' — pendanaan
        // BELUM diputuskan (yang memutuskan adalah Yayasan).
        // 'Proses' ditulis eksplisit: setelah putaran revisi,
        // status_pendanaan bisa masih 'Direvisi' dari putaran lama
        // (ReviewerController::updateProposalStatus hanya mengubah
        // status, bukan status_pendanaan).
        // Keputusan akhir (perilaku lama): status dan
        // status_pendanaan sama-sama menjadi keputusan itu.
        if ($isRanking) {
            $proposal->status = 'Menunggu Keputusan';
            $proposal->status_pendanaan = 'Proses';

            // Batch 3: pengesahan Kepala LPPM dicatat saat ranking
            // selesai — HANYA bila yang meranking memang Kepala
            // LPPM. Ranking oleh admin tidak mengisi pengesahan ini
            // (namanya akan salah orang); Bagian C menampilkan
            // 'Belum disahkan' sampai Kepala LPPM mengesahkan.
            if (auth()->user()->role === 'kepala_lppm') {
                $proposal->disahkan_kepala_lppm_oleh = auth()->user()->name;
                $proposal->disahkan_kepala_lppm_pada = now();
            }
        } else {
            $proposal->status = $keputusan;
            $proposal->status_pendanaan = $keputusan;
        }

        // 3. Catatan revisi (temuan uji manual #18) hanya berlaku
        // untuk keputusan Direvisi — karena Direvisi tidak lagi
        // bisa dipilih (Batch 3), setiap keputusan yang dicatat di
        // sini mengosongkan catatan revisi lama supaya tidak tampil
        // sebagai revisi yang masih diminta.
        $proposal->catatan_revisi = null;

        $proposal->save();

        // M4 (uji manual #20): keputusan pendanaan sebelumnya tidak
        // mengirim notifikasi sama sekali, sehingga pengaju tidak
        // tahu proposalnya sudah diputuskan. Kirim satu notifikasi
        // ke pemilik proposal (satu keputusan per putaran review,
        // jadi satu pengiriman sudah cukup). Ranking (H4) juga
        // diberitahukan — pengaju perlu tahu proposalnya kini
        // menunggu keputusan Yayasan.
        [$judulNotif, $pesanNotif, $tipeNotif] = match ($keputusan) {
            'Disetujui' => ['Proposal Disetujui', 'Selamat! Proposal "'.$proposal->judul.'" telah disetujui.', 'success'],
            'Ditolak' => ['Proposal Ditolak', 'Proposal "'.$proposal->judul.'" ditolak.', 'warning'],
            'Menunggu Keputusan' => ['Proposal Menunggu Keputusan Yayasan', 'Proposal "'.$proposal->judul.'" telah selesai direview dan diranking; kini menunggu keputusan Yayasan.', 'info'],
        };
        NotificationHelper::send((int) $proposal->user_id, $judulNotif, $pesanNotif, $tipeNotif, $proposal->id);

        if (method_exists($this, 'logActivity')) {
            $this->logActivity("Admin mengubah status proposal ID {$id} menjadi: ".$request->status_pendanaan);
        }

        return redirect()->back()->with('success', $isRanking
            ? 'Proposal telah diranking dan menunggu keputusan Yayasan.'
            : 'Rangkuman pendanaan berhasil disimpan!');
    }

    public function setReview($id)
    {
        $proposal = Proposal::findOrFail($id);

        // Route ini tidak punya middleware role (hanya auth), sehingga
        // sebelumnya user login mana pun bisa memindahkan proposal
        // apa pun ke Sedang Direview. Hanya admin/LPPM yang boleh.
        if (! in_array(auth()->user()->role, ['admin', 'lppm'], true)) {
            abort(403, 'Hanya admin atau LPPM yang boleh memindahkan proposal ke tahap review.');
        }

        // Hanya dari status pra-review. Pemindahan ini tetap melewati
        // plotting (tidak menugaskan reviewer) — lihat laporan audit
        // bila alur ini masih dipakai, karena proposal Sedang Direview
        // tanpa reviewer tidak akan pernah selesai direview.
        if (! in_array($proposal->status, ['Lolos Verifikasi Fakultas', 'Perlu Direview'], true)) {
            return redirect()->route('monitoring.proposalPerluDireview')
                ->with('error', 'Hanya proposal yang Lolos Verifikasi Fakultas yang bisa dipindahkan ke tahap review (status: '.$proposal->status.').');
        }

        // Ubah status agar masuk ke kategori "Perlu Direview"
        $proposal->status = 'Sedang Direview';
        $proposal->save();

        // Alihkan ke route halaman "Proposal Perlu Direview"
        return redirect()->route('monitoring.proposalPerluDireview')
            ->with('success', 'Proposal telah dipindahkan ke daftar review.');
    }

    public function tinjau($id)
    {
        $proposal = Proposal::with(['user', 'reviewers', 'reviews.reviewer', 'verifications.verifikator', 'rabItems', 'periode'])->findOrFail($id);

        // Halaman detail proposal sebelumnya terbuka untuk user login
        // mana pun tanpa cek kepemilikan — pakai aturan akses yang
        // sama dengan download/preview berkas (A1).
        if (! $this->dapatMengaksesProposal($proposal, auth()->user())) {
            abort(403, 'Anda tidak memiliki izin untuk melihat proposal ini.');
        }

        // Apakah user login boleh memverifikasi proposal ini di
        // halaman ini (Batch 3): Dekan fakultas pengusul, atau LPPM
        // (override). Dipakai blade untuk menampilkan formulir
        // verifikasi fakultas.
        $userLogin = auth()->user();
        $bisaVerifikasiFakultas = $proposal->status === 'Dikirim' && (
            $userLogin->role === 'lppm'
            || ($userLogin->role === 'dekan' && $userLogin->fakultas_id
                && (int) $proposal->fakultas_prodi === (int) $userLogin->fakultas_id)
        );

        // Riwayat keputusan pendanaan dari log aktivitas admin. Pola LIKE
        // dengan ' menjadi:' tepat setelah ID mencegah kecocokan dengan ID
        // lain (mis. ID 1 vs 12) dan mengecualikan log unduhan
        // ("Mendownload file proposal ID: ...").
        $riwayatKeputusan = ActivityLog::where('activity', 'like', '%proposal ID '.$proposal->id.' menjadi:%')
            ->with('user')
            ->latest()
            ->get();

        return view('proposal.tinjau-proposal', compact('proposal', 'riwayatKeputusan', 'bisaVerifikasiFakultas'));
    }

    public function daftarReview(Request $request)
    {
        $user = Auth::user();

        // Daftar review (keputusan audit #10): pengaju ditolak —
        // sebelumnya pengaju melihat SEMUA proposal beserta
        // reviewernya di sini. Staf melihat semua; reviewer hanya
        // yang ditugaskan kepadanya (sudah ada di bawah).
        if ($user->role === 'pengaju') {
            abort(403, 'Halaman ini hanya untuk staf LPPM dan reviewer yang ditugaskan.');
        }

        $query = Proposal::with(['user', 'reviewers']);

        if ($user->role === 'reviewer') {
            // HANYA menampilkan proposal yang ditugaskan ke reviewer ini
            $query->whereHas('reviewers', function ($q) use ($user) {
                $q->where('reviewer_id', $user->id);
            });

            // Opsional: Hanya tampilkan yang statusnya sedang dalam tahap review
            $query->whereIn('status', ['Perlu Direview', 'Sedang Direview', 'Review Selesai']);
        }

        $proposals = $query->latest()->get();

        return view('admin.daftar_review', compact('proposals'));
    }

    // ===============================
    // ✅ FIX ROUTE MONITORING
    // ===============================
    public function dikirim(Request $request)
    {
        $tahun = $this->tahunFilter($request);
        $user = auth()->user();
        $role = $user->role;

        $list_fakultas = Fakultas::all();
        $all_dosen = User::whereIn('role', ['pengaju', 'reviewer'])->get();

        // --- LOGIKA MASA HIBAH ---
        $now = now();
        $isMasaHibah = DB::table('hibah_periods')
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->exists();
        // -------------------------

        $query = Proposal::with(['fakultas', 'user', 'skema'])
            ->whereYear('created_at', $tahun)
            ->where('status', 'Dikirim');

        if ($role === 'pengaju' || $role === 'reviewer') {
            $query->where('user_id', $user->id);
        }

        $proposals = $query->latest()->get();

        return view('proposal.daftar_proposal', compact(
            'proposals',
            'tahun',
            'role',
            'list_fakultas',
            'all_dosen',
            'isMasaHibah'
        ));
    }

    // Alias biar nama method di route aman (kalau route pakai sedangDireview/disetujui/ditolak)
    public function sedangDireview()
    {
        return $this->proposalSedangDireview();
    }

    public function disetujui()
    {
        return $this->proposalDisetujui();
    }

    public function ditolak()
    {
        return $this->proposalDitolak();
    }
}
