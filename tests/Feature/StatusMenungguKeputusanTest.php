<?php

// H4 (Batch 2, revisi pasca-demo LPPM 7 Des 2026): status perantara
// "Menunggu Keputusan" — LPPM meranking proposal yang sudah selesai
// direview, lalu Yayasan memutuskan pendanaannya. Alur:
//   Review Selesai -> Menunggu Keputusan -> Disetujui / Ditolak.
//   (Batch 3: 'Direvisi' dihapus dari pilihan keputusan akhir.)
// Selama menunggu, status_pendanaan tetap 'Proses' (belum diputuskan).
// Helper berprefix smk* agar tidak bentrok dengan test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function smkUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function smkSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function smkProposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    // no_pengajuan sengaja tidak diisi: kolomnya unique, dan nomor
    // pengajuan tidak dipakai oleh tes ini.
    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal untuk diranking',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
        'putaran_review' => 1,
        'biaya' => 1000000,
    ], $attrs));
}

/**
 * Proposal yang sudah selesai direview oleh 2 reviewer — satu-satunya
 * keadaan sah untuk ranking / keputusan pendanaan.
 */
function smkProposalSiapDiputuskan(User $user, Skema $skema, array $attrs = []): Proposal
{
    $proposal = smkProposal($user, $skema, $attrs);

    $reviewer1 = smkUser('reviewer', ['name' => 'Sinta']);
    $reviewer2 = smkUser('reviewer', ['name' => 'Dewi']);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    foreach ([$reviewer1, $reviewer2] as $reviewer) {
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
            'catatan' => 'Bagus.',
        ]);
    }

    return $proposal;
}

test('smk: admin meranking proposal Review Selesai → Menunggu Keputusan, status_pendanaan tetap Proses', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin']);
    $skema = smkSkema();
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal diranking']);

    $response = $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Proposal telah diranking dan menunggu keputusan pendanaan dari Yayasan.');
    expect($proposal->fresh()->status)->toBe('Menunggu Keputusan')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Proses')
        ->and($proposal->fresh()->catatan_revisi)->toBeNull();

    // Pengaju diberitahu bahwa proposalnya kini menunggu Yayasan.
    expect(Notification::where('proposal_id', $proposal->id)
        ->where('title', 'Proposal Menunggu Keputusan Yayasan')
        ->exists())->toBeTrue();
});

test('smk: admin mencatat keputusan akhir Disetujui dari Menunggu Keputusan', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin']);
    $skema = smkSkema();
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal diputuskan Yayasan']);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('success');

    expect($proposal->fresh()->status)->toBe('Menunggu Keputusan');

    $response = $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Disetujui',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success', 'Rangkuman pendanaan berhasil disimpan!');
    expect($proposal->fresh()->status)->toBe('Disetujui')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Disetujui');
});

test('smk: keputusan akhir langsung dari Review Selesai tetap bisa (tanpa regresi)', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin']);
    $skema = smkSkema();
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal diputuskan langsung']);

    $response = $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Disetujui',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Disetujui')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Disetujui');
});

