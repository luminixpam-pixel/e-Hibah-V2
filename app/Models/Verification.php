<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Verification extends Model
{
    use HasFactory;

    protected $table = 'verifications';

    protected $fillable = [
        'proposal_id',
        'verifikator_id',
        'hasil',
        'catatan',
        'pernyataan_tanggung_jawab',
    ];

    protected $casts = [
        'pernyataan_tanggung_jawab' => 'boolean',
    ];

    /**
     * Proposal yang diperiksa.
     */
    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    /**
     * Pemeriksa (Batch 3: Dekan fakultas pengusul, atau LPPM
     * sebagai override). Nama kolom 'verifikator_id' dipertahankan
     * dari sebelum Batch 3 agar tidak perlu rename kolom di MySQL
     * live; isinya kini id Dekan / LPPM yang memeriksa.
     */
    public function verifikator()
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }
}
