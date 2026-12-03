<?php

// Perbaikan Temuan 3 uji manual regresi #10 (29 Nov 2026, MINOR).
//
// Sebagai lppm, formulir unggah di /laporan-kemajuan dan
// /laporan-akhir menampilkan dropdown kosong — di /laporan-kemajuan
// disertai pesan "Belum ada proposal yang disetujui pendanaannya."
// — padahal ada proposal berstatus Disetujui. Penyebab: dropdown
// difilter per pemilik (pengaju), sementara form unggah ditampilkan
// untuk semua peran non-admin, termasuk peran yang memang tidak
// mengunggah laporan sama sekali (lppm, verifikator, dekan,
// reviewer; canUpload hanya pemilik/anggota Diterima; admin hanya
// mengunggah laporan akhir, bukan kemajuan).
//
// Perbaikan: form unggah hanya tampil untuk peran yang memang bisa
// mengunggah — pengaju di /laporan-kemajuan, pengaju (+ admin lewat
// formnya sendiri) di /laporan-akhir. Peran lain tetap memantau
// lewat tabel. Logika filter dropdown pengaju TIDAK diubah.
// Helper berprefix u10t3 agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function u10t3User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u10t3Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function u10t3Proposal(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal didanai uji Temuan 3',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => u10t3Fakultas()->id,
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 5000000,
    ], $attrs));
}

test('u10t3: lppm tidak melihat form unggah maupun pesan menyesatkan di /laporan-kemajuan walau ada proposal Disetujui', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    u10t3Proposal($pengaju);

    $response = $this->actingAs(u10t3User('lppm'))->get(route('laporan.kemajuan.index'));

    $response->assertOk();
    // Tabel pemantauan tetap tampil.
    $response->assertSee('Data Laporan Kemajuan');
    // Form unggah (dan pesan empty state-nya) tidak tampil sama sekali.
    $response->assertDontSee('Submit Laporan kemajuan');
    $response->assertDontSee('Pilih Judul Proposal');
    $response->assertDontSee('Belum ada proposal yang disetujui pendanaannya.');
});

test('u10t3: peran pemantau lain tidak melihat pesan menyesatkan di /laporan-kemajuan', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    u10t3Proposal($pengaju);

    foreach (['verifikator', 'dekan', 'reviewer', 'kepala_lppm', 'admin'] as $role) {
        $response = $this->actingAs(u10t3User($role))->get(route('laporan.kemajuan.index'));

        $response->assertOk();
        $response->assertDontSee('Submit Laporan kemajuan');
        $response->assertDontSee('Belum ada proposal yang disetujui pendanaannya.');
    }
});

test('u10t3: lppm tidak melihat form unggah di /laporan-akhir walau ada proposal Disetujui', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    u10t3Proposal($pengaju);

    $response = $this->actingAs(u10t3User('lppm'))->get(route('laporan.akhir.index'));

    $response->assertOk();
    // Tabel pemantauan tetap tampil.
    $response->assertSee('Data Arsip Laporan Akhir');
    // Form unggah pengaju tidak tampil (sebelumnya tampil dengan
    // dropdown kosong); form admin memang hanya untuk admin.
    $response->assertDontSee('Submit Laporan Akhir');
    $response->assertDontSee('Pilih Judul Proposal');
    $response->assertDontSee('Unggah Laporan Akhir (atas nama pengaju)');
});

test('u10t3: pengaju tanpa proposal Disetujui tetap melihat empty state yang jujur di /laporan-kemajuan', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    // Proposal baru lolos review tapi pendanaan belum diputuskan:
    // bukan miliknya yang Disetujui, jadi pesan tetap benar.
    $proposal = u10t3Proposal($pengaju, [
        'judul' => 'Proposal baru lolos review',
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
    ]);

    $response = $this->actingAs($pengaju)->get(route('laporan.kemajuan.index'));

    $response->assertOk();
    $response->assertSee('Submit Laporan kemajuan');
    $response->assertSee('Belum ada proposal yang disetujui pendanaannya.');
    $response->assertDontSee('<option value="'.$proposal->id.'"', false);
});

test('u10t3: pengaju dengan proposal Disetujui melihatnya di dropdown /laporan-kemajuan', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    $proposal = u10t3Proposal($pengaju);

    $response = $this->actingAs($pengaju)->get(route('laporan.kemajuan.index'));

    $response->assertOk();
    $response->assertSee('Submit Laporan kemajuan');
    $response->assertSee('<option value="'.$proposal->id.'"', false);
    $response->assertDontSee('Belum ada proposal yang disetujui pendanaannya.');
});

test('u10t3: pengaju dengan proposal Disetujui melihatnya di dropdown /laporan-akhir', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    $proposal = u10t3Proposal($pengaju);

    $response = $this->actingAs($pengaju)->get(route('laporan.akhir.index'));

    $response->assertOk();
    $response->assertSee('Submit Laporan Akhir');
    $response->assertSee('<option value="'.$proposal->id.'"', false);
});

test('u10t3: pengaju tanpa proposal Disetujui tetap melihat empty state yang jujur di /laporan-akhir', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    // Proposal baru lolos review tapi pendanaan belum diputuskan:
    // bukan miliknya yang Disetujui, jadi pesan tetap benar.
    // (Regresi 72e17cf: form disembunyikan bila $myProposals kosong,
    // padahal pesan empty state hidup di dalam form — selaras dengan
    // perbaikan yang sama di /laporan-kemajuan.)
    $proposal = u10t3Proposal($pengaju, [
        'judul' => 'Proposal baru lolos review',
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
    ]);

    $response = $this->actingAs($pengaju)->get(route('laporan.akhir.index'));

    $response->assertOk();
    $response->assertSee('Submit Laporan Akhir');
    $response->assertSee('Belum ada proposal yang disetujui pendanaannya.');
    $response->assertDontSee('<option value="'.$proposal->id.'"', false);
});

test('u10t3: admin tetap melihat form unggah atas nama pengaju di /laporan-akhir', function () {
    $pengaju = u10t3User('pengaju', ['name' => 'Dr. Andi']);
    $proposal = u10t3Proposal($pengaju);

    $response = $this->actingAs(u10t3User('admin'))->get(route('laporan.akhir.index'));

    $response->assertOk();
    $response->assertSee('Unggah Laporan Akhir (atas nama pengaju)');
    $response->assertSee('<option value="'.$proposal->id.'"', false);
    // Admin tidak mengunggah laporan kemajuan: tidak ada form
    // kemajuan untuk admin (perilaku lama yang dipertahankan).
    $response = $this->actingAs(u10t3User('admin'))->get(route('laporan.kemajuan.index'));
    $response->assertOk();
    $response->assertDontSee('Submit Laporan kemajuan');
});
