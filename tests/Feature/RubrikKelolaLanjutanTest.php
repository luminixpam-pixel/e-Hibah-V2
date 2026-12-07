<?php

// Kelola rubrik lanjutan (30 Nov 2026): tambah rubrik baru, toggle
// aktif/nonaktif, hapus kriteria/rubrik — semua lewat admin, tanpa
// role baru. Helper berprefix rk* agar tidak bentrok dengan file
// test lain (rb* dipakai RubrikPenilaianTest).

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

function rkUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function rkSkema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function rkProposal(User $pengaju, Skema $skema, array $attrs = []): Proposal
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

function rkRubrikPayload(string $track, array $overrides = []): array
{
    return array_merge([
        'track' => $track,
        'nama' => 'Rubrik '.ucfirst($track),
        'skala' => 500,
        'skor_maks' => 5,
        'skor_diizinkan' => '1,2,4,5',
        'aktif' => '1',
        'kriteria' => [
            ['nama' => 'Rekam Jejak', 'bobot' => 15, 'aktif' => '1'],
            ['nama' => 'Urgensi', 'bobot' => 40, 'aktif' => '1'],
            ['nama' => 'Metode', 'bobot' => 30, 'aktif' => '1'],
            ['nama' => 'Referensi', 'bobot' => 15, 'aktif' => '1'],
        ],
    ], $overrides);
}

function rkSubmitReview(User $reviewer, Proposal $proposal, string $track, array $skor): void
{
    $kriterias = Rubrik::where('track', $track)->firstOrFail()->kriteriaAktif()->get();

    $nilai = [];

    foreach ($kriterias as $posisi => $kriteria) {
        $nilai[$kriteria->id] = $skor[$posisi] ?? 4;
    }

    $proposal->reviewers()->sync([$reviewer->id]);

    $response = test()->actingAs($reviewer)
        ->post(route('review.simpan', $proposal->id), ['nilai' => $nilai, 'komentar' => 'Komentar review uji, minimal dua puluh karakter.']);

    $response->assertSessionHas('success');
}

// --- Tambah rubrik ---

test('rk: admin bisa tambah rubrik baru track kompetisi dan langsung dipakai untukProposal', function () {
    $admin = rkUser('admin');

    $response = $this->actingAs($admin)
        ->post(route('admin.rubrik.store'), rkRubrikPayload('kompetisi'));

    $response->assertRedirect(route('admin.rubrik.index'));
    $response->assertSessionHas('success');
    $this->assertDatabaseHas('rubriks', ['track' => 'kompetisi', 'nama' => 'Rubrik Kompetisi']);
    expect(Rubrik::count())->toBe(4);

    $pengaju = rkUser('pengaju');
    $proposalKompetisi = rkProposal($pengaju, rkSkema(['kategori' => 'Kompetisi', 'bidang' => 'Kesehatan']));
    $proposalPembinaan = rkProposal($pengaju, rkSkema(['kategori' => 'Pembinaan', 'bidang' => 'Kesehatan']));

    // Rubrik baru dipakai proposal berkategori sama; kategori tanpa
    // rubrik sendiri tetap fallback ke penelitian.
    expect(Rubrik::untukProposal($proposalKompetisi)?->track)->toBe('kompetisi')
        ->and(Rubrik::untukProposal($proposalPembinaan)?->track)->toBe('penelitian');

    // Form review proposal Kompetisi memakai kriteria rubrik baru.
    $reviewer = rkUser('reviewer');
    $proposalKompetisi->reviewers()->sync([$reviewer->id]);

    $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposalKompetisi->id))
        ->assertOk()
        ->assertSee('Rekam Jejak');
});

test('rk: tambah rubrik gagal bila bobot aktif bukan 100', function () {
    $admin = rkUser('admin');

    $payload = rkRubrikPayload('kompetisi', ['kriteria' => [
        ['nama' => 'Rekam Jejak', 'bobot' => 15, 'aktif' => '1'],
        ['nama' => 'Urgensi', 'bobot' => 40, 'aktif' => '1'],
        ['nama' => 'Metode', 'bobot' => 30, 'aktif' => '1'],
        ['nama' => 'Referensi', 'bobot' => 10, 'aktif' => '1'],
    ]]);

    $this->actingAs($admin)->post(route('admin.rubrik.store'), $payload)
        ->assertSessionHasErrors('kriteria');

    expect(Rubrik::count())->toBe(3);
});

