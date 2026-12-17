<?php

use App\Http\Middleware\Cabeceras;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Sin sesión ni cookies: el sitio es público y solo de lectura.
        using: fn () => Route::group([], base_path('routes/web.php')),
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(Cabeceras::class);
        // El contenedor solo es accesible desde la red interna del proxy.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
