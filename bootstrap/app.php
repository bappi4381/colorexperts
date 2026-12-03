<?php

use App\Http\Middleware\EnsureTrailingSlash;
use App\Http\Middleware\ResolvePathRedirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'webhooks/paypal',
            'quote/uploads',
            'quote/uploads/*',
        ]);

        $middleware->redirectGuestsTo(fn (): string => url('/admin/login'));

        $middleware->web(prepend: [
            ResolvePathRedirect::class,
            EnsureTrailingSlash::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
