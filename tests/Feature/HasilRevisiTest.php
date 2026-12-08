<?php

// F2 (keputusan user 1 Des 2026): revisi pengaju dikembalikan ke
// reviewer yang sama untuk dinilai kembali (putaran penilaian).
// Helper berprefix hr* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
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

function hrUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function hrSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function hrProposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji hasil revisi',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Direvisi',
        'status_pendanaan' => 'Direvisi',
        'file_path' => 'proposal_files/lama.pdf',
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0001',
    ], $attrs));
}

function hrPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

/**
 * Review putaran 1 (skor 1 semua kriteria → total 100) untuk
 * proposal yang sudah dinilai sebelum direvisi.
 */
function hrReviewPutaran1(Proposal $proposal, User $reviewer): Review
{
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();

    return Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'putaran' => 1,
        'rubrik_id' => $rubrik->id,
        'nilai_1' => 1,
        'nilai_2' => 1,
        'nilai_3' => 1,
        'nilai_4' => 1,
        'total_score' => 100,
        'catatan' => 'Perlu perbaikan.',
    ]);
}

/**
 * Payload submit review putaran baru: nilai[<kriteria_id>] dari
 * rubrik penelitian, skor mengikuti urutan kriteria.
 */
function hrPayloadReview(array $skor, array $attrs = []): array
{
    $kriterias = Rubrik::where('track', 'penelitian')->firstOrFail()
        ->kriteriaAktif()->get();

    $nilai = [];

    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 4;
    }

    // G3 (Batch 1): komentar reviewer wajib, minimal 20 karakter.
    return array_merge(['nilai' => $nilai, 'komentar' => 'Komentar review uji, minimal dua puluh karakter.'], $attrs);
}

/**
 * Proposal 'Hasil Revisi' lengkap: 2 reviewer ditugaskan, keduanya
 * sudah menilai di putaran 1 (total 100).
 */
function hrProposalHasilRevisi(User $pengaju, Skema $skema): array
{
    $reviewer1 = hrUser('reviewer', ['name' => 'Sinta']);
    $reviewer2 = hrUser('reviewer', ['name' => 'Dewi']);
    $proposal = hrProposal($pengaju, $skema, [
        'status' => 'Hasil Revisi',
        'review_deadline' => now()->subDay(),
    ]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);
    hrReviewPutaran1($proposal, $reviewer1);
    hrReviewPutaran1($proposal, $reviewer2);

    return [$proposal, $reviewer1, $reviewer2];
}

// --- Kaki 1: pengaju mengirim revisi (Direvisi → Hasil Revisi) ---

