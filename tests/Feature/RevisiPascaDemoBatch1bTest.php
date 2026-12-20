<?php

// Revisi pasca-demo LPPM 7 Des 2026, Batch 1b (5 butir):
// (1) tab kelompok skema landing Penelitian/Pengmas,
// (2) update() paksa nama_ketua ke nama pemilik proposal,
// (3) identitas reviewer disembunyikan dari sesama reviewer,
// (4) baris kuota dihapus dari kartu skema landing,
// (5) perbaikan tertunda: menu pengaju ganda + navigasi Monev.
// Helper berprefix b1b* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\MonevFinding;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Database\Seeders\SkemaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

function b1bUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function b1bFakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function b1bSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function b1bPeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function b1bProposalDisetujui(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal disetujui',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => b1bFakultas()->id,
        'skema_id' => b1bSkema()->id,
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

function b1bProposalDenganReview(User $pengaju, Skema $skema, User $reviewer, array $attrs = []): Proposal
{
    $proposal = Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal untuk direview',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => b1bFakultas()->id,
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

// --- (2) update() paksa nama_ketua ke nama pemilik proposal ---

test('b1b: admin tidak boleh mengedit proposal orang lain (403, tidak ada yang berubah)', function () {
    $pengaju = b1bUser('pengaju', ['name' => 'Dr. Andi']);
    $admin = b1bUser('admin', ['name' => 'Admin Pengedit']);
    $skema = b1bSkema();
    b1bPeriodeAktif();

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal draft milik Andi',
        'nama_ketua' => 'Dr. Andi',
        'fakultas_prodi' => b1bFakultas()->id,
        'skema_id' => $skema->id,
        'status' => 'Draft',
        'biaya' => 1000000,
    ]);

    // Keputusan 15 Des 2026: admin tidak boleh mengedit isi pengajuan
    // pengaju (daftar kebutuhan/wawancara/Zoom LPPM tidak memintanya).
    $this->actingAs($admin)->get(route('proposal.edit', $proposal->id))->assertForbidden();

    $response = $this->actingAs($admin)->put(route('proposal.update', $proposal->id), [
        'aksi' => 'draft',
        'judul' => 'Proposal draft milik Andi (diperbarui admin)',
        'nama_ketua' => 'Admin Pengedit',
        'fakultas_prodi' => b1bFakultas()->id,
    ]);

    $response->assertForbidden();
    expect($proposal->fresh()->nama_ketua)->toBe('Dr. Andi');
    expect($proposal->fresh()->judul)->toBe('Proposal draft milik Andi');
    $this->assertDatabaseMissing('proposals', ['id' => $proposal->id, 'nama_ketua' => 'Admin Pengedit']);
});

// --- (3) identitas reviewer disembunyikan dari sesama reviewer ---

