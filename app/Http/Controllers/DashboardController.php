<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\DokumenResmi;
use App\Models\Fakultas;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Utama berdasarkan Role
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $role = $user->role ?? null;
        // Tahun dari query string dipakai di whereYear() (binding aman
        // dari injeksi), tetapi tetap dibatasi ke angka 4 digit yang
        // wajar agar nilai aneh tidak menghasilkan statistik kosong
        // yang membingungkan.
        $tahun = (int) $request->get('tahun', date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        // --- TAMBAHKAN INI ---
        // Diperlukan agar form popup pengaju tidak kosong/error
        $list_fakultas = Fakultas::all();

        $all_dosen = User::where('role', 'pengaju')->get();

        // ================= BASE QUERY BERDASARKAN ROLE =================
        $baseQuery = Proposal::whereYear('created_at', $tahun);

        if ($role === 'pengaju') {
            $baseQuery->where('user_id', $user->id);
        } elseif ($role === 'reviewer') {
            $assignedIds = DB::table('proposal_reviewers')
                ->where('reviewer_id', $user->id)
                ->pluck('proposal_id');
            $baseQuery->whereIn('id', $assignedIds->isEmpty() ? [0] : $assignedIds);
        }

        // ================= HITUNG STATISTIK (Untuk Card) =================
        $stats = [
            'daftarProposalCount' => (clone $baseQuery)->where('status', 'Dikirim')->count(),
            // Selaras dengan isi halaman /proposal-perlu-direview
            // (ProposalController::perluDireview, cabang staf): halaman
            // itu menampilkan 5 status, bukan hanya 'Perlu Direview'.
            // Sebelumnya kartu antrean hanya menghitung status
            // 'Perlu Direview' sehingga angkanya lebih kecil dari isi
            // halaman tujuannya.
            'perluDireviewCount' => (clone $baseQuery)->whereIn('status', ['Dikirim', 'Perlu Direview', 'Lolos Verifikasi Fakultas', 'Sedang Direview', 'Hasil Revisi'])->count(),
            'sedangDireviewCount' => (clone $baseQuery)->where('status', 'Sedang Direview')->count(),
            'reviewSelesaiCount' => (clone $baseQuery)->whereIn('status', ['Review Selesai', 'Hasil Revisi', 'Disetujui'])->count(),
            'disetujuiCount' => (clone $baseQuery)->where('status_pendanaan', 'Disetujui')->count(),
            'ditolakCount' => (clone $baseQuery)->where('status_pendanaan', 'Ditolak')->count(),
            'direvisiCount' => (clone $baseQuery)->where('status_pendanaan', 'Direvisi')->count(),
            'hasilRevisiCount' => (clone $baseQuery)->where('status', 'Hasil Revisi')->count(),
        ];

        // ================= DATA KHUSUS REVIEWER =================
        $tugasReview = null;
        if ($role === 'reviewer') {
            $tugasReview = Proposal::whereIn('id', function ($q) use ($user) {
                $q->select('proposal_id')->from('proposal_reviewers')->where('reviewer_id', $user->id);
            })->with('user')->latest()->get();
        }

        $latestProposal = Proposal::where('user_id', $user->id)->latest()->first();

        // ================= DATA KHUSUS ADMIN =================
        // Berikan default collect() agar @forelse di Blade tidak error jika bukan admin
        $rekapFakultas = ($role === 'admin') ? $this->getRekapFakultas($tahun) : collect();
        $ringkasanLaporan = ($role === 'admin') ? $this->getRingkasanAdmin($tahun) : null;

        $dokumenResmi = DokumenResmi::latest()->take(3)->get();
        $notifications = Notification::where('user_id', $user->id)->latest()->take(5)->get();

        // Tambahkan 'list_fakultas' ke dalam compact
        return view('dashboard', array_merge($stats, compact(
            'user', 'role', 'tahun', 'latestProposal', 'tugasReview', 'list_fakultas',
            'rekapFakultas', 'ringkasanLaporan', 'dokumenResmi', 'notifications', 'all_dosen'
        )));
    }

    /**
     * Memperbarui Profil User
     */
    public function updateProfile(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'nidn' => 'nullable|string|max:50',
            'no_telepon' => 'nullable|string|max:20',
            'fakultas' => 'nullable|string',
            'program_studi' => 'nullable|string|max:100',
            'jabatan' => 'nullable|string|max:100',
        ], PesanValidasi::pesan([
            'name' => 'Nama',
            'nidn' => 'NIDN',
            'no_telepon' => 'Nomor telepon',
            'fakultas' => 'Fakultas',
            'program_studi' => 'Program studi',
            'jabatan' => 'Jabatan',
        ]));

        $user->update($request->only([
            'name', 'nidn', 'no_telepon', 'fakultas', 'program_studi', 'jabatan',
        ]));

        return redirect()->back()->with('success', 'Profil berhasil diperbarui!');
    }

    /**
     * Menampilkan Riwayat Dosen (Khusus Admin)
     */
    public function riwayatDosen(Request $request)
    {
        $riwayatDosen = $this->dataRiwayatDosen($request->get('search'));

        return view('admin.riwayat_dosen', compact('riwayatDosen'));
    }

    /**
     * Cetak Laporan Indeks Produktivitas Dosen sebagai PDF resmi
     * (kop LPPM + ringkasan + tabel ranking), menggantikan cetak
     * halaman browser yang hasilnya seperti tangkapan layar
     * (permintaan 15 Des 2026). Mengikuti filter pencarian yang
     * sedang aktif di halaman Indeks Produktivitas Dosen.
     */
    public function cetakRiwayatDosen(Request $request)
    {
        $search = trim((string) $request->get('search', ''));

        // Ranking sesungguhnya: pengajuan terbanyak dulu, lalu dana
        // terserap terbesar, lalu nama.
        $riwayatDosen = $this->dataRiwayatDosen($search !== '' ? $search : null)
            ->sortBy([
                ['total_pengajuan', 'desc'],
                ['total_dana', 'desc'],
                ['name', 'asc'],
            ])
            ->values();

        $pdf = Pdf::loadView('admin.laporan-produktivitas-dosen', [
            'riwayatDosen' => $riwayatDosen,
            'search' => $search,
            'dicetakPada' => now(),
            'dicetakOleh' => auth()->user()->name ?? '-',
        ]);

        return $pdf->setPaper('a4', 'portrait')
            ->stream('Laporan-Indeks-Produktivitas-Dosen-'.now()->format('Ymd-His').'.pdf');
    }

    private function dataRiwayatDosen($search)
    {
        return User::whereIn('role', ['pengaju', 'reviewer']) // Menampilkan keduanya
            // Temuan 3 (uji #11): muat relasi fakultas untuk kolom
            // "Fakultas" — tanpa ini `getRelationValue('fakultas')`
            // di blade mengembalikan null dan sel jatuh ke string
            // penempatan (nama prodi).
            ->with('fakultas')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nidn', 'like', "%{$search}%");
                });
            })
            ->withCount([
                'proposals as total_pengajuan',
                'proposals as total_disetujui' => function ($query) {
                    // Pastikan string 'Disetujui' sesuai dengan enum di database Anda
                    $query->where('status_pendanaan', 'Disetujui');
                },
            ])
            ->withSum(['proposals as total_dana' => function ($query) {
                $query->where('status_pendanaan', 'Disetujui');
            }], 'biaya') // 'biaya' adalah kolom nominal uang di tabel proposals
            ->get();
    }

    /**
     * DETAIL RIWAYAT DOSEN (Khusus Admin)
     * Route: /riwayat-dosen/{id}
     */
    public function detailDosen($id)
    {
        [$dosen, $proposals, $stats] = $this->dataDetailDosen($id);

        return view('admin.detail_riwayat_dosen', compact('dosen', 'proposals', 'stats'));
    }

    /**
     * Cetak Detail Produktivitas Dosen sebagai PDF resmi (kop LPPM
     * + identitas dosen + ringkasan + daftar proposal), menggantikan
     * cetak halaman browser (permintaan 15 Des 2026).
     */
    public function cetakDetailDosen($id)
    {
        [$dosen, $proposals, $stats] = $this->dataDetailDosen($id);

        $pdf = Pdf::loadView('admin.laporan-detail-dosen', [
            'dosen' => $dosen,
            'proposals' => $proposals,
            'stats' => $stats,
            'dicetakPada' => now(),
            'dicetakOleh' => auth()->user()->name ?? '-',
        ]);

        $nama = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $dosen->name);

        return $pdf->setPaper('a4', 'portrait')
            ->stream('Laporan-Detail-Produktivitas-'.$nama.'-'.now()->format('Ymd-His').'.pdf');
    }

    private function dataDetailDosen($id): array
    {
        $dosen = User::with('fakultas')->where('role', 'pengaju')->findOrFail($id);

        $proposals = Proposal::with(['fakultas'])
            ->where('user_id', $dosen->id)
            ->latest()
            ->get();

        $totalPengajuan = $proposals->count();
        $totalDisetujui = $proposals->where('status_pendanaan', 'Disetujui')->count();
        $totalDitolak = $proposals->where('status_pendanaan', 'Ditolak')->count();
        $totalDirevisi = $proposals->where('status_pendanaan', 'Direvisi')->count();
        $totalDana = $proposals->where('status_pendanaan', 'Disetujui')->sum('biaya');
        $successRate = $totalPengajuan > 0 ? ($totalDisetujui / $totalPengajuan) * 100 : 0;

        $stats = compact(
            'totalPengajuan',
            'totalDisetujui',
            'totalDitolak',
            'totalDirevisi',
            'totalDana',
            'successRate'
        );

        return [$dosen, $proposals, $stats];
    }

    // ================= HELPER METHODS (Private) =================

    private function getRekapFakultas($tahun)
    {
        return DB::table('fakultas')
            // Kita hubungkan tabel fakultas dengan tabel proposals
            ->leftJoin('proposals', 'fakultas.id', '=', 'proposals.fakultas_prodi')
            ->select(
                'fakultas.nama_fakultas as fakultas', // INI PENTING: Mengambil teks nama
                DB::raw('COUNT(proposals.id) as total_pengajuan'),
                DB::raw("SUM(CASE WHEN proposals.status_pendanaan = 'Disetujui' THEN 1 ELSE 0 END) as total_disetujui"),
                DB::raw('SUM(IFNULL(proposals.biaya, 0)) as total_biaya')
            )
            // Filter berdasarkan tahun proposal
            ->whereYear('proposals.created_at', $tahun)
            ->groupBy('fakultas.id', 'fakultas.nama_fakultas')
            ->get();
    }

    private function getRingkasanAdmin($tahun)
    {
        return [
            'total_dana' => Proposal::whereYear('created_at', $tahun)->where('status_pendanaan', 'Disetujui')->sum('biaya'),
            'total_penerima' => Proposal::whereYear('created_at', $tahun)->where('status_pendanaan', 'Disetujui')->count(),
            'total_pengajuan' => Proposal::whereYear('created_at', $tahun)->count(),
        ];
    }

    public function updateRole(Request $request, $id)
    {
        // Pastikan hanya admin yang bisa akses
        if (Auth::user()->role !== 'admin') {
            abort(403);
        }

        $user = User::findOrFail($id);

        // SEBELUMNYA: nilai role dari request disimpan mentah tanpa
        // validasi — string apa pun (mis. 'superadmin', '') bisa
        // masuk ke kolom role dan merusak alur role user itu.
        $request->validate([
            'role' => 'required|in:admin,pengaju,reviewer,lppm,dekan,kepala_lppm',
        ], PesanValidasi::pesan([
            'role' => 'Role',
        ]));

        // 🔒 Admin tidak boleh mengubah role akunnya sendiri (lihat
        // AdminController@updateUser untuk alasannya).
        if ((int) $user->id === (int) Auth::user()->id && $request->role !== $user->role) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $user->role = $request->role; // 'admin', 'reviewer', atau 'pengaju'
        $user->save();

        return back()->with('success', 'Role user '.$user->name.' berhasil diubah!');
    }
}
