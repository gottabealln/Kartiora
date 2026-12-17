<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: [
            'api/webhooks/razorpay',
        ]);
        $middleware->alias([
            'auth.seller'     => \App\Http\Middleware\AuthenticateSeller::class,
            'auth.reseller'   => \App\Http\Middleware\AuthenticateReseller::class,
            'auth.superadmin' => \App\Http\Middleware\AuthenticateSuperAdmin::class,
            'auth.accounting' => \App\Http\Middleware\AuthenticateAccounting::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
