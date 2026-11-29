<?php

// Perbaikan temuan uji manual 29 Nov 2026: F1 (KRITIS), F15, F18, F19.
//
// F1 — Total Nilai review. Keputusan skala: 0–500 DIPERTAHANKAN.
// Alasan (terbukti dari kode, bukan tebakan):
// - Backend submitReview menghitung sendiri round(raw/190*500) dari
//   komponen dan menyimpannya — form tidak mengirim total, jadi angka
//   413 untuk nilai 4,5,4,4,4,4,4 memang mengikuti rumus itu, dan
//   skor tersimpan 400/450/453 hanya mungkin pada skala 0–500
//   (jumlah mentah maks Σ bobot×5 = 190).
// - Rentang kategori di form dan klasifikasi di hasil-review memakai
//   skala 0–500 (401–500 Baik Sekali dst.), dan header tabel
//   hasil-review menulis "TOTAL NILAI AKHIR (NORMALISASI 0-500)".
// Yang diperbaiki: bobot + rumus kini satu sumber
// (ReviewerController::BOBOT_PENILAIAN / ::hitungTotalNilai, dipakai
// isiReview dan submitReview; JS form hanya tampilan), rentang
// kategori di form menutup celah 91–100 ("Sangat Kurang: 0–100"),
// dan rumus normalisasi ditulis eksplisit di form.
// Helper berprefix f1r* agar tidak bentrok dengan file test lain.

use App\Http\Controllers\ReviewerController;
use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function f1rUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f1rSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function f1rFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function f1rProposal(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji F1/F15/F18/F19',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => f1rFakultas()->id,
        'skema_id' => f1rSkema()->id,
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(5),
        'biaya' => 1000000,
    ], $attrs));
}

function f1rPayloadReview(array $attrs = []): array
{
    return array_merge([
        'nilai_1' => 4,
        'nilai_2' => 5,
        'nilai_3' => 4,
        'nilai_4' => 4,
        'nilai_5' => 4,
        'nilai_6' => 4,
        'nilai_7' => 4,
    ], $attrs);
}

// --- F1: total tersimpan ---

test('f1: submit review nilai 4,5,4,4,4,4,4 menyimpan total 413 pada skala 0-500', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    $proposal = f1rProposal($pengaju);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), f1rPayloadReview());

    $response->assertSessionHas('success', 'Review berhasil dikirim dengan skor: 413');

    $this->assertDatabaseHas('reviews', [
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'total_score' => 413,
    ]);
});

test('f1: hitungTotalNilai menormalisasi jumlah mentah ke skala 0-500', function () {
    expect(ReviewerController::hitungTotalNilai([4, 5, 4, 4, 4, 4, 4]))->toBe(413)
        ->and(ReviewerController::hitungTotalNilai([5, 5, 5, 5, 5, 5, 5]))->toBe(500)
        ->and(ReviewerController::hitungTotalNilai([0, 0, 0, 0, 0, 0, 0]))->toBe(0)
        ->and(ReviewerController::hitungTotalNilai([4, 4, 4, 4, 4, 4, 4]))->toBe(400)
        ->and(ReviewerController::hitungTotalNilai([1, 1, 1, 1, 1, 1, 1]))->toBe(100);
});

test('f1: kategoriNilai menutup semua rentang tanpa celah 91-100', function () {
    expect(ReviewerController::kategoriNilai(0))->toBe('Sangat Kurang')
        ->and(ReviewerController::kategoriNilai(90))->toBe('Sangat Kurang')
        ->and(ReviewerController::kategoriNilai(91))->toBe('Sangat Kurang')
        ->and(ReviewerController::kategoriNilai(100))->toBe('Sangat Kurang')
        ->and(ReviewerController::kategoriNilai(101))->toBe('Kurang')
        ->and(ReviewerController::kategoriNilai(200))->toBe('Kurang')
        ->and(ReviewerController::kategoriNilai(201))->toBe('Sedang')
        ->and(ReviewerController::kategoriNilai(300))->toBe('Sedang')
        ->and(ReviewerController::kategoriNilai(301))->toBe('Baik')
        ->and(ReviewerController::kategoriNilai(400))->toBe('Baik')
        ->and(ReviewerController::kategoriNilai(401))->toBe('Baik Sekali')
        ->and(ReviewerController::kategoriNilai(413))->toBe('Baik Sekali')
        ->and(ReviewerController::kategoriNilai(500))->toBe('Baik Sekali');
});

