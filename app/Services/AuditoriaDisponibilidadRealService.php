<?php

namespace App\Services;

class AuditoriaDisponibilidadRealService
{
    public function __construct(
        private readonly ConsultaDisponibilidadInstructoresService $consulta,
        private readonly ValidadorDisponibilidadInstructorService $validador
    ) {
    }

    /**
     * Compara asignaciones propuestas con ocupaciones reales.
     *
     * No modifica la base de datos.
     */
    public function analizar(
        string $fechaInicio,
        string $fechaFin,
        array $asignacionesPropuestas
    ): array {
        // Consultar automáticamente las sesiones registradas.
        $ocupacionesReales = $this->consulta
            ->obtenerOcupaciones(
                $fechaInicio,
                $fechaFin
            );

        // Combinar ocupaciones y propuestas.
        $asignaciones = array_merge(
            $ocupacionesReales,
            $asignacionesPropuestas
        );

        // Detectar conflictos entre instructores.
        $conflictos = $this->validador->detectar(
            $asignaciones
        );

        return [
            'estado' => count($conflictos) > 0
                ? 'CONFLICTOS_DETECTADOS'
                : 'SIN_CONFLICTOS_EN_DATOS_EVALUADOS',

            'ocupaciones_reales' =>
                count($ocupacionesReales),

            'asignaciones_propuestas' =>
                count($asignacionesPropuestas),

            'conflictos_detectados' =>
                count($conflictos),

            'detalle_conflictos' => $conflictos,

            'aprobacion_habilitada' => false,
        ];
    }
}
