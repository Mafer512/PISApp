<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BorradorGruposService
{
    public const CACHE_KEY =
        'pisapp.motor_grupos.sugerencias';

    private const SESSION_KEY =
        'pisapp.grupos_sugeridos.borrador';


    /**
     * Obtener la simulación actualmente guardada.
     */
    public function simulacionActual(): ?array
    {
        $simulacion =
            Cache::get(
                self::CACHE_KEY
            );

        return is_array($simulacion)
            ? $simulacion
            : null;
    }


    /**
     * Aplicar las modificaciones manuales
     * del borrador sobre la simulación original.
     */
    public function aplicar(
        array $simulacion
    ): array {
        $borrador =
            $this->obtenerOInicializar(
                $simulacion
            );

        $catalogo =
            $this->catalogoParticipantes(
                $simulacion
            );

        $disponiblesIds =
            collect(
                $borrador[
                    'disponibles'
                ] ?? []
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
                ->values();

        $disponibles =
            $this->participantesDesdeIds(
                $disponiblesIds,
                $catalogo
            );

        $gruposOriginales =
            collect(
                data_get(
                    $simulacion,
                    'grupos',
                    []
                )
            );

        $grupos =
            $gruposOriginales
                ->map(
                    function (
                        array $grupo,
                        int $indice
                    ) use (
                        $borrador,
                        $catalogo,
                        $disponibles
                    ) {
                        $ids =
                            collect(
                                data_get(
                                    $borrador,
                                    "grupos.$indice",
                                    []
                                )
                            )
                                ->map(
                                    fn ($id) =>
                                        (int) $id
                                )
                                ->filter()
                                ->unique()
                                ->values();

                        $participantes =
                            $this
                                ->participantesDesdeIds(
                                    $ids,
                                    $catalogo
                                );

                        $primero =
                            $participantes
                                ->first();

                        $planId =
                            (int) data_get(
                                $grupo,
                                'plan_id',
                                0
                            );

                        /*
                         * Personas retiradas que todavía
                         * pertenecen al mismo plan.
                         */
                        $disponiblesCompatibles =
                            $disponibles
                                ->filter(
                                    fn (
                                        array $participante
                                    ) =>
                                        (int) data_get(
                                            $participante,
                                            'plan_id',
                                            0
                                        )
                                        === $planId
                                )
                                ->values();

                        return array_merge(
                            $grupo,
                            [
                                'cantidad' =>
                                    $participantes
                                        ->count(),

                                'prioridad_inicial' =>
                                    data_get(
                                        $primero,
                                        'estado_prioritario'
                                    ),

                                'vencimiento_inicial' =>
                                    data_get(
                                        $primero,
                                        'fecha_vencimiento'
                                    ),

                                'participantes' =>
                                    $participantes
                                        ->all(),

                                'disponibles_compatibles' =>
                                    $disponiblesCompatibles
                                        ->all(),
                            ]
                        );
                    }
                )
                ->values();

        $resultado =
            $simulacion;

        data_set(
            $resultado,
            'grupos',
            $grupos->all()
        );

        data_set(
            $resultado,
            'borrador_disponibles',
            $disponibles->all()
        );

        data_set(
            $resultado,
            'borrador_modificado',
            $this->estaModificado(
                $simulacion,
                $borrador
            )
        );

        data_set(
            $resultado,
            'resumen.personas_en_grupos',
            $grupos->sum(
                'cantidad'
            )
        );

        data_set(
            $resultado,
            'resumen.personas_disponibles_reasignacion',
            $disponibles->count()
        );

        return $resultado;
    }


    /**
     * Retirar una persona de un grupo sugerido.
     *
     * NO toca la base de datos.
     */
    public function quitar(
        array $simulacion,
        int $indice,
        int $personaId
    ): void {
        $borrador =
            $this->obtenerOInicializar(
                $simulacion
            );

        $gruposOriginales =
            data_get(
                $simulacion,
                'grupos',
                []
            );

        if (
            !array_key_exists(
                $indice,
                $gruposOriginales
            )
        ) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia seleccionada ya no existe.',
            ]);
        }

        $idsGrupo =
            collect(
                data_get(
                    $borrador,
                    "grupos.$indice",
                    []
                )
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->values();

        if (
            !$idsGrupo->contains(
                $personaId
            )
        ) {
            throw ValidationException::withMessages([
                'persona' =>
                    'La persona ya no pertenece a este borrador de grupo.',
            ]);
        }

        $borrador[
            'grupos'
        ][$indice] =
            $idsGrupo
                ->reject(
                    fn (int $id) =>
                        $id === $personaId
                )
                ->values()
                ->all();

        /*
         * La persona queda disponible para
         * reasignación manual.
         */
        $borrador[
            'disponibles'
        ] =
            collect(
                $borrador[
                    'disponibles'
                ] ?? []
            )
                ->push(
                    $personaId
                )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
                ->values()
                ->all();

        $this->guardar(
            $borrador
        );
    }


    /**
     * Agregar una persona que ya está disponible
     * a un grupo sugerido compatible.
     *
     * NO toca la base de datos.
     */
    public function agregar(
        array $simulacion,
        int $indice,
        int $personaId
    ): void {
        $borrador =
            $this->obtenerOInicializar(
                $simulacion
            );

        $gruposOriginales =
            data_get(
                $simulacion,
                'grupos',
                []
            );

        if (
            !array_key_exists(
                $indice,
                $gruposOriginales
            )
        ) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia seleccionada ya no existe.',
            ]);
        }

        $grupo =
            $gruposOriginales[
                $indice
            ];

        $disponibles =
            collect(
                $borrador[
                    'disponibles'
                ] ?? []
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->values();

        if (
            !$disponibles->contains(
                $personaId
            )
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'La persona ya no está disponible para reasignación.',
            ]);
        }

        $catalogo =
            $this->catalogoParticipantes(
                $simulacion
            );

        $persona =
            $catalogo->get(
                $personaId
            );

        if (!$persona) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'No fue posible localizar a la persona en la simulación.',
            ]);
        }

        if (
            (int) data_get(
                $persona,
                'plan_id',
                0
            )
            !==
            (int) data_get(
                $grupo,
                'plan_id',
                0
            )
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'La persona no es compatible con el plan de este grupo.',
            ]);
        }

        $idsGrupo =
            collect(
                data_get(
                    $borrador,
                    "grupos.$indice",
                    []
                )
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
                ->values();

        $cupoMaximo =
            max(
                1,
                (int) data_get(
                    $grupo,
                    'cupo_maximo',
                    25
                )
            );

        if (
            $idsGrupo->count()
            >= $cupoMaximo
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'El grupo ya alcanzó su cupo máximo.',
            ]);
        }

        if (
            $idsGrupo->contains(
                $personaId
            )
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'La persona ya pertenece a este grupo.',
            ]);
        }

        $borrador[
            'grupos'
        ][$indice] =
            $idsGrupo
                ->push(
                    $personaId
                )
                ->unique()
                ->values()
                ->all();

        $borrador[
            'disponibles'
        ] =
            $disponibles
                ->reject(
                    fn (int $id) =>
                        $id === $personaId
                )
                ->values()
                ->all();

        $this->guardar(
            $borrador
        );
    }


    /**
     * Buscar personas compatibles por matrícula
     * o nombre para moverlas a otro grupo sugerido.
     *
     * Trabaja únicamente sobre el borrador.
     */
    public function buscarCandidatos(
        array $simulacion,
        int $indice,
        string $termino
    ): Collection {
        $borrador =
            $this->obtenerOInicializar(
                $simulacion
            );

        $gruposOriginales =
            data_get(
                $simulacion,
                'grupos',
                []
            );

        if (
            !array_key_exists(
                $indice,
                $gruposOriginales
            )
        ) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia seleccionada ya no existe.',
            ]);
        }

        $grupoDestino =
            $gruposOriginales[
                $indice
            ];

        $planIdDestino =
            (int) data_get(
                $grupoDestino,
                'plan_id',
                0
            );

        /*
         * IDs que ya pertenecen al grupo destino.
         *
         * Nunca deben aparecer como candidatos.
         */
        $idsDestino =
            collect(
                data_get(
                    $borrador,
                    "grupos.$indice",
                    []
                )
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
                ->values();

        $catalogo =
            $this->catalogoParticipantes(
                $simulacion
            );

        /*
         * Registrar en qué grupo del borrador
         * se encuentra cada persona.
         */
        $origenes =
            collect();

        foreach (
            $borrador[
                'grupos'
            ] ?? []
            as $indiceOrigen => $personaIds
        ) {
            foreach (
                collect(
                    $personaIds
                )
                    ->map(
                        fn ($id) =>
                            (int) $id
                    )
                    ->filter()
                    ->unique()
                as $personaId
            ) {
                $origenes->put(
                    $personaId,
                    [
                        'tipo' =>
                            'grupo',

                        'indice' =>
                            (int) $indiceOrigen,

                        'numero' =>
                            (int) $indiceOrigen
                            + 1,
                    ]
                );
            }
        }

        /*
         * Personas disponibles para reasignación.
         *
         * Si por algún estado inconsistente una persona
         * estuviera también dentro de un grupo, conservamos
         * como origen el grupo y no lo sobrescribimos.
         */
        foreach (
            collect(
                $borrador[
                    'disponibles'
                ] ?? []
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
            as $personaId
        ) {
            if (
                !$origenes->has(
                    $personaId
                )
            ) {
                $origenes->put(
                    $personaId,
                    [
                        'tipo' =>
                            'disponible',

                        'indice' =>
                            null,

                        'numero' =>
                            null,
                    ]
                );
            }
        }

        /*
         * Normalizamos para poder buscar:
         *
         * José   => jose
         * JOSE   => jose
         */
        $terminoNormalizado =
            Str::lower(
                Str::ascii(
                    trim(
                        $termino
                    )
                )
            );

        if (
            $terminoNormalizado === ''
        ) {
            return collect();
        }

        return $catalogo
            ->filter(
                function (
                    array $participante,
                    $personaKey
                ) use (
                    $planIdDestino,
                    $idsDestino,
                    $origenes,
                    $terminoNormalizado
                ) {
                    $personaId =
                        (int) $personaKey;

                    /*
                     * Solamente personas del mismo plan.
                     */
                    if (
                        (int) data_get(
                            $participante,
                            'plan_id',
                            0
                        )
                        !== $planIdDestino
                    ) {
                        return false;
                    }

                    /*
                     * No mostrar a alguien que ya está
                     * dentro del grupo destino.
                     */
                    if (
                        $idsDestino->contains(
                            $personaId
                        )
                    ) {
                        return false;
                    }

                    /*
                     * Debe encontrarse todavía
                     * dentro del borrador actual.
                     */
                    if (
                        !$origenes->has(
                            $personaId
                        )
                    ) {
                        return false;
                    }

                    $matricula =
                        Str::lower(
                            Str::ascii(
                                (string) data_get(
                                    $participante,
                                    'matricula_gn',
                                    ''
                                )
                            )
                        );

                    $nombre =
                        Str::lower(
                            Str::ascii(
                                (string) data_get(
                                    $participante,
                                    'nombre',
                                    ''
                                )
                            )
                        );

                    return
                        str_contains(
                            $matricula,
                            $terminoNormalizado
                        )
                        ||
                        str_contains(
                            $nombre,
                            $terminoNormalizado
                        );
                }
            )
            ->map(
                function (
                    array $participante,
                    $personaKey
                ) use (
                    $origenes
                ) {
                    $personaId =
                        (int) $personaKey;

                    $origen =
                        $origenes->get(
                            $personaId,
                            []
                        );

                    return array_merge(
                        $participante,
                        [
                            'origen_tipo' =>
                                data_get(
                                    $origen,
                                    'tipo'
                                ),

                            'grupo_origen_indice' =>
                                data_get(
                                    $origen,
                                    'indice'
                                ),

                            'grupo_origen_numero' =>
                                data_get(
                                    $origen,
                                    'numero'
                                ),
                        ]
                    );
                }
            )
            ->sortBy(
                fn (
                    array $participante
                ) =>
                    Str::lower(
                        Str::ascii(
                            (string) data_get(
                                $participante,
                                'nombre',
                                ''
                            )
                        )
                    )
            )
            ->take(20)
            ->values();
    }


    /**
     * Mover una persona desde otro grupo sugerido
     * o desde disponibles hacia el grupo destino.
     *
     * NO toca la base de datos.
     */
    public function reasignar(
        array $simulacion,
        int $indice,
        int $personaId
    ): void {
        $borrador =
            $this->obtenerOInicializar(
                $simulacion
            );

        $gruposOriginales =
            data_get(
                $simulacion,
                'grupos',
                []
            );

        if (
            !array_key_exists(
                $indice,
                $gruposOriginales
            )
        ) {
            throw ValidationException::withMessages([
                'grupo' =>
                    'La sugerencia seleccionada ya no existe.',
            ]);
        }

        $grupoDestino =
            $gruposOriginales[
                $indice
            ];

        $catalogo =
            $this->catalogoParticipantes(
                $simulacion
            );

        $persona =
            $catalogo->get(
                $personaId
            );

        if (!$persona) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'No fue posible localizar a la persona.',
            ]);
        }

        /*
         * No permitimos cambiar a un plan
         * que no corresponde a la persona.
         */
        if (
            (int) data_get(
                $persona,
                'plan_id',
                0
            )
            !==
            (int) data_get(
                $grupoDestino,
                'plan_id',
                0
            )
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'La persona no es compatible con el plan de este grupo.',
            ]);
        }

        $idsDestino =
            collect(
                data_get(
                    $borrador,
                    "grupos.$indice",
                    []
                )
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
                ->values();

        if (
            $idsDestino->contains(
                $personaId
            )
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'La persona ya pertenece a este grupo.',
            ]);
        }

        $cupoMaximo =
            max(
                1,
                (int) data_get(
                    $grupoDestino,
                    'cupo_maximo',
                    25
                )
            );

        if (
            $idsDestino->count()
            >= $cupoMaximo
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'El grupo ya alcanzó su cupo máximo.',
            ]);
        }

        $disponibles =
            collect(
                $borrador[
                    'disponibles'
                ] ?? []
            )
                ->map(
                    fn ($id) =>
                        (int) $id
                )
                ->filter()
                ->unique()
                ->values();

        $estaEnDisponibles =
            $disponibles->contains(
                $personaId
            );

        $estaEnOtroGrupo =
            false;

        /*
         * Antes de moverlo comprobamos que siga
         * formando parte del borrador.
         */
        foreach (
            $borrador[
                'grupos'
            ] ?? []
            as $indiceOrigen => $personaIds
        ) {
            if (
                (int) $indiceOrigen
                === $indice
            ) {
                continue;
            }

            $idsOrigen =
                collect(
                    $personaIds
                )
                    ->map(
                        fn ($id) =>
                            (int) $id
                    )
                    ->filter()
                    ->unique()
                    ->values();

            if (
                $idsOrigen->contains(
                    $personaId
                )
            ) {
                $estaEnOtroGrupo =
                    true;

                break;
            }
        }

        if (
            !$estaEnDisponibles
            &&
            !$estaEnOtroGrupo
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'La persona ya no está disponible para reasignación.',
            ]);
        }

        /*
         * Quitar defensivamente a la persona
         * de CUALQUIER otro grupo.
         *
         * Esto garantiza que nunca pueda quedar
         * duplicada en dos sugerencias.
         */
        foreach (
            $borrador[
                'grupos'
            ] ?? []
            as $indiceOrigen => $personaIds
        ) {
            if (
                (int) $indiceOrigen
                === $indice
            ) {
                continue;
            }

            $borrador[
                'grupos'
            ][$indiceOrigen] =
                collect(
                    $personaIds
                )
                    ->map(
                        fn ($id) =>
                            (int) $id
                    )
                    ->reject(
                        fn (int $id) =>
                            $id === $personaId
                    )
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
        }

        /*
         * También quitar de disponibles,
         * si estaba allí.
         */
        $borrador[
            'disponibles'
        ] =
            $disponibles
                ->reject(
                    fn (int $id) =>
                        $id === $personaId
                )
                ->values()
                ->all();

        /*
         * Finalmente agregar al grupo destino.
         */
        $borrador[
            'grupos'
        ][$indice] =
            $idsDestino
                ->push(
                    $personaId
                )
                ->unique()
                ->values()
                ->all();

        $this->guardar(
            $borrador
        );
    }


    /**
     * Volver a la sugerencia generada
     * originalmente por el motor.
     */
    public function restaurar(
        array $simulacion
    ): void {
        $this->olvidar();

        $this->obtenerOInicializar(
            $simulacion
        );
    }


    /**
     * Eliminar el borrador manual.
     */
    public function olvidar(): void
    {
        session()->forget(
            self::SESSION_KEY
        );
    }


    /**
     * Recuperar borrador o crearlo.
     */
    private function obtenerOInicializar(
        array $simulacion
    ): array {
        $firma =
            $this->firma(
                $simulacion
            );

        $borrador =
            session()->get(
                self::SESSION_KEY
            );

        if (
            !is_array(
                $borrador
            )
            ||
            data_get(
                $borrador,
                'firma'
            ) !== $firma
        ) {
            $borrador =
                $this->crearBorrador(
                    $simulacion,
                    $firma
                );

            $this->guardar(
                $borrador
            );
        }

        return $borrador;
    }


    /**
     * Crear borrador inicial.
     */
    private function crearBorrador(
        array $simulacion,
        string $firma
    ): array {
        $grupos =
            collect(
                data_get(
                    $simulacion,
                    'grupos',
                    []
                )
            )
                ->map(
                    fn (
                        array $grupo
                    ) =>
                        collect(
                            data_get(
                                $grupo,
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
                            ->filter()
                            ->unique()
                            ->values()
                            ->all()
                )
                ->values()
                ->all();

        /*
         * Si alguna simulación tiene pendientes
         * compatibles, estarán disponibles para
         * reasignación.
         */
        $disponibles =
            collect(
                data_get(
                    $simulacion,
                    'pendientes',
                    []
                )
            )
                ->flatMap(
                    fn (
                        array $pendiente
                    ) =>
                        data_get(
                            $pendiente,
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
                ->filter()
                ->unique()
                ->values()
                ->all();

        return [
            'firma' =>
                $firma,

            'grupos' =>
                $grupos,

            'disponibles' =>
                $disponibles,
        ];
    }


    /**
     * Crear catálogo de participantes
     * de toda la simulación.
     */
    private function catalogoParticipantes(
        array $simulacion
    ): Collection {
        $deGrupos =
            collect(
                data_get(
                    $simulacion,
                    'grupos',
                    []
                )
            )
                ->flatMap(
                    fn (
                        array $grupo
                    ) =>
                        data_get(
                            $grupo,
                            'participantes',
                            []
                        )
                );

        $dePendientes =
            collect(
                data_get(
                    $simulacion,
                    'pendientes',
                    []
                )
            )
                ->flatMap(
                    fn (
                        array $pendiente
                    ) =>
                        data_get(
                            $pendiente,
                            'participantes',
                            []
                        )
                );

        return $deGrupos
            ->concat(
                $dePendientes
            )
            ->filter(
                fn ($participante) =>
                    is_array(
                        $participante
                    )
                    &&
                    (int) data_get(
                        $participante,
                        'persona_id',
                        0
                    ) > 0
            )
            ->keyBy(
                fn (
                    array $participante
                ) =>
                    (int) $participante[
                        'persona_id'
                    ]
            );
    }


    /**
     * Reconstruir participantes desde sus IDs.
     */
    private function participantesDesdeIds(
        Collection $ids,
        Collection $catalogo
    ): Collection {
        return $ids
            ->map(
                fn (int $id) =>
                    $catalogo->get(
                        $id
                    )
            )
            ->filter(
                fn ($participante) =>
                    is_array(
                        $participante
                    )
            )
            ->sort(
                function (
                    array $a,
                    array $b
                ) {
                    $prioridad =
                        (int) data_get(
                            $a,
                            'prioridad',
                            99
                        )
                        <=>
                        (int) data_get(
                            $b,
                            'prioridad',
                            99
                        );

                    if (
                        $prioridad !== 0
                    ) {
                        return
                            $prioridad;
                    }

                    $fechaA =
                        (string) (
                            data_get(
                                $a,
                                'fecha_vencimiento'
                            )
                            ?? '9999-12-31'
                        );

                    $fechaB =
                        (string) (
                            data_get(
                                $b,
                                'fecha_vencimiento'
                            )
                            ?? '9999-12-31'
                        );

                    $fecha =
                        strcmp(
                            $fechaA,
                            $fechaB
                        );

                    if (
                        $fecha !== 0
                    ) {
                        return
                            $fecha;
                    }

                    return strcmp(
                        mb_strtolower(
                            (string) data_get(
                                $a,
                                'nombre',
                                ''
                            )
                        ),
                        mb_strtolower(
                            (string) data_get(
                                $b,
                                'nombre',
                                ''
                            )
                        )
                    );
                }
            )
            ->values();
    }


    /**
     * Saber si el usuario modificó
     * manualmente la sugerencia.
     *
     * El orden interno de las personas
     * no representa una modificación.
     */
    private function estaModificado(
        array $simulacion,
        array $borrador
    ): bool {
        $original =
            $this->crearBorrador(
                $simulacion,
                $this->firma(
                    $simulacion
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Normalizar grupos
        |--------------------------------------------------------------------------
        |
        | Ejemplo:
        |
        | [1, 2]
        | [2, 1]
        |
        | contienen las mismas personas y por lo tanto
        | representan exactamente la misma composición.
        |
        */
        $normalizarGrupos =
            static function (
                array $grupos
            ): array {
                return collect(
                    $grupos
                )
                    ->map(
                        static function (
                            $ids
                        ): array {
                            return collect(
                                is_array($ids)
                                    ? $ids
                                    : []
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
                                ->values()
                                ->all();
                        }
                    )
                    ->values()
                    ->all();
            };

        /*
        |--------------------------------------------------------------------------
        | Normalizar disponibles
        |--------------------------------------------------------------------------
        */
        $normalizarDisponibles =
            static function (
                array $ids
            ): array {
                return collect(
                    $ids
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
                    ->values()
                    ->all();
            };

        $gruposOriginales =
            $normalizarGrupos(
                $original[
                    'grupos'
                ] ?? []
            );

        $gruposBorrador =
            $normalizarGrupos(
                $borrador[
                    'grupos'
                ] ?? []
            );

        $disponiblesOriginales =
            $normalizarDisponibles(
                $original[
                    'disponibles'
                ] ?? []
            );

        $disponiblesBorrador =
            $normalizarDisponibles(
                $borrador[
                    'disponibles'
                ] ?? []
            );

        return
            $gruposOriginales
            !==
            $gruposBorrador
            ||
            $disponiblesOriginales
            !==
            $disponiblesBorrador;
    }


    /**
     * Identificar la simulación.
     *
     * Si el motor genera una nueva,
     * el borrador anterior se descarta.
     */
    private function firma(
        array $simulacion
    ): string {
        $estructura = [
            'grupos' =>
                collect(
                    data_get(
                        $simulacion,
                        'grupos',
                        []
                    )
                )
                    ->map(
                        fn (
                            array $grupo
                        ) => [
                            'plan_id' =>
                                (int) data_get(
                                    $grupo,
                                    'plan_id',
                                    0
                                ),

                            'personas' =>
                                collect(
                                    data_get(
                                        $grupo,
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
                                    ->values()
                                    ->all(),
                        ]
                    )
                    ->values()
                    ->all(),

            'pendientes' =>
                collect(
                    data_get(
                        $simulacion,
                        'pendientes',
                        []
                    )
                )
                    ->flatMap(
                        fn (
                            array $pendiente
                        ) =>
                            data_get(
                                $pendiente,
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
                    ->values()
                    ->all(),
        ];

        return hash(
            'sha256',
            json_encode(
                $estructura,
                JSON_THROW_ON_ERROR
            )
        );
    }


    /**
     * Guardar borrador en sesión.
     */
    private function guardar(
        array $borrador
    ): void {
        session()->put(
            self::SESSION_KEY,
            $borrador
        );
    }
}