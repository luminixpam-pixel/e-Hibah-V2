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
        'maks_tim',
        'komposisi_tim',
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
        'maks_tim' => 'integer',
    ];

    /**
     * Plafon dalam rupiah bulat. Kolom plafon decimal:2 bisa
     * menyimpan sen (mis. 14999999.74) sedangkan label skema
     * menampilkannya bulat (Rp15.000.000); tampilan ringkasan,
     * contoh RAB, dan pemeriksaan plafon semuanya memakai nilai
     * bulat ini supaya tidak ada sisa sen yang membingungkan.
     */
    public function plafonBulat(): int
    {
        return (int) round((float) $this->plafon);
    }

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
     * (27 Nov 2026). Bila admin sudah mengisi kolom maks_tim (Batch 2,
     * C3), nilai tersimpan itu yang dipakai; bila kosong (NULL, data
     * lama atau belum diatur admin), pakai aturan baku kategori.
     * Null berarti LPPM belum menetapkan batas untuk kategori ini
     * (saat ini: Pembinaan) sehingga tidak dibatasi.
     * PkM juga null: panduan hanya mengatur maks 2 usulan per dosen
     * (bukan ukuran tim) — batas itu ditegakkan terpisah di
     * ProposalController::cekBatasUsulanPkm().
     */
    public function maksUkuranTim(): ?int
    {
        if ($this->maks_tim !== null) {
            return $this->maks_tim;
        }

        return match ($this->kategori) {
            'Kompetisi' => 3,
            'Khusus' => 1,
            'PkM' => null,
            default => null,
        };
    }

    /**
     * Teks Komposisi Tim untuk popup detail skema di landing page
     * (3 Des 2026). Bila admin sudah mengisi kolom komposisi_tim,
     * pakai itu; bila kosong (data lama sebelum kolom ini ada),
     * pakai turunan dari kategori seperti sebelumnya — supaya popup
     * data lama tampil sama persis.
     */
    public function teksKomposisiTim(): string
    {
        $tersimpan = trim((string) ($this->komposisi_tim ?? ''));

        if ($tersimpan !== '') {
            return $tersimpan;
        }

        return match ($this->kategori) {
            'Kompetisi' => 'Total 3 orang per proposal — 2 ketua + 1 anggota, atau 1 ketua + 2 anggota.',
            'Khusus' => '1 orang sebagai ketua, tanpa anggota.',
            default => 'Jumlah anggota tidak dibatasi.',
        };
    }

    /**
     * Pecah teks `syarat` menjadi blok-blok bagian (pemisah: baris
     * kosong) — cermin struktur yang dipahami syaratHtml(). Dipakai
     * form admin agar tiap point persyaratan bisa diubah terpisah
     * tanpa merusak format penyimpanan.
     *
     * @return array<int, string> blok mentah (sudah di-trim)
     */
    public function blokSyarat(): array
    {
        $teks = trim((string) ($this->syarat ?? ''));

        if ($teks === '') {
            return [];
        }

        $teks = str_replace(["\r\n", "\r"], "\n", $teks);
        $blok = preg_split('/\n[ \t]*\n/', $teks) ?: [];

        return array_values(array_filter(
            array_map('trim', $blok),
            fn ($b) => $b !== ''
        ));
    }

    /**
     * Label tampil sebuah blok syarat untuk form admin (mis. "Mitra",
     * "RAB", "Jadwal 2027"). Diambil dari baris pertama bila
     * berbentuk "Label:" atau "Label: isi"; null bila blok tidak
     * berlabel (paragraf polos atau daftar tanpa label). Blok null
     * atau kosong (mis. form tambah skema di-render ulang setelah
     * validasi duplikat gagal dengan satu blok kosong — temuan B2
     * uji manual #22 Fase B) mengembalikan null, bukan TypeError.
     */
    public static function labelBlokSyarat(?string $blok): ?string
    {
        if ($blok === null || trim($blok) === '') {
            return null;
        }

        $baris = trim(strtok(trim($blok), "\n"));

        if (preg_match('/^([^:]{1,40}):(\s|$)/u', $baris, $cocok) === 1) {
            return $cocok[1];
        }

        return null;
    }

    /**
     * Gabung kembali blok-blok syarat menjadi teks `syarat` (pemisah
     * antar blok: satu baris kosong). Blok kosong dibuang, sehingga
     * mengosongkan sebuah point di form admin berarti menghapus
     * point itu.
     *
     * @param  array<int, string>  $blok
     */
    public static function gabungBlokSyarat(array $blok): string
    {
        $bersih = [];

        foreach ($blok as $b) {
            $b = trim(str_replace(["\r\n", "\r"], "\n", (string) $b));

            if ($b !== '') {
                $bersih[] = $b;
            }
        }

        return implode("\n\n", $bersih);
    }

    /**
     * Syarat skema sebagai HTML terstruktur yang aman ditampilkan.
     *
     * Format teks mentah di kolom `syarat` (lihat SkemaSeeder):
     * blok dipisah baris kosong; "Label: isi" menjadi satu paragraf
     * berlabel; "Label:" saja yang diikuti baris "- butir" menjadi
     * daftar berlabel; baris "- butir" tanpa label menjadi daftar
     * polos. Teks yang tidak mengikuti format tetap dirender sebagai
     * paragraf biasa, sehingga syarat lama atau ketikan bebas admin
     * tidak rusak. Semua teks di-escape sebelum dibungkus tag, jadi
     * isi syarat tidak pernah dieksekusi sebagai HTML.
     */
    public function syaratHtml(): string
    {
        $teks = trim((string) ($this->syarat ?? ''));

        if ($teks === '') {
            return '';
        }

        $html = '';
        $labelTerbuka = false;
        $daftarTerbuka = false;

        foreach (preg_split('/\r\n|\r|\n/', $teks) as $barisMentah) {
            $baris = trim($barisMentah);

            // Baris kosong: akhiri bagian yang sedang terbuka.
            if ($baris === '') {
                if ($daftarTerbuka) {
                    $html .= '</ul>';
                    $daftarTerbuka = false;
                }
                if ($labelTerbuka) {
                    $html .= '</div>';
                    $labelTerbuka = false;
                }
                continue;
            }

            // Butir daftar: "- isi".
            if (str_starts_with($baris, '- ')) {
                if (! $daftarTerbuka) {
                    $html .= '<ul class="syarat-daftar">';
                    $daftarTerbuka = true;
                }
                $html .= '<li>'.e(substr($baris, 2)).'</li>';
                continue;
            }

            if ($daftarTerbuka) {
                $html .= '</ul>';
                $daftarTerbuka = false;
            }
            if ($labelTerbuka) {
                $html .= '</div>';
                $labelTerbuka = false;
            }

            // "Label:" saja membuka bagian baru; butir "- ..." yang
            // mengikutinya masuk ke bagian itu.
            if (str_ends_with($baris, ':') && ! str_contains($baris, ': ')) {
                $labelTerbuka = true;
                $html .= '<div class="syarat-bagian"><div class="syarat-label">'.e($baris).'</div>';
                continue;
            }

            // "Label: isi" menjadi satu paragraf berlabel.
            if (preg_match('/^([^:]{1,40}):\s+(.+)$/u', $baris, $cocok) === 1) {
                $html .= '<p class="syarat-bagian"><span class="syarat-label">'.e($cocok[1].':').'</span> '.e($cocok[2]).'</p>';
                continue;
            }

            $html .= '<p class="syarat-bagian">'.e($baris).'</p>';
        }

        if ($daftarTerbuka) {
            $html .= '</ul>';
        }
        if ($labelTerbuka) {
            $html .= '</div>';
        }

        return $html;
    }

    /**
     * Proposal yang memakai skema ini.
     */
    public function proposals()
    {
        return $this->hasMany(Proposal::class, 'skema_id');
    }
}
