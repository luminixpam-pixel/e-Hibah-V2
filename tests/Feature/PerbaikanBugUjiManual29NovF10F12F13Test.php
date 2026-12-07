<?php

// Perbaikan temuan uji manual 29 Nov 2026 — F10, F12, F13.
//
// F10 — status "Sedang Direview" inkonsisten antar tempat:
//   ketiga tempat membaca kolom `proposals.status` yang sama, jadi
//   selisih yang teramati hanya mungkin karena status berubah di
//   antara dua pengamatan — TETAPI daftar tugas dashboard reviewer
//   memang memakai predikat berbeda: ia memuat SEMUA proposal yang
//   pernah ditugaskan (termasuk 'Review Selesai'/diputuskan),
//   sementara kartu LPPM, /proposal-sedang-direview, dan
//   /proposal-perlu-direview (cabang reviewer) hanya memakai
//   status 'Sedang Direview'. Akibatnya badge di dashboard reviewer
//   bisa menampilkan 'Sedang Direview' sementara kartu LPPM 0 dan
//   halaman monitoring kosong, dan tugas yang keluar dari status
//   itu hilang dari antrean tanpa penjelasan. Perbaikan
//   (RoleDashboardController::reviewer): daftar tugas hanya memuat
//   proposal ditugaskan + status 'Sedang Direview' — predikat yang
//   sama dengan ketiga tempat lain. Satu-satunya penulis status
//   'Review Selesai' adalah ReviewerController::updateProposalStatus
//   (saat review terakhir masuk); satu-satunya jalur yang menghapus
//   baris penugasan adalah sync() di ProposalController::
//   assignReviewer (plotting ulang ke reviewer lain).
//   Test di bawah meng-assert ketiga tempat sepakat untuk proposal
//   yang sama, termasuk kasus tenggat lewat tapi belum disubmit
//   (status tetap 'Sedang Direview' di ketiga tempat — tenggat
//   tidak mengubah status).
//
// F12 — kolom "Program Studi" di /admin/reviewer selalu
//   'Teknik Informatika': nilai itu berasal dari kolom
//   `users.program_studi` yang diisi seeder dengan konstanta
//   tersebut untuk semua dosen (DosenSisterSeeder:361), sementara
//   data prodi pengguna yang benar ada di kolom string `fakultas`
//   (penempatan, mis. 'S1 - Kedokteran'). Perbaikan
//   (ReviewerController@index + pilih-reviewer.blade.php): kolom
//   Fakultas memakai nama fakultas dari relasi fakultas_id, kolom
//   Program Studi memakai penempatan prodi pengguna (fallback ke
//   kolom program_studi bila penempatannya justru nama fakultas,
//   seperti akun tes). Data seed TIDAK diubah.
//
// F13 — kalender bertentangan: event "Penerimaan Proposal" di grid
//   memakai tanggal periode DB (25 Nov–24 Des 2026) sementara tabel
//   timeline di halaman yang sama memakai templat kaku
//   Februari–April tahun usulan. Perbaikan
//   (monitoring-data.blade.php): baris timeline memakai
//   $periodeStart/$periodeEnd yang sama dengan grid (fallback ke
//   templat Februari–April bila belum ada periode — fallback yang
//   sama dengan grid).
//
// Helper berprefix f101213* agar tidak bentrok dengan file test lain.
//
// CATATAN: tidak ada PHP di VM ini saat penulisan, jadi test belum
// dijalankan — jalankan `php artisan test --filter=f101213` di mesin
// yang punya PHP.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function f101213User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function f101213Fakultas(string $nama = 'Fakultas Teknologi Informasi'): Fakultas
{
    return Fakultas::firstOrCreate(['nama_fakultas' => $nama]);
}

function f101213Proposal(User $pengaju, array $attrs = []): Proposal
{
    return Proposal::create(array_merge([
        'user_id' => $pengaju->id,
        'judul' => 'Proposal uji F10F12F13',
        'nama_ketua' => $pengaju->name,
        'fakultas_prodi' => f101213Fakultas()->id,
        'status' => 'Sedang Direview',
        'status_pendanaan' => 'Proses',
        'biaya' => 1000000,
    ], $attrs));
}

// --- F10: ketiga tempat sepakat ---

