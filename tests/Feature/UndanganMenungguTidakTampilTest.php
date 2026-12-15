<?php

use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('undanganMenunggu: proposal tidak tampil di daftar penerima sebelum undangan diterima', function () {
    $ketua = User::factory()->create(['role' => 'pengaju', 'username' => 'ketua-undangan']);
    $anggota = User::factory()->create(['role' => 'pengaju', 'username' => 'anggota-undangan']);

    $proposal = Proposal::create([
        'judul' => 'Proposal Undangan Menunggu',
        'nama_ketua' => $ketua->name,
        'status' => 'Draft',
        'user_id' => $ketua->id,
        'biaya' => 0,
    ]);

    $member = ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $anggota->id,
        'status_konfirmasi' => 'Menunggu',
    ]);

    // Masih Menunggu: tidak tampil di Daftar Proposal penerima.
    $this->actingAs($anggota)->get(route('proposal.index'))
        ->assertOk()
        ->assertDontSee('Proposal Undangan Menunggu');

    // Setelah diterima: tampil.
    $member->update(['status_konfirmasi' => 'Diterima']);
    $this->actingAs($anggota)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee('Proposal Undangan Menunggu');
});