test('f1: form isi-review menampilkan rentang tanpa celah dan rumus normalisasi', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    $proposal = f1rProposal($pengaju);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertOk();
    $response->assertSee('Sangat Kurang: 0 - 100');
    $response->assertDontSee('Sangat Kurang: 0 - 90');
    $response->assertSee('(Σ Nilai ÷ 190) × 500');
});

// --- F15: tombol tugas yang sudah selesai ---

test('f15: dashboard reviewer menampilkan Lihat Review untuk tugas yang sudah dinilai', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    // Status SENGAJA 'Sedang Direview', bukan 'Review Selesai': dashboard
    // reviewer (F10, RoleDashboardController::reviewer) hanya memuat
    // tugas AKTIF — proposal 'Review Selesai' tidak pernah masuk daftar,
    // jadi tombol "Lihat Review" tidak akan ter-render. Keadaan yang
    // dimaksud F15: reviewer ini sudah mengirim review-nya sementara
    // proposal masih menunggu reviewer lain/keputusan.
    $proposal = f1rProposal($pengaju, ['status' => 'Sedang Direview']);
    $proposal->reviewers()->sync([$reviewer->id]);
    $review = Review::create(array_merge(
        f1rPayloadReview(),
        [
            'proposal_id' => $proposal->id,
            'reviewer_id' => $reviewer->id,
            'total_score' => 413,
        ]
    ));

    $response = $this->actingAs($reviewer)->get(route('dashboard.reviewer'));

    $response->assertOk();
    $response->assertSee('Lihat Review');
    $response->assertDontSee('Isi Review');
    $response->assertSee(route('review.preview', $review->id), false);
});

test('f15: dashboard reviewer tetap menampilkan Isi Review untuk tugas yang belum dinilai', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    $proposal = f1rProposal($pengaju);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)->get(route('dashboard.reviewer'));

    $response->assertOk();
    $response->assertSee('Isi Review');
    $response->assertDontSee('Lihat Review');
    $response->assertSee(route('reviewer.isi-review', $proposal->id), false);
});

// --- F18: kolom angka bisa diketik ---

test('f18: kolom Nilai dan Rekomendasi Biaya memakai type text dengan inputmode agar ketikan masuk', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    $proposal = f1rProposal($pengaju);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertOk();
    $response->assertSee('inputmode="numeric"', false);
    $response->assertSee('inputmode="decimal"', false);
    $response->assertDontSee('type="number"');
});

test('f18: rekomendasi biaya yang diketik ikut tersimpan saat submit review', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    $proposal = f1rProposal($pengaju);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), f1rPayloadReview([
            'rekomendasi_biaya' => 4500000,
            'status' => 'disetujui',
        ]));

    $response->assertSessionHas('success');

    $this->assertDatabaseHas('reviews', [
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'total_score' => 413,
        'rekomendasi_biaya' => 4500000,
    ]);
});

// --- F19: tautan Detail Proposal ---

test('f19: form review menautkan Detail Proposal ke tinjau (GET) dan GET /proposal/{id} tetap 405', function () {
    $pengaju = f1rUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f1rUser('reviewer', ['name' => 'Sinta']);
    $proposal = f1rProposal($pengaju);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertOk();
    $response->assertSee('Detail Proposal');
    $response->assertSee(route('proposal.tinjau', $proposal->id), false);

    $this->actingAs($reviewer)->get(route('proposal.tinjau', $proposal->id))->assertOk();
    $this->actingAs($reviewer)->get('/proposal/'.$proposal->id)->assertStatus(405);
});
