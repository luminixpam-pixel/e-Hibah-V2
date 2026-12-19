<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

test('login LDAP keenam dibatasi sebelum menghubungi provider dan tidak menyimpan sandi', function () {
    $user = User::factory()->create(['guid' => fake()->uuid(), 'domain' => 'default']);
    $provider = Mockery::mock(UserProvider::class);
    $provider->shouldReceive('retrieveByCredentials')->times(5)->andReturnNull();
    Auth::guard()->setProvider($provider);
    $data = ['username' => $user->username, 'password' => 'password'];
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', $data)->assertSessionHasErrors('login');
        $this->assertGuest();
    }
    $this->post('/login', $data)->assertStatus(429)->assertHeader('Retry-After')->assertSee('Login dibatasi sementara');
    expect(config('auth.providers.users.database.sync_passwords'))->toBeFalse();
});

test('gangguan LDAP dicatat tanpa pesan mentah dan tanpa password uji', function () {
    $rahasia = 'SandiUji-'.fake()->uuid();
    $provider = Mockery::mock(UserProvider::class);
    $provider->shouldReceive('retrieveByCredentials')->once()->andThrow(new RuntimeException($rahasia));
    Auth::guard()->setProvider($provider);
    $catatan = [];
    Log::listen(function (MessageLogged $event) use (&$catatan): void {
        $catatan[] = [$event->message, $event->context];
    });
    $this->post('/login', ['username' => 'akun-kampus', 'password' => $rahasia])
        ->assertSessionHasErrors('ldap')->assertSessionMissing('_old_input.password');
    $this->assertGuest();
    expect(json_encode($catatan))->toContain('Gangguan LDAP')->not->toContain($rahasia);
});

test('sesi berakhir setelah 30 menit meskipun lonceng diperiksa', function () {
    $this->actingAs(User::factory()->create(['role' => 'pengaju']));
    $this->getJson(route('sesi.status'))->assertOk();
    $this->travel(20)->minutes();
    $this->getJson(route('notifications.count'))->assertOk();
    $this->travel(11)->minutes();
    $this->getJson(route('sesi.status'))->assertUnauthorized();
    $this->assertGuest();
});

test('melanjutkan sesi tidak melewati batas absolut', function () {
    config(['session.absolute_minutes' => 35]);
    $this->actingAs(User::factory()->create(['role' => 'pengaju']));
    $this->getJson(route('sesi.status'))->assertOk();
    $this->travel(25)->minutes();
    $this->postJson(route('sesi.lanjut'))->assertOk();
    $this->travel(11)->minutes();
    $this->getJson(route('sesi.status'))->assertUnauthorized();
});

test('pengguna dapat mencabut sesi lain tanpa mengakhiri sesi saat ini', function () {
    $user = User::factory()->create(['role' => 'pengaju']);
    $this->actingAs($user)->getJson(route('sesi.status'))->assertOk();
    $lama = session('perangkat');
    session()->forget('perangkat');
    $this->getJson(route('sesi.status'))->assertOk();
    expect(session('perangkat'))->not->toBe($lama);
    $this->delete(route('sesi.akhiri-lain'))->assertRedirect();
    $this->getJson(route('sesi.status'))->assertOk();
    $this->withSession(['perangkat' => $lama])->getJson(route('sesi.status'))->assertUnauthorized();
});

test('audit keamanan mencatat penolakan akses dan dapat difilter admin', function () {
    $user = User::factory()->create(['role' => 'pengaju']);
    $this->actingAs($user)->get(route('admin.audit-log.index'))->assertForbidden();
    expect(ActivityLog::where('user_id', $user->id)->where('activity', 'like', 'Keamanan - Akses ditolak%')->exists())->toBeTrue();
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.audit-log.index', ['jenis' => 'akses', 'cari' => $user->username]))
        ->assertOk()->assertSee('Akses ditolak');
});

test('halaman masuk memakai header keamanan tanpa menghalangi preview sesama origin', function () {
    $this->get('/login')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Content-Security-Policy')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('login LDAP berhasil tanpa mencatat sandi atau mengubah hash lokal', function () {
    $user = User::factory()->create(['role' => 'pengaju', 'guid' => fake()->uuid(), 'domain' => 'default']);
    $rahasia = 'SandiUji-'.fake()->uuid();
    $provider = Mockery::mock(UserProvider::class);
    $provider->shouldReceive('retrieveByCredentials')->once()->andReturn($user);
    $provider->shouldReceive('validateCredentials')->once()->andReturnTrue();
    $provider->shouldReceive('rehashPasswordIfRequired')->andReturnNull();
    Auth::guard()->setProvider($provider);
    $catatan = [];
    Log::listen(function (MessageLogged $event) use (&$catatan): void {
        $catatan[] = [$event->message, $event->context];
    });
    $this->post('/login', ['username' => $user->username, 'password' => $rahasia])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->password)->toBe($user->password);
    expect(json_encode([$catatan, session()->all(), ActivityLog::all()]))->not->toContain($rahasia);
});

test('profil menampilkan sesi dan menolak kata sandi lokal bagi akun LDAP', function () {
    $user = User::factory()->create(['role' => 'pengaju', 'guid' => fake()->uuid()]);
    $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee('Perangkat ini')->assertSee('Lanjutkan sesi');
    $this->post(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'password' => 'Ganti-Sandi-Uji',
    ])->assertSessionHasErrors('password');
    expect($user->fresh()->password)->toBe($user->password);
});

test('gangguan server menampilkan kode laporan tanpa pesan internal', function () {
    config(['app.debug' => false]);
    \Illuminate\Support\Facades\Route::get('/uji-gangguan', function (): void {
        throw new RuntimeException('Isi internal uji');
    })->middleware('web');
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/uji-gangguan')
        ->assertStatus(500)->assertSee('Kode kejadian')->assertSee('Laporkan kejadian')
        ->assertDontSee('Isi internal uji');
});

test('layanan tidak tersedia mempertahankan petunjuk waktu coba ulang', function () {
    \Illuminate\Support\Facades\Route::get('/uji-pemeliharaan', function (): void {
        abort(503, 'Pemeliharaan internal', ['Retry-After' => '120']);
    });
    $this->get('/uji-pemeliharaan')->assertStatus(503)->assertHeader('Retry-After', '120')
        ->assertSee('Layanan sementara tidak tersedia')->assertDontSee('Pemeliharaan internal');
});
