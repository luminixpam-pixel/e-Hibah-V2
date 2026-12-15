<?php

// Perbaikan 15 Des 2026:
// 1. Kartu statistik "Selesai" di dasbor reviewer tautannya menunjuk
//    ke dasbor reviewer itu sendiri (route dashboard.reviewer),
//    jadi klik hanya memuat ulang halaman yang sama — terasa seperti
//    tombol tidak bisa diklik. Kartu itu kini menunjuk ke halaman
//    Proposal Selesai (monitoring.reviewSelesai), sama seperti
//    tautan sidebar-nya.
// 2. Migration hapus akun verifikator: akun tes lama 'verifikator'
//    terhapus; database tanpa akun itu tidak error.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=kartuSelesai` di mesin
// pengembang sebelum menyatakan lolos.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('kartuSelesai: kartu Selesai dasbor reviewer menunjuk Proposal Selesai', function () {
    $reviewer = User::factory()->create(['role' => 'reviewer']);

    $response = $this->actingAs($reviewer)->get(route('dashboard.reviewer'));

    $response->assertOk();
    $response->assertSee(
        '<a href="'.route('monitoring.reviewSelesai').'" class="review-stat-card stat-completed">',
        false
    );
    $response->assertDontSee(
        '<a href="'.route('dashboard.reviewer').'" class="review-stat-card stat-completed">',
        false
    );
});

test('kartuSelesai: migration menghapus akun verifikator', function () {
    User::factory()->create(['username' => 'verifikator', 'role' => 'verifikator']);

    $migration = require database_path('migrations/2026_12_15_210000_hapus_akun_verifikator.php');
    $migration->up();

    expect(DB::table('users')->where('username', 'verifikator')->exists())->toBeFalse();
});

test('kartuSelesai: migration aman bila akun verifikator sudah tidak ada', function () {
    $migration = require database_path('migrations/2026_12_15_210000_hapus_akun_verifikator.php');
    $migration->up();

    expect(DB::table('users')->where('username', 'verifikator')->exists())->toBeFalse();
});
