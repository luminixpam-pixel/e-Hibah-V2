<?php

// Uji manual #22 Fase A ulang (4 Des 2026): submit proposal tanpa
// Dokumen Proposal gagal tanpa pesan error yang jelas di field-nya —
// kegagalan validasi file hanya tampil di ringkasan atas halaman dan
// field Dokumen Proposal tanpa tanda wajib meski wajib saat submit.
// Perbaikan: penanda wajib (*) + pesan error inline @error('file') di
// bawah kotak unggah. Helper berprefix u22d* agar tidak bentrok
// dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function u22dUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u22dSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function u22dPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function u22dFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

/**
 * RAB penelitian yang tepat di batas (total Rp10jt): Honorarium 20%,
 * ATK 55%, Perjalanan Dinas 15%, Publikasi 10%.
 */
function u22dRabPatuh(): array
{
    return [
        ['nama_komponen' => 'Honorarium', 'jumlah' => 2000000, 'keterangan' => ''],
        ['nama_komponen' => 'ATK', 'jumlah' => 5500000, 'keterangan' => ''],
        ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 1500000, 'keterangan' => ''],
        ['nama_komponen' => 'Publikasi', 'jumlah' => 1000000, 'keterangan' => ''],
    ];
}

function u22dPayloadSubmit(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => u22dFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => u22dRabPatuh(),
        'anggota' => [],
    ], $override);
}

test('u22d: submit tanpa Dokumen Proposal → gagal validasi + pesan terlihat di form', function () {
    Storage::fake('public');
    $pengaju = u22dUser('pengaju');
    $skema = u22dSkema();
    u22dPeriodeAktif();

    $payload = u22dPayloadSubmit($skema);
    unset($payload['file']);

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), $payload)
        ->assertRedirect(route('proposal.create'))
        ->assertSessionHasErrors('file');

    expect(Proposal::where('judul', 'Pengembangan Sistem E-Hibah')->exists())->toBeFalse();

    // Pesan error harus TERLIHAT di halaman form setelah redirect
    // (ringkasan atas + inline di bawah kotak Dokumen Proposal).
    $this->actingAs($pengaju)->from(route('proposal.create'))->followingRedirects()
        ->post(route('proposal.store'), $payload)
        ->assertOk()
        ->assertSee('File proposal wajib diunggah.');
});

test('u22d: submit dengan Dokumen Proposal → proposal dibuat berstatus Dikirim', function () {
    Storage::fake('public');
    $pengaju = u22dUser('pengaju');
    $skema = u22dSkema();
    u22dPeriodeAktif();

    $this->actingAs($pengaju)->from(route('proposal.create'))
        ->post(route('proposal.store'), u22dPayloadSubmit($skema))
        ->assertRedirect(route('proposal.index'))
        ->assertSessionHas('success');

    $proposal = Proposal::where('judul', 'Pengembangan Sistem E-Hibah')->first();
    expect($proposal)->not->toBeNull()
        ->and($proposal->status)->toBe('Dikirim')
        ->and($proposal->file_path)->not->toBeNull();
});
