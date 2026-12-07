<?php

// Batch 2 uji manual #20 (3 Des 2026): M4 notifikasi keputusan,
// M2/M3 menu + teks petunjuk Hasil Review, L4 komentar tiap
// reviewer di dashboard, L5 blok rekomendasi biaya, Nama Ketua
// di form buat. Helper berprefix b2* agar tidak bentrok dengan
// file test lain.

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

function b2User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function b2Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function b2ProposalReviewSelesai(User $pengaju, Skema $skema, array $catatanPerReviewer = []): array
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $reviewer1 = b2User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = b2User('reviewer', ['name' => 'Dewi']);

    $proposal = Proposal::create([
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
    ]);

    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();
    foreach ([$reviewer1, $reviewer2] as $i => $reviewer) {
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
            'catatan' => $catatanPerReviewer[$i] ?? 'Perlu perbaikan metode.',
        ]);
    }

    return [$proposal, $reviewer1, $reviewer2];
}

// --- M4: notifikasi keputusan pendanaan ---

test('b2: keputusan Disetujui mengirim notifikasi sukses ke pemilik proposal', function () {
    $pengaju = b2User('pengaju', ['name' => 'Dr. Andi']);
    $admin = b2User('admin', ['name' => 'Admin']);
    $skema = b2Skema();
    [$proposal] = b2ProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Disetujui',
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('notifications', [
        'user_id' => $pengaju->id,
        'proposal_id' => $proposal->id,
        'title' => 'Proposal Disetujui',
        'type' => 'success',
    ]);
});

test('b2: keputusan Direvisi mengirim notifikasi berisi catatan revisi', function () {
    $pengaju = b2User('pengaju', ['name' => 'Dr. Andi']);
    $admin = b2User('admin', ['name' => 'Admin']);
    $skema = b2Skema();
    [$proposal] = b2ProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Direvisi',
        'catatan_revisi' => 'Perbaiki latar belakang.',
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('notifications', [
        'user_id' => $pengaju->id,
        'proposal_id' => $proposal->id,
        'title' => 'Proposal Perlu Direvisi',
        'type' => 'warning',
    ]);
    expect(\App\Models\Notification::where('user_id', $pengaju->id)->where('title', 'Proposal Perlu Direvisi')->first()->message)
        ->toContain('Perbaiki latar belakang.');
});

test('b2: keputusan Ditolak mengirim notifikasi warning ke pemilik proposal', function () {
    $pengaju = b2User('pengaju', ['name' => 'Dr. Andi']);
    $admin = b2User('admin', ['name' => 'Admin']);
    $skema = b2Skema();
    [$proposal] = b2ProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Ditolak',
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('notifications', [
        'user_id' => $pengaju->id,
        'proposal_id' => $proposal->id,
        'title' => 'Proposal Ditolak',
        'type' => 'warning',
    ]);
});

// --- M5: item notifikasi bisa diklik (daftar server-render di dashboard) ---

test('b2: daftar notifikasi di dashboard pengaju menautkan notifikasi ber-proposal ke halaman tinjau', function () {
    $pengaju = b2User('pengaju', ['name' => 'Dr. Andi']);
    $admin = b2User('admin', ['name' => 'Admin']);
    $skema = b2Skema();
    [$proposal] = b2ProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Disetujui',
    ])->assertRedirect();

    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertSee('Proposal Disetujui', false)
        ->assertSee(route('proposal.tinjau', $proposal->id), false);
});

// --- M2/M3: navigasi Hasil Review ---

test('b2: menu Hasil Review tampil di sidebar admin dan LPPM tidak boleh membuka halamannya', function () {
    $admin = b2User('admin', ['name' => 'Admin']);
    $lppm = b2User('lppm', ['name' => 'Staf LPPM']);

    $this->actingAs($admin)->get(route('admin.hasil-review'))
        ->assertOk()
        ->assertSee('Hasil Review', false)
        ->assertSee('/admin/hasil-review', false);

    $this->actingAs($lppm)->get(route('admin.hasil-review'))->assertForbidden();
});

test('b2: /hasil-review menjelaskan hanya memuat Hasil Revisi dan mengarahkan keputusan ke Proposal Selesai', function () {
    $admin = b2User('admin', ['name' => 'Admin']);

    $this->actingAs($admin)->get(route('monitoring.hasilRevisi'))
        ->assertOk()
        ->assertSee('hanya memuat proposal berstatus Hasil Revisi', false)
        ->assertDontSee('Berikut daftar seluruh proposal yang telah selesai direview.', false)
        ->assertSee('Proposal Selesai', false);
});

// --- L4: komentar tiap reviewer di dashboard pengaju ---

test('b2: dashboard pengaju menampilkan komentar terbaru tiap reviewer, bukan hanya satu', function () {
    $pengaju = b2User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b2Skema();
    [$proposal] = b2ProposalReviewSelesai($pengaju, $skema, [
        'Metode perlu diperbaiki.',
        'Anggaran kurang rinci.',
    ]);

    $this->actingAs($pengaju)->get(route('dashboard.pengaju'))
        ->assertOk()
        ->assertSee('Komentar reviewer: Metode perlu diperbaiki.')
        ->assertSee('Komentar reviewer: Anggaran kurang rinci.');
});

// --- L5: blok rekomendasi biaya disembunyikan bila kosong ---

test('b2: halaman tinjau menyembunyikan blok rekomendasi biaya bila tidak ada review yang mengisinya', function () {
    $pengaju = b2User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = b2User('reviewer', ['name' => 'Sinta']);
    $skema = b2Skema();
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal tanpa rekomendasi biaya',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
    ]);

    Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'nilai_1' => 4,
        'nilai_2' => 4,
        'nilai_3' => 4,
        'nilai_4' => 4,
        'total_score' => 400,
        'rekomendasi_biaya' => null,
    ]);

    $this->actingAs($pengaju)->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertDontSee('Rekomendasi Biaya Reviewer')
        ->assertDontSee('tidak ada rekomendasi');
});

// --- Nama Ketua: form buat terisi otomatis dari akun (E1, Batch 1) ---
// Dulu (uji manual #20) form buat TIDAK boleh terisi nama akun;
// revisi pasca-demo LPPM 7 Des 2026 (E1) membaliknya: nama ketua
// diisi otomatis dari akun login dan readonly.

test('b2: form buat proposal menampilkan nama ketua terisi otomatis dari akun login (readonly)', function () {
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    $pengaju = b2User('pengaju', ['name' => 'Dosen Pengaju']);

    $this->actingAs($pengaju)->get(route('proposal.create'))
        ->assertOk()
        ->assertSee('id="nama_ketua"', false)
        ->assertSee('value="Dosen Pengaju"', false)
        ->assertSee('readonly', false)
        ->assertSee('Diisi otomatis dari akun Anda');
});
