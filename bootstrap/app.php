<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted proxies diatur lewat env TRUSTED_PROXIES (lihat config/app.php + AppServiceProvider).
        // Jangan pakai '*' di production kecuali memang di belakang reverse proxy/CDN.

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Webhook Midtrans dikirim server-ke-server (tanpa cookie/CSRF); keamanannya dari signature_key.
        $middleware->validateCsrfTokens(except: ['midtrans/notification']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
