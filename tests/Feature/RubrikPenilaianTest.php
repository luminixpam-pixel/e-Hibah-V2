<?php

// Rubrik penilaian (Tier 2, 30 Nov 2026): rubrik dari database,
// bukan konstanta di ReviewerController.
// Helper berprefix rb* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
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

function rbUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function rbSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function rbProposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji rubrik',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addDays(5),
        'biaya' => 1000000,
    ], $attrs));
}

/**
 * Payload submit review format baru: nilai[<kriteria_id>] dari
 * rubrik track yang diminta, skor mengikuti urutan kriteria.
 */
function rbPayloadReview(string $track, array $skor, array $attrs = []): array
{
    $kriterias = Rubrik::where('track', $track)->firstOrFail()
        ->kriteriaAktif()->get();

    $nilai = [];

    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 4;
    }

    return array_merge(['nilai' => $nilai, 'komentar' => 'Komentar review uji, minimal dua puluh karakter.'], $attrs);
}

// --- Seeder ---

test('rb: seeder membuat 3 rubrik dengan kriteria dan bobot yang benar', function () {
    expect(Rubrik::count())->toBe(3);

    $penelitian = Rubrik::where('track', 'penelitian')->firstOrFail();
    expect($penelitian->nama)->toBe('Penelitian (Umum)')
        ->and($penelitian->skala)->toBe(500)
        ->and($penelitian->skor_maks)->toBe(5)
        ->and($penelitian->skor_diizinkan)->toBe([1, 2, 4, 5])
        ->and($penelitian->kriterias->pluck('nama')->all())->toBe(['Rekam Jejak', 'Urgensi', 'Metode', 'Referensi'])
        ->and($penelitian->kriterias->pluck('bobot')->map(fn ($bobot) => (float) $bobot)->all())->toBe([15.0, 40.0, 30.0, 15.0]);

    $khusus = Rubrik::where('track', 'khusus')->firstOrFail();
    expect($khusus->kriterias->pluck('bobot')->map(fn ($bobot) => (float) $bobot)->all())->toBe([15.0, 40.0, 35.0, 10.0]);

    $pkm = Rubrik::where('track', 'pkm')->firstOrFail();
    expect($pkm->nama)->toBe('PkM')
        ->and($pkm->skala)->toBe(100)
        ->and($pkm->skor_maks)->toBe(4)
        ->and($pkm->skor_diizinkan)->toBe([1, 2, 3, 4])
        ->and($pkm->kriterias->count())->toBe(7)
        ->and($pkm->kriterias->pluck('bobot')->map(fn ($bobot) => (float) $bobot)->sum())->toBe(100.0);
});

test('rb: seeder idempotent — dijalankan dua kali tetap 3 rubrik', function () {
    (new RubrikSeeder)->run();

    expect(Rubrik::count())->toBe(3)
        ->and(Rubrik::where('track', 'penelitian')->firstOrFail()->kriterias->count())->toBe(4);
});

// --- hitungTotal ---

test('rb: hitungTotal penelitian umum [4,5,4,4] = 440, semua 5 = 500, semua 1 = 100', function () {
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();

    $skor = fn (array $nilai) => array_combine(
        $rubrik->kriteriaAktif()->pluck('id')->all(),
        $nilai
    );

    // (4/5×15)+(5/5×40)+(4/5×30)+(4/5×15) = 12+40+24+12 = 88 → 88×5 = 440.
    expect($rubrik->hitungTotal($skor([4, 5, 4, 4])))->toBe(440)
        ->and($rubrik->hitungTotal($skor([5, 5, 5, 5])))->toBe(500)
        ->and($rubrik->hitungTotal($skor([1, 1, 1, 1])))->toBe(100);
});

test('rb: hitungTotal khusus [5,5,5,4] = 490 (Metode 35, Referensi 10)', function () {
    $rubrik = Rubrik::where('track', 'khusus')->firstOrFail();

    $skor = fn (array $nilai) => array_combine(
        $rubrik->kriteriaAktif()->pluck('id')->all(),
        $nilai
    );

    // (5/5×15)+(5/5×40)+(5/5×35)+(4/5×10) = 15+40+35+8 = 98 → 98×5 = 490.
    expect($rubrik->hitungTotal($skor([5, 5, 5, 4])))->toBe(490)
        ->and($rubrik->hitungTotal($skor([5, 5, 5, 5])))->toBe(500)
        ->and($rubrik->hitungTotal($skor([1, 1, 1, 1])))->toBe(100);
});

test('rb: hitungTotal pkm semua 4 = 100, campuran [4,3,2,4,3,2,4] = 76', function () {
    $rubrik = Rubrik::where('track', 'pkm')->firstOrFail();

    $skor = fn (array $nilai) => array_combine(
        $rubrik->kriteriaAktif()->pluck('id')->all(),
        $nilai
    );

    // 15+11.25+10+15+7.5+7.5+10 = 76.25 → 76.
    expect($rubrik->hitungTotal($skor([4, 4, 4, 4, 4, 4, 4])))->toBe(100)
        ->and($rubrik->hitungTotal($skor([4, 3, 2, 4, 3, 2, 4])))->toBe(76);
});

