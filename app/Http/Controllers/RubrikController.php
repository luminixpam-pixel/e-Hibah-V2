<?php

namespace App\Http\Controllers;

use App\Helpers\PesanValidasi;
use App\Models\Rubrik;
use Illuminate\Http\Request;

/**
 * Kelola rubrik penilaian (Tier 2, 30 Nov 2026).
 *
 * Pola mengikuti SkemaController: controller flat, validasi di trust
 * boundary, redirect + flash message. Otorisasi ditangani route
 * (middleware role:admin) — controller ini tidak membandingkan role
 * sendiri.
 *
 * Hanya ada 3 rubrik (track penelitian, khusus, pkm): tidak ada
 * create/delete rubrik. Yang bisa diubah: nama, skala, skor_maks,
 * skor yang diizinkan, dan nama/bobot/keaktifan tiap kriteria.
 * Jumlah bobot kriteria AKTIF harus 100 (toleransi 0,01).
 */
class RubrikController extends Controller
{
    /**
     * Daftar ketiga rubrik beserta kriterianya.
     */
    public function index()
    {
        // Urutan tampil: penelitian, khusus, pkm. FIELD() hanya ada
        // di MySQL — di SQLite (test suite) query ini 500 — jadi
        // pakai CASE yang portabel di MySQL maupun SQLite.
        $rubriks = Rubrik::with('kriterias')
            ->orderByRaw("CASE track WHEN 'penelitian' THEN 0 WHEN 'khusus' THEN 1 WHEN 'pkm' THEN 2 ELSE 3 END")
            ->get();

        return view('admin.rubrik.index', compact('rubriks'));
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

        // Skor yang diizinkan: terima array (test/API) atau string
        // dipisah koma dari form ("1,2,4,5").
        $skorDiizinkan = $request->input('skor_diizinkan');

        if (is_string($skorDiizinkan)) {
            $skorDiizinkan = array_filter(array_map(
                fn ($nilai) => trim($nilai),
                explode(',', $skorDiizinkan)
            ), fn ($nilai) => $nilai !== '');
        }

        if (! is_array($skorDiizinkan) || $skorDiizinkan === []) {
            return back()->withErrors(['skor_diizinkan' => 'Skor yang diizinkan wajib diisi.'])->withInput();
        }

        $skorDiizinkan = array_values(array_unique(array_map('intval', $skorDiizinkan)));

        foreach ($skorDiizinkan as $skor) {
            if ($skor < 1 || $skor > $skorMaks) {
                return back()->withErrors(['skor_diizinkan' => "Skor yang diizinkan harus bilangan bulat 1 sampai {$skorMaks}."])->withInput();
            }
        }

        sort($skorDiizinkan);

        // Bobot kriteria AKTIF harus berjumlah 100 (toleransi 0,01)
        // dan minimal 1 kriteria aktif.
        $kriteriaInput = $validated['kriteria'];
        $jumlahAktif = 0;
        $totalBobotAktif = 0.0;

        foreach ($kriteriaInput as $item) {
            if (! empty($item['aktif'])) {
                $jumlahAktif++;
                $totalBobotAktif += (float) $item['bobot'];
            }
        }

        if ($jumlahAktif < 1) {
            return back()->withErrors(['kriteria' => 'Minimal 1 kriteria harus aktif.'])->withInput();
        }

        if (abs($totalBobotAktif - 100) > 0.01) {
            return back()->withErrors(['kriteria' => 'Total bobot kriteria aktif harus 100 (saat ini '.rtrim(rtrim(number_format($totalBobotAktif, 2, '.', ''), '0'), '.').').'])->withInput();
        }

        $rubrik->update([
            'nama' => $validated['nama'],
            'skala' => $validated['skala'],
            'skor_maks' => $validated['skor_maks'],
            'skor_diizinkan' => $skorDiizinkan,
        ]);

        foreach ($kriteriaInput as $urutan => $item) {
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
}
