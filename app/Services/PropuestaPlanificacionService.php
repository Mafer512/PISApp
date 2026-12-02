<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class PropuestaPlanificacionService
{
    public function __construct(
        private readonly DiagnosticoPlanificacionService $diagnostico
    ) {
    }

    /**
     * Genera una propuesta de revisión sin modificar datos.
     */
    public function generar(int $grupoId): array
    {
        $analisis = $this->diagnostico->analizarGrupo($grupoId);

        $cursos = $analisis['cursos'] ?? [];
        $ocupacionPorFecha = [];

        foreach ($cursos as $curso) {
            if (empty($curso['fecha_inicio'])
                || empty($curso['fecha_fin'])) {
                continue;
            }

            $fecha = Carbon::parse($curso['fecha_inicio']);
            $fin = Carbon::parse($curso['fecha_fin']);

            while ($fecha->lte($fin)) {
                if ($fecha->isWeekday()) {
                    $dia = $fecha->toDateString();

                    $ocupacionPorFecha[$dia][] = [
                        'curso_programado_id' =>
                            $curso['curso_programado_id'],
                        'curso' => $curso['curso'],
                    ];
                }

                $fecha->addDay();
            }
        }

        $coincidencias = [];

        foreach ($ocupacionPorFecha as $fecha => $programados) {
            if (count($programados) > 1) {
                $coincidencias[] = [
                    'fecha' => $fecha,
                    'cursos' => $programados,
                    'observacion' =>
                        'Existen varios cursos en esta fecha. '
                        . 'Se deben validar horarios y participantes '
                        . 'para evitar empalmes.',
                ];
            }
        }

        $pendientes = [];

        foreach ($cursos as $curso) {
            foreach ($curso['problemas'] ?? [] as $problema) {
                $pendientes[] = [
                    'curso' => $curso['curso'],
                    'motivo' => $problema,
                ];
            }
        }

        foreach ($coincidencias as $coincidencia) {
            $pendientes[] = [
                'curso' => 'Varios cursos',
                'motivo' => 'Coincidencia de fechas: '
                    . $coincidencia['fecha'],
            ];
        }

        return [
            'grupo_id' => $analisis['grupo_id'],
            'codigo' => $analisis['codigo'],
            'total_cursos' => $analisis['total_cursos'],
            'cursos' => $cursos,
            'coincidencias_fecha' => $coincidencias,
            'pendientes' => $pendientes,
            'aprobacion_habilitada' => false,
            'estado' => 'BORRADOR_EN_DIAGNOSTICO',
            'mensaje' =>
                'Propuesta de diagnóstico generada. '
                . 'Todavía no incluye horarios calculados, '
                . 'disponibilidad validada ni asignaciones definitivas. '
                . 'La aprobación permanece deshabilitada.',
        ];
    }
}
