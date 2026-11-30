<?php

// Kalender bulan blank + bulan menyempit + minggu/hari kosong
// (30 Nov 2026).
//
// Bukti DevTools user di /monitoring-kalender: DOM kalender lengkap
// (42 .fc-daygrid-day, 9 .fc-event, innerHTML 27.578 karakter,
// style[data-fullcalendar] ada, typeof FullCalendar 'object',
// Console "No errors") tapi grid terlihat kosong. Penyebabnya CSS,
// bukan JS: aturan global di layouts/app.blade.php
// `#mainContent table:not(.table-responsive table) { display: block; ... }`
// dan `#mainContent table { border-radius: 12px; overflow: hidden; }`
// diterapkan ke tabel-tabel FullCalendar — display:block merusak
// layout tabelnya sehingga baris/sel collapse.
//
// Perbaikan 5ad8f58 mengecualikan HANYA table.fc-scrollgrid (tabel
// luar ScrollGrid). Tugas E (30 Nov 2026) membuktikan itu tidak
// cukup: FullCalendar 6.1.8 me-render tabel lain di dalam .fc yang
// TIDAK membawa class .fc-scrollgrid — table.fc-col-header
// (header kolom), table.fc-scrollgrid-sync-table (isi daygrid),
// tabel slot timegrid dan tabel sumbu jam yang bahkan tidak punya
// class sama sekali (theme.getClass("table") kosong pada tema
// standar; bundle index.global.min.js 6.1.8). Semuanya tetap kena
// kedua aturan global. Lebih parah lagi, CSS FullCalendar sendiri
// memberi `.fc-scrollgrid-section table { height: 1px }` pada
// tabel-tabel bersarang itu: tidak berbahaya bagi tabel asli
// (height tabel = minimum), tapi begitu display: block mengubah
// tabel jadi block box, 1px menjadi tinggi mutlak dan overflow
// memotong isinya — inilah yang meruntuhkan 24 baris slot
// minggu/hari ke ~0 px, dan yang membuat tabel bulan menyusut
// mengikuti isi (shrink-to-fit, kolom ~45 px) beserta event yang
// terpotong. Perbaikan: kedua aturan kini mengecualikan subtree
// .fc seutuhnya (`:not(.fc table)`), bukan satu nama class.
// Aturan F5 untuk tabel data asli TIDAK diubah — tabel data tetap
// scroll di dalam kartu (display:block + overflow-x:auto tetap
// ada) karena tidak ada tabel data di dalam .fc.
// Catatan: lebar 100% + table-layout: fixed tabel kalender berasal
// dari stylesheet FullCalendar yang disuntikkan JS saat render
// (style[data-fullcalendar]), jadi test sisi server ini tidak bisa
// melihatnya; yang ditegaskan di sini adalah tidak adanya lagi
// aturan author yang mengganggu tabel kalender — dengan gangguan
// itu hilang, aturan FullCalendar berlaku tanpa lawan dan tabel
// mengisi wadah (bukan shrink-to-fit). Konfirmasi visualnya lewat
// cek manual browser (lihat catatan di bawah).
// Pemakaian FullCalendar kedua (proposal/admin/calendar.blade.php)
// ikut tercakup karena perbaikannya di layout bersama. Halaman itu
// kini punya route (GET /admin/calendar, AdminController::calendar,
// role:admin, nama admin.calendar — Tugas D, 30 Nov 2026) dan
// test GET-nya sendiri (cal4–cal5 di bawah).
// Helper berprefix cal agar tidak bentrok dengan file test lain.

