<?php

// Data uji bukti dua butir manual (20 Des 2026): perintah
// ehibah:data-uji-bukti membuat proposal Review Selesai yang bisa
// diranking Kepala LPPM dan proposal Disetujui milik pengaju yang
// kartu tenggatnya tampil di dasbor pengaju. Idempotent dan bisa
// dihapus dengan --hapus.
// CATATAN: test ini BELUM dijalankan (tidak ada PHP di VM) —
// jalankan `php artisan test --filter=DataUjiBuktiManual` di Herd
// sebelum menyatakan lolos.

use App\Console\Commands\DataUjiBuktiManual;
use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

function dubSiapkanMaster(): array
{
    Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    Skema::create([
        'kategori' => 'Pembinaan',
        'bidang' => 'Kesehatan',
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema uji.',
        'syarat' => 'Dosen aktif.',
    ]);
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);

    $pengaju = User::factory()->create(['role' => 'pengaju', 'username' => 'pengaju', 'name' => 'Dosen Pengaju']);
    User::factory()->create(['role' => 'reviewer', 'username' => 'reviewer']);
    User::factory()->create(['role' => 'reviewer', 'username' => 'reviewer2']);
    $kepala = User::factory()->create(['role' => 'kepala_lppm', 'username' => 'kepala_lppm']);

    return [$pengaju, $kepala];
}

test('dub: perintah membuat dua proposal uji dan idempotent', function () {
    dubSiapkanMaster();

    expect(Artisan::call('ehibah:data-uji-bukti'))->toBe(0)
        ->and(Artisan::call('ehibah:data-uji-bukti'))->toBe(0);

    expect(Proposal::where('judul', DataUjiBuktiManual::JUDUL_REVIEW_SELESAI)->count())->toBe(1)
        ->and(Proposal::where('judul', DataUjiBuktiManual::JUDUL_TENGGAT)->count())->toBe(1);

    $ranking = Proposal::where('judul', DataUjiBuktiManual::JUDUL_REVIEW_SELESAI)->first();
    expect($ranking->status)->toBe('Review Selesai')
        ->and($ranking->status_pendanaan)->toBe('Proses')
        ->and($ranking->reviewers()->count())->toBe(2)
        ->and($ranking->reviews()->where('putaran', 1)->count())->toBe(2)
        ->and($ranking->no_pengajuan)->not->toBeEmpty();

    $tenggat = Proposal::where('judul', DataUjiBuktiManual::JUDUL_TENGGAT)->first();
    expect($tenggat->status_pendanaan)->toBe('Disetujui')
        ->and($tenggat->user->role)->toBe('pengaju')
        ->and($tenggat->file_laporan)->toBeNull()
        ->and($tenggat->file_laporan_akhir)->toBeNull()
        ->and($tenggat->tenggat_laporan_kemajuan)->not->toBeNull();
});

test('dub: kepala lppm bisa meranking proposal uji ke Menunggu Keputusan Yayasan', function () {
    [, $kepala] = dubSiapkanMaster();
    Artisan::call('ehibah:data-uji-bukti');
    $ranking = Proposal::where('judul', DataUjiBuktiManual::JUDUL_REVIEW_SELESAI)->first();

    $this->actingAs($kepala)->get(route('monitoring.reviewSelesai'))
        ->assertOk()
        ->assertSee(DataUjiBuktiManual::JUDUL_REVIEW_SELESAI)
        ->assertSee('aria-label="Edit keputusan proposal', false);

    $this->actingAs($kepala)->patch(route('proposal.keputusan', $ranking->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('success');

    expect($ranking->fresh()->status)->toBe('Menunggu Keputusan')
        ->and($ranking->fresh()->labelStatus())->toBe('Menunggu Keputusan Yayasan');
});

test('dub: kartu tenggat tampil di dasbor pengaju pemilik proposal uji', function () {
    [$pengaju] = dubSiapkanMaster();
    Artisan::call('ehibah:data-uji-bukti');

    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertSee('TENGGAT LAPORAN TERDEKAT')
        ->assertSee(DataUjiBuktiManual::JUDUL_TENGGAT);
});

test('dub: --hapus membersihkan data uji', function () {
    dubSiapkanMaster();
    Artisan::call('ehibah:data-uji-bukti');

    expect(Artisan::call('ehibah:data-uji-bukti', ['--hapus' => true]))->toBe(0)
        ->and(Proposal::count())->toBe(0);
});