test('hr: pengaju bisa edit dan kirim revisi proposal Direvisi menjadi Hasil Revisi', function () {
    hrPeriodeAktif();
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = hrSkema();
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $proposal = hrProposal($pengaju, $skema);

    $response = $this->actingAs($pengaju)
        ->put(route('proposal.update', $proposal->id), [
            'aksi' => 'submit',
            'judul' => 'Proposal uji hasil revisi',
            'nama_ketua' => 'Dr. Andi',
            'fakultas_prodi' => $fakultas->id,
            'skema_id' => $skema->id,
            'target_luaran' => 'Buku ajar',
            // RAB patuh batas per bucket (penelitian): Honor 20%,
            // ATK 55%, Perjalanan 15%, Publikasi 10% dari Rp6jt.
            'rab' => [
                ['nama_komponen' => 'Honorarium', 'jumlah' => 1200000, 'keterangan' => ''],
                ['nama_komponen' => 'ATK', 'jumlah' => 3300000, 'keterangan' => ''],
                ['nama_komponen' => 'Perjalanan Dinas', 'jumlah' => 900000, 'keterangan' => ''],
                ['nama_komponen' => 'Publikasi', 'jumlah' => 600000, 'keterangan' => ''],
            ],
            'anggota' => [],
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Hasil Revisi')
        // Nomor pengajuan lama dipertahankan (bukan nomor baru).
        ->and($proposal->fresh()->no_pengajuan)->toBe('EH-2026-0001');
});

test('hr: kirim revisi dari daftar mengubah Direvisi menjadi Hasil Revisi', function () {
    hrPeriodeAktif();
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = hrSkema();
    $proposal = hrProposal($pengaju, $skema);

    $response = $this->actingAs($pengaju)
        ->post(route('proposal.kirim', $proposal->id));

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Hasil Revisi')
        ->and($proposal->fresh()->no_pengajuan)->toBe('EH-2026-0001');
});

test('hr: proposal Disetujui tetap tidak bisa diedit', function () {
    hrPeriodeAktif();
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = hrSkema();
    $proposal = hrProposal($pengaju, $skema, ['status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);

    $response = $this->actingAs($pengaju)
        ->put(route('proposal.update', $proposal->id), [
            'aksi' => 'submit',
            'judul' => 'Proposal uji hasil revisi',
            'nama_ketua' => 'Dr. Andi',
            'fakultas_prodi' => $proposal->fakultas_prodi,
            'skema_id' => $skema->id,
            'target_luaran' => 'Buku ajar',
            'rab' => [],
            'anggota' => [],
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Disetujui');
});

// --- Kaki 2: kembalikan ke reviewer ---

test('hr: admin mengembalikan Hasil Revisi ke reviewer yang sama dengan tenggat baru', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $skema = hrSkema();
    [$proposal, $reviewer1, $reviewer2] = hrProposalHasilRevisi($pengaju, $skema);

    $response = $this->actingAs($admin)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Sedang Direview')
        ->and($proposal->fresh()->putaran_review)->toBe(2)
        ->and($proposal->fresh()->reviewers->pluck('id')->sort()->values()->all())
        ->toBe(collect([$reviewer1->id, $reviewer2->id])->sort()->values()->all())
        // Review putaran 1 dipertahankan sebagai riwayat.
        ->and(Review::where('proposal_id', $proposal->id)->count())->toBe(2)
        ->and(Review::where('proposal_id', $proposal->id)->where('putaran', 1)->count())->toBe(2);
});

test('hr: pengembalian ditolak bila status bukan Hasil Revisi', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $skema = hrSkema();
    // 'Proses' = belum ada keputusan pendanaan; null tidak valid
    // (kolom status_pendanaan NOT NULL, default 'Proses').
    $proposal = hrProposal($pengaju, $skema, ['status' => 'Sedang Direview', 'status_pendanaan' => 'Proses']);

    $response = $this->actingAs($admin)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Sedang Direview')
        ->and($proposal->fresh()->putaran_review)->toBe(1);
});

test('hr: pengembalian ditolak bila reviewer kurang dari 2 orang', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $reviewer1 = hrUser('reviewer', ['name' => 'Sinta']);
    $skema = hrSkema();
    $proposal = hrProposal($pengaju, $skema, ['status' => 'Hasil Revisi']);
    $proposal->reviewers()->sync([$reviewer1->id]);

    $response = $this->actingAs($admin)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Hasil Revisi');
});

test('hr: pengembalian ditolak bila tenggat lewat 2 tahun', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $skema = hrSkema();
    [$proposal] = hrProposalHasilRevisi($pengaju, $skema);

    $response = $this->actingAs($admin)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => '2030-01-01T10:00',
        ]);

    $response->assertSessionHasErrors('review_deadline');
    expect($proposal->fresh()->status)->toBe('Hasil Revisi');
});

test('hr: pengaju tidak bisa mengembalikan proposal ke reviewer', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $skema = hrSkema();
    [$proposal] = hrProposalHasilRevisi($pengaju, $skema);

    $this->actingAs($pengaju)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ])
        ->assertForbidden();
});

// --- Kaki 3: penilaian ulang putaran 2 ---

