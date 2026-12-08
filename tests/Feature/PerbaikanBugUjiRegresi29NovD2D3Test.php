<?php

// Perbaikan defect D2 + D3 uji regresi penuh 29 Nov 2026 (KRITIS).
//
// D2 — dropdown pilih reviewer di /lppm/plotting tidak menampilkan opsi:
//   penyebab sisi server TIDAK terbukti dari kode — controller
//   ProposalReviewerController@plotting mengirim $proposals + $kandidat,
//   candidatesFor() teruji (pengusul/anggota dikeluarkan, skor terurut),
//   tidak ada variabel salah nama dan tidak ada query yang memfilter
//   habis. Yang tersisa sebagai penyebab adalah kontrolnya sendiri:
//   dropdown Bootstrap + input hidden + handler klik JS — hanya bisa
//   dipakai dengan mouse bila bundle Bootstrap/Popper dari CDN dan
//   script halaman jalan, dan TIDAK bisa dioperasikan dengan keyboard
//   (ArrowDown/End/type-ahead) seperti yang dicoba penguji.
//   Perbaikan: kedua dropdown diganti <select> native yang dirender
//   dari $kandidat yang sama — bisa dipilih dengan klik maupun
//   keyboard tanpa JS apa pun; nilai yang dikirim tetap ID reviewer,
//   validasi server tidak berubah.
//
// D3 — tautan "Isi Review" mendarat di JSON mentah /notifications/count:
//   (a) href di dashboard reviewer BENAR
//   (route('reviewer.isi-review', $p->id)); (b) route isi-review hanya
//   terdefinisi SATU kali (routes/web.php:384, grup role:reviewer),
//   tidak ada wildcard /reviewer/{...} atau route lain yang menangkap
//   URL itu; (c) AKAR MASALAH: layout memanggil
//   fetch(route('notifications.count')) di setiap muat halaman + tiap
//   30 detik TANPA header X-Requested-With, sehingga StartSession
//   Laravel 12 (storeCurrentUrl: simpan URL bila GET + ada route +
//   !ajax() + !prefetch() + !precognitive) menimpa session
//   `_previous.url` dengan /notifications/count; (d) isiReview memakai
//   `back()` untuk proposal yang sudah tidak Sedang Direview, sehingga
//   redirect-nya mendarat di endpoint JSON itu — persis
//   {"count":3,"unread":3,"total":3} yang dilihat penguji.
//   Perbaikan D3 TIDAK BISA diterapkan dari file yang diizinkan untuk
//   agen ini (butuh ReviewerController@isiReview dan/atau JS layout —
//   keduanya di luar daftar); teks patch persisnya ada di laporan
//   koordinator. Test "selesai direview kembali ke dashboard" di bawah
//   mereproduksi defect itu dan GAGAL sampai patch diterapkan.
// Helper berprefix d2d3* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function d2d3User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function d2d3Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function d2d3Proposal(User $pengaju, array $attrs = []): Proposal
{
    // Form isi-review butuh rubrik dari database.
    (new RubrikSeeder)->run();

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji D2D3',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => d2d3Fakultas()->id,
        'status' => 'Lolos Verifikasi Fakultas',
        'biaya' => 1000000,
    ], $attrs));
}

function d2d3PayloadReview(array $skor = [5, 5, 5, 5]): array
{
    (new RubrikSeeder)->run();

    $kriterias = Rubrik::where('track', 'penelitian')->firstOrFail()
        ->kriteriaAktif()->get();

    $nilai = [];

    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 5;
    }

    return ['nilai' => $nilai, 'komentar' => 'Komentar review uji, minimal dua puluh karakter.'];
}

// --- D2: opsi reviewer di halaman plotting ---

test('d2d3: halaman plotting LPPM memuat opsi reviewer sebagai select native', function () {
    $pengaju = d2d3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = d2d3User('lppm', ['name' => 'Staf LPPM']);
    $reviewer1 = d2d3User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = d2d3User('reviewer', ['name' => 'Budi Santoso']);
    d2d3Proposal($pengaju, ['judul' => 'Proposal plotting D2']);

    $response = $this->actingAs($lppm)->get(route('lppm.plotting'));

    $response->assertOk();
    $response->assertSee('Proposal plotting D2');
    // Kontrol pilih reviewer adalah <select> native berisi kedua kandidat.
    $response->assertSee('<select name="reviewer_1"', false);
    $response->assertSee('<select name="reviewer_2"', false);
    $response->assertSee('<option value="'.$reviewer1->id.'"', false);
    $response->assertSee('Sinta Maharani');
    $response->assertSee('<option value="'.$reviewer2->id.'"', false);
    $response->assertSee('Budi Santoso');
    // Dropdown Bootstrap + input hidden lama sudah tidak ada.
    $response->assertDontSee('plotting-reviewer-dropdown', false);
    $response->assertDontSee('plotting-reviewer-item', false);
});

