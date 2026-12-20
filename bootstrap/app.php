<?php

use App\Http\Middleware\HeaderKeamanan;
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
        $middleware->web(prepend: [HeaderKeamanan::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $json = fn (Request $request) => $request->is('api/*') || $request->expectsJson();
        $exceptions->shouldRenderJsonWhen($json);

        $exceptions->render(function (PDOException $e, Request $request) use ($json) {
            if (! $request->is('/', 'login', 'dashboard', 'logout')) {
                return null;
            }

            return $json($request)
                ? response()->json(['message' => 'Layanan sementara tidak tersedia.'], 503)
                : response()->view('errors.503', [], 503);
        });
    })->create();
