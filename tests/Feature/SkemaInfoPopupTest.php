<?php

// Info popup skema bisa diedit admin per point (3 Des 2026):
// - Komposisi Tim tersimpan di kolom komposisi_tim (bisa diubah
//   admin); bila kosong, popup memakai teks bawaan sesuai kategori
//   seperti sebelumnya, supaya data lama tampil sama persis.
// - Persyaratan diedit per point di form admin (syarat_blok) lalu
//   digabung kembali menjadi teks `syarat` — format penyimpanan
//   tidak berubah, jadi render popup data lama tetap identik.

use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Sama seperti SyaratSkemaTerstrukturTest: pastikan test menguji
    // source Blade saat ini, bukan compiled view / OPcache basi.
    Artisan::call('view:clear');

    if (function_exists('opcache_reset')) {
        opcache_reset();
    }
});

function sipBuatUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function sipSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'bidang' => 'Kesehatan',
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema Pembinaan bidang Kesehatan.',
        'syarat' => "Tim: Peneliti tunggal atau lebih (ketua + anggota).\n\nBatas usulan: Maksimal 1 proposal sebagai ketua dan 1 proposal sebagai anggota.",
    ], $attrs));
}

test('sip: admin bisa mengubah komposisi tim dan tiap point persyaratan skema', function () {
    $admin = sipBuatUser('admin');
    $skema = sipSkema([
        'kategori' => 'PkM',
        'bidang' => null,
        'jalur' => Skema::JALUR_FAKULTAS,
        'syarat' => "Mitra: Wajib nyata.\n\nTema: Wajib mencantumkan tema unggulan.\n\nMahasiswa: Dilibatkan secara substantif.",
    ]);

    $this->actingAs($admin)->put(route('admin.skema.update', $skema), [
        'kategori' => 'PkM',
        'jalur' => Skema::JALUR_FAKULTAS,
        'plafon' => 15000000,
        'kuota' => 0,
        'komposisi_tim' => 'Maksimal 5 orang per proposal.',
        'deskripsi' => 'Skema PkM Jalur Fakultas/Sekolah Pascasarjana (maks Rp15 juta).',
        'syarat_blok' => [
            'Mitra: Wajib nyata dan teridentifikasi.',
            'Tema: Wajib mencantumkan tema unggulan roadmap.',
            '', // Point kosong dibuang — point Mahasiswa terhapus.
            'Batas usulan: Tiap dosen maks 2 usulan.',
        ],
    ])->assertRedirect(route('admin.skema.index'));

    $this->assertDatabaseHas('skemas', [
        'id' => $skema->id,
        'komposisi_tim' => 'Maksimal 5 orang per proposal.',
        'syarat' => "Mitra: Wajib nyata dan teridentifikasi.\n\nTema: Wajib mencantumkan tema unggulan roadmap.\n\nBatas usulan: Tiap dosen maks 2 usulan.",
    ]);
});

test('sip: landing menampilkan komposisi tim dan persyaratan yang sudah diubah', function () {
    sipSkema([
        'kategori' => 'PkM',
        'bidang' => null,
        'jalur' => Skema::JALUR_FAKULTAS,
        'plafon' => 15000000,
        'kuota' => 0,
        'komposisi_tim' => 'Maksimal 5 orang per proposal.',
        'syarat' => "Mitra: Wajib nyata dan teridentifikasi.\n\nTema: Wajib mencantumkan tema unggulan roadmap.",
    ]);

    $response = $this->get(route('landing'));

    $response->assertOk();
    // Komposisi Tim baru ada di data-scheme-tim kartu skema.
    $response->assertSee('Maksimal 5 orang per proposal.');
    // Point persyaratan baru ada di HTML terstruktur (div tersembunyi).
    $response->assertSee('Mitra:');
    $response->assertSee('Wajib nyata dan teridentifikasi');
    $response->assertSee('Tema:');
    $response->assertSee('Wajib mencantumkan tema unggulan roadmap');
});

test('sip: skema lama tanpa komposisi tim tetap menampilkan teks bawaan di landing', function () {
    // komposisi_tim tidak diisi (NULL, seperti baris lama sebelum
    // kolom ini ada) — popup harus memakai teks bawaan kategori.
    sipSkema(['kategori' => 'Kompetisi', 'bidang' => 'Kesehatan', 'plafon' => 25000000]);

    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('Total 3 orang per proposal — 2 ketua + 1 anggota, atau 1 ketua + 2 anggota.');
});

test('sip: blok syarat lama tetap utuh setelah parse dan gabung ulang', function () {
    $teks = "Tim: Ketua + 1 atau 2 anggota (maksimal 3 orang).\n\nSyarat ketua (salah satu):\n- S2 dengan pengalaman minimal 3 kali hibah.\n- Skor Sinta Overall >100.\n\nRAB:\n- Honor maks 20%.\n- Luaran maks 10%.";
    $skema = sipSkema(['syarat' => $teks]);

    expect($skema->blokSyarat())->toHaveCount(3);
    expect(Skema::gabungBlokSyarat($skema->blokSyarat()))->toBe($teks);
    expect(Skema::labelBlokSyarat($skema->blokSyarat()[0]))->toBe('Tim');
    expect(Skema::labelBlokSyarat($skema->blokSyarat()[1]))->toBe('Syarat ketua (salah satu)');
    expect(Skema::labelBlokSyarat('Peneliti tunggal atau lebih.'))->toBeNull();
});

test('sip: pengaju tidak bisa mengubah skema (403)', function () {
    $pengaju = sipBuatUser('pengaju');
    $skema = sipSkema();

    $this->actingAs($pengaju)->put(route('admin.skema.update', $skema), [
        'kategori' => 'Pembinaan',
        'plafon' => 15000000,
        'kuota' => 0,
        'komposisi_tim' => 'Diubah pengaju.',
        'syarat_blok' => ['Mitra: Diubah pengaju.'],
    ])->assertForbidden();

    $this->assertDatabaseMissing('skemas', ['id' => $skema->id, 'komposisi_tim' => 'Diubah pengaju.']);
});
