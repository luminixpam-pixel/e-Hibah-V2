<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rubrik penilaian (Tier 2, 30 Nov 2026): satu baris per track
 * ('penelitian', 'khusus', 'pkm'). Kriteria + bobot tinggal di
 * rubrik_kriterias dan dikelola superadmin (role admin) lewat
 * RubrikController — bukan lagi konstanta di ReviewerController.
 *
 * Rumus total (satu rumus untuk semua track, atas kriteria AKTIF
 * saja): total = round( Σ (skor_i / skor_maks) × bobot_i × skala/100 ).
 * Verifikasi: penelitian semua 5 → 500; PkM semua 4 → 100.
 */
class Rubrik extends Model
{
    use HasFactory;

    protected $table = 'rubriks';

    protected $fillable = [
        'track',
        'nama',
        'skala',
        'skor_maks',
        'skor_diizinkan',
        'aktif',
    ];

    protected $casts = [
        'skor_diizinkan' => 'array',
        'aktif' => 'boolean',
        'skala' => 'integer',
        'skor_maks' => 'integer',
    ];

    public function kriterias(): HasMany
    {
        return $this->hasMany(RubrikKriteria::class)->orderBy('urutan');
    }

    /**
     * Kriteria aktif saja, urut — inilah yang dinilai form review
     * dan yang dipakai hitungTotal().
     */
    public function kriteriaAktif(): HasMany
    {
        return $this->kriterias()->where('aktif', true);
    }

    /**
     * Hitung total nilai dari skor per kriteria.
     *
     * @param  array<int, int>  $nilaiByKriteriaId  [kriteria_id => skor]
     */
    public function hitungTotal(array $nilaiByKriteriaId): int
    {
        $total = 0.0;

        foreach ($this->kriteriaAktif()->get() as $kriteria) {
            $skor = (int) ($nilaiByKriteriaId[$kriteria->id] ?? 0);
            $total += ($skor / $this->skor_maks) * (float) $kriteria->bobot * $this->skala / 100;
        }

        return (int) round($total);
    }

    /**
     * Rubrik untuk sebuah proposal, dari kategori skemanya: skema
     * 'Khusus' → rubrik khusus, 'PkM' → rubrik pkm, selain itu →
     * rubrik penelitian. Null bila rubrik track itu belum di-seed
     * atau tidak aktif.
     */
    public static function untukProposal(Proposal $proposal): ?self
    {
        $kategori = $proposal->skema?->kategori;

        $track = match ($kategori) {
            'Khusus' => 'khusus',
            'PkM' => 'pkm',
            default => 'penelitian',
        };

        return self::where('track', $track)->where('aktif', true)->first();
    }
}
