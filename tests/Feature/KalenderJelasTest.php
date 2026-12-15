<?php

// Kalender & timeline hibah (15 Des 2026): keterangan hari ini +
// legenda warna + badge status kegiatan agar balok panjang di grid
// tidak membingungkan, dan tahun jangkar tetap tahun periode.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=kalenderJelas`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\HibahPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('kalenderJelas: halaman kalender memuat keterangan hari ini dan status kegiatan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    HibahPeriod::create([
        'nama' => 'Periode Uji Kalender',
        'start_date' => now()->subDays(9)->toDateString(),
        'end_date' => now()->addMonths(6)->toDateString(),
    ]);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));

    $response->assertOk();
    $response->assertSee('Hari ini');
    $response->assertSee('Kegiatan yang sedang berlangsung');
    $response->assertSee('Penerimaan Proposal');
    $response->assertSee('Berlangsung');
});
