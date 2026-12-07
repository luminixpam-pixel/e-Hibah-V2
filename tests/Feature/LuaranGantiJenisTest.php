<?php

// Temuan uji manual #18 (3 Des 2026): luaran ganti jenis tanpa file
// baru tetap memakai file lama — luaran Jurnal (PDF) diubah jadi
// Video tanpa upload file baru tersimpan dengan file PDF lama tetap
// terlampir. Perilaku yang diuji di sini: perubahan jenis tanpa file
// baru DITOLAK dengan pesan validasi yang meminta file sesuai jenis
// baru; file lama tidak dipertahankan diam-diam dan tidak dihapus
// diam-diam. Perubahan jenis DENGAN file baru yang sesuai, dan ubah
// tanpa ganti jenis, tetap lolos seperti sebelumnya.
// Helper berprefix lg* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Luaran;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function lgUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function lgSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function lgProposalDisetujui(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal disetujui',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

/**
 * Luaran Jurnal Published dengan file PDF tersimpan di storage.
 */
function lgLuaranJurnalPublished(Proposal $proposal): Luaran
{
    Storage::disk('public')->put('luaran/artikel.pdf', 'isi artikel pdf');

    return Luaran::create([
        'proposal_id' => $proposal->id,
        'jenis' => 'Jurnal',
        'judul' => 'Artikel jurnal terbit.',
        'status' => 'Published',
        'file' => 'luaran/artikel.pdf',
    ]);
}

test('lg: ganti jenis Jurnal ke Video tanpa file baru ditolak, jenis dan file lama tidak berubah', function () {
    Storage::fake('public');
    $pengaju = lgUser('pengaju', ['name' => 'Dr. Andi']);
    $proposal = lgProposalDisetujui($pengaju, lgSkema());
    $luaran = lgLuaranJurnalPublished($proposal);

    $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Video',
        'judul' => 'Artikel jurnal terbit.',
        'status' => 'Published',
    ])->assertSessionHasErrors('file');

    // Jenis tetap Jurnal, file PDF lama tetap terlampir (tidak
    // dihapus diam-diam), status tetap Published.
    expect($luaran->fresh()->jenis)->toBe('Jurnal')
        ->and($luaran->fresh()->file)->toBe('luaran/artikel.pdf')
        ->and($luaran->fresh()->status)->toBe('Published');
    Storage::disk('public')->assertExists('luaran/artikel.pdf');
});

test('lg: ganti jenis Jurnal ke Video dengan file mp4 lolos, file lama diganti', function () {
    Storage::fake('public');
    $pengaju = lgUser('pengaju', ['name' => 'Dr. Andi']);
    $proposal = lgProposalDisetujui($pengaju, lgSkema());
    $luaran = lgLuaranJurnalPublished($proposal);

    $response = $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Video',
        'judul' => 'Video diseminasi.',
        'status' => 'Published',
        'file' => UploadedFile::fake()->create('video.mp4', 100, 'video/mp4'),
    ]);

    $response->assertRedirect(route('luaran.show', $proposal));
    expect($luaran->fresh()->jenis)->toBe('Video')
        ->and($luaran->fresh()->file)->not->toBe('luaran/artikel.pdf')
        ->and($luaran->fresh()->file)->not->toBeNull();
    Storage::disk('public')->assertMissing('luaran/artikel.pdf');
});

test('lg: ubah tanpa ganti jenis dan tanpa file baru tetap lolos, file lama dipertahankan', function () {
    Storage::fake('public');
    $pengaju = lgUser('pengaju', ['name' => 'Dr. Andi']);
    $proposal = lgProposalDisetujui($pengaju, lgSkema());
    $luaran = lgLuaranJurnalPublished($proposal);

    $response = $this->actingAs($pengaju)->put(route('luaran.update', $luaran), [
        'jenis' => 'Jurnal',
        'judul' => 'Artikel jurnal terbit (judul diperbaiki).',
        'status' => 'Published',
    ]);

    $response->assertRedirect(route('luaran.show', $proposal));
    expect($luaran->fresh()->jenis)->toBe('Jurnal')
        ->and($luaran->fresh()->file)->toBe('luaran/artikel.pdf')
        ->and($luaran->fresh()->judul)->toBe('Artikel jurnal terbit (judul diperbaiki).');
});
