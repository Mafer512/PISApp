<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use App\Models\SesionCurso;
use App\Services\AsignadorAutomaticoInstructorService;
use App\Services\GeneradorHorariosPropuestosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Guarda en un solo paso propuestas válidas de los cursos SIN sesiones.
 * No reemplaza cambios manuales ni asignaciones existentes.
 */
class HorariosAutomaticosGrupoController extends Controller
{
    public function generar(
        Grupo $grupo,
        GeneradorHorariosPropuestosService $generador,
        AsignadorAutomaticoInstructorService $asignador
    ): RedirectResponse {
        $grupo->load('cursosProgramados.curso');
        $idsNuevos = DB::transaction(function () use ($grupo, $generador) {
            $grupoActual = Grupo::query()->whereKey($grupo->id)
                ->lockForUpdate()->firstOrFail();

            if ($grupoActual->estado !== 'programado') {
                throw ValidationException::withMessages([
                    'horarios_automaticos' => 'El grupo debe estar programado.',
                ]);
            }

            $grupoActual->load('cursosProgramados.sesiones', 'cursosProgramados.curso');
            $pendientes = $grupoActual->cursosProgramados
                ->filter(fn ($curso) => $curso->sesiones->isEmpty());

            if ($pendientes->isEmpty()) {
                throw ValidationException::withMessages([
                    'horarios_automaticos' =>
                        'No hay cursos sin horario. Los horarios existentes se conservan.',
                ]);
            }

            // Misma jornada propuesta que usa la pantalla actual.
            // No se infiere un horario institucional diferente.
            $simulacion = $generador->generar((int) $grupoActual->id, '08:00', '16:00');
            $propuestas = collect($simulacion['cursos'] ?? [])->keyBy('curso_programado_id');

            // Validar TODAS las propuestas antes de guardar alguna.
            foreach ($pendientes as $curso) {
                $propuesta = $propuestas->get($curso->id);
                $sesiones = $propuesta['sesiones_propuestas'] ?? [];
                $total = array_sum(array_column($sesiones, 'duracion_minutos'));
                if (
                    !$propuesta ||
                    ($propuesta['estado'] ?? '') !== 'PROPUESTA_GENERADA' ||
                    !empty($propuesta['problemas']) ||
                    empty($sesiones) ||
                    $total !== (int) ($propuesta['duracion_minutos'] ?? 0)
                ) {
                    throw ValidationException::withMessages([
                        'horarios_automaticos' =>
                            'No se guardó ningún horario: el curso ' .
                            ($curso->curso?->nombre ?? $curso->id) .
                            ' requiere revisión. ' . implode(' ', $propuesta['problemas'] ?? []),
                    ]);
                }
            }

            $creados = [];
            foreach ($pendientes as $curso) {
                $propuesta = $propuestas->get($curso->id);
                foreach ($propuesta['sesiones_propuestas'] as $sesion) {
                    SesionCurso::create([
                        'curso_programado_id' => $curso->id,
                        'instructor_id' => null,
                        'fecha' => $sesion['fecha'],
                        'hora_inicio' => $sesion['hora_inicio'],
                        'hora_fin' => $sesion['hora_fin'],
                        'lugar' => $curso->lugar ?: $grupoActual->lugar,
                        'estado' => 'programada',
                        'observaciones' => null,
                    ]);
                }
                $creados[] = (int) $curso->id;
            }
            return $creados;
        });

        // El servicio de asignación verifica habilitaciones, permisos,
        // vigencias y disponibilidad. Un fallo NO elimina los horarios.
        $asignados = 0;
        foreach ($idsNuevos as $cursoId) {
            $aeropuerto = strtoupper(trim((string) ($grupo->lugar ?: '')));
            $resultado = $asignador->asignar($cursoId, $aeropuerto);
            if ($resultado['asignado'] ?? false) {
                $asignados++;
            }
        }

        return redirect()->to(route('grupos.show', $grupo) . '#gestion-instructores')
            ->with('success', count($idsNuevos) .
                ' curso(s) programados automáticamente; ' . $asignados .
                ' instructor(es) asignados. Revisa los cursos restantes si falta algún instructor.');
    }
}
