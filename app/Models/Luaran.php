<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Luaran extends Model
{
    use HasFactory;

    protected $table = 'luarans';

    protected $fillable = [
        'proposal_id',
        'jenis',
        'judul',
        'status',
        'file',
        'created_by',
    ];

    /**
     * Satu sumber kebenaran jenis luaran — dipakai validasi
     * LuaranController (store/update) dan opsi di blade luaran.
     * Empat jenis terakhir khusus PkM (DRAF Panduan PkM 2027,
     * luaran wajib Bab IV).
     *
     * TIDAK ADA gate "luaran akademik min 1" di sistem: keputusan
     * sengaja (Tier 2, Tugas C) — luaran akademik min 1 adalah
     * kewajiban administratif yang diverifikasi LPPM saat laporan
     * akhir, bukan penolakan otomatis di form luaran.
     *
     * @var array<int, string>
     */
    public const JENIS = [
        'Jurnal',
        'Prosiding',
        'HKI',
        'Paten',
        'Buku',
        'Berita Media',
        'Video',
        'Produk/Intervensi',
        'Outcome Mitra',
    ];

    /**
     * Proposal yang didanai dan menghasilkan luaran ini.
     */
    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    /**
     * User yang membuat luaran ini (butir 6: anggota hanya boleh
     * mengelola luaran buatannya sendiri).
     */
    public function pembuat()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
