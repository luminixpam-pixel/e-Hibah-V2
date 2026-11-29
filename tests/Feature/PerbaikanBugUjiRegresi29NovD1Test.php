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
//   @section('content'). Test di sini mengunci wiring itu agar regresi
//   sumber data kosong tertangkap, tanpa menebak perbaikan browser.
// - Validasi RAB (store/update) memakai daftar yang sama dengan
//   datalist: Setting::daftarKomponenRab().
// Helper berprefix d1* agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        'status' => 'Lolos Administrasi',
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

test('d1: halaman perlu-direview memanggil endpoint pencarian reviewer yang benar', function () {
    $admin = d1User('admin', ['name' => 'Admin Uji']);
    $pengaju = d1User('pengaju', ['name' => 'Dr. Andi']);
    d1Proposal($pengaju, ['judul' => 'Proposal menunggu plotting D1']);

    $response = $this->actingAs($admin)->get(route('monitoring.proposalPerluDireview'));

    $response->assertOk();
    $response->assertSee('Cari Reviewer 1...');
    $response->assertSee('/admin/proposal/search-reviewer', false);
    $response->assertDontSee('fetch(`/admin/search-reviewer', false);
});

// --- (1) Datalist anggota + (2) datalist komponen RAB: ter-render berisi opsi ---

test('d1: datalist dosen dan komponen RAB dirender di form buat proposal', function () {
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1User('reviewer', ['name' => 'Dr. Sinta Maharani']);
    d1PeriodeAktif();

    $response = $this->actingAs($pengaju)->get(route('proposal.create'));

    $response->assertOk();
    $response->assertSee('<datalist id="dosen-list"', false);
    $response->assertSee('Dr. Sinta Maharani');
    $response->assertSee('<datalist id="komponen-rab-list"', false);
    $response->assertSee('Honorarium');
});

test('d1: datalist anggota dan komponen RAB dirender di form edit proposal', function () {
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1User('reviewer', ['name' => 'Dr. Sinta Maharani']);
    d1PeriodeAktif();
    $proposal = d1Proposal($pengaju, ['judul' => 'Proposal draft D1', 'status' => 'Draft']);

    $response = $this->actingAs($pengaju)->get(route('proposal.edit', $proposal->id));

    $response->assertOk();
    $response->assertSee('<datalist id="user-list"', false);
    $response->assertSee('Dr. Sinta Maharani');
    $response->assertSee('<datalist id="komponen-rab-list"', false);
    $response->assertSee('Honorarium');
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

test('d1: validasi RAB menolak komponen di luar daftar', function () {
    $pengaju = d1User('pengaju', ['name' => 'Dosen Pengusul']);
    d1PeriodeAktif();

    $response = $this->actingAs($pengaju)->post(route('proposal.store'), [
        'aksi' => 'draft',
        'judul' => 'Draft RAB tidak valid D1',
        'rab' => [
            ['nama_komponen' => 'Honor', 'jumlah' => 5000000, 'keterangan' => ''],
        ],
    ]);

    $response->assertSessionHasErrors('rab.0.nama_komponen');
});
