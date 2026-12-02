<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use InvalidArgumentException;

class ValidadorEmpalmesService
{
    /**
     * Detecta empalmes entre sesiones de un mismo grupo.
     *
     * No consulta ni modifica la base de datos.
     *
     * Cada sesión debe contener:
     * - curso_programado_id
     * - fecha (YYYY-MM-DD)
     * - hora_inicio (HH:MM)
     * - hora_fin (HH:MM)
     */
    public function detectar(array $sesiones): array
    {
        $normalizadas = [];

        foreach ($sesiones as $indice => $sesion) {
            $cursoId = $sesion['curso_programado_id'] ?? null;
            $fecha = $sesion['fecha'] ?? null;
            $inicio = $sesion['hora_inicio'] ?? null;
            $fin = $sesion['hora_fin'] ?? null;

            if (
                !is_numeric($cursoId) ||
                (int) $cursoId <= 0 ||
                !is_string($fecha) ||
                !is_string($inicio) ||
                !is_string($fin)
            ) {
                throw new InvalidArgumentException(
                    "Datos incompletos en sesión {$indice}."
                );
            }

            $fechaValida = Carbon::createFromFormat(
                '!Y-m-d',
                $fecha
            );

            if (
                !$fechaValida ||
                $fechaValida->format('Y-m-d') !== $fecha
            ) {
                throw new InvalidArgumentException(
                    "Fecha inválida en sesión {$indice}."
                );
            }

            $inicioMinutos = $this->aMinutos($inicio);
            $finMinutos = $this->aMinutos($fin);

            if ($finMinutos <= $inicioMinutos) {
                throw new InvalidArgumentException(
                    "Horario inválido en sesión {$indice}."
                );
            }

            $normalizadas[] = [
                'curso_programado_id' => (int) $cursoId,
                'fecha' => $fecha,
                'inicio' => $inicioMinutos,
                'fin' => $finMinutos,
                'hora_inicio' => $inicio,
                'hora_fin' => $fin,
            ];
        }

        $empalmes = [];
        $total = count($normalizadas);

        for ($i = 0; $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                $a = $normalizadas[$i];
                $b = $normalizadas[$j];

                if ($a['fecha'] !== $b['fecha']) {
                    continue;
                }

                if (
                    $a['curso_programado_id'] ===
                    $b['curso_programado_id']
                ) {
                    continue;
                }

                $seEmpalman =
                    $a['inicio'] < $b['fin'] &&
                    $a['fin'] > $b['inicio'];

                if ($seEmpalman) {
                    $empalmes[] = [
                        'fecha' => $a['fecha'],
                        'curso_a' => $a['curso_programado_id'],
                        'curso_b' => $b['curso_programado_id'],
                        'horario_a' =>
                            $a['hora_inicio'] . '-' . $a['hora_fin'],
                        'horario_b' =>
                            $b['hora_inicio'] . '-' . $b['hora_fin'],
                    ];
                }
            }
        }

        return $empalmes;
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