test('rk: track dinormalisasi huruf kecil dan duplikat ditolak', function () {
    $admin = rkUser('admin');

    $this->actingAs($admin)->post(route('admin.rubrik.store'), rkRubrikPayload('Kompetisi'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('rubriks', ['track' => 'kompetisi']);

    $this->actingAs($admin)->post(route('admin.rubrik.store'), rkRubrikPayload('kompetisi'))
        ->assertSessionHasErrors('track');

    expect(Rubrik::count())->toBe(4);
});

test('rk: tambah rubrik butuh admin', function () {
    $pengaju = rkUser('pengaju');

    $this->actingAs($pengaju)->get(route('admin.rubrik.create'))->assertForbidden();
    $this->actingAs($pengaju)->post(route('admin.rubrik.store'), rkRubrikPayload('kompetisi'))->assertForbidden();
});

// --- Toggle aktif ---

test('rk: toggle nonaktifkan rubrik pkm menahan form review, aktifkan lagi memulihkan', function () {
    $admin = rkUser('admin');
    $pengaju = rkUser('pengaju');
    $reviewer = rkUser('reviewer');
    $proposal = rkProposal($pengaju, rkSkema(['kategori' => 'PkM']));
    $proposal->reviewers()->sync([$reviewer->id]);

    $pkm = Rubrik::where('track', 'pkm')->firstOrFail();

    $this->actingAs($admin)->patch(route('admin.rubrik.toggle', $pkm))
        ->assertRedirect();
    expect($pkm->fresh()->aktif)->toBeFalse();
    expect(Rubrik::untukProposal($proposal))->toBeNull();

    // Form review menolak penilaian saat rubrik nonaktif — pesannya
    // membedakan rubrik dinonaktifkan vs belum ada (temuan kecil
    // 1 Des 2026): rubrik pkm ADA tetapi nonaktif, jadi pesannya
    // "dinonaktifkan", bukan "jalankan seeder".
    $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id))
        ->assertRedirect(route('dashboard.reviewer'))
        ->assertSessionHas('error', 'Rubrik penilaian untuk proposal ini sedang dinonaktifkan. Minta admin mengaktifkan kembali rubrik terkait.');

    $this->actingAs($admin)->patch(route('admin.rubrik.toggle', $pkm));
    expect($pkm->fresh()->aktif)->toBeTrue();
    expect(Rubrik::untukProposal($proposal)?->track)->toBe('pkm');

    $this->actingAs($reviewer)->get(route('reviewer.isi-review', $proposal->id))->assertOk();
});

test('rk: toggle butuh admin', function () {
    $pengaju = rkUser('pengaju');
    $pkm = Rubrik::where('track', 'pkm')->firstOrFail();

    $this->actingAs($pengaju)->patch(route('admin.rubrik.toggle', $pkm))->assertForbidden();
    expect($pkm->fresh()->aktif)->toBeTrue();
});

test('rk: nonaktifkan rubrik penelitian membuat untukProposal null untuk kategori tanpa rubrik sendiri', function () {
    $admin = rkUser('admin');
    $pengaju = rkUser('pengaju');
    $proposal = rkProposal($pengaju, rkSkema(['kategori' => 'Pembinaan', 'bidang' => 'Kesehatan']));

    expect(Rubrik::untukProposal($proposal)?->track)->toBe('penelitian');

    $penelitian = Rubrik::where('track', 'penelitian')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.rubrik.toggle', $penelitian));

    expect(Rubrik::untukProposal($proposal))->toBeNull();
});

// --- Hapus kriteria ---

