<?php

// Perbaikan temuan uji manual regresi #9 (29 Nov 2026).
//
// Temuan 1 (KRITIS) — dropdown "Status Pendanaan" di /proposal-selesai
// tidak menyimpan keputusan untuk EH-2026-0010 (pilih "Disetujui" →
// tetap "-- Pilih --", tanpa error/toast/dialog; 6× di 3 tab).
// Penyebab terbukti dari kode: alur simpan keputusan bergantung pada
// window.ehibahConfirm (modal Bootstrap dari layouts/app.blade.php).
// Bila CDN Bootstrap di <head> gagal dimuat, `new bootstrap.Modal`
// melempar ReferenceError SEBELUM ehibahConfirm terdefinisi — lalu
// handler change select ikut melempar: modal tidak tampil, form tidak
// terkirim, tanpa pesan apa pun. Endpoint-nya sendiri sehat (test bb6
// + kp sudah membuktikannya); 249e21e tidak mengubah mekanisme ini
// sama sekali (diff membuktikan), jadi ini kerapuhan laten, bukan
// regresi 249e21e. Perbaikan: (a) IIFE ehibahConfirm di layout kini
// null-tolerant — tanpa Bootstrap jatuh ke confirm()/alert() bawaan
// browser; (b) handler change di proposal-selesai mengirim form
// langsung bila ehibahConfirm tidak tersedia. Test di sini mengunci
// ketiganya: endpoint dengan bentuk persis Temuan 1 (2 reviewer,
// skor 413 + 400), guard di HTML, dan (untuk minor b) peringatan
// rekomendasi biaya di form review.
// Helper berprefix t1 agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function t1User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function t1Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function t1Proposal(User $pengaju, array $attrs = []): Proposal
{
    // Form isi-review (t1b) butuh rubrik dari database.
    (new RubrikSeeder)->run();

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji Temuan 1',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => t1Fakultas()->id,
        'status' => 'Review Selesai',
        'biaya' => 5000000,
    ], $attrs));
}

/** Proposal Review Selesai yang sah diputuskan: 2 reviewer + 2 review (skor 413 + 400, seperti EH-2026-0010). */
function t1ProposalSiapDiputuskan(User $pengaju): Proposal
{
    $proposal = t1Proposal($pengaju, ['status' => 'Review Selesai']);
    $reviewer1 = t1User('reviewer', ['name' => 'Reviewer Proposal']);
    $reviewer2 = t1User('reviewer', ['name' => 'Reviewer Proposal 2']);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    foreach ([[$reviewer1, 413], [$reviewer2, 400]] as [$reviewer, $skor]) {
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
            'total_score' => $skor,
            'catatan' => 'Bagus.',
        ]);
    }

    return $proposal;
}

test('t1: keputusan Disetujui tersimpan untuk proposal Review Selesai dengan 2 review (skor 413 + 400)', function () {
    $admin = t1User('admin', ['name' => 'Admin Uji']);
    $pengaju = t1User('pengaju', ['name' => 'Dr. Andi']);
    $proposal = t1ProposalSiapDiputuskan($pengaju);

    $response = $this->actingAs($admin)
        ->from(route('monitoring.reviewSelesai'))
        ->followingRedirects()
        ->patch(route('proposal.keputusan', $proposal->id), [
            'status_pendanaan' => 'Disetujui',
        ]);

    $response->assertOk();
    $response->assertSee('Rangkuman pendanaan berhasil disimpan!');
    expect($proposal->fresh()->status)->toBe('Disetujui')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Disetujui');
});

test('t1: halaman proposal-selesai merender pengaman submit bila ehibahConfirm tidak tersedia', function () {
    $admin = t1User('admin', ['name' => 'Admin Uji']);
    $pengaju = t1User('pengaju', ['name' => 'Dr. Andi']);
    t1ProposalSiapDiputuskan($pengaju);

    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));

    $response->assertOk();
    $response->assertSee('keputusan-select', false);
    // Guard di handler change: tanpa ehibahConfirm, form dikirim langsung.
    $response->assertSee("typeof window.ehibahConfirm !== 'function'", false);
});

test('t1b: form review merender peringatan rekomendasi biaya di atas total RAB', function () {
    $pengaju = t1User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = t1User('reviewer', ['name' => 'Sinta']);
    $proposal = t1Proposal($pengaju, [
        'status' => 'Sedang Direview',
        'biaya' => 5000000,
        'review_deadline' => now()->addDays(5),
    ]);
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertOk();
    $response->assertSee('peringatan-biaya', false);
    $response->assertSee('data-total-rab="5000000"', false);
    $response->assertSee('melebihi total RAB proposal');
});

test('t1a: popup detail skema landing memakai badan scroll terpisah agar footer selalu terlihat', function () {
    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertSee('scheme-modal-body', false);
    $response->assertSee('scheme-modal-footer', false);
});
