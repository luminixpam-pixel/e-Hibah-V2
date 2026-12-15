<?php

// Status tampil pengumuman (15 Des 2026): pengumuman dengan
// published_at di masa depan memang belum tampil di landing page
// (query landing hanya mengambil published_at <= now), tetapi
// halaman Kelola Pengumuman tidak menandainya sehingga terlihat
// seperti hilang. Kini ada kolom Status Tampil: Terjadwal /
// Tampil di landing page / Belum diterbitkan.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=statusPengumuman`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('statusPengumuman: pengumuman terjadwal ditandai belum tampil', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Announcement::create([
        'judul' => 'Pembukaan Hibah Terjadwal',
        'isi' => 'Isi pengumuman.',
        'kategori' => 'eksternal',
        'created_by' => $admin->id,
        'published_at' => now()->addDay(),
    ]);

    $this->actingAs($admin)->get(route('admin.pengumuman.index'))
        ->assertOk()
        ->assertSee('Terjadwal')
        ->assertSee('Belum tampil di landing page');
});

test('statusPengumuman: pengumuman terbit ditandai tampil di landing page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Announcement::create([
        'judul' => 'Pembukaan Hibah Terbit',
        'isi' => 'Isi pengumuman.',
        'kategori' => 'eksternal',
        'created_by' => $admin->id,
        'published_at' => now()->subHour(),
    ]);

    $this->actingAs($admin)->get(route('admin.pengumuman.index'))
        ->assertOk()
        ->assertSee('Tampil di landing page');
});