test('rb: untukProposal memetakan skema Khusus ke rubrik khusus, lainnya ke penelitian', function () {
    $pengaju = rbUser('pengaju');
    $proposalKhusus = rbProposal($pengaju, rbSkema(['kategori' => 'Khusus']));
    $proposalUmum = rbProposal($pengaju, rbSkema(['kategori' => 'Kompetisi', 'bidang' => 'Kesehatan']));

    expect(Rubrik::untukProposal($proposalKhusus)?->track)->toBe('khusus')
        ->and(Rubrik::untukProposal($proposalUmum)?->track)->toBe('penelitian');
});

// --- Submit via form baru ---

test('rb: submit review via form baru menyimpan total, rubrik_id, dan snapshot', function () {
    $pengaju = rbUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rbUser('reviewer', ['name' => 'Sinta']);
    $proposal = rbProposal($pengaju, rbSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), rbPayloadReview('penelitian', [4, 5, 4, 4], [
            'komentar' => 'Komentar review uji, minimal dua puluh karakter.',
        ]));

    $response->assertSessionHas('success', 'Review berhasil dikirim dengan skor: 440');

    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();
    $review = Review::where('proposal_id', $proposal->id)->firstOrFail();

    expect($review->total_score)->toBe(440)
        ->and($review->rubrik_id)->toBe($rubrik->id)
        ->and($review->nilai_1)->toBe(4)
        ->and($review->nilai_2)->toBe(5)
        ->and($review->nilai_3)->toBe(4)
        ->and($review->nilai_4)->toBe(4)
        ->and($review->catatan)->toBe('Komentar review uji, minimal dua puluh karakter.')
        ->and($review->status)->toBeNull();

    $snapshot = $review->rubrik_snapshot;
    expect($snapshot['track'])->toBe('penelitian')
        ->and($snapshot['skala'])->toBe(500)
        ->and($snapshot['skor_maks'])->toBe(5)
        ->and(array_column($snapshot['kriteria'], 'nama'))->toBe(['Rekam Jejak', 'Urgensi', 'Metode', 'Referensi'])
        // Bobot disimpan sebagai JSON di rubrik_snapshot: round-trip
        // JSON menormalkan float bulat (15.0) menjadi int (15) —
        // pola yang sama dipakai test seeder di atas (cast ke float
        // dulu). Builder snapshot sudah (float) sejak awal, jadi
        // yang disesuaikan adalah assertion ini, bukan builder.
        ->and(array_map(fn ($bobot) => (float) $bobot, array_column($snapshot['kriteria'], 'bobot')))->toBe([15.0, 40.0, 30.0, 15.0]);
});

test('rb: submit review menolak skor yang tidak diizinkan rubrik (3 untuk penelitian)', function () {
    $pengaju = rbUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rbUser('reviewer', ['name' => 'Sinta']);
    $proposal = rbProposal($pengaju, rbSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->from(route('reviewer.isi-review', $proposal->id))
        ->post(route('review.simpan', $proposal->id), rbPayloadReview('penelitian', [3, 5, 4, 4]));

    // Aturan validasi memakai key bersarang nilai.<kriteria_id>
    // (ReviewerController@submitReview) — error tercatat di key
    // itu, bukan 'nilai'. Skor 3 ada di kriteria pertama, jadi
    // assert key bersarangnya; validasinya sendiri bekerja.
    $kriteriaPertama = Rubrik::where('track', 'penelitian')->firstOrFail()
        ->kriteriaAktif()->firstOrFail();
    $response->assertSessionHasErrors('nilai.'.$kriteriaPertama->id);
    $this->assertDatabaseCount('reviews', 0);
});

test('rb: submit review mengabaikan keputusan status dari form lama (status tetap null)', function () {
    $pengaju = rbUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rbUser('reviewer', ['name' => 'Sinta']);
    $proposal = rbProposal($pengaju, rbSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), rbPayloadReview('penelitian', [4, 4, 4, 4], [
            'status' => 'disetujui',
        ]));

    $response->assertSessionHas('success');

    $review = Review::where('proposal_id', $proposal->id)->firstOrFail();
    expect($review->status)->toBeNull()
        ->and($review->total_score)->toBe(400);
});

// --- Form ---