use App\Models\HibahPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function calUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('cal1: CSS layout yang di-render mengecualikan SEMUA tabel FullCalendar dari aturan display:block', function () {
    $response = $this->actingAs(calUser('admin'))->get(route('monitoring.kalender'));

    $response->assertOk();
    // Aturan F5 yang sudah diperbaiki — pengecualian subtree .fc.
    $response->assertSee('#mainContent table:not(.table-responsive table):not(.fc table) {', false);
    $response->assertSee('#mainContent table:not(.fc table) {', false);
    // Selektor lama (pengecualian hanya .fc-scrollgrid, atau tanpa
    // pengecualian) tidak boleh ada lagi.
    $response->assertDontSee('#mainContent table:not(.table-responsive table):not(.fc-scrollgrid) {', false);
    $response->assertDontSee('#mainContent table:not(.fc-scrollgrid) {', false);
    $response->assertDontSee('#mainContent table:not(.table-responsive table) {', false);
    $response->assertDontSee('#mainContent table {', false);
    // Isi aturan F5 untuk tabel data tetap ada.
    $response->assertSee('display: block;', false);
    $response->assertSee('overflow-x: auto;', false);
});

test('cal2: source layout mengecualikan subtree .fc dari kedua aturan tabel', function () {
    $blade = file_get_contents(resource_path('views/layouts/app.blade.php'));

    $this->assertStringContainsString('#mainContent table:not(.table-responsive table):not(.fc table) {', $blade);
    $this->assertStringContainsString('#mainContent table:not(.fc table) {', $blade);
    $this->assertStringNotContainsString('#mainContent table:not(.table-responsive table):not(.fc-scrollgrid) {', $blade);
    $this->assertStringNotContainsString('#mainContent table:not(.fc-scrollgrid) {', $blade);
    $this->assertStringNotContainsString("#mainContent table:not(.table-responsive table) {\n", $blade);
    $this->assertStringNotContainsString("#mainContent table {\n", $blade);
    // Isi aturan F5 untuk tabel data tetap utuh.
    $this->assertStringContainsString('display: block;', $blade);
    $this->assertStringContainsString('overflow-x: auto;', $blade);
});

test('cal3: tidak ada selektor tabel global yang masih bisa mengenai tabel FullCalendar (termasuk tabel slot timegrid tanpa class)', function () {
    $blade = file_get_contents(resource_path('views/layouts/app.blade.php'));

    // Setiap selektor elemen `table` di #mainContent harus membawa
    // pengecualian subtree .fc — tabel slot timegrid dan tabel sumbu
    // jam FullCalendar tidak punya class, jadi pengecualian berbasis
    // nama class tidak akan pernah menangkapnya.
    preg_match_all('/^#mainContent table[^{]*\{/m', $blade, $matches);

    $this->assertNotEmpty($matches[0]);

    foreach ($matches[0] as $selector) {
        $this->assertStringContainsString(':not(.fc table)', $selector, "Selektor {$selector} masih bisa mengenai tabel FullCalendar.");
    }

    $this->assertStringNotContainsString(':not(.fc-scrollgrid)', $blade);
});

test('cal4: admin membuka /admin/calendar → 200, view termuat, $events tersedia dari tanggal periode DB', function () {
    HibahPeriod::create([
        'nama' => '2026 Genap',
        'start_date' => '2026-11-25',
        'end_date' => '2026-12-24',
    ]);

    $response = $this->actingAs(calUser('admin'))->get(route('admin.calendar'));

    $response->assertOk();
    $response->assertViewIs('proposal.admin.calendar');
    $response->assertViewHas('events', function ($events) {
        return count($events) === 10
            && $events[0]['title'] === 'Penerimaan Proposal'
            && $events[0]['start'] === '2026-11-25'
            && $events[0]['end'] === '2026-12-24';
    });
    // Event pertama ter-render sebagai JSON di halaman, dan bundle
    // FullCalendar dimuat (tanpa ini kalender tidak ter-render).
    $response->assertSee('Penerimaan Proposal', false);
    $response->assertSee('2026-11-25', false);
    $response->assertSee('fullcalendar@6.1.8/index.global.min.js', false);
});

test('cal5: pengaju tidak boleh membuka kalender admin (403)', function () {
    $response = $this->actingAs(calUser('pengaju'))->get(route('admin.calendar'));

    $response->assertForbidden();
});
