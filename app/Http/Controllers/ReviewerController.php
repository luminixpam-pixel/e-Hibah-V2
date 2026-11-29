<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Models\ActivityLog;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
// ⬅️ WAJIB INI
use Illuminate\Support\Facades\Auth; // ✅ TAMBAH INI (buat notif bell)

class ReviewerController extends Controller
{
    /**
     * Bobot tiap komponen penilaian review (urutan sesuai form
     * isi-review). Satu-satunya sumber bobot: form dan perhitungan
     * total memakai konstanta ini.
     */
    public const BOBOT_PENILAIAN = [5, 5, 5, 3, 5, 5, 10];

    /**
     * Skala nilai akhir review: total mentah (maks Σ bobot × 5 = 190)
     * dinormalisasi ke 0–500. Skala ini yang dipakai rentang kategori,
     * skor tersimpan, dan rata-rata di halaman review selesai.
     */
    public const SKALA_NILAI_AKHIR = 500;

    /**
     * Hitung total nilai akhir (0–500) dari 7 nilai komponen (0–5).
     * Rumus: round((Σ nilai_i × bobot_i) / 190 × 500). Backend
     * menghitung ulang dari komponen — angka yang ditampilkan JS di
     * form hanya tampilan, form tidak mengirim total.
     */
    public static function hitungTotalNilai(array $nilai): int
    {
        $totalMentah = 0;

        foreach (self::BOBOT_PENILAIAN as $index => $bobot) {
            $totalMentah += ((int) ($nilai[$index] ?? 0)) * $bobot;
        }

        $maksMentah = 5 * array_sum(self::BOBOT_PENILAIAN);

        return (int) round(($totalMentah / $maksMentah) * self::SKALA_NILAI_AKHIR);
    }

    /**
     * Kategori nilai akhir pada skala 0–500. Rentang menutup tanpa
     * celah: 0–100 Sangat Kurang, 101–200 Kurang, 201–300 Sedang,
     * 301–400 Baik, 401–500 Baik Sekali. (Sebelumnya rentang di form
     * menulis "Sangat Kurang: 0–90" sehingga skor 91–100 tidak
     * punya kategori.)
     */
    public static function kategoriNilai(int $skor): string
    {
        if ($skor >= 401) {
            return 'Baik Sekali';
        }

        if ($skor >= 301) {
            return 'Baik';
        }

        if ($skor >= 201) {
            return 'Sedang';
        }

        if ($skor >= 101) {
            return 'Kurang';
        }

        return 'Sangat Kurang';
    }

    /**
     * Helper internal untuk mencatat log aktivitas pengguna
     * (pola yang sama dengan ProposalController::logActivity).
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
     * Ambil daftar reviewer (buat search di admin) - DIPANGGIL VIA AJAX
     */
    public function searchReviewer(Request $request)
    {
        $q = $request->q;

        // ✅ ADMIN: boleh cari user siapa saja
        if (Auth::check() && Auth::user()->role === 'admin') {
            $users = User::where('name', 'like', "%$q%")
                ->select('id', 'name', 'role')
                ->limit(10)
                ->get();

            return response()->json($users);
        }

        // ✅ DEFAULT: hanya role reviewer
        $reviewers = User::where('role', 'reviewer')
            ->where('name', 'like', "%$q%")
            ->select('id', 'name')
            ->limit(10)
            ->get();

        return response()->json($reviewers);
    }

