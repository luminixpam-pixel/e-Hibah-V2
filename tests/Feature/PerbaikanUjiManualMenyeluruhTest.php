<?php

// Perbaikan temuan FAIL uji manual menyeluruh 8 Des 2026 (23 butir):
// - Butir 5 (KEAMANAN): Dekan fakultas lain bisa membuka tinjau
//   proposal fakultas lain (200, harusnya 403) — gate
//   dapatMengaksesProposal() meloloskan SEMUA dekan.
// - Butir 21: tinjau RAB tanpa rincian per item tidak menampilkan
//   catatan "rincian tidak tersimpan" (hanya ada di footnote PDF
//   dokumen gabungan).
// Helper berprefix pum* agar tidak bentrok dengan file test lain.
// Penegakan batas tim Kompetisi sisi server SUDAH tercakup tes
// lama (PerbaikanUjiManual22BatasTimTest, SkemaMaksTimTest) —
// butir 14 hanya memperbaiki cek klien (JS, tidak bisa diuji Pest).

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\RabItem;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pumUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function pumFakultas(string $nama = 'Fakultas Teknologi Informasi'): Fakultas
{
    return Fakultas::create(['nama_fakultas' => $nama]);
}

function pumDekan(Fakultas $fakultas, string $nama = 'Dekan FTI'): User
{
    return pumUser('dekan', ['name' => $nama, 'fakultas_id' => $fakultas->id]);
}

function pumSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 15000000,
        'kuota' => 0,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function pumProposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? pumFakultas();

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji manual menyeluruh',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0001',
    ], $attrs));
}

function pumRabItem(Proposal $proposal, array $attrs = []): RabItem
{
    return RabItem::create(array_merge([
        'proposal_id' => $proposal->id,
        'nama_komponen' => 'Honorarium',
        'satuan' => 'Orang',
        'volume' => 2,
        'harga_satuan' => 500000,
        'jumlah' => 1000000,
    ], $attrs));
}

test('pum: dekan fakultas lain tidak bisa membuka tinjau proposal (403)', function () {
    $pengaju = pumUser('pengaju');
    $skema = pumSkema();
    $fakultasA = pumFakultas('Fakultas Teknologi Informasi');
    $fakultasB = pumFakultas('Fakultas Kedokteran');
    $dekanB = pumDekan($fakultasB, 'Dekan FK');
    $proposal = pumProposal($pengaju, $skema, ['fakultas_prodi' => $fakultasA->id]);

    $this->actingAs($dekanB)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertForbidden();
});

test('pum: dekan fakultas sendiri bisa membuka tinjau proposal (200)', function () {
    $pengaju = pumUser('pengaju');
    $skema = pumSkema();
    $fakultas = pumFakultas();
    $dekan = pumDekan($fakultas);
    $proposal = pumProposal($pengaju, $skema, ['fakultas_prodi' => $fakultas->id]);

    $this->actingAs($dekan)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Proposal uji manual menyeluruh');
});

test('pum: dekan fakultas lain tidak bisa mengunduh dan preview berkas proposal (403)', function () {
    $pengaju = pumUser('pengaju');
    $skema = pumSkema();
    $fakultasA = pumFakultas('Fakultas Teknologi Informasi');
    $fakultasB = pumFakultas('Fakultas Kedokteran');
    $dekanB = pumDekan($fakultasB, 'Dekan FK');
    $proposal = pumProposal($pengaju, $skema, ['fakultas_prodi' => $fakultasA->id]);

    // Cek izin berjalan sebelum cek keberadaan berkas, jadi 403
    // tetap teruji walau file_path tidak ada.
    $this->actingAs($dekanB)
        ->get(route('proposal.download', $proposal->id))
        ->assertForbidden();

    $this->actingAs($dekanB)
        ->get(route('proposal.preview', $proposal->id))
        ->assertForbidden();
});

test('pum: lppm dan admin tetap bisa membuka tinjau proposal mana pun', function () {
    $pengaju = pumUser('pengaju');
    $skema = pumSkema();
    $fakultas = pumFakultas();
    $proposal = pumProposal($pengaju, $skema, ['fakultas_prodi' => $fakultas->id]);

    $this->actingAs(pumUser('lppm'))
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk();

    $this->actingAs(pumUser('admin'))
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk();
});

test('pum: dekan yang menjadi anggota tim proposal fakultas lain tetap bisa membuka tinjau', function () {
    $pengaju = pumUser('pengaju');
    $skema = pumSkema();
    $fakultasA = pumFakultas('Fakultas Teknologi Informasi');
    $fakultasB = pumFakultas('Fakultas Kedokteran');
    $dekanB = pumDekan($fakultasB, 'Dekan FK');
    $proposal = pumProposal($pengaju, $skema, ['fakultas_prodi' => $fakultasA->id]);

    ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $dekanB->id,
        'peran' => 'Anggota',
        'status_konfirmasi' => 'Diterima',
    ]);

    $this->actingAs($dekanB)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk();
});

test('pum: tinjau menampilkan catatan bila item RAB tanpa rincian satuan/volume/harga', function () {
    $pengaju = pumUser('pengaju');
    $proposal = pumProposal($pengaju, pumSkema());
    pumRabItem($proposal, ['satuan' => null, 'volume' => null, 'harga_satuan' => null]);

    $this->actingAs(pumUser('admin'))
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee("Item tanpa rincian satuan / volume / harga satuan menampilkan '-' pada kolom tersebut dan memakai jumlah tersimpan sebagai totalnya.", false);
});

test('pum: tinjau menampilkan catatan bila rincian per item belum tersimpan sama sekali', function () {
    $pengaju = pumUser('pengaju');
    $proposal = pumProposal($pengaju, pumSkema());

    $this->actingAs(pumUser('admin'))
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Rincian per item belum tersimpan di sistem.');
});

test('pum: tinjau tidak menampilkan catatan rincian bila semua item RAB punya rincian', function () {
    $pengaju = pumUser('pengaju');
    $proposal = pumProposal($pengaju, pumSkema());
    pumRabItem($proposal);

    $this->actingAs(pumUser('admin'))
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertDontSee("Item tanpa rincian satuan / volume / harga satuan menampilkan '-' pada kolom tersebut dan memakai jumlah tersimpan sebagai totalnya.", false)
        ->assertDontSee('Rincian per item belum tersimpan di sistem.');
});