test('f101213: F10 tugas aktif tenggat lewat tampil sebagai Sedang Direview di dashboard reviewer, dashboard LPPM, dan halaman sedang-direview', function () {
    $pengaju = f101213User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f101213User('reviewer', ['name' => 'Reviewer Satu Uji']);
    $reviewer2 = f101213User('reviewer', ['name' => 'Reviewer Dua Uji']);
    $lppm = f101213User('lppm', ['name' => 'Staf LPPM Uji']);

    // Kasus dari laporan: tenggat 20 Nov 2026 sudah lewat, belum
    // disubmit — status tetap 'Sedang Direview' (tenggat tidak
    // mengubah status; hanya isiReview/submitReview yang menolak
    // bila tenggat lewat).
    $proposal = f101213Proposal($pengaju, [
        'judul' => 'Proposal F10 aktif tenggat lewat uji',
        'status' => 'Sedang Direview',
        'review_deadline' => now()->subDay(),
    ]);
    $proposal->reviewers()->sync([$reviewer->id, $reviewer2->id]);

    // 1. Dashboard reviewer: tugas tampil dengan statusnya.
    $response = $this->actingAs($reviewer)->get(route('dashboard.reviewer'));
    $response->assertOk();
    $response->assertSee('Proposal F10 aktif tenggat lewat uji');
    $response->assertSee('Sedang Direview');
    $this->assertMatchesRegularExpression('/Total Tugas<\/p>\s*<h2>1<\/h2>/', $response->getContent());

    // 2. Dashboard LPPM: kartu Sedang Direview = 1.
    $response = $this->actingAs($lppm)->get(route('dashboard.lppm'));
    $response->assertOk();
    $this->assertMatchesRegularExpression('/Sedang Direview<\/span>\s*<\/div>\s*<h3>1<\/h3>/', $response->getContent());
    $response->assertSee('Proposal F10 aktif tenggat lewat uji');

    // 3. Halaman /proposal-sedang-direview: tampil untuk LPPM dan
    // untuk reviewer yang ditugaskan.
    $response = $this->actingAs($lppm)->get(route('monitoring.proposalSedangDireview'));
    $response->assertOk();
    $response->assertSee('Proposal F10 aktif tenggat lewat uji');

    $response = $this->actingAs($reviewer)->get(route('monitoring.proposalSedangDireview'));
    $response->assertOk();
    $response->assertSee('Proposal F10 aktif tenggat lewat uji');
});

test('f101213: F10 proposal yang sudah selesai direview keluar dari dashboard reviewer, kartu LPPM, dan halaman sedang-direview sekaligus', function () {
    $pengaju = f101213User('pengaju', ['name' => 'Dr. Andi']);
    $reviewer = f101213User('reviewer', ['name' => 'Reviewer Satu Uji']);
    $lppm = f101213User('lppm', ['name' => 'Staf LPPM Uji']);

    $aktif = f101213Proposal($pengaju, [
        'judul' => 'Proposal F10 masih aktif uji',
        'status' => 'Sedang Direview',
    ]);
    $aktif->reviewers()->attach($reviewer->id);

    $selesai = f101213Proposal($pengaju, [
        'judul' => 'Proposal F10 sudah selesai uji',
        'status' => 'Review Selesai',
    ]);
    $selesai->reviewers()->attach($reviewer->id);
    Review::create([
        'proposal_id' => $selesai->id,
        'reviewer_id' => $reviewer->id,
        'nilai_1' => 5,
        'nilai_2' => 5,
        'nilai_3' => 5,
        'nilai_4' => 5,
        'nilai_5' => 5,
        'nilai_6' => 5,
        'nilai_7' => 5,
        'total_score' => 400,
        'status' => 'disetujui',
    ]);

    // Dashboard reviewer: hanya tugas aktif; tugas selesai tidak
    // tampil di daftar, tapi tercatat di kartu Selesai.
    $response = $this->actingAs($reviewer)->get(route('dashboard.reviewer'));
    $response->assertOk();
    $response->assertSee('Proposal F10 masih aktif uji');
    $response->assertDontSee('Proposal F10 sudah selesai uji');
    $this->assertMatchesRegularExpression('/Total Tugas<\/p>\s*<h2>1<\/h2>/', $response->getContent());
    $this->assertMatchesRegularExpression('/Selesai<\/p>\s*<h2>1<\/h2>/', $response->getContent());

    // Dashboard LPPM: Sedang Direview 1, Review Selesai 1.
    $response = $this->actingAs($lppm)->get(route('dashboard.lppm'));
    $response->assertOk();
    $this->assertMatchesRegularExpression('/Sedang Direview<\/span>\s*<\/div>\s*<h3>1<\/h3>/', $response->getContent());
    $this->assertMatchesRegularExpression('/Review Selesai<\/span>\s*<\/div>\s*<h3>1<\/h3>/', $response->getContent());

    // Halaman sedang-direview (LPPM maupun reviewer): hanya tugas aktif.
    foreach ([$lppm, $reviewer] as $user) {
        $response = $this->actingAs($user)->get(route('monitoring.proposalSedangDireview'));
        $response->assertOk();
        $response->assertSee('Proposal F10 masih aktif uji');
        $response->assertDontSee('Proposal F10 sudah selesai uji');
    }

    // Antrean perlu-direview untuk reviewer: hanya tugas aktif.
    $response = $this->actingAs($reviewer)->get(route('monitoring.proposalPerluDireview'));
    $response->assertOk();
    $response->assertSee('Proposal F10 masih aktif uji');
    $response->assertDontSee('Proposal F10 sudah selesai uji');
});

