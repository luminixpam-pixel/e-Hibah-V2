<?php

// Pengelompokan daftar proposal per status (16 Des 2026):
// urutan Draft, Dikirim & Proses, Disetujui, Ditolak dengan
// kepala kelompok dan chip filter.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=kelompokProposal`
// di mesin pengembang sebelum menyatakan lolos.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('kelompokProposal: daftar terurut per kelompok status dengan kepala kelompok', function () {
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);

    foreach (['Disetujui', 'Dikirim', 'Draft', 'Ditolak'] as $status) {
        Proposal::create([
            'user_id' => $pengaju->id,
            'judul' => 'Proposal '.$status,
            'nama_ketua' => $pengaju->name,
            'fakultas_prodi' => $fakultas->id,
            'skema_id' => $skema->id,
            'status' => $status,
            'biaya' => 1000000,
        ]);
    }

    $respons = $this->actingAs($pengaju)->get(route('proposal.index'))->assertOk();

    $respons->assertSeeInOrder([
        'Draft', 'Proposal Draft',
        'Dikirim & Proses', 'Proposal Dikirim',
        'Disetujui', 'Proposal Disetujui',
        'Ditolak', 'Proposal Ditolak',
    ]);
});
