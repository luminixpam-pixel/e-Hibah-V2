<?php

use App\Http\Controllers\ProposalReviewerController;
use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\ProposalMember;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function f3User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f3Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function f3ProposalDikirim(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal lama',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'biaya' => 1000000,
    ], $attrs));
}

test('dekan fakultas mengesahkan proposal: status jadi Lolos Verifikasi Fakultas + pengesahan tercatat + notifikasi ke pengaju', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $dekan = f3User('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => $fakultas->id]);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Lolos',
            'catatan' => 'Berkas lengkap.',
            'pernyataan_tanggung_jawab' => '1',
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas')
        ->and($proposal->fresh()->disahkan_dekan_oleh)->toBe('Dekan FTI')
        ->and($proposal->fresh()->disahkan_dekan_pada)->not->toBeNull();

    $this->assertDatabaseHas('verifications', [
        'proposal_id' => $proposal->id,
        'verifikator_id' => $dekan->id,
        'hasil' => 'Lolos',
        'pernyataan_tanggung_jawab' => true,
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $pengaju->id,
        'proposal_id' => $proposal->id,
        'title' => 'Proposal Lolos Verifikasi Fakultas',
    ]);
});

test('dekan fakultas mengembalikan proposal dengan alasan: status jadi Revisi Verifikasi Fakultas', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $dekan = f3User('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => $fakultas->id]);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Revisi',
            'catatan' => 'File RAB belum dilampirkan.',
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Revisi Verifikasi Fakultas');

    $this->assertDatabaseHas('verifications', [
        'proposal_id' => $proposal->id,
        'hasil' => 'Revisi',
        'catatan' => 'File RAB belum dilampirkan.',
    ]);
    $this->assertDatabaseHas('notifications', [
        'user_id' => $pengaju->id,
        'proposal_id' => $proposal->id,
        'title' => 'Proposal Perlu Revisi Verifikasi Fakultas',
    ]);
});

test('pengembalian tanpa alasan ditolak validasi', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $dekan = f3User('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => $fakultas->id]);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), ['hasil' => 'Revisi']);

    $response->assertSessionHasErrors('catatan');
    expect($proposal->fresh()->status)->toBe('Dikirim');
    $this->assertDatabaseCount('verifications', 0);
});

test('pengaju tidak bisa memverifikasi proposal', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema);

    $this->actingAs($pengaju)
        ->post(route('verifikasi.store', $proposal->id), ['hasil' => 'Lolos'])
        ->assertForbidden();
});

test('proposal yang sudah diverifikasi tidak bisa diverifikasi lagi', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $dekan = f3User('dekan', ['name' => 'Dekan FTI', 'fakultas_id' => $fakultas->id]);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema);

    $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), ['hasil' => 'Lolos', 'pernyataan_tanggung_jawab' => '1']);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), ['hasil' => 'Revisi', 'catatan' => 'Terlambat.']);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas');
    $this->assertDatabaseCount('verifications', 1);
});

test('pengaju bisa kirim ulang proposal Revisi Verifikasi Fakultas tanpa makan kuota baru', function () {
    Storage::fake('public');
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $skema = f3Skema(['kuota' => 1]);
    $fakultas = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $proposal = f3ProposalDikirim($pengaju, $skema, [
        'judul' => 'Proposal revisi admin',
        'status' => 'Revisi Verifikasi Fakultas',
        'file_path' => 'proposal_files/lama.pdf',
    ]);

    $response = $this->actingAs($pengaju)->put(route('proposal.update', $proposal->id), [
        'aksi' => 'submit',
        'judul' => 'Proposal revisi admin',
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
    ]);

    // L14 (uji manual #20): update() mengarahkan semua jalur
    // (kirim, kirim revisi, simpan draft) ke proposal.index.
    $response->assertRedirect(route('proposal.index'));
    expect($proposal->fresh()->status)->toBe('Dikirim');
});