    /**
     * ✅ ADMIN: halaman list user untuk dijadikan reviewer
     * ✅ REVIEWER: halaman list proposal yang ditugaskan
     */
    public function index(Request $request)
    {
        if (Auth::check() && Auth::user()->role === 'admin') {
            // Pencarian SERVER-SIDE (defect D6 uji regresi 29 Nov 2026):
            // sebelumnya kolom pencarian hanya memfilter 20 baris
            // halaman aktif di sisi klien (JS keyup) dan ?search=
            // diabaikan, sehingga pengguna di halaman lain tidak
            // pernah ditemukan. Pola yang sama dengan /admin/users
            // (AdminController@indexUsers): filter query berdasarkan
            // nama/username/email/NIDN + paginate + withQueryString.
            // Kolom NIP tidak ada di tabel users (hanya `nidn`, yang
            // juga ditampilkan di kolom "NIDN / NIP"), jadi NIP tidak
            // bisa dicari.
            $search = trim((string) $request->input('search', ''));

            // F12 (uji manual 29 Nov 2026): kolom "Program Studi"
            // menampilkan 'Teknik Informatika' untuk SEMUA pengguna
            // karena seeder mengisi kolom program_studi dengan nilai
            // konstan itu, sementara data prodi pengguna yang
            // sebenarnya tersimpan di kolom string `fakultas`
            // (penempatan, mis. 'S1 - Kedokteran'). Relasi
            // User::fakultas() dimuat di sini supaya kolom "Fakultas"
            // bisa memakai nama fakultas sungguhan; akses relasinya
            // lewat getRelationValue() karena atribut string
            // `fakultas` membayangi nama relasi yang sama
            // ($u->fakultas selalu mengembalikan string, bukan model).
            // Nilai tampil dihitung di bawah (namaFakultasTampil /
            // programStudiTampil) agar blade tidak perlu tahu
            // soal bayangan atribut dan pola penempatan.
            $users = User::query()
                ->with('fakultas')
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('nidn', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString();

            // F12: hitung nilai tampil per baris (lihat
            // namaFakultasTampil / programStudiTampil di bawah).
            // Atribut tampil ini hanya untuk view ini — tidak
            // disimpan ke database.
            $users->getCollection()->each(function ($u) {
                $u->setAttribute('fakultas_tampil', $this->namaFakultasTampil($u));
                $u->setAttribute('program_studi_tampil', $this->programStudiTampil($u));
            });

            return view('reviewer.pilih-reviewer', compact('users', 'search'));
        }

        // ✅ kalau reviewer buka menu reviewer
        // Auth::id() = username, bukan users.id — pakai Auth::user()->id.
        $proposals = Proposal::with('reviewers')
            ->whereHas('reviewers', function ($q) {
                $q->where('users.id', Auth::user()->id);
            })
            ->orderBy('review_deadline', 'asc')
            ->get();

        // View 'proposal-perlu-direview' tidak ada di disk -> halaman 500.
        // File yang ada: 'proposal/proposal-perlu-direview.blade.php'.
        return view('proposal.proposal-perlu-direview', compact('proposals'));
    }

    /**
     * Nama fakultas untuk kolom "Fakultas" di /admin/reviewer (F12).
     * Diambil dari relasi fakultas_id (nama fakultas sungguhan,
     * mis. 'Fakultas Kedokteran'); bila relasi kosong, pakai string
     * `fakultas` lama apa adanya (perilaku lama — mis. akun tes yang
     * fakultas_id-nya belum terisi).
     */
    private function namaFakultasTampil(User $user): string
    {
        return $user->getRelationValue('fakultas')?->nama_fakultas
            ?? $user->getAttribute('fakultas')
            ?? '-';
    }

    /**
     * Nama program studi untuk kolom "Program Studi" di
     * /admin/reviewer (F12). Kolom `program_studi` TIDAK bisa
     * dipakai langsung: DosenSisterSeeder mengisinya dengan
     * konstanta 'Teknik Informatika' untuk semua dosen, jadi kolom
     * itu tidak membedakan prodi pengguna. Data prodi yang benar
     * tersimpan di string `fakultas` (penempatan, bentuk
     * 'Jenjang - Nama Prodi', mis. 'S1 - Kedokteran',
     * 'Profesi - Profesi Dokter') — pakai itu bila bentuknya
     * memang penempatan prodi. Bila string `fakultas` justru nama
     * fakultas ('Fakultas Teknologi Informasi', 'Sekolah
     * Pascasarjana' — akun tes AkunRoleSeeder) atau kosong, pakai
     * kolom `program_studi` (untuk akun tes itu nilainya benar,
     * mis. 'Teknik Informatika'; bila null tampil '-').
     */
    private function programStudiTampil(User $user): string
    {
        $penempatan = $user->getAttribute('fakultas');

        if (is_string($penempatan)
            && preg_match('/^(S1|S2|S3|D3|D4|Profesi|Spesialis)\s*-\s*.+$/', $penempatan) === 1
        ) {
            return trim($penempatan);
        }

        return $user->program_studi ?? '-';
    }

    /**
     * ✅ ADMIN bisa jadikan user sebagai reviewer
     * route: POST /admin/reviewer/{user}
     */
    public function setReviewer(User $user)
    {
        // 🔒 pastikan admin
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403);
        }

        // 🔒 Admin tidak boleh mengubah role akunnya sendiri lewat
        // jalur ini (lihat AdminController@updateUser).
        if ((int) $user->id === (int) Auth::user()->id) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // admin tidak boleh diubah
        if ($user->role === 'admin') {
            return back()->with('error', 'Admin tidak bisa dijadikan reviewer.');
        }

        // ✅ kalau sudah reviewer, stop aja
        if ($user->role === 'reviewer') {
            return back()->with('error', 'User ini sudah menjadi reviewer.');
        }

