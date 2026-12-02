<?php

namespace App\Services;

use InvalidArgumentException;

class CalculadoraSesionesService
{
    /**
     * Distribuye una duración entre fechas proporcionadas.
     * No consulta ni modifica la base de datos.
     */
    public function distribuir(
        int $minutosTotales,
        array $fechas,
        string $horaInicio,
        string $horaFin
    ): array {
        $cantidadDias = count($fechas);

        if ($cantidadDias === 0) {
            throw new InvalidArgumentException(
                'Debe existir al menos una fecha.'
            );
        }

        if ($minutosTotales <= 0 || $minutosTotales % 15 !== 0) {
            throw new InvalidArgumentException(
                'La duración debe ser positiva y múltiplo de 15 minutos.'
            );
        }

        $inicio = $this->convertirMinutos($horaInicio);
        $fin = $this->convertirMinutos($horaFin);

        if ($fin <= $inicio) {
            throw new InvalidArgumentException(
                'La hora final debe ser posterior a la inicial.'
            );
        }

        $bloques = intdiv($minutosTotales, 15);

        if ($bloques < $cantidadDias) {
            throw new InvalidArgumentException(
                'No alcanza para programar una sesión por día.'
            );
        }

        $base = intdiv($bloques, $cantidadDias);
        $resto = $bloques % $cantidadDias;
        $sesiones = [];

        foreach (array_values($fechas) as $indice => $fecha) {
            $duracion = (
                $base + ($indice < $resto ? 1 : 0)
            ) * 15;

            if ($inicio + $duracion > $fin) {
                throw new InvalidArgumentException(
                    'La duración no cabe dentro de la jornada.'
                );
            }

            $sesiones[] = [
                'fecha' => $fecha,
                'hora_inicio' => $this->convertirHora($inicio),
                'hora_fin' => $this->convertirHora(
                    $inicio + $duracion
                ),
                'duracion_minutos' => $duracion,
            ];
        }

        return $sesiones;
    }

    private function convertirMinutos(string $hora): int
    {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
            throw new InvalidArgumentException(
                'El horario debe tener formato HH:MM.'
            );
        }

        [$horas, $minutos] = array_map(
            'intval',
            explode(':', $hora)
        );

        return $horas * 60 + $minutos;
    }

    private function convertirHora(int $minutos): string
    {
        return sprintf(
            '%02d:%02d',
            intdiv($minutos, 60),
            $minutos % 60
        );
    }
}