test('rk: hapus kriteria nonaktif berhasil, kriteria aktif dan kriteria terakhir ditolak', function () {
    $admin = rkUser('admin');
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();

    // Nonaktifkan satu kriteria dulu (total bobot aktif jadi 85 —
    // lewat update() tidak bisa, jadi ubah langsung di model untuk
    // menyiapkan keadaan uji; guard hapus tidak bergantung pada
    // total bobot, hanya pada status aktif kriteria).
    $kriteria = $rubrik->kriterias()->where('nama', 'Referensi')->firstOrFail();
    $kriteria->update(['aktif' => false]);

    $this->actingAs($admin)->delete(route('admin.rubrik.kriteria.destroy', $kriteria))
        ->assertRedirect();
    $this->assertDatabaseMissing('rubrik_kriterias', ['id' => $kriteria->id]);
    expect($rubrik->fresh()->kriterias()->count())->toBe(3);

    // Kriteria aktif tidak bisa dihapus.
    $aktif = $rubrik->kriterias()->where('nama', 'Urgensi')->firstOrFail();
    $this->actingAs($admin)->delete(route('admin.rubrik.kriteria.destroy', $aktif))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('rubrik_kriterias', ['id' => $aktif->id]);

    // Kriteria terakhir tidak bisa dihapus: nonaktifkan semua
    // kecuali satu, hapus yang nonaktif satu per satu, lalu coba
    // hapus yang tersisa.
    $rubrik->kriterias()->where('nama', 'Rekam Jejak')->update(['aktif' => false]);
    $rubrik->kriterias()->where('nama', 'Metode')->update(['aktif' => false]);
    $jejak = $rubrik->kriterias()->where('nama', 'Rekam Jejak')->firstOrFail();
    $this->actingAs($admin)->delete(route('admin.rubrik.kriteria.destroy', $jejak));
    expect($rubrik->fresh()->kriterias()->count())->toBe(2);

    $metode = $rubrik->kriterias()->where('nama', 'Metode')->firstOrFail();
    $this->actingAs($admin)->delete(route('admin.rubrik.kriteria.destroy', $metode));
    expect($rubrik->fresh()->kriterias()->count())->toBe(1);

    // Kriteria terakhir (nonaktifkan dulu agar guard yang diuji
    // adalah guard "terakhir", bukan guard "aktif") ditolak.
    $terakhir = $rubrik->fresh()->kriterias()->firstOrFail();
    $terakhir->update(['aktif' => false]);
    $this->actingAs($admin)->delete(route('admin.rubrik.kriteria.destroy', $terakhir))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('rubrik_kriterias', ['id' => $terakhir->id]);
});

// --- Hapus rubrik ---

test('rk: hapus rubrik tanpa review berhasil dan kriterianya ikut terhapus', function () {
    $admin = rkUser('admin');

    $this->actingAs($admin)->post(route('admin.rubrik.store'), rkRubrikPayload('kompetisi'))
        ->assertSessionHasNoErrors();

    $rubrik = Rubrik::where('track', 'kompetisi')->firstOrFail();
    $kriteriaIds = $rubrik->kriterias()->pluck('id')->all();

    $this->actingAs($admin)->delete(route('admin.rubrik.destroy', $rubrik))
        ->assertRedirect();
    $this->assertDatabaseMissing('rubriks', ['track' => 'kompetisi']);

    foreach ($kriteriaIds as $id) {
        $this->assertDatabaseMissing('rubrik_kriterias', ['id' => $id]);
    }
});

test('rk: hapus rubrik penelitian ditolak', function () {
    $admin = rkUser('admin');
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();

    $this->actingAs($admin)->delete(route('admin.rubrik.destroy', $rubrik))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('rubriks', ['track' => 'penelitian']);
});

test('rk: hapus rubrik yang dirujuk review ditolak', function () {
    $admin = rkUser('admin');
    $pengaju = rkUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rkUser('reviewer', ['name' => 'Sinta']);
    $proposal = rkProposal($pengaju, rkSkema(['kategori' => 'Khusus']));
    rkSubmitReview($reviewer, $proposal, 'khusus', [5, 5, 5, 4]);

    $rubrik = Rubrik::where('track', 'khusus')->firstOrFail();
    expect(Review::where('rubrik_id', $rubrik->id)->exists())->toBeTrue();

    $this->actingAs($admin)->delete(route('admin.rubrik.destroy', $rubrik))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('rubriks', ['track' => 'khusus']);
});

// --- Review lama tetap snapshot ---

