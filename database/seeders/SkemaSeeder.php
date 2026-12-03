<?php

namespace Database\Seeders;

use App\Models\Skema;
use Illuminate\Database\Seeder;

class SkemaSeeder extends Seeder
{
    public function run(): void
    {
        // ANGKA RESMI LPPM (diterima 27 Nov 2026, menggantikan nilai DUMMY).
        // Plafon = maksimum total RAB per proposal.
        // Kuota (jumlah proposal per skema) BELUM diberikan LPPM — JANGAN
        // dikarang. Kuota 0 berarti "Belum ditetapkan" di halaman cek
        // kuota dan pengecekan kuota dilewati (lihat checkPengajuan).
        //
        // SYARAT (diisi 30 Nov 2026 dari Panduan Pelaksanaan Penelitian,
        // Publikasi dan HKI Universitas YARSI Edisi II, Februari 2025).
        // Ambang Sinta Kompetisi Kesehatan ditulis ">100": panduan
        // menulis "<100" di satu bagian, tetapi ">100" di dua bagian
        // lain (Kompetisi Humaniora + Standar Peneliti) — kemungkinan
        // salah ketik, perlu konfirmasi LPPM.
        //
        // FORMAT (disusun ulang 1 Des 2026 agar mudah dibaca di popup
        // detail skema — isi dan angka TIDAK berubah, hanya susunannya):
        // blok dipisah baris kosong; "Label: isi" jadi satu paragraf
        // berlabel; "Label:" saja + baris "- butir" jadi daftar
        // berlabel (dirender Skema::syaratHtml()).
        $pembinaan = <<<'SYARAT'
Tim: Peneliti tunggal atau lebih (ketua + anggota).

Batas usulan: Maksimal 1 proposal sebagai ketua dan 1 proposal sebagai anggota.

Durasi: 8–12 bulan.

Pengesahan: Proposal ditandatangani ketua tim, diketahui Dekan Fakultas/Direktur Sekolah Pascasarjana, dan disetujui Ketua Lembaga Penelitian.

Mahasiswa: Boleh dilibatkan membantu tugas akhir.

RAB:
- Honor maks 20%.
- Penelitian/pengumpulan data/pengadaan barang maks 55%.
- Perjalanan maks 15%.
- Luaran maks 10%.
SYARAT;
        $kompetisi = <<<'SYARAT'
Tim: Ketua + 1 atau 2 anggota (maksimal 3 orang).

Syarat ketua (salah satu):
- S2 dengan pengalaman minimal 3 kali hibah (2 di antaranya publikasi jurnal nasional terakreditasi atau 1 jurnal internasional sebagai penulis pertama).
- S3 sesuai bidang dan pernah memperoleh hibah kompetisi eksternal minimal 1 kali sebagai ketua.
- Skor Sinta Overall >100.

Batas usulan: Yang memenuhi kriteria dapat mengusulkan 3 proposal (2 sebagai ketua + 1 sebagai anggota, atau sebaliknya).

Durasi: 8–12 bulan.

Pengesahan: Proposal ditandatangani ketua tim, diketahui Dekan Fakultas/Direktur Sekolah Pascasarjana, dan disetujui Ketua Lembaga Penelitian.

RAB:
- Honor maks 20%.
- Penelitian/pengumpulan data/pengadaan barang maks 55%.
- Perjalanan maks 15%.
- Luaran maks 10%.
SYARAT;
        $khusus = <<<'SYARAT'
Dana: Di atas Rp25 juta (plafon sistem Rp50 juta sesuai jawaban LPPM 27 November 2026).

Mahasiswa: Wajib dilibatkan.

Syarat ketua (salah satu):
- S3 sesuai bidang dan pernah memperoleh hibah kompetisi eksternal minimal 1 kali sebagai ketua.
- H-index Scopus >2.
- Skor Sinta Overall >300.

Batas usulan: Maksimal 1 proposal Khusus; pengusul Khusus tidak dapat menjadi ketua di skema umum tetapi dapat menjadi anggota pada 1 proposal umum.

Durasi: 8–12 bulan.

Pengesahan: Proposal ditandatangani ketua tim, diketahui Dekan Fakultas/Direktur Sekolah Pascasarjana, dan disetujui Ketua Lembaga Penelitian.

RAB:
- Honor maks 20%.
- Penelitian/pengumpulan data/pengadaan barang maks 55%.
- Perjalanan maks 15%.
- Luaran maks 10%.
SYARAT;
        $humaniora = <<<'SYARAT'
Bidang: hukum & HAM, ekonomi, TI, psikologi.

SYARAT;

        // Komposisi Tim per skema (3 Des 2026): teks rinci yang tampil
        // di popup detail skema; isinya sama dengan teks bawaan lama
        // yang dulu di-hardcode di landing/index.blade.php.
        $komposisiKompetisi = 'Total 3 orang per proposal — 2 ketua + 1 anggota, atau 1 ketua + 2 anggota.';
        $komposisiBebas = 'Jumlah anggota tidak dibatasi.';
        $komposisiKhusus = '1 orang sebagai ketua, tanpa anggota.';

        $data = [
            ['kategori' => 'Pembinaan', 'bidang' => 'Kesehatan', 'plafon' => 15000000, 'kuota' => 0, 'komposisi_tim' => $komposisiBebas, 'deskripsi' => 'Skema Pembinaan bidang Kesehatan.', 'syarat' => $pembinaan],
            ['kategori' => 'Pembinaan', 'bidang' => 'Humaniora', 'plafon' => 10000000, 'kuota' => 0, 'komposisi_tim' => $komposisiBebas, 'deskripsi' => 'Skema Pembinaan bidang Humaniora.', 'syarat' => $humaniora.$pembinaan],
            ['kategori' => 'Kompetisi', 'bidang' => 'Kesehatan', 'plafon' => 25000000, 'kuota' => 0, 'komposisi_tim' => $komposisiKompetisi, 'deskripsi' => 'Skema Kompetisi bidang Kesehatan.', 'syarat' => $kompetisi],
            ['kategori' => 'Kompetisi', 'bidang' => 'Humaniora', 'plafon' => 15000000, 'kuota' => 0, 'komposisi_tim' => $komposisiKompetisi, 'deskripsi' => 'Skema Kompetisi bidang Humaniora.', 'syarat' => $humaniora.$kompetisi],
            ['kategori' => 'Khusus', 'bidang' => null, 'plafon' => 50000000, 'kuota' => 0, 'komposisi_tim' => $komposisiKhusus, 'deskripsi' => 'Skema Khusus (hanya 1 orang sebagai ketua, tanpa anggota).', 'syarat' => $khusus],
        ];

        foreach ($data as $row) {
            // Baris lama (sebelum ada kolom bidang) punya bidang null.
            // Pakai ulang baris itu untuk varian Kesehatan / Khusus agar
            // proposal yang sudah menunjuk ke skema lama (mis. proposal
            // EH-2026-0001 pada skema Pembinaan, dan draft Kompetisi)
            // tetap menunjuk ke baris skema yang hidup — ID-nya tidak
            // berubah, hanya plafon/bidangnya diperbarui di tempat.
            //
            // Bidang proposal lama itu sebenarnya tidak diketahui; di
            // sini dipetakan ke Kesehatan. Bila ternyata Humaniora,
            // koreksi bidangnya lewat menu Master Skema (admin/LPPM).
            $legacy = null;
            if ($row['bidang'] === 'Kesehatan' || $row['kategori'] === 'Khusus') {
                $legacy = Skema::where('kategori', $row['kategori'])->whereNull('bidang')->first();
            }

            $sudahAda = Skema::where('kategori', $row['kategori'])
                ->where('bidang', $row['bidang'])
                ->exists();

            if ($legacy && ! $sudahAda) {
                $legacy->update($row);
            } else {
                Skema::updateOrCreate(
                    ['kategori' => $row['kategori'], 'bidang' => $row['bidang']],
                    $row
                );
            }
        }

        // Skema PkM 2027 (Tier 2, Tugas C) — dari DRAF Panduan Hibah
        // Internal PkM UY 2027 (Rev 25 Nov 2026). STATUS DRAF: panduan
        // tinggal disahkan di universitas, jadi data ini BUKAN final.
        // Kunci seeder PkM adalah (kategori, jalur) — bukan bidang
        // (PkM tidak punya bidang). Kuota 0 = "Belum ditetapkan":
        // panduan tidak mencantumkan kuota per skema, JANGAN dikarang.
        // Tanggal pembukaan PkM juga tidak ada di panduan — periode
        // PkM dibuat admin saat waktunya tiba, bukan di seeder ini.
        $syaratPkm = <<<'SYARAT'
Mitra: Wajib nyata, teridentifikasi, ada baseline/data, dan surat kesediaan mitra.

Tema: Wajib mencantumkan tema unggulan roadmap, SDG + target, serta evidence/riset yang mendasari.

Mahasiswa: Dilibatkan secara substantif.

Batas usulan: Tiap dosen maks 2 usulan (1 ketua + 1 anggota, atau 2 anggota), kumulatif semua jalur dalam satu periode.

Luaran wajib:
- Outcome/manfaat bagi mitra (diukur vs baseline).
- Produk/intervensi utama.
- Berita di media massa nasional.
- Video (diunggah ke medsos tim/Fakultas/Pusat/LPPM/Universitas).
- Luaran akademik min 1 (artikel jurnal/prosiding, buku/modul ber-ISBN, policy brief, atau HKI).

RAB:
- Honorarium/upah/jasa maks 25% (honor tim maks 20%).
- Teknologi/inovasi/intervensi min 35%.
- Pelatihan & pemberdayaan maks 20%.
- Perjalanan maks 15%.
- Biaya lainnya maks 5%.

Jadwal 2027:
- Pelaksanaan Jun–Sep 2027.
- Laporan kemajuan 15 Okt 2027.
- Monev I 18–21 Okt 2027.
- Monev II (selektif) 6–10 Des 2027.
SYARAT;

        $pkm = [
            [
                'kategori' => 'PkM',
                'bidang' => null,
                'jalur' => Skema::JALUR_FAKULTAS,
                'plafon' => 15000000,
                'kuota' => 0,
                'komposisi_tim' => $komposisiBebas,
                'deskripsi' => 'Skema PkM Jalur Fakultas/Sekolah Pascasarjana (maks Rp15 juta).',
                'syarat' => $syaratPkm,
            ],
            [
                'kategori' => 'PkM',
                'bidang' => null,
                'jalur' => Skema::JALUR_PUSAT,
                'plafon' => 25000000,
                'kuota' => 0,
                'komposisi_tim' => $komposisiBebas,
                'deskripsi' => 'Skema PkM Jalur Pusat (PPKS / YARSI TB Care, maks Rp25 juta).',
                'syarat' => $syaratPkm,
            ],
        ];

        foreach ($pkm as $row) {
            Skema::updateOrCreate(
                ['kategori' => 'PkM', 'jalur' => $row['jalur']],
                $row
            );
        }
    }
}
