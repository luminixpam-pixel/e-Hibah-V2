<?php

// Self-host Bootstrap (30 Nov 2026).
//
// Keputusan user: Bootstrap tidak lagi dimuat dari CDN jsDelivr —
// file Bootstrap 5.3.0 (CSS + bundle JS) dan Bootstrap Icons
// (1.11.1 untuk layout/halaman error/profil, 1.11.3 untuk landing)
// disalin ke public/vendor/ dan semua link CDN diganti asset()
// lokal. Versi TIDAK diubah. Alasan: CDN yang gagal dimuat pernah
// mematikan klik (Temuan 1 uji #9) dan diduga kuat jadi penyebab
// F14 (DevTools di tab mati: `typeof bootstrap` = 'undefined').
// Guard `typeof bootstrap` (7edd8d9/d2a68b9) TETAP dipertahankan
// sebagai pengaman bila file lokal gagal dimuat.
//
// Yang TIDAK ikut di-self-host di batch ini: FullCalendar 6.1.8
// (masih dari jsDelivr di monitoring-data) dan Google Fonts /
// Font Awesome. FullCalendar sengaja dibiarkan karena investigasi
// kalender blank membuktikan bundle-nya termuat dan berfungsi
// (toolbar tampil; replikasi jsdom dengan bundle + kode init yang
// sama merender 42 sel hari + 9 event tanpa error) — kegagalan
// muat CDN tidak bisa menjelaskan toolbar tampil tapi grid kosong.
// Helper berprefix sb agar tidak bentrok dengan file test lain.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function sbUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('sb1: layout aplikasi memakai Bootstrap lokal, bukan CDN', function () {
    $response = $this->actingAs(sbUser('admin'))->get(route('monitoring.kalender'));

    $response->assertOk();
    $response->assertSee('vendor/bootstrap/css/bootstrap.min.css', false);
    $response->assertSee('vendor/bootstrap/js/bootstrap.bundle.min.js', false);
    $response->assertSee('vendor/bootstrap-icons/1.11.1/font/bootstrap-icons.css', false);
    $response->assertDontSee('cdn.jsdelivr.net/npm/bootstrap');
});

test('sb2: landing memakai Icons lokal 1.11.3, bukan CDN', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('vendor/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css', false);
    $response->assertDontSee('cdn.jsdelivr.net/npm/bootstrap');
});

test('sb3: halaman error 404 memakai Bootstrap lokal, bukan CDN', function () {
    $response = $this->get('/url-tidak-ada-xyz');

    $response->assertNotFound();
    $response->assertSee('vendor/bootstrap/css/bootstrap.min.css', false);
    $response->assertSee('vendor/bootstrap-icons/1.11.1/font/bootstrap-icons.css', false);
    $response->assertDontSee('cdn.jsdelivr.net/npm/bootstrap');
});

test('sb4: file vendor Bootstrap ada di disk dengan isi yang benar', function () {
    // Inti 5.3.0 — hash file-file ini terverifikasi sama persis
    // dengan rilis resmi (sha384 cocok dengan SRI resmi Bootstrap
    // 5.3.0; sha256 cocok dengan berkas yang sama dari unpkg).
    // (Header CSS menulis "Bootstrap  v5.3.0" dengan spasi ganda,
    // jadi penanda versinya cukup "v5.3.0".)
    $css = public_path('vendor/bootstrap/css/bootstrap.min.css');
    $js = public_path('vendor/bootstrap/js/bootstrap.bundle.min.js');

    $this->assertFileExists($css);
    $this->assertFileExists($js);
    $this->assertStringContainsString('v5.3.0', file_get_contents($css));
    $this->assertStringContainsString('Bootstrap v5.3.0', file_get_contents($js));

    // Icons — font di-embed sebagai base64 data-URI di dalam CSS
    // (opsi 1, 30 Nov 2026): tidak ada lagi file font biner di repo
    // karena push-files menolak berkas non-UTF-8. Data hasil decode
    // harus berupa font woff2 yang sama persis (magic bytes "wOF2").
    // (CSS 1.11.3 ter-minify: `font-family:bootstrap-icons;` tanpa
    // spasi/kutip, jadi penandanya cukup "@font-face" + nama font.)
    foreach (['1.11.1' => 'bootstrap-icons.css', '1.11.3' => 'bootstrap-icons.min.css'] as $version => $cssFile) {
        $iconCss = public_path("vendor/bootstrap-icons/{$version}/font/{$cssFile}");
        $this->assertFileExists($iconCss);

        $contents = file_get_contents($iconCss);
        $this->assertStringContainsString('@font-face', $contents);
        $this->assertStringContainsString('bootstrap-icons', $contents);
        $this->assertStringContainsString('data:font/woff2;base64,', $contents);
        $this->assertStringNotContainsString('fonts/bootstrap-icons.woff', $contents);

        preg_match('/data:font\/woff2;base64,([A-Za-z0-9+\/=]+)/', $contents, $m);
        $this->assertNotEmpty($m[1] ?? null);
        $this->assertSame('wOF2', substr(base64_decode($m[1]), 0, 4));

        // Tidak ada lagi file font terpisah di repo.
        $this->assertFileDoesNotExist(public_path("vendor/bootstrap-icons/{$version}/font/fonts/bootstrap-icons.woff"));
        $this->assertFileDoesNotExist(public_path("vendor/bootstrap-icons/{$version}/font/fonts/bootstrap-icons.woff2"));
    }
});

test('sb5: tidak ada referensi CDN Bootstrap tersisa di blade profil', function () {
    // profile/show.blade.php extends layouts.app tapi memuat sendiri
    // satu <link> Icons dari CDN — duplikat itu ikut diganti lokal.
    $blade = file_get_contents(resource_path('views/profile/show.blade.php'));

    $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/bootstrap', $blade);
    $this->assertStringContainsString("vendor/bootstrap-icons/1.11.1/font/bootstrap-icons.css", $blade);
});
