<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Luaran;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Luaran pasca-hibah (Fase 5, story 9).
 *
 * Hanya untuk proposal yang DIDANAI: status_pendanaan = 'Disetujui'
 * (keputusan pendanaan; kolom status alur saja tidak cukup — pelajaran
 * bug #10). Kedua kolom dicek bersamaan; keputusan() menulis keduanya
 * sekaligus, jadi pada alur normal keduanya selalu sama, dan bila
 * datanya menyimpang arah amannya adalah menolak.
 *
 * Kepemilikan / visibilitas (sama seperti LogbookController):
 *  - pengaju      : hanya proposal milik sendiri (user_id = id user login)
 *    atau yang ia ikuti sebagai anggota Diterima (butir 6).
 *  - pemilik (peran apa pun): proposal milik sendiri juga terlihat
 *    dan bisa dikelola — kepemilikan tidak mengenal peran (temuan
 *    uji manual #18: proposal milik reviewer3 tidak bisa diurus
 *    luaran-nya karena isOwner() mengunci role pengaju).
 *  - lppm, kepala_lppm, admin : semua proposal yang didanai.
 *  - dekan        : hanya proposal di fakultasnya (fakultas_prodi =
 *    fakultas_id user); bila fakultas_id belum diisi, semua proposal
 *    (meniru RoleDashboardController::dekan()).
 *  - reviewer, verifikator : hanya proposal milik sendiri (atau
 *    yang diikuti sebagai anggota Diterima); bila tidak ada satu
 *    pun, tetap 403 seperti sebelumnya.
 *  - Tulis : ketua pemilik atau anggota Diterima (butir 6).
 *  - Ubah / hapus : ketua boleh mengelola SEMUA luaran proposalnya;
 *    anggota Diterima hanya luaran yang dibuatnya sendiri (kolom
 *    created_by; luaran lama tanpa created_by hanya bisa dikelola
 *    ketua).
 *
 * Luaran berstatus Published / Granted wajib melampirkan file bukti —
 * klaim terbit/terdaftar tanpa berkas tidak bisa disimpan.
 *
 * Catatan Auth::id(): mengembalikan USERNAME, bukan users.id — di sini
 * selalu dipakai auth()->user()->id untuk membandingkan ID angka.
 */
class LuaranController extends Controller
{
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
     * Kegagalan unggah tingkat PHP (UPLOAD_ERR_INI_SIZE): berkas
     * melewati upload_max_filesize (8 MB) sehingga validasi aplikasi
     * tidak pernah berjalan dan yang tampil hanya pesan Inggris
     * "The file failed to upload.". Dipanggil di store()/update()
     * sebelum validate() agar pengaju mendapat pesan Bahasa Indonesia
     * yang menyebut batas jenis luaran itu (Video 8 MB, lainnya
     * 2 MB — sama seperti pesan aturan max yang sudah ada).
     *
     * @return \Illuminate\Http\RedirectResponse|null redirect-back dengan pesan bila gagal di tingkat PHP, null bila unggahan normal/tidak ada
     */
    private function cekBatasUnggahPhp(Request $request, string $jenis): ?\Illuminate\Http\RedirectResponse
    {
        $file = $request->file('file');

        if (! $file || $file->isValid() || $file->getError() !== UPLOAD_ERR_INI_SIZE) {
            return null;
        }

        $pesan = $jenis === 'Video'
            ? 'Ukuran file maksimal 8 MB.'
            : 'Ukuran file maksimal 2 MB.';

        return back()->withErrors(['file' => $pesan])->withInput();
    }

    /**
     * Daftar proposal Disetujui yang boleh dilihat user login.
     */
    public function index()
    {
        $user = auth()->user();
        $proposals = $this->queryDisetujui($user)->with('user')->latest()->get();

        $jumlah = Luaran::selectRaw('proposal_id, COUNT(*) as jumlah')
            ->whereIn('proposal_id', $proposals->pluck('id'))
            ->groupBy('proposal_id')
            ->pluck('jumlah', 'proposal_id');

        return view('pasca-hibah.luaran-index', compact('proposals', 'jumlah'));
    }

    /**
     * Daftar luaran satu proposal + form tambah.
     */
    public function show(Proposal $proposal)
    {
        if (! $this->canView(auth()->user(), $proposal)) {
            abort(403, 'Anda tidak berhak melihat luaran proposal ini.');
        }

        $luarans = Luaran::where('proposal_id', $proposal->id)->with('pembuat')->latest()->get();
        $isOwner = $this->isOwner(auth()->user(), $proposal);
        // Form tambah tampil untuk ketua maupun anggota Diterima.
        $canWrite = $this->canWrite(auth()->user(), $proposal);

        return view('pasca-hibah.luaran-show', compact('proposal', 'luarans', 'isOwner', 'canWrite'));
    }

    /**
     * Simpan luaran baru. Ketua pemilik atau anggota Diterima,
     * untuk proposal yang didanai.
     */
    public function store(Request $request, Proposal $proposal)
    {
        if (! $this->canWrite(auth()->user(), $proposal) || ! $this->isDidanai($proposal)) {
            abort(403, 'Hanya ketua pengusul atau anggota tim yang sudah Diterima pada proposal yang didanai yang bisa menambah luaran.');
        }

        // Aturan file mengikuti jenis luaran (keputusan user 1 Des 2026):
        // Video hanya menerima file video (maks 8 MB); jenis lain PDF
        // (maks 2 MB). Lihat Luaran::aturanFile().
        $jenis = (string) $request->input('jenis', '');

        // Berkas yang gagal di tingkat PHP (melewati 8 MB) ditolak di
        // sini dengan pesan Indonesianya — pesan aturan max tidak
        // pernah bisa muncul untuk berkas sebesar itu.
        if ($tanggapan = $this->cekBatasUnggahPhp($request, $jenis)) {
            return $tanggapan;
        }

        $validated = $request->validate([
            'jenis' => ['required', Rule::in(Luaran::JENIS)],
            'judul' => 'required|string|max:255',
            'status' => 'required|in:Draft,Submitted,Published,Granted',
            'tautan_jurnal' => 'nullable|url|max:2048',
            'file' => array_merge(['nullable', 'file'], Luaran::aturanFile($jenis)),
        ], [
            'tautan_jurnal.url' => 'Tautan jurnal harus berupa alamat web yang valid (diawali http:// atau https://).',
            'file.mimes' => Luaran::pesanFile($jenis),
            'file.extensions' => Luaran::pesanFile($jenis),
            'file.max' => $jenis === 'Video'
                ? 'Ukuran file video maksimal 8 MB.'
                : 'Ukuran file maksimal 2 MB.',
        ]);

        // Luaran yang diklaim sudah terbit/terdaftar wajib ada buktinya.
        if (in_array($validated['status'], ['Published', 'Granted'], true) && ! $request->hasFile('file')) {
            return back()->withErrors(['file' => 'Luaran berstatus '.$validated['status'].' wajib melampirkan file bukti.'])->withInput();
        }

        $path = null;
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('luaran', 'hibah');
        }

        Luaran::create([
            'proposal_id' => $proposal->id,
            'jenis' => $validated['jenis'],
            'judul' => $validated['judul'],
            'status' => $validated['status'],
            'file' => $path,
            'tautan_jurnal' => $validated['tautan_jurnal'] ?? null,
            'created_by' => auth()->user()->id,
        ]);

        $this->logActivity("Menambah luaran proposal ID {$proposal->id}");

        return redirect()->route('luaran.show', $proposal)->with('success', 'Luaran berhasil ditambahkan.');
    }

    /**
     * Form ubah luaran. Ketua boleh mengubah semua luaran; anggota
     * Diterima hanya luaran buatannya sendiri.
     */
    public function edit(Luaran $luaran)
    {
        $proposal = $luaran->proposal;

        if (! $this->canManageEntry(auth()->user(), $proposal, $luaran) || ! $this->isDidanai($proposal)) {
            abort(403, 'Hanya ketua pengusul atau pembuat luaran ini yang bisa mengubah luaran.');
        }

        return view('pasca-hibah.luaran-edit', compact('luaran', 'proposal'));
    }

    /**
     * Simpan perubahan luaran. File lama dihapus bila diganti.
     */
    public function update(Request $request, Luaran $luaran)
    {
        $proposal = $luaran->proposal;

        if (! $this->canManageEntry(auth()->user(), $proposal, $luaran) || ! $this->isDidanai($proposal)) {
            abort(403, 'Hanya ketua pengusul atau pembuat luaran ini yang bisa mengubah luaran.');
        }

        // Aturan file mengikuti jenis luaran (keputusan user 1 Des 2026):
        // Video hanya menerima file video (maks 8 MB); jenis lain PDF
        // (maks 2 MB). Lihat Luaran::aturanFile().
        $jenis = (string) $request->input('jenis', '');

        // Berkas yang gagal di tingkat PHP (melewati 8 MB) ditolak di
        // sini dengan pesan Indonesianya — pesan aturan max tidak
        // pernah bisa muncul untuk berkas sebesar itu.
        if ($tanggapan = $this->cekBatasUnggahPhp($request, $jenis)) {
            return $tanggapan;
        }

        $validated = $request->validate([
            'jenis' => ['required', Rule::in(Luaran::JENIS)],
            'judul' => 'required|string|max:255',
            'status' => 'required|in:Draft,Submitted,Published,Granted',
            'tautan_jurnal' => 'nullable|url|max:2048',
            'file' => array_merge(['nullable', 'file'], Luaran::aturanFile($jenis)),
        ], [
            'tautan_jurnal.url' => 'Tautan jurnal harus berupa alamat web yang valid (diawali http:// atau https://).',
            'file.mimes' => Luaran::pesanFile($jenis),
            'file.extensions' => Luaran::pesanFile($jenis),
            'file.max' => $jenis === 'Video'
                ? 'Ukuran file video maksimal 8 MB.'
                : 'Ukuran file maksimal 2 MB.',
        ]);

        // Bila jenis berubah tanpa file baru, TOLAK: berkas lama
        // (jenis lama) tidak boleh dipakai untuk jenis baru (temuan
        // uji manual #18, 3 Des 2026). Jangan diam-diam
        // mempertahankan file lama, jangan diam-diam menghapusnya —
        // pengaju harus mengunggah file yang sesuai jenis baru.
        if ($validated['jenis'] !== $luaran->jenis && ! $request->hasFile('file')) {
            return back()->withErrors(['file' => 'Jenis luaran berubah dari '.$luaran->jenis.' ke '.$validated['jenis'].'. Unggah file baru yang sesuai. '.Luaran::pesanFile($validated['jenis'])])->withInput();
        }

        // Naik status ke Published/Granted wajib ada file bukti —
        // file baru, atau file yang sudah tersimpan sebelumnya.
        if (in_array($validated['status'], ['Published', 'Granted'], true)
            && ! $request->hasFile('file')
            && ! $luaran->file
        ) {
            return back()->withErrors(['file' => 'Luaran berstatus '.$validated['status'].' wajib melampirkan file bukti.'])->withInput();
        }

        $data = [
            'jenis' => $validated['jenis'],
            'judul' => $validated['judul'],
            'status' => $validated['status'],
            'tautan_jurnal' => $validated['tautan_jurnal'] ?? null,
        ];

        if ($request->hasFile('file')) {
            if ($luaran->file && $this->diskBerkas($luaran->file)->exists($luaran->file)) {
                $this->diskBerkas($luaran->file)->delete($luaran->file);
            }
            $data['file'] = $request->file('file')->store('luaran', 'hibah');
        }

        $luaran->update($data);

        $this->logActivity("Mengubah luaran ID {$luaran->id} proposal ID {$proposal->id}");

        return redirect()->route('luaran.show', $proposal)->with('success', 'Luaran berhasil diperbarui.');
    }

    /**
     * Hapus luaran beserta filenya.
     */
    public function destroy(Luaran $luaran)
    {
        $proposal = $luaran->proposal;

        if (! $this->canManageEntry(auth()->user(), $proposal, $luaran) || ! $this->isDidanai($proposal)) {
            abort(403, 'Hanya ketua pengusul atau pembuat luaran ini yang bisa menghapus luaran.');
        }

        if ($luaran->file && $this->diskBerkas($luaran->file)->exists($luaran->file)) {
            $this->diskBerkas($luaran->file)->delete($luaran->file);
        }

        $luaranId = $luaran->id;
        $proposalId = $proposal->id;
        $luaran->delete();

        $this->logActivity("Menghapus luaran ID {$luaranId} proposal ID {$proposalId}");

        return redirect()->route('luaran.show', $proposal)->with('success', 'Luaran berhasil dihapus.');
    }

    /**
     * Unduh file luaran.
     */
    public function download(Luaran $luaran)
    {
        if (! $this->canView(auth()->user(), $luaran->proposal)) {
            abort(403, 'Anda tidak berhak mengunduh file luaran ini.');
        }

        if (! $luaran->file || ! $this->diskBerkas($luaran->file)->exists($luaran->file)) {
            return redirect()->back()->with('error', 'File luaran tidak ditemukan di server.');
        }

        return $this->diskBerkas($luaran->file)->download($luaran->file);
    }

    /**
     * Preview file luaran.
     * Otorisasi sama seperti download(): cek canView dulu (403).
     */
    public function preview(Luaran $luaran)
    {
        if (! $this->canView(auth()->user(), $luaran->proposal)) {
            abort(403, 'Anda tidak berhak mengunduh file luaran ini.');
        }

        if (! $luaran->file || ! $this->diskBerkas($luaran->file)->exists($luaran->file)) {
            return redirect()->back()->with('error', 'File luaran tidak ditemukan di server.');
        }

        return $this->previewStoredFile(
            $luaran->file,
            basename($luaran->file),
            'luaran.download',
            ['luaran' => $luaran->id]
        );
    }

    /**
     * Query proposal yang didanai yang boleh dilihat user login.
     * Peran lain (mis. reviewer/verifikator) hanya melihat proposal
     * milik sendiri (atau yang diikuti sebagai anggota Diterima);
     * bila tidak ada satu pun, tetap 403 seperti sebelumnya.
     */
    protected function queryDisetujui($user)
    {
        $query = Proposal::where('status', 'Disetujui')
            ->where('status_pendanaan', 'Disetujui');

        if (in_array($user->role, ['lppm', 'kepala_lppm', 'admin'], true)) {
            return $query;
        }

        if ($user->role === 'dekan') {
            if ($user->fakultas_id) {
                $query->where('fakultas_prodi', $user->fakultas_id);
            }

            return $query;
        }

        // Semua peran lain (pengaju, reviewer, verifikator, ...):
        // hanya proposal milik sendiri atau yang diikuti sebagai
        // anggota Diterima (butir 6). Kepemilikan tidak mengenal
        // peran (temuan uji manual #18).
        $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhereHas('members', function ($m) use ($user) {
                    $m->where('user_id', $user->id)->where('status_konfirmasi', 'Diterima');
                });
        });

        // Pengaju tanpa proposal apa pun tetap mendapat daftar kosong
        // (perilaku lama); peran lain tanpa proposal milik sendiri
        // tetap 403 seperti sebelumnya.
        if ($user->role !== 'pengaju' && ! (clone $query)->exists()) {
            abort(403, 'Anda tidak berhak melihat luaran.');
        }

        return $query;
    }

    /**
     * Apakah proposal ini didanai (keputusan pendanaan Disetujui)?
     * Kedua kolom dicek: status alur saja tidak cukup (bug #10).
     */
    protected function isDidanai(Proposal $proposal): bool
    {
        return $proposal->status === 'Disetujui'
            && $proposal->status_pendanaan === 'Disetujui';
    }

    /**
     * Apakah user boleh melihat luaran proposal ini (baca + unduh)?
     */
    protected function canView($user, Proposal $proposal): bool
    {
        if (! $this->isDidanai($proposal)) {
            return false;
        }

        // Pemilik (peran apa pun) dan anggota Diterima boleh melihat.
        if ((int) $proposal->user_id === (int) $user->id
            || $proposal->isAnggotaDiterima((int) $user->id)) {
            return true;
        }

        if ($user->role === 'dekan') {
            return ! $user->fakultas_id || (int) $proposal->fakultas_prodi === (int) $user->fakultas_id;
        }

        return in_array($user->role, ['lppm', 'kepala_lppm', 'admin'], true);
    }

    /**
     * Apakah user adalah ketua pemilik proposal ini? Kepemilikan
     * ditentukan oleh user_id proposal, bukan role saat ini
     * (temuan uji manual #18: reviewer yang mengajukan proposal
     * adalah pemilik proposalnya).
     */
    protected function isOwner($user, Proposal $proposal): bool
    {
        return (int) $proposal->user_id === (int) $user->id;
    }

    /**
     * Apakah user boleh menambah luaran (tulis) untuk proposal ini?
     * Ketua pemilik atau anggota tim berstatus Diterima (butir 6).
     */
    protected function canWrite($user, Proposal $proposal): bool
    {
        return $this->isOwner($user, $proposal)
            || $proposal->isAnggotaDiterima((int) $user->id);
    }

    /**
     * Apakah user boleh mengubah/menghapus satu luaran ini?
     * Ketua boleh mengelola SEMUA luaran proposalnya; anggota
     * Diterima hanya luaran yang dibuatnya sendiri (created_by).
     * Luaran lama tanpa created_by hanya bisa dikelola ketua.
     */
    protected function canManageEntry($user, Proposal $proposal, Luaran $luaran): bool
    {
        if ($this->isOwner($user, $proposal)) {
            return true;
        }

        return $proposal->isAnggotaDiterima((int) $user->id)
            && $luaran->created_by !== null
            && (int) $luaran->created_by === (int) $user->id;
    }
}
