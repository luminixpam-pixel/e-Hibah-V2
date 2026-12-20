<?php

// Revisi pasca-demo LPPM 7 Des 2026, Batch 1 (8 butir):
// E1 ketua auto-fill, E2/E3 pencarian anggota NIDN/NIDK/NIP +
// tampil fakultas & status personel, F1 target luaran, G3 komentar
// reviewer wajib min 20 karakter, G1 identitas reviewer
// disembunyikan dari pengusul, H2 label rangkuman pendanaan.
// Helper berprefix b1* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function b1User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function b1Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function b1Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function b1PeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function b1PayloadSubmit(Skema $skema, Fakultas $fakultas, array $override = []): array
{
    return array_merge([
        'aksi' => 'submit',
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        // RAB patuh batas per bucket (Tier 2, Tugas B): total Rp6jt —
        // Honorarium 20%, ATK 55%, Perjalanan Dinas 15%, Publikasi 10%.
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 1200000, 'keterangan' => ''],
            ['nama_komponen' => 'ATK', 'jumlah' => 3300000, 'keterangan' => ''],
            ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 900000, 'keterangan' => ''],
            ['nama_komponen' => 'Publikasi', 'jumlah' => 600000, 'keterangan' => ''],
        ],
        'anggota' => [],
    ], $override);
}

function b1PayloadReview(array $attrs = [], array $skor = [4, 4, 4, 4]): array
{
    (new RubrikSeeder)->run();

    $kriterias = Rubrik::where('track', 'penelitian')->firstOrFail()
        ->kriteriaAktif()->get();

    $nilai = [];

    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 4;
    }

    return array_merge([
        'nilai' => $nilai,
        'komentar' => 'Komentar review uji, minimal dua puluh karakter.',
    ], $attrs);
}

function b1ProposalDenganReview(User $pengaju, Skema $skema, User $reviewer, array $attrs = []): Proposal
{
    $proposal = Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal untuk direview',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => b1Fakultas()->id,
        'skema_id' => $skema->id,
        'status' => 'Review Selesai',
        'biaya' => 6000000,
    ], $attrs));

    $proposal->reviewers()->sync([$reviewer->id]);

    Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'putaran' => 1,
        'nilai_1' => 4,
        'nilai_2' => 4,
        'nilai_3' => 4,
        'nilai_4' => 4,
        'total_score' => 400,
        'catatan' => 'Komentar review uji, minimal dua puluh karakter.',
        'rekomendasi_biaya' => 4500000,
    ]);

    return $proposal;
}

// --- E1: nama ketua selalu dari akun login ---

test('b1: store mengabaikan nama_ketua kiriman dan memakai nama akun login', function () {
    Storage::fake('public');
    $user = b1User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b1Skema();
    b1PeriodeAktif();

    $response = $this->actingAs($user)
        ->post(route('proposal.store'), b1PayloadSubmit($skema, b1Fakultas(), [
            'nama_ketua' => 'Nama Orang Lain',
        ]));

    $response->assertSessionHas('success');

    $this->assertDatabaseHas('proposals', [
        'judul' => 'Pengembangan Sistem E-Hibah',
        'nama_ketua' => 'Dr. Andi',
    ]);
    $this->assertDatabaseMissing('proposals', ['nama_ketua' => 'Nama Orang Lain']);
});

// --- E2: pencarian anggota lewat NIDN / NIDK / NIP / nama ---

test('b1: pencarian anggota cocok dengan NIDN, NIDK, NIP, dan nama', function () {
    $lppm = b1User('lppm', ['name' => 'Staf LPPM']);
    $dosen = b1User('reviewer', [
        'name' => 'Sinta Maharani',
        'nidn' => '0412345678',
        'nidk' => '8822334455',
        'nip' => '199001012020011001',
        'fakultas' => 'S1 - Teknik Informatika',
        'jabatan' => 'Lektor',
    ]);

    foreach (['0412345678', '8822334455', '199001012020011001', 'Sinta'] as $kataKunci) {
        $response = $this->actingAs($lppm)
            ->getJson(route('admin.proposal.search-reviewer', ['q' => $kataKunci, 'roles' => 'pengaju,reviewer']));

        $response->assertOk();
        $response->assertJsonFragment(['id' => $dosen->id, 'name' => 'Sinta Maharani']);
    }
});

