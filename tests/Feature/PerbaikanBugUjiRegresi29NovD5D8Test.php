<?php

// Perbaikan defect uji regresi penuh 29 Nov 2026 — D5, D8, teks 403,
// flash logout (batch ini):
// - D5: lonceng tidak membuka popup untuk LPPM dan reviewer. Dua
//   penyebab yang terbukti dari kode dan diperbaiki di
//   layouts/app.blade.php: (1) klik lonceng memakai toggle — klik
//   kedua (wajar saat daftar belum termuat; untuk reviewer fetch()
//   lebih dulu menjalankan generateDeadlineNotifsForReviewer)
//   MENUTUP popup sehingga teramati "tidak membuka popup"; kini klik
//   lonceng hanya membuka. (2) skrip sinkron FullCalendar dari CDN
//   dimuat SEBELUM pengikat klik lonceng sehingga klik pertama
//   menunggu CDN; kini dimuat setelah handler lonceng (tetap sebelum
//   @stack('scripts') yang dipakai kedua pemakai FullCalendar).
//   Endpoint notifikasi sendiri sudah benar untuk kedua peran
//   (fetch/count tanpa filter peran — dibuktikan test di bawah).
// - D8: TIDAK TERBUKTI dari kode (lihat laporan koordinator).
//   Tidak ada perbaikan dan tidak ada test untuk D8 di file ini.
// - Teks 403: RoleMiddleware dulu abort(403, 'Akses ditolak.')
//   sementara view errors/403.blade.php menampilkan teks statis
//   "halaman ini hanya untuk admin", sehingga admin yang ditolak
//   dari /lppm/plotting membaca pesan yang salah. Middleware kini
//   menyebut peran yang diizinkan; view 403 harus memakai
//   $exception->getMessage() (patch terlampir di laporan).
// - Logout: AuthController@logout dulu redirect tanpa flash; kini
//   membawa session('success'). View auth/login.blade.php belum
//   pernah merender session('success') — patch tampilan terlampir
//   di laporan.
// Helper berprefix ubd5* agar tidak bentrok dengan file test lain.

use App\Http\Middleware\RoleMiddleware;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

function ubd5User(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

function ubd5Notifikasi(User $user, array $attrs = []): Notification
{
    return Notification::create(array_merge([
        'user_id' => $user->id,
        'title' => 'Notifikasi uji',
        'message' => 'Isi notifikasi uji.',
        'type' => 'info',
        'is_read' => false,
    ], $attrs));
}

// --- D5: endpoint notifikasi untuk LPPM dan reviewer ---

test('ubd5: endpoint fetch notifikasi mengembalikan notifikasi milik lppm', function () {
    $lppm = ubd5User('lppm');
    ubd5Notifikasi($lppm, ['title' => 'RTL Dikirim untuk LPPM']);
    ubd5Notifikasi(ubd5User('reviewer'), ['title' => 'Bukan milik LPPM']);

    $response = $this->actingAs($lppm)->get(route('notifications.fetch'));

    $response->assertOk();
    $response->assertJsonFragment(['title' => 'RTL Dikirim untuk LPPM']);
    $response->assertJsonMissing(['title' => 'Bukan milik LPPM']);
});

test('ubd5: endpoint fetch notifikasi mengembalikan notifikasi milik reviewer', function () {
    $reviewer = ubd5User('reviewer');
    ubd5Notifikasi($reviewer, ['title' => 'Tugas Review Proposal']);
    ubd5Notifikasi(ubd5User('lppm'), ['title' => 'Bukan milik reviewer']);

    $response = $this->actingAs($reviewer)->get(route('notifications.fetch'));

    $response->assertOk();
    $response->assertJsonFragment(['title' => 'Tugas Review Proposal']);
    $response->assertJsonMissing(['title' => 'Bukan milik reviewer']);
});

test('ubd5: endpoint count notifikasi menghitung belum-dibaca untuk lppm dan reviewer', function () {
    $lppm = ubd5User('lppm');
    ubd5Notifikasi($lppm, ['is_read' => false]);
    ubd5Notifikasi($lppm, ['is_read' => true]);

    $response = $this->actingAs($lppm)->get(route('notifications.count'));

    $response->assertOk();
    $response->assertJson(['count' => 1, 'unread' => 1, 'total' => 2]);

    $reviewer = ubd5User('reviewer');
    ubd5Notifikasi($reviewer, ['is_read' => false]);

    $response = $this->actingAs($reviewer)->get(route('notifications.count'));

    $response->assertOk();
    $response->assertJson(['count' => 1, 'unread' => 1, 'total' => 1]);
});

test('ubd5: dashboard lppm dan reviewer merender markup lonceng + popup notifikasi', function () {
    $response = $this->actingAs(ubd5User('lppm'))->get(route('dashboard.lppm'));

    $response->assertOk();
    $response->assertSee('id="notifBell"', false);
    $response->assertSee('id="notifPopup"', false);
    $response->assertSee('id="notifList"', false);

    $response = $this->actingAs(ubd5User('reviewer'))->get(route('dashboard.reviewer'));

    $response->assertOk();
    $response->assertSee('id="notifBell"', false);
    $response->assertSee('id="notifPopup"', false);
    $response->assertSee('id="notifList"', false);
});

// --- Teks 403: middleware menyebut peran yang diizinkan ---

test('ubd5: admin yang membuka /lppm/plotting ditolak 403, lppm diizinkan', function () {
    $response = $this->actingAs(ubd5User('admin'))->get(route('lppm.plotting'));

    $response->assertForbidden();

    $response = $this->actingAs(ubd5User('lppm'))->get(route('lppm.plotting'));

    $response->assertOk();
});

test('ubd5: middleware role menyebut peran yang diizinkan pada pesan 403', function () {
    $this->actingAs(ubd5User('admin'));
    $middleware = new RoleMiddleware;

    $thrown = null;
    try {
        $middleware->handle(Request::create('/lppm/plotting', 'GET'), fn () => response('ok'), 'lppm');
    } catch (HttpException $e) {
        $thrown = $e;
    }

    expect($thrown)->not->toBeNull()
        ->and($thrown->getStatusCode())->toBe(403)
        ->and($thrown->getMessage())->toBe('Halaman ini hanya untuk LPPM.');
});

test('ubd5: middleware role menggabungkan beberapa peran yang diizinkan pada pesan 403', function () {
    $this->actingAs(ubd5User('pengaju'));
    $middleware = new RoleMiddleware;

    $thrown = null;
    try {
        $middleware->handle(Request::create('/proposal/1/assign-reviewer', 'POST'), fn () => response('ok'), 'admin', 'lppm');
    } catch (HttpException $e) {
        $thrown = $e;
    }

    expect($thrown)->not->toBeNull()
        ->and($thrown->getStatusCode())->toBe(403)
        ->and($thrown->getMessage())->toBe('Halaman ini hanya untuk Admin atau LPPM.');
});

// --- Flash sukses logout ---
//
// Perubahan perilaku yang disengaja (permintaan user 1 Des 2026):
// logout kini mengarahkan ke landing page ('/'), bukan /login.
// Flash sukses dan status guest tidak berubah.

test('ubd5: logout membawa flash sukses ke landing page', function () {
    $response = $this->actingAs(ubd5User('pengaju'))->post(route('logout'));

    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Anda berhasil logout.');
    $this->assertGuest();
});
