<?php

namespace App\Services;

use App\Models\Persona;
use App\Models\PlanFormacion;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MotorGruposService
{
    private const PRIORIDAD_ESTADO = [
        'No cursado' => 1,
        'No acreditado' => 2,
        'Vencido' => 3,
        'Próximo a vencer' => 4,
        'Vigente' => 5,
    ];

    private const PLANES_CANONICOS = [
        'GUARDIA' => [
            'INICIAL' => 'GUARDIA_INICIAL',
            'RECURRENTE' => 'GUARDIA_RECURRENTE',
        ],

        'INSPECTOR' => [
            'INICIAL' => 'INSPECTOR_INICIAL',
            'RECURRENTE' => 'INSPECTOR_RECURRENTE',
        ],

        'SUPERVISOR' => [
            'INICIAL' => 'SUPERVISOR_INICIAL',
            'RECURRENTE' => 'SUPERVISOR_RECURRENTE',
        ],

        'COORDINADOR' => [
            'INICIAL' => 'COORDINADOR_INICIAL',
            'RECURRENTE' => 'COORDINADOR_RECURRENTE',
        ],
    ];

    public function __construct(
        private readonly CapacitacionService $capacitacionService
    ) {
    }

    /**
     * Simular la formación automática de grupos.
     *
     * Si $personaIds es NULL se analiza todo el personal
     * activo disponible, igual que anteriormente.
     *
     * Si se recibe un arreglo de IDs, únicamente se
     * analizan esas personas.
     */
    public function simular(
        ?array $personaIds = null
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Filtro opcional de personas
        |--------------------------------------------------------------------------
        |
        | null:
        |     Analizar todo el personal disponible.
        |
        | array:
        |     Analizar únicamente las personas indicadas.
        |
        | Esto permitirá reutilizar el mismo motor después
        | de una importación histórica.
        |
        */

        $personaIdsFiltradas =
            $personaIds === null
                ? null
                : collect($personaIds)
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

        /*
        |--------------------------------------------------------------------------
        | Planes institucionales
        |--------------------------------------------------------------------------
        */

        $planes =
            $this->cargarPlanesCanonicos();

        /*
        |--------------------------------------------------------------------------
        | Personas que ya están en un grupo activo
        |--------------------------------------------------------------------------
        |
        | Evitamos sugerir nuevamente a alguien que ya está
        | dentro de un grupo programado o en curso.
        |
        | Cuando existe un filtro de importación, únicamente
        | contamos personas ocupadas pertenecientes a ese filtro.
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
                ->when(
                    $personaIdsFiltradas !== null,
                    function ($query) use (
                        $personaIdsFiltradas
                    ) {
                        $query->whereIn(
                            'pg.persona_id',
                            $personaIdsFiltradas->all()
                        );
                    }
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

        /*
        |--------------------------------------------------------------------------
        | Personal activo disponible
        |--------------------------------------------------------------------------
        */

        $personasQuery =
            Persona::query()
                ->with([
                    'adscripcionActual.perfil',
                    'escolaridad',
                ])
                ->where(
                    'activo',
                    true
                )
                ->whereHas(
                    'adscripcionActual',
                    function ($query) {
                        $query->whereNotNull(
                            'perfil_id'
                        );
                    }
                )
                ->when(
                    $personaIdsFiltradas !== null,
                    function ($query) use (
                        $personaIdsFiltradas
                    ) {
                        /*
                         * Un arreglo vacío significa:
                         * no analizar ninguna persona.
                         *
                         * No significa volver al modo global.
                         */

                        $query->whereIn(
                            'id',
                            $personaIdsFiltradas->all()
                        );
                    }
                )
                ->orderBy(
                    'id'
                );

        /*
        |--------------------------------------------------------------------------
        | Excluir personas ya ocupadas
        |--------------------------------------------------------------------------
        */

        if (
            $personaIdsOcupadas
                ->isNotEmpty()
        ) {
            $personasQuery->whereNotIn(
                'id',
                $personaIdsOcupadas->all()
            );
        }

        $personas =
            $personasQuery->get();

        /*
        |--------------------------------------------------------------------------
        | Colecciones de trabajo
        |--------------------------------------------------------------------------
        */

        $candidatos =
            collect();

        $descartes = [
            'perfil_no_soportado' => 0,
            'sin_cursos_requeridos' => 0,
            'no_elegible_escolaridad' => 0,
            'plan_no_disponible' => 0,
        ];

        /*
        |--------------------------------------------------------------------------
        | Evaluar persona por persona
        |--------------------------------------------------------------------------
        */

        foreach (
            $personas
            as $persona
        ) {
            /*
            |--------------------------------------------------------------------------
            | Perfil actual
            |--------------------------------------------------------------------------
            */

            $perfilCodigo =
                strtoupper(
                    trim(
                        (string) (
                            $persona
                                ->adscripcionActual
                                ?->perfil
                                ?->codigo
                            ?? ''
                        )
                    )
                );

            /*
            |--------------------------------------------------------------------------
            | Perfil soportado
            |--------------------------------------------------------------------------
            */

            if (
                !isset(
                    self::PLANES_CANONICOS[
                        $perfilCodigo
                    ]
                )
            ) {
                $descartes[
                    'perfil_no_soportado'
                ]++;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Cursos requeridos
            |--------------------------------------------------------------------------
            */

            $cursos =
                $this
                    ->capacitacionService
                    ->cursosRequeridos(
                        $persona
                    );

            if (
                $cursos->isEmpty()
            ) {
                $descartes[
                    'sin_cursos_requeridos'
                ]++;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Escolaridad
            |--------------------------------------------------------------------------
            |
            | Si la persona no cumple algún requisito
            | de escolaridad del plan, no la colocamos
            | automáticamente.
            |
            */

            $tieneCursoNoElegible =
                $cursos->contains(
                    fn (array $curso) =>
                        !(
                            $curso[
                                'elegible_escolaridad'
                            ]
                            ?? false
                        )
                );

            if (
                $tieneCursoNoElegible
            ) {
                $descartes[
                    'no_elegible_escolaridad'
                ]++;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Modalidad global de la persona
            |--------------------------------------------------------------------------
            |
            | Si al menos un curso requiere INICIAL,
            | la persona entra a un plan INICIAL.
            |
            | De lo contrario utilizará RECURRENTE.
            |
            */

            $modalidad =
                $cursos->contains(
                    fn (array $curso) =>
                        strtoupper(
                            trim(
                                (string) (
                                    $curso[
                                        'modalidad_sugerida'
                                    ]
                                    ?? ''
                                )
                            )
                        )
                        ===
                        'INICIAL'
                )
                    ? 'INICIAL'
                    : 'RECURRENTE';

            /*
            |--------------------------------------------------------------------------
            | Plan oficial
            |--------------------------------------------------------------------------
            */

            $planCodigo =
                self::PLANES_CANONICOS[
                    $perfilCodigo
                ][
                    $modalidad
                ];

            $plan =
                $planes->get(
                    $planCodigo
                );

            if (!$plan) {
                $descartes[
                    'plan_no_disponible'
                ]++;

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Curso con mayor prioridad
            |--------------------------------------------------------------------------
            */

            $cursoCritico =
                $this
                    ->cursoMasPrioritario(
                        $cursos
                    );

            $estadoCritico =
                (string) (
                    $cursoCritico[
                        'estado'
                    ]
                    ?? 'Vigente'
                );

            $fechaVencimiento =
                $cursoCritico[
                    'fecha_vencimiento'
                ]
                ?? null;

            /*
            |--------------------------------------------------------------------------
            | Candidato
            |--------------------------------------------------------------------------
            */

            $candidatos->push([
                'persona_id' =>
                    $persona->id,

                'nombre' =>
                    $persona
                        ->nombre_completo,

                'matricula_gn' =>
                    $persona
                        ->matricula_gn,

                'perfil_codigo' =>
                    $perfilCodigo,

                'modalidad' =>
                    $modalidad,

                'plan_id' =>
                    $plan->id,

                'plan_codigo' =>
                    $plan->codigo,

                'plan_nombre' =>
                    $plan->nombre,

                'prioridad' =>
                    self::PRIORIDAD_ESTADO[
                        $estadoCritico
                    ]
                    ?? 99,

                'estado_prioritario' =>
                    $estadoCritico,

                'curso_prioritario' =>
                    $cursoCritico[
                        'curso'
                    ]
                    ?? null,

                'curso_prioritario_codigo' =>
                    $cursoCritico[
                        'codigo'
                    ]
                    ?? null,

                'fecha_vencimiento' =>
                    $this->fechaTexto(
                        $fechaVencimiento
                    ),

                '_fecha_orden' =>
                    $this->fechaOrden(
                        $fechaVencimiento
                    ),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Formación de grupos
        |--------------------------------------------------------------------------
        */

        $grupos =
            collect();

        $pendientes =
            collect();

        foreach (
            $planes
            as $planCodigo => $plan
        ) {
            /*
            |--------------------------------------------------------------------------
            | Personas correspondientes a este plan
            |--------------------------------------------------------------------------
            */

            $lista =
                $candidatos
                    ->where(
                        'plan_codigo',
                        $planCodigo
                    )
                    ->sort(
                        function (
                            array $a,
                            array $b
                        ) {
                            /*
                             * Prioridad:
                             *
                             * 1 No cursado
                             * 2 No acreditado
                             * 3 Vencido
                             * 4 Próximo a vencer
                             * 5 Vigente
                             */

                            $comparacionPrioridad =
                                $a[
                                    'prioridad'
                                ]
                                <=>
                                $b[
                                    'prioridad'
                                ];

                            if (
                                $comparacionPrioridad
                                !== 0
                            ) {
                                return
                                    $comparacionPrioridad;
                            }

                            /*
                             * Dentro del mismo estado:
                             * primero la fecha más urgente.
                             */

                            $comparacionFecha =
                                $a[
                                    '_fecha_orden'
                                ]
                                <=>
                                $b[
                                    '_fecha_orden'
                                ];

                            if (
                                $comparacionFecha
                                !== 0
                            ) {
                                return
                                    $comparacionFecha;
                            }

                            /*
                             * Empate final:
                             * nombre.
                             */

                            return strcmp(
                                (string) (
                                    $a[
                                        'nombre'
                                    ]
                                    ?? ''
                                ),
                                (string) (
                                    $b[
                                        'nombre'
                                    ]
                                    ?? ''
                                )
                            );
                        }
                    )
                    ->values();

            if (
                $lista->isEmpty()
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Cupos provenientes del plan
            |--------------------------------------------------------------------------
            */

            $cupoMinimo =
                max(
                    1,
                    (int) (
                        $plan
                            ->cupo_minimo
                        ?? 1
                    )
                );

            $cupoMaximo =
                max(
                    $cupoMinimo,
                    (int) (
                        $plan
                            ->cupo_maximo
                        ?? 25
                    )
                );

            /*
            |--------------------------------------------------------------------------
            | Distribuir participantes
            |--------------------------------------------------------------------------
            */

            [
                $tamanos,
                $cantidadPendiente,
            ] =
                $this->calcularLotes(
                    $lista->count(),
                    $cupoMinimo,
                    $cupoMaximo
                );

            $offset = 0;

            $numeroGrupo = 1;

            foreach (
                $tamanos
                as $tamano
            ) {
                $participantes =
                    $lista
                        ->slice(
                            $offset,
                            $tamano
                        )
                        ->values()
                        ->map(
                            fn (
                                array $candidato
                            ) =>
                                collect(
                                    $candidato
                                )
                                    ->except(
                                        '_fecha_orden'
                                    )
                                    ->all()
                        );

                $primero =
                    $participantes
                        ->first();

                $grupos->push([
                    'numero' =>
                        $numeroGrupo,

                    'plan_id' =>
                        $plan->id,

                    'plan_codigo' =>
                        $plan->codigo,

                    'plan_nombre' =>
                        $plan->nombre,

                    'perfil' =>
                        $plan
                            ->perfil
                            ?->codigo,

                    'modalidad' =>
                        $plan
                            ->modalidadCapacitacion
                            ?->codigo,

                    'cupo_minimo' =>
                        $cupoMinimo,

                    'cupo_maximo' =>
                        $cupoMaximo,

                    'cantidad' =>
                        $participantes
                            ->count(),

                    'prioridad_inicial' =>
                        $primero[
                            'estado_prioritario'
                        ]
                        ?? null,

                    'vencimiento_inicial' =>
                        $primero[
                            'fecha_vencimiento'
                        ]
                        ?? null,

                    'participantes' =>
                        $participantes
                            ->all(),
                ]);

                $offset +=
                    $tamano;

                $numeroGrupo++;
            }

            /*
            |--------------------------------------------------------------------------
            | Personas que todavía no alcanzan cupo mínimo
            |--------------------------------------------------------------------------
            */

            if (
                $cantidadPendiente > 0
            ) {
                $personasPendientes =
                    $lista
                        ->slice(
                            $offset,
                            $cantidadPendiente
                        )
                        ->values()
                        ->map(
                            fn (
                                array $candidato
                            ) =>
                                collect(
                                    $candidato
                                )
                                    ->except(
                                        '_fecha_orden'
                                    )
                                    ->all()
                        );

                $pendientes->push([
                    'plan_id' =>
                        $plan->id,

                    'plan_codigo' =>
                        $plan->codigo,

                    'plan_nombre' =>
                        $plan->nombre,

                    'perfil' =>
                        $plan
                            ->perfil
                            ?->codigo,

                    'modalidad' =>
                        $plan
                            ->modalidadCapacitacion
                            ?->codigo,

                    'cupo_minimo' =>
                        $cupoMinimo,

                    'cantidad' =>
                        $personasPendientes
                            ->count(),

                    'faltan_para_minimo' =>
                        max(
                            0,
                            $cupoMinimo
                            -
                            $personasPendientes
                                ->count()
                        ),

                    'participantes' =>
                        $personasPendientes
                            ->all(),
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Resultado de simulación
        |--------------------------------------------------------------------------
        */

        return [
            /*
             * Indica si se utilizó el motor global
             * o el filtro específico de personas.
             */

            'filtro_personas' => [
                'aplicado' =>
                    $personaIdsFiltradas
                    !== null,

                'ids_solicitados' =>
                    $personaIdsFiltradas
                        ?->all()
                    ?? [],

                'cantidad_solicitada' =>
                    $personaIdsFiltradas
                        ?->count()
                    ?? 0,
            ],

            'resumen' => [
                'personas_ocupadas_excluidas' =>
                    $personaIdsOcupadas
                        ->count(),

                'personas_activas_disponibles' =>
                    $personas
                        ->count(),

                'candidatos_validos' =>
                    $candidatos
                        ->count(),

                'perfil_no_soportado' =>
                    $descartes[
                        'perfil_no_soportado'
                    ],

                'sin_cursos_requeridos' =>
                    $descartes[
                        'sin_cursos_requeridos'
                    ],

                'no_elegible_escolaridad' =>
                    $descartes[
                        'no_elegible_escolaridad'
                    ],

                'plan_no_disponible' =>
                    $descartes[
                        'plan_no_disponible'
                    ],

                'grupos_sugeridos' =>
                    $grupos
                        ->count(),

                'personas_en_grupos' =>
                    $grupos
                        ->sum(
                            'cantidad'
                        ),

                'personas_pendientes' =>
                    $pendientes
                        ->sum(
                            'cantidad'
                        ),
            ],

            'grupos' =>
                $grupos
                    ->values()
                    ->all(),

            'pendientes' =>
                $pendientes
                    ->values()
                    ->all(),
        ];
    }

    /**
     * Cargar exclusivamente los planes oficiales
     * utilizados por el motor automático.
     */
    private function cargarPlanesCanonicos(): Collection
    {
        /*
        |--------------------------------------------------------------------------
        | Solo planes institucionales
        |--------------------------------------------------------------------------
        |
        | Esto excluye automáticamente planes de prueba
        | u otros planes que no formen parte del motor.
        |
        */

        $codigos =
            collect(
                self::PLANES_CANONICOS
            )
                ->flatMap(
                    fn (
                        array $modalidades
                    ) =>
                        array_values(
                            $modalidades
                        )
                )
                ->values();

        $planes =
            PlanFormacion::query()
                ->with([
                    'perfil',
                    'modalidadCapacitacion',
                ])
                ->where(
                    'activo',
                    true
                )
                ->whereIn(
                    'codigo',
                    $codigos->all()
                )
                ->get()
                ->keyBy(
                    'codigo'
                );

        /*
        |--------------------------------------------------------------------------
        | Validar planes faltantes
        |--------------------------------------------------------------------------
        */

        $faltantes =
            $codigos
                ->reject(
                    fn (
                        string $codigo
                    ) =>
                        $planes->has(
                            $codigo
                        )
                )
                ->values();

        if (
            $faltantes->isNotEmpty()
        ) {
            throw new \RuntimeException(
                'Faltan planes canónicos activos: '
                . $faltantes->implode(', ')
            );
        }

        return $planes;
    }

    /**
     * Determinar el curso más urgente de una persona.
     */
    private function cursoMasPrioritario(
        Collection $cursos
    ): array {
        return $cursos
            ->sort(
                function (
                    array $a,
                    array $b
                ) {
                    $prioridadA =
                        self::PRIORIDAD_ESTADO[
                            $a[
                                'estado'
                            ]
                            ?? ''
                        ]
                        ?? 99;

                    $prioridadB =
                        self::PRIORIDAD_ESTADO[
                            $b[
                                'estado'
                            ]
                            ?? ''
                        ]
                        ?? 99;

                    $comparacionPrioridad =
                        $prioridadA
                        <=>
                        $prioridadB;

                    if (
                        $comparacionPrioridad
                        !== 0
                    ) {
                        return
                            $comparacionPrioridad;
                    }

                    $comparacionFecha =
                        $this->fechaOrden(
                            $a[
                                'fecha_vencimiento'
                            ]
                            ?? null
                        )
                        <=>
                        $this->fechaOrden(
                            $b[
                                'fecha_vencimiento'
                            ]
                            ?? null
                        );

                    if (
                        $comparacionFecha
                        !== 0
                    ) {
                        return
                            $comparacionFecha;
                    }

                    return
                        (int) (
                            $a[
                                'curso_id'
                            ]
                            ?? 0
                        )
                        <=>
                        (int) (
                            $b[
                                'curso_id'
                            ]
                            ?? 0
                        );
                }
            )
            ->first();
    }

    /**
     * Calcular el tamaño de los grupos.
     *
     * Política:
     *
     * - Utilizar el menor número posible de grupos.
     * - Llenar primero hasta el cupo máximo.
     * - Reservar siempre el cupo mínimo necesario
     *   para los grupos restantes.
     * - Nunca generar automáticamente un grupo
     *   por debajo de su cupo mínimo.
     * - Si no es posible formar otro grupo válido,
     *   las personas restantes quedan pendientes.
     *
     * Ejemplos con mínimo 10 y máximo 25:
     *
     * 65 => 25 + 25 + 15
     * 53 => 25 + 18 + 10
     * 48 => 25 + 23
     * 30 => 20 + 10
     * 26 => 16 + 10
     */
    private function calcularLotes(
        int $total,
        int $minimo,
        int $maximo
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Sin personas
        |--------------------------------------------------------------------------
        */

        if (
            $total <= 0
        ) {
            return [
                [],
                0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Validar configuración
        |--------------------------------------------------------------------------
        */

        if (
            $minimo < 1
            ||
            $maximo < $minimo
        ) {
            throw new \RuntimeException(
                'Configuración de cupo inválida.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Todavía no alcanza el mínimo
        |--------------------------------------------------------------------------
        */

        if (
            $total < $minimo
        ) {
            return [
                [],
                $total,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Menor número de grupos necesario
        |--------------------------------------------------------------------------
        */

        $cantidadGrupos =
            (int) ceil(
                $total
                /
                $maximo
            );

        /*
        |--------------------------------------------------------------------------
        | Cantidad máxima de grupos que pueden cumplir mínimo
        |--------------------------------------------------------------------------
        */

        $gruposMaximosPosibles =
            intdiv(
                $total,
                $minimo
            );

        /*
        |--------------------------------------------------------------------------
        | Todos pueden quedar dentro de grupos válidos
        |--------------------------------------------------------------------------
        */

        if (
            $cantidadGrupos
            <=
            $gruposMaximosPosibles
        ) {
            $tamanos = [];

            $restantes =
                $total;

            for (
                $indice = 0;
                $indice < $cantidadGrupos;
                $indice++
            ) {
                /*
                 * Número de grupos que todavía tendremos
                 * que formar después del actual.
                 */

                $gruposRestantes =
                    $cantidadGrupos
                    -
                    $indice
                    -
                    1;

                /*
                 * Personas que debemos reservar para que
                 * cada grupo posterior alcance su mínimo.
                 */

                $reservaMinima =
                    $gruposRestantes
                    *
                    $minimo;

                /*
                 * Cantidad máxima que podemos utilizar
                 * ahora sin perjudicar a los siguientes.
                 */

                $maximoDisponible =
                    $restantes
                    -
                    $reservaMinima;

                /*
                 * Llenamos tanto como sea posible
                 * sin exceder el máximo institucional.
                 */

                $tamanoGrupo =
                    min(
                        $maximo,
                        $maximoDisponible
                    );

                if (
                    $tamanoGrupo < $minimo
                ) {
                    throw new \RuntimeException(
                        'No fue posible distribuir los participantes '
                        . 'respetando los cupos mínimo y máximo.'
                    );
                }

                $tamanos[] =
                    $tamanoGrupo;

                $restantes -=
                    $tamanoGrupo;
            }

            /*
             * Comprobación defensiva.
             */

            if (
                $restantes !== 0
            ) {
                throw new \RuntimeException(
                    'La distribución de grupos dejó participantes '
                    . 'sin asignar inesperadamente.'
                );
            }

            return [
                $tamanos,
                0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Existe un remanente que no puede formar otro grupo
        |--------------------------------------------------------------------------
        */

        $cantidadGruposCompletos =
            intdiv(
                $total,
                $maximo
            );

        $tamanos =
            array_fill(
                0,
                $cantidadGruposCompletos,
                $maximo
            );

        $pendientes =
            $total
            -
            (
                $cantidadGruposCompletos
                *
                $maximo
            );

        return [
            $tamanos,
            $pendientes,
        ];
    }

    /**
     * Obtener una fecha comparable para ordenar.
     */
    private function fechaOrden(
        mixed $fecha
    ): int {
        if (
            $fecha === null
            ||
            $fecha === ''
        ) {
            return PHP_INT_MAX;
        }

        try {
            if (
                $fecha
                instanceof CarbonInterface
            ) {
                return $fecha
                    ->copy()
                    ->startOfDay()
                    ->timestamp;
            }

            return Carbon::parse(
                $fecha
            )
                ->startOfDay()
                ->timestamp;
        } catch (\Throwable) {
            return PHP_INT_MAX;
        }
    }

    /**
     * Convertir una fecha a YYYY-MM-DD.
     */
    private function fechaTexto(
        mixed $fecha
    ): ?string {
        if (
            $fecha === null
            ||
            $fecha === ''
        ) {
            return null;
        }

        try {
            if (
                $fecha
                instanceof CarbonInterface
            ) {
                return $fecha
                    ->toDateString();
            }

            return Carbon::parse(
                $fecha
            )
                ->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}