<?php

namespace App\Services;

use App\Models\CursoProgramado;

class BorradorIntegralPlanificacionService
{
    public function __construct(
        private readonly AuditorPropuestaHorariosService $auditor,
        private readonly SelectorInstructoresDisponiblesService $selector
    ) {
    }

    /**
     * Construye un borrador integral de solo lectura.
     * No crea sesiones ni asigna instructores.
     */
    public function generar(
        int $grupoId,
        ?string $horaInicio = null,
        ?string $horaFin = null
    ): array {
        $propuesta = $this->auditor->analizar(
            $grupoId,
            $horaInicio,
            $horaFin
        );

        $cursos = [];
        $pendientes = 0;

        foreach ($propuesta['cursos'] as $curso) {
            $programado = CursoProgramado::find(
                $curso['curso_programado_id']
            );

            $resultado = [
                'curso_programado_id' =>
                    $curso['curso_programado_id'],
                'curso' => $curso['curso'],
                'estado' => $curso['estado'],
                'duracion_horas' =>
                    $curso['duracion_horas'] ?? null,
                'sesiones_propuestas' =>
                    $curso['sesiones_propuestas'] ?? [],
                'problemas' => $curso['problemas'] ?? [],
                'instructores' => [],
            ];

            if (!$programado) {
                $resultado['estado'] = 'PENDIENTE';
                $resultado['problemas'][] =
                    'No se encontró el curso programado.';
            } elseif (
                $curso['estado'] === 'PROPUESTA_GENERADA' &&
                !empty($curso['sesiones_propuestas'])
            ) {
                $evaluacion = $this->selector->evaluar(
                    (int) $programado->curso_id,
                    $grupoId,
                    (int) $programado->id,
                    $programado->fecha_inicio->toDateString(),
                    $programado->fecha_fin->toDateString(),
                    $curso['sesiones_propuestas']
                );

                $resultado['instructores'] =
                    $evaluacion['candidatos'] ?? [];

                $resultado['estado_instructores'] =
                    $evaluacion['estado'];
            } else {
                $resultado['estado_instructores'] =
                    'NO_EVALUADOS';
            }

            if ($resultado['estado'] !== 'PROPUESTA_GENERADA') {
                $pendientes++;
            }

            $cursos[] = $resultado;
        }

        return [
            'grupo_id' => $grupoId,
            'tipo' => 'BORRADOR_INTEGRAL',
            'estado' => 'REQUIERE_REVISION',
            'total_cursos' => count($cursos),
            'cursos_pendientes' => $pendientes,
            'cursos' => $cursos,
            'auditoria' => $propuesta['auditoria'] ?? [],
            'aprobacion_habilitada' => false,
            'advertencias' => [
                'No se realizaron cambios en MySQL.',
                'Las duraciones faltantes deben completarse.',
                'Falta validar certificaciones y descansos.',
                'Falta comprobar conflictos entre propuestas.',
                'La aprobación todavía no está habilitada.',
            ],
        ];
    }
}
