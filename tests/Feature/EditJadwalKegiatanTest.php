<?php

// Edit Jadwal Kegiatan (15 Des 2026): admin bisa mengubah judul,
// tanggal, dan warna kegiatan kalender; non-admin ditolak; hasil
// edit tampil di halaman kalender.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=editJadwal`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\JadwalKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('editJadwal: migrasi mengisi templat jadwal awal', function () {
    expect(JadwalKegiatan::count())->toBe(9)
        ->and(JadwalKegiatan::where('judul', 'Pelaksanaan Penelitian')->exists())->toBeTrue();
});

test('editJadwal: admin mengubah jadwal dan hasilnya tampil di kalender', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $item = JadwalKegiatan::orderBy('urutan')->first();

    $response = $this->actingAs($admin)->put(route('monitoring.kalender.jadwal.update'), [
        'jadwal' => [[
            'id' => $item->id,
            'judul' => 'Pengumpulan Diubah Uji',
            'tanggal_mulai' => '2026-05-05',
            'tanggal_selesai' => '2026-05-20',
            'warna' => '#123456',
        ]],
    ]);

    $response->assertRedirect(route('monitoring.kalender.jadwal'));
    expect($item->fresh()->judul)->toBe('Pengumpulan Diubah Uji')
        ->and($item->fresh()->warna)->toBe('#123456');

    $this->actingAs($admin)->get(route('monitoring.kalender'))
        ->assertOk()
        ->assertSee('Pengumpulan Diubah Uji');
});

test('editJadwal: non-admin ditolak membuka dan menyimpan', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);

    $this->actingAs($pengaju)->get(route('monitoring.kalender.jadwal'))->assertForbidden();
    $this->actingAs($pengaju)->put(route('monitoring.kalender.jadwal.update'), ['jadwal' => []])
        ->assertForbidden();
});
