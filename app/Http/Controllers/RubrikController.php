<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\RubrikKriteria;
use App\Models\Skema;
use Illuminate\Http\Request;

/**
 * Kelola rubrik penilaian (Tier 2, 30 Nov 2026; dilengkapi
 * 30 Nov 2026: tambah rubrik, toggle aktif, hapus kriteria/rubrik).
 *
 * Pola mengikuti SkemaController: controller flat, validasi di trust
 * boundary, redirect + flash message. Otorisasi ditangani route
 * (middleware role:admin) — controller ini tidak membandingkan role
 * sendiri.
 *
 * Yang bisa diubah admin tanpa ubah kode: nama rubrik, skala,
 * skor_maks, skor yang diizinkan, dan nama/bobot/keaktifan tiap
 * kriteria; tambah kriteria baru; tambah rubrik baru (track bebas,
 * dipakai proposal yang skemanya berkategori sama — lihat
 * Rubrik::untukProposal()); nonaktifkan rubrik utuh; hapus kriteria
 * nonaktif dan hapus rubrik (dengan guard, lihat destroy() dan
 * destroyKriteria()). Jumlah bobot kriteria AKTIF harus 100
 * (toleransi 0,01). Rumus total nilai SENGAJA tetap hardcode di
 * Rubrik::hitungTotal() — lihat laporan batch ini.
 */
class RubrikController extends Controller
{
    /**
     * Daftar rubrik beserta kriterianya.
     */
    public function index()
    {
        // Urutan tampil: penelitian, khusus, pkm, lalu track lain.
        // FIELD() hanya ada di MySQL — di SQLite (test suite) query
        // ini 500 — jadi pakai CASE yang portabel di MySQL maupun
        // SQLite.
        $rubriks = Rubrik::with('kriterias')
            ->orderByRaw("CASE track WHEN 'penelitian' THEN 0 WHEN 'khusus' THEN 1 WHEN 'pkm' THEN 2 ELSE 3 END")
            ->get();

        return view('admin.rubrik.index', compact('rubriks'));
    }

    /**
     * Form tambah rubrik baru.
     */
    public function create()
    {
        // Kategori skema yang ada, sebagai panduan penamaan track
        // (track = nama kategori huruf kecil).
        $kategoris = Skema::query()->distinct()->orderBy('kategori')->pluck('kategori')->all();

        return view('admin.rubrik.create', compact('kategoris'));
    }

    /**
     * Simpan rubrik baru beserta kriterianya.
     */
    public function store(Request $request)
    {
        // Track dinormalisasi huruf kecil — pemetaan
        // Rubrik::untukProposal() memakai strtolower(kategori).
        $trackInput = $request->input('track', '');
        $request->merge(['track' => is_string($trackInput) ? mb_strtolower(trim($trackInput)) : '']);

        // Baris kriteria yang kosong (nama tidak diisi) di form
        // tambah dianggap tidak ada — bukan error.
        $kriteriaInput = $request->input('kriteria', []);

        if (is_array($kriteriaInput)) {
            $request->merge(['kriteria' => array_values(array_filter(
                $kriteriaInput,
                fn ($item) => is_array($item) && trim((string) ($item['nama'] ?? '')) !== ''
            ))]);
        }

        $skorMaks = (int) $request->input('skor_maks', 5);

        $validated = $request->validate([
            'track' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9][a-z0-9_-]*$/', 'unique:rubriks,track'],
            'nama' => 'required|string|max:255',
            'skala' => 'required|integer|min:1',
            'skor_maks' => 'required|integer|min:2|max:10',
            'skor_diizinkan' => 'required',
            'aktif' => 'nullable|boolean',
            'kriteria' => 'required|array|min:1',
            'kriteria.*.nama' => 'required|string|max:255',
            'kriteria.*.bobot' => 'required|numeric|min:0|max:100',
            'kriteria.*.aktif' => 'nullable|boolean',
        ], PesanValidasi::pesan([
            'track' => 'Track',
            'nama' => 'Nama rubrik',
            'skala' => 'Skala',
            'skor_maks' => 'Skor maksimal',
            'skor_diizinkan' => 'Skor yang diizinkan',
            'kriteria' => 'Kriteria',
            'kriteria.*.nama' => 'Nama kriteria',
            'kriteria.*.bobot' => 'Bobot kriteria',
        ]));

        $skorDiizinkan = $this->parseSkorDiizinkan($request, $skorMaks);

        if (is_string($skorDiizinkan)) {
            return back()->withErrors(['skor_diizinkan' => $skorDiizinkan])->withInput();
        }

        $errorBobot = $this->cekBobotAktif($validated['kriteria']);

        if ($errorBobot !== null) {
            return back()->withErrors(['kriteria' => $errorBobot])->withInput();
        }

