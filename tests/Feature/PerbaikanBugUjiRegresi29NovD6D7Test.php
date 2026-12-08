<?php

// Perbaikan defect uji regresi penuh 29 Nov 2026 (D6 + D7):
// - D6: pencarian /admin/reviewer kini server-side (nama/username/
//   email/NIDN + paginate + withQueryString), cerminan
//   AdminController@indexUsers; filter klien (JS keyup) dihapus.
// - D7a: kartu admin "Ditolak / Direvisi" dihitung dari status yang
//   sama dengan isi /proposal-direvisi, dan filter halaman itu
//   mencakup 'Revisi Verifikasi Fakultas' + 'Revisi'.
// - D7b: kartu reviewer "Total Tugas" menaut ke daftar tugas di
//   dashboard reviewer (satu-satunya daftar lengkap semua tugas).
//   DIUBAH oleh perbaikan F10 (uji manual 29 Nov 2026): daftar
//   tugas dashboard reviewer kini hanya tugas AKTIF (status
//   'Sedang Direview') — lihat test F10 di bawah; tugas selesai
//   tercatat di kartu 'Selesai'.
// - D7c: kartu pengaju "Dikirim" menghitung proposal yang sudah
//   dikirim dan masih dalam proses (bukan hanya status 'Dikirim').
// - perluDireviewCount (DashboardController): dihitung dari 5 status
//   yang sama dengan whereIn di ProposalController::perluDireview.
// Helper berprefix d6d7* agar tidak bentrok dengan helper pekerja
// lain (ub5c*, pu4*, ub5* bila ada).
//
// CATATAN: tidak ada PHP di VM ini saat penulisan, jadi test belum
// dijalankan — jalankan `php artisan test --filter=d6d7` di mesin
// yang punya PHP.
//
// CATATAN 2: test D7a (halaman + kartu) dan D7c menegaskan perilaku
// yang HANYA benar setelah patch koordinator diterapkan (lihat
// laporan: ProposalController::proposalDirevisi dan
// RoleDashboardController::admin / ::pengaju). Sampai patch itu
// diterapkan, test-test tersebut MERAH dengan sengaja — jangan
// dilonggarkan. Test D6, D7b, dan perluDireviewCount harus HIJAU
// dengan perubahan di batch ini saja.
//
// CATATAN 3 (perbaikan F10, uji manual 29 Nov 2026): test D7b di
// file ini DIGANTI — dashboard reviewer tidak lagi memuat semua
// tugas yang pernah ditugaskan, hanya tugas AKTIF (status
// 'Sedang Direview'). CATATAN 2 di atas soal "D7b harus HIJAU
// dengan perubahan di batch ini saja" tidak lagi berlaku untuk
// D7b; yang berlaku adalah test F10 penggantinya di bawah dan
// PerbaikanBugUjiManual29NovF10F12F13Test.

use App\Http\Controllers\DashboardController;
use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function d6d7User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function d6d7Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function d6d7Proposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Dikirim',
        'status_pendanaan' => 'Proses',
        'biaya' => 1000000,
    ], $attrs));
}

// --- D6: pencarian server-side di /admin/reviewer ---

