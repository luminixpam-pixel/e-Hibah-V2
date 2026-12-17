<?php

namespace App\Http\Controllers;

use App\Helpers\TenggatLaporan;
use App\Models\ActivityLog;
use App\Models\HibahPeriod;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard per role (satu dashboard untuk tiap role).
 *
 * Alur login:
 *  - AuthController::login() mengarahkan user ke dashboard rolenya
 *    lewat dashboardUrlFor() (lihat AuthController).
 *  - Route GET /dashboard memanggil home() di sini, yang juga
 *    mengarahkan ke dashboard sesuai role. Jadi link lama ke
 *    /dashboard tetap berfungsi.
 *
 * Pemetaan role -> dashboard (sesuai enum role di tabel users,
 * setelah migration penambah role). Batch 3: peran verifikator
 * DIHAPUS — verifikasi fakultas dilakukan Dekan.
 *  admin       -> Administrator TI (IT Admin)
 *  pengaju     -> Dosen / Ketua Pengusul & Anggota Tim
 *  reviewer    -> Reviewer
 *  lppm        -> Pengelola LPPM
 *  dekan       -> Pimpinan Fakultas
 *  kepala_lppm -> Kepala LPPM
 *
 * Catatan: DashboardController@index dan view dashboard.blade.php
 * yang lama TIDAK dihapus — tetap ada kalau mau kembali ke
 * satu dashboard bersama.
 */