        $rubrik = Rubrik::create([
            'track' => $validated['track'],
            'nama' => $validated['nama'],
            'skala' => $validated['skala'],
            'skor_maks' => $validated['skor_maks'],
            'skor_diizinkan' => $skorDiizinkan,
            'aktif' => (bool) ($validated['aktif'] ?? true),
        ]);

        foreach ($validated['kriteria'] as $urutan => $item) {
            $rubrik->kriterias()->create([
                'nama' => $item['nama'],
                'bobot' => $item['bobot'],
                'urutan' => $urutan + 1,
                'aktif' => ! empty($item['aktif']),
            ]);
        }

        return redirect()->route('admin.rubrik.index')->with('success', 'Rubrik baru berhasil ditambahkan.');
    }

    /**
     * Form ubah rubrik.
     */
    public function edit(Rubrik $rubrik)
    {
        $rubrik->load('kriterias');

        return view('admin.rubrik.edit', compact('rubrik'));
    }

    /**
     * Simpan perubahan rubrik beserta kriterianya.
     */
    public function update(Request $request, Rubrik $rubrik)
    {
        $skorMaks = (int) $request->input('skor_maks', $rubrik->skor_maks);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'skala' => 'required|integer|min:1',
            'skor_maks' => 'required|integer|min:2|max:10',
            'skor_diizinkan' => 'required',
            'kriteria' => 'required|array|min:1',
            'kriteria.*.id' => 'nullable|integer|exists:rubrik_kriterias,id',
            'kriteria.*.nama' => 'required|string|max:255',
            'kriteria.*.bobot' => 'required|numeric|min:0|max:100',
            'kriteria.*.aktif' => 'nullable|boolean',
        ], PesanValidasi::pesan([
            'nama' => 'Nama rubrik',
            'skala' => 'Skala',
            'skor_maks' => 'Skor maksimal',
            'skor_diizinkan' => 'Skor yang diizinkan',
            'kriteria' => 'Kriteria',
            'kriteria.*.nama' => 'Nama kriteria',
            'kriteria.*.bobot' => 'Bobot kriteria',
        ]));

        $skorDiizinkan = $this->parseSkorDiizinkan($request, $skorMaks);

        if (is_string($skorDiizinkan)) {
            return back()->withErrors(['skor_diizinkan' => $skorDiizinkan])->withInput();
        }

        $errorBobot = $this->cekBobotAktif($validated['kriteria']);

        if ($errorBobot !== null) {
            return back()->withErrors(['kriteria' => $errorBobot])->withInput();
        }

        $rubrik->update([
            'nama' => $validated['nama'],
            'skala' => $validated['skala'],
            'skor_maks' => $validated['skor_maks'],
            'skor_diizinkan' => $skorDiizinkan,
        ]);

        foreach ($validated['kriteria'] as $urutan => $item) {
            $dataKriteria = [
                'nama' => $item['nama'],
                'bobot' => $item['bobot'],
                'urutan' => $urutan + 1,
                'aktif' => ! empty($item['aktif']),
            ];

            if (! empty($item['id'])) {
                $rubrik->kriterias()->where('id', $item['id'])->update($dataKriteria);
            } else {
                $rubrik->kriterias()->create($dataKriteria);
            }
        }

        return redirect()->route('admin.rubrik.index')->with('success', 'Rubrik berhasil diperbarui.');
    }

    /**
     * Aktif/nonaktif rubrik utuh. Rubrik nonaktif tidak dipakai
     * Rubrik::untukProposal() — form review track itu menolak
     * penilaian sampai rubrik diaktifkan lagi. Toggle bisa
     * dibatalkan kapan saja dari halaman yang sama.
     */
    public function toggle(Rubrik $rubrik)
    {
        $rubrik->update(['aktif' => ! $rubrik->aktif]);

        return back()->with('success', $rubrik->aktif
            ? "Rubrik {$rubrik->nama} diaktifkan — penilaian track {$rubrik->track} bisa dipakai lagi."
            : "Rubrik {$rubrik->nama} dinonaktifkan — form review untuk track {$rubrik->track} akan menolak penilaian sampai rubrik diaktifkan lagi.");
    }

    /**
     * Hapus rubrik beserta kriterianya (FK cascadeOnDelete).
     *
     * Guard: (1) rubrik 'penelitian' tidak bisa dihapus — rubrik
     * ini adalah fallback Rubrik::untukProposal() untuk semua
     * proposal yang kategorinya belum punya rubrik sendiri; bila
     * dihapus, form review proposal penelitian tidak bisa dinilai.
     * (2) Rubrik yang masih dirujuk review tidak bisa dihapus —
     * meski snapshot menjaga tampilan review lama, penghapusan
     * memutus jejak rubrik_id dan tidak bisa dibatalkan. Jejak
     * dicek di dua tempat (T1 uji manual regresi #12): kolom
     * rubrik_id DAN rubrik_snapshot->rubrik_id — review lama
     * pra-rubrik yang rubrik_id-nya masih NULL (sebelum backfill
     * 2026_11_30_120000) tetap tertangkap lewat snapshotnya.
     * Untuk kedua kasus: nonaktifkan saja rubriknya.
     */
    public function destroy(Rubrik $rubrik)
    {
        if ($rubrik->track === 'penelitian') {
            return back()->with('error', 'Rubrik penelitian tidak bisa dihapus — rubrik ini adalah rubrik bawaan (fallback) untuk semua proposal yang belum punya rubrik track sendiri. Nonaktifkan saja bila perlu.');
        }

        $dirujukReview = Review::where('rubrik_id', $rubrik->id)->exists()
            || Review::where('rubrik_snapshot->rubrik_id', $rubrik->id)->exists();

        if ($dirujukReview) {
            return back()->with('error', 'Rubrik ini tidak bisa dihapus karena masih ada review yang merujuknya. Nonaktifkan saja bila rubrik sudah tidak dipakai.');
        }

        $nama = $rubrik->nama;
        $rubrik->delete();

        return back()->with('success', "Rubrik {$nama} berhasil dihapus beserta kriterianya.");
    }

    /**
     * Hapus satu kriteria.
     *
     * Guard: (1) hanya kriteria NONAKTIF yang bisa dihapus —
     * penghapusan kriteria aktif akan merusak total bobot aktif
     * 100; nonaktifkan dulu lewat form Ubah (dan seimbangkan
     * bobotnya), baru hapus. (2) Kriteria terakhir rubrik tidak
     * bisa dihapus — setiap rubrik wajib punya minimal 1 kriteria.
     * Aman untuk review lama: nilai tersimpan per posisi dan
     * rincian kriteria beku di reviews.rubrik_snapshot — id
     * kriteria tidak pernah dipakai untuk lookup tampilan.
     */
    public function destroyKriteria(RubrikKriteria $kriteria)
    {
        $rubrik = $kriteria->rubrik;

        if ($kriteria->aktif) {
            return back()->with('error', 'Kriteria aktif tidak bisa dihapus. Nonaktifkan dulu lewat form Ubah, pastikan total bobot aktif tetap 100, baru hapus.');
        }

        if ($rubrik->kriterias()->count() <= 1) {
            return back()->with('error', 'Kriteria terakhir rubrik tidak bisa dihapus — setiap rubrik wajib punya minimal 1 kriteria.');
        }

        $nama = $kriteria->nama;
        $kriteria->delete();

        return back()->with('success', "Kriteria {$nama} berhasil dihapus.");
    }

    /**
     * Skor yang diizinkan: terima array (test/API) atau string
     * dipisah koma dari form ("1,2,4,5"). Kembalikan array skor
     * terurut, atau pesan error (string) bila tidak valid.
     */
    private function parseSkorDiizinkan(Request $request, int $skorMaks): array|string
    {
        $skorDiizinkan = $request->input('skor_diizinkan');

        if (is_string($skorDiizinkan)) {
            $skorDiizinkan = array_filter(array_map(
                fn ($nilai) => trim($nilai),
                explode(',', $skorDiizinkan)
            ), fn ($nilai) => $nilai !== '');
        }

        if (! is_array($skorDiizinkan) || $skorDiizinkan === []) {
            return 'Skor yang diizinkan wajib diisi.';
        }

        $skorDiizinkan = array_values(array_unique(array_map('intval', $skorDiizinkan)));

        foreach ($skorDiizinkan as $skor) {
            if ($skor < 1 || $skor > $skorMaks) {
                return "Skor yang diizinkan harus bilangan bulat 1 sampai {$skorMaks}.";
            }
        }

        sort($skorDiizinkan);

        return $skorDiizinkan;
    }

    /**
     * Bobot kriteria AKTIF harus berjumlah 100 (toleransi 0,01)
     * dan minimal 1 kriteria aktif. Kembalikan pesan error atau
     * null bila valid.
     */
    private function cekBobotAktif(array $kriteriaInput): ?string
    {
        $jumlahAktif = 0;
        $totalBobotAktif = 0.0;

        foreach ($kriteriaInput as $item) {
            if (! empty($item['aktif'])) {
                $jumlahAktif++;
                $totalBobotAktif += (float) $item['bobot'];
            }
        }

        if ($jumlahAktif < 1) {
            return 'Minimal 1 kriteria harus aktif.';
        }

        if (abs($totalBobotAktif - 100) > 0.01) {
            return 'Total bobot kriteria aktif harus 100 (saat ini '.rtrim(rtrim(number_format($totalBobotAktif, 2, '.', ''), '0'), '.').').';
        }

        return null;
    }
}
