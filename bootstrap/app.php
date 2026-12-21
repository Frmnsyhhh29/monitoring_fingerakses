<?php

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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Stream tanpa session mendapat 401, bukan redirect ke /login.
        // Redirect menyimpan URL stream sebagai tujuan setelah login.
        // Akibatnya admin akan mendarat di stream mentah, bukan di dashboard.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'finger-access/stream') || $request->expectsJson(),
        );
    })->create();
