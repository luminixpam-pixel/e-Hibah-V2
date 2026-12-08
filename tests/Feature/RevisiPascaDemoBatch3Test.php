<?php

// Batch 3 (revisi pasca-demo LPPM 7 Des 2026, diputuskan user 8 Des 2026):
// verifikasi fakultas oleh Dekan (verifikator dihapus), status baru
// "Lolos/Revisi Verifikasi Fakultas", pengesahan Dekan + Kepala LPPM,
// review PkM 2 putaran, dan keputusan akhir tanpa 'Direvisi'.
// Ambang putaran 2 PkM: rata-rata skor putaran 1 < 65 (6,5 skala 10)
// — PERLU KONFIRMASI LPPM (lihat Proposal::AMBANG_SKOR_PUTARAN_KEDUA_PKM).
// Helper berprefix b3* agar tidak bentrok dengan file test lain.

use App\Models\ActivityLog;
use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Rubrik;
use App\Models\Setting;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\RubrikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RubrikSeeder)->run();
});

function b3User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function b3Fakultas(string $nama = 'Fakultas Teknologi Informasi'): Fakultas
{
    return Fakultas::create(['nama_fakultas' => $nama]);
}

function b3Dekan(Fakultas $fakultas, string $nama = 'Dekan FTI'): User
{
    return b3User('dekan', ['name' => $nama, 'fakultas_id' => $fakultas->id]);
}

function b3Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function b3Proposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? b3Fakultas();

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji Batch 3',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'biaya' => 1000000,
        'no_pengajuan' => 'EH-2026-0001',
    ], $attrs));
}

function b3ProposalReviewSelesai(User $pengaju, Skema $skema, int $skorPutaran1 = 50, array $attrs = []): array
{
    $reviewer1 = b3User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = b3User('reviewer', ['name' => 'Dewi']);

    $proposal = b3Proposal($pengaju, $skema, array_merge([
        'status' => 'Review Selesai',
        'status_pendanaan' => 'Proses',
        'putaran_review' => 1,
    ], $attrs));

    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $rubrik = Rubrik::untukProposal($proposal);
    foreach ([$reviewer1, $reviewer2] as $reviewer) {
        Review::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => $reviewer->id,
            'putaran' => 1,
            'rubrik_id' => $rubrik->id,
            'nilai_1' => 2,
            'nilai_2' => 2,
            'nilai_3' => 2,
            'nilai_4' => 2,
            'nilai_5' => 2,
            'nilai_6' => 2,
            'nilai_7' => 2,
            'total_score' => $skorPutaran1,
            'catatan' => 'Komentar review putaran satu uji.',
            'rekomendasi' => 'Layak',
        ]);
    }

    return [$proposal, $reviewer1, $reviewer2];
}

function b3PayloadReview(array $skor, array $attrs = []): array
{
    $kriterias = Rubrik::where('track', 'pkm')->firstOrFail()
        ->kriteriaAktif()->get();

    $nilai = [];
    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 3;
    }

    return array_merge([
        'nilai' => $nilai,
        'komentar' => 'Komentar review putaran dua uji, minimal dua puluh karakter.',
        'rekomendasi' => 'Layak',
    ], $attrs);
}

