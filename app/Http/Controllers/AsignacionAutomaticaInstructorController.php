<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Services\AsignadorAutomaticoInstructorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AsignacionAutomaticaInstructorController extends Controller
{
    /**
     * Ejecutar la asignación automática
     * de un instructor a un curso programado.
     */
    public function asignar(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado,
        AsignadorAutomaticoInstructorService $asignador
    ): RedirectResponse {
        // Confirmar que el curso pertenece al grupo.
        abort_unless(
            (int) $cursoProgramado->grupo_id === (int) $grupo->id,
            404
        );

        // No modificar grupos que ya no estén programados.
        if ($grupo->estado !== 'programado') {
            return back()->withErrors([
                'asignacion_automatica' =>
                    'El grupo no está en estado programado.',
            ]);
        }

        // No reemplazar instructores existentes.
        if ($cursoProgramado->instructor_id !== null) {
            return back()->withErrors([
                'asignacion_automatica' =>
                    'Este curso ya tiene un instructor asignado.',
            ]);
        }

        // Por ahora el ámbito autorizado del módulo es AIFA.
        // El aeropuerto no se toma de un dato libre del usuario.
        $resultado = $asignador->asignar(
            (int) $cursoProgramado->id,
            'AIFA'
        );

        if (!$resultado['asignado']) {
            $mensajes = [
                'FALTA_FECHA_INICIO_VIGENCIA' =>
                    'Falta configurar la vigencia de las certificaciones.',

                'CURSO_PROGRAMADO_NO_ENCONTRADO' =>
                    'No se encontró el curso programado.',

                'CURSO_YA_TIENE_INSTRUCTOR' =>
                    'El curso ya tiene un instructor asignado.',

                'CURSO_NO_PROGRAMADO' =>
                    'El curso no está en estado programado.',

                'CURSO_SIN_SESIONES' =>
                    'Primero debes guardar el horario del curso.',

                'SESIONES_NO_APTAS' =>
                    'Las sesiones contienen datos incompletos o no están disponibles.',

                'CURSO_SIN_CLASIFICACION_AVSEC' =>
                    'El curso todavía no tiene una clasificación AVSEC aprobada.',

                'SIN_INSTRUCTOR_ELEGIBLE' =>
                    'No se encontró un instructor con todos los permisos y disponibilidad requeridos.',

                'ERROR_EN_ASIGNACION' =>
                    'Ocurrió un error al guardar la asignación. No se confirmó ningún cambio.',
            ];

            $estado = $resultado['estado'] ?? '';

            return back()->withErrors([
                'asignacion_automatica' =>
                    $mensajes[$estado]
                    ?? 'No fue posible realizar la asignación.',
            ]);
        }

        return redirect()
            ->route('grupos.instructores', $grupo)
            ->with(
                'success',
                'Instructor asignado automáticamente. '
                . 'ID del instructor: '
                . $resultado['instructor_id']
            );
    }
}