class RoleDashboardController extends Controller
{
    /**
     * Proposal yang diikuti user sebagai anggota tim (T3 uji manual
     * regresi #12): keanggotaan dicek lewat proposal_members, bukan
     * lewat role — jadi anggota tim ber-role apa pun (reviewer,
     * lppm, dekan, kepala_lppm, admin) melihat proposal
     * yang diikutinya di dashboardnya sendiri. Hanya yang statusnya
     * Menunggu/Diterima; yang Ditolak sudah bukan anggota tim lagi.
     * Proposal sendiri tidak masuk sini (sudah ada di daftar
     * masing-masing dashboard).
     */
    private function proposalDiikutiUntuk(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return Proposal::with(['skema', 'members' => fn ($q) => $q->where('user_id', $user->id)])
            ->where('user_id', '!=', $user->id)
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id)->whereIn('status_konfirmasi', ['Menunggu', 'Diterima']))
            ->latest()
            ->get();
    }

    /**
     * GET /dashboard
     * Arahkan ke dashboard sesuai role user yang login.
     */
    public function home()
    {
        return redirect()->route($this->routeNameFor(Auth::user()->role));
    }

    /**
     * GET /dashboard/admin — Administrator TI (role: admin)
     */
    public function admin()
    {
        $user = Auth::user();

        $stats = [
            'totalUsers' => User::count(),
            'totalProposals' => Proposal::count(),
            'disetujui' => Proposal::where('status_pendanaan', 'Disetujui')->count(),
            // Kartu "Ditolak / Direvisi" harus sama dengan isi /proposal-direvisi,
            // yang memfilter kolom `status` — bukan `status_pendanaan`
            // (uji regresi 29 Nov 2026, D7a).
            'ditolak' => Proposal::where('status', 'Ditolak')->count(),
            'direvisi' => Proposal::whereIn('status', ['Direvisi', 'Revisi Verifikasi Fakultas', 'Revisi'])->count(),
        ];

        $recentLogs = ActivityLog::with('user')->latest()->take(5)->get();
        $recentUsers = User::latest()->take(5)->get();
        $proposalDiikuti = $this->proposalDiikutiUntuk($user);

        return view('dashboard.admin', array_merge(
            compact('user', 'recentLogs', 'recentUsers', 'proposalDiikuti'),
            $stats
        ));
    }

    /**
     * GET /dashboard/pengaju — Dosen / Ketua Pengusul & Anggota Tim (role: pengaju)
     */
    public function pengaju()
    {
        $user = Auth::user();

        $myProposals = Proposal::with(['skema', 'reviews.reviewer', 'verifications'])
            ->where('user_id', $user->id)->latest()->get();

        // Proposal yang diikuti sebagai anggota tim (cara B: keanggotaan
        // dicek lewat proposal_members, bukan lewat role). Hanya yang
        // statusnya Menunggu/Diterima; yang Ditolak sudah bukan anggota
        // tim lagi. Proposal sendiri tidak masuk sini (sudah ada di
        // "Proposal Saya" di atas).
        $proposalDiikuti = $this->proposalDiikutiUntuk($user);

        $stats = [
            'total' => $myProposals->count(),
            'draft' => $myProposals->where('status', 'Draft')->count(),
            // "Dikirim" = sudah dikirim dan masih dalam proses: bukan Draft dan
            // belum ada keputusan akhir, baik di `status` maupun `status_pendanaan`
            // (uji regresi 29 Nov 2026, D7c).
            'dikirim' => $myProposals
                ->whereNotIn('status', ['Draft', 'Disetujui', 'Ditolak', 'Direvisi'])
                ->whereNotIn('status_pendanaan', ['Disetujui', 'Ditolak', 'Direvisi'])
                ->count(),
            'disetujui' => $myProposals->where('status_pendanaan', 'Disetujui')->count(),
            'ditolak' => $myProposals->where('status_pendanaan', 'Ditolak')->count(),
        ];

        $notifications = Notification::where('user_id', $user->id)->latest()->take(5)->get();

        // Kartu tenggat laporan terdekat (17 Des 2026): proposal
        // Disetujui miliknya / yang diikuti sebagai anggota
        // Diterima, yang laporannya belum masuk dan tenggatnya
        // sudah diatur admin/LPPM.
        $daftarTenggatLaporan = TenggatLaporan::daftarUntukUser($user);

        return view('dashboard.pengaju', array_merge(
            compact('user', 'myProposals', 'proposalDiikuti', 'notifications', 'daftarTenggatLaporan'),
            $stats
        ));
    }

    /**
     * GET /dashboard/reviewer — Reviewer (role: reviewer)
     *
     * Satu sumber kebenaran status review (temuan F10, uji manual
     * 29 Nov 2026): daftar tugas di sini HANYA memuat proposal yang
     * ditugaskan kepada reviewer DAN berstatus 'Sedang Direview' —
     * predikat yang sama dengan cabang reviewer di
     * ProposalController::perluDireview() dan ::proposalSedangDireview()
     * serta hitungan 'sedangDireview' di lppm(). Sebelumnya daftar ini
     * memuat SEMUA proposal yang pernah ditugaskan (termasuk yang
     * sudah 'Review Selesai'/diputuskan), sehingga badge status di
     * sini bisa menampilkan 'Sedang Direview' sementara kartu LPPM
     * menunjukkan 0 dan /proposal-sedang-direview kosong — dan tugas
     * yang statusnya keluar dari 'Sedang Direview' hilang dari
     * antrean tanpa penjelasan. Kini tugas keluar dari daftar aktif
     * tepat saat statusnya berubah (mis. semua review masuk ->
     * 'Review Selesai' via ReviewerController::updateProposalStatus),
     * dan tercatat di kartu 'Selesai' (jumlah review yang dikirim).
     * Catatan: tombol 'Isi Review' memang hanya berfungsi untuk
     * proposal 'Sedang Direview' (penjaga di isiReview/submitReview),
     * jadi tugas yang sudah selesai tidak lagi tampil dengan tombol
     * yang selalu menolak.
     */
    public function reviewer()
    {
        $user = Auth::user();

        $assignedIds = DB::table('proposal_reviewers')
            ->where('reviewer_id', $user->id)
            ->pluck('proposal_id');

        // F10: hanya tugas review AKTIF — ditugaskan + status
        // 'Sedang Direview'. Tanpa filter status ini, daftar memuat
        // juga tugas yang sudah selesai/diputuskan.
        $tugasReview = Proposal::whereIn('id', $assignedIds->isEmpty() ? [0] : $assignedIds)
            ->where('status', 'Sedang Direview')
            ->with('user')
            ->latest()
            ->get();

        $reviewedIds = Review::where('reviewer_id', $user->id)->pluck('proposal_id');

        $stats = [
            'totalTugas' => $tugasReview->count(),
            'menunggu' => $tugasReview->whereNotIn('id', $reviewedIds)->count(),
            'selesai' => $reviewedIds->count(),
        ];

        // Proposal yang diikuti sebagai anggota tim (T3 uji manual
        // regresi #12) — reviewer bisa diundang ke tim proposal lain.
        $proposalDiikuti = $this->proposalDiikutiUntuk($user);

        return view('dashboard.reviewer', array_merge(
            compact('user', 'tugasReview', 'proposalDiikuti'),
            $stats
        ));
    }

    /**
     * GET /dashboard/lppm — Pengelola LPPM (role: lppm)
     */
    public function lppm()
    {
        $user = Auth::user();

        $stats = [
            'lolosVerifikasi' => Proposal::where('status', 'Lolos Verifikasi Fakultas')->count(),
            'sedangDireview' => Proposal::where('status', 'Sedang Direview')->count(),
            // H4 (Batch 2): kartu "Review Selesai" menaut ke
            // /proposal-selesai, yang kini juga memuat proposal
            // 'Menunggu Keputusan' (sudah diranking, menunggu
            // Yayasan) — hitung keduanya supaya angka kartu sama
            // dengan isi halaman tujuannya.
            // Samakan persis dengan isi halaman tujuannya
            // (ProposalController::reviewSelesai, 16 Des 2026):
            // halaman itu juga memuat proposal yang sudah
            // diputuskan pendanaannya, jadi kartu menghitung
            // kelompok yang sama agar angkanya tidak berbeda.
            'reviewSelesai' => Proposal::where(function ($q) {
                $q->whereIn('status', ['Review Selesai', 'Menunggu Keputusan'])
                    ->orWhereIn('status_pendanaan', ['Disetujui', 'Ditolak', 'Direvisi']);
            })->count(),
            // Halaman Proposal Disetujui memfilter status alur,
            // jadi kartu menghitung kolom yang sama.
            'disetujui' => Proposal::where('status', 'Disetujui')->count(),
        ];

        $siapPlotting = Proposal::where('status', 'Lolos Verifikasi Fakultas')
            ->with('user')
            ->latest()
            ->take(10)
            ->get();

        // Pemantauan progres review (story 17): review masuk / reviewer ditugaskan.
        // H4 (Batch 2): proposal 'Menunggu Keputusan' tetap dipantau
        // di sini (review-nya sudah lengkap, 100%) supaya tidak
        // hilang dari dashboard LPPM sebelum Yayasan memutuskan.
        $pantauReview = Proposal::whereIn('status', ['Sedang Direview', 'Review Selesai', 'Menunggu Keputusan'])
            ->with(['user', 'reviewers'])
            ->withCount(['reviewers', 'reviews'])
            ->latest()
            ->take(10)
            ->get();

        // Proposal yang diikuti sebagai anggota tim (T3 uji manual
        // regresi #12).
        $proposalDiikuti = $this->proposalDiikutiUntuk($user);

        return view('dashboard.lppm', array_merge(
            compact('user', 'siapPlotting', 'pantauReview', 'proposalDiikuti'),
            $stats
        ));
    }

    /**
     * GET /dashboard/dekan — Pimpinan Fakultas (role: dekan)
     * Proposal difilter berdasarkan fakultas user (fakultas_id).
     * Kalau fakultas user belum diisi, tampilkan semua proposal.
     */
    public function dekan()
    {
        $user = Auth::user();

        $base = Proposal::query();
        if ($user->fakultas_id) {
            $base->where('fakultas_prodi', $user->fakultas_id);
        }

        // Pengelompokan dekan (16 Des 2026): Draft milik pengusul
        // belum masuk fakultas, jadi tidak dihitung; Disetujui /
        // Ditolak memakai status alur yang sama dengan halaman
        // tujuannya, bukan kolom keputusan pendanaan.
        $stats = [
            'total' => (clone $base)->where('status', '!=', 'Draft')->count(),
            'disetujui' => (clone $base)->where('status', 'Disetujui')->count(),
            'ditolak' => (clone $base)->where('status', 'Ditolak')->count(),
        ];

        // Batch 3: antrean verifikasi fakultas — proposal Dikirim
        // dari fakultas Dekan ini saja (cakupan yang sama dengan
        // $base di atas), lengkap dengan hitungan hasil verifikasi
        // fakultasnya. LPPM melihat antrean semua fakultas lewat
        // halaman plotting / daftar proposal (override).
        $antreanVerifikasi = (clone $base)->where('status', 'Dikirim')->with('user')->latest()->get();
        // JANGAN pakai kunci 'antreanVerifikasi' di $stats: array_merge
        // di bawah menimpa compact() (collection) dengan int ini,
        // sehingga blade menerima int dan count() melempar TypeError
        // (bug Batch 3, tes b3 dashboard dekan).
        $stats['jumlahAntreanVerifikasi'] = $antreanVerifikasi->count();
        $stats['lolosVerifikasi'] = (clone $base)->where('status', 'Lolos Verifikasi Fakultas')->count();
        $stats['revisiVerifikasi'] = (clone $base)->where('status', 'Revisi Verifikasi Fakultas')->count();

        // Tanpa Draft, sama seperti kartu dan Daftar Proposal
        // dekan (16 Des 2026).
        $proposals = (clone $base)->where('status', '!=', 'Draft')->with('user')->latest()->take(10)->get();

        // Laporan akhir dosen di fakultas ini saja (Fase 4, story 27):
        // hanya proposal yang sudah punya file laporan akhir.
        $laporanAkhir = (clone $base)->whereNotNull('file_laporan_akhir')
            ->with('user')->latest()->take(10)->get();

        // Proposal yang diikuti sebagai anggota tim (T3 uji manual
        // regresi #12).
        $proposalDiikuti = $this->proposalDiikutiUntuk($user);

        return view('dashboard.dekan', array_merge(
            compact('user', 'proposals', 'laporanAkhir', 'proposalDiikuti', 'antreanVerifikasi'),
            $stats
        ));
    }

    /**
     * GET /dashboard/kepala-lppm — Kepala LPPM (role: kepala_lppm)
     */
    public function kepalaLppm()
    {
        $user = Auth::user();

        // H4 (Batch 2): kartu "Menunggu Rangkuman" menaut ke
        // /proposal-selesai — hitung 'Review Selesai' (belum
        // diranking) DAN 'Menunggu Keputusan' (sudah diranking,
        // menunggu Yayasan) supaya angka kartu sama dengan isi
        // halaman tujuannya.
        // Angka kartu disamakan persis dengan isi halaman
        // tujuannya (16 Des 2026), sama seperti dashboard LPPM:
        // Review Selesai juga memuat yang sudah diputuskan
        // pendanaannya; Disetujui/Ditolak/Direvisi memakai status
        // alur halaman masing-masing.
        $stats = [
            'menungguKeputusan' => Proposal::where(function ($q) {
                $q->whereIn('status', ['Review Selesai', 'Menunggu Keputusan'])
                    ->orWhereIn('status_pendanaan', ['Disetujui', 'Ditolak', 'Direvisi']);
            })->count(),
            'disetujui' => Proposal::where('status', 'Disetujui')->count(),
            'ditolak' => Proposal::where('status', 'Ditolak')->count(),
            'direvisi' => Proposal::whereIn('status', ['Ditolak', 'Direvisi', 'Revisi Verifikasi Fakultas', 'Revisi'])->count(),
        ];

        // H4 (Batch 2): proposal yang sudah diranking ('Menunggu
        // Keputusan') tetap tercantum di sini — review-nya sudah
        // selesai dan keputusan Yayasan masih ditunggu.
        $siapDiputuskan = Proposal::whereIn('status', ['Review Selesai', 'Menunggu Keputusan'])
            ->with('user')
            ->latest()
            ->take(10)
            ->get();

        // H4 (Batch 2): riwayat ini HANYA memuat keputusan akhir
        // (status_pendanaan Disetujui/Ditolak/Direvisi) — proposal
        // 'Menunggu Keputusan' status_pendanaan-nya masih 'Proses',
        // jadi sengaja tidak tampil di sini (bukan keputusan akhir).
        $riwayatKeputusan = Proposal::whereIn('status_pendanaan', ['Disetujui', 'Ditolak', 'Direvisi'])
            ->with('user')
            ->latest()
            ->take(5)
            ->get();

        // Analitik per periode (Fase 4, story 26): hitungan proposal per
        // status untuk tiap periode hibah. Total per periode dihitung
        // terpisah (COUNT(*)) supaya tetap benar bila ada status di luar
        // daftar kanonis di bawah.
        $analitikStatus = ['Draft', 'Dikirim', 'Revisi Verifikasi Fakultas', 'Lolos Verifikasi Fakultas', 'Sedang Direview', 'Review Selesai', 'Menunggu Keputusan', 'Hasil Revisi', 'Disetujui', 'Ditolak', 'Direvisi'];

        $counts = Proposal::selectRaw('periode_id, status, COUNT(*) as jumlah')
            ->groupBy('periode_id', 'status')
            ->get();

        $analitikPeriode = [];
        foreach (HibahPeriod::orderBy('start_date')->get() as $periode) {
            $row = [
                'periode' => $periode->nama ?: $periode->start_date->format('d M Y'),
                'total' => 0,
                'status' => array_fill_keys($analitikStatus, 0),
            ];
            foreach ($counts->where('periode_id', $periode->id) as $c) {
                $row['total'] += $c->jumlah;
                if (array_key_exists($c->status, $row['status'])) {
                    $row['status'][$c->status] = $c->jumlah;
                }
            }
            $analitikPeriode[] = $row;
        }

        // Proposal tanpa periode (periode_id null).
        $tanpaPeriode = $counts->whereNull('periode_id');
        if ($tanpaPeriode->isNotEmpty()) {
            $row = ['periode' => 'Tanpa periode', 'total' => 0, 'status' => array_fill_keys($analitikStatus, 0)];
            foreach ($tanpaPeriode as $c) {
                $row['total'] += $c->jumlah;
                if (array_key_exists($c->status, $row['status'])) {
                    $row['status'][$c->status] = $c->jumlah;
                }
            }
            $analitikPeriode[] = $row;
        }

        // Proposal yang diikuti sebagai anggota tim (T3 uji manual
        // regresi #12).
        $proposalDiikuti = $this->proposalDiikutiUntuk($user);

        return view('dashboard.kepala-lppm', array_merge(
            compact('user', 'siapDiputuskan', 'riwayatKeputusan', 'analitikPeriode', 'analitikStatus', 'proposalDiikuti'),
            $stats
        ));
    }

    /**
     * Nama route dashboard sesuai role.
     * Role yang tidak dikenal diarahkan ke dashboard pengaju
     * (paling umum) supaya tidak terjadi redirect loop ke /dashboard.
     */
    protected function routeNameFor(?string $role): string
    {
        return match ($role) {
            'admin' => 'dashboard.admin',
            'pengaju' => 'dashboard.pengaju',
            'reviewer' => 'dashboard.reviewer',
            'lppm' => 'dashboard.lppm',
            'dekan' => 'dashboard.dekan',
            'kepala_lppm' => 'dashboard.kepala-lppm',
            default => 'dashboard.pengaju',
        };
    }
}