function b3DgData(Proposal $proposal): array
{
    $proposal->load(['user', 'fakultas', 'skema', 'periode', 'rabItems', 'members.user']);

    $track = Setting::trackSkema($proposal->skema);
    $batasRab = Setting::batasRab($track);

    $rabPerBucket = [];
    foreach ($batasRab['aturan'] as $aturan) {
        $rabPerBucket[$aturan['bucket']] = ['label' => $aturan['label'], 'items' => [], 'subtotal' => 0.0];
    }

    $grandTotal = 0.0;
    foreach ($proposal->rabItems as $item) {
        $jumlah = $item->jumlah !== null
            ? (float) $item->jumlah
            : ((float) ($item->volume ?? 0) * (float) ($item->harga_satuan ?? 0));
        $bucket = Setting::kategoriKomponenRab((string) $item->nama_komponen, $track);
        if (! isset($rabPerBucket[$bucket])) {
            $rabPerBucket[$bucket] = ['label' => $bucket, 'items' => [], 'subtotal' => 0.0];
        }
        $rabPerBucket[$bucket]['items'][] = ['item' => $item, 'jumlah' => $jumlah];
        $rabPerBucket[$bucket]['subtotal'] += $jumlah;
        $grandTotal += $jumlah;
    }
    if ($proposal->rabItems->isEmpty()) {
        $grandTotal = (float) ($proposal->biaya ?? 0);
    }

    $logKeputusan = ActivityLog::where('activity', 'like', '%proposal ID '.$proposal->id.' menjadi:%')
        ->with('user')
        ->latest()
        ->first();

    $keputusanTercatat = null;
    if ($logKeputusan !== null && preg_match('/menjadi:\s*(.+?)\s*$/', (string) $logKeputusan->activity, $cocok)) {
        $keputusanTercatat = trim($cocok[1]);
    }

    $periodeLabel = $proposal->getRelation('periode')?->nama
        ?? $proposal->getAttribute('periode')
        ?? '-';

    return [
        'proposal' => $proposal,
        'is_pdf' => true,
        'track' => $track,
        'periodeLabel' => $periodeLabel,
        'rabPerBucket' => $rabPerBucket,
        'rabGrandTotal' => $grandTotal,
        'logKeputusan' => $logKeputusan,
        'keputusanTercatat' => $keputusanTercatat,
    ];
}

function b3DgRender(Proposal $proposal): string
{
    return view('proposal.dokumen-gabungan', b3DgData($proposal))->render();
}

// --- Item 1+2+3: verifikasi Dekan ---

test('b3: dekan fakultas mengesahkan proposal fakultasnya — status, pengesahan, dan notifikasi tercatat', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = b3Fakultas();
    $dekan = b3Dekan($fakultas);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Lolos',
            'catatan' => 'Berkas lengkap.',
            'pernyataan_tanggung_jawab' => '1',
        ]);

    $response->assertSessionHas('success');
    $proposal->refresh();
    expect($proposal->status)->toBe('Lolos Verifikasi Fakultas')
        ->and($proposal->disahkan_dekan_oleh)->toBe('Dekan FTI')
        ->and($proposal->disahkan_dekan_pada)->not->toBeNull();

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

test('b3: dekan fakultas lain tidak bisa memverifikasi proposal (403) dan status tetap Dikirim', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultasA = b3Fakultas('Fakultas Teknologi Informasi');
    $fakultasB = b3Fakultas('Fakultas Kedokteran');
    $dekanB = b3Dekan($fakultasB, 'Dekan FK');
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema, ['fakultas_prodi' => $fakultasA->id]);

    $response = $this->actingAs($dekanB)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Lolos',
            'pernyataan_tanggung_jawab' => '1',
        ]);

    $response->assertForbidden();
    expect($proposal->fresh()->status)->toBe('Dikirim');
    $this->assertDatabaseCount('verifications', 0);
});

test('b3: Sahkan tanpa mencentang pernyataan tanggung jawab ditolak validasi', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = b3Fakultas();
    $dekan = b3Dekan($fakultas);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema);

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), ['hasil' => 'Lolos']);

    $response->assertSessionHasErrors('pernyataan_tanggung_jawab');
    expect($proposal->fresh()->status)->toBe('Dikirim');
    $this->assertDatabaseCount('verifications', 0);
});

test('b3: dekan mengembalikan revisi tanpa alasan ditolak; dengan alasan status jadi Revisi Verifikasi Fakultas', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultas = b3Fakultas();
    $dekan = b3Dekan($fakultas);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema);

    $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), ['hasil' => 'Revisi'])
        ->assertSessionHasErrors('catatan');
    expect($proposal->fresh()->status)->toBe('Dikirim');

    $response = $this->actingAs($dekan)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Revisi',
            'catatan' => 'File RAB belum dilampirkan.',
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Revisi Verifikasi Fakultas')
        ->and($proposal->fresh()->disahkan_dekan_oleh)->toBeNull();
    $this->assertDatabaseHas('notifications', [
        'user_id' => $pengaju->id,
        'proposal_id' => $proposal->id,
        'title' => 'Proposal Perlu Revisi Verifikasi Fakultas',
    ]);
});

