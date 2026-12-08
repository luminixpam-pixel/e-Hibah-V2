<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\ActivityLog;
use App\Models\MonevPenilaian;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Penilaian Monev PkM — Monev I / Monev II (Tier 2, Tugas C;
 * DRAF Panduan Hibah Internal PkM UY 2027, 7.4–7.7).
 *
 * Berbeda dengan temuan Monev + RTL (MonevController: temuan dan
 * tindak lanjut untuk semua track), penilaian ini BERNILAI dan
 * HANYA untuk proposal PkM yang didanai (status Disetujui).
 *
 *  - Monev I (desk evaluation): 9 aspek berbobot (7.4–7.5), skor
 *    1–4, total = Σ(skor/4 × bobot), skala 25–100, kategori
 *    Sesuai Rencana / Sesuai Rencana dengan Catatan / Perlu
 *    Perbaikan / Perlu Perhatian Khusus. Tindak lanjut umumnya
 *    14–30 hari (batas_tindak_lanjut diisi penilai/LPPM).
 *  - Monev II selektif (7.7): hanya bisa dibuat bila sudah ada
 *    Monev I DAN (total Monev I < 65 ATAU keputusan selektif LPPM
 *    — dicentang di form, tersimpan di kolom seleksi_manual).
 *    Kriteria selektif lain adalah penilaian LPPM dan tidak
 *    dikarang di sistem.
 *  - Satu penilaian per (proposal, jenis): Monev I sekali,
 *    Monev II sekali (unique di migrasi).
 *
 * Otorisasi mengikuti MonevController: baca untuk admin / lppm /
 * kepala_lppm (semua), pengaju (miliknya), dekan (fakultasnya);
 * reviewer dan peran lain di luar daftar tidak berhak. Tulis hanya LPPM
 * (middleware role:lppm di route + cek di controller).
 *
 * Catatan Auth::id(): mengembalikan USERNAME, bukan users.id — di
 * sini selalu dipakai auth()->user()->id untuk membandingkan ID angka.
 */
