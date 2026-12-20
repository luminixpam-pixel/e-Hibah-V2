<?php

// Perbaikan temuan F6, F8, F9 uji manual 29 Nov 2026 (uji #8).
//
// F6 — Dropdown TIDAK berubah lewat select/Enter:
//   (a) Keputusan pendanaan /proposal-selesai dan (b) verifikasi
//   /proposal/{id}/tinjau SUDAH memakai <select> native (bukan
//   dropdown Bootstrap + input hidden seperti yang diganti D2 di
//   plotting). Blade tinjau bahkan tidak punya JS sama sekali yang
//   bisa mencegat select itu. Nilai yang tidak pernah berubah di
//   tab lama lalu berhasil di tab baru yang segar adalah pola F14
//   (klik/isian tidak merespons di percobaan pertama, diduga
//   overlay/backdrop tak terlihat tertinggal — ditangani worker
//   lain di layout). TIDAK ADA perubahan blade untuk F6; test di
//   sini mengunci bahwa kedua dropdown tetap <select> native agar
//   regresi ke dropdown custom tertangkap.
// F8 — Tautan "Versi 1" riwayat versi laporan kemajuan tidak
//   merespons: sebelumnya hanya ada route unduh
//   (laporan.versi.download), TIDAK ADA endpoint preview untuk
//   berkas versi lama, sehingga tautan itu tidak pernah bisa
//   menampilkan versi lama di modal preview bersama. Perbaikan:
//   LaporanKemajuanController@previewVersi + route
//   laporan.versi.preview + tautan "Versi N" di
//   reviewer/laporan-kemajuan.blade.php kini tombol preview
//   bersama (data-preview-url / data-previewable /
//   data-download-url, unduhan tetap lewat footer modal).
// F9 — Tombol "Preview Proposal" di /proposal/{id}/tinjau tidak
//   membuka apa-apa: tombol itu SUDAH terhubung ke modal preview
//   bersama dengan dokumen proposal yang benar
//   (data-preview-url = route proposal.preview, data-download-url
//   = route proposal.download, pola yang sama persis dengan tombol
//   preview laporan yang berfungsi di /laporan-kemajuan; route +
//   ProposalController@preview ada dan otorisasinya sama dengan
//   tinjau/download). Dua klik yang mati di tab lama adalah pola
//   F14 yang sama dengan F6(b) di halaman/tab yang sama. TIDAK ADA
//   perubahan blade untuk F9; test di sini mengunci wiring tombol
//   dan endpoint preview-nya.
// Helper berprefix f689 agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\LaporanVersiBerkas;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function f689User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f689Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function f689Proposal(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji F6/F8/F9',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => f689Fakultas()->id,
        'status' => 'Dikirim',
        'biaya' => 1000000,
    ], $attrs));
}

/** Unggah laporan kemajuan v1 lalu v2 sehingga v1 terarsip sebagai versi 1. */
function f689UnggahDuaVersi(User $pengaju, Proposal $proposal): LaporanVersiBerkas
{
    test()->actingAs($pengaju)->post(route('laporan.kemajuan.store'), [
        'keterangan' => 'Pengumpulan data lapangan telah selesai.',
        'proposal_id' => $proposal->id,
        'file' => UploadedFile::fake()->create('kemajuan.pdf', 100, 'application/pdf'),
    ])->assertRedirect();

    test()->actingAs($pengaju)->post(route('laporan.kemajuan.store'), [
        'keterangan' => 'Pengumpulan data lapangan telah selesai.',
        'proposal_id' => $proposal->id,
        'file' => UploadedFile::fake()->create('kemajuan-v2.pdf', 100, 'application/pdf'),
    ])->assertRedirect();

    return LaporanVersiBerkas::where('proposal_id', $proposal->id)
        ->where('jenis', 'kemajuan')
        ->firstOrFail();
}

// --- F6: kedua dropdown tetap <select> native ---

test('f6: keputusan pendanaan di proposal-selesai memakai select native', function () {
    $admin = f689User('admin', ['name' => 'Admin Uji']);
    $pengaju = f689User('pengaju', ['name' => 'Dr. Andi']);
    f689Proposal($pengaju, ['judul' => 'Proposal review selesai F6', 'status' => 'Review Selesai']);

    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));

    $response->assertOk();
    $response->assertSee('<select name="status_pendanaan"', false);
    $response->assertSee('keputusan-select', false);
    $response->assertSee('Disetujui');
});

