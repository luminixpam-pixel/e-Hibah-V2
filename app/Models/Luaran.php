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
        'tautan_jurnal',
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
     * Aturan file bukti per jenis luaran — dipakai validasi
     * LuaranController (store/update) dan petunjuk di blade luaran.
     * Video menerima file video (maks 8 MB, sesuai batas upload PHP
     * di mesin user — keputusan user 1 Des 2026, tetap 8 MB);
     * 8 jenis lain menerima PDF (maks 2 MB, tidak berubah).
     *
     * @var array<int, string>
     */
    public const FILE_VIDEO_MIMES = ['mp4', 'mov', 'avi', 'webm'];

    public const FILE_VIDEO_MAX_KB = 8192;

    public const FILE_DOKUMEN_MAX_KB = 2048;

    /**
     * Aturan validasi `file` (mimes + max) berdasarkan jenis luaran.
     *
     * @return array<int, string>
     */
    public static function aturanFile(string $jenis): array
    {
        if ($jenis === 'Video') {
            return ['mimes:'.implode(',', self::FILE_VIDEO_MIMES), 'extensions:'.implode(',', self::FILE_VIDEO_MIMES), 'max:'.self::FILE_VIDEO_MAX_KB];
        }

        return ['mimes:pdf', 'extensions:pdf', 'max:'.self::FILE_DOKUMEN_MAX_KB];
    }

    /**
     * Pesan error `file.mimes` yang menyebut jenis + ekstensi yang
     * diizinkan, supaya pengaju langsung tahu file apa yang diminta.
     */
    public static function pesanFile(string $jenis): string
    {
        if ($jenis === 'Video') {
            return 'Luaran berjenis Video hanya menerima file video (mp4, mov, avi, webm).';
        }

        return 'Luaran berjenis '.$jenis.' hanya menerima file PDF.';
    }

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
