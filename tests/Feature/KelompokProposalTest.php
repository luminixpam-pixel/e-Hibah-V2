<?php

// Pengelompokan daftar proposal per status (16 Des 2026):
// satu halaman satu kelompok status sesuai chip yang diklik.
// Judul proposal uji TIDAK boleh berbentuk "Proposal <status>":
// label menu sidebar pengaju persis "Proposal Draft",
// "Proposal Disetujui", dan "Proposal Ditolak"
// (layouts/app.blade.php), sehingga assertSee lolos dari sidebar
// saja dan assertDontSee kelompok lain selalu gagal walau daftar
// proposalnya sudah tersaring benar.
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
            'judul' => 'JudulUjiKelompok '.$status,
            'nama_ketua' => $pengaju->name,
            'fakultas_prodi' => $fakultas->id,
            'skema_id' => $skema->id,
            'status' => $status,
            'biaya' => 1000000,
        ]);
    }

    // Tanpa pilihan kelompok (kartu "Proposal Saya", 17 Des
    // 2026): semua kelompok tampil dalam satu halaman.
    $this->actingAs($pengaju)->get(route('proposal.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'JudulUjiKelompok Draft',
            'JudulUjiKelompok Dikirim',
            'JudulUjiKelompok Disetujui',
            'JudulUjiKelompok Ditolak',
        ]);

    // Menu kelompok Dikirim & Proses membuka kelompok itu saja.
    $this->actingAs($pengaju)->get(route('proposal.index', ['kelompok' => 'proses']))
        ->assertOk()
        ->assertSee('JudulUjiKelompok Dikirim')
        ->assertDontSee('JudulUjiKelompok Draft')
        ->assertDontSee('JudulUjiKelompok Disetujui')
        ->assertDontSee('JudulUjiKelompok Ditolak');
});
