<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Mostrar formulario de inicio de sesión.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->esInstructor()) {
                return redirect(
                    '/portal-instructor'
                );
            }

            return redirect()
                ->route('dashboard');
        }

        return view(
            'auth.login'
        );
    }

    /**
     * Procesar inicio de sesión.
     */
    public function login(
        Request $request
    ): RedirectResponse {
        $datos = $request->validate(
            [
                'email' => [
                    'required',
                    'email',
                ],

                'password' => [
                    'required',
                    'string',
                ],
            ],
            [
                'email.required' =>
                    'Captura tu correo electrónico.',

                'email.email' =>
                    'Captura un correo electrónico válido.',

                'password.required' =>
                    'Captura tu contraseña.',
            ]
        );

        $recordar =
            $request->boolean(
                'remember'
            );

        if (
            !Auth::attempt(
                [
                    'email' =>
                        $datos['email'],

                    'password' =>
                        $datos['password'],
                ],
                $recordar
            )
        ) {
            throw ValidationException::withMessages([
                'email' =>
                    'El correo electrónico o la contraseña no son correctos.',
            ]);
        }

        $request
            ->session()
            ->regenerate();

        $user =
            Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Cuenta desactivada
        |--------------------------------------------------------------------------
        */

        if (!$user->puedeAcceder()) {
            Auth::logout();

            $request
                ->session()
                ->invalidate();

            $request
                ->session()
                ->regenerateToken();

            throw ValidationException::withMessages([
                'email' =>
                    'Esta cuenta se encuentra desactivada.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Instructor
        |--------------------------------------------------------------------------
        */

        if ($user->esInstructor()) {
            $user->load(
                'instructor'
            );

            if (
                !$user->instructor
                || !$user->instructor->activo
            ) {
                Auth::logout();

                $request
                    ->session()
                    ->invalidate();

                $request
                    ->session()
                    ->regenerateToken();

                throw ValidationException::withMessages([
                    'email' =>
                        'La cuenta no tiene un instructor activo asociado.',
                ]);
            }

          return redirect()
              ->route('portal-instructor.index');
        }

        /*
        |--------------------------------------------------------------------------
        | Administrador
        |--------------------------------------------------------------------------
        */

        if ($user->esAdministrador()) {
            return redirect()
                ->intended(
                    route('dashboard')
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Rol desconocido
        |--------------------------------------------------------------------------
        */

        Auth::logout();

        $request
            ->session()
            ->invalidate();

        $request
            ->session()
            ->regenerateToken();

        throw ValidationException::withMessages([
            'email' =>
                'La cuenta no tiene un rol válido para acceder a PISApp.',
        ]);
    }

    /**
     * Cerrar sesión.
     */
    public function logout(
        Request $request
    ): RedirectResponse {
        Auth::logout();

        $request
            ->session()
            ->invalidate();

        $request
            ->session()
            ->regenerateToken();

        return redirect()
            ->route('login');
    }
}