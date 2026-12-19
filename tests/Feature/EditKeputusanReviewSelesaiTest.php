<?php

// Keputusan di halaman Review Selesai tidak bisa langsung diedit
// (17 Des 2026): dropdown nonaktif secara bawaan, harus klik ikon
// edit dulu, ada Simpan/Batal. Label status menunggu keputusan
// tampil "Menunggu Keputusan Yayasan" di halaman ini juga.
// CATATAN: test ini BELUM dijalankan (tidak ada PHP di VM) —
// jalankan `php artisan test --filter=EditKeputusanReviewSelesai`
// di Herd sebelum menyatakan lolos.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ekrProposalMenunggu(): Proposal
{
    $pengaju = User::factory()->create(['role' => 'pengaju']);
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal menunggu keputusan yayasan',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Menunggu Keputusan',
        'status_pendanaan' => 'Proses',
        'putaran_review' => 1,
        'biaya' => 1000000,
    ]);

    foreach ([1, 2] as $i) {
        $reviewer = User::factory()->create(['role' => 'reviewer', 'name' => 'Reviewer '.$i]);
        $proposal->reviewers()->attach($reviewer->id);
        Review::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => $reviewer->id,
            'nilai_1' => 4, 'nilai_2' => 4, 'nilai_3' => 4, 'nilai_4' => 4,
            'nilai_5' => 4, 'nilai_6' => 4, 'nilai_7' => 4,
            'total_score' => 400,
            'catatan' => 'Bagus.',
        ]);
    }

    return $proposal;
}

test('admin melihat dropdown keputusan nonaktif dengan ikon edit dan label Menunggu Keputusan Yayasan', function () {
    ekrProposalMenunggu();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('monitoring.reviewSelesai'))
        ->assertOk()
        ->assertSee('Menunggu Keputusan Yayasan')
        ->assertSee('btn-edit-keputusan', false)
        ->assertSee('btn-simpan-keputusan', false)
        ->assertSee('btn-batal-keputusan', false)
        ->assertSee('keputusan-select', false)
        ->assertSee('disabled', false);
});

test('peran tanpa hak keputusan tidak melihat ikon edit', function () {
    ekrProposalMenunggu();
    $lppm = User::factory()->create(['role' => 'lppm']);

    $this->actingAs($lppm)->get(route('monitoring.reviewSelesai'))
        ->assertOk()
        ->assertSee('Menunggu Keputusan Yayasan')
        // Nama kelas btn-edit-keputusan tetap ada di JS bersama
        // halaman; yang tidak boleh tampil adalah tombolnya.
        ->assertDontSee('aria-label="Edit keputusan proposal', false);
});

test('badge Status Alur di Status Proposal terbaca Menunggu Keputusan Yayasan', function () {
    // Temuan uji manual 20 Des 2026: judul kelompok sudah
    // "MENUNGGU KEPUTUSAN YAYASAN" tetapi badge kolom Status Alur
    // hanya "MENUNGGU KEPUTUSAN" karena memakai status mentah.
    // Assert lama yang hanya assertSee label lengkap lolos oleh
    // judul kelompok, jadi di sini diperiksa tidak ada teks
    // huruf besar tanpa kata Yayasan dan label lengkap muncul
    // minimal dua kali (judul kelompok + badge).
    $proposal = ekrProposalMenunggu();
    $lppm = User::factory()->create(['role' => 'lppm']);

    $isi = $this->actingAs($lppm)->get(route('proposal.index'))
        ->assertOk()
        ->assertSee('Status Alur')
        ->getContent();

    expect(substr_count($isi, 'MENUNGGU KEPUTUSAN YAYASAN'))->toBeGreaterThanOrEqual(2)
        ->and(preg_match('/MENUNGGU KEPUTUSAN(?! YAYASAN)/', $isi))->toBe(0);

    $this->actingAs($lppm)->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Status:</strong> Menunggu Keputusan Yayasan', false);
});
