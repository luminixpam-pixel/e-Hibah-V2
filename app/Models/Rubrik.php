<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rubrik penilaian (Tier 2, 30 Nov 2026): satu baris per track.
 * Track memakai nama kategori skema huruf kecil ('penelitian',
 * 'khusus', 'pkm', ...). Kriteria + bobot tinggal di
 * rubrik_kriterias dan dikelola superadmin (role admin) lewat
 * RubrikController — bukan lagi konstanta di ReviewerController.
 * Rubrik baru bisa dibuat admin dari UI (tanpa ubah kode) dan
 * langsung dipakai proposal berkategori itu — lihat untukProposal().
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
     * Rubrik untuk sebuah proposal, dari kategori skemanya.
     *
     * Track memakai nama kategori skema huruf kecil: skema
     * 'Khusus' → rubrik 'khusus', 'PkM' → 'pkm', 'Kompetisi' →
     * 'kompetisi', dst. Rubrik baru yang dibuat admin untuk suatu
     * kategori langsung dipakai proposal berkategori itu, tanpa
     * ubah kode.
     *
     * Dua keadaan dibedakan dengan tegas:
     * - Kategori PUNYA baris rubrik sendiri: pakai bila aktif,
     *   null bila dinonaktifkan admin — JANGAN fallback ke
     *   penelitian, karena proposal akan dinilai dengan rubrik
     *   yang salah (komponen/bobot berbeda) dan toggle nonaktif
     *   jadi tidak berpengaruh.
     * - Kategori BELUM punya baris rubrik sama sekali (mis.
     *   Kompetisi/Pembinaan): fallback ke rubrik 'penelitian'.
     * Null bila rubrik penelitian belum di-seed atau sedang
     * nonaktif.
     */
    public static function untukProposal(Proposal $proposal): ?self
    {
        $kategori = $proposal->skema?->kategori;

        if ($kategori) {
            $rubrik = self::where('track', mb_strtolower($kategori))->first();

            if ($rubrik) {
                return $rubrik->aktif ? $rubrik : null;
            }
        }

        return self::where('track', 'penelitian')->where('aktif', true)->first();
    }

    /**
     * Pesan untuk reviewer saat untukProposal() mengembalikan null.
     *
     * Dua keadaan dibedakan (temuan kecil 1 Des 2026): pesan lama
     * selalu menyuruh "admin menjalankan seeder rubrik", padahal
     * rubrik bisa saja hanya DINONAKTIFKAN admin — menjalankan
     * seeder justru mengaktifkan ulang rubrik itu (RubrikSeeder
     * selalu menulis aktif=true), jadi pesannya menyesatkan.
     * - Baris rubrik kategori ADA tetapi nonaktif → minta admin
     *   mengaktifkannya kembali.
     * - Tidak ada baris rubrik untuk kategori itu dan fallback
     *   penelitian juga tidak tersedia → rubrik memang belum ada.
     */
    public static function pesanTidakTersedia(Proposal $proposal): string
    {
        $kategori = $proposal->skema?->kategori;

        if ($kategori) {
            $rubrik = self::where('track', mb_strtolower($kategori))->first();

            if ($rubrik) {
                return 'Rubrik penilaian untuk proposal ini sedang dinonaktifkan. Minta admin mengaktifkan kembali rubrik terkait.';
            }
        }

        return 'Rubrik penilaian untuk proposal ini belum tersedia. Minta admin memeriksa data rubrik (menu Rubrik Penilaian).';
    }
}
