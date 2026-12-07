<?php

// Uji manual #22 Fase A ulang (4 Des 2026): keputusan Direvisi
// menyimpan "Catatan revisi: e" padahal admin mengetik "Perbaiki latar
// belakang", dan satu submit keputusan gagal membuat SEMUA kotak
// catatan di /proposal-selesai terisi nilai lama yang sama. Akar:
// (1) handler change select mengizinkan submit dengan status kosong
// ("-- Pilih --") sehingga validasi gagal dan old() ter-flash;
// (2) old('catatan_revisi') bersifat global antar-baris. Perbaikan:
// guard status kosong di JS + textarea hanya menampilkan nilai
// tersimpan proposal itu. Helper berprefix u22r* agar tidak bentrok
// dengan file test lain.

use App\Models\Fakultas;
use App\Models\Notification;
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

function u22rUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u22rSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function u22rProposalReviewSelesai(User $pengaju, Skema $skema, array $attrs = []): array
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $reviewer1 = u22rUser('reviewer', ['name' => 'Sinta']);
    $reviewer2 = u22rUser('reviewer', ['name' => 'Dewi']);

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

test('u22r: Direvisi dengan catatan "Perbaiki latar belakang" → tersimpan persis + notifikasi memuatnya', function () {
    $pengaju = u22rUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = u22rUser('admin', ['name' => 'Admin']);
    $skema = u22rSkema();
    [$proposal] = u22rProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposal->id), [
        'status_pendanaan' => 'Direvisi',
        'catatan_revisi' => 'Perbaiki latar belakang',
    ])->assertRedirect()->assertSessionHas('success');

    expect($proposal->fresh()->catatan_revisi)->toBe('Perbaiki latar belakang')
        ->and($proposal->fresh()->status_pendanaan)->toBe('Direvisi');

    $notif = Notification::where('user_id', $pengaju->id)
        ->where('title', 'Proposal Perlu Direvisi')->first();
    expect($notif)->not->toBeNull()
        ->and($notif->message)->toContain('Catatan revisi: Perbaiki latar belakang');
});

test('u22r: submit keputusan status kosong + catatan nyasar tidak mengotori baris lain', function () {
    $pengaju = u22rUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = u22rUser('admin', ['name' => 'Admin']);
    $skema = u22rSkema();
    [$proposalA] = u22rProposalReviewSelesai($pengaju, $skema, ['no_pengajuan' => 'EH-2026-0001']);
    [$proposalB] = u22rProposalReviewSelesai($pengaju, $skema, [
        'judul' => 'Proposal kedua untuk diputuskan',
        'no_pengajuan' => 'EH-2026-0002',
    ]);

    // Submit dengan status kosong (dulu lolos dari handler change
    // select) + catatan nyasar: harus gagal validasi, tanpa perubahan.
    $this->actingAs($admin)->patch(route('proposal.keputusan', $proposalA->id), [
        'status_pendanaan' => '',
        'catatan_revisi' => 'NILAI-SPURIOUS-XYZ',
    ])->assertSessionHasErrors('status_pendanaan');

    expect($proposalA->fresh()->status)->toBe('Review Selesai')
        ->and($proposalA->fresh()->catatan_revisi)->toBeNull();

    // Nilai nyasar tidak boleh muncul di halaman mana pun — dulu
    // old('catatan_revisi') yang global menampilkannya di SEMUA baris.
    $this->actingAs($admin)->get(route('monitoring.reviewSelesai'))
        ->assertOk()
        ->assertDontSee('NILAI-SPURIOUS-XYZ');
});
