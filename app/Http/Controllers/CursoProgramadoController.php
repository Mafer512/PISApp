<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Instructor;
use App\Models\SesionCurso;
use App\Services\AsignadorAutomaticoInstructorService;
use App\Services\ElegibilidadInstructorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CursoProgramadoController extends Controller
{
    /**
     * Guardar sesiones de un curso programado.
     */
    public function guardarHorario(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): RedirectResponse {
        $this->validarCursoDelGrupo($grupo, $cursoProgramado);
        $this->validarGrupoProgramado($grupo);

        if (!$cursoProgramado->fecha_inicio || !$cursoProgramado->fecha_fin) {
            throw ValidationException::withMessages([
                'sesiones' => 'Primero debes registrar las fechas del curso.',
            ]);
        }

        $datos = $request->validate([
            'sesiones' => ['required', 'array', 'min:1'],
            'sesiones.*.fecha' => ['required', 'date_format:Y-m-d'],
            'sesiones.*.hora_inicio' => ['required', 'date_format:H:i'],
            'sesiones.*.hora_fin' => ['required', 'date_format:H:i'],
        ]);

        $duracionOficial = $this->duracionEnMinutos(
            $grupo,
            $cursoProgramado
        );

        $fechasEsperadas = $this->fechasDelCurso($cursoProgramado);

        $fechasRecibidas = [];
        $sesionesValidadas = [];
        $totalMinutos = 0;

        foreach ($datos['sesiones'] as $indice => $sesion) {
            $fecha = $sesion['fecha'];

            if (!in_array($fecha, $fechasEsperadas, true)) {
                throw ValidationException::withMessages([
                    "sesiones.{$indice}.fecha" =>
                        'La fecha no pertenece a los días hábiles del curso.',
                ]);
            }

            if (in_array($fecha, $fechasRecibidas, true)) {
                throw ValidationException::withMessages([
                    "sesiones.{$indice}.fecha" =>
                        'Ya registraste una sesión para este día.',
                ]);
            }

            $fechasRecibidas[] = $fecha;

            $inicio = $this->horaAMinutos($sesion['hora_inicio']);
            $fin = $this->horaAMinutos($sesion['hora_fin']);

            if ($fin <= $inicio) {
                throw ValidationException::withMessages([
                    "sesiones.{$indice}.hora_fin" =>
                        'La hora de término debe ser posterior al inicio.',
                ]);
            }

            $minutos = $fin - $inicio;
            $totalMinutos += $minutos;

            $sesionesValidadas[] = [
                'fecha' => $fecha,
                'hora_inicio' => $sesion['hora_inicio'],
                'hora_fin' => $sesion['hora_fin'],
                'duracion_minutos' => $minutos,
            ];
        }

        sort($fechasEsperadas);
        sort($fechasRecibidas);

        if ($fechasEsperadas !== $fechasRecibidas) {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'Debes registrar una sesión para cada día hábil del curso.',
            ]);
        }

        if ($totalMinutos !== $duracionOficial) {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'La duración capturada es de '
                    . $this->formatearDuracion($totalMinutos)
                    . ', pero el curso requiere '
                    . $this->formatearDuracion($duracionOficial)
                    . '. Revisa los horarios antes de guardar.',
            ]);
        }

        /*
         * Evitar empalmes con otros cursos del grupo.
         */
        foreach ($sesionesValidadas as $sesion) {
            $conflictoGrupo = DB::table('sesiones_curso as sc')
                ->join(
                    'cursos_programados as cp',
                    'cp.id',
                    '=',
                    'sc.curso_programado_id'
                )
                ->where('cp.grupo_id', $grupo->id)
                ->where('cp.id', '<>', $cursoProgramado->id)
                ->whereDate('sc.fecha', $sesion['fecha'])
                ->where('sc.hora_inicio', '<', $sesion['hora_fin'])
                ->where('sc.hora_fin', '>', $sesion['hora_inicio'])
                ->whereNotIn(
                    'sc.estado',
                    ['cancelada', 'cancelado']
                )
                ->exists();

            if ($conflictoGrupo) {
                throw ValidationException::withMessages([
                    'sesiones' =>
                        'Existe un empalme con otro curso del mismo grupo '
                        . 'el día ' . $sesion['fecha'] . '.',
                ]);
            }
        }

        /*
         * Guardar sesiones y retirar cualquier asignación
         * anterior para validar nuevamente al instructor.
         */
        DB::transaction(function () use (
            $grupo,
            $cursoProgramado,
            $sesionesValidadas
        ) {
            $cursoProgramado->sesiones()->delete();

            foreach ($sesionesValidadas as $sesion) {
                SesionCurso::create([
                    'curso_programado_id' => $cursoProgramado->id,
                    'instructor_id' => null,
                    'fecha' => $sesion['fecha'],
                    'hora_inicio' => $sesion['hora_inicio'],
                    'hora_fin' => $sesion['hora_fin'],
                    'lugar' =>
                        $cursoProgramado->lugar ?: $grupo->lugar,
                    'estado' => 'programada',
                    'observaciones' => null,
                ]);
            }

            $cursoProgramado->update([
                'instructor_id' => null,
            ]);
        });

        
        /*
         * ASIGNACIÓN AUTOMÁTICA DE INSTRUCTOR
         *
         * Este proceso se ejecuta después de guardar
         * correctamente las sesiones del curso.
         *
         * No selecciona instructores por ID fijo.
         * No aprueba habilitaciones automáticamente.
         * No modifica documentos oficiales.
         *
         * Si no existe un instructor elegible,
         * el horario permanece guardado.
         */

        $aeropuerto = strtoupper(trim(
            (string) ($grupo->lugar ?: $cursoProgramado->lugar)
        ));

        $resultado = app(
            AsignadorAutomaticoInstructorService::class
        )->asignar(
            (int) $cursoProgramado->id,
            $aeropuerto
        );

        $mensaje = 'Horario guardado correctamente. Duración: '
            . $this->formatearDuracion($totalMinutos)
            . '. ';

        if ($resultado['asignado'] ?? false) {

            /*
             * El servicio asignó automáticamente
             * un instructor elegible y disponible.
             */
            $instructorAsignado = Instructor::query()
                ->find($resultado['instructor_id'] ?? null);

            $nombreInstructor = $instructorAsignado?->nombre
                ?? 'Instructor ID '
                    . ($resultado['instructor_id'] ?? 'desconocido');

            $mensaje .= 'Instructor asignado automáticamente: '
                . $nombreInstructor
                . '.';

        } else {

            /*
             * No se encontró un instructor elegible
             * o no fue posible completar la asignación.
             *
             * No se eliminan las sesiones guardadas.
             */
            $estadoAsignacion = $resultado['estado']
                ?? 'NO_DETERMINADO';

            $mensaje .= 'El horario quedó registrado, '
                . 'pero todavía no se asignó un instructor. '
                . 'Motivo: '
                . $estadoAsignacion
                . '.';
        }

        return redirect()
            ->route('grupos.instructores', $grupo)
            ->with('success', $mensaje);

    }

    /**
     * Asignar un instructor autorizado y disponible.
     *
     * Se conserva la regla existente:
     * un instructor no puede impartir dos cursos
     * diferentes durante una misma fecha.
     */
    public function asignarInstructor(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): RedirectResponse {
        $this->validarCursoDelGrupo($grupo, $cursoProgramado);
        $this->validarGrupoProgramado($grupo);

        $datos = $request->validate([
            'instructor_id' => [
                'required',
                'integer',
                'exists:instructores,id',
            ],
        ]);

        if (!$cursoProgramado->fecha_inicio || !$cursoProgramado->fecha_fin) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'Primero debes establecer las fechas del curso.',
            ]);
        }

        $cursoProgramado->load('sesiones');

        if ($cursoProgramado->sesiones->isEmpty()) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'Primero debes guardar el horario del curso.',
            ]);
        }

        /*
         * Comprobar la duración oficial del curso.
         */
        $duracionOficial = $this->duracionEnMinutos(
            $grupo,
            $cursoProgramado
        );

        $totalMinutos = 0;

        foreach ($cursoProgramado->sesiones as $sesion) {
            if (!$sesion->hora_inicio || !$sesion->hora_fin) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'Hay sesiones sin horario completo.',
                ]);
            }

            $inicio = $this->horaAMinutos(
                (string) $sesion->hora_inicio
            );

            $fin = $this->horaAMinutos(
                (string) $sesion->hora_fin
            );

            if ($fin <= $inicio) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'Existe una sesión con horario inválido.',
                ]);
            }

            $totalMinutos += $fin - $inicio;
        }

        if ($totalMinutos !== $duracionOficial) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'Las sesiones no cumplen con la duración '
                    . 'establecida para este curso.',
            ]);
        }

        /*
         * Comprobar que el instructor esté activo.
         */
        $instructor = Instructor::query()
            ->where('id', $datos['instructor_id'])
            ->where('activo', true)
            ->first();

        if (!$instructor) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'El instructor seleccionado no está activo.',
            ]);
        }

        /*
         * Utilizar el servicio general de elegibilidad.
         *
         * Valida:
         * - Relación activa instructor/curso.
         * - Certificaciones AVSEC vigentes.
         * - Autorizaciones documentales verificadas.
         * - Habilitaciones administrativas aprobadas.
         */
        $aeropuerto = strtoupper(trim(
            (string) ($grupo->lugar ?: $cursoProgramado->lugar)
        ));

        $elegibilidad = app(
            ElegibilidadInstructorService::class
        );

        $evaluacion = $elegibilidad->evaluar(
            $cursoProgramado,
            (int) $instructor->id,
            $aeropuerto
        );

        if (!$evaluacion['elegible']) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'El instructor no cumple los requisitos de '
                    . 'habilitación para este curso y aeropuerto. '
                    . 'Motivo: ' . $evaluacion['estado'] . '.',
            ]);
        }

        /*
         * Bloquear la fila del instructor para reducir
         * conflictos entre asignaciones simultáneas.
         */
        DB::transaction(function () use (
            $cursoProgramado,
            $instructor,
            $aeropuerto,
            $elegibilidad
        ) {
            $instructorBloqueado = Instructor::query()
                ->whereKey($instructor->id)
                ->lockForUpdate()
                ->first();

            if (
                !$instructorBloqueado ||
                !$instructorBloqueado->activo
            ) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'El instructor seleccionado ya no está activo.',
                ]);
            }

            /*
             * Revalidar elegibilidad antes de guardar.
             */
            $evaluacionActual = $elegibilidad->evaluar(
                $cursoProgramado,
                (int) $instructor->id,
                $aeropuerto
            );

            if (!$evaluacionActual['elegible']) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'La habilitación del instructor ya no es válida. '
                        . 'Motivo: ' . $evaluacionActual['estado'] . '.',
                ]);
            }

            /*
             * Buscar conflictos con otros cursos.
             */
            foreach ($cursoProgramado->sesiones as $sesion) {
                $fecha = Carbon::parse(
                    $sesion->fecha
                )->toDateString();

                $conflictoSesion = DB::table('sesiones_curso as sc')
                    ->join(
                        'cursos_programados as cp',
                        'cp.id',
                        '=',
                        'sc.curso_programado_id'
                    )
                    ->where('sc.instructor_id', $instructor->id)
                    ->where(
                        'sc.curso_programado_id',
                        '<>',
                        $cursoProgramado->id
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

                $conflictoCurso = CursoProgramado::query()
                    ->where('instructor_id', $instructor->id)
                    ->where(
                        'id',
                        '<>',
                        $cursoProgramado->id
                    )
                    ->whereNotIn(
                        'estado',
                        ['cancelada', 'cancelado']
                    )
                    ->whereHas(
                        'sesiones',
                        function ($query) use ($fecha) {
                            $query
                                ->whereDate('fecha', $fecha)
                                ->whereNotIn(
                                    'estado',
                                    ['cancelada', 'cancelado']
                                );
                        }
                    )
                    ->exists();

                if ($conflictoSesion || $conflictoCurso) {
                    throw ValidationException::withMessages([
                        'instructor_id' =>
                            'El instructor ya tiene otro curso '
                            . 'asignado el día '
                            . Carbon::parse($fecha)->format('d/m/Y')
                            . '. No puede impartir dos cursos '
                            . 'diferentes el mismo día.',
                    ]);
                }
            }

            /*
             * Protección adicional para cursos
             * asignados sin sesiones detalladas.
             */
            $conflictoSinHorario = CursoProgramado::query()
                ->where('instructor_id', $instructor->id)
                ->where('id', '<>', $cursoProgramado->id)
                ->whereDoesntHave('sesiones')
                ->whereNotNull('fecha_inicio')
                ->whereNotNull('fecha_fin')
                ->whereNotIn(
                    'estado',
                    ['cancelado', 'cancelada']
                )
                ->whereDate(
                    'fecha_inicio',
                    '<=',
                    Carbon::parse(
                        $cursoProgramado->fecha_fin
                    )->toDateString()
                )
                ->whereDate(
                    'fecha_fin',
                    '>=',
                    Carbon::parse(
                        $cursoProgramado->fecha_inicio
                    )->toDateString()
                )
                ->exists();

            if ($conflictoSinHorario) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'El instructor tiene otro curso sin '
                        . 'horario detallado durante estas fechas.',
                ]);
            }

            /*
             * Guardar el instructor en el curso
             * y en todas sus sesiones.
             */
            $cursoProgramado->update([
                'instructor_id' => $instructor->id,
            ]);

            $cursoProgramado->sesiones()->update([
                'instructor_id' => $instructor->id,
            ]);
        }, 3);

        return redirect()
            ->route('grupos.instructores', $grupo)
            ->with(
                'success',
                'Instructor asignado correctamente.'
            );
    }

    /**
     * NUEVO MÉTODO.
     *
     * Registrar una habilitación administrativa interna
     * confirmada por un administrador activo.
     *
     * La habilitación cubre únicamente el periodo
     * del curso programado.
     *
     * No modifica el estado de documentos AFAC/AIFA.
     */
    public function aprobarHabilitacionInstructor(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): RedirectResponse {
        $this->validarCursoDelGrupo($grupo, $cursoProgramado);
        $this->validarGrupoProgramado($grupo);

        /*
         * Solo administradores activos.
         * Además, la institución debe haberles otorgado
         * facultades para confirmar estas habilitaciones.
         */
        abort_unless(
            auth()->check()
                && auth()->user()->rol === 'administrador'
                && (bool) auth()->user()->activo,
            403,
            'No tienes permisos para registrar habilitaciones.'
        );

        $datos = $request->validate([
            'instructor_id' => [
                'required',
                'integer',
                'exists:instructores,id',
            ],
            'confirmacion' => [
                'required',
                'accepted',
            ],
        ]);

        $instructorId = (int) $datos['instructor_id'];

        /*
         * Validar estado del curso.
         */
        if ($cursoProgramado->estado !== 'programado') {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'Solo puedes registrar habilitaciones '
                    . 'para cursos programados.',
            ]);
        }

        if (
            !$cursoProgramado->fecha_inicio
            || !$cursoProgramado->fecha_fin
        ) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'El curso necesita fechas de inicio y fin.',
            ]);
        }

        $inicio = Carbon::parse(
            $cursoProgramado->fecha_inicio
        )->toDateString();

        $fin = Carbon::parse(
            $cursoProgramado->fecha_fin
        )->toDateString();

        if ($fin < $inicio) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'El periodo del curso no es válido.',
            ]);
        }

        $aeropuerto = strtoupper(trim(
            (string) ($grupo->lugar ?: $cursoProgramado->lugar)
        ));

        if ($aeropuerto === '') {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'No está definido el aeropuerto '
                    . 'para esta programación.',
            ]);
        }

        /*
         * Verificar instructor activo.
         */
        $instructor = Instructor::query()
            ->whereKey($instructorId)
            ->where('activo', true)
            ->first();

        if (!$instructor) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'El instructor no está activo.',
            ]);
        }

        /*
         * Reutilizar el servicio central en vez
         * de duplicar reglas de certificación AVSEC.
         *
         * SIN_HABILITACION_VIGENTE indica que
         * las comprobaciones previas se superaron,
         * pero aún no existe habilitación aceptada.
         */
        $servicio = app(
            ElegibilidadInstructorService::class
        );

        $evaluacion = $servicio->evaluar(
            $cursoProgramado,
            $instructorId,
            $aeropuerto
        );

        if ($evaluacion['elegible']) {
            return redirect()
                ->route('grupos.instructores', $grupo)
                ->with(
                    'success',
                    'El instructor ya cumple los requisitos '
                    . 'de elegibilidad para este curso.'
                );
        }

        if (
            ($evaluacion['estado'] ?? '')
            !== 'SIN_HABILITACION_VIGENTE'
        ) {
            throw ValidationException::withMessages([
                'instructor_id' =>
                    'No es posible habilitar al instructor '
                    . 'porque tiene otro requisito pendiente. '
                    . 'Motivo: '
                    . ($evaluacion['estado'] ?? 'NO_DETERMINADO')
                    . '.',
            ]);
        }

        /*
         * Registrar confirmación interna.
         *
         * La fecha de aprobación es la fecha real
         * de esta confirmación administrativa.
         *
         * Las fechas de inicio y fin delimitan
         * exclusivamente este curso programado.
         */
        DB::transaction(function () use (
            $instructorId,
            $cursoProgramado,
            $aeropuerto,
            $inicio,
            $fin,
            $servicio
        ) {
            /*
             * Bloquear al instructor para serializar
             * confirmaciones sobre el mismo registro.
             */
            $instructorBloqueado = Instructor::query()
                ->whereKey($instructorId)
                ->lockForUpdate()
                ->first();

            if (
                !$instructorBloqueado
                || !$instructorBloqueado->activo
            ) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'El instructor ya no está activo.',
                ]);
            }

            /*
             * Revalidar todos los requisitos previos
             * dentro de la transacción.
             */
            $actual = $servicio->evaluar(
                $cursoProgramado,
                $instructorId,
                $aeropuerto
            );

            if ($actual['elegible']) {
                return;
            }

            if (
                ($actual['estado'] ?? '')
                !== 'SIN_HABILITACION_VIGENTE'
            ) {
                throw ValidationException::withMessages([
                    'instructor_id' =>
                        'Cambió la elegibilidad del instructor. '
                        . 'Motivo: '
                        . ($actual['estado'] ?? 'NO_DETERMINADO')
                        . '.',
                ]);
            }

            /*
             * Comprobar habilitaciones existentes
             * antes de crear una nueva.
             */
            $consulta = DB::table(
                'habilitaciones_instructor'
            )
                ->where('instructor_id', $instructorId)
                ->where(
                    'curso_id',
                    (int) $cursoProgramado->curso_id
                )
                ->where('aeropuerto', $aeropuerto)
                ->where(
                    'tipo_habilitacion',
                    'ADMINISTRATIVA_INTERNA'
                );

            $existente = (clone $consulta)
                ->lockForUpdate()
                ->first();

            $datosHabilitacion = [
                'fecha_inicio' => $inicio,
                'fecha_vencimiento' => $fin,
                'estado' => 'APROBADA',
                'tipo_habilitacion' =>
                    'ADMINISTRATIVA_INTERNA',
                'aprobado_por' => auth()->id(),
                'fecha_aprobacion' => now(),
                'observaciones' =>
                    'Confirmación administrativa realizada '
                    . 'en PISApp para el periodo del curso. '
                    . 'No modifica ni verifica documentos '
                    . 'oficiales AFAC/AIFA.',
                'updated_at' => now(),
            ];

            if ($existente) {
                /*
                 * No sobrescribir una aprobación
                 * previa, aunque no cubra este periodo.
                 * Se debe revisar individualmente.
                 */
                if ($existente->estado === 'APROBADA') {
                    throw ValidationException::withMessages([
                        'instructor_id' =>
                            'Ya existe una habilitación interna '
                            . 'aprobada para este instructor, '
                            . 'curso y aeropuerto, pero no cubre '
                            . 'el periodo solicitado. '
                            . 'Debe revisarse antes de continuar.',
                    ]);
                }

                /*
                 * Actualizar la habilitación pendiente
                 * mediante una nueva confirmación explícita.
                 */
                DB::table('habilitaciones_instructor')
                    ->where('id', $existente->id)
                    ->update($datosHabilitacion);

                return;
            }

            /*
             * Crear nueva habilitación interna.
             */
            DB::table('habilitaciones_instructor')
                ->insert(array_merge(
                    [
                        'instructor_id' => $instructorId,
                        'curso_id' =>
                            (int) $cursoProgramado->curso_id,
                        'aeropuerto' => $aeropuerto,
                        'created_at' => now(),
                    ],
                    $datosHabilitacion
                ));
        }, 3);

        return redirect()
            ->route('grupos.instructores', $grupo)
            ->with(
                'success',
                'Habilitación administrativa registrada. '
                . 'Ahora puedes comprobar la disponibilidad '
                . 'del instructor para asignarlo.'
            );
    }

    /**
     * Duración oficial por modalidad y curso.
     */
    private function duracionEnMinutos(
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): int {
        $modalidad = (int) $grupo->modalidad_capacitacion_id;
        $curso = (int) $cursoProgramado->curso_id;

        $minutos = config(
            "duraciones_capacitacion.modalidades.{$modalidad}.{$curso}"
        );

        if (!is_numeric($minutos) || (int) $minutos <= 0) {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'Este curso todavía no tiene una duración '
                    . 'confirmada para su modalidad.',
            ]);
        }

        return (int) $minutos;
    }

    /**
     * Obtener los días hábiles del curso.
     */
    private function fechasDelCurso(
        CursoProgramado $cursoProgramado
    ): array {
        $inicio = Carbon::parse(
            $cursoProgramado->fecha_inicio
        )->startOfDay();

        $fin = Carbon::parse(
            $cursoProgramado->fecha_fin
        )->startOfDay();

        if ($inicio->gt($fin)) {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'La fecha final es anterior a la inicial.',
            ]);
        }

        if ($inicio->diffInDays($fin) > 365) {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'El periodo del curso es demasiado extenso.',
            ]);
        }

        $fechas = [];

        while ($inicio->lte($fin)) {
            if ($inicio->isWeekday()) {
                $fechas[] = $inicio->toDateString();
            }

            $inicio->addDay();
        }

        if (empty($fechas)) {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'El curso no tiene días hábiles disponibles.',
            ]);
        }

        return $fechas;
    }

    /**
     * Convertir HH:MM a minutos.
     */
    private function horaAMinutos(string $hora): int
    {
        $partes = explode(':', $hora);

        return ((int) $partes[0] * 60)
            + (int) $partes[1];
    }

    /**
     * Formatear duración.
     */
    private function formatearDuracion(int $minutos): string
    {
        return sprintf(
            '%02d:%02d horas',
            intdiv($minutos, 60),
            $minutos % 60
        );
    }

    /**
     * Validar pertenencia del curso al grupo.
     */
    private function validarCursoDelGrupo(
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): void {
        abort_unless(
            (int) $cursoProgramado->grupo_id
                === (int) $grupo->id,
            404
        );
    }

    /**
     * Permitir modificaciones solo en grupos programados.
     */
    private function validarGrupoProgramado(
        Grupo $grupo
    ): void {
        if ($grupo->estado !== 'programado') {
            throw ValidationException::withMessages([
                'sesiones' =>
                    'Solo se pueden modificar grupos programados.',
            ]);
        }
    }
}
