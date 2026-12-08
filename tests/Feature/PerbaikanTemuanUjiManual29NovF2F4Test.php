<?php

// Perbaikan temuan F2 + F4 uji manual 29 Nov 2026.
//
// F2 — Plotting reviewer di /proposal-perlu-direview masih textbox +
//   autocomplete, bukan <select> native. Akar penyebab (terbukti dari
//   kode): perbaikan D2 di d65e03b hanya menyentuh /lppm/plotting
//   (ProposalReviewerController@plotting + plotting.blade.php); halaman
//   /proposal-perlu-direview TERLEWAT, bukan sengaja berbeda — tidak ada
//   alasan kode yang membedakan kedua form: keduanya POST ke
//   ProposalController@assignReviewer yang sama dengan field yang sama
//   (reviewer_1, reviewer_2, review_deadline), dan controller
//   perluDireview() bahkan tidak mengirim $kandidat ke view.
//   Perbaikan: perluDireview() kini membangun $kandidat per proposal
//   lewat candidatesFor() yang sama, dan form-nya diganti <select>
//   native mengikuti pola D2 di plotting.blade.php (opsi dirender
//   server, bisa dipilih klik maupun keyboard, tanpa JS).
//   Label tombol: assignReviewer hanya menerima proposal "Lolos
//   Administrasi", jadi reviewer yang sudah ditugaskan TIDAK BISA
//   diubah dari halaman ini — satu-satunya aksi adalah memperpanjang
//   tenggat. Tombol di cabang sudah-ditugaskan kini selalu berlabel
//   "Perpanjang Tenggat" (dulu "Ubah Tenggat & Reviewer" bila status
//   bukan "Sedang Direview", mis. "Hasil Revisi").
//   PERUBAHAN 1 Des 2026 (F2, keputusan user, commit 80808b3): baris
//   "Hasil Revisi" tidak lagi berlabel "Perpanjang Tenggat" —
//   revisi pengaju dikembalikan ke reviewer yang sama untuk dinilai
//   ulang, jadi labelnya "Kembalikan ke Reviewer" dan form-nya
//   (route proposal.kembalikanKeReviewer) dirender langsung, bukan
//   di balik toggle. Test f2f4 untuk baris Hasil Revisi diperbarui
//   mengikuti perilaku baru ini; "Perpanjang Tenggat" kini hanya
//   berlaku untuk baris "Sedang Direview".
// Helper berprefix f2f4* agar tidak bentrok dengan file test lain.
//
// F4 — Autocomplete form pengajuan MATI (nama anggota & nama komponen
//   RAB) di /proposal/create. Akar penyebab (terbukti dari kode):
//   form ini TIDAK PUNYA endpoint fetch sama sekali — anggota + RAB
//   hanya mengandalkan <datalist> native, sementara pencarian reviewer
//   di /proposal-perlu-direview (yang terbukti menampilkan saran di
//   browser penguji) memakai fetch + kotak saran JS. Wiring datalist
//   sendiri BENAR (sudah diverifikasi + dikunci test D1): controller
//   create/edit mengirim $all_dosen/$users + $daftarKomponenRab
//   (9 bawaan, termasuk "Honorarium"), id datalist cocok dengan atribut
//   list, dan nama seed ("Reviewer Proposal", "Dosen Pengaju",
//   "Honorarium") semuanya cocok prefix dengan ketikan penguji
//   ("reviewer"/"dos"/"honor") di model pencocokan browser apa pun —
//   jadi tidak adanya saran di uji itu tidak bisa dijelaskan dari kode
//   server. Perbaikan: datalist diganti kotak saran yang dirender JS,
//   mekanisme yang sama dengan pencarian reviewer yang terbukti jalan:
//   anggota dicari lewat endpoint search-reviewer yang sudah ada
//   (param roles baru, lihat bawah), nama komponen RAB difilter lokal
//   dari daftar yang sama dengan validasi server. Datalist dihapus
//   (create + edit) agar tidak ada dua popup saran sekaligus; validasi
//   server (Rule::in daftar komponen) tidak berubah.
//   Endpoint: ProposalReviewerController@search kini menerima param
//   opsional `roles` (allowlist pengaju,reviewer; default reviewer saja
//   seperti dulu) supaya autocomplete anggota mencakup pengaju —
//   populasi anggota tim menurut resolveAnggota — tanpa route baru.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function f2f4User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f2f4PeriodeAktif(): HibahPeriod
{
    return HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
}

function f2f4Fakultas(): Fakultas
{
    return Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);
}

function f2f4Proposal(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji F2F4',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => f2f4Fakultas()->id,
        'status' => 'Lolos Verifikasi Fakultas',
        'biaya' => 1000000,
    ], $attrs));
}

