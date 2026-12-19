<?php

// Kolom terkunci tampil disable di seluruh sistem (17 Des 2026):
// isian readonly/disabled terlihat nonaktif, form setelan terkunci
// sejak HTML, track rubrik tampil disable.
// CATATAN: test ini BELUM dijalankan (tidak ada PHP di VM) —
// jalankan `php artisan test --filter=KolomTerkunciDisable`
// di Herd sebelum menyatakan lolos.

use App\Models\Rubrik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('setelan admin terkunci sejak html dan gaya nonaktif global tampil', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('name="penelitian[honor]" class="form-control" disabled', false)
        ->assertSee('name="komponen[]" class="form-control" maxlength="100" disabled', false)
        ->assertSee('body input[readonly]', false)
        ->assertSee('cursor: not-allowed', false);
});

test('track rubrik tampil disable di form ubah rubrik', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    // Database tes kosong (tanpa seed), jadi rubriknya dibuat
    // sendiri di sini, bukan diambil dari data seed.
    $rubrik = Rubrik::create([
        'track' => 'penelitian',
        'nama' => 'Rubrik Penelitian Uji',
        'skala' => 500,
        'skor_maks' => 5,
        'skor_diizinkan' => [1, 2, 4, 5],
        'aktif' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.rubrik.edit', $rubrik))
        ->assertOk()
        ->assertSee('value="'.$rubrik->track.'" disabled', false)
        ->assertSee('Track rubrik tidak bisa diubah', false);
});
