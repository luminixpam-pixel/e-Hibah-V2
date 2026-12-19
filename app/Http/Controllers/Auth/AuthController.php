<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\PesanValidasi;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\SesiPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Batas percobaan login: 5 kali gagal per 15 menit per username+IP.
     *
     * PENTING: limiter bernama 'login' di config/fortify.php dan
     * FortifyServiceProvider TIDAK melindungi jalur ini — login yang
     * hidup adalah route POST /login kustom di bawah (bukan Fortify
     * AttemptToAuthenticate), dan route itu tidak memakai middleware
     * throttle. Tanpa pembatasan di sini, login bisa di-brute-force
     * tanpa batas. Pembatasan dilakukan di controller agar tetap
     * aktif apa pun middleware route-nya.
     */
    private const MAKS_PERCOBAAN_LOGIN = 5;

    private const DETIK_BLOKIR_LOGIN = 900;

    private function kunciThrottleLogin(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('username')).'|'.$request->ip());
    }

    public function login(Request $request): Response
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/'],
            'password' => 'required|string|max:1024',
        ], PesanValidasi::pesan([
            'username' => 'Username',
            'password' => 'Kata sandi',
        ]));

        $kunci = $this->kunciThrottleLogin($request);
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN_LOGIN)) {
            $detik = max(1, RateLimiter::availableIn($kunci));
            Log::notice('Login dibatasi', ['ip' => $request->ip(), 'username' => $request->username]);
            $pesan = 'Terlalu banyak percobaan login. Silakan tunggu sebelum mencoba lagi.';
            $response = $request->expectsJson()
                ? response()->json(['message' => $pesan], 429)
                : response()->view('auth.login', ['waktuTunggu' => $detik, 'namaLogin' => $request->username], 429);

            return $response->header('Retry-After', (string) $detik)->header('Cache-Control', 'no-store');
        }

        $akun = User::where('username', $request->username)->first();
        $gangguan = false;
        if ($akun && ! $akun->akunLdap() && $akun->password) {
            $berhasil = Hash::check($request->password, $akun->password);
            if ($berhasil) {
                Auth::login($akun);
            }
        } else {
            try {
                if (! config('ldap.connections.default.use_ssl') && ! config('ldap.connections.default.use_tls')) {
                    throw new \RuntimeException('Koneksi LDAP terenkripsi diperlukan.');
                }
                $berhasil = Auth::attempt(['uid' => $request->username, 'password' => $request->password]);
            } catch (\Throwable $exception) {
                $berhasil = false;
                $gangguan = true;
                $referensi = Str::upper(Str::random(10));
                Log::error('Gangguan LDAP', ['referensi' => $referensi, 'jenis' => $exception::class]);
            }
        }

        if (! $berhasil) {
            RateLimiter::hit($kunci, self::DETIK_BLOKIR_LOGIN);
            ActivityLog::keamanan('Login gagal', $akun);

            return back()->withErrors($gangguan
                ? ['ldap' => 'Layanan login sedang bermasalah. Coba lagi nanti. Kode kejadian '.$referensi]
                : ['login' => 'Username atau kata sandi salah. Periksa kembali dan coba lagi.']
            )->withInput($request->only('username'));
        }

        $user = Auth::user();
        if (! $user->role) {
            $user->role = 'pengaju';
            $user->save();
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();
        $request->session()->forget('perangkat');
        SesiPengguna::periksa($request);
        ActivityLog::keamanan('Login berhasil', $user);

        return redirect()->intended($this->dashboardUrlFor($user));
    }

    /**
     * URL dashboard sesuai role user.
     * Dipakai setelah login berhasil (redirect()->intended() memakai
     * URL ini sebagai tujuan default kalau tidak ada intended URL).
     */
    protected function dashboardUrlFor($user): string
    {
        return match ($user->role) {
            'admin' => route('dashboard.admin'),
            'pengaju' => route('dashboard.pengaju'),
            'reviewer' => route('dashboard.reviewer'),
            'lppm' => route('dashboard.lppm'),
            'dekan' => route('dashboard.dekan'),
            'kepala_lppm' => route('dashboard.kepala-lppm'),
            default => route('dashboard.pengaju'),
        };
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Hanya admin atau pemilik akun yang boleh mengubah profil ini.
        $currentUser = auth()->user();
        if ($currentUser->role !== 'admin' && $currentUser->id !== $user->id) {
            return back()->with('error', 'Akses ditolak.');
        }

        // Validasi input
        $request->validate([
            'email' => 'required|email|unique:users,email,'.$user->id,
            'nama_lengkap' => 'nullable|string|max:255',
            'nidn' => 'nullable|string|max:50',
            'fakultas' => 'nullable|string|max:255',
        ], PesanValidasi::pesan([
            'email' => 'Email',
            'nidn' => 'NIDN',
            'fakultas' => 'Fakultas',
        ]));

        // Update data
        $user->update([
            'email' => $request->email,
            'nama_lengkap' => trim((string) $request->input('nama_lengkap')) ?: null,
            'nidn' => $request->nidn,
            'fakultas' => $request->fakultas,
        ]);

        return redirect()->back()->with('success', 'Profil berhasil diperbarui!');
    }

    public function logout(Request $request)
    {
        ActivityLog::keamanan('Logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Catatan uji regresi 29 Nov 2026: logout sebelumnya langsung ke
        // /login tanpa pesan sukses. Flash dipasang di sini; agar
        // benar-benar terlihat, view auth/login.blade.php juga harus
        // menampilkannya (patch terlampir di laporan — view itu belum
        // pernah merender session('success')).
        //
        // Perubahan 1 Des 2026 (permintaan user): setelah logout,
        // pengguna diarahkan ke landing page ('/'), bukan /login.
        // Landing adalah halaman mandiri (tidak memakai layout
        // aplikasi), jadi pesan sukses dirender langsung di
        // landing/index.blade.php dengan gaya halamannya sendiri.
        return redirect()->route('landing')->with('success', 'Anda berhasil logout.');
    }
}
