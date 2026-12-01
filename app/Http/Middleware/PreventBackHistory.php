<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    /**
     * Cegah halaman terotentikasi tampil dari cache saat tombol
     * kembali browser ditekan setelah logout (permintaan user
     * 1 Des 2026).
     *
     * Header no-store membuat browser modern tidak menyimpan
     * respons ini — termasuk di bfcache (back-forward cache) —
     * sehingga tekan kembali memaksa request baru dan middleware
     * auth mengalihkan pengguna yang sudah logout ke /login.
     * Tidak ada reload paksa: selama masih login, kembali hanya
     * memuat ulang halaman seperti biasa.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
