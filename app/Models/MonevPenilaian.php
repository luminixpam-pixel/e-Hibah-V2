<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Penilaian Monev PkM (Tier 2, Tugas C; DRAF Panduan Hibah Internal
 * PkM UY 2027, 7.4–7.7). Hanya untuk proposal PkM yang didanai
 * (status Disetujui) — ditegakkan di MonevPenilaianController.
 *
 * Monev I (desk evaluation): 9 aspek berbobot, skor 1–4 per aspek,
 * total = Σ(skor/4 × bobot), skala 25–100. Monev II selektif: hanya
 * bila total Monev I < 65 atau atas keputusan selektif LPPM
 * (kolom seleksi_manual; kriteria selektif lain adalah penilaian
 * LPPM — tidak dikarang di sistem).
 */
class MonevPenilaian extends Model
{
    use HasFactory;

    protected $table = 'monev_penilaians';

    protected $fillable = [
        'proposal_id',
        'jenis',
        'skor_kemajuan',
        'skor_kesesuaian',
        'skor_mitra',
        'skor_mahasiswa',
        'skor_luaran',
        'skor_anggaran',
        'skor_dokumentasi',
        'skor_capaian',
        'skor_kendala',
        'total',
        'kategori',
        'rekomendasi',
        'batas_tindak_lanjut',
        'seleksi_manual',
        'penilai_id',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'batas_tindak_lanjut' => 'date',
        'seleksi_manual' => 'boolean',
    ];

    /**
     * Jenis penilaian.
     *
     * @var array<int, string>
     */
    public const JENIS = ['Monev I', 'Monev II'];

    /**
     * 9 aspek Monev I (7.4–7.5) beserta bobotnya (jumlah bobot = 100).
     * Kunci = kolom skor di tabel.
     *
     * @var array<string, array{label: string, bobot: int}>
     */
    public const ASPEK = [
        'skor_kemajuan' => ['label' => 'Kemajuan pelaksanaan terhadap rencana', 'bobot' => 25],
        'skor_kesesuaian' => ['label' => 'Kesesuaian dengan proposal dan SDG', 'bobot' => 15],
        'skor_mitra' => ['label' => 'Keterlibatan dan kontribusi mitra', 'bobot' => 10],
        'skor_mahasiswa' => ['label' => 'Keterlibatan mahasiswa', 'bobot' => 10],
        'skor_luaran' => ['label' => 'Progres luaran', 'bobot' => 15],
        'skor_anggaran' => ['label' => 'Realisasi anggaran', 'bobot' => 10],
        'skor_dokumentasi' => ['label' => 'Dokumentasi kegiatan', 'bobot' => 5],
        'skor_capaian' => ['label' => 'Capaian awal / outcome', 'bobot' => 5],
        'skor_kendala' => ['label' => 'Kendala dan rencana tindak lanjut', 'bobot' => 5],
    ];

    /**
     * Ambang total Monev I di bawahnya Monev II wajib dipertimbangkan
     * (7.7): Monev II bisa dibuat tanpa keputusan selektif LPPM bila
     * total Monev I < 65.
     */
    public const AMBANG_MONEV_II = 65;

    /**
     * Hitung total dari skor per aspek: Σ(skor/4 × bobot), skala 25–100.
     *
     * @param  array<string, int>  $skor  [kolom skor => nilai 1–4]
     */
    public static function hitungTotal(array $skor): float
    {
        $total = 0.0;

        foreach (self::ASPEK as $field => $meta) {
            $total += ((int) ($skor[$field] ?? 0) / 4) * (float) $meta['bobot'];
        }

        return round($total, 2);
    }

    /**
     * Kategori hasil Monev I dari total (7.5).
     */
    public static function kategoriDariTotal(float $total): string
    {
        if ($total >= 80) {
            return 'Sesuai Rencana';
        }

        if ($total >= 65) {
            return 'Sesuai Rencana dengan Catatan';
        }

        if ($total >= 50) {
            return 'Perlu Perbaikan';
        }

        return 'Perlu Perhatian Khusus';
    }

    /**
     * Proposal yang dinilai.
     */
    public function proposal()
    {
        return $this->belongsTo(Proposal::class);
    }

    /**
     * Penilai (LPPM) yang membuat penilaian ini.
     */
    public function penilai()
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }
}
