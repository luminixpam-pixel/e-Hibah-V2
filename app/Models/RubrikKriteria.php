<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kriteria dalam sebuah rubrik penilaian (Tier 2, 30 Nov 2026).
 * Bobot dalam persen; jumlah bobot kriteria AKTIF satu rubrik harus
 * 100 (ditegakkan RubrikController@update).
 */
class RubrikKriteria extends Model
{
    use HasFactory;

    protected $table = 'rubrik_kriterias';

    protected $fillable = [
        'rubrik_id',
        'nama',
        'bobot',
        'urutan',
        'aktif',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function rubrik(): BelongsTo
    {
        return $this->belongsTo(Rubrik::class);
    }
}
