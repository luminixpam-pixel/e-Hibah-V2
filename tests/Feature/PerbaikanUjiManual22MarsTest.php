<?php

// MARS sebagai opsi combobox Fakultas / Program Studi (rekomendasi
// uji manual #22 Fase B, disetujui user): "S2 - Administrasi Rumah
// Sakit" ditambahkan di form buat proposal, dikelompokkan di bawah
// Sekolah Pascasarjana (optgroup). Nilainya nama prodi —
// controller memetakannya ke id Sekolah Pascasarjana lewat
// Fakultas::idForPenempatan() sebelum validasi, jadi proposal
// tersimpan dengan fakultas_prodi = id SPS dan terlihat oleh
// dekan_pascasarjana. Tanpa modul master data prodi. Form edit
// tidak diubah: fakultas di sana berupa hidden input (tidak bisa
// diubah saat edit).

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function u22mrUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u22mrPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function u22mrSps(): Fakultas
{
    return Fakultas::create(['nama_fakultas' => 'Sekolah Pascasarjana']);
}

test('mars: idForPenempatan memetakan nama MARS ke Sekolah Pascasarjana', function () {
    $sps = u22mrSps();

    expect(Fakultas::idForPenempatan('S2 - Administrasi Rumah Sakit'))->toBe($sps->id);
});

test('mars: opsi S2 - Administrasi Rumah Sakit tampil di form buat proposal', function () {
    u22mrPeriodeAktif();
    u22mrSps();
    Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    $response = $this->actingAs(u22mrUser('pengaju'))->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('S2 - Administrasi Rumah Sakit');
    $response->assertSee('Sekolah Pascasarjana — Program Studi');
});

test('mars: simpan draft dengan fakultas_prodi MARS tersimpan sebagai id Sekolah Pascasarjana', function () {
    u22mrPeriodeAktif();
    Storage::fake('public');
    $sps = u22mrSps();
    $pengaju = u22mrUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 15000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), [
        'aksi' => 'draft',
        'judul' => 'Proposal uji MARS',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => 'S2 - Administrasi Rumah Sakit',
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => [],
        'anggota' => [],
    ]);

    $response->assertSessionHasNoErrors();
    $proposal = Proposal::firstOrFail();
    expect((int) $proposal->fakultas_prodi)->toBe($sps->id);
});
