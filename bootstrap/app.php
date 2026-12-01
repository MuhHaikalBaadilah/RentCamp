<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias(['role' => RoleMiddleware::class]);
    // API tanpa halaman login: belum login selalu 401 JSON, tidak dialihkan.
    $middleware->redirectGuestsTo(fn () => null);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di /api/* selalu JSON, walau header Accept lupa dikirim.
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
