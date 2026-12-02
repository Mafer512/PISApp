<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ValidadorAutorizacionAeroportuariaService
{
    /**
     * Verifica autorizaciones aeroportuarias
     * de un instructor para un nivel AVSEC.
     *
     * Solo lectura.
     */
    public function evaluar(
        int $instructorId,
        int $nivelAvsecId,
        string $aeropuerto,
        string $fechaInicio,
        string $fechaFin
    ): array {
        if ($instructorId <= 0 || $nivelAvsecId <= 0) {
            throw new InvalidArgumentException(
                'Los identificadores deben ser válidos.'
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

        $aeropuerto = trim($aeropuerto);

        if ($aeropuerto === '') {
            throw new InvalidArgumentException(
                'Debe indicar el aeropuerto.'
            );
        }

        $instructor = DB::table('instructores')
            ->where('id', $instructorId)
            ->first(['id', 'activo']);

        if (!$instructor || !(bool) $instructor->activo) {
            return [
                'estado' => 'INSTRUCTOR_INACTIVO_O_INEXISTENTE',
                'autorizado' => false,
            ];
        }

        $autorizacion = DB::table(
            'autorizaciones_aeroportuarias_instructor'
        )
            ->where('instructor_id', $instructorId)
            ->where('nivel_avsec_id', $nivelAvsecId)
            ->where('aeropuerto', $aeropuerto)
            ->where('estado', 'VERIFICADA')
            ->where(
                'tipo_documento',
                'AUTORIZACION_AFAC_COMPARTIDA'
            )
            ->whereNotNull('fecha_inicio')
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_inicio', '<=', $fechaInicio)
            ->whereDate(
                'fecha_vencimiento',
                '>=',
                $fechaFin
            )
            ->orderByDesc('fecha_vencimiento')
            ->first();

        if (!$autorizacion) {
            return [
                'estado' => 'SIN_AUTORIZACION_AEROPORTUARIA_VALIDA',
                'autorizado' => false,
                'instructor_id' => $instructorId,
                'nivel_avsec_id' => $nivelAvsecId,
                'aeropuerto' => $aeropuerto,
            ];
        }

        return [
            'estado' => 'AUTORIZACION_AEROPORTUARIA_VALIDA',
            'autorizado' => true,
            'instructor_id' => $instructorId,
            'nivel_avsec_id' => $nivelAvsecId,
            'aeropuerto' => $aeropuerto,
            'autorizacion_id' => $autorizacion->id,
            'numero_documento' =>
                $autorizacion->numero_documento,
            'fecha_vencimiento' =>
                $autorizacion->fecha_vencimiento,
        ];
    }
}
