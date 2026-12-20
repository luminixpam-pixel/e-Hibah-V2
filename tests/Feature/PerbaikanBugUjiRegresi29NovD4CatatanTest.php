<?php

// Perbaikan defect uji regresi penuh 29 Nov 2026 (batch D4 + catatan):
// - D4: tombol "Kembali ke Dashboard" di halaman 404 mengarah ke /login.
// - Catatan 1: email panjang membungkus di tengah kata di tabel
//   /admin/users dan /admin/reviewer (class .text-break di sel email).
// - Catatan 2: kalender monitoring menampilkan rentang bulan aneh
//   ("August – July", "May – May").
// - Catatan 3: tabel Laporan Akhir menampilkan tanggal berkas kemajuan
//   ("Diperbarui: 29/11/2026") sebelum laporan akhir diunggah.
// Helper berprefix rg29* agar tidak bentrok dengan helper pekerja
// lain (ub5c*, pu4*, ub5*).
//
// CATATAN: tidak ada PHP di VM ini saat penulisan, jadi test belum
// dijalankan — jalankan `php artisan test --filter=rg29` di mesin
// yang punya PHP.

use App\Models\Fakultas;
use App\Models\HibahPeriod;
use App\Models\Proposal;
use App\Models\Skema;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function rg29User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function rg29Skema(array $attrs = []): Skema
{
    return Skema::create(array_merge([
        'kategori' => 'Pembinaan',
        'plafon' => 25000000,
        'kuota' => 2,
        'deskripsi' => 'Skema pembinaan.',
        'syarat' => 'Dosen aktif.',
    ], $attrs));
}

function rg29Proposal(User $user, Skema $skema, array $attrs = []): Proposal
{
    $fakultas = Fakultas::first() ?? Fakultas::create(['nama_fakultas' => 'Fakultas Teknologi Informasi']);

    return Proposal::create(array_merge([
        'user_id' => $user->id,
        'judul' => 'Proposal uji',
        'nama_ketua' => $user->name,
        'fakultas_prodi' => $fakultas->id,
        'skema_id' => $skema->id,
        'target_luaran' => 'Buku ajar',
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 1000000,
    ], $attrs));
}

// --- D4: tautan "Kembali ke Dashboard" di halaman error ---

test('rg29: halaman 404 sebagai tamu menautkan ke dashboard, bukan ke login', function () {
    // Inti regresi D4: 404 dilempar router sebelum middleware grup
    // `web` (session/auth) berjalan, sehingga ternary
    // auth()->check() di view lama selalu false dan tautan selalu
    // ke /login — bahkan untuk pengguna yang sedang login. Sebagai
    // tamu, halaman lama me-render href /login; halaman baru harus
    // me-render href /dashboard tanpa syarat.
    $response = $this->get('/rute-yang-jelas-tidak-ada-12345');

    $response->assertNotFound();
    $response->assertSee('Halaman Tidak Ditemukan');
    $response->assertSee('<a href="'.route('dashboard').'" class="btn btn-merah">', false);
    $response->assertDontSee('<a href="'.route('login').'"', false);
});

test('rg29: halaman 404 sebagai pengguna login menautkan ke dashboard', function () {
    $admin = rg29User('admin', ['name' => 'Admin Uji']);

    $response = $this->actingAs($admin)->get('/rute-yang-jelas-tidak-ada-12345');

    $response->assertNotFound();
    $response->assertSee('<a href="'.route('dashboard').'" class="btn btn-merah">', false);
    $response->assertDontSee('<a href="'.route('login').'"', false);
});

test('rg29: halaman 405 menautkan ke dashboard, bukan ke login', function () {
    // 405 (MethodNotAllowed) dilempar saat route matching, sama
    // seperti 404: sebelum middleware `web`, jadi ternary lama
    // selalu jatuh ke /login.
    $response = $this->post(route('dashboard'));

    $response->assertStatus(405);
    $response->assertSee('Metode Tidak Diizinkan');
    $response->assertSee('<a href="'.route('dashboard').'" class="btn btn-merah">', false);
    $response->assertDontSee('<a href="'.route('login').'"', false);
});

test('rg29: halaman 403 sebagai pengguna login tetap menautkan ke dashboard', function () {
    // 403 dilempar setelah route cocok (session sudah aktif), jadi
    // tautannya sudah benar sebelum perbaikan — test ini mengunci
    // perilaku itu agar tidak ikut rusak.
    $pengaju = rg29User('pengaju', ['name' => 'Pengaju Uji']);

    $response = $this->actingAs($pengaju)->get(route('admin.users.index'));

    $response->assertForbidden();
    $response->assertSee('Akses Ditolak');
    $response->assertSee('<a href="'.route('dashboard').'" class="btn btn-merah">', false);
});

// --- Catatan 1: sel email tidak memakai .text-break ---

test('rg29: sel email di admin users memakai pembungkus kata, bukan text-break', function () {
    $admin = rg29User('admin', ['name' => 'Admin Uji']);
    rg29User('pengaju', ['name' => 'Reviewer Panjang', 'email' => 'reviewer.panjang@yarsi.ac.id']);

    $response = $this->actingAs($admin)->get(route('admin.users.index'));

    $response->assertOk();
    $response->assertSee('reviewer.panjang@yarsi.ac.id');
    expect($response->getContent())->toMatch('/<td class="email-wrap">\s*reviewer\.panjang@yarsi\.ac\.id\s*<\/td>/');
    $response->assertDontSee('class="text-break"', false);
});

