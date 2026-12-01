<?php

// Logout ke landing + cegah halaman terotentikasi tampil dari cache
// (permintaan user 1 Des 2026):
// (1) setelah logout, pengguna diarahkan ke landing page ('/'),
//     bukan /login — dengan pesan sukses yang dirender landing;
// (2) respons halaman terotentikasi membawa header no-store
//     (PreventBackHistory) sehingga tombol kembali browser memaksa
//     request baru dan middleware auth mengalihkan pengguna yang
//     sudah logout ke /login.
// Helper berprefix lo agar tidak bentrok dengan file test lain.

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function loUser(string $role, array $attrs = []): User
{
    return User::factory()->create(array_merge(['role' => $role], $attrs));
}

test('lo: logout mengarahkan ke landing dan membawa flash sukses', function () {
    $response = $this->actingAs(loUser('pengaju'))->post(route('logout'));

    $response->assertRedirect('/');
    $response->assertSessionHas('success', 'Anda berhasil logout.');
    $this->assertGuest();
});

test('lo: landing menampilkan pesan sukses logout', function () {
    $response = $this->followingRedirects()->actingAs(loUser('pengaju'))->post(route('logout'));

    $response->assertOk();
    $response->assertSee('Anda berhasil logout.');
});

test('lo: halaman terotentikasi membawa header no-store', function () {
    $response = $this->actingAs(loUser('pengaju'))->get(route('dashboard.pengaju'));

    $response->assertOk();
    // Cache-Control dicek mengandung no-store (bukan sama persis),
    // karena Symfony bisa menormalisasi urutan/format direktifnya.
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cache-Control'))->toContain('no-cache')
        ->and($response->headers->get('Cache-Control'))->toContain('must-revalidate');
    $response->assertHeader('Pragma', 'no-cache');
    $response->assertHeader('Expires', '0');
});

test('lo: setelah logout, halaman terotentikasi dialihkan ke login', function () {
    $this->actingAs(loUser('pengaju'))->post(route('logout'));

    $response = $this->get(route('dashboard.pengaju'));

    $response->assertRedirect('/login');
});

test('lo: halaman publik landing tidak dipaksa no-store', function () {
    $response = $this->get(route('landing'));

    $response->assertOk();
    $response->assertHeaderMissing('Pragma');
});