test('rk: review lama tetap memakai snapshot setelah rubrik diubah dan kriteria dihapus', function () {
    $admin = rkUser('admin');
    $pengaju = rkUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rkUser('reviewer', ['name' => 'Sinta']);
    $proposal = rkProposal($pengaju, rkSkema());
    rkSubmitReview($reviewer, $proposal, 'penelitian', [4, 5, 4, 4]);

    $review = Review::where('proposal_id', $proposal->id)->firstOrFail();
    expect($review->total_score)->toBe(440)
        ->and($review->rubrik_snapshot['kriteria'][1]['bobot'])->toBe(40);

    // Admin ubah bobot Urgensi 40 -> 25 dan Referensi 15 -> 30
    // (total aktif tetap 100: 15+25+30+30).
    $rubrik = Rubrik::where('track', 'penelitian')->firstOrFail();
    $kriterias = $rubrik->kriterias()->orderBy('urutan')->get();
    $payload = [
        'nama' => $rubrik->nama,
        'skala' => 500,
        'skor_maks' => 5,
        'skor_diizinkan' => '1,2,4,5',
        'kriteria' => [
            ['id' => $kriterias[0]->id, 'nama' => 'Rekam Jejak', 'bobot' => 15, 'aktif' => '1'],
            ['id' => $kriterias[1]->id, 'nama' => 'Urgensi', 'bobot' => 25, 'aktif' => '1'],
            ['id' => $kriterias[2]->id, 'nama' => 'Metode', 'bobot' => 30, 'aktif' => '1'],
            ['id' => $kriterias[3]->id, 'nama' => 'Referensi', 'bobot' => 30, 'aktif' => '1'],
        ],
    ];
    $this->actingAs($admin)->put(route('admin.rubrik.update', $rubrik), $payload)
        ->assertSessionHasNoErrors();

    // Nonaktifkan lalu hapus kriteria Referensi.
    $referensi = $rubrik->kriterias()->where('nama', 'Referensi')->firstOrFail();
    $referensi->update(['aktif' => false]);
    $this->actingAs($admin)->delete(route('admin.rubrik.kriteria.destroy', $referensi));

    // Review lama tidak berubah: snapshot beku, total tetap.
    $review = $review->fresh();
    $penilaian = $review->kriteriaPenilaian();

    expect($penilaian['sumber'])->toBe('snapshot')
        ->and($review->total_score)->toBe(440)
        ->and(array_column($penilaian['kriteria'], 'bobot'))->toBe([15.0, 40.0, 30.0, 15.0])
        ->and(array_column($penilaian['kriteria'], 'nama'))->toBe(['Rekam Jejak', 'Urgensi', 'Metode', 'Referensi']);
});

// --- Hapus rubrik yang dirujuk review LAMA (T1 uji manual regresi #12) ---

test('rk: hapus rubrik yang dirujuk review lama lewat snapshot ditolak meski rubrik_id NULL', function () {
    $admin = rkUser('admin');
    $pengaju = rkUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rkUser('reviewer', ['name' => 'Sinta']);
    $proposal = rkProposal($pengaju, rkSkema(['kategori' => 'Khusus']));
    rkSubmitReview($reviewer, $proposal, 'khusus', [5, 5, 5, 4]);

    $rubrik = Rubrik::where('track', 'khusus')->firstOrFail();
    $review = Review::where('proposal_id', $proposal->id)->firstOrFail();

    // Simulasi review lama pra-rubrik: rubrik_id belum ter-backfill,
    // tapi snapshot-nya masih menyebut rubrik ini.
    expect($review->rubrik_snapshot['rubrik_id'])->toBe($rubrik->id);
    $review->update(['rubrik_id' => null]);
    expect(Review::where('rubrik_id', $rubrik->id)->exists())->toBeFalse();

    $this->actingAs($admin)->delete(route('admin.rubrik.destroy', $rubrik))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('rubriks', ['track' => 'khusus']);
});

test('rk: migrasi backfill mengisi rubrik_id review lama dari kategori skema proposal', function () {
    $admin = rkUser('admin');
    $pengaju = rkUser('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = rkUser('reviewer', ['name' => 'Sinta']);
    $proposal = rkProposal($pengaju, rkSkema(['kategori' => 'Khusus']));

    // Review lama pra-rubrik: tanpa rubrik_id maupun snapshot.
    $review = Review::create([
        'proposal_id' => $proposal->id,
        'reviewer_id' => $reviewer->id,
        'nilai_1' => 5,
        'nilai_2' => 5,
        'nilai_3' => 5,
        'nilai_4' => 4,
        'nilai_5' => 5,
        'nilai_6' => 5,
        'nilai_7' => 5,
        'total_score' => 455,
        'catatan' => 'Bagus.',
    ]);
    expect($review->rubrik_id)->toBeNull();

    // Migrasi sudah jalan sekali saat RefreshDatabase (no-op di tabel
    // kosong); panggil lagi setelah review lama dibuat — idempotent.
    $migrasi = require database_path('migrations/2026_11_30_120000_backfill_rubrik_id_on_reviews.php');
    $migrasi->up();

    $rubrik = Rubrik::where('track', 'khusus')->firstOrFail();
    expect($review->fresh()->rubrik_id)->toBe($rubrik->id);

    // Setelah ter-backfill, guard hapus melihat jejaknya.
    $this->actingAs($admin)->delete(route('admin.rubrik.destroy', $rubrik))
        ->assertSessionHas('error');
    $this->assertDatabaseHas('rubriks', ['track' => 'khusus']);
});
