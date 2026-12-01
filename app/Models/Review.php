<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $table = 'reviews';

    protected $fillable = [
        'proposal_id',
        'reviewer_id',
        'putaran',
        'rubrik_id',
        'rubrik_snapshot',
        'rekomendasi',
        'nilai_1',
        'nilai_2',
        'nilai_3',
        'nilai_4',
        'nilai_5',
        'nilai_6',
        'nilai_7',
        'status',
        'catatan',
        'total_score',
        'rekomendasi_biaya',
    ];

    protected $casts = [
        'putaran' => 'integer',
        'rekomendasi_biaya' => 'decimal:2',
        'rubrik_snapshot' => 'array',
    ];

    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function rubrik()
    {
        return $this->belongsTo(Rubrik::class);
    }

    /**
     * Kriteria untuk tampilan hasil review (Tier 2, 30 Nov 2026).
     *
     * Sumber, berurutan: (1) rubrik_snapshot yang tersimpan saat
     * submit — nama + bobot + posisi beku, nilai dari nilai_1..N
     * mengikuti urutan kriteria; (2) rubrik live bila review punya
     * rubrik_id tapi tanpa snapshot; (3) rubrik lama 7 kriteria
     * (nama + bobot hardcode lama) bila keduanya null — review lama
     * tetap tampil dengan nilai tersimpannya, tanpa dihitung ulang.
     *
     * @return array{skala: int, skor_maks: int, sumber: string, kriteria: array<int, array{nama: string, bobot: float, skor: int|null, nilai: float|int|null, urutan: int}>}
     */
    public function kriteriaPenilaian(): array
    {
        $snapshot = $this->rubrik_snapshot;

        if (is_array($snapshot) && ! empty($snapshot['kriteria'])) {
            $kriteria = [];

            foreach ($snapshot['kriteria'] as $posisi => $item) {
                $field = 'nilai_'.($posisi + 1);
                $skor = $this->getAttribute($field);
                $kriteria[] = [
                    'nama' => $item['nama'],
                    'bobot' => (float) $item['bobot'],
                    'skor' => $skor !== null ? (int) $skor : null,
                    'nilai' => $skor !== null ? $skor * (float) $item['bobot'] : null,
                    'urutan' => (int) ($item['urutan'] ?? $posisi + 1),
                ];
            }

            return [
                'skala' => (int) ($snapshot['skala'] ?? 500),
                'skor_maks' => (int) ($snapshot['skor_maks'] ?? 5),
                'sumber' => 'snapshot',
                'kriteria' => $kriteria,
            ];
        }

        $rubrik = $this->rubrik_id ? $this->rubrik : null;

        if ($rubrik) {
            $kriteria = [];

            foreach ($rubrik->kriteriaAktif()->get() as $posisi => $item) {
                $field = 'nilai_'.($posisi + 1);
                $skor = $this->getAttribute($field);
                $kriteria[] = [
                    'nama' => $item->nama,
                    'bobot' => (float) $item->bobot,
                    'skor' => $skor !== null ? (int) $skor : null,
                    'nilai' => $skor !== null ? $skor * (float) $item->bobot : null,
                    'urutan' => (int) $item->urutan,
                ];
            }

            return [
                'skala' => (int) $rubrik->skala,
                'skor_maks' => (int) $rubrik->skor_maks,
                'sumber' => 'rubrik',
                'kriteria' => $kriteria,
            ];
        }

        // Legacy: 7 kriteria lama (nama + bobot dari form lama).
        $nama = ['Kesesuaian Judul', 'Tingkat Plagiasi', 'Pendahuluan', 'Rumusan Masalah', 'Target Luaran', 'Kebaruan Ide', 'Kelayakan Metode'];
        $bobot = [5, 5, 5, 3, 5, 5, 10];
        $kriteria = [];

        foreach ($nama as $posisi => $namaKriteria) {
            $skor = $this->getAttribute('nilai_'.($posisi + 1));
            $kriteria[] = [
                'nama' => $namaKriteria,
                'bobot' => (float) $bobot[$posisi],
                'skor' => $skor !== null ? (int) $skor : null,
                'nilai' => $skor !== null ? $skor * $bobot[$posisi] : null,
                'urutan' => $posisi + 1,
            ];
        }

        return [
            'skala' => 500,
            'skor_maks' => 5,
            'sumber' => 'legacy',
            'kriteria' => $kriteria,
        ];
    }
}