test('d6d7: pencarian admin reviewer menemukan pengguna yang ada di halaman 2', function () {
    $admin = d6d7User('admin', ['name' => 'Admin Uji']);
    for ($i = 1; $i <= 25; $i++) {
        d6d7User('pengaju', ['name' => 'Pengguna '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
    }
    // Target sengaja diurutkan di halaman 2 (nama diawali Z).
    d6d7User('pengaju', [
        'name' => 'Zulkifli Target',
        'email' => 'zulkifli.target@yarsi.ac.id',
        'nidn' => '9988776655',
    ]);

    // Tanpa pencarian, target tidak ada di halaman 1.
    $response = $this->actingAs($admin)->get(route('admin.reviewer.index'));
    $response->assertOk();
    $response->assertDontSee('Zulkifli Target');

    // Dengan ?search=, target ditemukan meski bukan di halaman 1.
    $response = $this->actingAs($admin)->get(route('admin.reviewer.index', ['search' => 'Zulkifli']));
    $response->assertOk();
    $response->assertSee('Zulkifli Target');
    $response->assertSee('zulkifli.target@yarsi.ac.id');
    $response->assertDontSee('Pengguna 01');
});

test('d6d7: pencarian admin reviewer memakai email dan NIDN serta ?search= dipertahankan di pagination', function () {
    $admin = d6d7User('admin', ['name' => 'Admin Uji']);
    for ($i = 1; $i <= 25; $i++) {
        d6d7User('pengaju', [
            'name' => 'CariSaya '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'email' => 'carisaya'.$i.'@yarsi.ac.id',
        ]);
    }
    d6d7User('pengaju', ['name' => 'Budi NIDN', 'email' => 'budi@yarsi.ac.id', 'nidn' => '1122334455']);

    // Cari lewat email.
    $response = $this->actingAs($admin)->get(route('admin.reviewer.index', ['search' => 'carisaya25']));
    $response->assertOk();
    $response->assertSee('CariSaya 25');
    $response->assertDontSee('CariSaya 01');

    // Cari lewat NIDN.
    $response = $this->actingAs($admin)->get(route('admin.reviewer.index', ['search' => '1122334455']));
    $response->assertOk();
    $response->assertSee('Budi NIDN');
    $response->assertDontSee('CariSaya 01');

    // ?search= dipertahankan di tautan pagination dan halaman 2
    // dari hasil pencarian menampilkan baris berikutnya.
    $response = $this->actingAs($admin)->get(route('admin.reviewer.index', ['search' => 'CariSaya']));
    $response->assertOk();
    $response->assertSee('CariSaya 01');
    $response->assertDontSee('CariSaya 21');
    $response->assertSee('search=CariSaya', false);

    $response = $this->actingAs($admin)->get(route('admin.reviewer.index', ['search' => 'CariSaya', 'page' => 2]));
    $response->assertOk();
    $response->assertSee('CariSaya 21');
    $response->assertDontSee('CariSaya 01');
});

test('d6d7: pencarian admin reviewer tanpa hasil menampilkan tabel kosong, bukan seluruh daftar', function () {
    $admin = d6d7User('admin', ['name' => 'Admin Uji']);
    d6d7User('pengaju', ['name' => 'Pengguna Ada']);

    $response = $this->actingAs($admin)->get(route('admin.reviewer.index', ['search' => 'tidakadaorangini']));

    $response->assertOk();
    $response->assertSee('Tidak ada data user.');
    $response->assertDontSee('Pengguna Ada');
});

// --- D7a: kartu admin "Ditolak / Direvisi" vs /proposal-direvisi ---

test('d6d7: halaman proposal-direvisi memuat proposal Revisi Verifikasi Fakultas dan Revisi', function () {
    $admin = d6d7User('admin', ['name' => 'Admin Uji']);
    $pengaju = d6d7User('pengaju', ['name' => 'Dr. Andi']);
    $skema = d6d7Skema();
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal revisi administrasi uji', 'status' => 'Revisi Verifikasi Fakultas']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal revisi uji', 'status' => 'Revisi']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal ditolak uji', 'status' => 'Ditolak', 'status_pendanaan' => 'Ditolak']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal direvisi keputusan uji', 'status' => 'Direvisi', 'status_pendanaan' => 'Direvisi']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal disetujui uji', 'status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);

    $response = $this->actingAs($admin)->get(route('monitoring.proposalDirevisi'));

    $response->assertOk();
    $response->assertSee('Proposal revisi administrasi uji');
    $response->assertSee('Proposal revisi uji');
    $response->assertSee('Proposal ditolak uji');
    $response->assertSee('Proposal direvisi keputusan uji');
    $response->assertDontSee('Proposal disetujui uji');
});

test('d6d7: kartu admin Ditolak/Direvisi sama dengan jumlah isi halaman proposal-direvisi', function () {
    $admin = d6d7User('admin', ['name' => 'Admin Uji']);
    $pengaju = d6d7User('pengaju', ['name' => 'Dr. Andi']);
    $skema = d6d7Skema();
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal revisi administrasi uji', 'status' => 'Revisi Verifikasi Fakultas']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal revisi uji', 'status' => 'Revisi']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal ditolak uji', 'status' => 'Ditolak', 'status_pendanaan' => 'Ditolak']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal direvisi keputusan uji', 'status' => 'Direvisi', 'status_pendanaan' => 'Direvisi']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal disetujui uji', 'status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);

    $response = $this->actingAs($admin)->get(route('dashboard.admin'));

    $response->assertOk();
    $this->assertMatchesRegularExpression('/Ditolak \/ Direvisi<\/p>\s*<h2>4<\/h2>/', $response->getContent());
});

// --- D7b: kartu reviewer "Total Tugas" vs /proposal-perlu-direview ---
// DIUBAH oleh perbaikan F10 (uji manual 29 Nov 2026): daftar tugas
// di dashboard reviewer TIDAK LAGI memuat semua tugas yang pernah
// ditugaskan — hanya tugas AKTIF (status 'Sedang Direview'),
// predikat yang sama dengan /proposal-perlu-direview (cabang
// reviewer), /proposal-sedang-direview, dan kartu LPPM. Tugas yang
// sudah selesai direview keluar dari daftar aktif dan tercatat di
// kartu 'Selesai'. Test lama (dashboard memuat 3 tugas 'Review
// Selesai' + Total Tugas 3) sengaja diganti dengan test di bawah.

