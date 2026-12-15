<?php

// Pengelompokan daftar proposal per status (16 Des 2026):
// satu halaman satu kelompok status sesuai chip yang diklik.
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

    // Halaman bawaan membuka kelompok pertama yang ada isinya
    // (Draft) dan hanya menampilkan kelompok itu.
    $this->actingAs($pengaju)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee('Proposal Draft')
        ->assertDontSee('Proposal Dikirim')
        ->assertDontSee('Proposal Disetujui');

    // Chip Dikirim & Proses membuka halaman kelompok itu saja.
    $this->actingAs($pengaju)->get(route('proposal.index', ['kelompok' => 'proses']))
        ->assertOk()
        ->assertSee('Proposal Dikirim')
        ->assertDontSee('Proposal Draft')
        ->assertDontSee('Proposal Ditolak');
});
