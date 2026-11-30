<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Skema extends Model
{
    use HasFactory;

    protected $table = 'skemas';

    protected $fillable = [
        'kategori',
        'bidang',
        'jalur',
        'plafon',
        'kuota',
        'deskripsi',
        'syarat',
    ];

    /**
     * Jalur skema PkM (Tier 2, Tugas C; DRAF Panduan PkM 2027 Bab IV):
     * dua jalur dengan plafon berbeda. Hanya dipakai bila kategori
     * 'PkM'; baris penelitian/Khusus berjalur null.
     */
    public const JALUR_FAKULTAS = 'Fakultas/SPS';

    public const JALUR_PUSAT = 'PPKS / YARSI TB Care';

    public const JALURS = [
        self::JALUR_FAKULTAS,
        self::JALUR_PUSAT,
    ];

    protected $casts = [
        'plafon' => 'decimal:2',
        'kuota' => 'integer',
    ];

    /**
     * Nama tampil skema: kategori + bidang, mis. "Kompetisi Kesehatan".
     * Khusus tidak punya bidang sehingga labelnya hanya "Khusus".
     * PkM memakai jalur: "PkM – Jalur Fakultas/Sekolah Pascasarjana"
     * atau "PkM – Jalur Pusat (PPKS / YARSI TB Care)".
     */
    public function label(): string
    {
        if ($this->kategori === 'PkM') {
            return match ($this->jalur) {
                self::JALUR_FAKULTAS => 'PkM – Jalur Fakultas/Sekolah Pascasarjana',
                self::JALUR_PUSAT => 'PkM – Jalur Pusat (PPKS / YARSI TB Care)',
                default => trim('PkM – '.($this->jalur ?? '')),
            };
        }

        return trim($this->kategori.' '.($this->bidang ?? ''));
    }

    /**
     * Batas ukuran tim (ketua + anggota) menurut angka resmi LPPM
     * (27 Nov 2026). Null berarti LPPM belum menetapkan batas untuk
     * kategori ini (saat ini: Pembinaan) sehingga tidak dibatasi.
     * PkM juga null: panduan hanya mengatur maks 2 usulan per dosen
     * (bukan ukuran tim) — batas itu ditegakkan terpisah di
     * ProposalController::cekBatasUsulanPkm().
     */
    public function maksUkuranTim(): ?int
    {
        return match ($this->kategori) {
            'Kompetisi' => 3,
            'Khusus' => 1,
            'PkM' => null,
            default => null,
        };
    }

    /**
     * Proposal yang memakai skema ini.
     */
    public function proposals()
    {
        return $this->hasMany(Proposal::class, 'skema_id');
    }
}
