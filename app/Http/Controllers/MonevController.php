<?php

namespace App\Http\Controllers;

use App\Helpers\NotificationHelper;
use App\Helpers\PesanValidasi;
use App\Models\ActivityLog;
use App\Models\MonevFinding;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Temuan Monev + RTL (Fase 5, story 10).
 *
 * Alur status temuan: Open -> In_Review -> Closed
 *  - LPPM membuat temuan (status awal 'Open').
 *  - Pengaju pemilik proposal mengirim RTL + bukti perbaikan
 *    (status jadi 'In_Review').
 *  - LPPM memverifikasi: 'tutup' -> 'Closed', 'kembalikan' -> 'Open'.
 *
 * Semua fitur di sini HANYA untuk proposal yang DIDANAI
 * (status_pendanaan = 'Disetujui'; kolom status alur saja tidak cukup
 * — pelajaran bug #10). Kedua kolom dicek bersamaan; keputusan()
 * menulis keduanya sekaligus, jadi pada alur normal keduanya selalu
 * sama, dan bila datanya menyimpang arah amannya adalah menolak.
 *
 * Catatan: jangan pakai Auth::id() / auth()->id() untuk membandingkan
 * ID angka (itu mengembalikan USERNAME string) — selalu pakai
 * auth()->user()->id.
 */
class MonevController extends Controller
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
     * Apakah proposal ini didanai (keputusan pendanaan Disetujui)?
     * Kedua kolom dicek: status alur saja tidak cukup (bug #10).
     */
    private function isDidanai(Proposal $proposal): bool
    {
        return $proposal->status === 'Disetujui'
            && $proposal->status_pendanaan === 'Disetujui';
    }

    /**
     * Apakah user boleh melihat proposal ini (dan temuannya)?
     *  - admin / lppm / kepala_lppm: semua proposal.
     *  - pengaju: hanya proposal miliknya.
     *  - dekan: hanya proposal di fakultasnya (meniru filter dekan di
     *    RoleDashboardController::dekan(); bila fakultas user belum
     *    diisi, semua proposal terlihat).
     *  - reviewer dan peran lain di luar daftar di bawah: tidak boleh.
     */
    private function canViewProposal(User $user, Proposal $proposal): bool
    {
        if (in_array($user->role, ['admin', 'lppm', 'kepala_lppm'], true)) {
            return true;
        }

        if ($user->role === 'pengaju') {
            return (int) $proposal->user_id === (int) $user->id;
        }

        if ($user->role === 'dekan') {
            if (! $user->fakultas_id) {
                return true;
            }

            return (int) $proposal->fakultas_prodi === (int) $user->fakultas_id;
        }

        return false;
    }

    /**
     * GET /monev — daftar temuan.
     * Hanya admin / lppm / kepala_lppm / pengaju / dekan yang boleh
     * (allowlist). Batch 3: peran verifikator dihapus — akun lama
     * ber-role itu ikut ditolak di sini, bukan lolos sebagai peran
     * lain yang tidak dikenal.
     */
    public function index()
    {
        $user = auth()->user();

        if (! in_array($user->role, ['admin', 'lppm', 'kepala_lppm', 'pengaju', 'dekan'], true)) {
            abort(403);
        }

        $query = MonevFinding::with(['proposal.user'])
            ->whereHas('proposal', function ($q) {
                $q->where('status', 'Disetujui')
                    ->where('status_pendanaan', 'Disetujui');
            });

        if ($user->role === 'pengaju') {
            $query->whereHas('proposal', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        } elseif ($user->role === 'dekan' && $user->fakultas_id) {
            $query->whereHas('proposal', function ($q) use ($user) {
                $q->where('fakultas_prodi', $user->fakultas_id);
            });
        }

        $findings = $query->latest()->get();

        // Batch 1b: proposal yang sudah didanai tapi BELUM punya
        // temuan monev — sebelumnya tidak bisa dibuka sama sekali
        // tanpa mengetik URL /monev/{id} manual (daftar di atas
        // hanya memuat proposal yang sudah punya temuan). Daftar
        // ini memberi jalan masuk ke form "Catat Temuan Monev Baru"
        // di monev.show. Cakupan peran sama dengan temuan di atas
        // (pengaju: miliknya; dekan: fakultasnya; lppm/admin/
        // kepala_lppm: semua).
        $tanpaTemuanQuery = Proposal::where('status', 'Disetujui')
            ->where('status_pendanaan', 'Disetujui')
            ->whereDoesntHave('monevFindings')
            ->with('user');

        if ($user->role === 'pengaju') {
            $tanpaTemuanQuery->where('user_id', $user->id);
        } elseif ($user->role === 'dekan' && $user->fakultas_id) {
            $tanpaTemuanQuery->where('fakultas_prodi', $user->fakultas_id);
        }

        $proposalTanpaTemuan = $tanpaTemuanQuery->latest()->get();

        return view('pasca-hibah.monev-index', [
            'findings' => $findings,
            'proposalTanpaTemuan' => $proposalTanpaTemuan,
            'user' => $user,
        ]);
    }

    /**
     * GET /monev/{proposal} — daftar temuan satu proposal yang didanai
     * + form buat temuan (LPPM) + form kirim RTL (pengaju pemilik).
     */
    public function show(Proposal $proposal)
    {
        if (! $this->canViewProposal(auth()->user(), $proposal)) {
            abort(403);
        }

        if (! $this->isDidanai($proposal)) {
            return redirect()->back()->with('error', 'Temuan monev hanya tersedia untuk proposal yang sudah didanai (status pendanaan saat ini: '.$proposal->status_pendanaan.').');
        }

        $findings = MonevFinding::where('proposal_id', $proposal->id)
            ->latest()
            ->get();

        // Berkas pasca-hibah proposal yang sama untuk dipratinjau
        // dari halaman temuan (17 Des 2026): laporan kemajuan,
        // logbook, dan laporan akhir — LPPM menilai temuan dari
        // laporan itu, tidak perlu pindah menu.
        $logbooks = $proposal->logbooks()->latest()->get();

        return view('pasca-hibah.monev-show', [
            'proposal' => $proposal,
            'findings' => $findings,
            'logbooks' => $logbooks,
            'user' => auth()->user(),
        ]);
    }

    /**
     * POST /monev/{proposal} — LPPM membuat temuan baru (status awal 'Open').
     * Route akan diberi middleware role:lppm oleh koordinator;
     * controller tetap memeriksa role dan abort 403 bila bukan lppm.
     */
    public function store(Request $request, Proposal $proposal)
    {
        if (auth()->user()->role !== 'lppm') {
            abort(403);
        }

        if (! $this->isDidanai($proposal)) {
            return redirect()->back()->with('error', 'Temuan monev hanya bisa dibuat untuk proposal yang sudah didanai (status pendanaan saat ini: '.$proposal->status_pendanaan.').');
        }

        // Catatan Monev mengikuti aturan komentar reviewer (G3, Batch 1):
        // wajib, minimal 20 karakter — temuan dan rekomendasi harus
        // cukup jelas untuk ditindaklanjuti pengaju.
        $request->validate([
            'uraian_temuan' => 'required|string|min:20',
            'rekomendasi' => 'required|string|min:20',
        ], array_merge(
            PesanValidasi::pesan([
                'uraian_temuan' => 'Uraian temuan',
                'rekomendasi' => 'Rekomendasi',
            ]),
            [
                'uraian_temuan.min' => 'Uraian temuan minimal 20 karakter.',
                'rekomendasi.min' => 'Rekomendasi minimal 20 karakter.',
            ]
        ));

        $finding = MonevFinding::create([
            'proposal_id' => $proposal->id,
            'uraian_temuan' => $request->uraian_temuan,
            'rekomendasi' => $request->rekomendasi,
            'status_temuan' => 'Open',
        ]);

        NotificationController::notifyMonevDibuat($proposal, $finding);

        $this->logActivity("LPPM mencatat temuan Monev untuk proposal ID {$proposal->id} (status temuan: Open)");

        return redirect()->route('monev.show', $proposal)
            ->with('success', 'Temuan monev berhasil dicatat (status: Open).');
    }

    /**
     * POST /monev/{finding}/rtl — pengaju pemilik proposal mengirim
     * RTL + bukti perbaikan (PDF, maks 2 MB). Status jadi 'In_Review'.
     * Hanya bila status temuan Open atau In_Review; Closed tidak bisa.
     */
    public function kirimRtl(Request $request, MonevFinding $finding)
    {
        $proposal = $finding->proposal;

        if (! $proposal || ! $this->isDidanai($proposal)) {
            return redirect()->back()->with('error', 'RTL hanya bisa dikirim untuk temuan pada proposal yang sudah didanai.');
        }

        // Hanya pengaju pemilik proposal terkait.
        if (auth()->user()->role !== 'pengaju' || (int) $proposal->user_id !== (int) auth()->user()->id) {
            abort(403);
        }

        if (! in_array($finding->status_temuan, ['Open', 'In_Review'], true)) {
            return redirect()->back()->with('error', 'RTL tidak bisa dikirim karena temuan sudah Closed.');
        }

        $request->validate([
            'file_rtl' => 'required|file|mimes:pdf|extensions:pdf|max:2048',
            'bukti_perbaikan' => 'required|file|mimes:pdf|extensions:pdf|max:2048',
        ]);

        // Hapus file lama saat diganti (kirim ulang saat In_Review).
        if ($finding->file_rtl && $this->diskBerkas($finding->file_rtl)->exists($finding->file_rtl)) {
            $this->diskBerkas($finding->file_rtl)->delete($finding->file_rtl);
        }

        if ($finding->bukti_perbaikan && $this->diskBerkas($finding->bukti_perbaikan)->exists($finding->bukti_perbaikan)) {
            $this->diskBerkas($finding->bukti_perbaikan)->delete($finding->bukti_perbaikan);
        }

        $finding->update([
            'file_rtl' => $request->file('file_rtl')->store('monev_rtl', 'hibah'),
            'bukti_perbaikan' => $request->file('bukti_perbaikan')->store('monev_bukti', 'hibah'),
            'status_temuan' => 'In_Review',
        ]);

        NotificationController::notifyRtlDikirim($proposal, $finding);

        $this->logActivity("Pengaju mengirim RTL untuk temuan Monev ID {$finding->id} proposal ID {$proposal->id} (status temuan: In_Review)");

        return redirect()->route('monev.show', $proposal)
            ->with('success', 'RTL dan bukti perbaikan berhasil dikirim (status: In_Review).');
    }

    /**
     * POST /monev/{finding}/verifikasi — LPPM memverifikasi RTL.
     *  - 'tutup' -> 'Closed' (hanya bila status saat ini In_Review).
     *  - 'kembalikan' -> 'Open' (hanya bila In_Review; bila masih
     *    Open ditolak dengan error).
     */
    public function verifikasi(Request $request, MonevFinding $finding)
    {
        if (auth()->user()->role !== 'lppm') {
            abort(403);
        }

        $request->validate([
            'keputusan' => 'required|in:tutup,kembalikan',
        ]);

        if ($finding->status_temuan !== 'In_Review') {
            return redirect()->back()->with('error', 'Hanya temuan berstatus In_Review yang bisa diverifikasi (status saat ini: '.$finding->status_temuan.').');
        }

        $proposal = $finding->proposal;

        // Temuan pada proposal yang pendanaannya sudah tidak Disetujui
        // (mis. keputusan diubah) tidak lagi bisa diverifikasi.
        if (! $proposal || ! $this->isDidanai($proposal)) {
            return redirect()->back()->with('error', 'Temuan tidak bisa diverifikasi karena proposal sudah tidak didanai.');
        }

        if ($request->keputusan === 'tutup') {
            $finding->update(['status_temuan' => 'Closed']);

            $this->logActivity("LPPM memverifikasi RTL temuan Monev ID {$finding->id} proposal ID {$proposal->id} (status temuan: Closed)");

            NotificationHelper::send(
                (int) $proposal->user_id,
                'Temuan Monev Ditutup',
                'RTL untuk proposal "'.$proposal->judul.'" telah diverifikasi LPPM dan temuan dinyatakan selesai (Closed).',
                'success',
                $proposal->id
            );

            return redirect()->route('monev.show', $proposal)
                ->with('success', 'Temuan ditutup (status: Closed).');
        }

        $finding->update(['status_temuan' => 'Open']);

        $this->logActivity("LPPM memverifikasi RTL temuan Monev ID {$finding->id} proposal ID {$proposal->id} (status temuan: Open)");

        NotificationHelper::send(
            (int) $proposal->user_id,
            'RTL Dikembalikan',
            'RTL untuk proposal "'.$proposal->judul.'" dikembalikan oleh LPPM. Silakan perbaiki dan kirim ulang RTL beserta bukti perbaikan.',
            'warning',
            $proposal->id
        );

        return redirect()->route('monev.show', $proposal)
            ->with('success', 'RTL dikembalikan, temuan kembali Open.');
    }

    /**
     * GET /monev/{finding}/download/{jenis} — unduh file_rtl ('rtl')
     * atau bukti_perbaikan ('bukti'). 403 bila tidak berhak melihat.
     */
    public function download(MonevFinding $finding, $jenis)
    {
        $proposal = $finding->proposal;

        if (! $proposal || ! $this->canViewProposal(auth()->user(), $proposal)) {
            abort(403);
        }

        if ($jenis === 'rtl') {
            $path = $finding->file_rtl;
            $label = 'RTL';
        } elseif ($jenis === 'bukti') {
            $path = $finding->bukti_perbaikan;
            $label = 'Bukti_Perbaikan';
        } else {
            abort(404);
        }

        if (! $path || ! $this->diskBerkas($path)->exists($path)) {
            return redirect()->back()->with('error', 'File tidak ditemukan di server.');
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $cleanTitle = str_replace([' ', '/', '\\'], '_', $proposal->judul);
        $downloadName = $label.'_'.$cleanTitle.'.'.$extension;

        return $this->diskBerkas($path)->download($path, $downloadName);
    }

    /**
     * GET /monev/{finding}/preview/{jenis} — preview file_rtl ('rtl')
     * atau bukti_perbaikan ('bukti'). Otorisasi sama seperti download():
     * cek canViewProposal dulu (403), jenis selain itu 404.
     */
    public function preview(MonevFinding $finding, $jenis)
    {
        $proposal = $finding->proposal;

        if (! $proposal || ! $this->canViewProposal(auth()->user(), $proposal)) {
            abort(403);
        }

        if ($jenis === 'rtl') {
            $path = $finding->file_rtl;
            $label = 'RTL';
        } elseif ($jenis === 'bukti') {
            $path = $finding->bukti_perbaikan;
            $label = 'Bukti_Perbaikan';
        } else {
            abort(404);
        }

        if (! $path || ! $this->diskBerkas($path)->exists($path)) {
            return redirect()->back()->with('error', 'File tidak ditemukan di server.');
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $cleanTitle = str_replace([' ', '/', '\\'], '_', $proposal->judul);
        $displayName = $label.'_'.$cleanTitle.'.'.$extension;

        return $this->previewStoredFile(
            $path,
            $displayName,
            'monev.download',
            ['finding' => $finding->id, 'jenis' => $jenis]
        );
    }
}
