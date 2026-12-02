<?php

namespace App\Services;

use App\Models\Inscripcion;
use App\Models\ResultadoCapacitacion;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class ResultadoCapacitacionService
{
    /**
     * Registra o actualiza el resultado de capacitación
     * correspondiente a una inscripción.
     */
    public function registrar(
        Inscripcion $inscripcion,
        float $calificacion,
        ?string $observaciones = null
    ): ResultadoCapacitacion {
        /*
        |--------------------------------------------------------------------------
        | Validar calificación
        |--------------------------------------------------------------------------
        */

        if (
            $calificacion < 0
            || $calificacion > 100
        ) {
            throw new InvalidArgumentException(
                'La calificación debe estar entre 0 y 100.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Cargar relaciones necesarias
        |--------------------------------------------------------------------------
        */

        $inscripcion->load([
            'cursoProgramado.curso.tipoCurso',
        ]);

        $cursoProgramado =
            $inscripcion->cursoProgramado;

        if (!$cursoProgramado) {
            throw new InvalidArgumentException(
                'La inscripción no tiene un curso programado asociado.'
            );
        }

        $curso =
            $cursoProgramado->curso;

        if (!$curso) {
            throw new InvalidArgumentException(
                'El curso programado no tiene un curso asociado.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validar fecha de finalización
        |--------------------------------------------------------------------------
        */

        if (!$cursoProgramado->fecha_fin) {
            throw new InvalidArgumentException(
                'El curso programado no tiene una fecha de finalización definida.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Obtener calificación mínima
        |--------------------------------------------------------------------------
        */

        if ($curso->calificacion_minima === null) {
            throw new InvalidArgumentException(
                'El curso no tiene configurada una calificación mínima de acreditación.'
            );
        }

        $calificacionMinima =
            (float) $curso->calificacion_minima;

        if (
            $calificacionMinima < 0
            || $calificacionMinima > 100
        ) {
            throw new InvalidArgumentException(
                'La calificación mínima configurada para el curso no es válida.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Determinar vigencia aplicable
        |--------------------------------------------------------------------------
        */

        $vigenciaMeses =
            $curso->vigencia_meses
            ?? $curso
                ->tipoCurso
                ?->vigencia_predeterminada_meses;

        /*
        |--------------------------------------------------------------------------
        | Validar vigencia
        |--------------------------------------------------------------------------
        */

        if (
            $vigenciaMeses !== null
            && (int) $vigenciaMeses <= 0
        ) {
            throw new InvalidArgumentException(
                'La vigencia configurada para el curso debe ser mayor a 0 meses o quedar sin definir para indicar que no tiene vencimiento.'
            );
        }

        if ($vigenciaMeses !== null) {
            $vigenciaMeses =
                (int) $vigenciaMeses;
        }

        /*
        |--------------------------------------------------------------------------
        | Determinar acreditación
        |--------------------------------------------------------------------------
        */

        $acreditado =
            $calificacion
            >= $calificacionMinima;

        /*
        |--------------------------------------------------------------------------
        | Fechas
        |--------------------------------------------------------------------------
        */

        $fechaAcreditacion = null;
        $fechaVencimiento = null;

        if ($acreditado) {
            $fechaBase =
                Carbon::parse(
                    $cursoProgramado->fecha_fin
                )->startOfDay();

            $fechaAcreditacion =
                $fechaBase->toDateString();

            if ($vigenciaMeses !== null) {
                $fechaVencimiento =
                    $fechaBase
                        ->copy()
                        ->addMonthsNoOverflow(
                            $vigenciaMeses
                        )
                        ->toDateString();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Normalizar observaciones
        |--------------------------------------------------------------------------
        */

        if ($observaciones !== null) {
            $observaciones =
                trim($observaciones);

            if ($observaciones === '') {
                $observaciones = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Guardar resultado
        |--------------------------------------------------------------------------
        */

        return ResultadoCapacitacion::updateOrCreate(
            [
                'inscripcion_id' =>
                    $inscripcion->id,
            ],
            [
                'calificacion_final' =>
                    $calificacion,

                'acreditado' =>
                    $acreditado,

                'fecha_acreditacion' =>
                    $fechaAcreditacion,

                'fecha_vencimiento' =>
                    $fechaVencimiento,

                'calificacion_minima_aplicada' =>
                    $calificacionMinima,

                'vigencia_meses_aplicada' =>
                    $vigenciaMeses,

                'fecha_captura' =>
                    now(),

                'observaciones' =>
                    $observaciones,
            ]
        );
    }
}