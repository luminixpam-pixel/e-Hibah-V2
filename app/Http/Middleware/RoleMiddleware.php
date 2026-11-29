<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle($request, Closure $next, ...$roles)
    {
        if (! Auth::check()) {
            return redirect('/login')->with('error', 'Silakan login dahulu');
        }

        // Ambil role user dari database
        $userRole = Auth::user()->role;

        // Cek apakah role user ada di daftar middleware (admin, reviewer)
        if (! in_array($userRole, $roles)) {
            // D-403 (uji regresi 29 Nov 2026): pesan menyebut peran yang
            // BOLEH membuka halaman, bukan peran generik. Sebelumnya
            // pesan statis 'Akses ditolak.' dipadukan dengan teks view
            // errors/403.blade.php "halaman ini hanya untuk admin",
            // sehingga admin yang ditolak dari /lppm/plotting membaca
            // seolah halaman itu untuk admin — padahal justru untuk
            // LPPM. Pesan ini tampil setelah view 403 memakai
            // $exception->getMessage() (patch terlampir di laporan).
            abort(403, 'Halaman ini hanya untuk '.$this->labelPeran($roles).'.');
        }

        return $next($request);
    }

    /**
     * Label peran untuk pesan 403, mis. ['lppm'] => 'LPPM',
     * ['admin', 'lppm'] => 'Admin atau LPPM'.
     */
    private function labelPeran(array $roles): string
    {
        $label = [
            'admin' => 'Admin',
            'lppm' => 'LPPM',
            'reviewer' => 'Reviewer',
            'pengaju' => 'Pengaju',
            'verifikator' => 'Verifikator',
            'dekan' => 'Dekan',
            'kepala_lppm' => 'Kepala LPPM',
        ];

        $nama = array_map(fn ($role) => $label[$role] ?? $role, $roles);

        if (count($nama) === 1) {
            return $nama[0];
        }

        $terakhir = array_pop($nama);

        return implode(', ', $nama).' atau '.$terakhir;
    }
}
