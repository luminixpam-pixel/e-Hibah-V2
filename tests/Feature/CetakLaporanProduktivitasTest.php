<?php

// Cetak Laporan Indeks Produktivitas Dosen (15 Des 2026): tombol
// Cetak Laporan kini menghasilkan PDF resmi (kop LPPM, ringkasan,
// tabel ranking) mengikuti filter pencarian, bukan cetak halaman
// browser. Route khusus admin.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=cetakProduktivitas`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cetakProduktivitas: admin mendapat PDF laporan produktivitas dosen', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'pengaju', 'name' => 'Dosen Uji Cetak']);

    $response = $this->actingAs($admin)->get(route('admin.riwayatDosen.cetak'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
});

test('cetakProduktivitas: filter pencarian diterima dan tetap PDF', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'pengaju', 'name' => 'Dosen Uji Cetak']);

    $response = $this->actingAs($admin)->get(route('admin.riwayatDosen.cetak', ['search' => 'Uji Cetak']));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
});

test('cetakProduktivitas: non-admin ditolak', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $this->actingAs($pengaju)->get(route('admin.riwayatDosen.cetak'))->assertForbidden();
});
