<?php

// Perbaikan temuan uji manual regresi #11 (29 Nov 2026).
//
// Temuan 1 [PENTING]: grid kalender tampilan bulan di
// /monitoring-kalender kosong & event tidak bisa diklik (tampilan
// minggu normal). Penyebab dari kode: `datesSet` menghapus lalu
// menambah ulang semua event, sementara `locale:'id'` membuat tiap
// penambahan event memicu ulang `datesSet` (FullCalendar issue
// #7701) — handler re-entrant saat render awal. Perbaikan: event
// hanya lewat event source function; `datesSet` hanya update label
// tahun. (Bukan guard d2a68b9 dan bukan CSS — CSS v6 sudah termasuk
// di dalam bundle JS; referensi mati `main.min.css`/`main.min.js`
// yang 404 ikut dihapus dari layout.)
//
// Temuan 2: toolbar kalender meluap (judul tertutup tombol,
// scrollbar horizontal) — toolbar kini melipat + judul dikecilkan.
//
// Temuan 3: kolom "Fakultas" di /riwayat-dosen berisi nama prodi
// ("S1 - Kedokteran") karena blade me-render atribut string
// `fakultas` yang menyimpan penempatan SISTER. Perbaikan: nama
// fakultas dari relasi fakultas_id (pola F12), fallback ke string
// bila relasi kosong. Halaman detail dosen diperbaiki sama.
// Seeder TIDAK diubah: kolom string itu memang dipakai sebagai
// penempatan oleh programStudiTampil (F12).
//
// Temuan 4: submenu Pelaporan tidak pernah terbuka — tidak ada
// variabel menu-aktifnya (pola F7). Ditambah $isPelaporanMenuActive.
//
// Minor B: judul "Unggah Laporan..." tampil untuk semua peran
// non-admin. Kini hanya pengaju yang melihat "Unggah..."; peran
// lain melihat "Laporan Kemajuan/Akhir" (admin tetap "Monitoring").
//
// Minor A (sidebar "Daftar Review" terpotong): TIDAK ada penyebab
// kode yang terbukti — sidebar sudah `overflow-y: auto` dengan
// scrollbar terlihat, tidak ada elemen penutup, link berfungsi
// lewat URL langsung. Tidak ada perubahan kode, tidak ada test.
//
// Verifikasi (a) "Lihat Review" dan (b) kolom "Prodi": keduanya
// BUKAN bug — (a) label ada di dashboard/reviewer.blade.php:205,
// tampil bila reviewer sudah mengirim review dan proposal masih
// "Sedang Direview"; (b) kolom prodi F12 ada di /admin/reviewer
// dengan header "Program Studi". Tidak ada perubahan kode.
// Helper berprefix u11 agar tidak bentrok dengan file test lain.

use App\Models\Fakultas;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function u11User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function u11Fakultas(string $nama): Fakultas
{
    return Fakultas::create(['nama_fakultas' => $nama]);
}

test('u11t1: kalender memakai event source function, bukan mutasi di datesSet; referensi FullCalendar mati hilang', function () {
    $response = $this->actingAs(u11User('admin'))->get(route('monitoring.kalender'));

    $response->assertOk();
    // Event source function — FullCalendar yang memanggilnya tiap
    // kali butuh event; tidak ada lagi mutasi dari datesSet.
    $response->assertSee('events: function(fetchInfo, successCallback)', false);
    $response->assertDontSee('removeAllEvents');
    // Referensi paket v6 yang tidak ada (404) sudah dihapus dari
    // layout maupun halaman ini.
    $response->assertDontSee('main.min.js');
    $response->assertDontSee('main.min.css');
});

test('u11t2: toolbar kalender melipat dan judul dikecilkan', function () {
    $response = $this->actingAs(u11User('admin'))->get(route('monitoring.kalender'));

    $response->assertOk();
    expect($response->getContent())->toMatch('/\.halaman-kalender \.fc \.fc-toolbar\.fc-header-toolbar \{\s*flex-wrap: wrap;/');
    expect($response->getContent())->toMatch('/\.halaman-kalender \.fc \.fc-toolbar-title \{[^}]*font-size: 21px;/s');
});

