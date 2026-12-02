<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SelectorInstructoresAutorizadosService
{
    /**
     * Busca instructores activos cuya autorización
     * cubra todas las fechas del curso.
     *
     * Solo lectura. No realiza asignaciones.
     */
    public function obtenerCandidatos(
        int $cursoId,
        string $fechaInicio,
        string $fechaFin
    ): array {
        if ($cursoId <= 0) {
            throw new InvalidArgumentException(
                'El curso debe tener un ID válido.'
            );
        }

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

        return DB::table('instructores as i')
            ->join(
                'instructor_curso as ic',
                'ic.instructor_id',
                '=',
                'i.id'
            )
            ->where('i.activo', 1)
            ->where('ic.activo', 1)
            ->where('ic.curso_id', $cursoId)
            ->whereDate(
                'ic.fecha_autorizacion',
                '<=',
                $fechaInicio
            )
            ->whereDate(
                'ic.fecha_vencimiento',
                '>=',
                $fechaFin
            )
            ->select(
                'i.id as instructor_id',
                'i.nombre_externo',
                'ic.curso_id',
                'ic.fecha_autorizacion',
                'ic.fecha_vencimiento'
            )
            ->distinct()
            ->orderBy('i.id')
            ->get()
            ->map(fn ($instructor) => [
                'instructor_id' =>
                    (int) $instructor->instructor_id,
                'nombre_externo' =>
                    $instructor->nombre_externo,
                'curso_id' =>
                    (int) $instructor->curso_id,
                'fecha_autorizacion' =>
                    (string) $instructor->fecha_autorizacion,
                'fecha_vencimiento' =>
                    (string) $instructor->fecha_vencimiento,
                'disponibilidad' => 'NO_EVALUADA',
            ])
            ->all();
    }
}
