<?php

namespace App\Services;

use App\Models\CursoProgramado;
use Illuminate\Support\Facades\DB;
use Throwable;

class AsignadorAutomaticoInstructorService
{
    /**
     * Buscar y asignar automáticamente un instructor elegible.
     *
     * No reemplaza asignaciones existentes.
     * No aprueba habilitaciones.
     * No contiene excepciones por instructor.
     *
     * Actualiza el curso y todas sus sesiones dentro
     * de una misma transacción.
     */
    public function asignar(
        int $cursoProgramadoId,
        string $aeropuerto
    ): array {
        $aeropuerto = strtoupper(trim($aeropuerto));

        if ($cursoProgramadoId <= 0 || $aeropuerto === '') {
            return $this->rechazo('PARAMETROS_INVALIDOS');
        }

        try {
            return DB::transaction(function () use (
                $cursoProgramadoId,
                $aeropuerto
            ) {
                /*
                 * 1. Bloquear el curso.
                 */
                $curso = CursoProgramado::query()
                    ->whereKey($cursoProgramadoId)
                    ->lockForUpdate()
                    ->first();

                if (!$curso) {
                    return $this->rechazo(
                        'CURSO_PROGRAMADO_NO_ENCONTRADO'
                    );
                }

                if ($curso->instructor_id !== null) {
                    return $this->rechazo(
                        'CURSO_YA_TIENE_INSTRUCTOR'
                    );
                }

                if ($curso->estado !== 'programado') {
                    return $this->rechazo(
                        'CURSO_NO_PROGRAMADO'
                    );
                }

                /*
                 * 2. Comprobar que el grupo continúa programado.
                 */
                $grupo = DB::table('grupos')
                    ->where('id', $curso->grupo_id)
                    ->first(['id', 'estado']);

                if (!$grupo || $grupo->estado !== 'programado') {
                    return $this->rechazo(
                        'GRUPO_NO_PROGRAMADO'
                    );
                }

                /*
                 * 3. Validar las fechas del curso.
                 */
                $inicio = substr(
                    (string) $curso->fecha_inicio,
                    0,
                    10
                );

                $fin = substr(
                    (string) $curso->fecha_fin,
                    0,
                    10
                );

                if (
                    !$this->fechaValida($inicio)
                    || !$this->fechaValida($fin)
                    || $fin < $inicio
                ) {
                    return $this->rechazo(
                        'FECHAS_CURSO_INVALIDAS'
                    );
                }

                /*
                 * 4. Consultar y bloquear las sesiones.
                 */
                $sesiones = DB::table('sesiones_curso')
                    ->where(
                        'curso_programado_id',
                        $cursoProgramadoId
                    )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($sesiones->isEmpty()) {
                    return $this->rechazo(
                        'CURSO_SIN_SESIONES'
                    );
                }

                /*
                 * 5. Validar las sesiones programadas.
                 *
                 * Una sesión debe:
                 * - Tener fecha válida.
                 * - Estar dentro del periodo del curso.
                 * - Tener inicio anterior al fin.
                 * - Estar programada.
                 * - No tener instructor asignado.
                 *
                 * Se rechazan fechas duplicadas.
                 */
                $fechasSesiones = [];

                foreach ($sesiones as $sesion) {
                    $fecha = substr(
                        (string) $sesion->fecha,
                        0,
                        10
                    );

                    $horaInicio = (string) $sesion->hora_inicio;
                    $horaFin = (string) $sesion->hora_fin;

                    if (
                        $sesion->instructor_id !== null
                        || $sesion->estado !== 'programada'
                        || !$this->fechaValida($fecha)
                        || $fecha < $inicio
                        || $fecha > $fin
                        || !$this->horaValida($horaInicio)
                        || !$this->horaValida($horaFin)
                    ) {
                        return $this->rechazo(
                            'SESIONES_NO_APTAS'
                        );
                    }

                    if (
                        strtotime($horaFin)
                        <= strtotime($horaInicio)
                    ) {
                        return $this->rechazo(
                            'SESIONES_NO_APTAS'
                        );
                    }

                    if (isset($fechasSesiones[$fecha])) {
                        return $this->rechazo(
                            'SESIONES_FECHA_DUPLICADA'
                        );
                    }

                    $fechasSesiones[$fecha] = true;
                }

                /*
                 * 6. Consultar candidatos mediante
                 * el servicio general de elegibilidad.
                 *
                 * No se selecciona directamente a Carlos,
                 * José, Mario ni a ningún ID particular.
                 */
                $elegibilidad = app(
                    ElegibilidadInstructorService::class
                );

                $candidatos = $elegibilidad->candidatos(
                    $curso,
                    $aeropuerto
                );

                if (empty($candidatos)) {
                    return $this->rechazo(
                        'SIN_INSTRUCTOR_ELEGIBLE'
                    );
                }

                /*
                 * 7. Recorrer candidatos elegibles.
                 *
                 * El servicio de elegibilidad devuelve
                 * candidatos ordenados por ID.
                 */
                foreach ($candidatos as $candidato) {
                    $instructorId = (int) (
                        $candidato['instructor_id'] ?? 0
                    );

                    if ($instructorId <= 0) {
                        continue;
                    }

                    /*
                     * Bloquear el instructor para reducir
                     * asignaciones simultáneas.
                     */
                    $instructor = DB::table('instructores')
                        ->where('id', $instructorId)
                        ->lockForUpdate()
                        ->first(['id', 'activo']);

                    if (
                        !$instructor
                        || !(bool) $instructor->activo
                    ) {
                        continue;
                    }

                    /*
                     * 8. Revalidar su elegibilidad.
                     *
                     * Una habilitación interna aprobada
                     * o un documento oficial verificado
                     * debe existir previamente.
                     */
                    $evaluacion = $elegibilidad->evaluar(
                        $curso,
                        $instructorId,
                        $aeropuerto
                    );

                    if (
                        !($evaluacion['elegible'] ?? false)
                    ) {
                        continue;
                    }

                    /*
                     * 9. Evitar conflictos de fechas.
                     */
                    if ($this->tieneConflicto(
                        $instructorId,
                        $cursoProgramadoId,
                        array_keys($fechasSesiones),
                        $inicio,
                        $fin
                    )) {
                        continue;
                    }

                    /*
                     * 10. Reservar el curso.
                     *
                     * whereNull impide sobrescribir
                     * una asignación existente.
                     */
                    $actualizados = DB::table(
                        'cursos_programados'
                    )
                        ->where('id', $cursoProgramadoId)
                        ->whereNull('instructor_id')
                        ->where('estado', 'programado')
                        ->update([
                            'instructor_id' => $instructorId,
                            'updated_at' => now(),
                        ]);

                    if ($actualizados !== 1) {
                        throw new \RuntimeException(
                            'No se pudo reservar el curso.'
                        );
                    }

                    /*
                     * 11. Asignar las sesiones.
                     */
                    $sesionesActualizadas = DB::table(
                        'sesiones_curso'
                    )
                        ->where(
                            'curso_programado_id',
                            $cursoProgramadoId
                        )
                        ->whereNull('instructor_id')
                        ->where('estado', 'programada')
                        ->update([
                            'instructor_id' => $instructorId,
                            'updated_at' => now(),
                        ]);

                    /*
                     * Todas las sesiones deben actualizarse.
                     *
                     * Si hay un error, la transacción revierte
                     * tanto el curso como las sesiones.
                     */
                    if (
                        $sesionesActualizadas
                        !== $sesiones->count()
                    ) {
                        throw new \RuntimeException(
                            'No se pudieron actualizar '
                            . 'todas las sesiones.'
                        );
                    }

                    /*
                     * 12. Resultado exitoso.
                     */
                    return [
                        'estado' => 'ASIGNADO',
                        'asignado' => true,
                        'curso_programado_id' =>
                            $cursoProgramadoId,
                        'instructor_id' => $instructorId,
                        'nivel_avsec' =>
                            $evaluacion['nivel_avsec'],
                        'fuente_habilitacion' =>
                            $evaluacion['fuente_habilitacion'],
                        'documentos_verificados' =>
                            $evaluacion['documentos_verificados'],
                        'sesiones_actualizadas' =>
                            $sesionesActualizadas,
                    ];
                }

                return $this->rechazo(
                    'SIN_INSTRUCTOR_ELEGIBLE'
                );
            }, 3);

        } catch (Throwable $exception) {
            report($exception);

            return $this->rechazo(
                'ERROR_EN_ASIGNACION'
            );
        }
    }

