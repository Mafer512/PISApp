<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        $usuario = $request->user();

        // Sin sesión iniciada.
        if (!$usuario) {
            return redirect()->guest(route('login'));
        }

        // No permitir cuentas desactivadas.
        if (!$usuario->activo) {
            abort(403, 'Tu cuenta se encuentra desactivada.');
        }

        // Compatibilidad con el nombre anterior del rol.
        $rolActual = $usuario->rol === 'admin'
            ? 'administrador'
            : $usuario->rol;

        // Comprobar los roles permitidos.
        if (!in_array($rolActual, $roles, true)) {
            abort(403, 'No tienes permisos para acceder a esta sección.');
        }

        // Permitir continuar.
        return $next($request);
    }
}