// --- F2: <select> native di /proposal-perlu-direview ---

test('f2f4: halaman perlu-direview memakai select native dari kandidat untuk plotting', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer1 = f2f4User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = f2f4User('reviewer', ['name' => 'Budi Santoso']);
    f2f4Proposal($pengaju, ['judul' => 'Proposal plotting F2']);

    $response = $this->actingAs(f2f4User('admin'))->get(route('monitoring.proposalPerluDireview'));

    $response->assertOk();
    $response->assertSee('Proposal plotting F2');
    // Kontrol pilih reviewer adalah <select> native berisi kedua kandidat.
    $response->assertSee('<select name="reviewer_1"', false);
    $response->assertSee('<select name="reviewer_2"', false);
    $response->assertSee('<option value="'.$reviewer1->id.'"', false);
    $response->assertSee('Sinta Maharani');
    $response->assertSee('<option value="'.$reviewer2->id.'"', false);
    $response->assertSee('Budi Santoso');
    // Textbox + autocomplete lama sudah tidak ada; halaman ini tidak lagi
    // memanggil endpoint pencarian reviewer.
    $response->assertDontSee('Cari Reviewer 1...', false);
    $response->assertDontSee('reviewer-search', false);
    $response->assertDontSee('/admin/proposal/search-reviewer', false);
});

test('f2f4: penugasan reviewer dari select native perlu-direview mengubah status jadi Sedang Direview', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer1 = f2f4User('reviewer', ['name' => 'Sinta Maharani']);
    $reviewer2 = f2f4User('reviewer', ['name' => 'Budi Santoso']);
    $proposal = f2f4Proposal($pengaju, ['judul' => 'Proposal plotting F2 submit']);

    $response = $this->actingAs(f2f4User('admin'))->post(route('proposal.assignReviewer', $proposal->id), [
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
});

// --- F2: label tombol saat reviewer sudah ditugaskan ---

test('f2f4: tombol toggle berlabel Ubah Reviewer & Tenggat untuk proposal Sedang Direview', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer1 = f2f4User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f2f4User('reviewer', ['name' => 'Dewi']);
    $proposal = f2f4Proposal($pengaju, [
        'judul' => 'Proposal sedang direview F2',
        'status' => 'Sedang Direview',
        'review_deadline' => now()->addWeek(),
    ]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $response = $this->actingAs(f2f4User('admin'))->get(route('monitoring.proposalPerluDireview'));

    $response->assertOk();
    $response->assertSee('Proposal sedang direview F2');
    // Perubahan perilaku yang disengaja (T5 uji manual regresi #12):
    // reviewer kini bisa diubah dari halaman ini — tombol toggle
    // "Ubah Reviewer & Tenggat", form Ubah Reviewer + form
    // Perpanjang Tenggat sama-sama dirender.
    $response->assertSee('Ubah Reviewer & Tenggat');
    $response->assertSee('Ubah Reviewer');
    $response->assertSee('Perpanjang Tenggat');
    $response->assertSee('Simpan Tenggat Baru');
    $response->assertSee(route('proposal.assignReviewer', $proposal->id));
    $response->assertDontSee('tidak dapat diubah dari halaman ini');
    $response->assertDontSee('Ubah Tenggat & Reviewer');
});

test('f2f4: tombol toggle berlabel Kembalikan ke Reviewer untuk proposal Hasil Revisi yang sudah punya reviewer', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer1 = f2f4User('reviewer', ['name' => 'Sinta']);
    $reviewer2 = f2f4User('reviewer', ['name' => 'Dewi']);
    $proposal = f2f4Proposal($pengaju, [
        'judul' => 'Proposal hasil revisi F2',
        'status' => 'Hasil Revisi',
        'review_deadline' => now()->addWeek(),
    ]);
    $proposal->reviewers()->sync([$reviewer1->id, $reviewer2->id]);

    $response = $this->actingAs(f2f4User('admin'))->get(route('monitoring.proposalPerluDireview'));

    $response->assertOk();
    $response->assertSee('Proposal hasil revisi F2');
    // Perubahan perilaku yang disengaja (F2, keputusan user 1 Des
    // 2026, commit 80808b3): revisi pengaju dikembalikan ke reviewer
    // yang sama untuk dinilai ulang. Baris Hasil Revisi kini berlabel
    // "Kembalikan ke Reviewer" dan form-nya dirender langsung (bukan
    // di balik toggle); form "Perpanjang Tenggat" hanya berlaku untuk
    // baris "Sedang Direview", jadi string itu tidak ada lagi di
    // halaman untuk baris ini. Label lama "Ubah Tenggat & Reviewer"
    // juga tidak muncul (cabang belum-ditugaskan tidak dirender di
    // sini karena reviewer sudah ditugaskan).
    $response->assertSee('Kembalikan ke Reviewer');
    $response->assertSee(route('proposal.kembalikanKeReviewer', $proposal->id));
    $response->assertDontSee('Ubah Tenggat & Reviewer');
    $response->assertDontSee('Perpanjang Tenggat');
});