test('b3: peran verifikator lama tidak bisa lagi memverifikasi dan dashboard-nya hilang (403/404)', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $verifikator = b3User('verifikator', ['name' => 'Veri']);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema);

    $this->actingAs($verifikator)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Lolos',
            'pernyataan_tanggung_jawab' => '1',
        ])
        ->assertForbidden();
    expect($proposal->fresh()->status)->toBe('Dikirim');

    $this->actingAs($verifikator)->get('/dashboard/verifikator')->assertNotFound();
});

test('b3: LPPM bisa override verifikasi, tetapi pengesahan Dekan tetap kosong', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = b3User('lppm', ['name' => 'LPPM Uji']);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema);

    $response = $this->actingAs($lppm)
        ->post(route('verifikasi.store', $proposal->id), [
            'hasil' => 'Lolos',
            'pernyataan_tanggung_jawab' => '1',
        ]);

    $response->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Lolos Verifikasi Fakultas')
        ->and($proposal->fresh()->disahkan_dekan_oleh)->toBeNull()
        ->and($proposal->fresh()->disahkan_dekan_pada)->toBeNull();
});

test('b3: formulir override LPPM me-render opsi Lolos/Revisi dengan nilai yang diterima controller', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = b3User('lppm', ['name' => 'LPPM Uji']);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema);

    // Bukti regresi (uji manual ulang 8 Des 2026, butir 7): select
    // "Hasil pemeriksaan" di tinjau sempat dilaporkan tidak bisa
    // diubah dari browser. Dari kode: satu form, satu select native
    // dengan value Lolos/Revisi, tanpa disabled dan tanpa JS
    // enhancement — dan POST override sebagai LPPM sudah dibuktikan
    // tes di atas. Tes ini mengunci render-nya agar regresi markup
    // (mis. opsi tanpa value) langsung ketahuan.
    $this->actingAs($lppm)
        ->get(route('proposal.tinjau', $proposal->id))
        ->assertOk()
        ->assertSee('Verifikasi Fakultas (Override LPPM)', false)
        ->assertSee('<option value="Lolos"', false)
        ->assertSee('<option value="Revisi"', false);
});

test('b3: dashboard dekan hanya menampilkan antrean verifikasi fakultasnya sendiri', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultasA = b3Fakultas('Fakultas Teknologi Informasi');
    $fakultasB = b3Fakultas('Fakultas Kedokteran');
    $dekanA = b3Dekan($fakultasA);
    $skema = b3Skema();
    b3Proposal($pengaju, $skema, ['judul' => 'Proposal fakultas sendiri', 'fakultas_prodi' => $fakultasA->id]);
    b3Proposal($pengaju, $skema, ['judul' => 'Proposal fakultas lain', 'fakultas_prodi' => $fakultasB->id, 'no_pengajuan' => 'EH-2026-0002']);

    $response = $this->actingAs($dekanA)->get(route('dashboard.dekan'));

    $response->assertOk();
    $response->assertSee('Proposal fakultas sendiri');
    $response->assertDontSee('Proposal fakultas lain');
});

// --- Item 4: PkM 2 putaran ---

