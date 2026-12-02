<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ConstanciaController extends Controller
{
    /**
     * Mostrar la constancia individual de capacitación.
     *
     * Solo permite consultar constancias de participantes
     * que tengan una acreditación válida y cuyo curso
     * haya finalizado.
     */
    public function show(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado,
        Inscripcion $inscripcion
    ): View {

        /*
        |--------------------------------------------------------------------------
        | 1. Verificar administrador autenticado y activo
        |--------------------------------------------------------------------------
        |
        | Utilizamos los mismos métodos de autorización
        | que ya existen en AuthController y en el modelo User.
        |
        */

        $usuario = $request->user();

        abort_unless(
            $usuario
                && $usuario->puedeAcceder()
                && $usuario->esAdministrador(),
            403,
            'Solo los administradores activos pueden consultar constancias.'
        );

        /*
        |--------------------------------------------------------------------------
        | 2. Verificar que el curso pertenece al grupo
        |--------------------------------------------------------------------------
        */

        abort_unless(
            (int) $cursoProgramado->grupo_id
                === (int) $grupo->id,
            404,
            'El curso no pertenece al grupo indicado.'
        );

        /*
        |--------------------------------------------------------------------------
        | 3. Verificar que la inscripción pertenece al curso
        |--------------------------------------------------------------------------
        */

        abort_unless(
            (int) $inscripcion->curso_programado_id
                === (int) $cursoProgramado->id,
            404,
            'La inscripción no pertenece al curso indicado.'
        );

        /*
        |--------------------------------------------------------------------------
        | 4. Cargar información del curso y del participante
        |--------------------------------------------------------------------------
        */

        $cursoProgramado->load([
            'curso',
            'instructor',
            'sesiones',
        ]);

        $inscripcion->load([
            'persona',
            'resultado',
        ]);

        $resultado = $inscripcion->resultado;

        /*
        |--------------------------------------------------------------------------
        | 5. Validar la acreditación del participante
        |--------------------------------------------------------------------------
        |
        | No se genera una constancia si:
        |
        | - No existe resultado.
        | - El participante no acreditó.
        | - No tiene calificación final registrada.
        | - La inscripción está cancelada.
        | - El participante no es elegible.
        |
        */

        abort_unless(
            $resultado
                && (bool) $resultado->acreditado
                && $resultado->calificacion_final !== null
                && $inscripcion->estado !== 'cancelada'
                && (bool) $inscripcion->elegible,
            403,
            'Este participante no tiene una acreditación válida.'
        );

        /*
        |--------------------------------------------------------------------------
        | 6. Verificar que el curso haya finalizado
        |--------------------------------------------------------------------------
        */

        abort_unless(
            $cursoProgramado->fecha_fin
                && !$cursoProgramado->fecha_fin->isAfter(today()),
            403,
            'La constancia estará disponible cuando finalice el curso.'
        );

        /*
        |--------------------------------------------------------------------------
        | 7. Calcular la duración real del curso
        |--------------------------------------------------------------------------
        |
        | La duración se calcula usando las sesiones
        | y horarios registrados en la base de datos.
        |
        | Si algún horario está incompleto, no se
        | inventa una duración.
        |
        */

        $minutosTotales = 0;

        $horariosCompletos = $cursoProgramado
            ->sesiones
            ->isNotEmpty();

        foreach ($cursoProgramado->sesiones as $sesion) {

            if (
                !$sesion->fecha
                || !$sesion->hora_inicio
                || !$sesion->hora_fin
            ) {
                $horariosCompletos = false;
                break;
            }

            $fecha = Carbon::parse(
                $sesion->fecha
            )->toDateString();

            $inicio = Carbon::parse(
                $fecha . ' ' . $sesion->hora_inicio
            );

            $fin = Carbon::parse(
                $fecha . ' ' . $sesion->hora_fin
            );

            if (!$fin->isAfter($inicio)) {
                $horariosCompletos = false;
                break;
            }

            $minutosTotales += (int) $inicio->diffInMinutes(
                $fin
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 8. Preparar la duración para mostrarla
        |--------------------------------------------------------------------------
        */

        $duracion = $horariosCompletos
            ? number_format(
                $minutosTotales / 60,
                2,
                '.',
                ''
            ) . ' horas'
            : null;

        /*
        |--------------------------------------------------------------------------
        | 9. Mostrar la constancia
        |--------------------------------------------------------------------------
        |
        | Se conserva la vista que ya creamos:
        |
        | resources/views/constancias/show.blade.php
        |
        */

        return view(
            'constancias.show',
            compact(
                'grupo',
                'cursoProgramado',
                'inscripcion',
                'resultado',
                'duracion'
            )
        );
    }
}
