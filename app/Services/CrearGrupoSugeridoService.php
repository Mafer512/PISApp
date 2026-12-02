<?php

namespace App\Services;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\ModalidadCapacitacion;
use App\Models\ModalidadImparticion;
use App\Models\ParticipanteGrupo;
use App\Models\Persona;
use App\Models\PlanFormacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CrearGrupoSugeridoService
{
    public function __construct(
        private readonly BorradorGruposService $borradorGruposService,
        private readonly CapacitacionService $capacitacionService,
        private readonly CodigoGrupoService $codigoGrupoService
    ) {
    }


    /**
     * Convertir una sugerencia del motor
     * en un grupo real.
     *
     * Si algo falla, la transacción revierte todo.
     */
    public function crear(
        int $indice,
        array $datos
    ): Grupo {
        /*
        |--------------------------------------------------------------------------
        | Recuperar simulación vigente
        |--------------------------------------------------------------------------
        */

        $simulacion =
            $this
                ->borradorGruposService
                ->simulacionActual();

        if (!$simulacion) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La simulación expiró. Actualiza el análisis antes de crear el grupo.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Aplicar edición manual del borrador
        |--------------------------------------------------------------------------
        */

        $sugerencias =
            $this
                ->borradorGruposService
                ->aplicar(
                    $simulacion
                );


        $grupoSugerido =
            data_get(
                $sugerencias,
                "grupos.$indice"
            );


        if (
            !is_array(
                $grupoSugerido
            )
        ) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia seleccionada ya no existe. Actualiza el análisis.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Plan
        |--------------------------------------------------------------------------
        */

        $planId =
            (int) data_get(
                $grupoSugerido,
                'plan_id',
                0
            );


        if ($planId <= 0) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia no tiene un plan de formación válido.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Participantes actuales del borrador
        |--------------------------------------------------------------------------
        */

        $personaIds =
            collect(
                data_get(
                    $grupoSugerido,
                    'participantes',
                    []
                )
            )
                ->pluck(
                    'persona_id'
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
                ->sort()
                ->values();


        if (
            $personaIds->isEmpty()
        ) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia seleccionada no tiene participantes.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Datos del nuevo grupo
        |--------------------------------------------------------------------------
        */

        $fechaInicio =
            trim(
                (string) data_get(
                    $datos,
                    'fecha_inicio',
                    ''
                )
            );


        if ($fechaInicio === '') {
            throw ValidationException::withMessages([
                'fecha_inicio' =>
                    'La fecha de inicio es obligatoria.',
            ]);
        }


        try {
            $fechaInicioNormalizada =
                Carbon::parse(
                    $fechaInicio
                )
                    ->toDateString();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'fecha_inicio' =>
                    'La fecha de inicio no es válida.',
            ]);
        }


        $lugar =
            $this->textoOpcional(
                data_get(
                    $datos,
                    'lugar'
                )
            );


        $observacionesUsuario =
            $this->textoOpcional(
                data_get(
                    $datos,
                    'observaciones'
                )
            );


        $modalidadImparticionId =
            data_get(
                $datos,
                'modalidad_imparticion_id'
            );


        $modalidadImparticionId =
            $modalidadImparticionId === null
            || $modalidadImparticionId === ''
                ? null
                : (int) $modalidadImparticionId;


        /*
        |--------------------------------------------------------------------------
        | CREACIÓN REAL
        |--------------------------------------------------------------------------
        */

        $grupo =
            DB::transaction(
                function () use (
                    $planId,
                    $personaIds,
                    $fechaInicioNormalizada,
                    $lugar,
                    $observacionesUsuario,
                    $modalidadImparticionId
                ): Grupo {

                    /*
                    |--------------------------------------------------------------------------
                    | Plan activo
                    |--------------------------------------------------------------------------
                    */

                    $plan =
                        PlanFormacion::query()
                            ->with([
                                'perfil',

                                'modalidadCapacitacion',

                                'cursosDelPlan' =>
                                    function ($query) {
                                        $query->orderBy(
                                            'orden'
                                        );
                                    },

                                'cursosDelPlan.curso',
                            ])
                            ->whereKey(
                                $planId
                            )
                            ->where(
                                'activo',
                                true
                            )
                            ->lockForUpdate()
                            ->first();


                    if (!$plan) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'El plan de formación de la sugerencia ya no está disponible. Actualiza el análisis.',
                        ]);
                    }


                    if (
                        !$plan->perfil
                        ||
                        !$plan->modalidadCapacitacion
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'El plan de formación no tiene perfil o modalidad de capacitación válidos.',
                        ]);
                    }


                    if (
                        $plan
                            ->cursosDelPlan
                            ->isEmpty()
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'El plan de formación no contiene cursos.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Cupos oficiales
                    |--------------------------------------------------------------------------
                    */

                    $cupoMinimo =
                        max(
                            1,
                            (int) (
                                $plan->cupo_minimo
                                ?? 10
                            )
                        );


                    $cupoMaximo =
                        max(
                            $cupoMinimo,
                            (int) (
                                $plan->cupo_maximo
                                ?? 25
                            )
                        );


                    $cantidadParticipantes =
                        $personaIds->count();


                    if (
                        $cantidadParticipantes
                        < $cupoMinimo
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'El grupo sugerido tiene '
                                . $cantidadParticipantes
                                . ' participante(s), pero el plan exige un mínimo de '
                                . $cupoMinimo
                                . '.',
                        ]);
                    }


                    if (
                        $cantidadParticipantes
                        > $cupoMaximo
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'El grupo sugerido supera el cupo máximo de '
                                . $cupoMaximo
                                . ' participantes.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Modalidad de impartición
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $modalidadImparticionId
                        !== null
                    ) {
                        $modalidadValida =
                            ModalidadImparticion::query()
                                ->whereKey(
                                    $modalidadImparticionId
                                )
                                ->where(
                                    'activo',
                                    true
                                )
                                ->exists();


                        if (!$modalidadValida) {
                            throw ValidationException::withMessages([
                                'modalidad_imparticion_id' =>
                                    'La modalidad de impartición seleccionada ya no está disponible.',
                            ]);
                        }
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Bloquear personas
                    |--------------------------------------------------------------------------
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
                            ->orderBy(
                                'id'
                            )
                            ->lockForUpdate()
                            ->get()
                            ->keyBy(
                                'id'
                            );


                    if (
                        $personas->count()
                        !==
                        $personaIds->count()
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'Una o más personas de la sugerencia ya no están activas. Actualiza el análisis.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Bloquear adscripciones actuales
                    |--------------------------------------------------------------------------
                    */

                    $adscripcionesActuales =
                        DB::table(
                            'adscripciones_personal'
                        )
                            ->whereIn(
                                'persona_id',
                                $personaIds->all()
                            )
                            ->where(
                                'es_actual',
                                true
                            )
                            ->orderBy(
                                'persona_id'
                            )
                            ->lockForUpdate()
                            ->get()
                            ->keyBy(
                                'persona_id'
                            );


                    if (
                        $adscripcionesActuales
                            ->count()
                        !==
                        $personaIds->count()
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'Una o más personas ya no tienen una adscripción actual válida. Actualiza el análisis.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Perfil actual
                    |--------------------------------------------------------------------------
                    */

                    foreach (
                        $personaIds
                        as $personaId
                    ) {
                        $adscripcion =
                            $adscripcionesActuales
                                ->get(
                                    $personaId
                                );


                        if (
                            !$adscripcion
                            ||
                            (int) $adscripcion->perfil_id
                            !==
                            (int) $plan->perfil_id
                        ) {
                            $persona =
                                $personas->get(
                                    $personaId
                                );


                            throw ValidationException::withMessages([
                                'grupo' =>
                                    'La persona "'
                                    . (
                                        $persona
                                            ?->nombre_completo
                                        ?? "#{$personaId}"
                                    )
                                    . '" ya no pertenece al perfil del plan sugerido. Actualiza el análisis.',
                            ]);
                        }
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Evitar ocupación simultánea
                    |--------------------------------------------------------------------------
                    */

                    $ocupadas =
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
                        $ocupadas->isNotEmpty()
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'Una o más personas ya fueron asignadas a otro grupo programado o en curso. Actualiza el análisis.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Modalidades disponibles
                    |--------------------------------------------------------------------------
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


                    if (
                        !$modalidades->has(
                            'INICIAL'
                        )
                        ||
                        !$modalidades->has(
                            'RECURRENTE'
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'grupo' =>
                                'Las modalidades INICIAL y RECURRENTE deben estar activas antes de crear el grupo.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Modalidad general del plan
                    |--------------------------------------------------------------------------
                    */

                    $codigoModalidadPlan =
                        strtoupper(
                            trim(
                                (string) $plan
                                    ->modalidadCapacitacion
                                    ->codigo
                            )
                        );


                    if (!in_array($codigoModalidadPlan, ['INICIAL', 'RECURRENTE'], true)) {
                        throw ValidationException::withMessages([
                            'grupo' => 'La modalidad del plan debe ser INICIAL o RECURRENTE.',
                        ]);
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Cursos oficiales del plan
                    |--------------------------------------------------------------------------
                    */
                    
/*
|--------------------------------------------------------------------------
| Cursos a programar según el plan
|--------------------------------------------------------------------------
|
| Ajuste específico para el plan 2:
| Guardia de Seguridad Recurrente.
|
| No repetir Tronco Común como curso independiente.
| La formación previa se considera declarada por
| la institución para este flujo de importación.
|
| No modifica otros planes ni modalidades.
*/

$esGuardiaRecurrente =
    (int) $plan->id === 2
    && $codigoModalidadPlan === 'RECURRENTE';

$cursosParaProgramar = $plan->cursosDelPlan;

if ($esGuardiaRecurrente) {
    $cursosParaProgramar = $cursosParaProgramar
        ->filter(
            fn ($cursoPlan) =>
                (int) $cursoPlan->curso_id === 2
        )
        ->values();

    if ($cursosParaProgramar->isEmpty()) {
        throw ValidationException::withMessages([
            'grupo' =>
                'El plan de Guardia de Seguridad Recurrente '
                . 'no contiene el curso esperado. '
                . 'Revisa la configuración antes de continuar.',
        ]);
    }
}

                    
$cursoIdsPlan = $cursosParaProgramar
    ->pluck('curso_id')
    ->map(fn ($id) => (int) $id)
    ->unique()
    ->values();



                    /*
                    |--------------------------------------------------------------------------
                    | Revalidar capacitación
                    |--------------------------------------------------------------------------
                    */

                    $capacitacionPorPersona =
                        collect();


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
                                'grupo' =>
                                    'No fue posible localizar una de las personas de la sugerencia.',
                            ]);
                        }


                        $cursosRequeridos =
                            $this
                                ->capacitacionService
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


                        foreach (
                            $cursoIdsPlan
                            as $cursoId
                        ) {
                            $cursoRequerido =
                                $cursosRequeridos
                                    ->get(
                                        $cursoId
                                    );


                            if (
                                !is_array(
                                    $cursoRequerido
                                )
                            ) {
                                throw ValidationException::withMessages([
                                    'grupo' =>
                                        'La capacitación requerida de "'
                                        . $persona->nombre_completo
                                        . '" cambió y ya no coincide con el plan sugerido. Actualiza el análisis.',
                                ]);
                            }


                            if (
                                !(bool) data_get(
                                    $cursoRequerido,
                                    'elegible_escolaridad',
                                    false
                                )
                            ) {
                                throw ValidationException::withMessages([
                                    'grupo' =>
                                        'La persona "'
                                        . $persona->nombre_completo
                                        . '" ya no cumple la escolaridad requerida para todos los cursos del plan.',
                                ]);
                            }


                            $codigoModalidadCurso =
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
                                    $codigoModalidadCurso,
                                    [
                                        'INICIAL',
                                        'RECURRENTE',
                                    ],
                                    true
                                )
                            ) {
                                throw ValidationException::withMessages([
                                    'grupo' =>
                                        'No fue posible determinar la modalidad actual de uno de los cursos para "'
                                        . $persona->nombre_completo
                                        . '".',
                                ]);
                            }
                        }


                        /*
                         * Modalidad global actual.
                         *
                         * Si al menos un curso necesita INICIAL,
                         * el plan global debe seguir siendo INICIAL.
                         */

                        $modalidadGlobalActual =
                            $cursosRequeridos
                                ->contains(
                                    fn (
                                        array $curso
                                    ) =>
                                        strtoupper(
                                            trim(
                                                (string) data_get(
                                                    $curso,
                                                    'modalidad_sugerida',
                                                    ''
                                                )
                                            )
                                        )
                                        ===
                                        'INICIAL'
                                )
                                    ? 'INICIAL'
                                    : 'RECURRENTE';


                        if (
                            $modalidadGlobalActual
                            !==
                            $codigoModalidadPlan
                        ) {
                            throw ValidationException::withMessages([
                                'grupo' =>
                                    'La modalidad global de "'
                                    . $persona->nombre_completo
                                    . '" cambió desde que se generó la sugerencia. Actualiza el análisis.',
                            ]);
                        }


                        $capacitacionPorPersona
                            ->put(
                                $personaId,
                                $cursosRequeridos
                            );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Crear grupo
                    |--------------------------------------------------------------------------
                    */

                    $grupo =
                        Grupo::create([
                            'perfil_grupo_id' =>
                                $plan->perfil_id,

                            'modalidad_capacitacion_id' =>
                                $plan
                                    ->modalidad_capacitacion_id,

                            'plan_formacion_id' =>
                                $plan->id,

                            'modalidad_imparticion_id' =>
                                $modalidadImparticionId,

                            'codigo' =>
                                $this->generarCodigo(
                                    $plan
                                ),

                            'fecha_inicio' =>
                                $fechaInicioNormalizada,

                            'lugar' =>
                                $lugar,

                            'cupo_minimo' =>
                                $cupoMinimo,

                            'cupo_maximo' =>
                                $cupoMaximo,

                            'estado' =>
                                'programado',

                            'observaciones' =>
                                $this
                                    ->observacionesAutomaticas(
                                        $observacionesUsuario
                                    ),
                        ]);


                    /*
                    |--------------------------------------------------------------------------
                    | Calendario de cursos
                    |--------------------------------------------------------------------------
                    */

                    $fechaBase =
                        Carbon::parse(
                            $fechaInicioNormalizada
                        )
                            ->startOfDay();


                    $cursosProgramadosPorCurso =
                        collect();


foreach ($cursosParaProgramar as $cursoPlan) {

                       
$diaHabilInicio = $esGuardiaRecurrente
    ? 1
    : max(
        1,
        (int) $cursoPlan->dia_habil_inicio
    );


                        $duracionDias =
                            (float) (
                                $cursoPlan
                                    ->duracion_dias_habiles
                                ?? 1
                            );


                        $diasOcupados =
                            max(
                                1,
                                (int) ceil(
                                    $duracionDias
                                )
                            );


                        $fechaCursoInicio =
                            $this->obtenerDiaHabil(
                                $fechaBase,
                                $diaHabilInicio
                            );


                        $fechaCursoFin =
                            $this->sumarDiasHabiles(
                                $fechaCursoInicio,
                                $diasOcupados - 1
                            );


                        $cursoProgramado =
                            CursoProgramado::create([
                                'grupo_id' =>
                                    $grupo->id,

                                'curso_id' =>
                                    $cursoPlan->curso_id,

                                'instructor_id' =>
                                    null,

                                'modalidad_imparticion_id' =>
                                    $modalidadImparticionId,

                                'orden' =>
                                    $cursoPlan->orden,

                                'fecha_inicio' =>
                                    $fechaCursoInicio
                                        ->toDateString(),

                                'fecha_fin' =>
                                    $fechaCursoFin
                                        ->toDateString(),

                                'lugar' =>
                                    $lugar,

                                'estado' =>
                                    'programado',

                                'observaciones' =>
                                    null,
                            ]);


                        $cursosProgramadosPorCurso
                            ->put(
                                (int) $cursoPlan
                                    ->curso_id,
                                $cursoProgramado
                            );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Crear participantes e inscripciones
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


                        $adscripcion =
                            $adscripcionesActuales
                                ->get(
                                    $personaId
                                );


                        $cursosRequeridos =
                            $capacitacionPorPersona
                                ->get(
                                    $personaId
                                );


                        if (
                            !$persona
                            ||
                            !$adscripcion
                            ||
                            !(
                                $cursosRequeridos
                                instanceof Collection
                            )
                        ) {
                            throw ValidationException::withMessages([
                                'grupo' =>
                                    'No fue posible preparar completamente a uno de los participantes.',
                            ]);
                        }


                        ParticipanteGrupo::create([
                            'grupo_id' =>
                                $grupo->id,

                            'persona_id' =>
                                $persona->id,

                            'perfil_persona_id' =>
                                (int) $adscripcion
                                    ->perfil_id,

                            'fecha_ingreso' =>
                                now()
                                    ->toDateString(),

                            'estado' =>
                                'activo',

                            'motivo_retiro' =>
                                null,
                        ]);


                        foreach (
                            $cursosProgramadosPorCurso
                            as $cursoId =>
                                $cursoProgramado
                        ) {
                            $cursoRequerido =
                                $cursosRequeridos
                                    ->get(
                                        (int) $cursoId
                                    );


                            if (
                                !is_array(
                                    $cursoRequerido
                                )
                            ) {
                                throw ValidationException::withMessages([
                                    'grupo' =>
                                        'La capacitación de uno de los participantes cambió durante la creación del grupo.',
                                ]);
                            }


                            $codigoModalidadCurso =
                                strtoupper(
                                    trim(
                                        (string) data_get(
                                            $cursoRequerido,
                                            'modalidad_sugerida',
                                            ''
                                        )
                                    )
                                );


                            /*
                             * Una inscripcion debe utilizar la modalidad
                             * institucional del grupo (INICIAL o RECURRENTE).
                             * La modalidad individual del curso se conserva
                             * solo como dato diagnostico del historial.
                             * La validacion de modalidad global de la persona
                             * contra el plan ya se hizo antes de crear el grupo.
                             */
                            if (!in_array($codigoModalidadCurso, ['INICIAL', 'RECURRENTE'], true)) {
                                throw ValidationException::withMessages([
                                    'grupo' =>
                                        'No se pudo determinar la modalidad del curso para '
                                        . $persona->nombre_completo . '.',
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


                            Inscripcion::create([
                                'persona_id' =>
                                    $persona->id,

                                'curso_programado_id' =>
                                    $cursoProgramado->id,

                                'modalidad_capacitacion_id' =>
                                    $plan->modalidad_capacitacion_id,

                                'elegible' =>
                                    true,

                                'motivo_elegibilidad' =>
                                    'Validación automática de perfil actual y escolaridad.',

                                'motivo_modalidad' =>
                                    Str::limit(
                                        'Modalidad '
                                        . $codigoModalidadCurso
                                        . ' calculada automáticamente según historial'
                                        . (
                                            $estadoCurso !== ''
                                                ? ' (estado: '
                                                    . $estadoCurso
                                                    . ').'
                                                : '.'
                                        ),
                                        255,
                                        ''
                                    ),

                                'fecha_inscripcion' =>
                                    now(),

                                'estado' =>
                                    'inscrito',

                                'observaciones' =>
                                    null,
                            ]);
                        }
                    }


                    return $grupo;
                },

                3
            );


        /*
        |--------------------------------------------------------------------------
        | Invalidar simulación anterior
        |--------------------------------------------------------------------------
        */

        Cache::forget(
            BorradorGruposService::CACHE_KEY
        );


        $this
            ->borradorGruposService
            ->olvidar();


        return $grupo->fresh([
            'perfilGrupo',
            'modalidadCapacitacion',
            'planFormacion',
            'modalidadImparticion',
            'participantes',
            'cursosProgramados.inscripciones',
        ]);
    }


    /**
     * Generar la nomenclatura institucional del grupo.
     * Invocado dentro de la transaccion que crea el grupo real.
     */
    private function generarCodigo(PlanFormacion $plan): string
    {
        return $this->codigoGrupoService->generar(
            $plan->modalidadCapacitacion
        );
    }


    /**
     * Normalizar texto opcional.
     */
    private function textoOpcional(
        mixed $valor
    ): ?string {
        if (
            !is_scalar(
                $valor
            )
        ) {
            return null;
        }


        $texto =
            trim(
                (string) $valor
            );


        return $texto !== ''
            ? $texto
            : null;
    }


    /**
     * Observaciones de un grupo automático.
     */
    private function observacionesAutomaticas(
        ?string $observacionesUsuario
    ): string {
        $base =
            'Grupo creado automáticamente desde una sugerencia del motor de formación.';


        if (!$observacionesUsuario) {
            return $base;
        }


        return
            $base
            . ' '
            . $observacionesUsuario;
    }


    /**
     * Obtener el día hábil número N.
     *
     * La fecha base representa el día hábil 1.
     */
    private function obtenerDiaHabil(
        Carbon $fechaBase,
        int $posicion
    ): Carbon {
        $fecha =
            $fechaBase->copy();


        while (
            $fecha->isWeekend()
        ) {
            $fecha->addDay();
        }


        $diaActual = 1;


        while (
            $diaActual < $posicion
        ) {
            $fecha->addDay();


            if (
                $fecha->isWeekday()
            ) {
                $diaActual++;
            }
        }


        return $fecha;
    }


    /**
     * Sumar únicamente días hábiles.
     */
    private function sumarDiasHabiles(
        Carbon $fecha,
        int $cantidad
    ): Carbon {
        $resultado =
            $fecha->copy();


        $agregados = 0;


        while (
            $agregados < $cantidad
        ) {
            $resultado->addDay();


            if (
                $resultado->isWeekday()
            ) {
                $agregados++;
            }
        }


        return $resultado;
    }
}