class MonevPenilaianController extends Controller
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
     * Apakah proposal ini memakai skema PkM?
     */
    private function isPkm(Proposal $proposal): bool
    {
        return $proposal->skema?->kategori === 'PkM';
    }

    /**
     * Apakah user boleh melihat proposal ini (dan penilaiannya)?
     * Sama seperti MonevController::canViewProposal.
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
     * GET /monev-penilaian — daftar proposal PkM yang didanai.
     * Hanya admin / lppm / kepala_lppm / pengaju / dekan yang boleh
     * (allowlist, Batch 3: peran verifikator dihapus).
     */
    public function index()
    {
        $user = auth()->user();

        if (! in_array($user->role, ['admin', 'lppm', 'kepala_lppm', 'pengaju', 'dekan'], true)) {
            abort(403);
        }

        $query = Proposal::with(['user', 'skema', 'monevPenilaians'])
            ->where('status', 'Disetujui')
            ->where('status_pendanaan', 'Disetujui')
            ->whereHas('skema', fn ($q) => $q->where('kategori', 'PkM'));

        if ($user->role === 'pengaju') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'dekan' && $user->fakultas_id) {
            $query->where('fakultas_prodi', $user->fakultas_id);
        }

        $proposals = $query->latest()->get();

        return view('pasca-hibah.monev-penilaian-index', [
            'proposals' => $proposals,
            'user' => $user,
        ]);
    }

    /**
     * GET /monev-penilaian/{proposal} — penilaian Monev I/II satu
     * proposal PkM yang didanai + form buat penilaian (LPPM).
     */
    public function show(Proposal $proposal)
    {
        if (! $this->canViewProposal(auth()->user(), $proposal)) {
            abort(403);
        }

        if (! $this->isPkm($proposal)) {
            return redirect()->back()->with('error', 'Penilaian Monev PkM hanya tersedia untuk proposal skema PkM.');
        }

        if (! $this->isDidanai($proposal)) {
            return redirect()->back()->with('error', 'Penilaian Monev PkM hanya tersedia untuk proposal yang sudah didanai (status pendanaan saat ini: '.$proposal->status_pendanaan.').');
        }

        $penilaians = MonevPenilaian::where('proposal_id', $proposal->id)
            ->with('penilai')
            ->orderBy('jenis')
            ->get();

        $monevI = $penilaians->firstWhere('jenis', 'Monev I');

        return view('pasca-hibah.monev-penilaian-show', [
            'proposal' => $proposal,
            'penilaians' => $penilaians,
            'monevI' => $monevI,
            'user' => auth()->user(),
        ]);
    }

    /**
     * POST /monev-penilaian/{proposal} — LPPM membuat penilaian
     * Monev I atau Monev II. Total + kategori dihitung backend dari
     * 9 skor (satu rumus, MonevPenilaian::hitungTotal) — form tidak
     * mengirim total, jadi nilai tersimpan tidak bisa berbeda dari
     * yang dihitung di sini.
     */
    public function store(Request $request, Proposal $proposal)
    {
        if (auth()->user()->role !== 'lppm') {
            abort(403);
        }

        if (! $this->isPkm($proposal)) {
            return redirect()->back()->with('error', 'Penilaian Monev PkM hanya bisa dibuat untuk proposal skema PkM.');
        }

        if (! $this->isDidanai($proposal)) {
            return redirect()->back()->with('error', 'Penilaian Monev PkM hanya bisa dibuat untuk proposal yang sudah didanai (status pendanaan saat ini: '.$proposal->status_pendanaan.').');
        }

        $aturan = [
            'jenis' => ['required', Rule::in(MonevPenilaian::JENIS)],
            // Rekomendasi penilaian mengikuti aturan komentar reviewer:
            // wajib, minimal 20 karakter.
            'rekomendasi' => 'required|string|min:20',
            'batas_tindak_lanjut' => 'nullable|date',
            'seleksi_manual' => 'nullable|boolean',
        ];

        foreach (MonevPenilaian::ASPEK as $field => $meta) {
            $aturan[$field] = 'required|integer|between:1,4';
        }

        $label = ['jenis' => 'Jenis penilaian', 'rekomendasi' => 'Rekomendasi', 'batas_tindak_lanjut' => 'Batas tindak lanjut', 'seleksi_manual' => 'Keputusan selektif LPPM'];

        foreach (MonevPenilaian::ASPEK as $field => $meta) {
            $label[$field] = $meta['label'];
        }

        $request->validate($aturan, array_merge(
            PesanValidasi::pesan($label),
            ['rekomendasi.min' => 'Rekomendasi minimal 20 karakter.']
        ));

        // Satu penilaian per (proposal, jenis).
        if (MonevPenilaian::where('proposal_id', $proposal->id)->where('jenis', $request->jenis)->exists()) {
            return redirect()->back()->withInput()->with('error', 'Penilaian '.$request->jenis.' untuk proposal ini sudah ada.');
        }

        // Monev II selektif (7.7): wajib ada Monev I dulu, dan bila
        // total Monev I >= 65, penilaian ini harus atas keputusan
        // selektif LPPM (checkbox di form).
        if ($request->jenis === 'Monev II') {
            $monevI = MonevPenilaian::where('proposal_id', $proposal->id)->where('jenis', 'Monev I')->first();

            if (! $monevI) {
                return redirect()->back()->withInput()->with('error', 'Monev II hanya bisa dibuat setelah ada penilaian Monev I.');
            }

            if ((float) $monevI->total >= MonevPenilaian::AMBANG_MONEV_II && ! $request->boolean('seleksi_manual')) {
                return redirect()->back()->withInput()->with('error', 'Monev II bersifat selektif: total Monev I proposal ini '.$monevI->total.' (≥ 65). Monev II hanya bisa dibuat atas keputusan selektif LPPM — centang pilihan selektif LPPM bila penilaian ini dibuat atas keputusan tersebut.');
            }
        }

        $skor = $request->only(array_keys(MonevPenilaian::ASPEK));
        $total = MonevPenilaian::hitungTotal($skor);

        $penilaian = MonevPenilaian::create(array_merge($skor, [
            'proposal_id' => $proposal->id,
            'jenis' => $request->jenis,
            'total' => $total,
            'kategori' => MonevPenilaian::kategoriDariTotal($total),
            'rekomendasi' => $request->rekomendasi,
            'batas_tindak_lanjut' => $request->batas_tindak_lanjut,
            'seleksi_manual' => $request->boolean('seleksi_manual'),
            'penilai_id' => auth()->user()->id,
        ]));

        $this->logActivity("LPPM membuat penilaian {$penilaian->jenis} (total: {$penilaian->total}, kategori: {$penilaian->kategori}) untuk proposal ID {$proposal->id}");

        return redirect()->route('monev-penilaian.show', $proposal)
            ->with('success', "Penilaian {$penilaian->jenis} berhasil disimpan (total: {$penilaian->total}, kategori: {$penilaian->kategori}).");
    }
}
