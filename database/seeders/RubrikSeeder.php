<?php

namespace Database\Seeders;

use App\Models\Rubrik;
use Illuminate\Database\Seeder;

class RubrikSeeder extends Seeder
{
    /**
     * Rubrik penilaian (Tier 2, 30 Nov 2026) dari Panduan Pelaksanaan
     * Penelitian, Publikasi dan HKI Universitas YARSI Edisi II
     * (penelitian + khusus: 4 kriteria, skala 500, skor 1/2/4/5)
     * dan DRAF Panduan Hibah Internal PkM UY 2027 (PkM: 7 aspek,
     * skala 100, skor 1–4).
     *
     * Idempotent: rubrik dicari per track (updateOrCreate), lalu
     * kriterianya dihapus dan dibuat ulang — aman karena review
     * hanya merujuk rubrik_id, bukan kriteria, dan jejak kriteria
     * saat submit tersimpan di reviews.rubrik_snapshot.
     */
    public function run(): void
    {
        $data = [
            [
                'track' => 'penelitian',
                'nama' => 'Penelitian (Umum)',
                'skala' => 500,
                'skor_maks' => 5,
                'skor_diizinkan' => [1, 2, 4, 5],
                'kriteria' => [
                    ['nama' => 'Rekam Jejak', 'bobot' => 15],
                    ['nama' => 'Urgensi', 'bobot' => 40],
                    ['nama' => 'Metode', 'bobot' => 30],
                    ['nama' => 'Referensi', 'bobot' => 15],
                ],
            ],
            [
                'track' => 'khusus',
                'nama' => 'Penelitian (Khusus)',
                'skala' => 500,
                'skor_maks' => 5,
                'skor_diizinkan' => [1, 2, 4, 5],
                'kriteria' => [
                    ['nama' => 'Rekam Jejak', 'bobot' => 15],
                    ['nama' => 'Urgensi', 'bobot' => 40],
                    ['nama' => 'Metode', 'bobot' => 35],
                    ['nama' => 'Referensi', 'bobot' => 10],
                ],
            ],
            [
                'track' => 'pkm',
                'nama' => 'PkM',
                'skala' => 100,
                'skor_maks' => 4,
                'skor_diizinkan' => [1, 2, 3, 4],
                'kriteria' => [
                    ['nama' => 'Keselarasan dengan Roadmap/tema unggulan, roadmap unit, dan SDGs', 'bobot' => 15],
                    ['nama' => 'Ketajaman analisis situasi, kebutuhan mitra, dan baseline', 'bobot' => 15],
                    ['nama' => 'Kekuatan evidence, kesesuaian solusi, inovasi, dan/atau hilirisasi hasil riset', 'bobot' => 20],
                    ['nama' => 'Metode, partisipasi mitra, dan pengukuran outcome', 'bobot' => 15],
                    ['nama' => 'Kompetensi tim, kolaborasi, dan keterlibatan mahasiswa', 'bobot' => 10],
                    ['nama' => 'Kesesuaian luaran, manfaat bagi mitra (outcome), potensi keberlanjutan program, dan keterukuran target capaian', 'bobot' => 15],
                    ['nama' => 'Kewajaran jadwal dan RAB, termasuk honorarium', 'bobot' => 10],
                ],
            ],
        ];

        foreach ($data as $row) {
            $kriteria = $row['kriteria'];
            unset($row['kriteria']);

            $rubrik = Rubrik::updateOrCreate(
                ['track' => $row['track']],
                array_merge($row, ['aktif' => true])
            );

            $rubrik->kriterias()->delete();

            foreach ($kriteria as $urutan => $item) {
                $rubrik->kriterias()->create([
                    'nama' => $item['nama'],
                    'bobot' => $item['bobot'],
                    'urutan' => $urutan + 1,
                    'aktif' => true,
                ]);
            }
        }
    }
}