test('halaman plotting LPPM menampilkan proposal lolos verifikasi fakultas', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $skema = f3Skema();
    f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal lolos', 'status' => 'Lolos Verifikasi Fakultas']);
    $dikirim = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal masih dikirim', 'status' => 'Dikirim']);

    $response = $this->actingAs($lppm)->get(route('lppm.plotting'));

    $response->assertOk();
    $response->assertSee('Proposal lolos');
    // Judul proposal hanya dirender ke script kalender layout pada halaman
    // kalender (monitoring.kalender), jadi di halaman plotting judul proposal
    // yang masih Dikirim tidak boleh muncul sama sekali.
    $response->assertDontSee('Proposal masih dikirim');
    $response->assertDontSee(route('proposal.assignReviewer', $dikirim->id));

    // Bukan LPPM tidak boleh membuka plotting.
    $this->actingAs($pengaju)->get(route('lppm.plotting'))->assertForbidden();
});

test('matching reviewer mengurutkan bidang cocok dulu dan mengeluarkan pengusul serta anggota', function () {
    $fakultasTI = Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
    $fakultasKedokteran = Fakultas::create(['nama_fakultas' => 'Fakultas Kedokteran']);
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi', 'bidang_keahlian' => 'Sistem Informasi', 'fakultas_id' => $fakultasTI->id]);
    $anggota = f3User('pengaju', ['name' => 'Budi Santoso']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal matching', 'status' => 'Lolos Verifikasi Fakultas']);

    ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $anggota->id,
        'peran' => 'Anggota',
        'status_konfirmasi' => 'Diterima',
    ]);

    $cocok = f3User('reviewer', ['name' => 'Sinta', 'bidang_keahlian' => 'Sistem Informasi', 'fakultas_id' => $fakultasTI->id]);
    $tidakCocok = f3User('reviewer', ['name' => 'Dewi', 'bidang_keahlian' => 'Kedokteran', 'fakultas_id' => $fakultasKedokteran->id]);
    f3User('reviewer', ['name' => 'Agus']);

    $kandidat = (new ProposalReviewerController)->candidatesFor($proposal->fresh());

    expect($kandidat)->toHaveCount(3);
    expect($kandidat->first()['user']->id)->toBe($cocok->id)
        ->and($kandidat->first()['skor'])->toBe(3)
        ->and($kandidat->first()['alasan'])->toContain('Bidang cocok', 'Fakultas sama');
    expect($kandidat->pluck('user.id')->all())->not->toContain($pengaju->id, $anggota->id);
    expect($kandidat->firstWhere('user.id', $tidakCocok->id)['skor'])->toBe(0);
});

test('LPPM menugaskan 2 reviewer: status jadi Sedang Direview + reviewer diberi notifikasi', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    $response = $this->actingAs($lppm)
        ->post(route('proposal.assignReviewer', $proposal->id), [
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
    $this->assertDatabaseHas('notifications', [
        'user_id' => $reviewer1->id,
        'proposal_id' => $proposal->id,
        'title' => 'Tugas Review Proposal',
    ]);
});

test('anggota tim tidak bisa ditugaskan sebagai reviewer proposalnya sendiri', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $anggota = f3User('pengaju', ['name' => 'Budi Santoso']);
    $reviewer = f3User('reviewer', ['name' => 'Sinta']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    ProposalMember::create([
        'proposal_id' => $proposal->id,
        'user_id' => $anggota->id,
        'peran' => 'Anggota',
        'status_konfirmasi' => 'Diterima',
    ]);

    $response = $this->actingAs($lppm)
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $anggota->id,
            'reviewer_2' => $reviewer->id,
            'review_deadline' => now()->addWeek()->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas');
    $this->assertDatabaseCount('proposal_reviewers', 0);
});

test('dasbor LPPM menampilkan progres review 1 dari 2', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal pantau', 'status' => 'Sedang Direview']);

    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer1->id,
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

    $response = $this->actingAs($lppm)->get(route('dashboard.lppm'));

    $response->assertOk();
    $response->assertSee('Proposal pantau');
    $response->assertSee('1 dari 2');
    $response->assertSee('50%');
});

