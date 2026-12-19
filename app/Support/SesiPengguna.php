<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SesiPengguna
{
    /** Daftar sesi aktif tanpa menyimpan cookie atau ID sesi Laravel. */
    public static function periksa(Request $request, bool $aktivitas = true, bool $akhiriLain = false): bool
    {
        $user = $request->user();
        $kunci = 'sesi-pengguna:'.$user->id;

        return Cache::lock($kunci.':lock', 5)->block(3, function () use ($request, $aktivitas, $akhiriLain, $user, $kunci): bool {
            $sekarang = now()->timestamp;
            $maksimum = config('session.absolute_minutes') * 60;
            $idle = config('session.idle_minutes') * 60;
            $daftar = array_filter(Cache::get($kunci, []), fn (array $sesi): bool => $sesi['akhir'] > $sekarang && $sesi['role'] === $user->role);
            $id = $request->session()->get('pemilik_sesi') === $user->id ? $request->session()->get('perangkat') : null;

            if ($id && ! isset($daftar[$id])) {
                return false;
            }

            if (! $id) {
                $id = Str::random(40);
                $request->session()->put(['perangkat' => $id, 'pemilik_sesi' => $user->id]);
                $daftar[$id] = [
                    'mulai' => $sekarang,
                    'aktif' => $sekarang,
                    'role' => $user->role,
                    'ip' => $request->ip(),
                    'browser' => Str::limit((string) $request->userAgent(), 120),
                ];
            }

            if ($aktivitas) {
                $daftar[$id]['aktif'] = $sekarang;
            }

            $daftar[$id]['akhir'] = min($daftar[$id]['mulai'] + $maksimum, $daftar[$id]['aktif'] + $idle);
            if ($akhiriLain) {
                $daftar = [$id => $daftar[$id]];
            }

            $request->attributes->set('akhir_sesi', $daftar[$id]['akhir']);
            $request->attributes->set('daftar_sesi', $daftar);
            if ($request->routeIs('logout')) {
                unset($daftar[$id]);
            }

            Cache::put($kunci, $daftar, $maksimum);

            return true;
        });
    }
}