        // ✅ Hanya pengaju yang bisa dijadikan reviewer. Sebelumnya
        // user lppm/dekan/verifikator/kepala_lppm pun bisa diubah
        // menjadi reviewer lewat sini, sehingga role istimewanya
        // hilang diam-diam. Perubahan role lintas jabatan tetap bisa
        // lewat halaman manajemen user (AdminController@updateUser).
        if ($user->role !== 'pengaju') {
            return back()->with('error', 'Hanya user dengan role Pengaju yang bisa dijadikan reviewer.');
        }

        $user->role = 'reviewer';
        $user->save();

        // ✅ kirim notif bell
        NotificationHelper::send(
            $user->id,
            'Anda Ditugaskan Sebagai Reviewer',
            'Role akun Anda telah diubah menjadi Reviewer oleh Admin. Anda tidak dapat mengunggah proposal selama berstatus Reviewer.',
            'info'
        );

        return back()->with('success', 'User berhasil dijadikan reviewer.');
    }

    /**
     * ✅ ADMIN bisa berhentikan reviewer (balikin role jadi pengaju)
     * route: POST /admin/reviewer/{user}/remove
     */
    public function removeReviewer(User $user)
    {
        // 🔒 pastikan admin
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403);
        }

        // 🔒 Admin tidak boleh mengubah role akunnya sendiri lewat
        // jalur ini (lihat AdminController@updateUser).
        if ((int) $user->id === (int) Auth::user()->id) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // ✅ kalau bukan reviewer, stop
        if ($user->role !== 'reviewer') {
            return back()->with('error', 'User ini bukan reviewer.');
        }

        // ✅ Tolak bila reviewer masih punya tugas review yang belum
        // dinilai: sebelumnya role dikembalikan ke pengaju begitu
        // saja, tetapi penugasan di proposal_reviewers tetap ada
        // sehingga proposal itu menggantung tanpa reviewer aktif.
        // Cabut dulu penugasannya (atau tunggu review selesai),
        // baru hentikan status reviewernya.
        $tugasAktif = \Illuminate\Support\Facades\DB::table('proposal_reviewers')
            ->where('reviewer_id', $user->id)
            ->pluck('proposal_id');
        $sudahDinilai = Review::where('reviewer_id', $user->id)
            ->whereIn('proposal_id', $tugasAktif->all())
            ->pluck('proposal_id');
        $belumDinilai = $tugasAktif->diff($sudahDinilai)->count();

        if ($belumDinilai > 0) {
            return back()->with('error', "Reviewer ini masih memiliki {$belumDinilai} tugas review yang belum dinilai. Selesaikan atau cabut penugasannya terlebih dahulu.");
        }

        $user->role = 'pengaju';
        $user->save();

        // ✅ kirim notif bell
        NotificationHelper::send(
            $user->id,
            'Status Reviewer Dihentikan',
            'Role akun Anda telah dikembalikan menjadi Pengaju oleh Admin. Anda sekarang bisa mengunggah proposal.',
            'success'
        );

        return back()->with('success', 'Reviewer berhasil dihentikan (role dikembalikan jadi pengaju).');
    }

    /**
     * Kembali ke halaman asal dengan pesan error — TAPI hanya bila
     * URL sebelumnya aman (safe-back; perbaikan 3 test gagal pasca
     * d65e03b, 29 Nov 2026).
     *
     * Latar: d65e03b mengganti semua back() di isiReview/submitReview
     * dengan redirect tetap ke dashboard reviewer untuk menutup
     * defect D3 (previous URL teracuni /notifications/count oleh
     * poll lonceng layout tanpa X-Requested-With, sehingga back()
     * mendarat di JSON mentah). Redirect tetap itu merusak perilaku
     * yang dikodifikasi test: back() harus mengembalikan reviewer
     * ke halaman asal yang sah (/proposal, form isi-review itu
     * sendiri). Jadi: pakai back() bila URL sebelumnya adalah
     * halaman HTML internal yang aman, dan hanya fallback ke
     * dashboard reviewer bila URL sebelumnya tidak aman (endpoint
     * JSON/AJAX atau host luar).
     */
    private function safeBackWithError(string $message): RedirectResponse
    {
        if ($this->isSafeBackUrl(url()->previous())) {
            return back()->with('error', $message);
        }

        return redirect()->route('dashboard.reviewer')->with('error', $message);
    }

    /**
     * URL sebelumnya aman dipakai back() bila: ada, host-nya host
     * aplikasi, dan path-nya bukan endpoint JSON/AJAX.
     */
    private function isSafeBackUrl(?string $url): bool
    {
        if (! $url) {
            return false;
        }

        $parsed = parse_url($url);

        if (! is_array($parsed)) {
            return false;
        }

        // Host luar (open redirect) tidak boleh jadi tujuan back().
        $host = $parsed['host'] ?? null;

        if ($host !== null) {
            $appHosts = array_filter([
                request()->getHost(),
                parse_url((string) config('app.url'), PHP_URL_HOST),
            ]);

            if (! in_array($host, $appHosts, true)) {
                return false;
            }
        }

        $path = $parsed['path'] ?? '/';

        // Endpoint JSON/AJAX: seluruh /notifications/* (count, fetch,
        // deadline-check), seluruh /api/*, dan kedua endpoint
        // pencarian reviewer (search-reviewer, admin/reviewer/search).
        if (str_starts_with($path, '/notifications/') || str_starts_with($path, '/api/')) {
            return false;
        }

        if ($path === '/admin/reviewer/search' || str_ends_with($path, '/search-reviewer')) {
            return false;
        }

        return true;
    }

    /**
     * Halaman isi review oleh reviewer
     */
    public function isiReview($id)
    {
        $proposal = Proposal::with('reviewers')->findOrFail($id);

        $userId = Auth::user()->id;

        // ✅ Pastikan reviewer benar-benar ditugaskan
        if (Auth::user()->role === 'reviewer') {
            $isAssigned = $proposal->reviewers->pluck('id')->contains($userId);

            if (! $isAssigned) {
                abort(403, 'Anda bukan reviewer yang ditugaskan. (ID Anda: '.$userId.')');
            }
        }

        // 🔒 Form review hanya saat proposal sedang direview. Tanpa
        // penjaga ini, form bisa dibuka untuk proposal yang sudah
        // selesai/ditolak, lalu submit-nya lolos diam-diam.
        if ($proposal->status !== 'Sedang Direview') {
            return $this->safeBackWithError('Proposal ini sudah tidak dalam tahap review.');
        }

        // 🔒 Tenggat penilaian sudah lewat.
        if ($proposal->review_deadline && now()->greaterThan($proposal->review_deadline)) {
            return $this->safeBackWithError('Tenggat penilaian proposal ini sudah lewat.');
        }

        // 🔒 Satu reviewer hanya menilai sekali.
        if (Review::where('proposal_id', $proposal->id)->where('reviewer_id', $userId)->exists()) {
            return $this->safeBackWithError('Anda sudah mengirim review untuk proposal ini.');
        }

        // Bobot dari satu sumber (self::BOBOT_PENILAIAN) agar form dan
        // perhitungan backend tidak bisa berbeda diam-diam.
        $bobot = self::BOBOT_PENILAIAN;

        return view('reviewer.isi-review', compact('proposal', 'bobot'));
    }

    /**
     * Submit review oleh reviewer
     */
    public function submitReview(Request $request, $id)
    {
        $proposal = Proposal::with('reviewers')->findOrFail($id);

        // ✅ Pastikan reviewer benar-benar ditugaskan (seperti isiReview).
        // Tanpa cek ini, reviewer mana pun bisa mengirim review untuk
        // proposal yang bukan tugasnya lewat POST langsung.
        // Catatan: route ini sudah di dalam grup middleware
        // role:reviewer, jadi admin/peran lain tidak pernah sampai
        // ke sini — cek di bawah adalah pertahanan berlapis.
        if (Auth::user()->role === 'reviewer') {
            $isAssigned = $proposal->reviewers->pluck('id')->contains(Auth::user()->id);

            if (! $isAssigned) {
                abort(403, 'Anda bukan reviewer yang ditugaskan. (ID Anda: '.Auth::user()->id.')');
            }
        }

        // 🔒 Hanya saat proposal sedang direview. Tanpa penjaga ini,
        // review bisa masuk untuk proposal Draft/Dikirim/Disetujui.
        if ($proposal->status !== 'Sedang Direview') {
            return $this->safeBackWithError('Proposal ini sudah tidak dalam tahap review.');
        }

        // 🔒 Tenggat penilaian sudah lewat.
        if ($proposal->review_deadline && now()->greaterThan($proposal->review_deadline)) {
            return $this->safeBackWithError('Tenggat penilaian proposal ini sudah lewat.');
        }

        // 🔒 Satu reviewer hanya boleh menilai sekali. Tanpa penjaga
        // ini, reviewer yang sama bisa submit 2x dan penghitung
        // updateProposalStatus() mengira semua reviewer sudah
        // menilai, sehingga proposal jadi "Review Selesai" padahal
        // reviewer kedua belum mereview.
        if (Review::where('proposal_id', $proposal->id)->where('reviewer_id', Auth::user()->id)->exists()) {
            return $this->safeBackWithError('Anda sudah mengirim review untuk proposal ini.');
        }

        // ✅ validasi
        $validated = $request->validate([
            'nilai_1' => 'required|integer|min:0|max:5',
            'nilai_2' => 'required|integer|min:0|max:5',
            'nilai_3' => 'required|integer|min:0|max:5',
            'nilai_4' => 'required|integer|min:0|max:5',
            'nilai_5' => 'required|integer|min:0|max:5',
            'nilai_6' => 'required|integer|min:0|max:5',
            'nilai_7' => 'required|integer|min:0|max:5',
            'catatan' => 'nullable|string',
            'komentar' => 'nullable|string',
            'status' => 'nullable|in:disetujui,ditolak',
            'rekomendasi_biaya' => 'nullable|numeric|min:0',
        ], array_merge(
            \App\Helpers\PesanValidasi::pesan([
                'nilai_1' => 'Nilai kriteria 1',
                'nilai_2' => 'Nilai kriteria 2',
                'nilai_3' => 'Nilai kriteria 3',
                'nilai_4' => 'Nilai kriteria 4',
                'nilai_5' => 'Nilai kriteria 5',
                'nilai_6' => 'Nilai kriteria 6',
                'nilai_7' => 'Nilai kriteria 7',
                'catatan' => 'Catatan',
                'komentar' => 'Komentar',
                'status' => 'Keputusan review',
                'rekomendasi_biaya' => 'Rekomendasi biaya',
            ]),
            [
                'nilai_1.max' => 'Nilai kriteria 1 maksimal 5.',
                'nilai_2.max' => 'Nilai kriteria 2 maksimal 5.',
                'nilai_3.max' => 'Nilai kriteria 3 maksimal 5.',
                'nilai_4.max' => 'Nilai kriteria 4 maksimal 5.',
                'nilai_5.max' => 'Nilai kriteria 5 maksimal 5.',
                'nilai_6.max' => 'Nilai kriteria 6 maksimal 5.',
                'nilai_7.max' => 'Nilai kriteria 7 maksimal 5.',
            ]
        ));

        // Total akhir dihitung backend dari komponen (skala 0–500):
        // round((Σ nilai_i × bobot_i) / 190 × 500). Angka yang
        // ditampilkan JS di form hanya tampilan — form tidak mengirim
        // total, jadi skor tersimpan tidak bisa berbeda dari yang
        // dihitung di sini.
        $finalScore500 = self::hitungTotalNilai([
            $request->nilai_1,
            $request->nilai_2,
            $request->nilai_3,
            $request->nilai_4,
            $request->nilai_5,
            $request->nilai_6,
            $request->nilai_7,
        ]);

        // simpan review
        Review::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => Auth::user()->id,
            'nilai_1' => $request->nilai_1,
            'nilai_2' => $request->nilai_2,
            'nilai_3' => $request->nilai_3,
            'nilai_4' => $request->nilai_4,
            'nilai_5' => $request->nilai_5,
            'nilai_6' => $request->nilai_6,
            'nilai_7' => $request->nilai_7,
            'total_score' => $finalScore500,
            // Form isi-review mengirim field `komentar` (bukan `catatan`);
            // simpan ke kolom `catatan` agar tampil di hasil review.
            'catatan' => $request->catatan ?? $request->komentar,
            // Keputusan review dari form (disetujui/ditolak); kolom
            // `status` ditambah migrasi 2026_11_26_140000.
            'status' => $request->status,
            'rekomendasi_biaya' => $request->rekomendasi_biaya,
        ]);

        // update status proposal
        $this->updateProposalStatus($proposal);

        $this->logActivity("Reviewer mengirim review untuk proposal ID {$id} (skor: {$finalScore500})");

        return redirect()->route('proposal.index')->with('success', 'Review berhasil dikirim dengan skor: '.$finalScore500);
    }

    /**
     * Update status proposal setelah review masuk
     */
    private function updateProposalStatus($proposal)
    {
        $jumlahReviewer = $proposal->reviewers->count();
        $jumlahReviewMasuk = Review::where('proposal_id', $proposal->id)->count();

        if ($jumlahReviewer > 0 && $jumlahReviewMasuk >= $jumlahReviewer) {
            $proposal->update(['status' => 'Review Selesai']);
        } else {
            $proposal->update(['status' => 'Sedang Direview']);
        }
    }
}
