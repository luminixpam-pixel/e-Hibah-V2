<?php

// G2 (Batch 2, Item 6 — 8 Des 2026): anonimitas pengusul dari
// reviewer, WAJIB per konfirmasi LPPM 8 Des 2026 (sebelumnya
// "dicoba dulu"). Identitas dan substansi proposal terpisah seperti
// BIMA: reviewer hanya melihat substansi (judul + berkas), nama
// ketua/anggota/NIDN diganti label netral "Pengusul". Admin/LPPM
// dan dekan tetap melihat identitas penuh. Helper berprefix
// anon* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Notification;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RubrikSeeder)->run();
});

function anonUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function anonSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

/**
 * Proposal siap-review: ketua + 2 anggota bernama jelas, NIDN
 * ketua terisi, 2 reviewer ditugaskan, berkas substansi terpasang.
 */
function anonProposalSiapReview(User $pengaju, Skema $skema, string $status, array $reviewers): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Pengaruh Kopi terhadap Produktivitas Dosen',
        'nama_ketua' => $pengaju->name,
        'anggota' => ['Dr. Budi Anggota', 'Dr. Citra Anggota'],
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Jurnal nasional',
        'status' => $status,
        'status_pendanaan' => 'Proses',
        'putaran_review' => 1,
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0007',
        'file_path' => 'proposal/contoh.pdf',
        'review_deadline' => now()->addDays(7),
    ]);

    $proposal->reviewers()->sync(collect($reviewers)->pluck('id')->all());

    return $proposal;
}

// --- (a) tinjau: reviewer melihat judul + tautan berkas, bukan identitas ---

test('anon: reviewer di halaman tinjau melihat judul dan tautan berkas tapi bukan nama ketua, anggota, atau NIDN', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Sedang Direview', [$reviewer, $reviewer2]);

    $this->actingAs($reviewer)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee($proposal->judul)
        ->assertSee('Download Proposal')
        ->assertSee('Pengusul')
        ->assertDontSee('Dr. Andi Pengusul')
        ->assertDontSee('Dr. Budi Anggota')
        ->assertDontSee('Dr. Citra Anggota')
        ->assertDontSee('0012345678');
});

// --- (b) isi-review: reviewer tidak melihat nama pengusul ---

test('anon: reviewer di form isi-review tidak melihat nama pengusul', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Sedang Direview', [$reviewer, $reviewer2]);

    $this->actingAs($reviewer)
        ->get(route('reviewer.isi-review', $proposal->id))
        ->assertOk()
        ->assertSee($proposal->judul)
        ->assertSee('Pengusul')
        ->assertDontSee('Dr. Andi Pengusul')
        ->assertDontSee('Dr. Budi Anggota')
        ->assertDontSee('Dr. Citra Anggota');
});

// --- (c) hasil-review: reviewer tidak melihat nama pengusul ---

test('anon: reviewer di halaman hasil-review tidak melihat nama pengusul', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Hasil Revisi', [$reviewer, $reviewer2]);

    $this->actingAs($reviewer)
        ->get(route('monitoring.hasilRevisi'))
        ->assertOk()
        ->assertSee($proposal->judul)
        ->assertDontSee('Dr. Andi Pengusul');
});

// --- (d) dashboard reviewer + daftar perlu-direview: judul saja, tanpa nama pengusul ---

test('anon: dashboard reviewer dan daftar perlu-direview menampilkan judul tanpa nama pengusul', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Sedang Direview', [$reviewer, $reviewer2]);

    $this->actingAs($reviewer)
        ->get(route('dashboard.reviewer'))
        ->assertOk()
        ->assertSee($proposal->judul)
        ->assertDontSee('Dr. Andi Pengusul')
        ->assertDontSee('0012345678');

    $this->actingAs($reviewer)
        ->get(route('monitoring.proposalPerluDireview'))
        ->assertOk()
        ->assertSee($proposal->judul)
        ->assertSee('Pengusul')
        ->assertDontSee('Dr. Andi Pengusul')
        ->assertDontSee('Dr. Budi Anggota')
        ->assertDontSee('Dr. Citra Anggota')
        ->assertDontSee('0012345678');
});

// --- (e) admin tetap melihat identitas penuh di tinjau ---

test('anon: admin di halaman tinjau tetap melihat nama ketua dan anggota', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $admin = anonUser('admin', ['name' => 'Admin LPPM']);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Sedang Direview', [$reviewer, $reviewer2]);

    $this->actingAs($admin)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Dr. Andi Pengusul')
        ->assertSee('Dr. Budi Anggota')
        ->assertSee('Dr. Citra Anggota');
});

// --- (g) dekan tetap melihat identitas (bukan reviewer) ---

test('anon: dekan di halaman tinjau tetap melihat nama ketua dan anggota', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $dekan = anonUser('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => $fakultas->id]);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Sedang Direview', [$reviewer, $reviewer2]);

    $this->actingAs($dekan)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Dr. Andi Pengusul')
        ->assertSee('Dr. Budi Anggota');
});

// --- (f) notifikasi penugasan ke reviewer: judul saja, tanpa nama pengusul ---

test('anon: notifikasi penugasan reviewer berisi judul proposal tanpa nama pengusul', function () {
    $pengaju = anonUser('pengaju', ['name' => 'Dr. Andi Pengusul', 'nidn' => '0012345678']);
    $reviewer1 = anonUser('reviewer', ['name' => 'Rina Reviewer']);
    $reviewer2 = anonUser('reviewer', ['name' => 'Dewi Reviewer']);
    $admin = anonUser('admin', ['name' => 'Admin LPPM']);
    $skema = anonSkema();
    $proposal = anonProposalSiapReview($pengaju, $skema, 'Lolos Verifikasi Fakultas', []);

    $this->actingAs($admin)
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer1->id,
            'reviewer_2' => $reviewer2->id,
            'review_deadline' => now()->addDays(7)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('notifications', [
        'user_id' => $reviewer1->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tugas Review Proposal',
        'type' => 'info',
    ]);

    $notif = Notification::where('user_id', $reviewer1->id)
        ->where('proposal_id', $proposal->id)
        ->where('title', 'Tugas Review Proposal')
        ->firstOrFail();

    expect($notif->message)->toContain($proposal->judul);
    expect($notif->message)->not->toContain('Dr. Andi Pengusul');
    expect($notif->message)->not->toContain('0012345678');
});
