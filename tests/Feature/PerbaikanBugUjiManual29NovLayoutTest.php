<?php

// Perbaikan klaster layout/JS uji manual 29 Nov 2026 — F3, F7, F14, F17
// (resources/views/layouts/app.blade.php):
// - F7 (terbukti): tiga variabel status menu aktif
//   ($isMonitoringMenuActive, $isReviewerMenuActive,
//   $isRiwayatMenuActive) dihitung di layout tapi TIDAK PERNAH
//   dipakai — submenu selalu dirender tertutup apa pun halaman
//   aktifnya. Kini submenu bagian yang sedang aktif dibuka
//   server-side (kelas `show` + aria-expanded pada pemicu;
//   Review memakai gabungan $isReviewMenuActive).
// - Sidebar (terbukti): tag <a> "Ajukan Proposal" kehilangan `>`
//   penutup (satu-satunya ketidakseimbangan tag di layout,
//   diverifikasi dengan parser HTML) sehingga elemen <i> ikonnya
//   tertelan menjadi atribut <a>.
// - F3/F17 (TIDAK TERBUKTI penyebab per-peran dari kode — lihat
//   laporan): markup lonceng + dropdown pengguna IDENTIK untuk
//   semua peran (satu definisi di layout, tanpa cabang peran,
//   tanpa id ganda). Test di bawah mengunci kesamaan markup itu
//   agar cabang per-peran tidak diam-diam muncul lagi.
// - F14 (TIDAK TERBUKTI satu akar penyebab dari kode — lihat
//   laporan): tidak ada perbaikan perilaku dan tidak ada test
//   untuk F14 di file ini.
// Helper berprefix lyf7* agar tidak bentrok dengan file test lain.
// CATATAN: test di file ini BELUM dijalankan (tidak ada PHP di VM
// ini) — jalankan `php artisan test --filter=lyf7` di mesin
// pengembang sebelum menyatakan lolos.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function lyf7User(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

// --- Tag <a> "Ajukan Proposal" utuh ---

test('lyf7: tautan Ajukan Proposal dirender dengan tag a tertutup (pengaju)', function () {
    $response = $this->actingAs(lyf7User('pengaju'))->get(route('dashboard.pengaju'));

    $response->assertOk();
    // Sebelum perbaikan, anchor ini dirender tanpa `>` penutup:
    // `<a href=".../proposal/create"` lalu langsung `<i ...>` —
    // string `<a href="...">` di bawah TIDAK ditemukan. Sekadar
    // assertSee('<i class="bi bi-plus-circle">') TIDAK membedakan
    // karena teks mentah itu tetap ada walau tag-nya rusak.
    $response->assertSee('<a href="'.route('proposal.create').'">', false);
});

// --- Submenu bagian aktif terbuka server-side (F7) ---

test('lyf7: submenu Monitoring dan Review terbuka di halaman Perlu Direview (admin)', function () {
    $response = $this->actingAs(lyf7User('admin'))->get(route('monitoring.proposalPerluDireview'));

    $response->assertOk();
    $response->assertSee('class="collapse sidebar-submenu show" id="menuMonitoring"', false);
    $response->assertSee('class="collapse sidebar-submenu show" id="menuReview"', false);
});

test('lyf7: submenu Review terbuka di halaman Kelola Reviewer (admin)', function () {
    $response = $this->actingAs(lyf7User('admin'))->get(route('admin.reviewer.index'));

    $response->assertOk();
    $response->assertSee('class="collapse sidebar-submenu show" id="menuReview"', false);
    $response->assertDontSee('class="collapse sidebar-submenu show" id="menuMonitoring"', false);
});

test('lyf7: submenu Data Hibah terbuka di halaman Riwayat Dosen (admin)', function () {
    $response = $this->actingAs(lyf7User('admin'))->get(route('admin.riwayatDosen'));

    $response->assertOk();
    $response->assertSee('class="collapse sidebar-submenu show" id="menuDataHibah"', false);
});

test('lyf7: tidak ada submenu yang terbuka di dashboard admin', function () {
    $response = $this->actingAs(lyf7User('admin'))->get(route('dashboard.admin'));

    $response->assertOk();
    $response->assertDontSee('sidebar-submenu show', false);
});

// --- Markup lonceng + dropdown pengguna sama untuk semua peran (F3/F17) ---

test('lyf7: markup lonceng dan dropdown pengguna ada dan sama di dashboard lppm dan reviewer', function () {
    foreach (['lppm' => 'dashboard.lppm', 'reviewer' => 'dashboard.reviewer'] as $role => $route) {
        $response = $this->actingAs(lyf7User($role))->get(route($route));

        $response->assertOk();
        $response->assertSee('id="notifBell"', false);
        $response->assertSee('id="notifPopup"', false);
        $response->assertSee('id="notifList"', false);
        $response->assertSee('data-bs-toggle="dropdown"', false);
        $response->assertSee('dropdown-menu dropdown-menu-end', false);
    }
});
