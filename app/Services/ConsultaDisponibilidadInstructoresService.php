<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use DateTimeImmutable;

class ConsultaDisponibilidadInstructoresService
{
    /**
     * Obtiene las sesiones programadas de los instructores.
     * No modifica registros de MySQL.
     */
    public function obtenerOcupaciones(
        string $fechaInicio,
        string $fechaFin,
        ?int $instructorId = null
    ): array {
        $inicio = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $fechaInicio
        );

        $fin = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $fechaFin
        );

        if (
            !$inicio ||
            !$fin ||
            $inicio->format('Y-m-d') !== $fechaInicio ||
            $fin->format('Y-m-d') !== $fechaFin ||
            $fin < $inicio
        ) {
            throw new InvalidArgumentException(
                'El rango de fechas es inválido.'
            );
        }

        if ($instructorId !== null && $instructorId <= 0) {
            throw new InvalidArgumentException(
                'El instructor debe tener un ID válido.'
            );
        }

        $consulta = DB::table('sesiones_curso as s')
            ->join(
                'cursos_programados as cp',
                's.curso_programado_id',
                '=',
                'cp.id'
            )
            ->where('s.estado', 'programada')
            ->whereNotNull('s.instructor_id')
            ->whereBetween('s.fecha', [
                $fechaInicio,
                $fechaFin
            ])
            ->select(
                's.id as sesion_id',
                'cp.grupo_id',
                's.curso_programado_id',
                's.instructor_id',
                's.fecha',
                's.hora_inicio',
                's.hora_fin'
            )
            ->orderBy('s.fecha')
            ->orderBy('s.hora_inicio');

        if ($instructorId !== null) {
            $consulta->where(
                's.instructor_id',
                $instructorId
            );
        }

        return $consulta->get()
            ->map(function ($sesion) {
                return [
                    'sesion_id' => (int) $sesion->sesion_id,
                    'grupo_id' => (int) $sesion->grupo_id,
                    'curso_programado_id' =>
                        (int) $sesion->curso_programado_id,
                    'instructor_id' =>
                        (int) $sesion->instructor_id,
                    'fecha' => (string) $sesion->fecha,
                    'hora_inicio' => substr(
                        (string) $sesion->hora_inicio,
                        0,
                        5
                    ),
                    'hora_fin' => substr(
                        (string) $sesion->hora_fin,
                        0,
                        5
                    ),
                ];
            })
            ->all();
    }
}
