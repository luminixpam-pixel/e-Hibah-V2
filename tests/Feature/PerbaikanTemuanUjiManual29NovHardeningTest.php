<?php

// Hardening pasca uji manual regresi #10 (29 Nov 2026).
//
// Saat investigasi F14 ditemukan pemakaian `bootstrap` global TANPA guard
// di dua tempat (pola yang sama persis dengan Temuan 1 uji #9 yang
// diperbaiki 7edd8d9: bila CDN Bootstrap di <head> gagal dimuat,
// barisnya melempar ReferenceError — di sini hanya terpanggil dari klik
// atau setTimeout, bukan saat load, sehingga gejalanya "klik diam-diam
// gagal" di halaman kalender):
//   (1) `new bootstrap.Modal(...)` di handler klik event kalender:
//       proposal/admin/calendar.blade.php dan monitoring-data.blade.php
//       (plus `bootstrap.Modal.getInstance(...).hide()` di handler tombol
//       kalender monitoring-data yang polanya sama);
//   (2) `bootstrap.Alert.getOrCreateInstance(...)` tanpa guard di
//       setTimeout di layouts/app.blade.php:1906 dan :2005 (baris 1951
//       dan 2359 sudah di-guard — dijadikan contoh pola).
// Perbaikan: guard `typeof bootstrap` mengikuti pola 7edd8d9 — tanpa
// Bootstrap, klik event kalender tidak melempar (judul/tanggal tetap
// terisi, modalnya saja tidak terbuka) dan alert tetap tampil sebagai
// alert biasa tanpa auto-close. Perilaku saat Bootstrap ADA tidak berubah.
// Sweep tambahan: tidak ada lagi pemakaian `bootstrap.` tanpa guard di
// views/layout yang hidup (app-backup.blade.php punya 2 — file mati yang
// tidak di-render, sengaja tidak disentuh; tidak ada pemakaian
// Toast/Dropdown/Popover/Tooltip di mana pun).
// Test di sini mengunci guard-nya secara struktural di HTML yang
// di-render, mengikuti pola test t1 (7edd8d9).
// Helper berprefix hb agar tidak bentrok dengan file test lain.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function hbUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

test('hb: halaman monitoring-kalender merender guard typeof bootstrap pada klik event', function () {
    $admin = hbUser('admin', ['name' => 'Admin Uji']);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));

    $response->assertOk();
    // Guard baru di eventClick monitoring-data (tidak ada sebelum perbaikan).
    $response->assertSee("if (typeof bootstrap !== 'undefined' && eventModalEl) {", false);
    // Bentuk tanpa guard sudah tidak ada lagi di halaman ini.
    $response->assertDontSee('new bootstrap.Modal(document.getElementById("eventModal")).show();', false);
});

test('hb: handler tombol kalender tidak memanggil getInstance tanpa guard', function () {
    $admin = hbUser('admin', ['name' => 'Admin Uji']);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));

    $response->assertOk();
    $response->assertSee("if (typeof bootstrap !== 'undefined') { bootstrap.Modal.getInstance(document.getElementById(\"eventModal\"))?.hide(); }", false);
});

test('hb: layout menutup alert otomatis hanya bila Bootstrap tersedia', function () {
    $admin = hbUser('admin', ['name' => 'Admin Uji']);

    $response = $this->actingAs($admin)->get(route('monitoring.kalender'));

    $response->assertOk();
    // Guard di showAlert (dulu setTimeout tanpa guard di baris 1906).
    $response->assertSee("if (typeof bootstrap !== 'undefined') {\n            setTimeout(()=>{const alert=bootstrap.Alert.getOrCreateInstance(wrapper.querySelector('.alert'));alert.close();},5000);", false);
    // Guard di notifAlert (dulu setTimeout tanpa guard di baris 2005).
    $response->assertSee("if (typeof bootstrap !== 'undefined') {\n            setTimeout(() => { const alert = bootstrap.Alert.getOrCreateInstance(wrapper.querySelector('.alert')); alert.close(); }, 5000);", false);
});

test('hb: halaman kalender admin merender guard typeof bootstrap pada klik event', function () {
    $admin = hbUser('admin', ['name' => 'Admin Uji']);
    $this->actingAs($admin);

    // Halaman ini tidak punya route (AdminController::calendar tidak
    // dipetakan di web.php), jadi view di-render langsung.
    $html = view('proposal.admin.calendar', ['events' => []])->render();

    expect($html)->toContain("if (typeof bootstrap !== 'undefined' && eventModalEl) {")
        ->and($html)->not->toContain("var myModal = new bootstrap.Modal(document.getElementById('eventModal'));");
});
