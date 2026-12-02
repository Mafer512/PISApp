<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreParticipanteGrupoRequest;
use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\ModalidadCapacitacion;
use App\Models\ParticipanteGrupo;
use App\Models\Persona;
use App\Services\CapacitacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParticipanteGrupoController extends Controller
{
    /**
     * Agregar una o varias personas a un grupo.
     *
     * Además de registrar al participante dentro del grupo,
     * se generan automáticamente sus inscripciones en todos
     * los cursos programados pertenecientes al grupo.
     *
     * La modalidad de capacitación se determina por persona
     * y por curso utilizando CapacitacionService.
     */
    public function store(
        StoreParticipanteGrupoRequest $request,
        Grupo $grupo,
        CapacitacionService $capacitacionService
    ): RedirectResponse {
        $personaIds =
            collect(
                $request->validated()[
                    'personas'
                ]
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter(
                    fn (int $id) =>
                        $id > 0
                )
                ->unique()
                ->values();

        if (
            $personaIds->isEmpty()
        ) {
            throw ValidationException::withMessages([
                'personas' =>
                    'Selecciona al menos una persona.',
            ]);
        }

        DB::transaction(
            function () use (
                $grupo,
                $personaIds,
                $capacitacionService
            ) {
                /*
                |--------------------------------------------------------------------------
                | Bloquear grupo
                |--------------------------------------------------------------------------
                |
                | Evita que dos solicitudes modifiquen al mismo tiempo
                | el cupo del grupo.
                |
                */

                $grupoBloqueado =
                    Grupo::query()
                        ->whereKey(
                            $grupo->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | Estado permitido
                |--------------------------------------------------------------------------
                */

                if (
                    $grupoBloqueado->estado
                    !== 'programado'
                ) {
                    throw ValidationException::withMessages([
                        'personas' =>
                            'Solo se pueden agregar participantes a un grupo programado.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Registros previos en este mismo grupo
                |--------------------------------------------------------------------------
                |
                | Aunque una persona haya sido retirada, no creamos
                | un segundo ParticipanteGrupo porque queremos
                | conservar un historial único.
                |
                */

                $personasYaRegistradas =
                    ParticipanteGrupo::query()
                        ->where(
                            'grupo_id',
                            $grupoBloqueado->id
                        )
                        ->whereIn(
                            'persona_id',
                            $personaIds->all()
                        )
                        ->pluck(
                            'persona_id'
                        );

                if (
                    $personasYaRegistradas
                        ->isNotEmpty()
                ) {
                    throw ValidationException::withMessages([
                        'personas' =>
                            'Una o más personas seleccionadas ya están registradas en este grupo.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Cupo
                |--------------------------------------------------------------------------
                */

                $participantesActivos =
                    ParticipanteGrupo::query()
                        ->where(
                            'grupo_id',
                            $grupoBloqueado->id
                        )
                        ->where(
                            'estado',
                            'activo'
                        )
                        ->count();

                $cupoMaximo =
                    max(
                        1,
                        (int) $grupoBloqueado
                            ->cupo_maximo
                    );

                $lugaresDisponibles =
                    max(
                        0,
                        $cupoMaximo
                        - $participantesActivos
                    );

                if (
                    $personaIds->count()
                    > $lugaresDisponibles
                ) {
                    throw ValidationException::withMessages([
                        'personas' =>
                            'No hay cupo suficiente. El grupo tiene '
                            . $lugaresDisponibles
                            . ' lugar(es) disponible(s).',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Bloquear personas y obtener datos actuales
                |--------------------------------------------------------------------------
                |
                | La verificación se hace nuevamente al guardar.
                | No confiamos únicamente en lo que mostraba la interfaz.
                |
                */

                $personas =
                    Persona::query()
                        ->with([
                            'adscripcionActual.perfil',
                            'escolaridad',
                        ])
                        ->whereIn(
                            'id',
                            $personaIds->all()
                        )
                        ->where(
                            'activo',
                            true
                        )
                        ->lockForUpdate()
                        ->get()
                        ->keyBy(
                            'id'
                        );

                if (
                    $personas->count()
                    !== $personaIds->count()
                ) {
                    throw ValidationException::withMessages([
                        'personas' =>
                            'Una o más personas seleccionadas ya no están activas o disponibles.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Evitar ocupación simultánea
                |--------------------------------------------------------------------------
                |
                | Una persona no debe quedar activa simultáneamente
                | en dos grupos que todavía están programados
                | o actualmente en curso.
                |
                */

                $personaIdsOcupadas =
                    DB::table(
                        'participantes_grupo as pg'
                    )
                        ->join(
                            'grupos as g',
                            'g.id',
                            '=',
                            'pg.grupo_id'
                        )
                        ->whereIn(
                            'pg.persona_id',
                            $personaIds->all()
                        )
                        ->where(
                            'pg.estado',
                            'activo'
                        )
                        ->whereIn(
                            'g.estado',
                            [
                                'programado',
                                'en_curso',
                            ]
                        )
                        ->where(
                            'g.id',
                            '<>',
                            $grupoBloqueado->id
                        )
                        ->pluck(
                            'pg.persona_id'
                        )
                        ->map(
                            fn ($id) =>
                                (int) $id
                        )
                        ->unique()
                        ->values();

                if (
                    $personaIdsOcupadas
                        ->isNotEmpty()
                ) {
                    $nombresOcupados =
                        $personaIdsOcupadas
                            ->map(
                                function (
                                    int $personaId
                                ) use (
                                    $personas
                                ): string {
                                    $persona =
                                        $personas->get(
                                            $personaId
                                        );

                                    return $persona
                                        ?->nombre_completo
                                        ?? "Persona #{$personaId}";
                                }
                            )
                            ->implode(
                                ', '
                            );

                    throw ValidationException::withMessages([
                        'personas' =>
                            'No es posible agregar a una o más personas porque ya pertenecen a otro grupo programado o en curso: '
                            . $nombresOcupados
                            . '.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Cursos programados
                |--------------------------------------------------------------------------
                */

                $cursosProgramados =
                    CursoProgramado::query()
                        ->with([
                            'curso',
                        ])
                        ->where(
                            'grupo_id',
                            $grupoBloqueado->id
                        )
                        ->orderBy(
                            'orden'
                        )
                        ->lockForUpdate()
                        ->get();

                if (
                    $cursosProgramados
                        ->isEmpty()
                ) {
                    throw ValidationException::withMessages([
                        'personas' =>
                            'El grupo no tiene cursos programados. No es posible generar las inscripciones.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Modalidades de capacitación
                |--------------------------------------------------------------------------
                |
                | No utilizamos automáticamente la modalidad general
                | del grupo para todas las inscripciones.
                |
                | Cada curso puede requerir:
                |
                | - INICIAL
                | - RECURRENTE
                |
                | según el historial individual de la persona.
                |
                */

                $modalidades =
                    ModalidadCapacitacion::query()
                        ->where(
                            'activo',
                            true
                        )
                        ->whereIn(
                            'codigo',
                            [
                                'INICIAL',
                                'RECURRENTE',
                            ]
                        )
                        ->get()
                        ->keyBy(
                            fn (
                                ModalidadCapacitacion $modalidad
                            ) =>
                                strtoupper(
                                    trim(
                                        (string) $modalidad
                                            ->codigo
                                    )
                                )
                        );

                /*
                |--------------------------------------------------------------------------
                | Registrar personas
                |--------------------------------------------------------------------------
                */

                foreach (
                    $personaIds
                    as $personaId
                ) {
                    $persona =
                        $personas->get(
                            $personaId
                        );

                    if (!$persona) {
                        throw ValidationException::withMessages([
                            'personas' =>
                                'No fue posible localizar una de las personas seleccionadas.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Perfil actual
                    |--------------------------------------------------------------------------
                    */

                    $perfilActualId =
                        $persona
                            ->adscripcionActual
                            ?->perfil_id;

                    if (
                        !$perfilActualId
                    ) {
                        throw ValidationException::withMessages([
                            'personas' =>
                                'La persona "'
                                . $persona->nombre_completo
                                . '" no tiene un perfil actual asignado.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Recalcular capacitación
                    |--------------------------------------------------------------------------
                    |
                    | Esto se realiza justo antes de guardar.
                    |
                    | Si el historial de capacitación cambió desde que
                    | se abrió la pantalla, utilizamos el estado actual.
                    |
                    */

                    $cursosRequeridos =
                        $capacitacionService
                            ->cursosRequeridos(
                                $persona
                            )
                            ->keyBy(
                                fn (
                                    array $curso
                                ) =>
                                    (int) data_get(
                                        $curso,
                                        'curso_id',
                                        0
                                    )
                            );

                    /*
                    |--------------------------------------------------------------------------
                    | Preparar inscripciones
                    |--------------------------------------------------------------------------
                    |
                    | Primero validamos TODOS los cursos.
                    |
                    | Solo después de comprobar que la persona es compatible
                    | se crea ParticipanteGrupo.
                    |
                    */

                    $inscripcionesPreparadas =
                        $this
                            ->prepararInscripciones(
                                $persona,
                                $cursosProgramados,
                                $cursosRequeridos,
                                $modalidades
                            );

                    /*
                    |--------------------------------------------------------------------------
                    | Participante
                    |--------------------------------------------------------------------------
                    */

                    ParticipanteGrupo::create([
                        'grupo_id' =>
                            $grupoBloqueado->id,

                        'persona_id' =>
                            $persona->id,

                        'perfil_persona_id' =>
                            $perfilActualId,

                        'fecha_ingreso' =>
                            now()->toDateString(),

                        'estado' =>
                            'activo',

                        'motivo_retiro' =>
                            null,
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | Inscripciones
                    |--------------------------------------------------------------------------
                    */

                    foreach (
                        $inscripcionesPreparadas
                        as $inscripcionPreparada
                    ) {
                        Inscripcion::firstOrCreate(
                            [
                                'persona_id' =>
                                    $persona->id,

                                'curso_programado_id' =>
                                    $inscripcionPreparada[
                                        'curso_programado_id'
                                    ],
                            ],
                            [
                                'modalidad_capacitacion_id' =>
                                    $inscripcionPreparada[
                                        'modalidad_capacitacion_id'
                                    ],

                                'elegible' =>
                                    true,

                                'motivo_elegibilidad' =>
                                    $inscripcionPreparada[
                                        'motivo_elegibilidad'
                                    ],

                                'motivo_modalidad' =>
                                    $inscripcionPreparada[
                                        'motivo_modalidad'
                                    ],

                                'fecha_inscripcion' =>
                                    now(),

                                'estado' =>
                                    'inscrito',

                                'observaciones' =>
                                    null,
                            ]
                        );
                    }
                }
            }
        );

        $cantidad =
            $personaIds->count();

        return redirect()
            ->route(
                'grupos.show',
                $grupo
            )
            ->with(
                'success',
                $cantidad === 1
                    ? 'Participante agregado e inscrito correctamente. La modalidad fue calculada individualmente para cada curso.'
                    : $cantidad
                        . ' participantes agregados e inscritos correctamente. La modalidad fue calculada individualmente para cada curso.'
            );
    }


    /**
     * Preparar y validar las inscripciones
     * de una persona antes de registrarla.
     */
    private function prepararInscripciones(
        Persona $persona,
        Collection $cursosProgramados,
        Collection $cursosRequeridos,
        Collection $modalidades
    ): Collection {
        return $cursosProgramados
            ->map(
                function (
                    CursoProgramado $cursoProgramado
                ) use (
                    $persona,
                    $cursosRequeridos,
                    $modalidades
                ): array {
                    $cursoId =
                        (int) $cursoProgramado
                            ->curso_id;

                    /*
                    |--------------------------------------------------------------------------
                    | Curso compatible
                    |--------------------------------------------------------------------------
                    */

                    $cursoRequerido =
                        $cursosRequeridos->get(
                            $cursoId
                        );

                    if (
                        !is_array(
                            $cursoRequerido
                        )
                    ) {
                        $nombreCurso =
                            $cursoProgramado
                                ->curso
                                ?->nombre
                            ?? "Curso #{$cursoId}";

                        throw ValidationException::withMessages([
                            'personas' =>
                                'La persona "'
                                . $persona->nombre_completo
                                . '" no es compatible actualmente con el curso "'
                                . $nombreCurso
                                . '" del grupo.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Escolaridad
                    |--------------------------------------------------------------------------
                    */

                    $elegibleEscolaridad =
                        (bool) data_get(
                            $cursoRequerido,
                            'elegible_escolaridad',
                            false
                        );

                    if (
                        !$elegibleEscolaridad
                    ) {
                        $nombreCurso =
                            data_get(
                                $cursoRequerido,
                                'curso'
                            )
                            ?? $cursoProgramado
                                ->curso
                                ?->nombre
                            ?? "Curso #{$cursoId}";

                        throw ValidationException::withMessages([
                            'personas' =>
                                'La persona "'
                                . $persona->nombre_completo
                                . '" no cumple la escolaridad mínima requerida para el curso "'
                                . $nombreCurso
                                . '".',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Modalidad individual del curso
                    |--------------------------------------------------------------------------
                    */

                    $codigoModalidad =
                        strtoupper(
                            trim(
                                (string) data_get(
                                    $cursoRequerido,
                                    'modalidad_sugerida',
                                    ''
                                )
                            )
                        );

                    if (
                        !in_array(
                            $codigoModalidad,
                            [
                                'INICIAL',
                                'RECURRENTE',
                            ],
                            true
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'personas' =>
                                'No fue posible determinar la modalidad de capacitación para "'
                                . $persona->nombre_completo
                                . '" en uno de los cursos del grupo.',
                        ]);
                    }

                    $modalidad =
                        $modalidades->get(
                            $codigoModalidad
                        );

                    if (
                        !$modalidad
                    ) {
                        throw ValidationException::withMessages([
                            'personas' =>
                                'La modalidad de capacitación '
                                . $codigoModalidad
                                . ' no está disponible o se encuentra inactiva.',
                        ]);
                    }

                    $estadoCurso =
                        trim(
                            (string) data_get(
                                $cursoRequerido,
                                'estado',
                                ''
                            )
                        );

                    $nombreCurso =
                        (string) (
                            data_get(
                                $cursoRequerido,
                                'curso'
                            )
                            ??
                            $cursoProgramado
                                ->curso
                                ?->nombre
                            ??
                            "Curso #{$cursoId}"
                        );

                    return [
                        'curso_programado_id' =>
                            $cursoProgramado->id,

                        'modalidad_capacitacion_id' =>
                            $modalidad->id,

                        'motivo_elegibilidad' =>
                            'Participante activo, con perfil actual y escolaridad compatible con el curso.',

                        'motivo_modalidad' =>
                            'Modalidad '
                            . $codigoModalidad
                            . ' calculada automáticamente para el curso "'
                            . $nombreCurso
                            . '" según el historial vigente de la persona'
                            . (
                                $estadoCurso !== ''
                                    ? ' (estado: '
                                        . $estadoCurso
                                        . ').'
                                    : '.'
                            ),
                    ];
                }
            )
            ->values();
    }


    /**
     * Retirar un participante antes de iniciar el grupo.
     *
     * No eliminamos físicamente el registro para
     * conservar el historial.
     */
    public function retirar(
        Request $request,
        Grupo $grupo,
        ParticipanteGrupo $participante
    ): RedirectResponse {
        $datos =
            $request->validate(
                [
                    'motivo_retiro' => [
                        'required',
                        'string',
                        'min:5',
                        'max:255',
                    ],
                ],
                [
                    'motivo_retiro.required' =>
                        'Indica el motivo del retiro.',

                    'motivo_retiro.min' =>
                        'El motivo del retiro debe tener al menos 5 caracteres.',

                    'motivo_retiro.max' =>
                        'El motivo del retiro no puede superar 255 caracteres.',
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Comprobar pertenencia
        |--------------------------------------------------------------------------
        */

        if (
            (int) $participante->grupo_id
            !==
            (int) $grupo->id
        ) {
            abort(404);
        }

        /*
        |--------------------------------------------------------------------------
        | Solo grupos programados
        |--------------------------------------------------------------------------
        */

        if (
            $grupo->estado
            !== 'programado'
        ) {
            throw ValidationException::withMessages([
                'motivo_retiro' =>
                    'Solo se pueden retirar participantes antes de iniciar el grupo.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Participante activo
        |--------------------------------------------------------------------------
        */

        if (
            $participante->estado
            !== 'activo'
        ) {
            throw ValidationException::withMessages([
                'motivo_retiro' =>
                    'Este participante ya no se encuentra activo en el grupo.',
            ]);
        }

        DB::transaction(
            function () use (
                $grupo,
                $participante,
                $datos
            ) {
                /*
                |--------------------------------------------------------------------------
                | Bloquear grupo
                |--------------------------------------------------------------------------
                */

                Grupo::query()
                    ->whereKey(
                        $grupo->id
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | Bloquear participante
                |--------------------------------------------------------------------------
                */

                $participanteBloqueado =
                    ParticipanteGrupo::query()
                        ->whereKey(
                            $participante->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                if (
                    $participanteBloqueado
                        ->estado
                    !== 'activo'
                ) {
                    throw ValidationException::withMessages([
                        'motivo_retiro' =>
                            'Este participante ya no se encuentra activo en el grupo.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Conservar historial del participante
                |--------------------------------------------------------------------------
                */

                $participanteBloqueado->update([
                    'estado' =>
                        'retirado',

                    'motivo_retiro' =>
                        trim(
                            $datos[
                                'motivo_retiro'
                            ]
                        ),
                ]);

                /*
                |--------------------------------------------------------------------------
                | Cursos del grupo
                |--------------------------------------------------------------------------
                */

                $cursoProgramadoIds =
                    CursoProgramado::query()
                        ->where(
                            'grupo_id',
                            $grupo->id
                        )
                        ->pluck(
                            'id'
                        );

                /*
                |--------------------------------------------------------------------------
                | Cancelar inscripciones pendientes
                |--------------------------------------------------------------------------
                |
                | No eliminamos registros.
                |
                | Un resultado ya capturado tampoco se modifica.
                |
                */

                Inscripcion::query()
                    ->where(
                        'persona_id',
                        $participanteBloqueado
                            ->persona_id
                    )
                    ->whereIn(
                        'curso_programado_id',
                        $cursoProgramadoIds
                            ->all()
                    )
                    ->where(
                        'estado',
                        'inscrito'
                    )
                    ->update([
                        'estado' =>
                            'cancelada',

                        'observaciones' =>
                            'Inscripción cancelada por retiro del participante del grupo.',
                    ]);
            }
        );

        return redirect()
            ->route(
                'grupos.show',
                $grupo
            )
            ->with(
                'success',
                'Participante retirado correctamente. Sus inscripciones pendientes fueron canceladas y el historial se conserva.'
            );
    }
}