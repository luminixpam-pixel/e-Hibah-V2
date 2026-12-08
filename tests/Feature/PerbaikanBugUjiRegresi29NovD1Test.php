<?php

// Perbaikan defect D1 uji regresi penuh 29 Nov 2026 (KRITIS):
// autocomplete tidak pernah menampilkan saran di mana pun.
// - Pencarian reviewer di /proposal-perlu-direview: JS memanggil
//   `/admin/search-reviewer`, padahal route itu TIDAK ADA — endpoint
//   yang benar adalah GET /admin/proposal/search-reviewer
//   (route 'admin.proposal.search-reviewer',
//   ProposalReviewerController@search). Fetch 404 membuat res.json()
//   melempar sehingga kotak saran tidak pernah terisi, hidden input
//   reviewer_1/reviewer_2 tetap kosong, dan assignReviewer menolak
//   dengan "Reviewer 1/2 harus dipilih dari list."
//   Perbaikan: JS kini memanggil route bernama itu.
// - Datalist anggota + komponen RAB di form create/edit: penyebab dari
//   kode TIDAK terbukti — controller create/edit mengirim $all_dosen /
//   $users (pengaju + reviewer) dan $daftarKomponenRab
//   (Setting::daftarKomponenRab, minimal 9 bawaan), composer
//   AppServiceProvider mencakup nama view yang dipakai route, atribut
//   list pada input (termasuk yang dibuat tambahAnggota/tambahRab)
//   cocok dengan id datalist, dan datalist berada di dalam
//   @section('content'). Test D1 di sini DULU mengunci wiring itu agar
//   regresi sumber data kosong tertangkap, tanpa menebak perbaikan
//   browser. Temuan F4 uji manual 29 Nov 2026 (sore) kemudian membuktikan
//   datalist itu TIDAK PERNAH menampilkan saran di browser penguji
//   ("reviewer"/"dos"/"honor" → kosong), jadi mekanismenya diganti:
//   datalist dihapus, anggota memakai kotak saran fetch (endpoint
//   search-reviewer + roles=pengaju,reviewer) dan RAB memakai kotak
//   saran dari daftar lokal yang sama. Dua test datalist di bawah
//   diperbarui untuk mengunci mekanisme baru itu (bukan datalist).
// - Validasi RAB (store/update) memakai daftar yang sama dengan
//   datalist: Setting::daftarKomponenRab().
// Helper berprefix d1* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function d1User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function d1PeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function d1Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function d1Proposal(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji D1',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => d1Fakultas()->id,
        'status' => 'Lolos Verifikasi Fakultas',
        'biaya' => 1000000,
    ], $attrs));
}

// --- (3) Pencarian reviewer: endpoint mengembalikan hasil ---

test('d1: endpoint pencarian reviewer mengembalikan reviewer yang namanya cocok', function () {
    $lppm = d1User('lppm', ['name' => 'Staf LPPM']);
    $reviewer = d1User('reviewer', ['name' => 'Sinta Maharani']);
    d1User('reviewer', ['name' => 'Budi Santoso']);
    d1User('pengaju', ['name' => 'Sinta Lestari']);

    $response = $this->actingAs($lppm)
        ->getJson(route('admin.proposal.search-reviewer', ['q' => 'Sinta']));

    $response->assertOk();
    $response->assertJsonCount(1);
    $response->assertJsonFragment(['id' => $reviewer->id, 'name' => 'Sinta Maharani']);
});

test('d1: halaman perlu-direview memakai select native, bukan textbox autocomplete (F2)', function () {
    $admin = d1User('admin', ['name' => 'Admin Uji']);
    $pengaju = d1User('pengaju', ['name' => 'Dr. Andi']);
    d1Proposal($pengaju, ['judul' => 'Proposal menunggu plotting D1']);

    $response = $this->actingAs($admin)->get(route('monitoring.proposalPerluDireview'));

    $response->assertOk();
    // F2: textbox "Cari Reviewer 1..." + fetch ke endpoint pencarian
    // diganti <select> native dari $kandidat (pola D2 plotting).
    $response->assertSee('<select name="reviewer_1"', false);
    $response->assertSee('<select name="reviewer_2"', false);
    $response->assertDontSee('Cari Reviewer 1...');
    $response->assertDontSee('/admin/proposal/search-reviewer', false);
    $response->assertDontSee('fetch(`/admin/search-reviewer', false);
});