test('b1: hasil pencarian anggota membawa fakultas dan jabatan', function () {
    $lppm = b1User('lppm', ['name' => 'Staf LPPM']);
    $dosen = b1User('reviewer', [
        'name' => 'Sinta Maharani',
        'nidn' => '0412345678',
        'fakultas' => 'S1 - Teknik Informatika',
        'jabatan' => 'Lektor',
    ]);

    $response = $this->actingAs($lppm)
        ->getJson(route('admin.proposal.search-reviewer', ['q' => 'Sinta', 'roles' => 'pengaju,reviewer']));

    $response->assertOk();
    $response->assertJsonFragment([
        'id' => $dosen->id,
        'penempatan' => 'S1 - Teknik Informatika',
        'jabatan' => 'Lektor',
        'nidn' => '0412345678',
    ]);
});

// --- F1: target luaran ---

test('b1: submit tanpa target luaran ditolak, draft tanpa target luaran boleh', function () {
    Storage::fake('public');
    $user = b1User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b1Skema();
    b1PeriodeAktif();

    $response = $this->actingAs($user)
        ->post(route('proposal.store'), b1PayloadSubmit($skema, b1Fakultas(), [
            'target_luaran' => null,
        ]));

    $response->assertSessionHasErrors('target_luaran');
    $this->assertDatabaseMissing('proposals', ['judul' => 'Pengembangan Sistem E-Hibah']);

    $response = $this->actingAs($user)
        ->post(route('proposal.store'), b1PayloadSubmit($skema, b1Fakultas(), [
            'aksi' => 'draft',
            'target_luaran' => null,
        ]));

    $response->assertSessionHas('success');
    $this->assertDatabaseHas('proposals', [
        'judul' => 'Pengembangan Sistem E-Hibah',
        'status' => 'Draft',
        'target_luaran' => null,
    ]);
});

test('b1: submit dengan target luaran valid tersimpan; nilai di luar daftar ditolak', function () {
    Storage::fake('public');
    $user = b1User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b1Skema();
    b1PeriodeAktif();

    $response = $this->actingAs($user)
        ->post(route('proposal.store'), b1PayloadSubmit($skema, b1Fakultas(), [
            'target_luaran' => 'Jurnal Internasional (Scopus)',
        ]));

    $response->assertSessionHas('success');
    $this->assertDatabaseHas('proposals', [
        'judul' => 'Pengembangan Sistem E-Hibah',
        'target_luaran' => 'Jurnal Internasional (Scopus)',
    ]);

    $response = $this->actingAs($user)
        ->post(route('proposal.store'), b1PayloadSubmit($skema, b1Fakultas(), [
            'judul' => 'Proposal kedua',
            'target_luaran' => 'Majalah Popular',
        ]));

    $response->assertSessionHasErrors('target_luaran');
    $this->assertDatabaseMissing('proposals', ['judul' => 'Proposal kedua']);
});

test('b1: kirim langsung draft tanpa target luaran ditolak', function () {
    Storage::fake('public');
    $user = b1User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b1Skema();
    b1PeriodeAktif();

    $this->actingAs($user)
        ->post(route('proposal.store'), b1PayloadSubmit($skema, b1Fakultas(), [
            'aksi' => 'draft',
            'target_luaran' => null,
        ]));

    $proposal = Proposal::where('judul', 'Pengembangan Sistem E-Hibah')->firstOrFail();

    $response = $this->actingAs($user)->post(route('proposal.kirim', $proposal->id));

    $response->assertSessionHas('error', 'Pilih target luaran terlebih dahulu sebelum mengirim pengajuan.');
    expect($proposal->fresh()->status)->toBe('Draft');
});

// --- G3: komentar reviewer wajib min 20 karakter ---

