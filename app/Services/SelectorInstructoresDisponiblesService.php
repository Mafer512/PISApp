<?php

namespace App\Services;

use App\Models\CursoProgramado;
use DateTimeImmutable;
use InvalidArgumentException;

class SelectorInstructoresDisponiblesService
{
    public function __construct(
        private readonly SelectorInstructoresAutorizadosService $autorizaciones,
        private readonly ConsultaDisponibilidadInstructoresService $ocupaciones,
        private readonly ValidadorDisponibilidadInstructorService $validador
    ) {
    }

    /**
     * Evalúa candidatos sin asignar instructores
     * ni modificar registros.
     */
    public function evaluar(
        int $cursoId,
        int $grupoId,
        int $cursoProgramadoId,
        string $fechaInicio,
        string $fechaFin,
        array $sesionesPropuestas
    ): array {
        if ($grupoId <= 0 || $cursoProgramadoId <= 0) {
            throw new InvalidArgumentException(
                'El grupo y el curso programado deben ser válidos.'
            );
        }

        // Validar las fechas mediante el servicio existente.
        $candidatos = $this->autorizaciones->obtenerCandidatos(
            $cursoId,
            $fechaInicio,
            $fechaFin
        );

        $ocupaciones = $this->ocupaciones->obtenerOcupaciones(
            $fechaInicio,
            $fechaFin
        );

        // Si no existen sesiones propuestas, no podemos
        // comprobar todavía la disponibilidad por horario.
        if (empty($sesionesPropuestas)) {
            return [
                'curso_id' => $cursoId,
                'estado' => 'SIN_SESIONES_PROPUESTAS',
                'candidatos' => array_map(
                    function (array $candidato) {
                        $candidato['disponibilidad'] =
                            'NO_EVALUADA';

                        return $candidato;
                    },
                    $candidatos
                ),
                'aprobacion_habilitada' => false,
            ];
        }

        // Verificar que las fechas de las sesiones
        // estén dentro del rango del curso.
        foreach ($sesionesPropuestas as $sesion) {
            $fecha = $sesion['fecha'] ?? null;

            if (!is_string($fecha)) {
                throw new InvalidArgumentException(
                    'Cada sesión debe tener una fecha válida.'
                );
            }

            $fechaObjeto = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fecha
            );

            if (
                !$fechaObjeto ||
                $fechaObjeto->format('Y-m-d') !== $fecha ||
                $fecha < $fechaInicio ||
                $fecha > $fechaFin
            ) {
                throw new InvalidArgumentException(
                    'Una sesión está fuera del rango del curso.'
                );
            }
        }

        $resultados = [];

        foreach ($candidatos as $candidato) {
            $instructorId = $candidato['instructor_id'];

            $sesionesInstructor = array_map(
                function (array $sesion) use (
                    $instructorId,
                    $grupoId,
                    $cursoProgramadoId
                ) {
                    return [
                        'instructor_id' => $instructorId,
                        'grupo_id' => $grupoId,
                        'curso_programado_id' =>
                            $cursoProgramadoId,
                        'fecha' => $sesion['fecha'],
                        'hora_inicio' =>
                            $sesion['hora_inicio'],
                        'hora_fin' =>
                            $sesion['hora_fin'],
                    ];
                },
                $sesionesPropuestas
            );

            $ocupacionesInstructor = array_values(
                array_filter(
                    $ocupaciones,
                    fn (array $ocupacion) =>
                        $ocupacion['instructor_id'] === $instructorId
                        &&
                        $ocupacion['curso_programado_id']
                            !== $cursoProgramadoId
                )
            );

            $conflictos = $this->validador->detectar(
                array_merge(
                    $ocupacionesInstructor,
                    $sesionesInstructor
                )
            );

            // Protección para cursos antiguos que tienen
            // instructor pero no sesiones registradas.
            $cursosSinHorario = CursoProgramado::query()
                ->where('instructor_id', $instructorId)
                ->where('id', '<>', $cursoProgramadoId)
                ->whereDoesntHave('sesiones')
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_fin')
                ->whereNotIn(
                    'estado',
                    ['cancelado', 'cancelada']
                )
                ->whereDate(
                    'fecha_inicio',
                    '<=',
                    $fechaFin
                )
                ->whereDate(
                    'fecha_fin',
                    '>=',
                    $fechaInicio
                )
                ->get([
                    'id',
                    'grupo_id',
                    'fecha_inicio',
                    'fecha_fin',
                ]);

            $tieneConflictos =
                !empty($conflictos) ||
                $cursosSinHorario->isNotEmpty();

            $candidato['disponibilidad'] = $tieneConflictos
                ? 'CONFLICTO_DE_AGENDA'
                : 'SIN_CONFLICTOS_DETECTADOS';

            $candidato['conflictos'] = $conflictos;

            $candidato['cursos_sin_horario'] =
                $cursosSinHorario->map(
                    fn ($curso) => [
                        'curso_programado_id' => $curso->id,
                        'grupo_id' => $curso->grupo_id,
                    ]
                )->values()->all();

            $resultados[] = $candidato;
        }

        return [
            'curso_id' => $cursoId,
            'grupo_id' => $grupoId,
            'curso_programado_id' => $cursoProgramadoId,
            'estado' => 'EVALUACION_PRELIMINAR',
            'candidatos' => $resultados,
            'aprobacion_habilitada' => false,
            'advertencia' =>
                'Falta validar certificaciones, descansos, '
                . 'estados adicionales de las sesiones, '
                . 'precisión horaria y reglas institucionales.',
        ];
    }
}
