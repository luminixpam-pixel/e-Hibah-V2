<?php

// Kalender bulan blank (30 Nov 2026).
//
// Bukti DevTools user di /monitoring-kalender: DOM kalender lengkap
// (42 .fc-daygrid-day, 9 .fc-event, innerHTML 27.578 karakter,
// style[data-fullcalendar] ada, typeof FullCalendar 'object',
// Console "No errors") tapi grid terlihat kosong. Penyebabnya CSS,
// bukan JS: aturan global di layouts/app.blade.php
// `#mainContent table:not(.table-responsive table) { display: block; ... }`
// dan `#mainContent table { border-radius: 12px; overflow: hidden; }`
// diterapkan ke table.fc-scrollgrid FullCalendar — display:block
// merusak layout tabelnya sehingga baris/sel collapse.
// Perbaikan: kecualikan .fc-scrollgrid dari kedua aturan. Aturan
// F5 untuk tabel data asli TIDAK diubah — tabel data tetap scroll
// di dalam kartu (display:block + overflow-x:auto tetap ada).
// Pemakaian FullCalendar kedua (proposal/admin/calendar.blade.php)
// ikut tercakup karena perbaikannya di layout bersama; halaman itu
// sendiri saat ini tidak punya route (AdminController::calendar()
// tidak dipetakan di routes/web.php), jadi tidak ada test GET
// untuknya.
// Helper berprefix cal agar tidak bentrok dengan file test lain.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function calUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('cal1: CSS layout yang di-render mengecualikan tabel FullCalendar dari aturan display:block', function () {
    $response = $this->actingAs(calUser('admin'))->get(route('monitoring.kalender'));

    $response->assertOk();
    // Aturan F5 yang sudah diperbaiki — selektor barunya.
    $response->assertSee('#mainContent table:not(.table-responsive table):not(.fc-scrollgrid) {', false);
    $response->assertSee('#mainContent table:not(.fc-scrollgrid) {', false);
    // Selektor lama (tanpa pengecualian) tidak boleh ada lagi.
    $response->assertDontSee('#mainContent table:not(.table-responsive table) {', false);
    $response->assertDontSee('#mainContent table {', false);
    // Isi aturan F5 untuk tabel data tetap ada.
    $response->assertSee('display: block;', false);
    $response->assertSee('overflow-x: auto;', false);
});

test('cal2: source layout mengecualikan .fc-scrollgrid dari kedua aturan tabel', function () {
    $blade = file_get_contents(resource_path('views/layouts/app.blade.php'));

    $this->assertStringContainsString('#mainContent table:not(.table-responsive table):not(.fc-scrollgrid) {', $blade);
    $this->assertStringContainsString('#mainContent table:not(.fc-scrollgrid) {', $blade);
    $this->assertStringNotContainsString("#mainContent table:not(.table-responsive table) {\n", $blade);
    $this->assertStringNotContainsString("#mainContent table {\n", $blade);
    // Isi aturan F5 untuk tabel data tetap utuh.
    $this->assertStringContainsString('display: block;', $blade);
    $this->assertStringContainsString('overflow-x: auto;', $blade);
});