// --- (1) Kotak saran anggota + (2) kotak saran komponen RAB: ter-render ---

test('d1: kotak saran anggota dan RAB dirender di form buat proposal (F4: datalist diganti)', function () {
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1User('reviewer', ['name' => 'Dr. Sinta Maharani']);
    d1PeriodeAktif();

    $response = $this->actingAs($pengaju)->get(route('proposal.create'));

    $response->assertOk();
    // Anggota: JS memanggil endpoint pencarian dengan roles pengaju+reviewer.
    $response->assertSee('/admin/proposal/search-reviewer', false);
    $response->assertSee('roles=pengaju,reviewer', false);
    $response->assertSee('anggota-search', false);
    // RAB: daftar komponen yang sama dengan validasi server dirender
    // sebagai data JS untuk filter lokal.
    $response->assertSee('rab-nama-search', false);
    $response->assertSee('Honorarium');
    // Datalist native sudah tidak dipakai lagi (F4).
    $response->assertDontSee('<datalist', false);
});

test('d1: kotak saran anggota dan RAB dirender di form edit proposal (F4: datalist diganti)', function () {
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1User('reviewer', ['name' => 'Dr. Sinta Maharani']);
    d1PeriodeAktif();
    $proposal = d1Proposal($pengaju, ['judul' => 'Proposal draft D1', 'status' => 'Draft']);

    $response = $this->actingAs($pengaju)->get(route('proposal.edit', $proposal->id));

    $response->assertOk();
    $response->assertSee('/admin/proposal/search-reviewer', false);
    $response->assertSee('roles=pengaju,reviewer', false);
    $response->assertSee('anggota-search', false);
    $response->assertSee('rab-nama-search', false);
    $response->assertSee('Honorarium');
    $response->assertDontSee('<datalist', false);
});

// --- (2) Validasi RAB memakai daftar yang sama dengan datalist ---

test('d1: validasi RAB menerima komponen dari daftar yang sama dengan datalist', function () {
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1PeriodeAktif();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), [
        'aksi' => 'draft',
        'judul' => 'Draft RAB valid D1',
        'rab' => [
            ['nama_komponen' => 'Honorarium', 'jumlah' => 5000000, 'keterangan' => ''],
        ],
    ]);

    $response->assertSessionHasNoErrors('rab.0.nama_komponen');
    $response->assertRedirect();
});

// B5 (uji manual #22 Fase B): komponen RAB tak dikenal TIDAK LAGI
// ditolak validasi — ia masuk bucket fallback (Penelitian untuk
// track penelitian) dan ditolak lewat batas bucket saat submit
// (flash error, bukan validation error). Draft dibebaskan dari cek
// bucket, jadi test ini memakai submit agar penolakannya teruji.
test('d1: validasi RAB menolak komponen di luar daftar', function () {
    Storage::fake('public');
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1PeriodeAktif();
    $skema = Skema::create([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ]);
    $fakultas = d1Fakultas();

    // 'Honor' bukan komponen terdaftar: masuk bucket fallback
    // Penelitian = 100% dari total RAB > maks 55% → ditolak.
    $response = $this->actingAs($pengaju)->post(route('proposal.store'), [
        'aksi' => 'submit',
        'judul' => 'Draft RAB tidak valid D1',
        'nama_ketua' => 'Dosen Pengusul',
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
        'rab' => [
            ['nama_komponen' => 'Honor', 'jumlah' => 5000000, 'keterangan' => ''],
        ],
        'anggota' => [],
    ]);

    $response->assertSessionHas('error');
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('proposals', ['judul' => 'Draft RAB tidak valid D1']);
});
