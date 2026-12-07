<?php

// Tiga temuan kecil (1 Des 2026): search /laporan-akhir yang
// diabaikan controller, kolom Aksi /proposal-sedang-direview yang
// hanya menampilkan teks "Admin" yang tidak bisa diklik, dan
// wording rubrik tidak tersedia yang menyuruh seeder padahal rubrik
// bisa saja hanya dinonaktifkan. Helper berprefix tk* agar tidak
// bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Rubrik;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RubrikSeeder)->run();
});

function tkUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function tkSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function tkProposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji temuan kecil',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(5),
        'biaya' => 1000000,
    ], $attrs));
}

// --- (a) Search /laporan-akhir ---

test('tk: search laporan akhir memfilter berdasarkan judul', function () {
    $admin = tkUser('admin');
    $pengaju = tkUser('pengaju');
    $skema = tkSkema();
    tkProposal($pengaju, $skema, ['judul' => 'Pengaruh Kopi Terhadap Konsentrasi']);
    tkProposal($pengaju, $skema, ['judul' => 'Sistem Informasi Laboratorium']);

    // Tanpa search, keduanya tampil.
    $this->actingAs($admin)->get(route('laporan.akhir.index'))
        ->assertOk()
        ->assertSee('Pengaruh Kopi Terhadap Konsentrasi')
        ->assertSee('Sistem Informasi Laboratorium');

    // Dengan search, hanya yang cocok yang tampil.
    $this->actingAs($admin)->get(route('laporan.akhir.index', ['search' => 'Kopi']))
        ->assertOk()
        ->assertSee('Pengaruh Kopi Terhadap Konsentrasi')
        ->assertDontSee('Sistem Informasi Laboratorium');
});

test('tk: search laporan akhir memfilter berdasarkan nomor pengajuan', function () {
    $admin = tkUser('admin');
    $pengaju = tkUser('pengaju');
    $skema = tkSkema();
    $cocok = tkProposal($pengaju, $skema, ['judul' => 'Proposal Nomor Empat Dua']);
    $cocok->no_pengajuan = 'EH-2026-0042';
    $cocok->save();
    $lain = tkProposal($pengaju, $skema, ['judul' => 'Proposal Nomor Lain']);
    $lain->no_pengajuan = 'EH-2026-0099';
    $lain->save();

    $this->actingAs($admin)->get(route('laporan.akhir.index', ['search' => '0042']))
        ->assertOk()
        ->assertSee('Proposal Nomor Empat Dua')
        ->assertDontSee('Proposal Nomor Lain');
});

test('tk: search laporan akhir memfilter berdasarkan nama pengusul', function () {
    $admin = tkUser('admin');
    $budi = tkUser('pengaju', ['name' => 'Budi Santoso']);
    $siti = tkUser('pengaju', ['name' => 'Siti Aminah']);
    $skema = tkSkema();
    tkProposal($budi, $skema, ['judul' => 'Proposal Milik Budi']);
    tkProposal($siti, $skema, ['judul' => 'Proposal Milik Siti']);

    $this->actingAs($admin)->get(route('laporan.akhir.index', ['search' => 'Santoso']))
        ->assertOk()
        ->assertSee('Proposal Milik Budi')
        ->assertDontSee('Proposal Milik Siti');
});

// --- (b) Kolom Aksi /proposal-sedang-direview ---

test('tk: kolom aksi sedang-direview untuk lppm menaut ke antrean', function () {
    $lppm = tkUser('lppm');
    $reviewer = tkUser('reviewer');
    $proposal = tkProposal(tkUser('pengaju'), tkSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($lppm)->get(route('monitoring.proposalSedangDireview'));

    $response->assertOk();
    $response->assertSee('Ubah Reviewer');
    $response->assertSee('#proposal-'.$proposal->id);
    $response->assertDontSee('<span class="badge bg-light text-dark border">Admin</span>', false);
});

test('tk: kolom aksi sedang-direview untuk verifikator hanya tautan lihat antrean', function () {
    $verifikator = tkUser('verifikator');
    $reviewer = tkUser('reviewer');
    $proposal = tkProposal(tkUser('pengaju'), tkSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($verifikator)->get(route('monitoring.proposalSedangDireview'));

    $response->assertOk();
    $response->assertSee('Lihat Antrean');
    $response->assertDontSee('Ubah Reviewer');
});

// --- (c) Wording rubrik tidak tersedia ---

test('tk: pesan rubrik belum ada saat tidak ada rubrik untuk kategori', function () {
    $reviewer = tkUser('reviewer');
    // Kategori 'Kompetisi' tidak punya baris rubrik sendiri (seeder
    // hanya membuat penelitian/khusus/pkm) — fallback-nya rubrik
    // penelitian; nonaktifkan itu agar untukProposal() null dan
    // pesannya harus "belum tersedia", bukan "dinonaktifkan".
    $proposal = tkProposal(tkUser('pengaju'), tkSkema(['kategori' => 'Kompetisi']));
    $proposal->reviewers()->sync([$reviewer->id]);

    $penelitian = Rubrik::where('track', 'penelitian')->firstOrFail();
    $penelitian->update(['aktif' => false]);
    expect(Rubrik::untukProposal($proposal))->toBeNull();

    $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id))
        ->assertRedirect(route('dashboard.reviewer'))
        ->assertSessionHas('error', 'Rubrik penilaian untuk proposal ini belum tersedia. Minta admin memeriksa data rubrik (menu Rubrik Penilaian).');
});