test('d6d7: F10 dashboard reviewer hanya memuat tugas Sedang Direview, tugas selesai tidak tampil', function () {
    $reviewer = d6d7User('reviewer', ['name' => 'Reviewer Uji']);
    $pengaju = d6d7User('pengaju', ['name' => 'Dr. Andi']);
    $skema = d6d7Skema();
    $titles = ['Tugas review selesai satu uji', 'Tugas review selesai dua uji', 'Tugas review selesai tiga uji'];
    foreach ($titles as $judul) {
        $proposal = d6d7Proposal($pengaju, $skema, [
            'judul' => $judul,
            'status' => 'Review Selesai',
            'status_pendanaan' => 'Disetujui',
        ]);
        $proposal->reviewers()->attach($reviewer->id);
        Review::create([
            'proposal_id' => $proposal->id,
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
    }

    // Satu tugas AKTIF (Sedang Direview, belum dinilai reviewer ini).
    $aktif = d6d7Proposal($pengaju, $skema, [
        'judul' => 'Tugas review aktif uji',
        'status' => 'Sedang Direview',
        'status_pendanaan' => 'Proses',
    ]);
    $aktif->reviewers()->attach($reviewer->id);

    // Antrean /proposal-perlu-direview untuk reviewer ini: hanya
    // tugas aktif (tugas selesai tidak ada di sini — sama seperti
    // sebelum perbaikan F10).
    $response = $this->actingAs($reviewer)->get(route('monitoring.proposalPerluDireview'));
    $response->assertOk();
    $response->assertSee('Tugas review aktif uji');
    foreach ($titles as $judul) {
        $response->assertDontSee($judul);
    }

    // Dashboard reviewer (F10): daftar tugas = tugas aktif saja.
    // Tugas yang sudah selesai tidak tampil di daftar, tetapi
    // tercatat di kartu Selesai (3 review terkirim). Kartu Total
    // Tugas menaut ke /proposal-perlu-direview — tautan mati ke
    // dashboard sendiri diperbaiki uji manual #22 Fase A (4 Des
    // 2026): kartu itu harus menuju daftar tugasnya.
    $response = $this->actingAs($reviewer)->get(route('dashboard.reviewer'));
    $response->assertOk();
    $response->assertSee('Tugas review aktif uji');
    foreach ($titles as $judul) {
        $response->assertDontSee($judul);
    }
    $response->assertSee('<a href="'.route('monitoring.proposalPerluDireview').'" class="review-stat-card stat-total">', false);
    $this->assertMatchesRegularExpression('/Total Tugas<\/p>\s*<h2>1<\/h2>/', $response->getContent());
    $this->assertMatchesRegularExpression('/Menunggu<\/p>\s*<h2>1<\/h2>/', $response->getContent());
    $this->assertMatchesRegularExpression('/Selesai<\/p>\s*<h2>3<\/h2>/', $response->getContent());
});

// --- D7c: kartu pengaju "Dikirim" ---

test('d6d7: kartu pengaju Dikirim menghitung proposal yang sudah dikirim dan masih dalam proses', function () {
    $pengaju = d6d7User('pengaju', ['name' => 'Dr. Andi']);
    $skema = d6d7Skema();
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal draft uji', 'status' => 'Draft']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal revisi administrasi uji', 'status' => 'Revisi Verifikasi Fakultas']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal lolos administrasi uji', 'status' => 'Lolos Verifikasi Fakultas']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal disetujui uji', 'status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);

    $response = $this->actingAs($pengaju)->get(route('dashboard.pengaju'));

    $response->assertOk();
    // Draft tidak dihitung; yang sudah diputuskan tidak dihitung;
    // Revisi Verifikasi Fakultas + Lolos Verifikasi Fakultas dihitung = 2.
    $this->assertMatchesRegularExpression('/Dikirim<\/p>\s*<h2>2<\/h2>/', $response->getContent());
});

// --- perluDireviewCount (DashboardController) ---

test('d6d7: perluDireviewCount menghitung kelima status antrean proposal-perlu-direview', function () {
    $admin = d6d7User('admin', ['name' => 'Admin Uji']);
    $pengaju = d6d7User('pengaju', ['name' => 'Dr. Andi']);
    $skema = d6d7Skema();
    foreach (['Dikirim', 'Perlu Direview', 'Lolos Verifikasi Fakultas', 'Sedang Direview', 'Hasil Revisi'] as $i => $status) {
        d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal antrean '.($i + 1).' uji', 'status' => $status]);
    }
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal draft kontrol uji', 'status' => 'Draft']);
    d6d7Proposal($pengaju, $skema, ['judul' => 'Proposal disetujui kontrol uji', 'status' => 'Disetujui', 'status_pendanaan' => 'Disetujui']);

    // DashboardController@index tidak ter-route (dashboard live
    // dilayani RoleDashboardController), jadi panggil langsung.
    $this->actingAs($admin);
    $view = app(DashboardController::class)->index(request());

    $this->assertSame(5, $view->getData()['perluDireviewCount']);
});
