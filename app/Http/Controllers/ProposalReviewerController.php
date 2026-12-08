<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
// ✅ pakai helper biar pasti masuk
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProposalReviewerController extends Controller
{
    /**
     * GET /lppm/plotting — antrean plotting LPPM (story 16).
     * Menampilkan proposal berstatus 'Lolos Verifikasi Fakultas' beserta
     * kandidat reviewer terurut skor kecocokan (story 19).
     */
    public function plotting()
    {
        $proposals = Proposal::where('status', 'Lolos Verifikasi Fakultas')
            ->with(['user', 'skema', 'reviewers', 'members'])
            ->latest()
            ->get();

        $kandidat = [];
        $jumlahKandidat = [];
        foreach ($proposals as $proposal) {
            $kandidat[$proposal->id] = $this->candidatesFor($proposal);
            $jumlahKandidat[$proposal->id] = $this->jumlahKandidat($proposal);
        }

        return view('proposal.plotting', compact('proposals', 'kandidat', 'jumlahKandidat'));
    }

    /**
     * Query dasar kandidat reviewer: semua user role reviewer kecuali
     * pengusul, anggota tim, dan reviewer yang sudah ditugaskan.
     * Dipakai candidatesFor() (dipotong 10 teratas) dan
     * jumlahKandidat() (hitungan penuh, T7 uji manual regresi #12).
     */
    private function kandidatQuery(Proposal $proposal): \Illuminate\Database\Eloquent\Builder
    {
        $terkecuali = collect([$proposal->user_id])
            ->merge($proposal->members->pluck('user_id'))
            ->merge($proposal->reviewers->pluck('id'))
            ->filter()
            ->unique()
            ->all();

        return User::where('role', 'reviewer')
            ->whereNotIn('id', $terkecuali !== [] ? $terkecuali : [0])
            ->orderBy('name');
    }

    /**
     * Jumlah kandidat reviewer untuk satu proposal (T7 uji manual
     * regresi #12): hitungan penuh tanpa potongan ->take(10) di
     * candidatesFor(), supaya blade bisa memperingatkan bila daftar
     * yang tampil terpotong.
     */
    public function jumlahKandidat(Proposal $proposal): int
    {
        return $this->kandidatQuery($proposal)->count();
    }

    /**
     * Kandidat reviewer untuk satu proposal, terurut skor kecocokan.
     * Skor: +2 bila bidang_keahlian reviewer cocok dengan pengaju,
     * +1 bila fakultas reviewer sama dengan fakultas proposal.
     * Pengusul, anggota tim, dan reviewer yang sudah ditugaskan dikeluarkan.
     *
     * @return \Illuminate\Support\Collection<int, array{user: \App\Models\User, skor: int, alasan: array<int, string>}>
     */
    public function candidatesFor(Proposal $proposal): Collection
    {
        $pengaju = $proposal->user;

        $reviewers = $this->kandidatQuery($proposal)->get();

        return $reviewers->map(function (User $reviewer) use ($proposal, $pengaju) {
            $skor = 0;
            $alasan = [];

            $bidangReviewer = trim((string) $reviewer->bidang_keahlian);
            $bidangPengaju = trim((string) ($pengaju?->bidang_keahlian ?? ''));
            if ($bidangReviewer !== '' && $bidangPengaju !== '' &&
                (mb_stripos($bidangReviewer, $bidangPengaju) !== false || mb_stripos($bidangPengaju, $bidangReviewer) !== false)) {
                $skor += 2;
                $alasan[] = 'Bidang cocok';
            }

            if ($reviewer->fakultas_id && (int) $reviewer->fakultas_id === (int) $proposal->fakultas_prodi) {
                $skor += 1;
                $alasan[] = 'Fakultas sama';
            }

            return ['user' => $reviewer, 'skor' => $skor, 'alasan' => $alasan];
        })
            // sortByDesc stabil: reviewer sudah terurut nama, skor sama tetap berurutan nama.
            ->sortByDesc('skor')
            ->values()
            ->take(10);
    }

    // 🔍 SEARCH REVIEWER (buat autocomplete)
    public function search(Request $request)
    {
        // Batasi panjang kata kunci agar LIKE tidak menerima input
        // tak terbatas; parameterisasi query-nya sendiri sudah aman.
        $q = trim((string) $request->input('q', ''));

        if (mb_strlen($q) > 100) {
            return response()->json([]);
        }

        // Kolom `penempatan` TIDAK ADA di tabel users (defect D1 uji
        // regresi 29 Nov 2026: select ini melempar QueryException
        // "Unknown column 'users.penempatan'" sehingga endpoint selalu
        // 500 dan autocomplete reviewer tidak pernah menampilkan saran).
        // `fakultas` (string, mis. "S1 - Teknik Informatika") adalah
        // kolom yang menyimpan nilai penempatan itu; alias sebagai
        // `penempatan` agar bentuk respons JSON tetap sama
        // (id, name, penempatan) seperti yang dipakai JS autocomplete.
        // Param opsional `roles` (F4 uji manual 29 Nov 2026): dipakai
        // autocomplete anggota di form pengajuan (create/edit), yang
        // anggotanya adalah pengaju + reviewer (resolveAnggota). Hanya
        // kedua peran itu yang diizinkan — keduanya sudah terlihat di
        // form yang sama — sehingga nama admin/lppm/dekan/kepala_lppm
        // tidak pernah bocor lewat endpoint ini. Tanpa param, perilaku
        // lama dipertahankan: hanya reviewer (dipakai pencarian
        // reviewer di /proposal-perlu-direview).
        // Revisi pasca-demo LPPM 7 Des 2026, Batch 1 butir E2/E3:
        // kata kunci juga dicocokkan ke NIDN, NIDK, dan NIP (kolom
        // nidk/nip ditambah migrasi 2026_12_07_170000), dan respons
        // membawa jabatan + ketiga nomor identitas agar form bisa
        // menampilkan fakultas/unit dan status personel anggota yang
        // dipilih (jabatan dipakai sebagai status personel — tidak ada
        // kolom status khusus di tabel users).
        $roles = array_values(array_intersect(
            array_map(fn ($r) => trim((string) $r), explode(',', (string) $request->input('roles', ''))),
            ['pengaju', 'reviewer']
        ));
        $roles = $roles !== [] ? $roles : ['reviewer'];

        return User::whereIn('role', $roles)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', '%'.$q.'%')
                    ->orWhere('nidn', 'like', '%'.$q.'%')
                    ->orWhere('nidk', 'like', '%'.$q.'%')
                    ->orWhere('nip', 'like', '%'.$q.'%');
            })
            ->limit(10)
            ->get(['id', 'name', 'fakultas as penempatan', 'jabatan', 'nidn', 'nidk', 'nip']);
    }
}