test('b1: review dengan komentar kurang dari 20 karakter ditolak', function () {
    $pengaju = b1User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b1User('reviewer', ['name' => 'Sinta']);
    $skema = b1Skema();
    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal untuk direview',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => b1Fakultas()->id,
        'skema_id' => $skema->id,
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
    ]);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), b1PayloadReview([
            'komentar' => 'Kurang dari 20.', // 15 karakter
        ]));

    $response->assertSessionHasErrors('komentar');
    $this->assertDatabaseMissing('reviews', [
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
    ]);
});

test('b1: review dengan komentar tepat 20 karakter diterima', function () {
    $pengaju = b1User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b1User('reviewer', ['name' => 'Sinta']);
    $skema = b1Skema();
    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal untuk direview',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => b1Fakultas()->id,
        'skema_id' => $skema->id,
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
    ]);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), b1PayloadReview([
            'komentar' => 'Dua puluh karakter!!', // tepat 20 karakter
        ]));

    $response->assertSessionHas('success');
    $this->assertDatabaseHas('reviews', [
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'catatan' => 'Dua puluh karakter!!',
    ]);
});

// --- G1: identitas reviewer disembunyikan dari pengusul ---

test('b1: pengusul tidak melihat nama reviewer di tinjau, proposal-selesai, hasil-review, dan dashboard', function () {
    $pengaju = b1User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b1User('reviewer', ['name' => 'Sinta Maharani']);
    $skema = b1Skema();
    $proposal = b1ProposalDenganReview($pengaju, $skema, $reviewer);

    // Detail proposal (blok rekomendasi biaya reviewer).
    $response = $this->actingAs($pengaju)->get(route('proposal.tinjau', $proposal->id));
    $response->assertOk();
    $response->assertDontSee('Sinta Maharani');
    $response->assertSee('Reviewer (Putaran 1)');

    // Daftar review selesai (kolom Reviewer).
    $response = $this->actingAs($pengaju)->get(route('monitoring.reviewSelesai'));
    $response->assertOk();
    $response->assertDontSee('Sinta Maharani');

    // Hasil revisi (kolom Reviewer) — ubah status agar masuk daftar ini.
    $proposal->update(['status' => 'Hasil Revisi']);
    $response = $this->actingAs($pengaju)->get(route('monitoring.hasilRevisi'));
    $response->assertOk();
    $response->assertDontSee('Sinta Maharani');

    // Dashboard pengaju (komentar review tampil, nama tidak).
    $response = $this->actingAs($pengaju)->get(route('dashboard.pengaju'));
    $response->assertOk();
    $response->assertDontSee('Sinta Maharani');
    $response->assertSee('Komentar review uji, minimal dua puluh karakter.');
});

test('b1: admin tetap melihat nama reviewer di proposal-selesai', function () {
    $pengaju = b1User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b1User('reviewer', ['name' => 'Sinta Maharani']);
    $admin = b1User('admin', ['name' => 'Admin Uji']);
    $skema = b1Skema();
    b1ProposalDenganReview($pengaju, $skema, $reviewer);

    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));
    $response->assertOk();
    $response->assertSee('Sinta Maharani');
});

// --- H2: label keputusan pendanaan ---
// 17 Des 2026 (1990d9a, temuan bimbingan): kepala kolom diganti dari
// 'Rangkuman Pendanaan (Yayasan)' menjadi 'Keputusan Akhir (dari
// Yayasan)' — kolom itu memang mencatat keputusan akhir Yayasan,
// bukan rangkuman. Label lama tidak boleh muncul lagi.

test('b1: halaman proposal-selesai memakai label keputusan akhir dari Yayasan', function () {
    $pengaju = b1User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b1User('reviewer', ['name' => 'Sinta Maharani']);
    $admin = b1User('admin', ['name' => 'Admin Uji']);
    $skema = b1Skema();
    b1ProposalDenganReview($pengaju, $skema, $reviewer);

    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));
    $response->assertOk();
    $response->assertSee('Keputusan Akhir (dari Yayasan)');
    $response->assertDontSee('Rangkuman Pendanaan (Yayasan)');
    $response->assertDontSee('Keputusan Pendanaan (Yayasan)');
});
