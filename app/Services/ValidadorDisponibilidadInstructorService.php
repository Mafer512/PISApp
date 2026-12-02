<?php

namespace App\Services;

use DateTimeImmutable;
use InvalidArgumentException;

class ValidadorDisponibilidadInstructorService
{
    /**
     * Detecta conflictos entre cursos programados.
     *
     * Regla:
     * Un instructor no puede impartir dos cursos
     * programados diferentes el mismo día,
     * aunque los horarios no se empalmen.
     *
     * No consulta ni modifica la base de datos.
     */
    public function detectar(array $asignaciones): array
    {
        $normalizadas = [];

        foreach ($asignaciones as $indice => $asignacion) {
            $instructorId = $asignacion['instructor_id'] ?? null;
            $grupoId = $asignacion['grupo_id'] ?? null;
            $cursoId = $asignacion['curso_programado_id'] ?? null;
            $fecha = $asignacion['fecha'] ?? null;
            $inicio = $asignacion['hora_inicio'] ?? null;
            $fin = $asignacion['hora_fin'] ?? null;

            if (
                !is_int($instructorId) ||
                $instructorId <= 0 ||
                !is_int($grupoId) ||
                $grupoId <= 0 ||
                !is_int($cursoId) ||
                $cursoId <= 0 ||
                !is_string($fecha) ||
                !is_string($inicio) ||
                !is_string($fin)
            ) {
                throw new InvalidArgumentException(
                    "Asignación incompleta en posición {$indice}."
                );
            }

            $fechaValida = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fecha
            );

            if (
                !$fechaValida ||
                $fechaValida->format('Y-m-d') !== $fecha
            ) {
                throw new InvalidArgumentException(
                    "Fecha inválida en posición {$indice}."
                );
            }

            $inicioMinutos = $this->aMinutos($inicio);
            $finMinutos = $this->aMinutos($fin);

            if ($finMinutos <= $inicioMinutos) {
                throw new InvalidArgumentException(
                    "Horario inválido en posición {$indice}."
                );
            }

            $normalizadas[] = [
                'instructor_id' => $instructorId,
                'grupo_id' => $grupoId,
                'curso_programado_id' => $cursoId,
                'fecha' => $fecha,
                'inicio' => $inicioMinutos,
                'fin' => $finMinutos,
                'hora_inicio' => $inicio,
                'hora_fin' => $fin,
            ];
        }

        $conflictos = [];
        $total = count($normalizadas);

        for ($i = 0; $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                $a = $normalizadas[$i];
                $b = $normalizadas[$j];

                // Solo comparar al mismo instructor.
                if (
                    $a['instructor_id'] !== $b['instructor_id']
                ) {
                    continue;
                }

                // Solo comparar la misma fecha.
                if ($a['fecha'] !== $b['fecha']) {
                    continue;
                }

                // Permitir varias sesiones del mismo
                // curso programado.
                if (
                    $a['curso_programado_id'] ===
                    $b['curso_programado_id']
                ) {
                    continue;
                }

                // Dos cursos diferentes el mismo día
                // siempre representan un conflicto.
                $conflictos[] = [
                    'instructor_id' => $a['instructor_id'],
                    'fecha' => $a['fecha'],
                    'grupo_a' => $a['grupo_id'],
                    'grupo_b' => $b['grupo_id'],
                    'curso_a' => $a['curso_programado_id'],
                    'curso_b' => $b['curso_programado_id'],
                    'horario_a' =>
                        $a['hora_inicio'] . '-' . $a['hora_fin'],
                    'horario_b' =>
                        $b['hora_inicio'] . '-' . $b['hora_fin'],
                ];
            }
        }

        return $conflictos;
    }

    private function aMinutos(string $hora): int
    {
        if (!preg_match(
            '/^([01]\d|2[0-3]):[0-5]\d$/',
            $hora
        )) {
            throw new InvalidArgumentException(
                'La hora debe tener formato HH:MM.'
            );
        }

        [$horas, $minutos] = array_map(
            'intval',
            explode(':', $hora)
        );

        return $horas * 60 + $minutos;
    }
}
