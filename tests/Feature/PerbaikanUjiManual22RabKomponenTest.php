<?php

// Komponen RAB tak dikenal diizinkan dan masuk bucket fallback
// (temuan B5 uji manual #22 Fase B): draf "[TES] Uji Manual #22
// Fase B — RAB Komponen Bahan Habis" ("Bahan Habis" Rp2.000.000
// tanpa kata "Pakai", total Rp10.000.000) dihitung klien tanpa
// peringatan tetapi Simpan Draft ditolak server ("Nama komponen RAB
// tidak ada dalam daftar yang diizinkan.") karena Rule::in() di
// store()/update() — padahal Setting::kategoriKomponenRab(),
// JS bucketKomponenRab(), dan catatan form sama-sama menyatakan
// komponen lain yang diketik sendiri dihitung sebagai biaya
// Penelitian (track penelitian) / Lainnya (track PkM). Perbaikan:
// hapus Rule::in() untuk nama komponen (tetap required/string/
// max:255) dan pesan .in yang sudah mati.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function u22rkUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u22rkSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 15000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function u22rkPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function u22rkFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

/**
 * Resep RAB Fase B (total Rp10jt, tiap bucket tepat di batas):
 * Honorarium 20%, Penelitian 55% (ATK + Bahan Habis + Konsumsi +
 * Dokumentasi), Perjalanan Dinas 15%, Luaran 10%.
 */
function u22rkRabBahanHabis(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 500000, 'keterangan' => ''],
        ['nama_komponen' => 'Bahan Habis', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Konsumsi', 'jumlah' => 1000000, 'keterangan' => ''],
        ['nama_komponen' => 'Dokumentasi', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 600000, 'keterangan' => ''],
        ['nama_komponen' => 'Seminar Hasil', 'jumlah' => 400000, 'keterangan' => ''],
    ];
}

function u22rkPayload(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'draft',
        'judul' => 'Proposal uji komponen Bahan Habis',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => u22rkFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => u22rkRabBahanHabis(),
        'anggota' => [],
    ], $override);
}

test('rab komponen: simpan draft dengan "Bahan Habis" lolos', function () {
    u22rkPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22rkUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22rkSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22rkPayload($skema));

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('proposals', 1);
    expect((float) Proposal::firstOrFail()->biaya)->toBe(10000000.0);
});

test('rab komponen: submit dengan "Bahan Habis" dihitung di bucket Penelitian dan lolos', function () {
    u22rkPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22rkUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22rkSkema();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22rkPayload($skema, ['aksi' => 'submit']));

    $response->assertSessionHas('success');
    expect(Proposal::firstOrFail()->status)->toBe('Dikirim');
});

test('rab komponen: "Bahan Habis" yang mendorong bucket Penelitian melewati 55% ditolak', function () {
    u22rkPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22rkUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22rkSkema();

    // Bukti penempatan bucket: bila "Bahan Habis" tidak dihitung di
    // bucket Penelitian, RAB ini lolos (Penelitian 0%); bila dihitung,
    // Penelitian 60% dan submit ditolak.
    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22rkPayload($skema, [
        'aksi' => 'submit',
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
            ['nama_komponen' => 'Bahan Habis', 'jumlah' => 6000000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1000000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
        ],
    ]));

    // Pesan penolakan kini menyebut nominal posnya (form RAB 20 Des 2026).
    $response->assertSessionHas('error', 'Penelitian Rp 6.000.000 sudah 60% dari total RAB, padahal batasnya 55% (maksimal Rp 5.500.000). Kelebihan Rp 500.000.');
    $this->assertDatabaseCount('proposals', 0);
});
