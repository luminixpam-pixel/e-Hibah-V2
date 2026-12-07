<?php

// Batas ukuran tim ditegakkan juga saat simpan draft (temuan B1 uji
// manual #22 Fase B): Kompetisi maks 3 orang total (ketua + anggota),
// Khusus hanya ketua tanpa anggota, Pembinaan tidak dibatasi. Sebelum
// perbaikan, cekBatasTim() hanya dipanggil di jalur submit/kirim
// sehingga draf Kompetisi ketua + 3 anggota dan draf Khusus dengan
// 1 anggota lolos tersimpan. JS di form buat/edit ikut mencegah tambah
// anggota melewati batas (tidak diuji di sini — perlu browser).

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function u22btUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u22btSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Kompetisi',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema kompetisi.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function u22btPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function u22btFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function u22btPayloadDraft(Skema $skema, array $override = []): array
{
    return array_merge([
        'aksi' => 'draft',
        'judul' => 'Proposal uji batas tim',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => u22btFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => [],
        'anggota' => [],
    ], $override);
}

test('batas tim: simpan draft Kompetisi ketua + 3 anggota ditolak', function () {
    u22btPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22btUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22btSkema(['kategori' => 'Kompetisi']);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22btPayloadDraft($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua', 'Anggota Tiga'],
    ]));

    $response->assertSessionHas('error', 'Skema Kompetisi maksimal 3 orang per tim (ketua + anggota). Tim saat ini 4 orang.');
    $this->assertDatabaseCount('proposals', 0);
});

test('batas tim: simpan draft Kompetisi ketua + 2 anggota lolos', function () {
    u22btPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22btUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22btSkema(['kategori' => 'Kompetisi']);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22btPayloadDraft($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua'],
    ]));

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('proposals', 1);
});

test('batas tim: simpan draft Khusus dengan 1 anggota ditolak', function () {
    u22btPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22btUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22btSkema(['kategori' => 'Khusus', 'plafon' => 50000000]);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22btPayloadDraft($skema, [
        'anggota' => ['Anggota Satu'],
    ]));

    $response->assertSessionHas('error', 'Skema Khusus hanya boleh diajukan oleh 1 orang (ketua saja, tanpa anggota). Tim saat ini 2 orang.');
    $this->assertDatabaseCount('proposals', 0);
});

test('batas tim: simpan draft Khusus tanpa anggota lolos', function () {
    u22btPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22btUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22btSkema(['kategori' => 'Khusus', 'plafon' => 50000000]);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22btPayloadDraft($skema));

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('proposals', 1);
});

test('batas tim: simpan draft Pembinaan dengan banyak anggota lolos', function () {
    u22btPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22btUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = u22btSkema(['kategori' => 'Pembinaan', 'plafon' => 15000000]);

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), u22btPayloadDraft($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua', 'Anggota Tiga', 'Anggota Empat'],
    ]));

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('proposals', 1);
});

test('batas tim: update draft Kompetisi menambah anggota ke-4 ditolak dan anggota lama utuh', function () {
    u22btPeriodeAktif();
    Storage::fake('public');
    $pengaju = u22btUser('pengaju', ['name' => 'Dr. Andi']);
    $anggotaSatu = u22btUser('pengaju', ['name' => 'Anggota Satu']);
    $anggotaDua = u22btUser('pengaju', ['name' => 'Anggota Dua']);
    $skema = u22btSkema(['kategori' => 'Kompetisi']);

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal draft batas tim',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => u22btFakultas()->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Draft',
        'biaya' => 0,
        'file_path' => 'proposal_files/lama.pdf',
    ]);
    foreach ([$anggotaSatu, $anggotaDua] as $anggota) {
        ProposalMember::create([
            'proposal_id' => $proposal->id,
            'user_id' => $anggota->id,
            'peran' => 'Anggota',
            'status_konfirmasi' => 'Diterima',
        ]);
    }

    $response = $this->actingAs($pengaju)->put(route('proposal.update', $proposal->id), u22btPayloadDraft($skema, [
        'anggota' => ['Anggota Satu', 'Anggota Dua', 'Anggota Tiga'],
    ]));

    $response->assertSessionHas('error', 'Skema Kompetisi maksimal 3 orang per tim (ketua + anggota). Tim saat ini 4 orang.');
    $this->assertDatabaseCount('proposal_members', 2);
    expect($proposal->fresh()->status)->toBe('Draft');
});