test('penugasan reviewer yang sama ditolak dan pesannya tampil di halaman plotting', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $reviewer = f3User('reviewer', ['name' => 'Sinta']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    // Sebelumnya penolakan ini tidak terlihat di halaman plotting (tidak ada
    // pesan error), sehingga penugasan tampak gagal diam-diam.
    $response = $this->actingAs($lppm)
        ->from(route('lppm.plotting'))
        ->followingRedirects()
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer->id,
            'reviewer_2' => $reviewer->id,
            'review_deadline' => now()->addWeek()->format('Y-m-d\\TH:i'),
        ]);

    $response->assertOk();
    $response->assertSee('Reviewer 1 dan 2 tidak boleh orang yang sama.');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas');
    $this->assertDatabaseCount('proposal_reviewers', 0);
});

test('halaman plotting memperingatkan bila kandidat reviewer kurang dari 2', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    f3User('reviewer', ['name' => 'Sinta']);
    $skema = f3Skema();
    f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    $response = $this->actingAs($lppm)->get(route('lppm.plotting'));

    $response->assertOk();
    $response->assertSee('Kandidat reviewer hanya 1 orang');
    $response->assertSee('penugasan butuh 2 reviewer berbeda');
});

// --- T5: penggantian reviewer dari proposal Sedang Direview ---

test('t5: admin bisa mengganti reviewer proposal Sedang Direview bila belum ada review masuk', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $admin = f3User('admin', ['name' => 'Admin']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $reviewer3 = f3User('reviewer', ['name' => 'Agus']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal ganti reviewer', 'status' => 'Sedang Direview', 'review_deadline' => now()->addWeek()]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $response = $this->actingAs($admin)
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer1->id,
            'reviewer_2' => $reviewer3->id,
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Sedang Direview');
    expect($proposal->fresh()->reviewers->pluck('id')->sort()->values()->all())
        ->toBe(collect([$reviewer1->id, $reviewer3->id])->sort()->values()->all());
});

test('t5: penggantian reviewer yang sudah mengirim review ditolak', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $admin = f3User('admin', ['name' => 'Admin']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $reviewer3 = f3User('reviewer', ['name' => 'Agus']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal ganti reviewer', 'status' => 'Sedang Direview', 'review_deadline' => now()->addWeek()]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer1->id,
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

    $response = $this->actingAs($admin)
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer3->id,
            'reviewer_2' => $reviewer2->id,
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Sedang Direview');
    expect($proposal->fresh()->reviewers->pluck('id')->sort()->values()->all())
        ->toBe(collect([$reviewer1->id, $reviewer2->id])->sort()->values()->all());
});

test('t5: pengajuan ulang pasangan reviewer yang sama tetap diizinkan (hanya ubah tenggat)', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $admin = f3User('admin', ['name' => 'Admin']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal ganti reviewer', 'status' => 'Sedang Direview', 'review_deadline' => now()->addWeek()]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer1->id,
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

    $response = $this->actingAs($admin)
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer1->id,
            'reviewer_2' => $reviewer2->id,
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->review_deadline->greaterThan(now()->addWeek()))->toBeTrue();
});

test('t5: perpanjangan tenggat tetap berfungsi untuk proposal Sedang Direview', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $admin = f3User('admin', ['name' => 'Admin']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal perpanjang', 'status' => 'Sedang Direview', 'review_deadline' => now()->addWeek()]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);
    $tenggatLama = $proposal->review_deadline;

    $response = $this->actingAs($admin)
        ->post(route('proposal.perpanjangTenggat', $proposal->id), [
            'review_deadline' => now()->addWeeks(2)->format('Y-m-d\\TH:i'),
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->review_deadline->greaterThan($tenggatLama))->toBeTrue();
    expect($proposal->fresh()->reviewers->pluck('id')->sort()->values()->all())
        ->toBe(collect([$reviewer1->id, $reviewer2->id])->sort()->values()->all());
});

// --- T7: label ID reviewer, batas tenggat, peringatan kandidat > 10 ---

test('t7: label opsi reviewer di plotting memuat ID', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $reviewer = f3User('reviewer', ['name' => 'Sinta']);
    $skema = f3Skema();
    f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    $response = $this->actingAs($lppm)->get(route('lppm.plotting'));

    $response->assertOk();
    $response->assertSee('Sinta (ID '.$reviewer->id.')');
});

test('t7: tenggat dengan tahun tak wajar ditolak validasi', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    $response = $this->actingAs($lppm)
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer1->id,
            'reviewer_2' => $reviewer2->id,
            'review_deadline' => '2030-01-01T10:00',
        ]);

    $response->assertSessionHasErrors('review_deadline');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas');
});