test('b3: proposal PkM skor putaran 1 di bawah 65 masuk putaran 2, lalu kembali Review Selesai setelah dinilai ulang', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = b3User('lppm', ['name' => 'LPPM Uji']);
    $skema = b3Skema(['kategori' => 'PkM', 'bidang' => null, 'jalur' => Skema::JALUR_FAKULTAS, 'plafon' => 15000000]);
    [$proposal, $reviewer1, $reviewer2] = b3ProposalReviewSelesai($pengaju, $skema, 50);

    $deadline = now()->addDays(5)->format('Y-m-d\TH:i');
    $response = $this->actingAs($lppm)
        ->post(route('proposal.putaranKeduaPkm', $proposal->id), ['review_deadline' => $deadline]);

    $response->assertSessionHas('success');
    $proposal->refresh();
    expect($proposal->status)->toBe('Sedang Direview')
        ->and($proposal->putaran_review)->toBe(2)
        ->and($proposal->review_deadline)->not->toBeNull();

    $this->assertDatabaseHas('notifications', [
        'user_id' => $reviewer1->id,
        'proposal_id' => $proposal->id,
        'title' => 'Penilaian Putaran 2 PkM',
    ]);

    $this->actingAs($reviewer1)
        ->post(route('review.simpan', $proposal->id), b3PayloadReview([3, 3, 3, 3, 3, 3, 3]))
        ->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Sedang Direview');

    $this->actingAs($reviewer2)
        ->post(route('review.simpan', $proposal->id), b3PayloadReview([3, 3, 3, 3, 3, 3, 3]))
        ->assertSessionHas('success');
    expect($proposal->fresh()->status)->toBe('Review Selesai')
        ->and($proposal->fresh()->putaran_review)->toBe(2);

    // Tidak ada putaran 3.
    $this->actingAs($lppm)
        ->post(route('proposal.putaranKeduaPkm', $proposal->id), ['review_deadline' => $deadline])
        ->assertSessionHas('error');
    expect($proposal->fresh()->putaran_review)->toBe(2);
});

test('b3: proposal PkM skor putaran 1 di atas ambang DAN laporan kemajuan ada tidak masuk putaran 2', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = b3User('lppm', ['name' => 'LPPM Uji']);
    $skema = b3Skema(['kategori' => 'PkM', 'bidang' => null, 'jalur' => Skema::JALUR_FAKULTAS, 'plafon' => 15000000]);
    [$proposal] = b3ProposalReviewSelesai($pengaju, $skema, 75, ['laporan_kemajuan' => 'laporan/kemajuan.pdf']);

    $response = $this->actingAs($lppm)
        ->post(route('proposal.putaranKeduaPkm', $proposal->id), [
            'review_deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->status)->toBe('Review Selesai')
        ->and($proposal->fresh()->putaran_review)->toBe(1);
});

test('b3: proposal Penelitian tidak bisa masuk putaran 2 PkM', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $lppm = b3User('lppm', ['name' => 'LPPM Uji']);
    $skema = b3Skema();
    [$proposal] = b3ProposalReviewSelesai($pengaju, $skema, 50);

    $response = $this->actingAs($lppm)
        ->post(route('proposal.putaranKeduaPkm', $proposal->id), [
            'review_deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ]);

    $response->assertSessionHas('error');
    expect($proposal->fresh()->putaran_review)->toBe(1);
});

// --- Item 5: keputusan akhir tanpa Direvisi ---

test('b3: halaman proposal-selesai tidak lagi menampilkan pilihan Direvisi', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $admin = b3User('admin', ['name' => 'Admin']);
    $skema = b3Skema();
    [$proposal] = b3ProposalReviewSelesai($pengaju, $skema);

    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));

    $response->assertOk();
    $response->assertDontSee('value="Direvisi"', false);
});

// --- Item 6: pengesahan Kepala LPPM saat ranking ---

