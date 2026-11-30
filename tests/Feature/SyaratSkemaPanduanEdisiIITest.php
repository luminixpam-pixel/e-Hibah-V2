<?php

// Syarat skema dari Panduan Edisi II (30 Nov 2026).
//
// SkemaSeeder kini mengisi kolom `syarat` kelima skema penelitian
// dari Panduan Pelaksanaan Penelitian, Publikasi dan HKI
// Universitas YARSI Edisi II (Februari 2025): kriteria ketua,
// batas tim, durasi 8-12 bulan, dan batas komponen RAB Tabel 2
// (Honor 20%, penelitian 55%, perjalanan 15%, luaran 10%).
// Plafon, batas tim, dan kuota TIDAK berubah. Ambang Sinta
// Kompetisi Kesehatan memakai ">100" (panduan menulis "<100" di
// satu bagian tetapi ">100" di dua bagian lain — kemungkinan
// salah ketik, perlu konfirmasi LPPM).
//
// Sejak Tugas C (Tier 2, 30 Nov 2026) seeder JUGA membuat 2 baris
// PkM (DRAF Panduan PkM 2027) — total 7 baris. Hitungan di bawah
// memakai 7; isi syarat penelitian diuji di sini, syarat PkM di
// PkmSkemaTest.
// Helper berprefix sy agar tidak bentrok dengan file test lain.

use App\Models\Skema;
use Database\Seeders\SkemaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sy1: seeder mengisi syarat kelima skema penelitian dari Panduan Edisi II', function () {
    (new SkemaSeeder)->run();

    // 5 penelitian + 2 PkM (Tugas C).
    $this->assertEquals(7, Skema::count());

    $pembinaanKes = Skema::where('kategori', 'Pembinaan')->where('bidang', 'Kesehatan')->firstOrFail();
    $this->assertStringContainsString('Peneliti tunggal atau lebih', $pembinaanKes->syarat);
    $this->assertStringContainsString('Lama pelaksanaan 8', $pembinaanKes->syarat);
    $this->assertStringContainsString('Honor maks 20%', $pembinaanKes->syarat);
    $this->assertStringContainsString('Mahasiswa boleh dilibatkan', $pembinaanKes->syarat);

    $pembinaanHum = Skema::where('kategori', 'Pembinaan')->where('bidang', 'Humaniora')->firstOrFail();
    $this->assertStringContainsString('Bidang: hukum & HAM, ekonomi, TI, psikologi.', $pembinaanHum->syarat);
    $this->assertStringContainsString('Peneliti tunggal atau lebih', $pembinaanHum->syarat);

    $kompetisiKes = Skema::where('kategori', 'Kompetisi')->where('bidang', 'Kesehatan')->firstOrFail();
    $this->assertStringContainsString('Ketua + 1 atau 2 anggota (maksimal 3 orang)', $kompetisiKes->syarat);
    $this->assertStringContainsString('skor Sinta Overall >100', $kompetisiKes->syarat);
    $this->assertStringContainsString('Lama pelaksanaan 8', $kompetisiKes->syarat);
    $this->assertStringContainsString('penelitian/pengumpulan data/pengadaan barang maks 55%', $kompetisiKes->syarat);

    $kompetisiHum = Skema::where('kategori', 'Kompetisi')->where('bidang', 'Humaniora')->firstOrFail();
    $this->assertStringContainsString('Bidang: hukum & HAM, ekonomi, TI, psikologi.', $kompetisiHum->syarat);
    $this->assertStringContainsString('skor Sinta Overall >100', $kompetisiHum->syarat);

    $khusus = Skema::where('kategori', 'Khusus')->firstOrFail();
    $this->assertStringContainsString('Dana di atas Rp25 juta (plafon sistem Rp50 juta', $khusus->syarat);
    $this->assertStringContainsString('H-index Scopus >2', $khusus->syarat);
    $this->assertStringContainsString('skor Sinta Overall >300', $khusus->syarat);
    $this->assertStringContainsString('Wajib melibatkan mahasiswa', $khusus->syarat);
});

test('sy2: seeder idempotent — dijalankan dua kali, syarat tetap terisi dan tetap tujuh baris', function () {
    (new SkemaSeeder)->run();
    (new SkemaSeeder)->run();

    $this->assertEquals(7, Skema::count());
    $this->assertEquals(0, Skema::whereNull('syarat')->count());

    $kompetisiKes = Skema::where('kategori', 'Kompetisi')->where('bidang', 'Kesehatan')->firstOrFail();
    $this->assertStringContainsString('skor Sinta Overall >100', $kompetisiKes->syarat);
});

test('sy3: landing membawa syarat skema di data-attribute kartu untuk popup detail', function () {
    (new SkemaSeeder)->run();

    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('data-scheme-syarat', false);
    $response->assertSee('Peneliti tunggal atau lebih', false);
    $response->assertSee('skor Sinta Overall', false);
    $response->assertSee('H-index Scopus', false);
    // Teks fallback tetap ada di markup awal modal (dipakai JS bila
    // sebuah skema belum punya syarat).
    $response->assertSee('Persyaratan tiap skema belum ditetapkan');
});