    /**
     * Comprobar conflictos de disponibilidad.
     *
     * Regla vigente:
     * ningún instructor puede impartir cursos
     * diferentes durante la misma fecha,
     * aunque los horarios no se empalmen.
     */
    private function tieneConflicto(
        int $instructorId,
        int $cursoProgramadoId,
        array $fechasSesiones,
        string $inicio,
        string $fin
    ): bool {
        foreach ($fechasSesiones as $fecha) {
            /*
             * Conflictos mediante sesiones asignadas.
             */
            $conflictoSesion = DB::table(
                'sesiones_curso as sc'
            )
                ->join(
                    'cursos_programados as cp',
                    'cp.id',
                    '=',
                    'sc.curso_programado_id'
                )
                ->where('sc.instructor_id', $instructorId)
                ->where(
                    'sc.curso_programado_id',
                    '<>',
                    $cursoProgramadoId
                )
                ->whereDate('sc.fecha', $fecha)
                ->whereNotIn(
                    'sc.estado',
                    ['cancelada', 'cancelado']
                )
                ->whereNotIn(
                    'cp.estado',
                    ['cancelada', 'cancelado']
                )
                ->exists();

            if ($conflictoSesion) {
                return true;
            }

            /*
             * Conflictos mediante cursos asignados.
             *
             * Esto protege contra sesiones cuyo
             * instructor_id no esté sincronizado.
             */
            $conflictoCurso = DB::table(
                'cursos_programados as cp'
            )
                ->join(
                    'sesiones_curso as sc',
                    'sc.curso_programado_id',
                    '=',
                    'cp.id'
                )
                ->where('cp.instructor_id', $instructorId)
                ->where('cp.id', '<>', $cursoProgramadoId)
                ->whereNotIn(
                    'cp.estado',
                    ['cancelada', 'cancelado']
                )
                ->whereNotIn(
                    'sc.estado',
                    ['cancelada', 'cancelado']
                )
                ->whereDate('sc.fecha', $fecha)
                ->exists();

            if ($conflictoCurso) {
                return true;
            }
        }

        /*
         * Cursos asignados sin sesiones.
         */
        return DB::table('cursos_programados as cp')
            ->where('cp.instructor_id', $instructorId)
            ->where('cp.id', '<>', $cursoProgramadoId)
            ->whereNotIn(
                'cp.estado',
                ['cancelada', 'cancelado']
            )
            ->whereNotNull('cp.fecha_inicio')
            ->whereNotNull('cp.fecha_fin')
            ->whereDate(
                'cp.fecha_inicio',
                '<=',
                $fin
            )
            ->whereDate(
                'cp.fecha_fin',
                '>=',
                $inicio
            )
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('sesiones_curso as sc')
                    ->whereColumn(
                        'sc.curso_programado_id',
                        'cp.id'
                    );
            })
            ->exists();
    }

    /**
     * Validar fechas YYYY-MM-DD.
     */
    private function fechaValida(string $fecha): bool
    {
        if (
            preg_match(
                '/^\d{4}-\d{2}-\d{2}$/',
                $fecha
            ) !== 1
        ) {
            return false;
        }

        [$anio, $mes, $dia] = array_map(
            'intval',
            explode('-', $fecha)
        );

        return checkdate($mes, $dia, $anio);
    }

    /**
     * Validar horas HH:MM o HH:MM:SS.
     */
    private function horaValida(string $hora): bool
    {
        return preg_match(
            '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',
            $hora
        ) === 1;
    }

    /**
     * Resultado negativo uniforme.
     */
    private function rechazo(string $estado): array
    {
        return [
            'estado' => $estado,
            'asignado' => false,
        ];
    }
}
