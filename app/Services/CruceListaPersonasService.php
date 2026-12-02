<?php

namespace App\Services;

use App\Models\Persona;
use Illuminate\Support\Collection;

class CruceListaPersonasService
{
    /**
     * Comparar los participantes extraídos de un Excel
     * contra las personas existentes en PISApp.
     *
     * Este método NO modifica la base de datos.
     */
    public function analizar(
        array $personasExcel
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Preparar identificadores del Excel
        |--------------------------------------------------------------------------
        */

        $identificadoresExcel =
            collect(
                $personasExcel
            )
                ->pluck(
                    'matricula'
                )
                ->filter(
                    fn ($valor) =>
                        is_string(
                            $valor
                        )
                        &&
                        trim(
                            $valor
                        ) !== ''
                )
                ->map(
                    fn ($valor) =>
                        $this->normalizar(
                            $valor
                        )
                )
                ->unique()
                ->values()
                ->all();

        $curpsExcel =
            collect(
                $personasExcel
            )
                ->pluck(
                    'curp'
                )
                ->filter(
                    fn ($valor) =>
                        is_string(
                            $valor
                        )
                        &&
                        trim(
                            $valor
                        ) !== ''
                )
                ->map(
                    fn ($valor) =>
                        $this->normalizar(
                            $valor
                        )
                )
                ->unique()
                ->values()
                ->all();

        /*
        |--------------------------------------------------------------------------
        | Traer posibles coincidencias
        |--------------------------------------------------------------------------
        |
        | La columna "Matrícula" del Excel puede representar:
        |
        | - matrícula GN;
        | - número de empleado.
        |
        | Por eso buscamos en ambos campos.
        |
        */

        $personasBD =
            Persona::query()
                ->where(
                    function ($query) use (
                        $identificadoresExcel,
                        $curpsExcel
                    ) {
                        if (
                            count(
                                $identificadoresExcel
                            ) > 0
                        ) {
                            $query
                                ->whereIn(
                                    'matricula_gn',
                                    $identificadoresExcel
                                )
                                ->orWhereIn(
                                    'numero_empleado',
                                    $identificadoresExcel
                                );
                        }

                        if (
                            count(
                                $curpsExcel
                            ) > 0
                        ) {
                            if (
                                count(
                                    $identificadoresExcel
                                ) > 0
                            ) {
                                $query->orWhereIn(
                                    'curp',
                                    $curpsExcel
                                );
                            } else {
                                $query->whereIn(
                                    'curp',
                                    $curpsExcel
                                );
                            }
                        }
                    }
                )
                ->get();

        /*
        |--------------------------------------------------------------------------
        | Crear índices para comparación
        |--------------------------------------------------------------------------
        */

        $indiceMatriculaGN =
            [];

        $indiceNumeroEmpleado =
            [];

        $indiceCurp =
            [];

        foreach (
            $personasBD
            as $persona
        ) {
            $matriculaGN =
                $this->normalizarNullable(
                    $persona->matricula_gn
                );

            $numeroEmpleado =
                $this->normalizarNullable(
                    $persona->numero_empleado
                );

            $curp =
                $this->normalizarNullable(
                    $persona->curp
                );

            if (
                $matriculaGN !== null
            ) {
                $indiceMatriculaGN[
                    $matriculaGN
                ][] =
                    $persona;
            }

            if (
                $numeroEmpleado !== null
            ) {
                $indiceNumeroEmpleado[
                    $numeroEmpleado
                ][] =
                    $persona;
            }

            if (
                $curp !== null
            ) {
                $indiceCurp[
                    $curp
                ][] =
                    $persona;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Analizar cada participante
        |--------------------------------------------------------------------------
        */

        $resultados =
            [];

        foreach (
            $personasExcel
            as $personaExcel
        ) {
            $resultados[] =
                $this->analizarPersona(
                    $personaExcel,
                    $indiceMatriculaGN,
                    $indiceNumeroEmpleado,
                    $indiceCurp
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Resumen
        |--------------------------------------------------------------------------
        */

        $coleccion =
            collect(
                $resultados
            );

        return [
            'resumen' => [
                'total' =>
                    $coleccion->count(),

                'existentes' =>
                    $coleccion
                        ->where(
                            'estado',
                            'existente'
                        )
                        ->count(),

                'nuevos' =>
                    $coleccion
                        ->where(
                            'estado',
                            'nuevo'
                        )
                        ->count(),

                'inactivos' =>
                    $coleccion
                        ->where(
                            'estado',
                            'inactivo'
                        )
                        ->count(),

                'conflictos' =>
                    $coleccion
                        ->where(
                            'estado',
                            'conflicto'
                        )
                        ->count(),
            ],

            'personas' =>
                $resultados,
        ];
    }

    /**
     * Analizar una persona individual.
     */
    private function analizarPersona(
        array $personaExcel,
        array $indiceMatriculaGN,
        array $indiceNumeroEmpleado,
        array $indiceCurp
    ): array {
        $identificador =
            $this->normalizarNullable(
                $personaExcel[
                    'matricula'
                ]
                ?? null
            );

        $curpExcel =
            $this->normalizarNullable(
                $personaExcel[
                    'curp'
                ]
                ?? null
            );

        /*
        |--------------------------------------------------------------------------
        | Coincidencias por matrícula / número empleado
        |--------------------------------------------------------------------------
        */

        $coincidenciasIdentificador =
            collect();

        if (
            $identificador !== null
        ) {
            foreach (
                $indiceMatriculaGN[
                    $identificador
                ]
                ?? []
                as $persona
            ) {
                $coincidenciasIdentificador
                    ->push(
                        $persona
                    );
            }

            foreach (
                $indiceNumeroEmpleado[
                    $identificador
                ]
                ?? []
                as $persona
            ) {
                $coincidenciasIdentificador
                    ->push(
                        $persona
                    );
            }
        }

        $coincidenciasIdentificador =
            $coincidenciasIdentificador
                ->unique(
                    'id'
                )
                ->values();

        /*
        |--------------------------------------------------------------------------
        | Coincidencias por CURP
        |--------------------------------------------------------------------------
        */

        $coincidenciasCurp =
            collect();

        if (
            $curpExcel !== null
        ) {
            $coincidenciasCurp =
                collect(
                    $indiceCurp[
                        $curpExcel
                    ]
                    ?? []
                )
                    ->unique(
                        'id'
                    )
                    ->values();
        }

        /*
        |--------------------------------------------------------------------------
        | Caso 1: no existe por ningún identificador
        |--------------------------------------------------------------------------
        */

        if (
            $coincidenciasIdentificador
                ->isEmpty()
            &&
            $coincidenciasCurp
                ->isEmpty()
        ) {
            return $this->resultado(
                $personaExcel,
                'nuevo',
                null,
                'La persona no existe actualmente en PISApp.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Caso 2: varias personas comparten el identificador
        |--------------------------------------------------------------------------
        */

        if (
            $coincidenciasIdentificador
                ->count() > 1
        ) {
            return $this->resultado(
                $personaExcel,
                'conflicto',
                null,
                'La matrícula o número de empleado coincide con más de una persona en PISApp.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Caso 3: varias personas comparten CURP
        |--------------------------------------------------------------------------
        */

        if (
            $coincidenciasCurp
                ->count() > 1
        ) {
            return $this->resultado(
                $personaExcel,
                'conflicto',
                null,
                'El CURP coincide con más de una persona en PISApp.'
            );
        }

        $personaPorIdentificador =
            $coincidenciasIdentificador
                ->first();

        $personaPorCurp =
            $coincidenciasCurp
                ->first();

        /*
        |--------------------------------------------------------------------------
        | Caso 4: matrícula y CURP apuntan a personas distintas
        |--------------------------------------------------------------------------
        */

        if (
            $personaPorIdentificador
            &&
            $personaPorCurp
            &&
            $personaPorIdentificador->id
                !==
                $personaPorCurp->id
        ) {
            return $this->resultado(
                $personaExcel,
                'conflicto',
                null,
                'La matrícula y el CURP corresponden a personas diferentes en PISApp.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Persona encontrada
        |--------------------------------------------------------------------------
        */

        $persona =
            $personaPorIdentificador
            ??
            $personaPorCurp;

        if (
            !$persona
        ) {
            return $this->resultado(
                $personaExcel,
                'conflicto',
                null,
                'No fue posible determinar una coincidencia única.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Matrícula encontrada pero CURP diferente
        |--------------------------------------------------------------------------
        */

        if (
            $personaPorIdentificador
            &&
            $curpExcel !== null
        ) {
            $curpBD =
                $this->normalizarNullable(
                    $persona->curp
                );

            if (
                $curpBD !== null
                &&
                $curpBD !== $curpExcel
            ) {
                return $this->resultado(
                    $personaExcel,
                    'conflicto',
                    $persona,
                    'La matrícula existe en PISApp, pero el CURP del Excel no coincide.'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | CURP encontrado pero identificador diferente
        |--------------------------------------------------------------------------
        |
        | No actualizamos automáticamente matrícula o número
        | de empleado. Se manda a revisión.
        |
        */

        if (
            !$personaPorIdentificador
            &&
            $personaPorCurp
            &&
            $identificador !== null
        ) {
            $matriculaBD =
                $this->normalizarNullable(
                    $persona->matricula_gn
                );

            $numeroEmpleadoBD =
                $this->normalizarNullable(
                    $persona->numero_empleado
                );

            $identificadorCoincide =
                $identificador === $matriculaBD
                ||
                $identificador === $numeroEmpleadoBD;

            if (
                !$identificadorCoincide
            ) {
                return $this->resultado(
                    $personaExcel,
                    'conflicto',
                    $persona,
                    'El CURP ya existe en PISApp, pero la matrícula o número de empleado del Excel no coincide.'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Persona inactiva
        |--------------------------------------------------------------------------
        */

        if (
            $persona->activo !== true
        ) {
            return $this->resultado(
                $personaExcel,
                'inactivo',
                $persona,
                'La persona existe en PISApp, pero actualmente está inactiva.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Coincidencia válida
        |--------------------------------------------------------------------------
        */

        return $this->resultado(
            $personaExcel,
            'existente',
            $persona,
            'La persona fue identificada correctamente en PISApp.'
        );
    }

    /**
     * Construir resultado uniforme.
     */
    private function resultado(
        array $personaExcel,
        string $estado,
        ?Persona $persona,
        string $mensaje
    ): array {
        return [
            'excel' =>
                $personaExcel,

            'estado' =>
                $estado,

            'mensaje' =>
                $mensaje,

            'persona_id' =>
                $persona?->id,

            'persona' =>
                $persona
                    ? [
                        'id' =>
                            $persona->id,

                        'nombre' =>
                            $persona
                                ->nombre_completo,

                        'curp' =>
                            $persona->curp,

                        'matricula_gn' =>
                            $persona
                                ->matricula_gn,

                        'numero_empleado' =>
                            $persona
                                ->numero_empleado,

                        'activo' =>
                            (bool) $persona
                                ->activo,
                    ]
                    : null,
        ];
    }

    /**
     * Normalizar un identificador.
     */
    private function normalizar(
        mixed $valor
    ): string {
        $texto =
            trim(
                (string) $valor
            );

        $texto =
            preg_replace(
                '/\s+/u',
                '',
                $texto
            )
            ?? $texto;

        return mb_strtoupper(
            $texto,
            'UTF-8'
        );
    }

    /**
     * Normalizar un valor opcional.
     */
    private function normalizarNullable(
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

        return $this->normalizar(
            $texto
        );
    }
}