test('hr: reviewer menilai ulang di putaran 2 dan keputusan bisa diambil lagi', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $skema = hrSkema();
    [$proposal, $reviewer1, $reviewer2] = hrProposalHasilRevisi($pengaju, $skema);

    $this->actingAs($admin)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ])
        ->assertSessionHas('success');

    // Form review terbuka lagi untuk reviewer yang sudah menilai
    // di putaran 1 (sebelum perbaikan: "sudah mengirim review").
    $this->actingAs($reviewer1)
        ->get(route('reviewer.isi-review', $proposal->id))
        ->assertOk();

    // Reviewer 1 menilai ulang: proposal BELUM Review Selesai —
    // review putaran 1 tidak dihitung (regression test utama F2).
    $this->actingAs($reviewer1)
        ->post(route('review.simpan', $proposal->id), hrPayloadReview([4, 4, 4, 4]))
        ->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Sedang Direview');

    // Guard sekali-per-putaran tetap berlaku: submit kedua di
    // putaran yang sama ditolak.
    $this->actingAs($reviewer1)
        ->post(route('review.simpan', $proposal->id), hrPayloadReview([4, 4, 4, 4]))
        ->assertSessionHas('error');
    expect(Review::where('proposal_id', $proposal->id)->where('putaran', 2)->count())->toBe(1);

    // Reviewer 2 menilai ulang → Review Selesai, lalu admin
    // memutuskan lagi.
    $this->actingAs($reviewer2)
        ->post(route('review.simpan', $proposal->id), hrPayloadReview([4, 4, 4, 4]))
        ->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Review Selesai');

    $this->actingAs($admin)
        ->patch(route('proposal.keputusan', $proposal->id), ['status_pendanaan' => 'Disetujui'])
        ->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Disetujui');
});

test('hr: rata-rata di halaman proposal-selesai memakai putaran berjalan saja', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $skema = hrSkema();
    [$proposal, $reviewer1, $reviewer2] = hrProposalHasilRevisi($pengaju, $skema);

    $this->actingAs($admin)
        ->post(route('proposal.kembalikanKeReviewer', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    // Putaran 2: skor 4 semua kriteria → total 400 per reviewer.
    $this->actingAs($reviewer1)
        ->post(route('review.simpan', $proposal->id), hrPayloadReview([4, 4, 4, 4]));
    $this->actingAs($reviewer2)
        ->post(route('review.simpan', $proposal->id), hrPayloadReview([4, 4, 4, 4]));

    expect($proposal->fresh()->status)->toBe('Review Selesai');

    // Rata-rata putaran 2 = 400.00; bila review putaran 1 (100)
    // ikut dihitung, rata-ratanya jadi 250.00.
    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));

    $response->assertOk();
    $response->assertSee('400.00');
    $response->assertDontSee('250.00');
});

// --- Tombol "Revisi" di /hasil-review (temuan C uji #17) ---
// Tombol itu mengarah ke proposal.edit, sedangkan edit() menolak
// status 'Hasil Revisi' (hanya Draft, Revisi Verifikasi Fakultas, Direvisi
// yang boleh diedit) — jadi tombol tidak bisa berfungsi untuk satu
// pun baris yang ditampilkan halaman ini, karena halaman hanya
// memuat proposal berstatus 'Hasil Revisi'. Tombol dihapus;
// Download tetap dipertahankan.

test('hr: halaman hasil-review tidak lagi menampilkan tombol edit Revisi, Download tetap ada', function () {
    $pengaju = hrUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = hrUser('admin', ['name' => 'Admin']);
    $skema = hrSkema();
    [$proposal] = hrProposalHasilRevisi($pengaju, $skema);

    $response = $this->actingAs($admin)->get(route('monitoring.hasilRevisi'));

    $response->assertOk();
    $response->assertSee('Proposal uji hasil revisi');
    $response->assertDontSee(route('proposal.edit', $proposal->id));
    $response->assertSee(route('proposal.download', $proposal->id));
});