test('smk: ranking dari status selain Review Selesai ditolak', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin']);
    $skema = smkSkema();

    $sedangDireview = smkProposal($pengaju, $skema, ['judul' => 'Proposal masih direview', 'status' => 'Sedang Direview']);
    $draft = smkProposal($pengaju, $skema, ['judul' => 'Proposal draft', 'status' => 'Draft']);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $sedangDireview->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('error');
    expect($sedangDireview->fresh()->status)->toBe('Sedang Direview')
        ->and($sedangDireview->fresh()->status_pendanaan)->toBe('Proses');

    $this->actingAs($admin)->patch(route('proposal.keputusan', $draft->id), [
        'status_pendanaan' => 'Disetujui',
    ])->assertSessionHas('error', 'Rangkuman pendanaan hanya bisa dicatat setelah review selesai (status saat ini: Draft).');
    expect($draft->fresh()->status)->toBe('Draft')
        ->and($draft->fresh()->status_pendanaan)->toBe('Proses');

    // Ranking dua kali juga ditolak — yang sudah diranking tidak
    // bisa diranking lagi.
    $siap = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal sudah diranking']);
    $this->actingAs($admin)->patch(route('proposal.keputusan', $siap->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('success');

    $this->actingAs($admin)->patch(route('proposal.keputusan', $siap->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('error', 'Proposal hanya bisa diranking setelah review selesai (status saat ini: Menunggu Keputusan).');
    expect($siap->fresh()->status)->toBe('Menunggu Keputusan');
});

test('smk: non-admin tidak boleh meranking proposal (403) dan status tidak berubah', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $lppm = smkUser('lppm', ['name' => 'Staf LPPM']);
    $skema = smkSkema();
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal diranking orang lain']);

    $this->actingAs($lppm)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertForbidden();

    $this->actingAs($pengaju)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertForbidden();

    expect($proposal->fresh()->status)->toBe('Review Selesai')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Proses');
});

test('smk: proposal Menunggu Keputusan tetap tampil di halaman Proposal Selesai (admin & LPPM)', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin']);
    $lppm = smkUser('lppm', ['name' => 'Staf LPPM']);
    $skema = smkSkema();
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal menunggu Yayasan XYZ']);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('success');

    $this->actingAs($admin)->get(route('monitoring.reviewSelesai'))
        ->assertOk()
        ->assertViewHas('proposals', fn ($items) => $items->pluck('id')->contains($proposal->id))
        ->assertSee('Proposal menunggu Yayasan XYZ')
        ->assertSee('Menunggu Keputusan');

    $this->actingAs($lppm)->get(route('monitoring.reviewSelesai'))
        ->assertOk()
        ->assertViewHas('proposals', fn ($items) => $items->pluck('id')->contains($proposal->id))
        ->assertSee('Proposal menunggu Yayasan XYZ');
});

test('smk: langkah ranking tercatat di riwayat, tapi bukan sebagai keputusan akhir', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin Utama']);
    $kepala = smkUser('kepala_lppm', ['name' => 'Kepala LPPM']);
    $skema = smkSkema();
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, ['judul' => 'Proposal diranking tercatat']);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('success');

    // Riwayat di halaman tinjau menampilkan langkah ranking apa adanya.
    $this->actingAs($admin)->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Riwayat Rangkuman Pendanaan')
        ->assertSee('Admin mengubah status proposal ID '.$proposal->id.' menjadi: Menunggu Keputusan')
        ->assertSee('Admin Utama');

    // Dashboard Kepala LPPM: kartu "Menunggu Rangkuman" menghitungnya,
    // tapi "Riwayat Rangkuman Pendanaan" tidak menampilkannya sebagai
    // keputusan akhir (status_pendanaan masih 'Proses').
    $this->actingAs($kepala)->get(route('dashboard.kepala-lppm'))
        ->assertOk()
        ->assertViewHas('menungguKeputusan', 1)
        ->assertViewHas('riwayatKeputusan', fn ($items) => ! $items->pluck('id')->contains($proposal->id));
});

test('smk: analitik kepala LPPM menampilkan kolom Menunggu Keputusan dengan hitungannya', function () {
    $pengaju = smkUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = smkUser('admin', ['name' => 'Admin']);
    $kepala = smkUser('kepala_lppm', ['name' => 'Kepala LPPM']);
    $skema = smkSkema();
    $periode = HibahPeriod::create([
        'nama' => 'Periode MK 2026',
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
    ]);
    $proposal = smkProposalSiapDiputuskan($pengaju, $skema, [
        'judul' => 'Proposal analitik menunggu',
        'periode_id' => $periode->id,
    ]);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Menunggu Keputusan',
    ])->assertSessionHas('success');

    // Baris periode: total 1, kolom Menunggu Keputusan (posisi ke-7,
    // setelah Review Selesai, sebelum Hasil Revisi) bernilai 1,
    // sisanya 0.
    $this->actingAs($kepala)->get(route('dashboard.kepala-lppm'))
        ->assertOk()
        ->assertSee('Menunggu Keputusan')
        ->assertSeeInOrder(['Periode MK 2026', '1', '0', '0', '0', '0', '0', '0', '1', '0', '0', '0', '0']);
});