// --- F4: endpoint pencarian anggota (param roles) ---

test('f2f4: endpoint pencarian anggota mengembalikan pengaju dan reviewer yang namanya cocok', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Sinta Lestari']);
    $reviewer = f2f4User('reviewer', ['name' => 'Sinta Maharani']);
    f2f4User('reviewer', ['name' => 'Budi Santoso']);
    f2f4User('admin', ['name' => 'Sinta Admin']);

    $response = $this->actingAs($pengaju)
        ->getJson(route('admin.proposal.search-reviewer', ['q' => 'Sinta', 'roles' => 'pengaju,reviewer']));

    $response->assertOk();
    $response->assertJsonCount(2);
    $response->assertJsonFragment(['id' => $pengaju->id, 'name' => 'Sinta Lestari']);
    $response->assertJsonFragment(['id' => $reviewer->id, 'name' => 'Sinta Maharani']);
    $response->assertJsonMissing(['name' => 'Sinta Admin']);
});

test('f2f4: endpoint pencarian tanpa roles tetap hanya reviewer', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Sinta Lestari']);
    $reviewer = f2f4User('reviewer', ['name' => 'Sinta Maharani']);
    f2f4User('reviewer', ['name' => 'Budi Santoso']);

    $response = $this->actingAs($pengaju)
        ->getJson(route('admin.proposal.search-reviewer', ['q' => 'Sinta']));

    $response->assertOk();
    $response->assertJsonCount(1);
    $response->assertJsonFragment(['id' => $reviewer->id, 'name' => 'Sinta Maharani']);
});

test('f2f4: endpoint pencarian mengabaikan peran di luar allowlist', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Sinta Lestari']);
    $reviewer = f2f4User('reviewer', ['name' => 'Sinta Maharani']);
    f2f4User('admin', ['name' => 'Sinta Admin']);
    f2f4User('lppm', ['name' => 'Sinta LPPM']);

    $response = $this->actingAs($pengaju)
        ->getJson(route('admin.proposal.search-reviewer', ['q' => 'Sinta', 'roles' => 'admin,lppm']));

    $response->assertOk();
    $response->assertJsonCount(1);
    $response->assertJsonFragment(['id' => $reviewer->id, 'name' => 'Sinta Maharani']);
});

// --- F4: wiring kotak saran di form create/edit ---

test('f2f4: form buat proposal memakai kotak saran fetch untuk anggota dan daftar lokal untuk RAB', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Dosen Pengusul']);
    f2f4PeriodeAktif();

    $response = $this->actingAs($pengaju)->get(route('proposal.create'));

    $response->assertOk();
    // Anggota: JS memanggil endpoint pencarian dengan roles pengaju+reviewer.
    $response->assertSee('/admin/proposal/search-reviewer', false);
    $response->assertSee('roles=pengaju,reviewer', false);
    $response->assertSee('anggota-search', false);
    // RAB: daftar komponen yang sama dengan validasi server dirender
    // sebagai data JS untuk filter lokal ("honor" → "Honorarium").
    $response->assertSee('rab-nama-search', false);
    $response->assertSee('Honorarium');
    $response->assertSee('ATK');
    // Datalist native sudah tidak dipakai lagi di form ini.
    $response->assertDontSee('<datalist', false);
    $response->assertDontSee('list="dosen-list"', false);
    $response->assertDontSee('list="komponen-rab-list"', false);
});

test('f2f4: form edit proposal memakai kotak saran yang sama dengan form buat', function () {
    $pengaju = f2f4User('pengaju', ['name' => 'Dosen Pengusul']);
    f2f4PeriodeAktif();
    $proposal = f2f4Proposal($pengaju, ['judul' => 'Proposal draft F4', 'status' => 'Draft']);

    $response = $this->actingAs($pengaju)->get(route('proposal.edit', $proposal->id));

    $response->assertOk();
    $response->assertSee('/admin/proposal/search-reviewer', false);
    $response->assertSee('roles=pengaju,reviewer', false);
    $response->assertSee('anggota-search', false);
    $response->assertSee('rab-nama-search', false);
    $response->assertSee('Honorarium');
    $response->assertDontSee('<datalist', false);
    $response->assertDontSee('list="user-list"', false);
    $response->assertDontSee('list="komponen-rab-list"', false);
});
