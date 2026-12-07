<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RabItem extends Model
{
    use HasFactory;

    protected $table = 'rab_items';

    protected $fillable = [
        'proposal_id',
        'nama_komponen',
        'satuan',
        'volume',
        'harga_satuan',
        'jumlah',
        'keterangan',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'jumlah' => 'decimal:2',
    ];

    /**
     * Proposal pemilik item RAB ini.
     */
    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }
}
