<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Models\ActivityLog;
use App\Models\Proposal;
use App\Models\Verification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerificationController extends Controller
{
    /**
     * Halaman Antrean Verifikasi Fakultas (16 Des 2026):
     * sebelumnya menu sidebar menunjuk ke dashboard dekan karena
     * halamannya belum ada. Dekan hanya fakultasnya; LPPM/admin
     * melihat semua fakultas (override).
     */
    public function antrean()
    {
        $user = auth()->user();

        $base = Proposal::query()->with(['user', 'skema', 'fakultas']);
        if ($user->role === 'dekan' && $user->fakultas_id) {
            $base->where('fakultas_prodi', $user->fakultas_id);
        }

        $menunggu = (clone $base)->where('status', 'Dikirim')->latest()->get();
        $lolos = (clone $base)->where('status', 'Lolos Verifikasi Fakultas')->latest()->get();
        $revisi = (clone $base)->where('status', 'Revisi Verifikasi Fakultas')->latest()->get();

        return view('verifikasi.antrean', compact('menunggu', 'lolos', 'revisi'));
    }

    /**
     * Simpan hasil verifikasi fakultas (Batch 3, revisi pasca-demo
     * LPPM 7 Des 2026 — diputuskan user 8 Des 2026).
     *
     * Peran verifikator DIHAPUS; verifikasi dilakukan Dekan dari
     * fakultas pengusul (hanya proposal fakultasnya sendiri).
     * LPPM melihat semua proposal dan bisa override (memverifikasi
     * bila Dekan belum bertindak).
     *
     * Hanya proposal berstatus 'Dikirim' yang bisa diperiksa;
     * hasilnya menulis status proposal 'Lolos Verifikasi Fakultas'
     * atau 'Revisi Verifikasi Fakultas' (menggantikan
     * 'Lolos/Revisi Administrasi').
     *
     * Mengesahkan (hasil Lolos) oleh Dekan WAJIB disertai centang
     * pernyataan tanggung jawab — tanpa itu validasi menolak.
     * Pengesahan Dekan (nama + waktu) dicatat di proposal dan
     * tampil di Bagian C dokumen gabungan. Bila yang mengesahkan
     * adalah LPPM (override), pengesahan Dekan tetap kosong
     * ('Belum disahkan') — yang tercatat adalah baris verifikasi
     * atas nama LPPM.
     */
    public function store(Request $request, $proposalId)
    {
        $proposal = Proposal::findOrFail($proposalId);
        $user = auth()->user();

        if (! in_array($user->role, ['dekan', 'lppm'], true)) {
            abort(403, 'Hanya Dekan fakultas pengusul atau LPPM yang boleh memverifikasi proposal.');
        }

        // Cakupan fakultas Dekan: hanya proposal dari fakultasnya
        // sendiri. Dekan tanpa fakultas_id tidak bisa memverifikasi
        // (cakupannya tidak dapat ditentukan).
        if ($user->role === 'dekan') {
            if (! $user->fakultas_id || (int) $proposal->fakultas_prodi !== (int) $user->fakultas_id) {
                abort(403, 'Hanya Dekan dari fakultas pengusul yang boleh memverifikasi proposal ini.');
            }
        }

        if ($proposal->status !== 'Dikirim') {
            return redirect()->back()->with('error', 'Proposal ini sudah tidak menunggu verifikasi (status: '.$proposal->status.').');
        }

        $request->validate([
            'hasil' => 'required|in:Lolos,Revisi',
            'catatan' => 'nullable|string|max:2000|required_if:hasil,Revisi',
            // Pernyataan tanggung jawab HANYA wajib saat mengesahkan
            // (hasil Lolos). Jangan pakai 'required_if:hasil,Lolos|
            // accepted': rule 'accepted' itu implisit di Laravel,
            // sehingga tetap berjalan (dan gagal) saat field tidak
            // dikirim — padahal checkbox yang tidak dicentang memang
            // tidak dikirim browser, jadi Revisi tanpa pernyataan
            // ikut ditolak (bug Batch 3, tes b3 Revisi).
            'pernyataan_tanggung_jawab' => $request->input('hasil') === 'Lolos'
                ? 'required|accepted'
                : 'nullable',
        ], [
            'catatan.required_if' => 'Alasan pengembalian wajib diisi bila proposal dikembalikan untuk revisi.',
            'pernyataan_tanggung_jawab.required' => 'Pernyataan tanggung jawab wajib dicentang untuk mengesahkan proposal.',
            'pernyataan_tanggung_jawab.accepted' => 'Pernyataan tanggung jawab wajib dicentang untuk mengesahkan proposal.',
        ]);

        $statusBaru = $request->hasil === 'Lolos' ? 'Lolos Verifikasi Fakultas' : 'Revisi Verifikasi Fakultas';
        $pernyataan = $request->boolean('pernyataan_tanggung_jawab');

        // Kunci baris proposal selama pemeriksaan dan periksa ulang
        // statusnya di dalam transaksi: dua pemeriksa yang menekan
        // bersamaan sebelumnya sama-sama membaca status Dikirim,
        // sehingga dua baris verifikasi bisa tersimpan untuk satu
        // proposal. Bila status sudah berubah, tidak ada yang ditulis.
        $gagal = null;

        DB::transaction(function () use ($request, $proposal, $statusBaru, $pernyataan, $user, &$gagal) {
            $terkunci = Proposal::where('id', $proposal->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->status !== 'Dikirim') {
                $gagal = 'Proposal ini sudah tidak menunggu verifikasi (status: '.$terkunci->status.').';

                return;
            }

            Verification::create([
                'proposal_id' => $terkunci->id,
                'verifikator_id' => $user->id,
                'hasil' => $request->hasil,
                'catatan' => $request->catatan,
                'pernyataan_tanggung_jawab' => $pernyataan,
            ]);

            $pembaruan = ['status' => $statusBaru];

            // Pengesahan Dekan hanya bila yang mengesahkan memang
            // Dekan (bukan LPPM override) dan hasilnya Lolos.
            if ($request->hasil === 'Lolos' && $user->role === 'dekan') {
                $pembaruan['disahkan_dekan_oleh'] = $user->name;
                $pembaruan['disahkan_dekan_pada'] = now();
            }

            $terkunci->update($pembaruan);
        });

        if ($gagal) {
            return redirect()->back()->with('error', $gagal);
        }

        $pelaku = $user->role === 'dekan' ? 'Dekan' : 'LPPM';

        // Beri tahu pengaju agar ia tahu proposalnya lolos atau perlu diperbaiki.
        NotificationHelper::send(
            (int) $proposal->user_id,
            $request->hasil === 'Lolos' ? 'Proposal Lolos Verifikasi Fakultas' : 'Proposal Perlu Revisi Verifikasi Fakultas',
            $request->hasil === 'Lolos'
                ? 'Proposal "'.$proposal->judul.'" lolos verifikasi fakultas dan diteruskan ke LPPM untuk plotting reviewer.'
                : 'Proposal "'.$proposal->judul.'" perlu diperbaiki: '.($request->catatan ?? '-'),
            $request->hasil === 'Lolos' ? 'success' : 'warning',
            $proposal->id
        );

        if ($request->hasil === 'Lolos') {
            $aktivitas = $user->role === 'dekan'
                ? 'Dekan '.$user->name.' mengesahkan proposal "'.$proposal->judul.'" ('.$statusBaru.')'
                : 'LPPM '.$user->name.' mengesahkan proposal "'.$proposal->judul.'" ('.$statusBaru.' — override Dekan)';
        } else {
            $aktivitas = $pelaku.' '.$user->name.' mengembalikan proposal "'.$proposal->judul.'" untuk revisi verifikasi fakultas ('.$statusBaru.')';
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'activity' => $aktivitas,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return redirect()->back()->with('success', 'Hasil verifikasi fakultas tersimpan: '.$statusBaru.'.');
    }
}
