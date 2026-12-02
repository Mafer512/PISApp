<?php

namespace App\Services;

use App\Models\Grupo;
use App\Models\Instructor;

class DiagnosticoPlanificacionService
{
    /**
     * Analiza un grupo existente sin modificar la base de datos.
     */
    public function analizarGrupo(int $grupoId): array
    {
        $grupo = Grupo::query()
            ->with([
                'planFormacion.cursosDelPlan',
                'cursosProgramados.curso',
                'cursosProgramados.sesiones',
            ])
            ->findOrFail($grupoId);

        $resultado = [
            'grupo_id' => $grupo->id,
            'codigo' => $grupo->codigo,
            'estado' => $grupo->estado,
            'cursos' => [],
            'total_cursos' => 0,
            'cursos_pendientes' => 0,
        ];

        foreach ($grupo->cursosProgramados->sortBy('orden') as $programado) {
            $curso = $programado->curso;

            $cursoPlan = $grupo->planFormacion
                ?->cursosDelPlan
                ?->firstWhere('curso_id', $programado->curso_id);

            $horasPlan = $cursoPlan?->duracion_horas;
            $horasCurso = $curso?->duracion_horas;

            $horas = null;

            if ($horasPlan !== null && (float) $horasPlan > 0) {
                $horas = (float) $horasPlan;
            } elseif ($horasCurso !== null && (float) $horasCurso > 0) {
                $horas = (float) $horasCurso;
            }

            $problemas = [];
            $candidatos = collect();

            if (!$curso) {
                $problemas[] = 'El curso no está disponible.';
            }

            if ($horas === null) {
                $problemas[] = 'Falta configurar la duración en horas.';
            }

            if (!$programado->fecha_inicio || !$programado->fecha_fin) {
                $problemas[] = 'Faltan las fechas del curso.';
            } elseif ($curso) {
                $inicio = $programado->fecha_inicio->toDateString();
                $fin = $programado->fecha_fin->toDateString();

                $candidatos = Instructor::query()
                    ->where('activo', true)
                    ->whereHas('autorizacionesCurso', function ($query) use (
                        $programado,
                        $inicio,
                        $fin
                    ) {
                        $query
                            ->where('curso_id', $programado->curso_id)
                            ->where('activo', true)
                            ->whereDate('fecha_autorizacion', '<=', $inicio)
                            ->whereDate('fecha_vencimiento', '>=', $fin);
                    })
                    ->orderBy('id')
                    ->get();
            }

            if ($programado->fecha_inicio && $programado->fecha_fin
                && $candidatos->isEmpty()) {
                $problemas[] = 'No hay instructores con autorización vigente.';
            }

            if ($programado->sesiones->isEmpty()) {
                $problemas[] = 'Faltan las sesiones con sus horarios.';
            }

            $resultado['cursos'][] = [
                'curso_programado_id' => $programado->id,
                'curso' => $curso?->nombre,
                'orden' => $programado->orden,
                'fecha_inicio' => $programado->fecha_inicio?->toDateString(),
                'fecha_fin' => $programado->fecha_fin?->toDateString(),
                'duracion_horas' => $horas,
                'sesiones_registradas' => $programado->sesiones->count(),
                'instructores_autorizados' => $candidatos
                    ->map(fn ($instructor) => [
                        'id' => $instructor->id,
                        'nombre' => $instructor->nombre,
                    ])
                    ->values()
                    ->all(),
                'problemas' => $problemas,
                'estado' => empty($problemas)
                    ? 'REQUIERE_VALIDACION_FINAL'
                    : 'PENDIENTE',
            ];

            $resultado['total_cursos']++;

            if (!empty($problemas)) {
                $resultado['cursos_pendientes']++;
            }
        }

        return $resultado;
    }
}