test('d2d3: penugasan reviewer dari select native plotting mengubah status jadi Sedang Direview', function () {
    $pengaju = d2d3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = d2d3User('lppm', ['name' => 'Staf LPPM']);
    $reviewer1 = d2d3User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = d2d3User('reviewer', ['name' => 'Budi Santoso']);
    $proposal = d2d3Proposal($pengaju, ['judul' => 'Proposal plotting D2 submit']);

    $response = $this->actingAs($lppm)->post(route('proposal.assignReviewer', $proposal->id), [
        'reviewer_1' => $reviewer1->id,
        'reviewer_2' => $reviewer2->id,
        'review_deadline' => now()->addWeek()->format('Y-m-d\\TH:i'),
    ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Sedang Direview');
    $this->assertDatabaseHas('proposal_reviewers', [
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer1->id,
    ]);
    $this->assertDatabaseHas('proposal_reviewers', [
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer2->id,
    ]);
});

// --- TAMBAHAN: endpoint pencarian reviewer (dipakai autocomplete D1) ---

test('d2d3: endpoint pencarian reviewer mengembalikan hasil beserta penempatan', function () {
    $lppm = d2d3User('lppm', ['name' => 'Staf LPPM']);
    $reviewer = d2d3User('reviewer', ['name' => 'Sinta Maharani', 'fakultas' => 'S1 - Teknik Informatika']);
    d2d3User('reviewer', ['name' => 'Budi Santoso']);
    d2d3User('pengaju', ['name' => 'Sinta Lestari']);

    $response = $this->actingAs($lppm)
        ->getJson(route('admin.proposal.search-reviewer', ['q' => 'Sinta']));

    $response->assertOk();
    $response->assertJsonCount(1);
    // Bentuk respons JSON tetap: id, name, penempatan (dulu melempar
    // QueryException karena kolom `penempatan` tidak ada di users).
    $response->assertJsonFragment([
        'id' => $reviewer->id,
        'name' => 'Sinta Maharani',
        'penempatan' => 'S1 - Teknik Informatika',
    ]);
});

// --- D3: tautan "Isi Review" reviewer ---

test('d2d3: isi-review proposal Sedang Direview membuka form, bukan JSON', function () {
    $pengaju = d2d3User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = d2d3User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = d2d3User('reviewer', ['name' => 'Budi Santoso']);
    $proposal = d2d3Proposal($pengaju, [
        'judul' => 'Proposal isi-review D3',
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(5),
    ]);
    $proposal->reviewers()->sync([$reviewer->id, $reviewer2->id]);

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertOk();
    $response->assertSee('Isi Review dan Penilaian');
    $response->assertSee('Total Nilai');
    $response->assertSee(route('review.simpan', $proposal->id), false);
});

test('d2d3: isi-review proposal yang sudah selesai direview kembali ke dashboard dengan pesan', function () {
    // GAGAL sampai patch ReviewerController@isiReview diterapkan (lihat
    // laporan koordinator): layout mem-poll /notifications/count tanpa
    // header X-Requested-With sehingga session `_previous.url` tertimpa
    // endpoint JSON itu, lalu back() di isiReview mengarahkan ke sana.
    $pengaju = d2d3User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = d2d3User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = d2d3User('reviewer', ['name' => 'Budi Santoso']);
    $proposal = d2d3Proposal($pengaju, [
        'judul' => 'Proposal selesai direview D3',
        'status' => 'Disetujui',
        'review_deadline' => now()->addDays(5),
    ]);
    $proposal->reviewers()->sync([$reviewer->id, $reviewer2->id]);

    // Simulasi poll lonceng layout: GET /notifications/count seperti
    // yang dilakukan fetch di layouts/app.blade.php pada tiap muat
    // halaman (tanpa X-Requested-With) — menimpa `_previous.url`.
    $this->actingAs($reviewer)->get(route('notifications.count'))->assertOk();

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertRedirect(route('dashboard.reviewer'));
    $response->assertSessionHas('error', 'Proposal ini sudah tidak dalam tahap review.');
});

test('d2d3: submit-review kedua dengan previous URL teracuni kembali ke dashboard', function () {
    // Safe-back di submitReview (perbaikan 3 test gagal pasca
    // d65e03b, 29 Nov 2026): bila `_previous.url` teracuni endpoint
    // JSON (defect D3), redirect harus ke dashboard reviewer —
    // bukan ke JSON mentah. Sebaliknya bila previous-nya halaman
    // biasa, back() mengembalikan ke sana (dikodifikasi
    // KeamananProposalTest, tidak diubah).
    $pengaju = d2d3User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = d2d3User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = d2d3User('reviewer', ['name' => 'Budi Santoso']);
    $proposal = d2d3Proposal($pengaju, [
        'judul' => 'Proposal submit-review D3',
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(5),
    ]);
    $proposal->reviewers()->sync([$reviewer->id, $reviewer2->id]);

    Review::create([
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
    ]);

    $response = $this->actingAs($reviewer)
        ->from(route('notifications.count'))
        ->post(route('review.simpan', $proposal->id), d2d3PayloadReview());

    $response->assertRedirect(route('dashboard.reviewer'));
    $response->assertSessionHas('error', 'Anda sudah mengirim review untuk proposal ini.');
    $this->assertDatabaseCount('reviews', 1);
});
