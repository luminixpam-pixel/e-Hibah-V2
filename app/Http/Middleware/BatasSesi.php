<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Support\SesiPengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BatasSesi
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $aktivitas = ! $request->routeIs('notifications.count', 'notifications.fetch', 'notifications.deadlineCheck', 'sesi.status')
            && ! $request->is('api/notifications');

        if ($request->user() && ! SesiPengguna::periksa($request, $aktivitas)) {
            ActivityLog::keamanan('Sesi berakhir');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Sesi berakhir. Silakan masuk kembali.'], 401)
                : redirect()->route('login')->withErrors(['login' => 'Sesi berakhir. Silakan masuk kembali.']);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 403 && $request->user()) {
            ActivityLog::keamanan('Akses ditolak - '.$request->user()->role.' - '.$request->route()->getName());
        }

        if ($request->user() && $response->isSuccessful() && str_starts_with((string) $response->headers->get('Content-Disposition'), 'attachment')) {
            ActivityLog::keamanan('Unduh - '.$request->route()->getName());
        }

        return $response;
    }
}
