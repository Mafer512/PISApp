<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class DetectorTipoExcelService
{
    public const TIPO_CONCENTRADO =
        'concentrado_historico';

    public const TIPO_LISTA =
        'lista_participantes';

    public const TIPO_DESCONOCIDO =
        'desconocido';

    /**
     * Detectar qué clase de Excel recibió PISApp.
     */
    public function detectar(
        string $rutaArchivo
    ): array {
        if (!is_file($rutaArchivo)) {
            throw new RuntimeException(
                'No se encontró el archivo Excel.'
            );
        }

        $reader =
            IOFactory::createReaderForFile(
                $rutaArchivo
            );

        $reader->setReadDataOnly(
            true
        );

        $spreadsheet =
            $reader->load(
                $rutaArchivo
            );

        try {
            /*
            |--------------------------------------------------------------------------
            | 1. Concentrado histórico
            |--------------------------------------------------------------------------
            */

            $hojasHistoricas = [
                'P. Operativo',
                'Personal no operativo',
                'Bajas',
            ];

            $hojasEncontradas =
                collect(
                    $spreadsheet
                        ->getSheetNames()
                );

            $esConcentrado =
                collect($hojasHistoricas)
                    ->every(
                        fn (string $nombre) =>
                            $hojasEncontradas
                                ->contains($nombre)
                    );

            if ($esConcentrado) {
                return [
                    'tipo' =>
                        self::TIPO_CONCENTRADO,

                    'subtipo' =>
                        'concentrado_general',

                    'confianza' =>
                        'alta',

                    'hojas' =>
                        $spreadsheet
                            ->getSheetNames(),

                    'hoja_principal' =>
                        'P. Operativo',

                    'fila_encabezados' =>
                        3,

                    'campos_detectados' =>
                        [],

                    'motivo' =>
                        'Se detectaron las tres hojas del concentrado general.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Buscar una relación/lista de participantes
            |--------------------------------------------------------------------------
            |
            | Los nombres de las hojas pueden variar.
            |
            | Ejemplos reales:
            |
            | - Inspectores
            | - Hoja1
            | - LA
            | - Guardia
            |
            */

            $resultados =
                [];

            foreach (
                $spreadsheet->getWorksheetIterator()
                as $hoja
            ) {
                $resultados[] =
                    $this->analizarHoja(
                        $hoja
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | Elegir la mejor hoja
            |--------------------------------------------------------------------------
            */

            usort(
                $resultados,
                function (
                    array $a,
                    array $b
                ): int {
                    /*
                     * Primero preferimos una hoja que
                     * realmente sea reconocida como lista.
                     */

                    if (
                        $a['es_lista']
                        !==
                        $b['es_lista']
                    ) {
                        return
                            $b['es_lista']
                            <=>
                            $a['es_lista'];
                    }

                    /*
                     * Después usamos la puntuación.
                     */

                    return
                        $b['puntuacion']
                        <=>
                        $a['puntuacion'];
                }
            );

            $mejorResultado =
                $resultados[0]
                ?? null;

            if (
                $mejorResultado
                &&
                $mejorResultado[
                    'es_lista'
                ]
            ) {
                return [
                    'tipo' =>
                        self::TIPO_LISTA,

                    'subtipo' =>
                        $mejorResultado[
                            'subtipo'
                        ],

                    'confianza' =>
                        $mejorResultado[
                            'confianza'
                        ],

                    'hojas' =>
                        $spreadsheet
                            ->getSheetNames(),

                    'hoja_principal' =>
                        $mejorResultado[
                            'hoja'
                        ],

                    'fila_encabezados' =>
                        $mejorResultado[
                            'fila_encabezados'
                        ],

                    'campos_detectados' =>
                        $mejorResultado[
                            'campos_detectados'
                        ],

                    'puntuacion' =>
                        $mejorResultado[
                            'puntuacion'
                        ],

                    'motivo' =>
                        'Se detectó una estructura compatible con una relación de participantes.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Archivo no reconocido
            |--------------------------------------------------------------------------
            */

            return [
                'tipo' =>
                    self::TIPO_DESCONOCIDO,

                'subtipo' =>
                    null,

                'confianza' =>
                    'baja',

                'hojas' =>
                    $spreadsheet
                        ->getSheetNames(),

                'hoja_principal' =>
                    null,

                'fila_encabezados' =>
                    null,

                'campos_detectados' =>
                    [],

                'motivo' =>
                    'PISApp no pudo reconocer automáticamente la estructura del archivo.',
            ];
        } finally {
            $spreadsheet
                ->disconnectWorksheets();

            unset(
                $spreadsheet
            );
        }
    }

    /**
     * Analizar una hoja buscando encabezados
     * relacionados con participantes.
     */
    private function analizarHoja(
        Worksheet $hoja
    ): array {
        $mejorFila =
            null;

        $mejorPuntuacion =
            0;

        $mejoresCampos =
            [];

        /*
        |--------------------------------------------------------------------------
        | Revisar las primeras 50 filas
        |--------------------------------------------------------------------------
        |
        | Los archivos reales pueden tener títulos,
        | membretes, logos, texto del curso y celdas
        | combinadas antes de la tabla.
        |
        */

        $ultimaFila =
            min(
                50,
                max(
                    1,
                    $hoja
                        ->getHighestDataRow()
                )
            );

        $ultimaColumna =
            min(
                50,
                max(
                    1,
                    Coordinate::columnIndexFromString(
                        $hoja
                            ->getHighestDataColumn()
                    )
                )
            );

        for (
            $fila = 1;
            $fila <= $ultimaFila;
            $fila++
        ) {
            $campos =
                [];

            for (
                $columna = 1;
                $columna <= $ultimaColumna;
                $columna++
            ) {
                try {
                    $valor =
                        $hoja
                            ->getCell(
                                Coordinate::stringFromColumnIndex(
                                    $columna
                                )
                                . $fila
                            )
                            ->getValue();
                } catch (Throwable) {
                    continue;
                }

                $texto =
                    $this->normalizar(
                        $valor
                    );

                if (
                    $texto === ''
                ) {
                    continue;
                }

                $campo =
                    $this->identificarCampo(
                        $texto
                    );

                if (
                    $campo !== null
                    &&
                    !array_key_exists(
                        $campo,
                        $campos
                    )
                ) {
                    $campos[
                        $campo
                    ] =
                        $columna;
                }
            }

            $puntuacion =
                $this->calcularPuntuacion(
                    array_keys(
                        $campos
                    )
                );

            if (
                $puntuacion
                >
                $mejorPuntuacion
            ) {
                $mejorPuntuacion =
                    $puntuacion;

                $mejorFila =
                    $fila;

                $mejoresCampos =
                    $campos;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Determinar si realmente parece una lista
        |--------------------------------------------------------------------------
        */

        $camposDetectados =
            array_keys(
                $mejoresCampos
            );

        $tieneNombre =
            in_array(
                'nombre',
                $camposDetectados,
                true
            );

        $tieneIdentificador =
            in_array(
                'matricula',
                $camposDetectados,
                true
            )
            ||
            in_array(
                'curp',
                $camposDetectados,
                true
            );

        /*
        |--------------------------------------------------------------------------
        | Para considerarlo lista
        |--------------------------------------------------------------------------
        |
        | Exigimos:
        |
        | - nombre;
        | - matrícula o CURP;
        | - una puntuación mínima.
        |
        */

        $esLista =
            $mejorPuntuacion >= 7
            &&
            $tieneNombre
            &&
            $tieneIdentificador;

        /*
        |--------------------------------------------------------------------------
        | Detectar subtipo
        |--------------------------------------------------------------------------
        */

        $subtipo =
            'relacion_participantes';

        if (
            in_array(
                'calificacion_1',
                $camposDetectados,
                true
            )
            ||
            in_array(
                'calificacion_2',
                $camposDetectados,
                true
            )
        ) {
            $subtipo =
                'lista_asistencia_evaluacion';
        }

        /*
        |--------------------------------------------------------------------------
        | Confianza
        |--------------------------------------------------------------------------
        */

        $confianza =
            match (true) {
                $esLista
                &&
                $mejorPuntuacion >= 12 =>
                    'alta',

                $esLista
                &&
                $mejorPuntuacion >= 8 =>
                    'media',

                default =>
                    'baja',
            };

        return [
            'hoja' =>
                $hoja->getTitle(),

            'es_lista' =>
                $esLista,

            'subtipo' =>
                $subtipo,

            'confianza' =>
                $confianza,

            'puntuacion' =>
                $mejorPuntuacion,

            'fila_encabezados' =>
                $mejorFila,

            'campos_detectados' =>
                $mejoresCampos,
        ];
    }

    /**
     * Dar puntuación a una posible fila
     * de encabezados.
     */
    private function calcularPuntuacion(
        array $campos
    ): int {
        $puntos =
            0;

        $pesos = [
            'nombre' =>
                4,

            'matricula' =>
                4,

            'curp' =>
                4,

            'perfil' =>
                2,

            'curso' =>
                2,

            'numero' =>
                1,

            'empleo' =>
                1,

            'area' =>
                1,

            'estudios' =>
                1,

            'compania' =>
                1,

            'organizacion' =>
                1,

            'calificacion_1' =>
                1,

            'calificacion_2' =>
                1,
        ];

        foreach (
            $campos as $campo
        ) {
            $puntos +=
                $pesos[
                    $campo
                ]
                ?? 0;
        }

        return $puntos;
    }

    /**
     * Identificar qué representa
     * un encabezado.
     */
    private function identificarCampo(
        string $texto
    ): ?string {
        /*
        |--------------------------------------------------------------------------
        | Número
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(NO|NO\.|NUM|NUM\.|NUMERO|NÚMERO|NRO|NRO\.)$/u',
                $texto
            )
        ) {
            return 'numero';
        }

        /*
        |--------------------------------------------------------------------------
        | Nombre
        |--------------------------------------------------------------------------
        |
        | Ejemplos:
        |
        | Nombre
        | Nombre.
        | Nombre completo
        |
        */

        if (
            preg_match(
                '/^(NOMBRE|NOMBRE\.|NOMBRE COMPLETO|NOMBRE DEL PARTICIPANTE|PARTICIPANTE)$/u',
                $texto
            )
        ) {
            return 'nombre';
        }

        /*
        |--------------------------------------------------------------------------
        | Matrícula / número de empleado
        |--------------------------------------------------------------------------
        */

        if (
            $texto === 'MAT'
            ||
            $texto === 'MAT.'
            ||
            str_contains(
                $texto,
                'MATRICULA'
            )
            ||
            str_contains(
                $texto,
                'MATRÍCULA'
            )
            ||
            str_contains(
                $texto,
                'NO EMPLEADO'
            )
            ||
            str_contains(
                $texto,
                'NUMERO DE EMPLEADO'
            )
            ||
            str_contains(
                $texto,
                'NÚMERO DE EMPLEADO'
            )
        ) {
            return 'matricula';
        }

        /*
        |--------------------------------------------------------------------------
        | CURP
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^CURP\.?$/u',
                $texto
            )
        ) {
            return 'curp';
        }

        /*
        |--------------------------------------------------------------------------
        | Perfil
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(PERFIL|PERFIL\.|PUESTO|FUNCION|FUNCIÓN)$/u',
                $texto
            )
        ) {
            return 'perfil';
        }

        /*
        |--------------------------------------------------------------------------
        | Curso
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(CURSO|CURSO\.|NOMBRE DEL CURSO|CAPACITACION|CAPACITACIÓN)$/u',
                $texto
            )
        ) {
            return 'curso';
        }

        /*
        |--------------------------------------------------------------------------
        | Empleo / grado / cargo
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(EMPLEO|EMPLEO\.|GRADO|GRADO\.|CARGO|CARGO\.)$/u',
                $texto
            )
        ) {
            return 'empleo';
        }

        /*
        |--------------------------------------------------------------------------
        | Área
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(AREA|ÁREA|AREA\.|ÁREA\.|AREA DONDE LABORA|ÁREA DONDE LABORA|AREA DONDE LABORA\.|ÁREA DONDE LABORA\.)$/u',
                $texto
            )
        ) {
            return 'area';
        }

        /*
        |--------------------------------------------------------------------------
        | Estudios
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(ESTUDIOS|ESTUDIOS\.|NIVEL DE ESTUDIOS|NIVEL DE ESTUDIOS\.|ESCOLARIDAD|ESCOLARIDAD\.)$/u',
                $texto
            )
        ) {
            return 'estudios';
        }

        /*
        |--------------------------------------------------------------------------
        | Compañía
        |--------------------------------------------------------------------------
        |
        | Ejemplos reales:
        |
        | Cia.
        | Cía.
        | Compañía
        |
        */

        if (
            preg_match(
                '/^(CIA|CIA\.|CÍA|CÍA\.|COMPANIA|COMPAÑIA|COMPAÑÍA|COMPANIA\.|COMPAÑIA\.|COMPAÑÍA\.|EMPRESA|EMPRESA\.)$/u',
                $texto
            )
        ) {
            return 'compania';
        }

        /*
        |--------------------------------------------------------------------------
        | Organización / gerencia
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(ORGANIZACION|ORGANIZACIÓN|DEPENDENCIA|GERENCIA|GCIA|GCIA\.)$/u',
                $texto
            )
        ) {
            return 'organizacion';
        }

        /*
        |--------------------------------------------------------------------------
        | Calificación 1
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(CAL\.?\s*1|CALIFICACION\s*1|CALIFICACIÓN\s*1)$/u',
                $texto
            )
        ) {
            return 'calificacion_1';
        }

        /*
        |--------------------------------------------------------------------------
        | Calificación 2
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^(CAL\.?\s*2|CALIFICACION\s*2|CALIFICACIÓN\s*2)$/u',
                $texto
            )
        ) {
            return 'calificacion_2';
        }

        return null;
    }

    /**
     * Normalizar texto proveniente de Excel.
     */
    private function normalizar(
        mixed $valor
    ): string {
        if (
            $valor === null
            ||
            !is_scalar(
                $valor
            )
        ) {
            return '';
        }

        $texto =
            trim(
                (string) $valor
            );

        if (
            $texto === ''
        ) {
            return '';
        }

        $texto =
            preg_replace(
                '/\s+/u',
                ' ',
                $texto
            );

        if (
            $texto === null
        ) {
            return '';
        }

        return mb_strtoupper(
            trim(
                $texto
            ),
            'UTF-8'
        );
    }
}