<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HibahPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'start_date',
        'end_date',
        'track',
        // Tenggat laporan per periode (17 Des 2026), diatur
        // admin/LPPM di halaman Jadwal & Kalender.
        'tenggat_laporan_kemajuan',
        'tenggat_laporan_akhir',
    ];

    /**
     * Default atribut di level model (bukan hanya default kolom di
     * database): Eloquent TIDAK mengisi default DB ke instance yang
     * baru dibuat — tanpa ini, HibahPeriod::create() tanpa 'track'
     * menghasilkan track null di memori, walau migrasi memberi
     * default 'penelitian'. Nilainya sama dengan default migrasi.
     */
    protected $attributes = [
        'track' => 'penelitian',
    ];

    /**
     * Track siklus yang diterima periode ini: 'penelitian' (hanya
     * skema penelitian/Khusus), 'pkm' (hanya skema PkM), atau
     * 'semua' (kedua track). Default 'penelitian' (lihat migrasi).
     *
     * @var array<int, string>
     */
    public const TRACKS = ['penelitian', 'pkm', 'semua'];

    /**
     * Label Bahasa Indonesia untuk tiap track (dipakai form + daftar
     * master periode).
     *
     * @var array<string, string>
     */
    public const LABEL_TRACK = [
        'penelitian' => 'Penelitian',
        'pkm' => 'PkM',
        'semua' => 'Semua (Penelitian + PkM)',
    ];

    /**
     * Apakah periode ini mengizinkan pengajuan dari track skema
     * tertentu ('pkm' atau 'penelitian')? Track 'semua' mengizinkan
     * keduanya. Dipakai gate submit (ProposalController).
     */
    public function izinkanTrack(string $trackSkema): bool
    {
        return $this->track === 'semua' || $this->track === $trackSkema;
    }

    /**
     * Label track periode ini.
     */
    public function labelTrack(): string
    {
        return self::LABEL_TRACK[$this->track] ?? $this->track;
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'tenggat_laporan_kemajuan' => 'date',
        'tenggat_laporan_akhir' => 'date',
    ];

    /**
     * Proposal yang diajukan pada periode ini.
     */
    public function proposals()
    {
        return $this->hasMany(Proposal::class, 'periode_id');
    }
}
