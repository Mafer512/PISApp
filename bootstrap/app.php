
<?php

use App\Http\Middleware\VerificarRol;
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

        /*
        |--------------------------------------------------------------------------
        | Middleware de autorización de PISApp
        |--------------------------------------------------------------------------
        |
        | Permite proteger rutas según el rol del usuario.
        |
        | Ejemplos:
        |
        | middleware('rol:administrador')
        | middleware('rol:instructor')
        |
        */

        $middleware->alias([
            'rol' => VerificarRol::class,
        ]);

        // Hosting con proxy inverso (Render, etc.): confiar en sus cabeceras
        // X-Forwarded-* solo si se configura TRUSTED_PROXIES (p. ej. "*").
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
