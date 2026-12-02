<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ValidadorNivelAvsecService
{
    /**
     * Comprueba la compatibilidad entre los niveles
     * AVSEC de un curso y las certificaciones de un
     * instructor.
     *
     * Solo lectura. No realiza asignaciones.
     */
    public function evaluar(
        int $instructorId,
        int $cursoId,
        string $fechaInicio,
        string $fechaFin
    ): array {
        if ($instructorId <= 0 || $cursoId <= 0) {
            throw new InvalidArgumentException(
                'El instructor y el curso deben tener IDs válidos.'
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

        $instructor = DB::table('instructores')
            ->where('id', $instructorId)
            ->first(['id', 'nombre_externo', 'activo']);

        $curso = DB::table('cursos')
            ->where('id', $cursoId)
            ->first(['id', 'codigo', 'nombre', 'activo']);

        if (!$instructor || !$curso) {
            return [
                'estado' => 'REGISTRO_NO_ENCONTRADO',
                'elegible_por_nivel' => false,
                'instructor_id' => $instructorId,
                'curso_id' => $cursoId,
            ];
        }

        if (
            (int) $instructor->activo !== 1 ||
            (int) $curso->activo !== 1
        ) {
            return [
                'estado' => 'REGISTRO_INACTIVO',
                'elegible_por_nivel' => false,
                'instructor_id' => $instructorId,
                'curso_id' => $cursoId,
            ];
        }

        // Niveles aprobados y activos para este curso.
        $niveles = DB::table('curso_nivel_avsec as cn')
            ->join(
                'niveles_avsec as n',
                'n.id',
                '=',
                'cn.nivel_avsec_id'
            )
            ->where('cn.curso_id', $cursoId)
            ->where('cn.activo', 1)
            ->where('n.activo', 1)
            ->select('n.codigo', 'n.nombre', 'n.numeral')
            ->distinct()
            ->get();

        // Un curso sin niveles aprobados no puede
        // habilitar automáticamente a un instructor.
        if ($niveles->isEmpty()) {
            return [
                'estado' => 'PENDIENTE_CLASIFICACION',
                'elegible_por_nivel' => false,
                'instructor_id' => $instructorId,
                'curso_id' => $cursoId,
                'niveles_requeridos' => [],
                'niveles_coincidentes' => [],
            ];
        }

        $codigos = $niveles
            ->pluck('codigo')
            ->all();

        // La certificación debe haber sido emitida
        // a más tardar al iniciar el curso y debe
        // permanecer vigente hasta su finalización.
        $certificaciones = DB::table(
            'certificaciones_instructor'
        )
            ->where('instructor_id', $instructorId)
            ->where('activo', 1)
            ->whereIn('nivel_avsec', $codigos)
            ->where(function ($consulta) use ($fechaInicio) {
                $consulta
                    ->whereNull('fecha_emision')
                    ->orWhereDate(
                        'fecha_emision',
                        '<=',
                        $fechaInicio
                    );
            })
            ->whereDate(
                'fecha_vencimiento',
                '>=',
                $fechaFin
            )
            ->get([
                'id',
                'numero_certificacion',
                'nivel_avsec',
                'fecha_emision',
                'fecha_vencimiento',
            ]);

        if ($certificaciones->isEmpty()) {
            return [
                'estado' => 'SIN_CERTIFICACION_COMPATIBLE',
                'elegible_por_nivel' => false,
                'instructor_id' => $instructorId,
                'curso_id' => $cursoId,
                'niveles_requeridos' => $codigos,
                'niveles_coincidentes' => [],
            ];
        }

        return [
            'estado' => 'NIVEL_COMPATIBLE',
            'elegible_por_nivel' => true,
            'instructor_id' => $instructorId,
            'curso_id' => $cursoId,
            'niveles_requeridos' => $codigos,
            'niveles_coincidentes' => $certificaciones
                ->pluck('nivel_avsec')
                ->unique()
                ->values()
                ->all(),
            'certificaciones' => $certificaciones
                ->map(fn ($certificacion) => [
                    'id' => (int) $certificacion->id,
                    'nivel_avsec' =>
                        $certificacion->nivel_avsec,
                    'numero_certificacion' =>
                        $certificacion->numero_certificacion,
                    'fecha_vencimiento' =>
                        $certificacion->fecha_vencimiento,
                ])
                ->all(),
            'asignacion_autorizada' => false,
        ];
    }
}
