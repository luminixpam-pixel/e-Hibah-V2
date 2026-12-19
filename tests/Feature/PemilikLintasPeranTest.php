<?php

// Temuan uji manual #18 (3 Des 2026): proposal yang pemiliknya
// ber-peran reviewer tidak bisa diurus laporannya pasca-persetujuan —
// halaman laporan/logbook/luaran mengunci kepemilikan ke role
// pengaju. Perilaku yang diuji di sini: PEMILIK proposal (peran
// apa pun) bisa mengunggah/mengelola laporan kemajuan, laporan
// akhir, logbook, dan luaran untuk proposalnya sendiri; reviewer
// yang bukan pemilik tetap melihat tabel proposal yang direview-nya
// dan tetap 403 di halaman yang bukan haknya.
// Helper berprefix pl* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Logbook;
use App\Models\Luaran;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function plUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function plProposal(User $user, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal didanai',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

function plPdf(string $nama = 'laporan.pdf'): UploadedFile
{
    return UploadedFile::fake()->create($nama, 100, 'application/pdf');
}

function plSimpanKemajuan(Proposal $proposal): void
{
    Storage::disk('public')->put('laporan_kemajuan/kemajuan.pdf', 'isi laporan kemajuan');
    $proposal->update(['file_laporan' => 'laporan_kemajuan/kemajuan.pdf']);
}

function plSimpanAkhir(Proposal $proposal): void
{
    Storage::disk('public')->put('laporan_akhir/akhir.pdf', 'isi laporan akhir');
    $proposal->update(['file_laporan_akhir' => 'laporan_akhir/akhir.pdf']);
}

/*
 |----------------------------------------------------------------------
 | Laporan kemajuan — pemilik ber-peran reviewer
 |----------------------------------------------------------------------
 */

test('pl: reviewer pemilik bisa mengunggah laporan kemajuan untuk proposalnya sendiri', function () {
    Storage::fake('public');
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);

    $response = $this->actingAs($reviewer)->post(route('laporan.kemajuan.store'), [
        'keterangan' => 'Pengumpulan data lapangan telah selesai.',
        'proposal_id' => $proposal->id,
        'file' => plPdf(),
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($proposal->fresh()->file_laporan)->not->toBeNull();
});

test('pl: reviewer pemilik melihat proposalnya di tabel laporan kemajuan dan form unggah tampil', function () {
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);

    $this->actingAs($reviewer)->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertSee('Proposal milik reviewer')
        ->assertSee('Submit Laporan kemajuan');
});

test('pl: reviewer yang hanya me-review tetap melihat tabelnya tapi tidak melihat form unggah kemajuan', function () {
    $pemilik = plUser('pengaju');
    $proposal = plProposal($pemilik, ['judul' => 'Proposal yang direview']);
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Penilai']);
    $proposal->reviewers()->attach($reviewer->id);

    $this->actingAs($reviewer)->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertSee('Proposal yang direview')
        ->assertDontSee('Submit Laporan kemajuan');
});

/*
 |----------------------------------------------------------------------
 | Laporan akhir — pemilik ber-peran reviewer
 |----------------------------------------------------------------------
 */

test('pl: reviewer pemilik bisa mengunggah laporan akhir untuk proposalnya sendiri', function () {
    Storage::fake('public');
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);
    plSimpanKemajuan($proposal);

    $response = $this->actingAs($reviewer)->post(route('laporan.akhir.store'), [
        'proposal_id' => $proposal->id,
        'file' => plPdf(),
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($proposal->fresh()->file_laporan_akhir)->not->toBeNull();
});

test('pl: reviewer pemilik melihat proposalnya di tabel laporan akhir dan form unggah tampil', function () {
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);

    $this->actingAs($reviewer)->get(route('laporan.akhir.index'))
        ->assertOk()
        ->assertSee('Proposal milik reviewer')
        ->assertSee('Submit Laporan Akhir');
});

test('pl: reviewer pemilik bisa mengunduh laporan akhir proposalnya; reviewer lain yang tidak di-plot tetap 403', function () {
    Storage::fake('public');
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);
    plSimpanAkhir($proposal);

    $this->actingAs($reviewer)->get(route('laporan.akhir.download', $proposal->id))->assertOk();

    $this->actingAs(plUser('reviewer', ['name' => 'Reviewer Lain']))
        ->get(route('laporan.akhir.download', $proposal->id))->assertForbidden();
});

/*
 |----------------------------------------------------------------------
 | Logbook — pemilik ber-peran reviewer
 |----------------------------------------------------------------------
 */

test('pl: reviewer pemilik bisa membuka logbook dan menambah entri untuk proposalnya sendiri', function () {
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);

    $this->actingAs($reviewer)->get(route('logbook.index'))
        ->assertOk()
        ->assertSee('Proposal milik reviewer');

    $this->actingAs($reviewer)->get(route('logbook.show', $proposal))->assertOk();

    $response = $this->actingAs($reviewer)->post(route('logbook.store', $proposal), [
        'file_bukti' => \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        'tanggal' => now()->toDateString(),
        'uraian_kegiatan' => 'Kegiatan lapangan.',
    ]);
    $response->assertRedirect();

    $this->assertDatabaseHas('logbooks', [
        'proposal_id' => $proposal->id,
        'uraian_kegiatan' => 'Kegiatan lapangan.',
    ]);
});

test('pl: reviewer tanpa proposal milik tetap 403 di logbook', function () {
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Tanpa Proposal']);

    $this->actingAs($reviewer)->get(route('logbook.index'))->assertForbidden();
});

/*
 |----------------------------------------------------------------------
 | Luaran — pemilik ber-peran reviewer
 |----------------------------------------------------------------------
 */

test('pl: reviewer pemilik bisa membuka luaran dan menambah luaran untuk proposalnya sendiri', function () {
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Pemilik']);
    $proposal = plProposal($reviewer, ['judul' => 'Proposal milik reviewer']);

    $this->actingAs($reviewer)->get(route('luaran.index'))
        ->assertOk()
        ->assertSee('Proposal milik reviewer');

    $this->actingAs($reviewer)->get(route('luaran.show', $proposal))->assertOk();

    $response = $this->actingAs($reviewer)->post(route('luaran.store', $proposal), [
        'jenis' => 'Jurnal',
        'judul' => 'Artikel pemilik.',
        'status' => 'Draft',
    ]);
    $response->assertRedirect();

    $this->assertDatabaseHas('luarans', [
        'proposal_id' => $proposal->id,
        'judul' => 'Artikel pemilik.',
    ]);
});

test('pl: reviewer tanpa proposal milik tetap 403 di luaran', function () {
    $reviewer = plUser('reviewer', ['name' => 'Reviewer Tanpa Proposal']);

    $this->actingAs($reviewer)->get(route('luaran.index'))->assertForbidden();
});

/*
 |----------------------------------------------------------------------
 | Perilaku lama tetap terjaga (pengaju)
 |----------------------------------------------------------------------
 */

test('pl: pengaju tetap melihat proposal miliknya dan form unggah kemajuan (perilaku lama)', function () {
    $pengaju = plUser('pengaju', ['name' => 'Pengaju Pemilik']);
    $proposal = plProposal($pengaju, ['judul' => 'Proposal milik pengaju']);

    $this->actingAs($pengaju)->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertSee('Proposal milik pengaju')
        ->assertSee('Submit Laporan kemajuan');

    $this->actingAs($pengaju)->get(route('logbook.index'))
        ->assertOk()
        ->assertSee('Proposal milik pengaju');
});
