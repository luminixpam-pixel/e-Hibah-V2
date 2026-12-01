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
        //
    })->create();
