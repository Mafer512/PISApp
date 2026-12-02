<?php

namespace App\Services;

use App\Models\AdscripcionPersonal;
use App\Models\Persona;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportacionListaPersistenciaService
{
    /**
     * Guardar los participantes válidos de una lista operativa.
     *
     * NO importa capacitaciones históricas.
     * NO modifica personas inactivas.
     * NO resuelve conflictos automáticamente.
     */
    public function importar(
        array $resultadoLista,
        array $cruceLista
    ): array {
        $personasExcel =
            collect(
                $resultadoLista['personas'] ?? []
            )
                ->keyBy(
                    fn (array $persona) =>
                        (string) (
                            $persona['fila_excel']
                            ?? ''
                        )
                );

        $resultadosCruce =
            $cruceLista[
                'personas'
            ]
            ?? [];

        $catalogos =
            $this->cargarCatalogos();

        $resumen = [
            'total' => 0,
            'existentes' => 0,
            'creadas' => 0,
            'omitidas' => 0,
            'persona_ids' => [],
            'errores' => [],
        ];

        DB::transaction(
            function () use (
                $resultadosCruce,
                $personasExcel,
                $catalogos,
                &$resumen
            ) {
                foreach (
                    $resultadosCruce
                    as $cruce
                ) {
                    $resumen['total']++;

                    $estado =
                        $cruce[
                            'estado'
                        ]
                        ?? null;

                    /*
                    |--------------------------------------------------------------------------
                    | Inactivos y conflictos NO avanzan
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $estado === 'inactivo'
                        ||
                        $estado === 'conflicto'
                    ) {
                        $resumen[
                            'omitidas'
                        ]++;

                        $resumen[
                            'errores'
                        ][] = [
                            'estado' =>
                                $estado,

                            'nombre' =>
                                data_get(
                                    $cruce,
                                    'excel.nombre'
                                ),

                            'matricula' =>
                                data_get(
                                    $cruce,
                                    'excel.matricula'
                                ),

                            'mensaje' =>
                                $cruce[
                                    'mensaje'
                                ]
                                ?? 'El participante requiere revisión.',
                        ];

                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Persona ya existente
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $estado === 'existente'
                    ) {
                        $personaId =
                            (int) (
                                $cruce[
                                    'persona_id'
                                ]
                                ?? 0
                            );

                        if (
                            $personaId <= 0
                        ) {
                            $resumen[
                                'omitidas'
                            ]++;

                            continue;
                        }

                        $persona =
                            Persona::query()
                                ->find(
                                    $personaId
                                );

                        if (
                            !$persona
                            ||
                            $persona->activo !== true
                        ) {
                            $resumen[
                                'omitidas'
                            ]++;

                            continue;
                        }

                        $resumen[
                            'existentes'
                        ]++;

                        $resumen[
                            'persona_ids'
                        ][] =
                            (int) $persona->id;

                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Persona nueva
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $estado !== 'nuevo'
                    ) {
                        $resumen[
                            'omitidas'
                        ]++;

                        continue;
                    }

                    $registro =
                        $cruce[
                            'excel'
                        ]
                        ?? null;

                    if (
                        !is_array(
                            $registro
                        )
                    ) {
                        $resumen[
                            'omitidas'
                        ]++;

                        continue;
                    }

                    $persona =
                        $this->crearPersona(
                            $registro,
                            $catalogos
                        );

                    if (
                        !$persona
                    ) {
                        $resumen[
                            'omitidas'
                        ]++;

                        $resumen[
                            'errores'
                        ][] = [
                            'estado' =>
                                'nuevo',

                            'nombre' =>
                                $registro[
                                    'nombre'
                                ]
                                ?? null,

                            'matricula' =>
                                $registro[
                                    'matricula'
                                ]
                                ?? null,

                            'mensaje' =>
                                'No fue posible crear automáticamente a este participante.',
                        ];

                        continue;
                    }

                    $this->crearAdscripcion(
                        $persona,
                        $registro,
                        $catalogos
                    );

                    $resumen[
                        'creadas'
                    ]++;

                    $resumen[
                        'persona_ids'
                    ][] =
                        (int) $persona->id;
                }
            }
        );

        $resumen[
            'persona_ids'
        ] =
            collect(
                $resumen[
                    'persona_ids'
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
                ->values()
                ->all();

        return $resumen;
    }

    /**
     * Crear participante nuevo.
     *
     * Por seguridad, por ahora solo se crea automáticamente
     * cuando la compañía identifica claramente a Guardia Nacional.
     */
    private function crearPersona(
        array $registro,
        array $catalogos
    ): ?Persona {
        $nombre =
            $this->texto(
                $registro[
                    'nombre'
                ]
                ?? null
            );

        $matricula =
            $this->texto(
                $registro[
                    'matricula'
                ]
                ?? null
            );

        $curp =
            $this->texto(
                $registro[
                    'curp'
                ]
                ?? null
            );

        if (
            $nombre === null
            ||
            $matricula === null
        ) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Verificar que sea GN
        |--------------------------------------------------------------------------
        */

        if (
            !$this->esGuardiaNacional(
                $registro
            )
        ) {
            return null;
        }

        $escolaridadCodigo =
            $this->determinarEscolaridad(
                $registro[
                    'estudios'
                ]
                ?? null
            );

        if (
            $escolaridadCodigo === null
        ) {
            return null;
        }

        $escolaridadId =
            $catalogos[
                'escolaridades'
            ][
                $escolaridadCodigo
            ]
            ?? null;

        $tipoPersonalId =
            $catalogos[
                'tipos_personal'
            ][
                'GN_AVSEC'
            ]
            ?? null;

        $clasificacionId =
            $catalogos[
                'clasificaciones'
            ][
                'SEGURIDAD'
            ]
            ?? null;

        if (
            !$escolaridadId
            ||
            !$tipoPersonalId
            ||
            !$clasificacionId
        ) {
            throw new RuntimeException(
                'No están disponibles los catálogos necesarios para crear participantes.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | No se adivinan apellidos
        |--------------------------------------------------------------------------
        */

        return Persona::create([
            'tipo_personal_id' =>
                $tipoPersonalId,

            'clasificacion_personal_id' =>
                $clasificacionId,

            'escolaridad_id' =>
                $escolaridadId,

            'nombres' =>
                $nombre,

            'apellido_paterno' =>
                '',

            'apellido_materno' =>
                null,

            'curp' =>
                $curp,

            'numero_empleado' =>
                null,

            'matricula_gn' =>
                $matricula,

            'activo' =>
                true,
        ]);
    }

    /**
     * Crear adscripción actual si corresponde.
     */
    private function crearAdscripcion(
        Persona $persona,
        array $registro,
        array $catalogos
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Si ya tiene adscripción actual no se altera
        |--------------------------------------------------------------------------
        */

        $actual =
            AdscripcionPersonal::query()
                ->where(
                    'persona_id',
                    $persona->id
                )
                ->where(
                    'es_actual',
                    true
                )
                ->exists();

        if (
            $actual
        ) {
            return;
        }

        $perfilCodigo =
            $this->determinarPerfilCodigo(
                $registro[
                    'perfil'
                ]
                ?? null
            );

        if (
            $perfilCodigo === null
        ) {
            return;
        }

        $perfilId =
            $catalogos[
                'perfiles'
            ][
                $perfilCodigo
            ]
            ?? null;

        $organizacionId =
            $catalogos[
                'organizaciones'
            ][
                'GN'
            ]
            ?? null;

        if (
            !$perfilId
            ||
            !$organizacionId
        ) {
            return;
        }

        AdscripcionPersonal::create([
            'persona_id' =>
                $persona->id,

            'organizacion_id' =>
                $organizacionId,

            'area_id' =>
                null,

            'perfil_id' =>
                $perfilId,

            'puesto' =>
                null,

            'fecha_inicio' =>
                null,

            'fecha_fin' =>
                null,

            'es_actual' =>
                true,
        ]);
    }

    /**
     * Determinar si la relación corresponde claramente a GN.
     */
    private function esGuardiaNacional(
        array $registro
    ): bool {
        $valores = [
            $registro[
                'compania'
            ]
            ?? null,

            $registro[
                'organizacion'
            ]
            ?? null,
        ];

        foreach (
            $valores
            as $valor
        ) {
            $texto =
                $this->normalizarComparacion(
                    $valor
                );

            if (
                $texto === ''
            ) {
                continue;
            }

            if (
                $texto === 'GN'
                ||
                str_contains(
                    $texto,
                    'GUARDIA NACIONAL'
                )
            ) {
                return true;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Matrículas GN conocidas
        |--------------------------------------------------------------------------
        |
        | En las relaciones actuales muchas matrículas vienen como Dxxxxxxx.
        |
        | No usamos este patrón por sí solo para organizaciones desconocidas.
        |
        */

        return false;
    }

    /**
     * Perfil del participante.
     */
    private function determinarPerfilCodigo(
        mixed $valor
    ): ?string {
        $texto =
            $this->normalizarComparacion(
                $valor
            );

        if (
            $texto === ''
        ) {
            return null;
        }

        if (
            str_contains(
                $texto,
                'COORDINADOR'
            )
        ) {
            return 'COORDINADOR';
        }

        if (
            str_contains(
                $texto,
                'SUPERVISOR'
            )
        ) {
            return 'SUPERVISOR';
        }

        if (
            str_contains(
                $texto,
                'INSPECTOR'
            )
        ) {
            return 'INSPECTOR';
        }

        if (
            str_contains(
                $texto,
                'GUARDIA'
            )
        ) {
            return 'GUARDIA';
        }

        if (
            str_contains(
                $texto,
                'AUDITOR'
            )
        ) {
            return 'AUDITOR';
        }

        if (
            str_contains(
                $texto,
                'AVSEC'
            )
        ) {
            return 'AVSEC';
        }

        return null;
    }

    /**
     * Escolaridad.
     */
    private function determinarEscolaridad(
        mixed $valor
    ): ?string {
        $texto =
            $this->normalizarComparacion(
                $valor
            );

        if (
            $texto === ''
        ) {
            return null;
        }

        if (
            str_contains(
                $texto,
                'LICENCIATURA'
            )
            ||
            str_contains(
                $texto,
                'INGENIERIA'
            )
            ||
            str_contains(
                $texto,
                'MAESTRIA'
            )
            ||
            str_contains(
                $texto,
                'DOCTORADO'
            )
        ) {
            return 'LICENCIATURA';
        }

        if (
            str_contains(
                $texto,
                'BACHILLERATO'
            )
            ||
            str_contains(
                $texto,
                'PREPARATORIA'
            )
        ) {
            return 'BACHILLERATO';
        }

        if (
            str_contains(
                $texto,
                'SECUNDARIA'
            )
        ) {
            return 'SECUNDARIA';
        }

        if (
            str_contains(
                $texto,
                'PRIMARIA'
            )
            ||
            str_contains(
                $texto,
                'SIN SECUNDARIA'
            )
        ) {
            return 'SIN_SECUNDARIA';
        }

        return null;
    }

    /**
     * Catálogos necesarios.
     */
    private function cargarCatalogos(): array
    {
        return [
            'tipos_personal' =>
                DB::table(
                    'tipos_personal'
                )
                    ->pluck(
                        'id',
                        'codigo'
                    )
                    ->all(),

            'clasificaciones' =>
                DB::table(
                    'clasificaciones_personal'
                )
                    ->pluck(
                        'id',
                        'codigo'
                    )
                    ->all(),

            'escolaridades' =>
                DB::table(
                    'escolaridades'
                )
                    ->pluck(
                        'id',
                        'codigo'
                    )
                    ->all(),

            'perfiles' =>
                DB::table(
                    'perfiles'
                )
                    ->pluck(
                        'id',
                        'codigo'
                    )
                    ->all(),

            'organizaciones' =>
                DB::table(
                    'organizaciones'
                )
                    ->pluck(
                        'id',
                        'codigo'
                    )
                    ->all(),
        ];
    }

    /**
     * Texto limpio.
     */
    private function texto(
        mixed $valor
    ): ?string {
        if (
            $valor === null
        ) {
            return null;
        }

        $texto =
            trim(
                (string) $valor
            );

        if (
            $texto === ''
        ) {
            return null;
        }

        return mb_strtoupper(
            preg_replace(
                '/\s+/u',
                ' ',
                $texto
            )
            ?? $texto,
            'UTF-8'
        );
    }

    /**
     * Texto para comparación.
     */
    private function normalizarComparacion(
        mixed $valor
    ): string {
        if (
            $valor === null
        ) {
            return '';
        }

        $texto =
            mb_strtoupper(
                trim(
                    (string) $valor
                ),
                'UTF-8'
            );

        $texto =
            strtr(
                $texto,
                [
                    'Á' => 'A',
                    'É' => 'E',
                    'Í' => 'I',
                    'Ó' => 'O',
                    'Ú' => 'U',
                    'Ü' => 'U',
                ]
            );

        return preg_replace(
            '/\s+/u',
            ' ',
            $texto
        )
        ?? $texto;
    }
}