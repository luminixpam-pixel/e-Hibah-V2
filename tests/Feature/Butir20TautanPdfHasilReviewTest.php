<?php

// Butir 20 opsi B (8 Des 2026, dipilih user): tautan "Lihat Hasil
// Review (PDF)" di dashboard pengaju — PDF hasil review sudah ada
// (GET /review/{id}/pdf + /preview) dan pengaju boleh membukanya,
// tapi sebelumnya tidak ada tautan dari dashboard (hanya komentar
// review yang tampil). Tautan tampil di kartu "Proposal Saya" untuk
// tiap review yang sudah selesai (satu baris Review = review selesai,
// dibuat hanya saat reviewer submit), hanya untuk pemilik proposal.
// Helper berprefix b20* agar tidak bentrok dengan helper pekerja
// lain (d6d7*, kp*, ub5c*, pu4*, ub5*).
//
// CATATAN: tidak ada PHP di VM ini saat penulisan, jadi test belum
// dijalankan — jalankan `php artisan test
// --filter=Butir20TautanPdfHasilReviewTest --compact` di mesin yang
// punya PHP. Pint: `vendor/bin/pint --dirty --format agent`.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function b20User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function b20Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function b20Proposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
        'biaya' => 1000000,
    ], $attrs));
}

function b20Review(Proposal $proposal, User $reviewer, array $attrs = []): Review
{
    return Review::create(array_merge([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'nilai_1' => 4,
        'nilai_2' => 4,
        'nilai_3' => 4,
        'nilai_4' => 4,
        'nilai_5' => 4,
        'nilai_6' => 4,
        'nilai_7' => 4,
        'total_score' => 400,
        'catatan' => 'Penilaian sudah memadai dan layak dilanjutkan.',
    ], $attrs));
}

test('b20: dashboard pengaju menampilkan tautan PDF dan Preview hasil review untuk review selesai', function () {
    $pengaju = b20User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b20User('reviewer', ['name' => 'Sinta']);
    $proposal = b20Proposal($pengaju, b20Skema(), ['judul' => 'Proposal hasil review uji']);
    $review = b20Review($proposal, $reviewer);

    $response = $this->actingAs($pengaju)->get(route('dashboard.pengaju'));

    $response->assertOk();
    $response->assertSee('Proposal hasil review uji');
    // Komentar tetap tampil (L4 uji manual #20 tidak berubah).
    $response->assertSee('Komentar reviewer: Penilaian sudah memadai dan layak dilanjutkan.');
    $response->assertSee('Lihat Hasil Review (PDF)');
    $response->assertSee(route('review.pdf', $review->id));
    $response->assertSee('Preview Hasil Review');
    $response->assertSee(route('review.preview', $review->id));
});

test('b20: tautan PDF tampil untuk review yang sudah masuk walau proposal masih Sedang Direview', function () {
    $pengaju = b20User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b20User('reviewer', ['name' => 'Sinta']);
    $proposal = b20Proposal($pengaju, b20Skema(), [
        'judul' => 'Proposal satu reviewer sudah masuk uji',
        'status' => 'Sedang Direview',
    ]);
    $review = b20Review($proposal, $reviewer);

    $response = $this->actingAs($pengaju)->get(route('dashboard.pengaju'));

    $response->assertOk();
    $response->assertSee('Lihat Hasil Review (PDF)');
    $response->assertSee(route('review.pdf', $review->id));
});

test('b20: dashboard pengaju tidak menampilkan tautan PDF bila belum ada review', function () {
    $pengaju = b20User('pengaju', ['name' => 'Dr. Andi']);
    b20Proposal($pengaju, b20Skema(), [
        'judul' => 'Proposal belum direview uji',
        'status' => 'Sedang Direview',
    ]);

    $response = $this->actingAs($pengaju)->get(route('dashboard.pengaju'));

    $response->assertOk();
    $response->assertSee('Proposal belum direview uji');
    $response->assertDontSee('Lihat Hasil Review (PDF)');
    $response->assertDontSee('Preview Hasil Review');
});

test('b20: dashboard pengaju lain tidak menampilkan tautan PDF proposal orang lain', function () {
    $ketua = b20User('pengaju', ['name' => 'Dr. Andi']);
    $orangLain = b20User('pengaju', ['name' => 'Citra Lestari']);
    $reviewer = b20User('reviewer', ['name' => 'Sinta']);
    $proposal = b20Proposal($ketua, b20Skema(), ['judul' => 'Proposal milik Andi uji']);
    $review = b20Review($proposal, $reviewer);
    // Pengaju lain punya proposal sendiri tanpa review.
    b20Proposal($orangLain, b20Skema(), [
        'judul' => 'Proposal milik Citra uji',
        'status' => 'Sedang Direview',
    ]);

    $response = $this->actingAs($orangLain)->get(route('dashboard.pengaju'));

    $response->assertOk();
    $response->assertSee('Proposal milik Citra uji');
    $response->assertDontSee(route('review.pdf', $review->id));
    $response->assertDontSee(route('review.preview', $review->id));
    $response->assertDontSee('Lihat Hasil Review (PDF)');
});

test('b20: tautan PDF tampil walau catatan review kosong (review lama sebelum komentar wajib)', function () {
    $pengaju = b20User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b20User('reviewer', ['name' => 'Sinta']);
    $proposal = b20Proposal($pengaju, b20Skema(), ['judul' => 'Proposal review lama uji']);
    $review = b20Review($proposal, $reviewer, ['catatan' => '']);

    $response = $this->actingAs($pengaju)->get(route('dashboard.pengaju'));

    $response->assertOk();
    $response->assertSee('Lihat Hasil Review (PDF)');
    $response->assertSee(route('review.pdf', $review->id));
    // Tanpa komentar, baris "Komentar reviewer:" tidak tampil.
    $response->assertDontSee('Komentar reviewer:');
});
