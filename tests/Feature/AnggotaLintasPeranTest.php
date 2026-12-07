<?php

// Anggota tim lintas peran (T3 uji manual regresi #12): keanggotaan
// dicek lewat proposal_members, bukan lewat role — anggota tim
// ber-role reviewer (dan peran lain) melihat "Proposal yang Saya
// Ikuti" di dashboardnya sendiri dan di /proposal, serta bisa membuka
// detail read-only. Aturan 403 ProposalMemberController@show tidak
// berubah: Ditolak/bukan anggota tetap 403. Helper berprefix al*
// agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function alUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function alSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function alProposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji lintas peran',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
        'biaya' => 1000000,
    ], $attrs));
}

function alUndangAnggota(Proposal $proposal, User $anggota, string $status = 'Diterima'): ProposalMember
{
    return ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $anggota->id,
        'peran' => 'Anggota',
        'status_konfirmasi' => $status,
    ]);
}

test('al: anggota Diterima ber-role reviewer melihat Proposal yang Saya Ikuti di dashboard reviewer', function () {
    $ketua = alUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = alUser('reviewer', ['name' => 'Sinta']);
    $proposal = alProposal($ketua, alSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);
    alUndangAnggota($proposal, $anggota, 'Diterima');

    $response = $this->actingAs($anggota)->get(route('dashboard.reviewer'));

    $response->assertOk();
    $response->assertSee('Proposal yang Saya Ikuti');
    $response->assertSee('Proposal yang Diikuti Sinta');
    $response->assertSee('Diterima');
});

test('al: anggota Diterima ber-role reviewer bisa membuka detail read-only dan melihat proposal di daftar /proposal', function () {
    $ketua = alUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = alUser('reviewer', ['name' => 'Sinta']);
    $proposal = alProposal($ketua, alSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);
    alUndangAnggota($proposal, $anggota, 'Diterima');

    $this->actingAs($anggota)->get(route('anggota.proposal.show', $proposal->id))
        ->assertOk()
        ->assertSee('Proposal yang Diikuti Sinta');

    $this->actingAs($anggota)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee('Proposal yang Diikuti Sinta');
});

test('al: anggota Ditolak ber-role reviewer tidak melihat proposal di dashboard dan 403 di detail', function () {
    $ketua = alUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = alUser('reviewer', ['name' => 'Sinta']);
    $proposal = alProposal($ketua, alSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);
    alUndangAnggota($proposal, $anggota, 'Ditolak');

    $this->actingAs($anggota)->get(route('dashboard.reviewer'))
        ->assertOk()
        ->assertDontSee('Proposal yang Diikuti Sinta');

    $this->actingAs($anggota)->get(route('anggota.proposal.show', $proposal->id))->assertForbidden();

    $this->actingAs($anggota)->get(route('proposal.index'))
        ->assertOk()
        ->assertDontSee('Proposal yang Diikuti Sinta');
});

test('al: bukan anggota ber-role reviewer 403 di detail dan tidak melihat proposal di /proposal', function () {
    $ketua = alUser('pengaju', ['name' => 'Dr. Andi']);
    $orangLain = alUser('reviewer', ['name' => 'Dewi']);
    $proposal = alProposal($ketua, alSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);

    $this->actingAs($orangLain)->get(route('anggota.proposal.show', $proposal->id))->assertForbidden();

    $this->actingAs($orangLain)->get(route('proposal.index'))
        ->assertOk()
        ->assertDontSee('Proposal yang Diikuti Sinta');
});

test('al: reviewer yang ditugaskan (bukan anggota) tetap melihat proposal di /proposal', function () {
    $ketua = alUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = alUser('reviewer', ['name' => 'Sinta']);
    $proposal = alProposal($ketua, alSkema(), ['judul' => 'Proposal yang Ditugaskan ke Sinta']);
    $proposal->reviewers()->sync([$reviewer->id]);

    $this->actingAs($reviewer)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee('Proposal yang Ditugaskan ke Sinta');
});
