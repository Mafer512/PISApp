<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Instructor;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalInstructorController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Inicio del Portal del Instructor
    |--------------------------------------------------------------------------
    |
    | Muestra solamente los cursos programados que pertenecen
    | al instructor autenticado.
    |
    */

    public function index(): View
    {
        $instructor =
            $this->obtenerInstructorAutenticado();

        $cursosProgramados =
            CursoProgramado::query()
                ->where(
                    'instructor_id',
                    $instructor->id
                )
                ->with([
                    'curso',
                    'grupo',
                    'sesiones',
                ])
                ->withCount([
                    'inscripciones',
                ])
                ->orderBy(
                    'fecha_inicio'
                )
                ->orderBy(
                    'orden'
                )
                ->get();

        $hoy =
            today();

        /*
        |--------------------------------------------------------------------------
        | Clasificación de cursos
        |--------------------------------------------------------------------------
        */

        $cursosActuales =
            $cursosProgramados
                ->filter(
                    function (
                        CursoProgramado $cursoProgramado
                    ) use (
                        $hoy
                    ) {
                        if (
                            !$cursoProgramado->fecha_inicio
                            || !$cursoProgramado->fecha_fin
                        ) {
                            return false;
                        }

                        return $hoy->betweenIncluded(
                            $cursoProgramado->fecha_inicio,
                            $cursoProgramado->fecha_fin
                        );
                    }
                )
                ->values();


        $cursosProximos =
            $cursosProgramados
                ->filter(
                    function (
                        CursoProgramado $cursoProgramado
                    ) use (
                        $hoy
                    ) {
                        return
                            $cursoProgramado->fecha_inicio
                            && $cursoProgramado
                                ->fecha_inicio
                                ->isAfter(
                                    $hoy
                                );
                    }
                )
                ->values();


        $cursosFinalizados =
            $cursosProgramados
                ->filter(
                    function (
                        CursoProgramado $cursoProgramado
                    ) use (
                        $hoy
                    ) {
                        return
                            $cursoProgramado->fecha_fin
                            && $cursoProgramado
                                ->fecha_fin
                                ->isBefore(
                                    $hoy
                                );
                    }
                )
                ->sortByDesc(
                    'fecha_fin'
                )
                ->values();


        return view(
            'portal-instructor.index',
            compact(
                'instructor',
                'cursosProgramados',
                'cursosActuales',
                'cursosProximos',
                'cursosFinalizados'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Detalle de un curso
    |--------------------------------------------------------------------------
    |
    | Esta pantalla será utilizada posteriormente para:
    |
    | - consultar participantes;
    | - consultar horario;
    | - capturar calificaciones;
    | - capturar observaciones.
    |
    */

    public function show(
        CursoProgramado $cursoProgramado
    ): View {
        $instructor =
            $this->obtenerInstructorAutenticado();

        /*
        |--------------------------------------------------------------------------
        | Seguridad
        |--------------------------------------------------------------------------
        |
        | Aunque el instructor escriba manualmente la URL de otro curso,
        | no se le permitirá acceder.
        |
        */

        if (
            (int) $cursoProgramado->instructor_id
            !==
            (int) $instructor->id
        ) {
            abort(403);
        }


        $cursoProgramado->load([
            'curso',
            'grupo',
            'sesiones',
            'inscripciones' => function (
                $query
            ) {
                $query
                    ->with([
                        'persona',
                        'resultado',
                    ])
                    ->orderBy(
                        'id'
                    );
            },
        ]);


        return view(
            'portal-instructor.show',
            compact(
                'instructor',
                'cursoProgramado'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Obtener instructor autenticado
    |--------------------------------------------------------------------------
    */

    private function obtenerInstructorAutenticado(): Instructor
    {
        $user =
            Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Usuario no autenticado
        |--------------------------------------------------------------------------
        */

        if (!$user) {
            abort(401);
        }


        /*
        |--------------------------------------------------------------------------
        | Rol incorrecto
        |--------------------------------------------------------------------------
        */

        if (!$user->esInstructor()) {
            abort(403);
        }


        /*
        |--------------------------------------------------------------------------
        | Relación Instructor ↔ User
        |--------------------------------------------------------------------------
        */

        $user->load(
            'instructor'
        );

        $instructor =
            $user->instructor;


        if (!$instructor) {
            abort(
                403,
                'La cuenta no tiene un instructor asociado.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Instructor desactivado
        |--------------------------------------------------------------------------
        */

        if (!$instructor->activo) {
            abort(
                403,
                'El instructor se encuentra inactivo.'
            );
        }


        return $instructor;
    }
}