// --- Catatan 2: rentang bulan timeline kalender ---

test('rg29: timeline kalender tidak menampilkan bulan ganda atau rentang lintas tahun tanpa tahun', function () {
    $admin = rg29User('admin', ['name' => 'Admin Uji']);
    HibahPeriod::create([
        'nama' => 'Periode 2026',
        'start_date' => '2026-02-01',
        'end_date' => '2026-04-30',
    ]);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));

    $response->assertOk();
    // Rentang dalam satu bulan: satu nama bulan saja (L15, uji
    // manual #20: nama bulan Indonesia).
    expect($response->getContent())->toMatch('/<td>\s*Mei\s*<div class="text-muted small">/');
    $response->assertDontSee('Mei – Mei');
    $response->assertDontSee('Juli – Juli');
    $response->assertDontSee('Maret – Maret');
    $response->assertDontSee('Agustus – Agustus');
    // Rentang lintas tahun: beserta tahunnya, tidak ambigu.
    $response->assertSee('Agustus 2026 – Juli 2027');
    $response->assertDontSee('Agustus – Juli');
    // Rentang beda bulan dalam satu tahun tetap "Februari – April".
    $response->assertSee('Februari – April');
});

// --- Catatan 3: tanggal "Diperbarui" tabel laporan akhir ---

test('rg29: tabel laporan akhir menampilkan tanggal berkas akhir, bukan tanggal perubahan proposal', function () {
    Storage::fake('public');

    $admin = rg29User('admin', ['name' => 'Admin Uji']);
    $pengaju = rg29User('pengaju', ['name' => 'Dr. Andi']);
    $skema = rg29Skema();

    // Berkas AKHIR diunggah 20 Nov 2026 (mtime file di storage).
    $akhirPath = 'laporan_akhir/akhir-uji.pdf';
    Storage::disk('public')->put($akhirPath, 'isi-laporan-akhir');
    touch(Storage::disk('public')->path($akhirPath), Carbon::parse('2026-11-20 10:00:00')->timestamp);

    // Proposal lalu disentuh lagi 29 Nov 2026 (mis. unggah laporan
    // KEMAJUAN) sehingga updated_at = 29/11/2026 — tanggal yang
    // dulu salah tampil sebagai tanggal laporan akhir.
    $proposal = rg29Proposal($pengaju, $skema, [
        'judul' => 'Proposal laporan akhir uji',
        'file_laporan' => 'laporan_kemajuan/kemajuan-uji.pdf',
        'file_laporan_akhir' => $akhirPath,
    ]);
    $proposal->timestamps = false;
    $proposal->updated_at = Carbon::parse('2026-11-29 09:00:00');
    $proposal->save();

    $response = $this->actingAs($admin)->get(route('laporan.akhir.index'));

    $response->assertOk();
    $response->assertSee('Proposal laporan akhir uji');
    $response->assertSee('Diperbarui: 20/11/2026');
    $response->assertDontSee('Diperbarui: 29/11/2026');
});

test('rg29: tabel laporan akhir tidak menampilkan berkas bila hanya laporan kemajuan yang ada', function () {
    $admin = rg29User('admin', ['name' => 'Admin Uji']);
    $pengaju = rg29User('pengaju', ['name' => 'Dr. Andi']);

    rg29Proposal($pengaju, rg29Skema(), [
        'judul' => 'Proposal baru kemajuan uji',
        'file_laporan' => 'laporan_kemajuan/kemajuan-uji.pdf',
        'file_laporan_akhir' => null,
    ]);

    $response = $this->actingAs($admin)->get(route('laporan.akhir.index'));

    $response->assertOk();
    $response->assertSee('Proposal baru kemajuan uji');
    $response->assertSee('Belum Ada Berkas');
    $response->assertDontSee('Diperbarui:');
});

test('rg29: tabel laporan kemajuan menampilkan tanggal berkas kemajuan, bukan tanggal perubahan proposal', function () {
    Storage::fake('public');

    $admin = rg29User('admin', ['name' => 'Admin Uji']);
    $pengaju = rg29User('pengaju', ['name' => 'Dr. Andi']);
    $skema = rg29Skema();

    // Berkas KEMAJUAN diunggah 20 Nov 2026 (mtime file di storage).
    $kemajuanPath = 'laporan_kemajuan/kemajuan-uji.pdf';
    Storage::disk('public')->put($kemajuanPath, 'isi-laporan-kemajuan');
    touch(Storage::disk('public')->path($kemajuanPath), Carbon::parse('2026-11-20 10:00:00')->timestamp);

    // Proposal lalu disentuh lagi 29 Nov 2026 (mis. status diverifikasi
    // atau laporan akhir diunggah) sehingga updated_at = 29/11/2026 —
    // tanggal yang dulu salah tampil sebagai tanggal laporan kemajuan.
    $proposal = rg29Proposal($pengaju, $skema, [
        'judul' => 'Proposal laporan kemajuan uji',
        'file_laporan' => $kemajuanPath,
    ]);
    $proposal->timestamps = false;
    $proposal->updated_at = Carbon::parse('2026-11-29 09:00:00');
    $proposal->save();

    $response = $this->actingAs($admin)->get(route('laporan.kemajuan.index'));

    $response->assertOk();
    $response->assertSee('Proposal laporan kemajuan uji');
    $response->assertSee('Diperbarui: 20/11/2026');
    $response->assertDontSee('Diperbarui: 29/11/2026');
});
