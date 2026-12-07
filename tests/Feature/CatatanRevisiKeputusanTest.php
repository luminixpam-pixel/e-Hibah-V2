<?php

// Temuan uji manual #18 (3 Des 2026): modal keputusan admin tidak
// punya kolom catatan revisi, dan kotak "Catatan revisi" di dashboard
// pengaju selama ini menampilkan komentar review terakhir (bukan
// catatan khusus) — akar yang sama dengan Temuan 6. Perilaku yang
// diuji di sini: admin menulis catatan revisi saat memutuskan
// Direvisi (wajib), catatan tersimpan di proposals.catatan_revisi,
// tampil di kotak "Catatan revisi" dashboard; keputusan lain
// mengosongkannya; komentar reviewer tampil dengan label sendiri.
// Helper berprefix cr* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RubrikSeeder)->run();
});

function crUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function crSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function crProposalReviewSelesai(User $pengaju, Skema $skema, array $attrs = []): array
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $reviewer1 = crUser('reviewer', ['name' => 'Sinta']);
    $reviewer2 = crUser('reviewer', ['name' => 'Dewi']);

    $proposal = Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal untuk diputuskan',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
        'putaran_review' => 1,
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0001',
    ], $attrs));

    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();
    foreach ([$reviewer1, $reviewer2] as $reviewer) {
        Review::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => $reviewer->id,
            'putaran' => 1,
            'rubrik_id' => $rubrik->id,
            'nilai_1' => 4,
            'nilai_2' => 4,
            'nilai_3' => 4,
            'nilai_4' => 4,
            'total_score' => 400,
            'catatan' => 'Perlu perbaikan metode.',
        ]);
    }

    return [$proposal, $reviewer1, $reviewer2];
}

test('cr: admin memutuskan Direvisi dengan catatan → tersimpan dan tampil di dashboard pengaju', function () {
    $pengaju = crUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = crUser('admin', ['name' => 'Admin']);
    $skema = crSkema();
    [$proposal] = crProposalReviewSelesai($pengaju, $skema);

    $response = $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Direvisi',
        'catatan_revisi' => 'Perbaiki uraian metode dan tambahkan detail anggaran.',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($proposal->fresh()->status_pendanaan)->toBe('Direvisi')
        ->and($proposal->fresh()->status)->toBe('Direvisi')
        ->and($proposal->fresh()->catatan_revisi)->toBe('Perbaiki uraian metode dan tambahkan detail anggaran.');

    // Kotak "Catatan revisi" di dashboard menampilkan catatan khusus
    // admin, dan komentar reviewer tampil dengan label sendiri.
    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertSee('Catatan revisi: Perbaiki uraian metode dan tambahkan detail anggaran.')
        ->assertSee('Komentar reviewer: Perlu perbaikan metode.');
});

test('cr: admin memutuskan Direvisi tanpa catatan → ditolak validasi', function () {
    $pengaju = crUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = crUser('admin', ['name' => 'Admin']);
    $skema = crSkema();
    [$proposal] = crProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Direvisi',
    ])->assertSessionHasErrors('catatan_revisi');

    expect($proposal->fresh()->status)->toBe('Review Selesai')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Proses')
        ->and($proposal->fresh()->catatan_revisi)->toBeNull();
});

test('cr: keputusan Disetujui mengosongkan catatan revisi lama', function () {
    $pengaju = crUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = crUser('admin', ['name' => 'Admin']);
    $skema = crSkema();
    [$proposal] = crProposalReviewSelesai($pengaju, $skema, [
        'catatan_revisi' => 'Catatan revisi putaran sebelumnya.',
    ]);

    $response = $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Disetujui',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($proposal->fresh()->status_pendanaan)->toBe('Disetujui')
        ->and($proposal->fresh()->catatan_revisi)->toBeNull();

    // Kotak catatan revisi tidak lagi tampil di dashboard.
    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertDontSee('Catatan revisi: Catatan revisi putaran sebelumnya.');
});

test('cr: dashboard menampilkan komentar reviewer dengan label sendiri, bukan sebagai catatan revisi', function () {
    $pengaju = crUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = crSkema();
    [$proposal] = crProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertSee('Komentar reviewer: Perlu perbaikan metode.')
        ->assertDontSee('Catatan revisi: Perlu perbaikan metode.');
});
