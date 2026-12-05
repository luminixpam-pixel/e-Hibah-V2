<?php

// Skema duplikat ditolak validasi, bukan 500 (temuan B2 uji manual
// #22 Fase B): POST skema dengan pasangan (kategori, bidang) yang
// sudah ada memicu TypeError di
// App\Models\Skema::labelBlokSyarat() saat form tambah skema di-render
// ulang setelah validasi gagal — satu blok syarat bisa bernilai null
// dan blade memanggil labelBlokSyarat($blok) bila $blok !== '' (null
// !== '' bernilai true). Perbaikan: labelBlokSyarat menerima ?string
// dan mengembalikan null untuk blok null/kosong. Validasi duplikat
// sendiri (Rule::unique dengan where bidang/jalur) sudah benar.

use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function u22sdAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function u22sdSkemaKompetisi(): Skema
{
    return Skema::create([
        'kategori' => 'Kompetisi',
        'bidang' => 'Kesehatan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema kompetisi kesehatan.',
        'syarat' => 'Dosen aktif.',
    ]);
}

function u22sdPayloadDuplikat(array $override = []): array
{
    return array_merge([
        'kategori' => 'Kompetisi',
        'bidang' => 'Kesehatan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema duplikat.',
        'syarat_blok' => ['Syarat satu', null, ''],
    ], $override);
}

test('skema duplikat: labelBlokSyarat menerima null dan string kosong', function () {
    expect(Skema::labelBlokSyarat(null))->toBeNull()
        ->and(Skema::labelBlokSyarat(''))->toBeNull()
        ->and(Skema::labelBlokSyarat('   '))->toBeNull()
        ->and(Skema::labelBlokSyarat('Mitra: wajib ada surat kesediaan'))->toBe('Mitra')
        ->and(Skema::labelBlokSyarat('Paragraf polos tanpa label'))->toBeNull();
});

test('skema duplikat: tambah skema dengan kategori+bidang yang sama ditolak validasi', function () {
    u22sdSkemaKompetisi();

    $response = $this->actingAs(u22sdAdmin())->post(route('admin.skema.store'), u22sdPayloadDuplikat());

    $response->assertRedirect();
    $response->assertSessionHasErrors('kategori');
    $this->assertDatabaseCount('skemas', 1);
});

test('skema duplikat: form di-render ulang tanpa 500 bila ada blok syarat null', function () {
    u22sdSkemaKompetisi();

    // from() agar redirect()->back() kembali ke form tambah skema —
    // di situlah labelBlokSyarat dipanggil untuk tiap blok lama.
    $response = $this->followingRedirects()
        ->from(route('admin.skema.create'))
        ->actingAs(u22sdAdmin())
        ->post(route('admin.skema.store'), u22sdPayloadDuplikat());

    $response->assertOk();
    $response->assertSee('Persyaratan');
});