test('t7: penolakan tenggat 2030 tampil sebagai pesan error di halaman plotting (temuan B uji #14)', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    // followingRedirects: uji ujung-ke-ujung — pesan validasi harus
    // TERLIHAT di halaman plotting setelah redirect, bukan hanya ada
    // di session (itu sudah diuji test t7 di atas). Temuan B uji #14:
    // penolakan terlihat "senyap" + form ter-reset kosong di browser.
    $response = $this->actingAs($lppm)->followingRedirects()
        ->from(route('lppm.plotting'))
        ->post(route('proposal.assignReviewer', $proposal->id), [
            'reviewer_1' => $reviewer1->id,
            'reviewer_2' => $reviewer2->id,
            'review_deadline' => '2030-01-01T10:00',
        ]);

    $response->assertOk();
    $response->assertSee('Tenggat waktu tidak boleh lebih dari 2 tahun dari sekarang.');
    // Nilai yang diketik tetap terisi (old input) — form tidak kosong.
    $response->assertSee('2030-01-01T10:00');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas');
});

test('t7: input tenggat plotting punya batas maks 2 tahun di browser (temuan B uji #14)', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    f3User('reviewer', ['name' => 'Sinta']);
    $skema = f3Skema();
    f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    $response = $this->actingAs($lppm)->get(route('lppm.plotting'));

    $response->assertOk();
    expect($response->getContent())->toMatch('/name="review_deadline"[^>]*max="20\d{2}-\d{2}-\d{2}T\d{2}:\d{2}"/');
});

test('t7: penolakan tenggat 2030 di perlu-direview membuka form dan menampilkan pesan (temuan B uji #14)', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $admin = f3User('admin', ['name' => 'Admin']);
    $reviewer1 = f3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f3User('reviewer', ['name' => 'Dewi']);
    $skema = f3Skema();
    $proposal = f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal perlu-direview', 'status' => 'Sedang Direview', 'review_deadline' => now()->addWeek()]);
    // Tenggat lama diambil dari model SETELAH create (bukan dari
    // now() mentah): kolom dateTime tanpa presisi fraksional
    // memangkas mikrodetik saat round-trip DB, sedangkan now()
    // membawa mikrodetik — equalTo() membandingkan sampai
    // mikrodetik dan akan false padahal nilai sama. Pola yang sama
    // dipakai PerpanjangTenggatTest (8 test).
    $tenggatLama = $proposal->review_deadline->copy();
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    // Submit lewat form Perpanjang Tenggat dengan tahun tak wajar.
    $response = $this->actingAs($admin)->followingRedirects()
        ->from(route('monitoring.proposalPerluDireview'))
        ->post(route('proposal.perpanjangTenggat', $proposal->id), [
            'review_deadline' => '2030-01-01T10:00',
        ]);

    $response->assertOk();
    $response->assertSee('Tenggat waktu tidak boleh lebih dari 2 tahun dari sekarang.');
    // Nilai yang diketik tetap terisi (old input) + wadah form tidak
    // lagi d-none — pesan inline terlihat tanpa klik toggle dulu.
    $response->assertSee('2030-01-01T10:00');
    expect($response->getContent())->not->toContain('id="form-'.$proposal->id.'" class="d-none');
    expect($proposal->fresh()->review_deadline->equalTo($tenggatLama))->toBeTrue();
    expect($proposal->fresh()->status)->toBe('Sedang Direview');
});

test('t7: halaman plotting memperingatkan bila kandidat lebih dari 10', function () {
    $pengaju = f3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = f3User('lppm', ['name' => 'Lppm']);
    for ($i = 1; $i <= 11; $i++) {
        f3User('reviewer', ['name' => 'Reviewer '.$i]);
    }
    $skema = f3Skema();
    f3ProposalDikirim($pengaju, $skema, ['judul' => 'Proposal plotting', 'status' => 'Lolos Verifikasi Fakultas']);

    $response = $this->actingAs($lppm)->get(route('lppm.plotting'));

    $response->assertOk();
    $response->assertSee('Menampilkan 10 dari 11 kandidat');
});