test('b1b: reviewer tidak melihat nama co-reviewer di laporan kemajuan dan laporan akhir; lppm tetap melihat', function () {
    $pengaju = b1bUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer1 = b1bUser('reviewer', ['name' => 'Budi Santoso']);
    $reviewer2 = b1bUser('reviewer', ['name' => 'Sinta Maharani']);
    $lppm = b1bUser('lppm', ['name' => 'Staf LPPM']);
    $skema = b1bSkema();

    $proposal = Proposal::create([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal yang di-plot ke dua reviewer',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => b1bFakultas()->id,
        'skema_id' => $skema->id,
        'status' => 'Sedang Direview',
        'biaya' => 1000000,
    ]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    // Reviewer 1 membuka kedua halaman laporan. Nama co-reviewer
    // (Sinta Maharani) tidak boleh tampil; hanya label netral.
    // (Nama reviewer 1 sendiri sengaja tidak di-assertDontSee:
    // navbar menampilkan nama user yang login.)
    foreach (['laporan.kemajuan.index', 'laporan.akhir.index'] as $route) {
        $response = $this->actingAs($reviewer1)->get(route($route));
        $response->assertOk();
        $response->assertSee('Proposal yang di-plot ke dua reviewer');
        $response->assertDontSee('Sinta Maharani');
        $response->assertSee('Reviewer');
    }

    // LPPM membuka halaman yang sama dan tetap melihat nama.
    foreach (['laporan.kemajuan.index', 'laporan.akhir.index'] as $route) {
        $response = $this->actingAs($lppm)->get(route($route));
        $response->assertOk();
        $response->assertSee('Sinta Maharani');
        $response->assertSee('Budi Santoso');
    }
});

test('b1b: reviewer tidak melihat nama co-reviewer di daftar review selesai dan tinjau; admin tetap melihat', function () {
    $pengaju = b1bUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer1 = b1bUser('reviewer', ['name' => 'Budi Santoso']);
    $reviewer2 = b1bUser('reviewer', ['name' => 'Sinta Maharani']);
    $admin = b1bUser('admin', ['name' => 'Admin Uji']);
    $skema = b1bSkema();
    $proposal = b1bProposalDenganReview($pengaju, $skema, $reviewer2);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    // Daftar review selesai: reviewer 1 hanya melihat label netral.
    $response = $this->actingAs($reviewer1)->get(route('monitoring.reviewSelesai'));
    $response->assertOk();
    $response->assertDontSee('Sinta Maharani');
    $response->assertSee('Reviewer');

    // Tinjau proposal: nama reviewer di blok rekomendasi biaya disembunyikan.
    $response = $this->actingAs($reviewer1)->get(route('proposal.tinjau', $proposal->id));
    $response->assertOk();
    $response->assertDontSee('Sinta Maharani');
    $response->assertSee('Reviewer (Putaran 1)');

    // Admin tetap melihat nama di daftar review selesai.
    $response = $this->actingAs($admin)->get(route('monitoring.reviewSelesai'));
    $response->assertOk();
    $response->assertSee('Sinta Maharani');
});

// --- (1) + (4) tab kelompok skema landing dan hapus kuota ---

test('b1b: landing memakai tab Penelitian/Pengmas dan tidak lagi menampilkan kuota', function () {
    Artisan::call('view:clear');

    if (function_exists('opcache_reset')) {
        opcache_reset();
    }

    (new SkemaSeeder)->run();

    $response = $this->get(route('landing'));

    $response->assertOk();
    // Dua tombol tab; Penelitian terpilih dan panelnya tampil.
    $response->assertSee('scheme-tab-penelitian');
    $response->assertSee('scheme-tab-pengmas');
    $response->assertSee('aria-selected="true"', false);
    $response->assertSee('id="scheme-panel-penelitian"', false);
    // Panel Pengmas tersembunyi sampai tab dipilih.
    $response->assertSee('id="scheme-panel-pengmas" role="tabpanel" aria-labelledby="scheme-tab-pengmas" hidden', false);
    $response->assertSee('5 skema');
    $response->assertSee('2 skema');
    // Grup collapsible lama sudah tidak ada.
    $response->assertDontSee('scheme-group-toggle');
    // Kuota tidak ditampilkan di kartu maupun popup detail.
    $response->assertDontSee('Kuota: Belum ditetapkan');
    $response->assertDontSee('data-scheme-kuota');
    $response->assertDontSee('scheme-modal-kuota');
    $response->assertSee('Kuota tiap skema ditentukan Yayasan');
});

// --- (5a) menu pengaju tidak lagi ganda ---

test('b1b: grup Pengajuan berisi Ajukan Proposal, menu per kelompok status, Keikutsertaan Pengajuan, dan Monev', function () {
    $bladeLayout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    $mulai = strpos($bladeLayout, '{{-- PENGAJUAN --}}');
    // Batch 3 (8 Des 2026): marker akhir diganti dari `{{-- VERIFIKASI --}}`
    // menjadi `{{-- VERIFIKASI FAKULTAS ...` saat peran verifikator dihapus.
    // Marker lama membuat strpos() mengembalikan false sehingga substr()
    // mengekstrak hampir seluruh file (termasuk grup Pelaporan) dan tes
    // gagal palsu — bukan regresi menu. Guard di bawah mencegah mode
    // gagal-diam ini bila marker diganti lagi.
    $akhir = strpos($bladeLayout, '{{-- VERIFIKASI FAKULTAS', $mulai);
    expect($mulai)->toBeInt();
    expect($akhir)->toBeInt();
    // Komentar Blade dibuang dulu: komentar lama di grup ini masih
    // menyebut 'Proposal Saya'/'Cek Kuota' sehingga assert label
    // bisa lolos/gagal karena komentar, bukan menu yang tampil.
    $pengajuan = preg_replace(
        '/\{\{--.*?--\}\}/s',
        '',
        substr($bladeLayout, $mulai, $akhir - $mulai)
    );

    // 16 Des 2026: 'Proposal Saya' dipecah jadi menu per kelompok
    // status (546d420) dan 'Cek Kuota Pengajuan' diganti
    // 'Keikutsertaan Pengajuan' (7b235f9).
    expect($pengajuan)->toContain('Ajukan Proposal');
    expect($pengajuan)->toContain('Proposal Draft');
    expect($pengajuan)->toContain('Proposal Dikirim &amp; Proses');
    expect($pengajuan)->toContain('Proposal Disetujui');
    expect($pengajuan)->toContain('Proposal Ditolak');
    expect($pengajuan)->toContain('Keikutsertaan Pengajuan');
    expect($pengajuan)->toContain('Monev');
    expect($pengajuan)->not->toContain('Proposal Saya');
    expect($pengajuan)->not->toContain('Cek Kuota');
    // Keempat tautan duplikat sudah tidak ada di grup ini
    // (semuanya tetap ada di grup Pelaporan).
    expect($pengajuan)->not->toContain('laporan.kemajuan.index');
    expect($pengajuan)->not->toContain('laporan.akhir.index');
    expect($pengajuan)->not->toContain('logbook.index');
    expect($pengajuan)->not->toContain('luaran.index');
});

// --- (5b) navigasi Monev untuk proposal didanai tanpa temuan ---

test('b1b: lppm melihat tautan Catat Temuan untuk proposal didanai tanpa temuan di monev.index', function () {
    $lppm = b1bUser('lppm');
    $pengaju = b1bUser('pengaju', ['name' => 'Dr. Andi']);

    $tanpaTemuan = b1bProposalDisetujui($pengaju, ['judul' => 'Proposal tanpa temuan monev']);
    $denganTemuan = b1bProposalDisetujui($pengaju, ['judul' => 'Proposal sudah ada temuan']);
    MonevFinding::create([
        'proposal_id' => $denganTemuan->id,
        'uraian_temuan' => 'Laporan kemajuan terlambat.',
        'rekomendasi' => 'Segera unggah laporan kemajuan.',
        'status_temuan' => 'Open',
    ]);

    $response = $this->actingAs($lppm)->get(route('monev.index'));
    $response->assertOk();
    $response->assertSee('Proposal Didanai Tanpa Temuan');
    $response->assertSee('Proposal tanpa temuan monev');
    $response->assertSee('Catat Temuan');
    $response->assertSee(route('monev.show', $tanpaTemuan));
    // Proposal yang sudah punya temuan hanya muncul sekali
    // (di tabel temuan), tidak diulang di seksi tanpa temuan.
    expect(substr_count($response->getContent(), 'Proposal sudah ada temuan'))->toBe(1);

    // Pengaju pemilik melihat seksi yang sama, tapi tombolnya
    // "Lihat" (hanya LPPM yang bisa membuat temuan).
    $response = $this->actingAs($pengaju)->get(route('monev.index'));
    $response->assertOk();
    $response->assertSee('Proposal tanpa temuan monev');
    $response->assertDontSee('Catat Temuan');
});
