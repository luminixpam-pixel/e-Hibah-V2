<?php

// Jawab undangan keanggotaan (T3 uji manual #13, 30 Nov 2026): tombol
// Setuju/Tolak di /anggota/undangan tidak merespons sama sekali.
// Penyebab di sisi view: form Tolak memakai data-ehibah-confirm sehingga
// submit-nya ditahan handler global layouts/app.blade.php dan hanya
// terkirim bila promise modal window.ehibahConfirm resolve — bila rantai
// modal itu gagal, klik mati total tanpa pesan. Perbaikan: kedua form
// menjadi POST polos (tanpa dependensi JS), simetris seperti Setuju.
// Test ini mengunci alur server-nya (transisi status via POST konfirmasi)
// yang sebelumnya belum tercakup: AnggotaLintasPeranTest hanya menguji
// status yang SUDAH Diterima/Ditolak, bukan transisi Menunggu -> dijawab.
// Helper berprefix und* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function undUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function undSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function undProposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji jawab undangan',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
        'biaya' => 1000000,
    ], $attrs));
}

function undUndangAnggota(Proposal $proposal, User $anggota, string $status = 'Menunggu'): ProposalMember
{
    return ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $anggota->id,
        'peran' => 'Anggota',
        'status_konfirmasi' => $status,
    ]);
}

test('und: anggota Menunggu menjawab Setuju → Diterima, proposal tampil di dashboard dan detail terbuka', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $proposal = undProposal($ketua, undSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);
    $member = undUndangAnggota($proposal, $anggota, 'Menunggu');

    $response = $this->actingAs($anggota)->post(route('anggota.konfirmasi', $member->id), [
        'aksi' => 'setuju',
    ]);

    $response->assertRedirect(route('anggota.undangan'));
    $response->assertSessionHas('success', 'Terima kasih! Anda tercatat sebagai anggota tim proposal ini.');

    $this->assertDatabaseHas('proposal_members', [
        'id' => $member->id,
        'status_konfirmasi' => 'Diterima',
    ]);

    // Ketua pengusul diberi tahu lewat notifikasi.
    $this->assertDatabaseHas('notifications', [
        'user_id' => $ketua->id,
        'title' => 'Jawaban Undangan Anggota Tim',
    ]);

    // Proposal kini muncul di "Proposal yang Saya Ikuti" dan detail read-only terbuka.
    $this->actingAs($anggota)->get(route('dashboard.reviewer'))
        ->assertOk()
        ->assertSee('Proposal yang Saya Ikuti')
        ->assertSee('Proposal yang Diikuti Sinta');

    $this->actingAs($anggota)->get(route('anggota.proposal.show', $proposal->id))
        ->assertOk()
        ->assertSee('Proposal yang Diikuti Sinta');
});

test('und: anggota Menunggu menjawab Tolak → Ditolak, detail 403, tidak tampil di dashboard', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $proposal = undProposal($ketua, undSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);
    $member = undUndangAnggota($proposal, $anggota, 'Menunggu');

    $response = $this->actingAs($anggota)->post(route('anggota.konfirmasi', $member->id), [
        'aksi' => 'tolak',
    ]);

    $response->assertRedirect(route('anggota.undangan'));
    $response->assertSessionHas('success', 'Undangan ditolak. Ketua pengusul telah diberi tahu.');

    $this->assertDatabaseHas('proposal_members', [
        'id' => $member->id,
        'status_konfirmasi' => 'Ditolak',
    ]);

    $this->actingAs($anggota)->get(route('anggota.proposal.show', $proposal->id))->assertForbidden();

    $this->actingAs($anggota)->get(route('dashboard.reviewer'))
        ->assertOk()
        ->assertDontSee('Proposal yang Diikuti Sinta');
});

test('und: orang lain tidak bisa menjawab undangan orang lain → 403 dan status tetap Menunggu', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $orangLain = undUser('reviewer', ['name' => 'Dewi']);
    $proposal = undProposal($ketua, undSkema());
    $member = undUndangAnggota($proposal, $anggota, 'Menunggu');

    $this->actingAs($orangLain)->post(route('anggota.konfirmasi', $member->id), [
        'aksi' => 'setuju',
    ])->assertForbidden();

    $this->assertDatabaseHas('proposal_members', [
        'id' => $member->id,
        'status_konfirmasi' => 'Menunggu',
    ]);
});

test('und: undangan yang sudah dijawab tidak bisa dijawab ulang', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $proposal = undProposal($ketua, undSkema());
    $member = undUndangAnggota($proposal, $anggota, 'Diterima');

    $response = $this->actingAs($anggota)->post(route('anggota.konfirmasi', $member->id), [
        'aksi' => 'tolak',
    ]);

    $response->assertRedirect(route('anggota.undangan'));
    $response->assertSessionHas('error', 'Undangan ini sudah Anda jawab sebelumnya.');

    $this->assertDatabaseHas('proposal_members', [
        'id' => $member->id,
        'status_konfirmasi' => 'Diterima',
    ]);
});

test('und: undangan proposal yang sudah diputuskan tidak bisa dijawab', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $proposal = undProposal($ketua, undSkema(), ['status' => 'Disetujui']);
    $member = undUndangAnggota($proposal, $anggota, 'Menunggu');

    $response = $this->actingAs($anggota)->post(route('anggota.konfirmasi', $member->id), [
        'aksi' => 'setuju',
    ]);

    $response->assertRedirect(route('anggota.undangan'));
    $response->assertSessionHas('error', 'Undangan ini sudah tidak berlaku karena proposal sudah diputuskan (status: Disetujui).');

    $this->assertDatabaseHas('proposal_members', [
        'id' => $member->id,
        'status_konfirmasi' => 'Menunggu',
    ]);
});

test('und: aksi di luar setuju/tolak ditolak validasi dan status tetap Menunggu', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $proposal = undProposal($ketua, undSkema());
    $member = undUndangAnggota($proposal, $anggota, 'Menunggu');

    $this->actingAs($anggota)->post(route('anggota.konfirmasi', $member->id), [
        'aksi' => 'mungkin',
    ])->assertSessionHasErrors('aksi');

    $this->assertDatabaseHas('proposal_members', [
        'id' => $member->id,
        'status_konfirmasi' => 'Menunggu',
    ]);
});

test('und: halaman undangan menampilkan undangan Menunggu beserta kedua tombol ke route konfirmasi', function () {
    $ketua = undUser('pengaju', ['name' => 'Dr. Andi']);
    $anggota = undUser('reviewer', ['name' => 'Sinta']);
    $proposal = undProposal($ketua, undSkema(), ['judul' => 'Proposal yang Diikuti Sinta']);
    $member = undUndangAnggota($proposal, $anggota, 'Menunggu');

    $this->actingAs($anggota)->get(route('anggota.undangan'))
        ->assertOk()
        ->assertSee('Menunggu Jawaban (1)')
        ->assertSee('Proposal yang Diikuti Sinta')
        ->assertSee('Setuju')
        ->assertSee('Tolak')
        ->assertSee(route('anggota.konfirmasi', $member->id));
});
