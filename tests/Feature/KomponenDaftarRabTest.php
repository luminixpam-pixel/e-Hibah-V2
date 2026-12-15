<?php

// Daftar komponen RAB bisa diubah semua (permintaan LPPM,
// 15 Des 2026) + halaman setelan terkunci sampai tombol Edit.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=komponenDaftar`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('komponenDaftar: daftar lengkap tersimpan dan dipakai form RAB', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post(route('admin.settings.komponen-daftar'), [
            'komponen' => ['Honorarium', 'Sewa Lab', 'Uji Sampel', ''],
        ])
        ->assertRedirect();

    expect(Setting::daftarKomponenRab())->toBe(['Honorarium', 'Sewa Lab', 'Uji Sampel']);
});

test('komponenDaftar: reset mengembalikan daftar awal', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Setting::create(['key' => Setting::RAB_KOMPONEN_DAFTAR_KEY, 'value' => '["Honorarium"]']);

    $this->actingAs($admin)
        ->post(route('admin.settings.komponen-daftar.reset'))
        ->assertRedirect();

    expect(Setting::daftarKomponenRab())->toContain('ATK', 'Seminar Hasil');
});

test('komponenDaftar: halaman setelan punya tutorial dan tombol Edit', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('Cara mengubah setelan')
        ->assertSee('Daftar Komponen RAB')
        ->assertSee('data-kunci-edit', false);
});