// --- F12: kolom Program Studi sesuai data pengguna ---

test('f101213: F12 kolom Program Studi di admin reviewer menampilkan prodi pengguna, bukan Teknik Informatika untuk semua', function () {
    $admin = f101213User('admin', ['name' => 'Admin Uji']);
    $kedokteran = f101213Fakultas('Fakultas Kedokteran');
    $fti = f101213Fakultas('Fakultas Teknologi Informasi');

    // Dosen Kedokteran: penempatan 'S1 - Kedokteran', tetapi kolom
    // program_studi berisi konstanta seeder 'Teknik Informatika'.
    f101213User('pengaju', [
        'name' => 'Dr. AAN ROYHAN UJI',
        'email' => 'aan.royhan.uji@yarsi.ac.id',
        'fakultas' => 'S1 - Kedokteran',
        'fakultas_id' => $kedokteran->id,
        'program_studi' => 'Teknik Informatika',
    ]);

    // Akun tes FTI: penempatannya nama fakultas, program_studi-nya
    // memang 'Teknik Informatika' (jalur fallback).
    f101213User('pengaju', [
        'name' => 'Dosen Pengaju Uji',
        'email' => 'dosen.pengaju.uji@yarsi.ac.id',
        'fakultas' => 'Fakultas Teknologi Informasi',
        'fakultas_id' => $fti->id,
        'program_studi' => 'Teknik Informatika',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.reviewer.index'));
    $response->assertOk();

    // Prodi dosen Kedokteran tampil dari penempatannya, fakultas
    // dari relasi — masing-masing tepat satu kali di tabel.
    expect(substr_count($response->getContent(), 'S1 - Kedokteran'))->toBe(1);
    expect(substr_count($response->getContent(), 'Fakultas Kedokteran'))->toBe(1);

    // 'Teknik Informatika' hanya muncul sekali: prodi akun tes FTI
    // (jalur fallback). Tanpa perbaikan, dosen Kedokteran ikut
    // menampilkannya sehingga hitungannya 2.
    expect(substr_count($response->getContent(), 'Teknik Informatika'))->toBe(1);
});

// --- F13: grid kalender dan timeline memakai periode yang sama ---

test('f101213: F13 timeline Penerimaan Proposal memakai tanggal periode DB yang sama dengan grid kalender', function () {
    $admin = f101213User('admin', ['name' => 'Admin Uji']);

    HibahPeriod::create([
        'nama' => 'Periode Uji F13',
        'start_date' => '2026-11-25',
        'end_date' => '2026-12-24',
    ]);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));
    $response->assertOk();

    // Timeline: baris Penerimaan Proposal kini November – Desember,
    // bukan templat Februari – April. L15 (uji manual #20): nama
    // bulan Indonesia (translatedFormat + locale 'id').
    $response->assertSee('November – Desember');
    $response->assertDontSee('Februari – April');

    // Grid: tanggal periode DB tetap dipakai event kalender.
    $response->assertSee('2026-11-25');
    $response->assertSee('2026-12-24');

    // Event lain (templat) tidak tersentuh.
    $response->assertSee('Pengumpulan Proposal ke Universitas');
    $response->assertSee('Pelaksanaan Penelitian');
});

test('f101213: F13 tanpa periode di DB, timeline dan grid sama-sama memakai templat Februari–April', function () {
    $admin = f101213User('admin', ['name' => 'Admin Uji']);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));
    $response->assertOk();

    // L15 (uji manual #20): nama bulan Indonesia.
    $response->assertSee('Februari – April');
    $response->assertSee('Penerimaan Proposal');
});
