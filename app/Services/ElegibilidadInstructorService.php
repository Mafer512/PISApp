<?php

namespace App\Services;

use App\Models\CursoProgramado;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class ElegibilidadInstructorService
{
    /**
     * Evalúa la elegibilidad documental y administrativa
     * de cualquier instructor para un curso programado.
     *
     * No realiza asignaciones ni modifica registros.
     *
     * La disponibilidad y los conflictos de horarios
     * se validan al efectuar una asignación.
     */
    public function evaluar(
        CursoProgramado $cursoProgramado,
        int $instructorId,
        string $aeropuerto
    ): array {
        $aeropuerto = strtoupper(trim($aeropuerto));

        if ($instructorId <= 0 || $aeropuerto === '') {
            return $this->rechazo('PARAMETROS_INVALIDOS');
        }

        if (
            !$cursoProgramado->fecha_inicio ||
            !$cursoProgramado->fecha_fin
        ) {
            return $this->rechazo('CURSO_SIN_FECHAS');
        }

        try {
            $inicio = Carbon::parse(
                $cursoProgramado->fecha_inicio
            )->toDateString();

            $fin = Carbon::parse(
                $cursoProgramado->fecha_fin
            )->toDateString();
        } catch (Throwable $exception) {
            return $this->rechazo('FECHAS_INVALIDAS');
        }

        if ($fin < $inicio) {
            return $this->rechazo('FECHAS_INVALIDAS');
        }

        $cursoId = (int) $cursoProgramado->curso_id;

        if ($cursoId <= 0) {
            return $this->rechazo('CURSO_INVALIDO');
        }

        /*
         * 1. Instructor registrado y activo.
         */
        $instructorActivo = DB::table('instructores')
            ->where('id', $instructorId)
            ->where('activo', 1)
            ->exists();

        if (!$instructorActivo) {
            return $this->rechazo('INSTRUCTOR_INACTIVO');
        }

        /*
         * 2. Vinculación activa con el curso.
         */
        $relacionCurso = DB::table('instructor_curso')
            ->where('instructor_id', $instructorId)
            ->where('curso_id', $cursoId)
            ->where('activo', 1)
            ->first();

        if (!$relacionCurso) {
            return $this->rechazo('CURSO_NO_HABILITADO');
        }

        /*
         * 3. Restricciones de vigencia por curso.
         *
         * Una fecha informada debe respetarse.
         * Las fechas NULL no constituyen por sí
         * mismas una autorización válida.
         *
         * La autorización se comprobará después.
         */
        if (
            $relacionCurso->fecha_autorizacion !== null &&
            substr(
                (string) $relacionCurso->fecha_autorizacion,
                0,
                10
            ) > $inicio
        ) {
            return $this->rechazo(
                'AUTORIZACION_CURSO_NO_VIGENTE'
            );
        }

        if (
            $relacionCurso->fecha_vencimiento !== null &&
            substr(
                (string) $relacionCurso->fecha_vencimiento,
                0,
                10
            ) < $fin
        ) {
            return $this->rechazo(
                'AUTORIZACION_CURSO_VENCIDA'
            );
        }

        /*
         * 4. Clasificación AVSEC activa del curso.
         *
         * Si el curso admite varios niveles, basta
         * con que el instructor cumpla íntegramente
         * los requisitos de uno de ellos.
         */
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
            ->select('n.id', 'n.codigo')
            ->orderBy('n.id')
            ->get();

        if ($niveles->isEmpty()) {
            return $this->rechazo(
                'CURSO_SIN_CLASIFICACION_AVSEC'
            );
        }

        $tieneCertificacionCompatible = false;

        foreach ($niveles as $nivel) {
            /*
             * 5. Certificación válida durante todo
             * el periodo de impartición.
             */
            $certificacionVigente = DB::table(
                'certificaciones_instructor'
            )
                ->where('instructor_id', $instructorId)
                ->where('nivel_avsec', $nivel->codigo)
                ->where('activo', 1)
                ->whereNotNull('fecha_inicio_vigencia')
                ->whereNotNull('fecha_vencimiento')
                ->whereDate(
                    'fecha_inicio_vigencia',
                    '<=',
                    $inicio
                )
                ->whereDate(
                    'fecha_vencimiento',
                    '>=',
                    $fin
                )
                ->exists();

            if (!$certificacionVigente) {
                continue;
            }

            $tieneCertificacionCompatible = true;

            /*
             * 6A. Autorización oficial verificada.
             *
             * Se conserva el tipo documental
             * reconocido por el asignador original.
             *
             * Una solicitud pendiente NO se considera
             * una autorización oficial verificada.
             */
            $documentoVerificado = DB::table(
                'autorizaciones_aeroportuarias_instructor'
            )
                ->where('instructor_id', $instructorId)
                ->where('nivel_avsec_id', $nivel->id)
                ->where('aeropuerto', $aeropuerto)
                ->where('estado', 'VERIFICADA')
                ->where(
                    'tipo_documento',
                    'AUTORIZACION_AFAC_COMPARTIDA'
                )
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_vencimiento')
                ->whereDate(
                    'fecha_inicio',
                    '<=',
                    $inicio
                )
                ->whereDate(
                    'fecha_vencimiento',
                    '>=',
                    $fin
                )
                ->exists();

            if ($documentoVerificado) {
                return $this->aceptado(
                    (string) $nivel->codigo,
                    'DOCUMENTAL_VERIFICADA',
                    true
                );
            }

            /*
             * 6B. Habilitación administrativa interna.
             *
             * Es independiente de la verificación
             * de documentos oficiales.
             *
             * Debe existir una aprobación real,
             * registrada con responsable y vigencia.
             */
            $habilitacionInterna = DB::table(
                'habilitaciones_instructor'
            )
                ->where('instructor_id', $instructorId)
                ->where('curso_id', $cursoId)
                ->where('aeropuerto', $aeropuerto)
                ->where('estado', 'APROBADA')
                ->where(
                    'tipo_habilitacion',
                    'ADMINISTRATIVA_INTERNA'
                )
                ->whereNotNull('aprobado_por')
                ->whereNotNull('fecha_aprobacion')
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_vencimiento')
                ->whereDate(
                    'fecha_inicio',
                    '<=',
                    $inicio
                )
                ->whereDate(
                    'fecha_vencimiento',
                    '>=',
                    $fin
                )
                ->exists();

            if ($habilitacionInterna) {
                return $this->aceptado(
                    (string) $nivel->codigo,
                    'ADMINISTRATIVA_INTERNA',
                    false
                );
            }
        }

        /*
         * 7. Motivo de rechazo.
         */
        if (!$tieneCertificacionCompatible) {
            return $this->rechazo(
                'SIN_CERTIFICACION_AVSEC_VIGENTE'
            );
        }

        return $this->rechazo(
            'SIN_HABILITACION_VIGENTE'
        );
    }

    /**
     * Obtener candidatos habilitados para
     * un curso y aeropuerto.
     *
     * No garantiza disponibilidad de horario.
     */
    public function candidatos(
        CursoProgramado $cursoProgramado,
        string $aeropuerto
    ): array {
        $aeropuerto = strtoupper(trim($aeropuerto));

        if (
            $aeropuerto === '' ||
            !$cursoProgramado->fecha_inicio ||
            !$cursoProgramado->fecha_fin
        ) {
            return [];
        }

        $ids = DB::table('instructor_curso as ic')
            ->join(
                'instructores as i',
                'i.id',
                '=',
                'ic.instructor_id'
            )
            ->where(
                'ic.curso_id',
                (int) $cursoProgramado->curso_id
            )
            ->where('ic.activo', 1)
            ->where('i.activo', 1)
            ->select('i.id')
            ->distinct()
            ->orderBy('i.id')
            ->pluck('i.id');

        $candidatos = [];

        foreach ($ids as $id) {
            $resultado = $this->evaluar(
                $cursoProgramado,
                (int) $id,
                $aeropuerto
            );

            if (!$resultado['elegible']) {
                continue;
            }

            $candidatos[] = [
                'instructor_id' => (int) $id,
                'nivel_avsec' =>
                    $resultado['nivel_avsec'],
                'fuente_habilitacion' =>
                    $resultado['fuente_habilitacion'],
                'documentos_verificados' =>
                    $resultado['documentos_verificados'],
            ];
        }

        return $candidatos;
    }

    /**
     * Resultado positivo.
     */
    private function aceptado(
        string $nivel,
        string $fuente,
        bool $documentosVerificados
    ): array {
        return [
            'elegible' => true,
            'estado' => 'ELEGIBLE',
            'nivel_avsec' => $nivel,
            'fuente_habilitacion' => $fuente,
            'documentos_verificados' =>
                $documentosVerificados,
        ];
    }

    /**
     * Resultado negativo uniforme.
     */
    private function rechazo(string $estado): array
    {
        return [
            'elegible' => false,
            'estado' => $estado,
            'nivel_avsec' => null,
            'fuente_habilitacion' => null,
            'documentos_verificados' => false,
        ];
    }
}
