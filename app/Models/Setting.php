<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Key settings untuk daftar komponen RAB kustom (JSON array string).
     */
    public const RAB_KOMPONEN_KUSTOM_KEY = 'rab_komponen_kustom';

    /**
     * Key settings untuk DAFTAR LENGKAP komponen RAB (JSON array
     * string). Sejak 15 Des 2026 LPPM meminta semua nama komponen
     * bisa diubah admin, termasuk yang sebelumnya bawaan. Bila
     * key ini ada dan valid, isinya dipakai apa adanya sebagai
     * daftar pilihan form RAB; bila belum ada, dipakai gabungan
     * bawaan + kustom lama (komponenRabBawaan/komponenRabKustom).
     */
    public const RAB_KOMPONEN_DAFTAR_KEY = 'rab_komponen_daftar';

    /**
     * Key settings untuk batas persentase RAB per track (JSON object
     * bucket => persen, mis. {"honor":20,"penelitian":55,...}).
     * Bila key belum ada atau isinya tidak valid, dipakai nilai
     * bawaan di batasRabDefault() — jadi tidak perlu migrasi data.
     */
    public const RAB_BATAS_PENELITIAN_KEY = 'rab_batas_penelitian';

    public const RAB_BATAS_PKM_KEY = 'rab_batas_pkm';

    /**
     * Bucket yang bisa diatur per track (kunci JSON di settings).
     * Track pkm punya satu kunci tambahan 'honor_sub' untuk
     * sub-batas Honorarium saja (20% bawaan).
     *
     * @return array<int, string>
     */
    public static function batasRabKunci(string $track): array
    {
        return $track === 'pkm'
            ? ['honor', 'honor_sub', 'teknologi', 'pelatihan', 'perjalanan', 'lainnya']
            : ['honor', 'penelitian', 'perjalanan', 'luaran'];
    }

    /**
     * Daftar nama komponen RAB bawaan (dipakai form pengajuan proposal).
     * Nama 'Honorarium' dan 'ATK' wajib ada di sini karena dipakai
     * test Fase 2 (PengajuanProposalTest) dan TanggunganTest.
     *
     * Lima komponen terakhir ditambahkan untuk penegakan batas RAB
     * (Tier 2, Tugas B): 'Upah dan Jasa', 'Teknologi dan Intervensi',
     * 'Pelatihan dan Pemberdayaan', dan 'Seminar Hasil' adalah
     * komponen baru yang dipetakan ke bucket panduan, sedangkan
     * 'Biaya Lainnya' menampung biaya lain-lain (bucket lainnya PkM).
     *
     * @return array<int, string>
     */
    public static function komponenRabBawaan(): array
    {
        return [
            'Honorarium',
            'ATK',
            'Bahan Habis Pakai',
            'Perjalanan Dinas',
            'Publikasi',
            'Peralatan',
            'Konsumsi',
            'Dokumentasi',
            'Sewa',
            'Upah dan Jasa',
            'Teknologi dan Intervensi',
            'Pelatihan dan Pemberdayaan',
            'Biaya Lainnya',
            'Seminar Hasil',
        ];
    }

    /**
     * Daftar komponen RAB kustom dari settings key
     * 'rab_komponen_kustom' (JSON array string, mis.
     * ["Sewa Lab", "Uji Sampel"]). Bila key belum ada atau isinya
     * bukan JSON array yang valid, dianggap daftar kustom kosong.
     *
     * @return array<int, string>
     */
    public static function komponenRabKustom(): array
    {
        $setting = static::where('key', self::RAB_KOMPONEN_KUSTOM_KEY)->first();

        if (! $setting || $setting->value === null || trim($setting->value) === '') {
            return [];
        }

        $decoded = json_decode($setting->value, true);

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $decoded),
            fn ($v) => $v !== ''
        ));
    }

    /**
     * Daftar lengkap nama komponen RAB yang boleh dipakai di form
     * pengajuan: bawaan + kustom (tanpa duplikat).
     *
     * @return array<int, string>
     */
    public static function daftarKomponenRab(): array
    {
        $tersimpan = static::komponenRabTersimpan();

        if ($tersimpan !== null) {
            return $tersimpan;
        }

        return array_values(array_unique(array_merge(
            static::komponenRabBawaan(),
            static::komponenRabKustom()
        )));
    }

    /**
     * Daftar komponen tersimpan dari key rab_komponen_daftar,
     * atau null bila key belum ada / isinya tidak valid / kosong
     * (null berarti pakai bawaan + kustom lama).
     *
     * @return array<int, string>|null
     */
    public static function komponenRabTersimpan(): ?array
    {
        $raw = static::nilai(self::RAB_KOMPONEN_DAFTAR_KEY);

        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        $nama = array_values(array_unique(array_filter(
            array_map(fn ($v) => trim((string) $v), $decoded),
            fn ($v) => $v !== ''
        )));

        return $nama === [] ? null : $nama;
    }

    /**
     * Track RAB dari kategori skema: kategori 'PkM' memakai aturan
     * PkM, kategori lain (Pembinaan/Kompetisi/Khusus) memakai aturan
     * penelitian. Kategori 'PkM' sendiri baru dibuat di Tugas C;
     * sampai saat itu semua skema yang ada ber-track penelitian.
     */
    public static function trackDariKategori(?string $kategori): string
    {
        return $kategori === 'PkM' ? 'pkm' : 'penelitian';
    }

    /**
     * Track RAB dari skema (dipakai Tugas C untuk proposal PkM).
     */
    public static function trackSkema(?Skema $skema): string
    {
        return static::trackDariKategori($skema?->kategori);
    }

    /**
     * Nilai bawaan batas persentase RAB per track (satu sumber
     * kebenaran pemetaan komponen ke bucket; hanya ANGKA yang bisa
     * diubah admin lewat settings — pemetaannya tetap di sini).
     *
     * Track 'penelitian' (Panduan Pelaksanaan Penelitian Edisi II):
     * honor 20%, penelitian 55%, perjalanan 15%, luaran 10%.
     * Track 'pkm' (DRAF Panduan Hibah Internal PkM UY 2027):
     * honorarium/upah/jasa 25% (dengan sub-batas Honorarium saja
     * 20%), teknologi minimal 35%, pelatihan 20%, perjalanan 15%,
     * lainnya 5%.
     *
     * @return array{aturan: array<int, array{bucket: string, label: string, maks?: int, min?: int, komponen: array<int, string>, subBatas?: array{label: string, maks: int, komponen: array<int, string>}}>, bucketFallback: string}
     */
    public static function batasRabDefault(string $track): array
    {
        if ($track === 'pkm') {
            return [
                'aturan' => [
                    [
                        'bucket' => 'honor',
                        'label' => 'Honorarium dan Upah/Jasa',
                        'maks' => 25,
                        'komponen' => ['Honorarium', 'Upah dan Jasa'],
                        'subBatas' => [
                            'label' => 'Honorarium',
                            'maks' => 20,
                            'komponen' => ['Honorarium'],
                        ],
                    ],
                    [
                        'bucket' => 'teknologi',
                        'label' => 'Teknologi dan Intervensi',
                        'min' => 35,
                        'komponen' => ['Teknologi dan Intervensi', 'Peralatan', 'Bahan Habis Pakai'],
                    ],
                    [
                        'bucket' => 'pelatihan',
                        'label' => 'Pelatihan dan Pemberdayaan',
                        'maks' => 20,
                        'komponen' => ['Pelatihan dan Pemberdayaan'],
                    ],
                    [
                        'bucket' => 'perjalanan',
                        'label' => 'Perjalanan Dinas',
                        'maks' => 15,
                        'komponen' => ['Perjalanan Dinas'],
                    ],
                    [
                        'bucket' => 'lainnya',
                        'label' => 'Biaya Lainnya',
                        'maks' => 5,
                        'komponen' => ['Biaya Lainnya', 'ATK', 'Konsumsi', 'Dokumentasi', 'Sewa', 'Publikasi', 'Seminar Hasil'],
                    ],
                ],
                'bucketFallback' => 'lainnya',
            ];
        }

        return [
            'aturan' => [
                [
                    'bucket' => 'honor',
                    'label' => 'Honorarium',
                    'maks' => 20,
                    'komponen' => ['Honorarium', 'Upah dan Jasa'],
                ],
                [
                    'bucket' => 'penelitian',
                    'label' => 'Penelitian',
                    'maks' => 55,
                    'komponen' => ['ATK', 'Bahan Habis Pakai', 'Peralatan', 'Konsumsi', 'Dokumentasi', 'Sewa', 'Teknologi dan Intervensi', 'Pelatihan dan Pemberdayaan', 'Biaya Lainnya'],
                ],
                [
                    'bucket' => 'perjalanan',
                    'label' => 'Perjalanan Dinas',
                    'maks' => 15,
                    'komponen' => ['Perjalanan Dinas'],
                ],
                [
                    'bucket' => 'luaran',
                    'label' => 'Luaran',
                    'maks' => 10,
                    'komponen' => ['Publikasi', 'Seminar Hasil'],
                ],
            ],
            'bucketFallback' => 'penelitian',
        ];
    }

    /**
     * Batas persentase RAB tersimpan (JSON di settings) untuk satu
     * track, atau null bila key belum ada / JSON tidak valid / ada
     * kunci yang hilang / ada nilai bukan bilangan bulat 0–100.
     * Null berarti pemanggil memakai nilai bawaan seutuhnya.
     *
     * @return array<string, int>|null
     */
    public static function batasRabTersimpan(string $track): ?array
    {
        $key = $track === 'pkm' ? self::RAB_BATAS_PKM_KEY : self::RAB_BATAS_PENELITIAN_KEY;
        $raw = static::nilai($key);

        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        $hasil = [];

        foreach (static::batasRabKunci($track) as $bucket) {
            if (! array_key_exists($bucket, $decoded)) {
                return null;
            }

            $nilai = $decoded[$bucket];

            if (! is_int($nilai) && ! (is_string($nilai) && ctype_digit($nilai))) {
                return null;
            }

            $nilai = (int) $nilai;

            if ($nilai < 0 || $nilai > 100) {
                return null;
            }

            $hasil[$bucket] = $nilai;
        }

        return $hasil;
    }

    /**
     * Nilai batas persentase yang berlaku per bucket (bawaan yang
     * ditimpa settings tersimpan bila ada dan valid). Dipakai form
     * admin untuk mengisi nilai awal.
     *
     * @return array<string, int>
     */
    public static function batasRabNilai(string $track): array
    {
        $nilai = [];

        foreach (static::batasRabDefault($track)['aturan'] as $aturan) {
            $nilai[$aturan['bucket']] = $aturan['maks'] ?? $aturan['min'];
        }

        if ($track === 'pkm') {
            $nilai['honor_sub'] = static::batasRabDefault($track)['aturan'][0]['subBatas']['maks'];
        }

        return array_merge($nilai, static::batasRabTersimpan($track) ?? []);
    }

    /**
     * Satu sumber kebenaran pemetaan komponen RAB ke bucket dan
     * batas persentase per track. Denominator persentase adalah
     * total RAB proposal itu sendiri, bukan plafon skema.
     *
     * Angka batas dibaca dari settings (key rab_batas_penelitian /
     * rab_batas_pkm, JSON bucket => persen); bila key belum ada
     * atau isinya tidak valid, dipakai nilai bawaan di
     * batasRabDefault(). Pemetaan komponen ke bucket tidak berubah.
     *
     * Alasan pemetaan (sesuai keputusan koordinator Tier 2):
     * (b) "penelitian" di panduan tidak punya padanan komponen
     * tunggal — dipecah ke Bahan Habis Pakai + Peralatan, ditambah
     * ATK dkk. sebagai biaya kegiatan penelitian;
     * (d) "luaran" panduan = Publikasi + Seminar Hasil (komponen baru);
     * (e) "upah dan jasa" = komponen baru 'Upah dan Jasa', dan
     * panduan sendiri membedakan honorarium tim vs jasa pendukung
     * (Lampiran 5) — itulah dasar sub-batas 20% untuk Honorarium saja;
     * (f) "teknologi" = komponen baru 'Teknologi dan Intervensi' +
     * Peralatan + Bahan Habis Pakai (pengadaan bahan/peralatan
     * penunjang mitra menurut 6.2);
     * (g) 'Pelatihan dan Pemberdayaan' adalah komponen baru;
     * (h) perjalanan = 'Perjalanan Dinas';
     * (i) 'Biaya Lainnya' adalah komponen baru.
     *
     * Setiap komponen bawaan masuk tepat satu bucket per track.
     * Komponen kustom/tidak dikenal masuk bucket fallback:
     * 'penelitian' untuk track penelitian, 'lainnya' untuk track pkm.
     *
     * @return array{aturan: array<int, array{bucket: string, label: string, maks?: int, min?: int, komponen: array<int, string>, subBatas?: array{label: string, maks: int, komponen: array<int, string>}}>, bucketFallback: string}
     */
    public static function batasRab(string $track): array
    {
        $batas = static::batasRabDefault($track);
        $tersimpan = static::batasRabTersimpan($track);

        if ($tersimpan === null) {
            return $batas;
        }

        foreach ($batas['aturan'] as &$aturan) {
            $bucket = $aturan['bucket'];

            if (isset($tersimpan[$bucket])) {
                if (isset($aturan['maks'])) {
                    $aturan['maks'] = $tersimpan[$bucket];
                }

                if (isset($aturan['min'])) {
                    $aturan['min'] = $tersimpan[$bucket];
                }
            }

            if (isset($aturan['subBatas']) && isset($tersimpan[$bucket.'_sub'])) {
                $aturan['subBatas']['maks'] = $tersimpan[$bucket.'_sub'];
            }
        }

        unset($aturan);

        return $batas;
    }

    /**
     * Bucket tempat satu komponen RAB berada pada track tertentu.
     * Komponen kustom/tidak dikenal masuk bucket fallback
     * (penelitian untuk track penelitian, lainnya untuk track pkm).
     */
    public static function kategoriKomponenRab(string $nama, string $track): string
    {
        $nama = trim($nama);
        $batas = static::batasRab($track);

        foreach ($batas['aturan'] as $aturan) {
            if (in_array($nama, $aturan['komponen'], true)) {
                return $aturan['bucket'];
            }
        }

        return $batas['bucketFallback'];
    }

    /**
     * Periksa item RAB terhadap batas per bucket pada track
     * tertentu. Mengembalikan pesan error Bahasa Indonesia untuk
     * pelanggaran pertama (mengikuti urutan aturan), atau null bila
     * semua bucket lolos. Total RAB nol atau negatif tidak diperiksa
     * di sini — penolakan total <= 0 sudah ditangani controller
     * sebelum pemanggilan ini.
     *
     * Perbandingan memakai aritmetika rupiah bulat (bucket * 100
     * lawan batas * total) agar tidak ada galat float di batas,
     * mis. tepat 20% harus lolos.
     *
     * @param  array<int, array{nama_komponen?: string, jumlah?: int|float|string}>  $items
     */
    public static function cekBatasRab(array $items, string $track): ?string
    {
        $total = 0;
        $perBucket = [];
        $perSubBatas = [];

        foreach ($items as $item) {
            $jumlah = (int) round((float) ($item['jumlah'] ?? 0));
            if ($jumlah <= 0) {
                continue;
            }
            $total += $jumlah;
            $bucket = static::kategoriKomponenRab((string) ($item['nama_komponen'] ?? ''), $track);
            $perBucket[$bucket] = ($perBucket[$bucket] ?? 0) + $jumlah;
        }

        if ($total <= 0) {
            return null;
        }

        foreach (static::batasRab($track)['aturan'] as $aturan) {
            $jumlahBucket = $perBucket[$aturan['bucket']] ?? 0;

            if (isset($aturan['maks']) && $jumlahBucket * 100 > $aturan['maks'] * $total) {
                $maksRp = intdiv($aturan['maks'] * $total, 100);

                return $aturan['label'].' sudah '.static::persenRab($jumlahBucket, $total).' dari total RAB, padahal batasnya '.$aturan['maks'].'% (maksimal Rp '.number_format($maksRp, 0, ',', '.').'). Kelebihan Rp '.number_format($jumlahBucket - $maksRp, 0, ',', '.').'.';
            }

            if (isset($aturan['subBatas'])) {
                $sub = $aturan['subBatas'];
                $jumlahSub = $perSubBatas[$aturan['bucket']] ?? null;
                if ($jumlahSub === null) {
                    $jumlahSub = 0;
                    foreach ($items as $item) {
                        $jumlah = (int) round((float) ($item['jumlah'] ?? 0));
                        if ($jumlah > 0 && in_array(trim((string) ($item['nama_komponen'] ?? '')), $sub['komponen'], true)) {
                            $jumlahSub += $jumlah;
                        }
                    }
                    $perSubBatas[$aturan['bucket']] = $jumlahSub;
                }

                if ($jumlahSub * 100 > $sub['maks'] * $total) {
                    $maksRp = intdiv($sub['maks'] * $total, 100);

                    return $sub['label'].' sudah '.static::persenRab($jumlahSub, $total).' dari total RAB, padahal batasnya '.$sub['maks'].'% (maksimal Rp '.number_format($maksRp, 0, ',', '.').'). Kelebihan Rp '.number_format($jumlahSub - $maksRp, 0, ',', '.').'.';
                }
            }

            if (isset($aturan['min']) && $jumlahBucket * 100 < $aturan['min'] * $total) {
                $minRp = intdiv($aturan['min'] * $total + 99, 100);

                return $aturan['label'].' baru '.static::persenRab($jumlahBucket, $total).' dari total RAB, padahal minimalnya '.$aturan['min'].'% (minimal Rp '.number_format($minRp, 0, ',', '.').'). Kurang Rp '.number_format($minRp - $jumlahBucket, 0, ',', '.').'.';
            }
        }

        return null;
    }

    /**
     * Persentase satu bucket terhadap total RAB, diformat untuk
     * pesan error (tanpa desimal bila bulat, satu desimal bila tidak).
     */
    public static function persenRab(int $bagian, int $total): string
    {
        if ($total <= 0) {
            return '0%';
        }

        $persen = round($bagian * 100 / $total, 1);

        return rtrim(rtrim(number_format($persen, 1, ',', '.'), '0'), ',').'%';
    }

    /**
     * Ambil nilai satu settings key, atau $default bila belum ada.
     */
    public static function nilai(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }
}
