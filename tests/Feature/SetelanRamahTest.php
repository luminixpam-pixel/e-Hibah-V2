<?php

// Setelan Admin ramah (15 Des 2026): komponen RAB kustom diisi
// satu nama per baris (bukan JSON mentah), batas RAB bisa
// dikembalikan ke nilai panduan, dan halaman setelan tidak lagi
// menampilkan JSON mentah untuk setelan yang punya form berlabel.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=setelanRamah`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('setelanRamah: komponen kustom satu nama per baris tersimpan sebagai JSON array', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post(route('admin.settings.komponen-kustom'), [
            'komponen' => "Sewa Lab\nUji Sampel\n\nSewa Lab\n",
        ])
        ->assertRedirect();

    expect(Setting::komponenRabKustom())->toBe(['Sewa Lab', 'Uji Sampel']);
});

test('setelanRamah: reset batas RAB menghapus nilai tersimpan dan kembali ke panduan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Setting::create(['key' => Setting::RAB_BATAS_PENELITIAN_KEY, 'value' => '{"honor":50,"penelitian":30,"perjalanan":10,"luaran":10}']);
    Setting::create(['key' => Setting::RAB_BATAS_PKM_KEY, 'value' => '{"honor":40,"honor_sub":30,"teknologi":20,"pelatihan":20,"perjalanan":10,"lainnya":10}']);

    $this->actingAs($admin)
        ->post(route('admin.settings.batas-rab.reset'))
        ->assertRedirect();

    expect(Setting::batasRabNilai('penelitian')['honor'])->toBe(20)
        ->and(Setting::batasRabNilai('pkm')['teknologi'])->toBe(35);
});

test('setelanRamah: halaman setelan tidak menampilkan JSON mentah batas RAB', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Setting::create(['key' => Setting::RAB_BATAS_PENELITIAN_KEY, 'value' => '{"honor":20,"penelitian":55,"perjalanan":15,"luaran":10}']);

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('Batas Persentase RAB')
        ->assertSee('Komponen RAB Tambahan')
        ->assertDontSee('{"honor"');
});