test('f6: verifikasi fakultas di tinjau-proposal memakai select native', function () {
    $pengaju = f689User('pengaju', ['name' => 'Dr. Andi']);
    $dekan = f689User('dekan', ['name' => 'Dekan Uji', 'fakultas_id' => f689Fakultas()->id]);
    $proposal = f689Proposal($pengaju, ['judul' => 'Proposal dikirim F6', 'status' => 'Dikirim']);

    $response = $this->actingAs($dekan)->get(route('proposal.tinjau', $proposal->id));

    $response->assertOk();
    $response->assertSee('<select name="hasil"', false);
    $response->assertSee('Lolos Verifikasi Fakultas');
    $response->assertSee('pernyataan_tanggung_jawab');
});

// --- F8: preview berkas versi lama ---

test('f8: preview versi lama pdf menampilkan berkas inline bagi pemilik', function () {
    Storage::fake('public');
    $pengaju = f689User('pengaju');
    $proposal = f689Proposal($pengaju, ['status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);
    $versi = f689UnggahDuaVersi($pengaju, $proposal);

    expect($versi->nomor_versi)->toBe(1);

    $response = $this->actingAs($pengaju)->get(route('laporan.versi.preview', $versi));

    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain('inline');
});

test('f8: preview versi lama docx tampil inline sebagai pratinjau dokumen', function () {
    Storage::fake('public');
    $pengaju = f689User('pengaju');
    $proposal = f689Proposal($pengaju, ['status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);
    Storage::disk('public')->put('laporan_kemajuan/lama.docx', 'isi docx lama');
    $versi = LaporanVersiBerkas::create([
        'proposal_id' => $proposal->id,
        'jenis' => 'kemajuan',
        'file_path' => 'laporan_kemajuan/lama.docx',
        'nomor_versi' => 1,
        'diunggah_oleh' => $pengaju->id,
    ]);

    $response = $this->actingAs($pengaju)->get(route('laporan.versi.preview', $versi));

    // Sejak 16 Des 2026 DOCX dipratinjau inline (PDF hasil konversi
    // atau HTML cadangan), bukan lagi diarahkan ke unduhan. Berkas
    // uji ini bukan DOCX asli, jadi yang tampil HTML cadangan.
    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain('inline');
});

test('f8: preview versi lama ditolak 403 bagi pengaju lain', function () {
    Storage::fake('public');
    $pengaju = f689User('pengaju');
    $orangLain = f689User('pengaju', ['name' => 'Orang Lain']);
    $proposal = f689Proposal($pengaju, ['status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);
    $versi = f689UnggahDuaVersi($pengaju, $proposal);

    $this->actingAs($orangLain)->get(route('laporan.versi.preview', $versi))->assertForbidden();
});

test('f8: tautan versi di halaman laporan-kemajuan memakai modal preview bersama', function () {
    Storage::fake('public');
    $pengaju = f689User('pengaju');
    $proposal = f689Proposal($pengaju, ['status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);
    $versi = f689UnggahDuaVersi($pengaju, $proposal);

    $response = $this->actingAs($pengaju)->get(route('laporan.kemajuan.index'));

    $response->assertOk();
    $response->assertSee('Versi 1');
    $response->assertSee(route('laporan.versi.preview', $versi), false);
    $response->assertSee(route('laporan.versi.download', $versi), false);
});

// --- F9: tombol preview proposal terhubung ke modal preview bersama ---

test('f9: tombol preview proposal di tinjau memakai modal preview bersama dengan dokumen yang benar', function () {
    $pengaju = f689User('pengaju', ['name' => 'Dr. Andi']);
    $dekan = f689User('dekan', ['name' => 'Dekan Uji', 'fakultas_id' => f689Fakultas()->id]);
    $proposal = f689Proposal($pengaju, [
        'judul' => 'Proposal tinjau F9',
        'status' => 'Dikirim',
        'file_path' => 'proposal/contoh.pdf',
    ]);

    $response = $this->actingAs($dekan)->get(route('proposal.tinjau', $proposal->id));

    $response->assertOk();
    $response->assertSee('Preview Proposal');
    $response->assertSee(route('proposal.preview', $proposal->id), false);
    $response->assertSee(route('proposal.download', $proposal->id), false);
    $response->assertSee('data-preview-url', false);
});

test('f9: endpoint preview proposal menampilkan berkas inline bagi dekan', function () {
    Storage::fake('public');
    $dekan = f689User('dekan', ['name' => 'Dekan Uji', 'fakultas_id' => f689Fakultas()->id]);
    $pengaju = f689User('pengaju', ['name' => 'Dr. Andi']);
    Storage::disk('public')->put('proposal/contoh.pdf', '%PDF-1.4 contoh');
    $proposal = f689Proposal($pengaju, [
        'judul' => 'Proposal preview F9',
        'status' => 'Dikirim',
        'file_path' => 'proposal/contoh.pdf',
    ]);

    $response = $this->actingAs($dekan)->get(route('proposal.preview', $proposal->id));

    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain('inline');
});