test('b3: Kepala LPPM meranking → Menunggu Keputusan + pengesahan Kepala LPPM tercatat; admin meranking tanpa pengesahan Kepala LPPM', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $kepala = b3User('kepala_lppm', ['name' => 'Kepala LPPM Uji']);
    $admin = b3User('admin', ['name' => 'Admin']);
    $skema = b3Skema();
    [$proposal] = b3ProposalReviewSelesai($pengaju, $skema);

    $response = $this->actingAs($kepala)
        ->patch(route('proposal.keputusan', $proposal->id), ['status_pendanaan' => 'Menunggu Keputusan']);

    $response->assertSessionHas('success');
    $proposal->refresh();
    expect($proposal->status)->toBe('Menunggu Keputusan')
        ->and($proposal->disahkan_kepala_lppm_oleh)->toBe('Kepala LPPM Uji')
        ->and($proposal->disahkan_kepala_lppm_pada)->not->toBeNull();

    [$proposal2] = b3ProposalReviewSelesai($pengaju, $skema, 50, ['no_pengajuan' => 'EH-2026-0002']);

    $this->actingAs($admin)
        ->patch(route('proposal.keputusan', $proposal2->id), ['status_pendanaan' => 'Menunggu Keputusan'])
        ->assertSessionHas('success');
    expect($proposal2->fresh()->disahkan_kepala_lppm_oleh)->toBeNull();
});

test('b3: Kepala LPPM tidak bisa memutuskan Disetujui (403) — keputusan akhir kewenangan admin', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $kepala = b3User('kepala_lppm', ['name' => 'Kepala LPPM Uji']);
    $skema = b3Skema();
    [$proposal] = b3ProposalReviewSelesai($pengaju, $skema);

    $this->actingAs($kepala)
        ->patch(route('proposal.keputusan', $proposal->id), ['status_pendanaan' => 'Disetujui'])
        ->assertForbidden();
    expect($proposal->fresh()->status)->toBe('Review Selesai');
});

// --- Item 6: pengesahan di Bagian C dokumen gabungan ---

test('b3: Bagian C dokumen gabungan menampilkan nama pengesah Dekan dan "Belum disahkan" untuk Kepala LPPM', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema, [
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'disahkan_dekan_oleh' => 'Dekan FTI',
        'disahkan_dekan_pada' => now()->subDay(),
    ]);

    $html = b3DgRender($proposal);

    expect($html)->toContain('Dekan FTI')
        ->and($html)->toContain('Belum disahkan')
        ->and($html)->not->toContain('Direvisi');
});

test('b3: Bagian C dokumen gabungan menampilkan nama Kepala LPPM setelah ranking', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema, [
        'status' => 'Menunggu Keputusan',
        'status_pendanaan' => 'Menunggu Keputusan',
        'disahkan_dekan_oleh' => 'Dekan FTI',
        'disahkan_dekan_pada' => now()->subDays(2),
        'disahkan_kepala_lppm_oleh' => 'Kepala LPPM Uji',
        'disahkan_kepala_lppm_pada' => now()->subDay(),
    ]);

    $html = b3DgRender($proposal);

    expect($html)->toContain('Dekan FTI')
        ->and($html)->toContain('Kepala LPPM Uji')
        ->and($html)->not->toContain('Belum disahkan');
});

test('b3: dokumen gabungan bisa diunduh dekan fakultasnya dan Kepala LPPM, ditolak dekan lain dan reviewer', function () {
    $pengaju = b3User('pengaju', ['name' => 'Dr. Andi']);
    $fakultasA = b3Fakultas('Fakultas Teknologi Informasi');
    $fakultasB = b3Fakultas('Fakultas Kedokteran');
    $dekanA = b3Dekan($fakultasA);
    $dekanB = b3Dekan($fakultasB, 'Dekan FK');
    $kepala = b3User('kepala_lppm', ['name' => 'Kepala LPPM Uji']);
    $reviewer = b3User('reviewer', ['name' => 'Sinta']);
    $skema = b3Skema();
    $proposal = b3Proposal($pengaju, $skema, ['fakultas_prodi' => $fakultasA->id]);

    $this->actingAs($dekanA)->get(route('proposal.dokumenGabungan', $proposal->id))->assertOk();
    $this->actingAs($kepala)->get(route('proposal.dokumenGabungan', $proposal->id))->assertOk();
    $this->actingAs($dekanB)->get(route('proposal.dokumenGabungan', $proposal->id))->assertForbidden();
    $this->actingAs($reviewer)->get(route('proposal.dokumenGabungan', $proposal->id))->assertForbidden();
});
