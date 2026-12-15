<?php

// Cetak Detail Produktivitas Dosen (15 Des 2026): tombol Cetak di
// halaman detail dosen menghasilkan PDF resmi (kop LPPM, identitas
// dosen, ringkasan, daftar proposal), bukan cetak halaman browser.
// Route khusus admin.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=cetakDetailDosen`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('cetakDetailDosen: admin mendapat PDF detail produktivitas dosen', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $dosen = User::factory()->create(['role' => 'pengaju', 'name' => 'Dosen Uji Detail']);

    $response = $this->actingAs($admin)->get(route('admin.dosen.cetak', $dosen->id));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');
});

test('cetakDetailDosen: non-admin ditolak', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $dosen = User::factory()->create(['role' => 'pengaju']);

    $this->actingAs($pengaju)->get(route('admin.dosen.cetak', $dosen->id))->assertForbidden();
});
