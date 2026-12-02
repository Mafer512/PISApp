<?php

namespace App\Services;

class AuditorPropuestaHorariosService
{
    public function __construct(
        private readonly GeneradorHorariosPropuestosService $generador,
        private readonly ValidadorEmpalmesService $validador,
        private readonly ?ValidadorDisponibilidadInstructorService
            $validadorInstructores = null
    ) {
    }

    /**
     * Analiza una propuesta sin modificar la base de datos.
     *
     * Las asignaciones de instructores se reciben como datos.
     * Todavía no se consultan automáticamente desde MySQL.
     */
    public function analizar(
        int $grupoId,
        ?string $horaInicio = null,
        ?string $horaFin = null,
        array $asignacionesPropuestas = [],
        array $asignacionesExistentes = []
    ): array {
        $propuesta = $this->generador->generar(
            $grupoId,
            $horaInicio,
            $horaFin
        );

        $sesiones = [];

        foreach ($propuesta['cursos'] as $curso) {
            foreach (
                $curso['sesiones_propuestas'] ?? []
                as $sesion
            ) {
                $sesiones[] = [
                    'curso_programado_id' =>
                        $curso['curso_programado_id'],
                    'fecha' => $sesion['fecha'],
                    'hora_inicio' => $sesion['hora_inicio'],
                    'hora_fin' => $sesion['hora_fin'],
                ];
            }
        }

        // Auditoría de horarios de los cursos del grupo.
        $empalmes = $this->validador->detectar($sesiones);

        $cursosPendientes = collect(
            $propuesta['cursos']
        )->filter(
            fn (array $curso) =>
                $curso['estado'] !== 'PROPUESTA_GENERADA'
        )->count();

        $propuesta['auditoria'] = [
            'total_cursos' => count($propuesta['cursos']),
            'cursos_pendientes' => $cursosPendientes,
            'sesiones_propuestas' => count($sesiones),
            'empalmes_detectados' => count($empalmes),
            'detalle_empalmes' => $empalmes,
            'estado' => (
                $cursosPendientes === 0 &&
                count($empalmes) === 0
            )
                ? 'SIN_CONFLICTOS_DE_GRUPO_DETECTADOS'
                : 'REQUIERE_REVISION',
        ];

        // Auditoría de disponibilidad de instructores.
        $hayDatosInstructores =
            !empty($asignacionesPropuestas) ||
            !empty($asignacionesExistentes);

        if ($hayDatosInstructores) {
            $validadorInstructores =
                $this->validadorInstructores
                ?? new ValidadorDisponibilidadInstructorService();

            $conflictosInstructores =
                $validadorInstructores->detectar(
                    array_merge(
                        $asignacionesExistentes,
                        $asignacionesPropuestas
                    )
                );

            $estadoInstructores =
                count($conflictosInstructores) > 0
                    ? 'CONFLICTOS_DETECTADOS'
                    : 'SIN_CONFLICTOS_EN_DATOS_PROPORCIONADOS';
        } else {
            $conflictosInstructores = [];
            $estadoInstructores = 'NO_EVALUADO';
        }

        $propuesta['auditoria_instructores'] = [
            'estado' => $estadoInstructores,
            'asignaciones_existentes' =>
                count($asignacionesExistentes),
            'asignaciones_propuestas' =>
                count($asignacionesPropuestas),
            'conflictos_detectados' =>
                count($conflictosInstructores),
            'detalle_conflictos' => $conflictosInstructores,
        ];

        // La aprobación sigue bloqueada.
        // Falta validar certificaciones, disponibilidad
        // completa, feriados y reglas institucionales.
        $propuesta['aprobacion_habilitada'] = false;

        return $propuesta;
    }
}
