<?php

// TAMBAHKAN INI DI SINI
if (! defined('LDAP_OPT_PROTOCOL_VERSION')) {
    define('LDAP_OPT_PROTOCOL_VERSION', 3);
}

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\BatasSesi::class]);

        // Alias middleware role
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            // Cegah halaman terotentikasi tampil dari cache setelah
            // logout (tombol kembali browser) — lihat
            // PreventBackHistory (permintaan user 1 Des 2026).
            'nocache' => \App\Http\Middleware\PreventBackHistory::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->context(function (): array {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return [];
            }

            $referensi = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(10));
            request()->attributes->set('kode_kejadian', $referensi);

            return ['kode_kejadian' => $referensi];
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request): ?\Symfony\Component\HttpFoundation\Response {
            if ($exception->getStatusCode() !== 503 || $request->expectsJson()) {
                return null;
            }

            return response()->view('errors.500', ['pemeliharaan' => true], 503, $exception->getHeaders());
        });
    })->create();
