<?php

namespace App\Services;

use App\Models\AdscripcionPersonal;
use App\Models\CapacitacionHistorica;
use App\Models\Persona;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportacionHistoricaPersistenciaService
{
    /*
    |--------------------------------------------------------------------------
    | Mapeo Excel -> catálogo real de cursos de PISApp
    |--------------------------------------------------------------------------
    */

    private const CURSOS = [
        'ITC' => 'TRONCO_COMUN',
        'RTC' => 'TRONCO_COMUN',

        'IGS' => 'GUARDIA_SEGURIDAD',
        'RGS' => 'GUARDIA_SEGURIDAD',

        'IPYV' => 'INSPECTOR_PEATONAL',
        'RPYV' => 'INSPECTOR_PEATONAL',

        'IXQM' => 'PASAJEROS_EQUIPAJE_MANO',
        'RXQM' => 'PASAJEROS_EQUIPAJE_MANO',

        'IXQD' => 'EQUIPAJE_DOCUMENTADO',
        'RXQD' => 'EQUIPAJE_DOCUMENTADO',

        'ICCTV' => 'CCTV',
        'RCCTV' => 'CCTV',

        'IS' => 'SUPERVISOR_SEGURIDAD',
        'RS' => 'SUPERVISOR_SEGURIDAD',

        'IC' => 'COORDINADOR_SEGURIDAD',
        'RC' => 'COORDINADOR_SEGURIDAD',
    ];

    /**
     * Importar el resultado producido por
     * ImportacionHistoricaService.
     */
    public function importar(
        array $resultado,
        string $nombreArchivo
    ): array {
        $catalogos = $this->cargarCatalogos();

        $estadoMatriculas =
            $this->determinarEstadoMatriculas(
                $resultado['personas'] ?? []
            );

        $resumen = [
            'personas_creadas' => 0,
            'personas_existentes' => 0,
            'personas_omitidas' => 0,

            'capacitaciones_creadas' => 0,
            'capacitaciones_existentes' => 0,
            'capacitaciones_omitidas' => 0,

            /*
            |--------------------------------------------------------------------------
            | Preparación para grupos
            |--------------------------------------------------------------------------
            */

            'personas_importadas' => [],
            'personas_con_perfil' => 0,
            'personas_sin_perfil' => 0,
            'adscripciones_creadas' => 0,
            'adscripciones_actualizadas' => 0,
            'perfiles_en_conflicto' => 0,

            'errores' => [],
        ];

        DB::transaction(
            function () use (
                $resultado,
                $nombreArchivo,
                $catalogos,
                $estadoMatriculas,
                &$resumen
            ) {
                foreach (
                    $resultado['personas'] ?? []
                    as $registro
                ) {
                    $matricula =
                        $this->normalizarTexto(
                            $registro['matricula'] ?? null
                        );

                    /*
                    |--------------------------------------------------------------------------
                    | Sin matrícula no podemos identificar a la persona
                    |--------------------------------------------------------------------------
                    */

                    if ($matricula === null) {
                        $resumen['personas_omitidas']++;

                        $resumen['errores'][] = [
                            'hoja' =>
                                $registro['hoja'] ?? null,

                            'fila' =>
                                $registro['fila_excel'] ?? null,

                            'mensaje' =>
                                'Persona omitida porque no tiene matrícula.',
                        ];

                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Buscar persona existente
                    |--------------------------------------------------------------------------
                    */

                    $persona =
                        Persona::query()
                            ->where(
                                'matricula_gn',
                                $matricula
                            )
                            ->first();

                    if ($persona) {
                        $resumen[
                            'personas_existentes'
                        ]++;

                        /*
                         * No reemplazamos nombres, escolaridad,
                         * clasificación ni otros datos de una
                         * persona que ya existe.
                         *
                         * Solo sincronizamos el estado activo
                         * utilizando el conjunto completo del Excel.
                         */

                        $activo =
                            $estadoMatriculas[
                                $matricula
                            ]
                            ?? $persona->activo;

                        if (
                            (bool) $persona->activo
                            !==
                            (bool) $activo
                        ) {
                            $persona->update([
                                'activo' =>
                                    $activo,
                            ]);

                            $persona->refresh();
                        }
                    } else {
                        /*
                        |--------------------------------------------------------------------------
                        | Crear persona nueva
                        |--------------------------------------------------------------------------
                        */

                        $persona =
                            $this->crearPersona(
                                $registro,
                                $matricula,
                                $estadoMatriculas[
                                    $matricula
                                ] ?? true,
                                $catalogos
                            );

                        if (!$persona) {
                            $resumen[
                                'personas_omitidas'
                            ]++;

                            $resumen['errores'][] = [
                                'hoja' =>
                                    $registro[
                                        'hoja'
                                    ] ?? null,

                                'fila' =>
                                    $registro[
                                        'fila_excel'
                                    ] ?? null,

                                'matricula' =>
                                    $matricula,

                                'mensaje' =>
                                    'No fue posible determinar la escolaridad de la persona.',
                            ];

                            continue;
                        }

                        $resumen[
                            'personas_creadas'
                        ]++;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Preparar adscripción y perfil
                    |--------------------------------------------------------------------------
                    */

                    $resultadoAdscripcion =
                        $this->asegurarAdscripcion(
                            $persona,
                            $registro,
                            $catalogos
                        );

                    if (
                        $resultadoAdscripcion[
                            'tiene_perfil'
                        ]
                    ) {
                        $resumen[
                            'personas_con_perfil'
                        ]++;
                    } else {
                        $resumen[
                            'personas_sin_perfil'
                        ]++;
                    }

                    if (
                        $resultadoAdscripcion[
                            'accion'
                        ]
                        === 'creada'
                    ) {
                        $resumen[
                            'adscripciones_creadas'
                        ]++;
                    }

                    if (
                        $resultadoAdscripcion[
                            'accion'
                        ]
                        === 'actualizada'
                    ) {
                        $resumen[
                            'adscripciones_actualizadas'
                        ]++;
                    }

                    if (
                        $resultadoAdscripcion[
                            'conflicto_perfil'
                        ]
                    ) {
                        $resumen[
                            'perfiles_en_conflicto'
                        ]++;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Registrar persona de esta importación
                    |--------------------------------------------------------------------------
                    |
                    | Utilizamos persona_id como llave temporal para evitar
                    | duplicarla si la matrícula aparece en varias hojas.
                    |
                    */

                    $personaImportada = [
                        'persona_id' =>
                            (int) $persona->id,

                        'matricula' =>
                            $matricula,

                        'perfil_excel' =>
                            $resultadoAdscripcion[
                                'perfil_excel'
                            ],

                        'perfil_codigo' =>
                            $resultadoAdscripcion[
                                'perfil_codigo'
                            ],

                        'perfil_id' =>
                            $resultadoAdscripcion[
                                'perfil_id'
                            ],

                        'perfil_actual_id' =>
                            $resultadoAdscripcion[
                                'perfil_actual_id'
                            ],

                        'perfil_coincide' =>
                            $resultadoAdscripcion[
                                'perfil_coincide'
                            ],

                        'adscripcion_accion' =>
                            $resultadoAdscripcion[
                                'accion'
                            ],

                        'activo' =>
                            (bool) (
                                $estadoMatriculas[
                                    $matricula
                                ]
                                ?? $persona->activo
                            ),

                        'hoja' =>
                            $registro[
                                'hoja'
                            ] ?? null,

                        'estado_origen' =>
                            $registro[
                                'estado_origen'
                            ] ?? null,

                        'registro_activo' =>
                            (
                                $registro[
                                    'activo_sugerido'
                                ] ?? false
                            )
                            === true,
                    ];

                    $personaId =
                        (int) $persona->id;

                    /*
                     * Si la misma matrícula aparece en varias hojas,
                     * damos preferencia al registro activo.
                     */

                    if (
                        !array_key_exists(
                            $personaId,
                            $resumen[
                                'personas_importadas'
                            ]
                        )
                    ) {
                        $resumen[
                            'personas_importadas'
                        ][
                            $personaId
                        ] = $personaImportada;
                    } else {
                        $actual =
                            $resumen[
                                'personas_importadas'
                            ][
                                $personaId
                            ];

                        if (
                            $personaImportada[
                                'registro_activo'
                            ]
                            &&
                            !(
                                $actual[
                                    'registro_activo'
                                ] ?? false
                            )
                        ) {
                            $resumen[
                                'personas_importadas'
                            ][
                                $personaId
                            ] = $personaImportada;
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Capacitaciones históricas
                    |--------------------------------------------------------------------------
                    */

                    foreach (
                        $registro[
                            'capacitaciones'
                        ] ?? []
                        as $capacitacion
                    ) {
                        /*
                         * Si el analizador marcó el bloque
                         * como dudoso, no se importa.
                         */

                        if (
                            (
                                $capacitacion[
                                    'requiere_revision'
                                ] ?? false
                            )
                            === true
                        ) {
                            $resumen[
                                'capacitaciones_omitidas'
                            ]++;

                            continue;
                        }

                        $resultadoCapacitacion =
                            $this
                                ->guardarCapacitacion(
                                    $persona,
                                    $capacitacion,
                                    $registro,
                                    $nombreArchivo,
                                    $catalogos
                                );

                        if (
                            $resultadoCapacitacion
                            === 'creada'
                        ) {
                            $resumen[
                                'capacitaciones_creadas'
                            ]++;
                        } elseif (
                            $resultadoCapacitacion
                            === 'existente'
                        ) {
                            $resumen[
                                'capacitaciones_existentes'
                            ]++;
                        } else {
                            $resumen[
                                'capacitaciones_omitidas'
                            ]++;
                        }
                    }
                }
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Convertir personas_importadas nuevamente en lista normal
        |--------------------------------------------------------------------------
        */

        $resumen[
            'personas_importadas'
        ] = array_values(
            $resumen[
                'personas_importadas'
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Recalcular contadores únicos de preparación
        |--------------------------------------------------------------------------
        |
        | Una misma persona puede aparecer más de una vez en el Excel.
        | Para estos contadores finales utilizamos únicamente la lista única.
        |
        */

        $resumen[
            'personas_con_perfil'
        ] = count(
            array_filter(
                $resumen[
                    'personas_importadas'
                ],
                fn (array $persona) =>
                    !empty(
                        $persona[
                            'perfil_actual_id'
                        ]
                    )
            )
        );

        $resumen[
            'personas_sin_perfil'
        ] =
            count(
                $resumen[
                    'personas_importadas'
                ]
            )
            -
            $resumen[
                'personas_con_perfil'
            ];

        return $resumen;
    }

    /**
     * Crear una persona que todavía
     * no existe en PISApp.
     */
    private function crearPersona(
        array $registro,
        string $matricula,
        bool $activo,
        array $catalogos
    ): ?Persona {
        $escolaridadCodigo =
            $this->determinarEscolaridad(
                $registro[
                    'estudios'
                ] ?? null
            );

        if (
            $escolaridadCodigo
            === null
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

        if (!$escolaridadId) {
            return null;
        }

        $clasificacionCodigo =
            $this->determinarClasificacion(
                $registro
            );

        $clasificacionId =
            $catalogos[
                'clasificaciones'
            ][
                $clasificacionCodigo
            ]
            ?? null;

        $tipoPersonalId =
            $catalogos[
                'tipos_personal'
            ][
                'GN_AVSEC'
            ]
            ?? null;

        if (
            !$tipoPersonalId
            ||
            !$clasificacionId
        ) {
            throw new RuntimeException(
                'No están disponibles los catálogos necesarios para importar personal.'
            );
        }

        /*
         * El Excel histórico trae el nombre completo
         * en una sola columna.
         *
         * No intentamos adivinar apellidos.
         */

        $nombreCompleto =
            trim(
                (string) (
                    $registro[
                        'nombre'
                    ]
                    ?? ''
                )
            );

        if (
            $nombreCompleto
            === ''
        ) {
            return null;
        }

        return Persona::create([
            'tipo_personal_id' =>
                $tipoPersonalId,

            'clasificacion_personal_id' =>
                $clasificacionId,

            'escolaridad_id' =>
                $escolaridadId,

            'nombres' =>
                $nombreCompleto,

            'apellido_paterno' =>
                '',

            'apellido_materno' =>
                null,

            'curp' =>
                null,

            'numero_empleado' =>
                null,

            'matricula_gn' =>
                $matricula,

            'activo' =>
                $activo,
        ]);
    }

    /**
     * Crear o completar una adscripción
     * utilizando el perfil encontrado en el Excel.
     *
     * No sobrescribimos una adscripción actual
     * que ya tenga un perfil distinto.
     */
    private function asegurarAdscripcion(
        Persona $persona,
        array $registro,
        array $catalogos
    ): array {
        $perfilExcel =
            $this->normalizarTexto(
                $registro[
                    'perfil'
                ] ?? null
            );

        $perfilCodigo =
            $this->determinarPerfilCodigo(
                $registro[
                    'perfil'
                ] ?? null
            );

        $perfilExcelId =
            $perfilCodigo !== null
                ? (
                    $catalogos[
                        'perfiles'
                    ][
                        $perfilCodigo
                    ]
                    ?? null
                )
                : null;

        /*
        |--------------------------------------------------------------------------
        | Adscripción actual existente
        |--------------------------------------------------------------------------
        */

        $adscripcion =
            AdscripcionPersonal::query()
                ->where(
                    'persona_id',
                    $persona->id
                )
                ->where(
                    'es_actual',
                    true
                )
                ->orderByDesc(
                    'id'
                )
                ->first();

        /*
        |--------------------------------------------------------------------------
        | Ya tiene adscripción
        |--------------------------------------------------------------------------
        */

        if ($adscripcion) {
            /*
             * Si la adscripción existe pero todavía no tiene perfil,
             * podemos completar ese dato con el Excel.
             */

            if (
                $adscripcion->perfil_id === null
                &&
                $perfilExcelId !== null
            ) {
                $adscripcion->update([
                    'perfil_id' =>
                        $perfilExcelId,
                ]);

                return [
                    'accion' =>
                        'actualizada',

                    'tiene_perfil' =>
                        true,

                    'perfil_excel' =>
                        $perfilExcel,

                    'perfil_codigo' =>
                        $perfilCodigo,

                    'perfil_id' =>
                        $perfilExcelId,

                    'perfil_actual_id' =>
                        (int) $perfilExcelId,

                    'perfil_coincide' =>
                        true,

                    'conflicto_perfil' =>
                        false,
                ];
            }

            $perfilActualId =
                $adscripcion->perfil_id !== null
                    ? (int) $adscripcion->perfil_id
                    : null;

            $perfilCoincide =
                $perfilExcelId !== null
                &&
                $perfilActualId !== null
                &&
                (int) $perfilExcelId
                ===
                (int) $perfilActualId;

            $conflictoPerfil =
                $perfilExcelId !== null
                &&
                $perfilActualId !== null
                &&
                (int) $perfilExcelId
                !==
                (int) $perfilActualId;

            /*
             * Si ya existe un perfil distinto,
             * respetamos el dato actual de PISApp.
             */

            return [
                'accion' =>
                    'existente',

                'tiene_perfil' =>
                    $perfilActualId !== null,

                'perfil_excel' =>
                    $perfilExcel,

                'perfil_codigo' =>
                    $perfilCodigo,

                'perfil_id' =>
                    $perfilExcelId,

                'perfil_actual_id' =>
                    $perfilActualId,

                'perfil_coincide' =>
                    $perfilCoincide,

                'conflicto_perfil' =>
                    $conflictoPerfil,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | No existe adscripción actual
        |--------------------------------------------------------------------------
        |
        | Sin un perfil reconocible no inventamos una adscripción.
        |
        */

        if (
            $perfilExcelId
            === null
        ) {
            return [
                'accion' =>
                    'sin_perfil',

                'tiene_perfil' =>
                    false,

                'perfil_excel' =>
                    $perfilExcel,

                'perfil_codigo' =>
                    $perfilCodigo,

                'perfil_id' =>
                    null,

                'perfil_actual_id' =>
                    null,

                'perfil_coincide' =>
                    false,

                'conflicto_perfil' =>
                    false,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Organización Guardia Nacional
        |--------------------------------------------------------------------------
        */

        $organizacionId =
            $catalogos[
                'organizaciones'
            ][
                'GN'
            ]
            ?? null;

        if (!$organizacionId) {
            throw new RuntimeException(
                'No está disponible la organización GN necesaria para crear la adscripción del personal importado.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Crear adscripción
        |--------------------------------------------------------------------------
        |
        | fecha_inicio queda NULL porque el archivo histórico
        | no indica cuándo comenzó realmente esa adscripción.
        |
        */

        AdscripcionPersonal::create([
            'persona_id' =>
                $persona->id,

            'organizacion_id' =>
                $organizacionId,

            'area_id' =>
                null,

            'perfil_id' =>
                $perfilExcelId,

            'puesto' =>
                null,

            'fecha_inicio' =>
                null,

            'fecha_fin' =>
                null,

            'es_actual' =>
                true,
        ]);

        return [
            'accion' =>
                'creada',

            'tiene_perfil' =>
                true,

            'perfil_excel' =>
                $perfilExcel,

            'perfil_codigo' =>
                $perfilCodigo,

            'perfil_id' =>
                (int) $perfilExcelId,

            'perfil_actual_id' =>
                (int) $perfilExcelId,

            'perfil_coincide' =>
                true,

            'conflicto_perfil' =>
                false,
        ];
    }

    /**
     * Convertir el texto de perfil del Excel
     * a los códigos reales del catálogo PISApp.
     */
    private function determinarPerfilCodigo(
        mixed $valor
    ): ?string {
        if (
            $valor === null
        ) {
            return null;
        }

        $texto =
            $this->normalizarComparacion(
                (string) $valor
            );

        if (
            $texto === ''
        ) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Perfiles de mayor nivel primero
        |--------------------------------------------------------------------------
        */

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
     * Guardar una capacitación histórica.
     */
    private function guardarCapacitacion(
        Persona $persona,
        array $capacitacion,
        array $registroPersona,
        string $nombreArchivo,
        array $catalogos
    ): string {
        $codigoExcel =
            strtoupper(
                trim(
                    (string) (
                        $capacitacion[
                            'codigo_excel'
                        ]
                        ?? ''
                    )
                )
            );

        $codigoCurso =
            self::CURSOS[
                $codigoExcel
            ]
            ?? null;

        if (
            $codigoCurso === null
        ) {
            return 'omitida';
        }

        $cursoId =
            $catalogos[
                'cursos'
            ][
                $codigoCurso
            ]
            ?? null;

        if (!$cursoId) {
            return 'omitida';
        }

        $modalidadTexto =
            strtoupper(
                trim(
                    (string) (
                        $capacitacion[
                            'modalidad'
                        ]
                        ?? ''
                    )
                )
            );

        $codigoModalidad =
            match ($modalidadTexto) {
                'INICIAL' =>
                    'INICIAL',

                'RECURRENTE' =>
                    'RECURRENTE',

                default =>
                    null,
            };

        if (
            $codigoModalidad === null
        ) {
            return 'omitida';
        }

        $modalidadId =
            $catalogos[
                'modalidades'
            ][
                $codigoModalidad
            ]
            ?? null;

        if (!$modalidadId) {
            return 'omitida';
        }

        /*
        |--------------------------------------------------------------------------
        | Huella idempotente
        |--------------------------------------------------------------------------
        */

        $huella =
            hash(
                'sha256',

                implode(
                    '|',

                    [
                        strtoupper(
                            trim(
                                (string)
                                $persona
                                    ->matricula_gn
                            )
                        ),

                        $codigoCurso,

                        $codigoModalidad,

                        $this->valorHuella(
                            $capacitacion[
                                'folio'
                            ] ?? null
                        ),

                        $this->valorHuella(
                            $capacitacion[
                                'instructor'
                            ] ?? null
                        ),

                        $this->valorHuella(
                            $capacitacion[
                                'fecha_curso'
                            ] ?? null
                        ),

                        $this->valorHuella(
                            $capacitacion[
                                'fecha_vencimiento'
                            ] ?? null
                        ),

                        $this->valorHuella(
                            $capacitacion[
                                'no_aprobado_1'
                            ] ?? null
                        ),

                        $this->valorHuella(
                            $capacitacion[
                                'no_aprobado_2'
                            ] ?? null
                        ),

                        $this->valorHuella(
                            $capacitacion[
                                'no_aprobado_3'
                            ] ?? null
                        ),
                    ]
                )
            );

        $yaExiste =
            CapacitacionHistorica::query()
                ->where(
                    'huella_origen',
                    $huella
                )
                ->exists();

        if ($yaExiste) {
            return 'existente';
        }

        CapacitacionHistorica::create([
            'persona_id' =>
                $persona->id,

            'curso_id' =>
                $cursoId,

            'modalidad_capacitacion_id' =>
                $modalidadId,

            'codigo_excel' =>
                $codigoExcel,

            'folio' =>
                $this->normalizarTexto(
                    $capacitacion[
                        'folio'
                    ] ?? null
                ),

            'instructor_excel' =>
                $this->normalizarTexto(
                    $capacitacion[
                        'instructor'
                    ] ?? null
                ),

            'fecha_curso' =>
                $capacitacion[
                    'fecha_curso'
                ] ?? null,

            'fecha_vencimiento' =>
                $capacitacion[
                    'fecha_vencimiento'
                ] ?? null,

            'no_aprobado_1' =>
                $this->normalizarTexto(
                    $capacitacion[
                        'no_aprobado_1'
                    ] ?? null
                ),

            'no_aprobado_2' =>
                $this->normalizarTexto(
                    $capacitacion[
                        'no_aprobado_2'
                    ] ?? null
                ),

            'no_aprobado_3' =>
                $this->normalizarTexto(
                    $capacitacion[
                        'no_aprobado_3'
                    ] ?? null
                ),

            'hoja_origen' =>
                $registroPersona[
                    'hoja'
                ] ?? null,

            'fila_excel' =>
                $registroPersona[
                    'fila_excel'
                ] ?? null,

            'archivo_origen' =>
                $nombreArchivo,

            'huella_origen' =>
                $huella,
        ]);

        return 'creada';
    }

    /**
     * Si una matrícula aparece en una hoja activa
     * y también en Bajas, gana la hoja activa.
     *
     * Solo queda inactiva cuando aparece
     * exclusivamente en Bajas.
     */
    private function determinarEstadoMatriculas(
        array $personas
    ): array {
        $estados = [];

        foreach (
            $personas
            as $persona
        ) {
            $matricula =
                $this->normalizarTexto(
                    $persona[
                        'matricula'
                    ] ?? null
                );

            if (
                $matricula === null
            ) {
                continue;
            }

            $esActiva =
                (
                    $persona[
                        'activo_sugerido'
                    ] ?? false
                )
                === true;

            if (
                !array_key_exists(
                    $matricula,
                    $estados
                )
            ) {
                $estados[
                    $matricula
                ] = $esActiva;

                continue;
            }

            /*
             * TRUE siempre tiene prioridad.
             */

            $estados[
                $matricula
            ] =
                $estados[
                    $matricula
                ]
                || $esActiva;
        }

        return $estados;
    }

    /**
     * Clasificación según la hoja.
     */
    private function determinarClasificacion(
        array $registro
    ): string {
        $estadoOrigen =
            $registro[
                'estado_origen'
            ] ?? null;

        if (
            $estadoOrigen
            === 'no_operativo'
        ) {
            return 'NO_SEGURIDAD';
        }

        if (
            $estadoOrigen
            === 'operativo'
        ) {
            return 'SEGURIDAD';
        }

        /*
         * En Bajas usamos el perfil únicamente
         * para decidir si pertenecía al bloque
         * operativo de seguridad.
         */

        if (
            !empty(
                $registro[
                    'perfil'
                ] ?? null
            )
        ) {
            return 'SEGURIDAD';
        }

        return 'NO_SEGURIDAD';
    }

    /**
     * Convertir los textos de estudios del Excel
     * al catálogo existente.
     */
    private function determinarEscolaridad(
        mixed $valor
    ): ?string {
        if (
            $valor === null
        ) {
            return null;
        }

        $texto =
            $this->normalizarComparacion(
                (string) $valor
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
     * Cargar IDs por código.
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

            'modalidades' =>
                DB::table(
                    'modalidades_capacitacion'
                )
                    ->pluck(
                        'id',
                        'codigo'
                    )
                    ->all(),

            'cursos' =>
                DB::table(
                    'cursos'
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
     * Normalizar texto general.
     */
    private function normalizarTexto(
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

        return strtoupper(
            $texto
        );
    }

    /**
     * Normalizar valor utilizado en la huella.
     */
    private function valorHuella(
        mixed $valor
    ): string {
        if (
            $valor === null
        ) {
            return '';
        }

        return strtoupper(
            trim(
                (string) $valor
            )
        );
    }

    /**
     * Normalizar texto para comparaciones.
     */
    private function normalizarComparacion(
        string $texto
    ): string {
        $texto =
            mb_strtoupper(
                trim(
                    $texto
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
        ) ?? $texto;
    }
}