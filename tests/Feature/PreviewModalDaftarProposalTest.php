<?php

// Perbaikan 15 Des 2026: panel kanan pratinjau dokumen pada modal
// "Detail & Pratinjau Proposal" di Daftar Proposal hilang saat
// penulisan ulang responsif (commit e1cd83f) sehingga area pratinjau
// kosong. Panel dikembalikan: PDF tampil di iframe, gambar tampil
// sebagai img, berkas lain diberi pemberitahuan + tombol unduh, dan
// proposal tanpa berkas menampilkan "Berkas tidak ditemukan".
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=previewModal` di mesin
// pengembang sebelum menyatakan lolos.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function previewModalProposal(User $pengaju, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji pratinjau',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'status' => 'Dikirim',
        'biaya' => 1000000,
    ], $attrs));
}

test('previewModal: modal detail daftar proposal memuat iframe pratinjau PDF', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $proposal = previewModalProposal($pengaju, ['file_path' => 'proposal/uji-pratinjau.pdf']);

    $response = $this->actingAs($admin)->get(route('proposal.index'));

    $response->assertOk();
    $response->assertSee('<iframe src="'.route('proposal.preview', $proposal->id).'#toolbar=0"', false);
});

test('previewModal: proposal tanpa berkas menampilkan pesan berkas tidak ditemukan', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    previewModalProposal($pengaju, ['file_path' => null]);

    $response = $this->actingAs($admin)->get(route('proposal.index'));

    $response->assertOk();
    $response->assertSee('Berkas tidak ditemukan');
});