test('rb: form isi-review menampilkan kriteria rubrik dan tidak lagi mengandung select status', function () {
    $pengaju = rbUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rbUser('reviewer', ['name' => 'Sinta']);
    $proposal = rbProposal($pengaju, rbSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $response = $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id));

    $response->assertOk();
    $response->assertSee('Rekam Jejak');
    $response->assertSee('Urgensi');
    $response->assertSee('Metode');
    $response->assertSee('Referensi');
    $response->assertSee('Skor yang diizinkan: 1, 2, 4, 5');
    $response->assertDontSee('Keputusan Review');
    $response->assertDontSee('name="status"', false);
    $response->assertDontSee('(Σ Nilai ÷ 190) × 500');
});

// --- Hasil review: review lama ---

test('rb: review lama (tanpa rubrik) tampil dengan 7 kriteria lama di hasil-review', function () {
    $pengaju = rbUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rbUser('reviewer', ['name' => 'Sinta']);
    $admin = rbUser('admin', ['name' => 'Admin']);
    $proposal = rbProposal($pengaju, rbSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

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

    $response = $this->actingAs($admin)->get(route('admin.hasil-review'));

    $response->assertOk();
    $response->assertSee('Kesesuaian Judul');
    $response->assertSee('Target Luaran');
    $response->assertSee('Kelayakan Metode');
    $response->assertSee('TOTAL NILAI AKHIR (SKALA 0-500)');
    $response->assertDontSee('Rekam Jejak');
});

test('rb: hasil-review review baru menampilkan rincian dari snapshot rubrik', function () {
    $pengaju = rbUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rbUser('reviewer', ['name' => 'Sinta']);
    $admin = rbUser('admin', ['name' => 'Admin']);
    $proposal = rbProposal($pengaju, rbSkema());
    $proposal->reviewers()->sync([$reviewer->id]);

    $this->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), rbPayloadReview('penelitian', [4, 5, 4, 4]));

    $response = $this->actingAs($admin)->get(route('admin.hasil-review'));

    $response->assertOk();
    $response->assertSee('Rekam Jejak');
    $response->assertSee('Urgensi');
    $response->assertSee('440');
    $response->assertDontSee('Kesesuaian Judul');
});

// --- Admin kelola rubrik ---

test('rb: admin dapat mengubah bobot via PUT dan perhitungan baru memakai bobot baru', function () {
    $admin = rbUser('admin', ['name' => 'Admin']);
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();

    $kriteria = $rubrik->kriteriaAktif()->get();
    $bobotBaru = [10, 50, 30, 10];

    $payloadKriteria = [];

    foreach ($kriteria as $posisi => $item) {
        $payloadKriteria[] = [
            'id' => $item->id,
            'nama' => $item->nama,
            'bobot' => $bobotBaru[$posisi],
            'aktif' => '1',
        ];
    }

    $response = $this->actingAs($admin)
        ->put(route('admin.rubrik.update', $rubrik), [
            'nama' => 'Penelitian (Umum)',
            'skala' => 500,
            'skor_maks' => 5,
            'skor_diizinkan' => [1, 2, 4, 5],
            'kriteria' => $payloadKriteria,
        ]);

    $response->assertRedirect(route('admin.rubrik.index'));
    $response->assertSessionHas('success');

    // (4/5×10)+(5/5×50)+(4/5×30)+(4/5×10) = 8+50+24+8 = 90 → 450.
    expect($rubrik->fresh()->hitungTotal(array_combine(
        $rubrik->fresh()->kriteriaAktif()->pluck('id')->all(),
        [4, 5, 4, 4]
    )))->toBe(450);
});

test('rb: validasi menolak bobot kriteria aktif yang jumlahnya bukan 100', function () {
    $admin = rbUser('admin', ['name' => 'Admin']);
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();

    $kriteria = $rubrik->kriteriaAktif()->get();
    $bobotSalah = [10, 40, 30, 15]; // total 95

    $payloadKriteria = [];

    foreach ($kriteria as $posisi => $item) {
        $payloadKriteria[] = [
            'id' => $item->id,
            'nama' => $item->nama,
            'bobot' => $bobotSalah[$posisi],
            'aktif' => '1',
        ];
    }

    $response = $this->actingAs($admin)
        ->from(route('admin.rubrik.edit', $rubrik))
        ->put(route('admin.rubrik.update', $rubrik), [
            'nama' => 'Penelitian (Umum)',
            'skala' => 500,
            'skor_maks' => 5,
            'skor_diizinkan' => [1, 2, 4, 5],
            'kriteria' => $payloadKriteria,
        ]);

    $response->assertSessionHasErrors('kriteria');

    expect($rubrik->fresh()->kriterias()->orderBy('urutan')->first()->bobot)->toBe('15.00');
});

test('rb: halaman /admin/rubrik bisa dibuka admin dan menampilkan ketiga rubrik', function () {
    $admin = rbUser('admin', ['name' => 'Admin']);

    $response = $this->actingAs($admin)->get(route('admin.rubrik.index'));

    $response->assertOk();
    $response->assertSee('Penelitian (Umum)');
    $response->assertSee('Penelitian (Khusus)');
    $response->assertSee('PkM');
});