test('u11t3: kolom Fakultas di /riwayat-dosen menampilkan nama fakultas dari relasi, bukan nama prodi', function () {
    $kedokteran = u11Fakultas('Fakultas Kedokteran');
    $fti = u11Fakultas('Fakultas Teknologi Informasi');

    u11User('pengaju', ['name' => 'Dr. Ani', 'fakultas' => 'S1 - Kedokteran', 'fakultas_id' => $kedokteran->id]);
    u11User('reviewer', ['name' => 'Dr. Budi', 'fakultas' => 'S1 - Teknik Informatika', 'fakultas_id' => $fti->id]);

    $response = $this->actingAs(u11User('admin'))->get(route('admin.riwayatDosen'));

    $response->assertOk();
    $response->assertSee('Fakultas Kedokteran');
    $response->assertSee('Fakultas Teknologi Informasi');
    $response->assertDontSee('S1 - Kedokteran');
    $response->assertDontSee('S1 - Teknik Informatika');
});

test('u11t3: kolom Fakultas jatuh ke string penempatan bila fakultas_id kosong', function () {
    u11User('pengaju', ['name' => 'Dr. Cici', 'fakultas' => 'S1 - Farmasi', 'fakultas_id' => null]);

    $response = $this->actingAs(u11User('admin'))->get(route('admin.riwayatDosen'));

    $response->assertOk();
    $response->assertSee('S1 - Farmasi');
});

test('u11t3: header detail dosen menampilkan nama fakultas dari relasi', function () {
    $kedokteran = u11Fakultas('Fakultas Kedokteran');
    $dosen = u11User('pengaju', ['name' => 'Dr. Ani', 'fakultas' => 'S1 - Kedokteran', 'fakultas_id' => $kedokteran->id]);

    Proposal::create([
        'user_id' => $dosen->id,
        'judul' => 'Proposal uji detail dosen',
        'nama_ketua' => $dosen->name,
        'fakultas_prodi' => $kedokteran->id,
        'status' => 'Disetujui',
        'status_pendanaan' => 'Disetujui',
        'biaya' => 5000000,
    ]);

    $response = $this->actingAs(u11User('admin'))->get(route('admin.dosen.detail', $dosen->id));

    $response->assertOk();
    $response->assertSee('Fakultas Kedokteran');
    $response->assertDontSee('S1 - Kedokteran');
});

test('u11t4: submenu Pelaporan terbuka di /laporan-kemajuan dan /laporan-akhir, tertutup di halaman lain', function () {
    $lppm = u11User('lppm');
    $pengaju = u11User('pengaju');

    $this->actingAs($lppm)->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertSee('collapse sidebar-submenu show" id="menuPelaporan', false);

    $this->actingAs($pengaju)->get(route('laporan.akhir.index'))
        ->assertOk()
        ->assertSee('collapse sidebar-submenu show" id="menuPelaporan', false);

    $this->actingAs(u11User('admin'))->get(route('monitoring.kalender'))
        ->assertOk()
        ->assertDontSee('collapse sidebar-submenu show" id="menuPelaporan', false);
});

test('u11minorb: lppm melihat judul Laporan, pengaju melihat judul Unggah', function () {
    $this->actingAs(u11User('lppm'))->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertDontSee('Unggah Laporan Kemajuan');

    $this->actingAs(u11User('pengaju'))->get(route('laporan.kemajuan.index'))
        ->assertOk()
        ->assertSee('Unggah Laporan Kemajuan');

    $this->actingAs(u11User('lppm'))->get(route('laporan.akhir.index'))
        ->assertOk()
        ->assertDontSee('Unggah Laporan Akhir');

    $this->actingAs(u11User('pengaju'))->get(route('laporan.akhir.index'))
        ->assertOk()
        ->assertSee('Unggah Laporan Akhir');
});
