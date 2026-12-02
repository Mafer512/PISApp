<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class ImportacionListaService
{
    /**
     * Analizar una relación/lista de participantes
     * sin modificar la base de datos.
     */
    public function analizar(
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

        /*
        |--------------------------------------------------------------------------
        | Leer únicamente los datos
        |--------------------------------------------------------------------------
        |
        | Esta era la forma que ya funcionaba bien para detectar
        | las personas y mostrar correctamente todas las columnas.
        |
        */

        $reader->setReadDataOnly(
            true
        );

        $spreadsheet =
            $reader->load(
                $rutaArchivo
            );

        try {
            $candidatos =
                [];

            foreach (
                $spreadsheet->getWorksheetIterator()
                as $hoja
            ) {
                $analisis =
                    $this->analizarHoja(
                        $hoja
                    );

                if (
                    $analisis[
                        'fila_encabezados'
                    ] !== null
                ) {
                    $candidatos[] =
                        $analisis;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Ninguna tabla reconocible
            |--------------------------------------------------------------------------
            */

            if (
                count(
                    $candidatos
                ) === 0
            ) {
                return [
                    'resumen' => [
                        'personas_detectadas' =>
                            0,

                        'hojas_analizadas' =>
                            $spreadsheet
                                ->getSheetCount(),

                        'hoja_principal' =>
                            null,

                        'fila_encabezados' =>
                            null,

                        'errores' =>
                            1,

                        'advertencias' =>
                            0,
                    ],

                    'personas' =>
                        [],

                    'errores' => [
                        [
                            'mensaje' =>
                                'No se encontró una tabla de participantes reconocible.',
                        ],
                    ],

                    'advertencias' =>
                        [],
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Elegir la hoja con más participantes reales
            |--------------------------------------------------------------------------
            */

            usort(
                $candidatos,
                function (
                    array $a,
                    array $b
                ): int {
                    $porPersonas =
                        count(
                            $b[
                                'personas'
                            ]
                        )
                        <=>
                        count(
                            $a[
                                'personas'
                            ]
                        );

                    if (
                        $porPersonas !== 0
                    ) {
                        return $porPersonas;
                    }

                    return
                        $b[
                            'puntuacion'
                        ]
                        <=>
                        $a[
                            'puntuacion'
                        ];
                }
            );

            $principal =
                $candidatos[0];

            $advertencias =
                $principal[
                    'advertencias'
                ];

            /*
            |--------------------------------------------------------------------------
            | Detectar duplicados
            |--------------------------------------------------------------------------
            */

            $duplicadosMatricula =
                $this->detectarDuplicados(
                    $principal[
                        'personas'
                    ],
                    'matricula'
                );

            $duplicadosCurp =
                $this->detectarDuplicados(
                    $principal[
                        'personas'
                    ],
                    'curp'
                );

            if (
                count(
                    $duplicadosMatricula
                ) > 0
            ) {
                $advertencias[] = [
                    'tipo' =>
                        'duplicados',

                    'mensaje' =>
                        'Existen matrículas repetidas dentro de la lista.',

                    'cantidad' =>
                        count(
                            $duplicadosMatricula
                        ),
                ];
            }

            if (
                count(
                    $duplicadosCurp
                ) > 0
            ) {
                $advertencias[] = [
                    'tipo' =>
                        'duplicados',

                    'mensaje' =>
                        'Existen CURP repetidas dentro de la lista.',

                    'cantidad' =>
                        count(
                            $duplicadosCurp
                        ),
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Resultado
            |--------------------------------------------------------------------------
            */

            return [
                'resumen' => [
                    'personas_detectadas' =>
                        count(
                            $principal[
                                'personas'
                            ]
                        ),

                    'hojas_analizadas' =>
                        $spreadsheet
                            ->getSheetCount(),

                    'hoja_principal' =>
                        $principal[
                            'hoja'
                        ],

                    'fila_encabezados' =>
                        $principal[
                            'fila_encabezados'
                        ],

                    'errores' =>
                        0,

                    'advertencias' =>
                        count(
                            $advertencias
                        ),
                ],

                'hoja_principal' =>
                    $principal[
                        'hoja'
                    ],

                'fila_encabezados' =>
                    $principal[
                        'fila_encabezados'
                    ],

                'campos_detectados' =>
                    $principal[
                        'campos'
                    ],

                'personas' =>
                    $principal[
                        'personas'
                    ],

                'duplicados_matricula' =>
                    $duplicadosMatricula,

                'duplicados_curp' =>
                    $duplicadosCurp,

                'errores' =>
                    [],

                'advertencias' =>
                    $advertencias,

                'hojas_candidatas' =>
                    collect(
                        $candidatos
                    )
                        ->map(
                            fn (array $candidato) => [
                                'hoja' =>
                                    $candidato[
                                        'hoja'
                                    ],

                                'fila_encabezados' =>
                                    $candidato[
                                        'fila_encabezados'
                                    ],

                                'personas' =>
                                    count(
                                        $candidato[
                                            'personas'
                                        ]
                                    ),

                                'puntuacion' =>
                                    $candidato[
                                        'puntuacion'
                                    ],
                            ]
                        )
                        ->values()
                        ->all(),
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
     * Analizar una hoja buscando
     * una tabla de participantes.
     */
    private function analizarHoja(
        Worksheet $hoja
    ): array {
        $filaEncabezados =
            null;

        $campos =
            [];

        $mejorPuntuacion =
            0;

        $ultimaFila =
            max(
                1,
                $hoja
                    ->getHighestDataRow()
            );

        $ultimaColumna =
            Coordinate::columnIndexFromString(
                $hoja
                    ->getHighestDataColumn()
            );

        /*
        |--------------------------------------------------------------------------
        | Buscar encabezados
        |--------------------------------------------------------------------------
        */

        $limiteFila =
            min(
                50,
                $ultimaFila
            );

        for (
            $fila = 1;
            $fila <= $limiteFila;
            $fila++
        ) {
            $camposFila =
                [];

            for (
                $columna = 1;
                $columna <= $ultimaColumna;
                $columna++
            ) {
                $texto =
                    $this->normalizar(
                        $this->valorCelda(
                            $hoja,
                            $columna,
                            $fila
                        )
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
                        $camposFila
                    )
                ) {
                    $camposFila[
                        $campo
                    ] =
                        $columna;
                }
            }

            $puntuacion =
                $this->calcularPuntuacion(
                    array_keys(
                        $camposFila
                    )
                );

            $tieneNombre =
                isset(
                    $camposFila[
                        'nombre'
                    ]
                );

            $tieneIdentificador =
                isset(
                    $camposFila[
                        'matricula'
                    ]
                )
                ||
                isset(
                    $camposFila[
                        'curp'
                    ]
                );

            if (
                $tieneNombre
                &&
                $tieneIdentificador
                &&
                $puntuacion
                    >
                    $mejorPuntuacion
            ) {
                $mejorPuntuacion =
                    $puntuacion;

                $filaEncabezados =
                    $fila;

                $campos =
                    $camposFila;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | No se encontró tabla
        |--------------------------------------------------------------------------
        */

        if (
            $filaEncabezados === null
        ) {
            return [
                'hoja' =>
                    $hoja->getTitle(),

                'fila_encabezados' =>
                    null,

                'campos' =>
                    [],

                'personas' =>
                    [],

                'advertencias' =>
                    [],

                'puntuacion' =>
                    0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Leer participantes
        |--------------------------------------------------------------------------
        */

        $personas =
            [];

        $advertencias =
            [];

        $filasVaciasConsecutivas =
            0;

        /*
        |--------------------------------------------------------------------------
        | Último curso válido
        |--------------------------------------------------------------------------
        |
        | Algunos Excel representan el mismo curso para varias personas
        | mediante una celda combinada.
        |
        | PhpSpreadsheet devuelve el valor solamente en la primera fila.
        |
        | Por eso:
        |
        | H6  = Guardias recurrentes
        | H7  = vacío
        | H8  = vacío
        | ...
        |
        | Mientras sigamos leyendo filas que sí son participantes,
        | conservamos el último curso válido.
        |
        */

        $ultimoCurso =
            null;

        for (
            $fila =
                $filaEncabezados + 1;
            $fila <= $ultimaFila;
            $fila++
        ) {
            $nombre =
                $this->textoCampo(
                    $hoja,
                    $campos,
                    'nombre',
                    $fila
                );

            $matricula =
                $this->textoCampo(
                    $hoja,
                    $campos,
                    'matricula',
                    $fila
                );

            $curp =
                $this->textoCampo(
                    $hoja,
                    $campos,
                    'curp',
                    $fila
                );

            /*
            |--------------------------------------------------------------------------
            | Fila vacía
            |--------------------------------------------------------------------------
            */

            if (
                $nombre === null
                &&
                $matricula === null
                &&
                $curp === null
            ) {
                $filasVaciasConsecutivas++;

                if (
                    $filasVaciasConsecutivas >= 5
                    &&
                    count(
                        $personas
                    ) > 0
                ) {
                    break;
                }

                continue;
            }

            $filasVaciasConsecutivas =
                0;

            /*
            |--------------------------------------------------------------------------
            | Evitar firmas o pies
            |--------------------------------------------------------------------------
            */

            if (
                $nombre !== null
                &&
                $matricula === null
                &&
                $curp === null
                &&
                $this->parecePieDePagina(
                    $nombre
                )
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Nombre obligatorio
            |--------------------------------------------------------------------------
            */

            if (
                $nombre === null
            ) {
                $advertencias[] = [
                    'tipo' =>
                        'persona',

                    'hoja' =>
                        $hoja->getTitle(),

                    'fila' =>
                        $fila,

                    'mensaje' =>
                        'Se encontró una fila con identificador pero sin nombre.',
                ];

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Matrícula o CURP
            |--------------------------------------------------------------------------
            */

            if (
                $matricula === null
                &&
                $curp === null
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Curso
            |--------------------------------------------------------------------------
            */

            $curso =
                $this->textoCampo(
                    $hoja,
                    $campos,
                    'curso',
                    $fila
                );

            if (
                $curso !== null
            ) {
                $ultimoCurso =
                    $curso;
            } elseif (
                $ultimoCurso !== null
            ) {
                $curso =
                    $ultimoCurso;
            }

            /*
            |--------------------------------------------------------------------------
            | Participante
            |--------------------------------------------------------------------------
            */

            $personas[] = [
                'hoja' =>
                    $hoja->getTitle(),

                'fila_excel' =>
                    $fila,

                'numero' =>
                    $this->valorCampo(
                        $hoja,
                        $campos,
                        'numero',
                        $fila
                    ),

                'empleo' =>
                    $this->textoCampo(
                        $hoja,
                        $campos,
                        'empleo',
                        $fila
                    ),

                'nombre' =>
                    $nombre,

                'matricula' =>
                    $matricula,

                'curp' =>
                    $curp,

                'area' =>
                    $this->textoCampo(
                        $hoja,
                        $campos,
                        'area',
                        $fila
                    ),

                'estudios' =>
                    $this->textoCampo(
                        $hoja,
                        $campos,
                        'estudios',
                        $fila
                    ),

                'curso' =>
                    $curso,

                'compania' =>
                    $this->textoCampo(
                        $hoja,
                        $campos,
                        'compania',
                        $fila
                    ),

                'perfil' =>
                    $this->textoCampo(
                        $hoja,
                        $campos,
                        'perfil',
                        $fila
                    ),

                'organizacion' =>
                    $this->textoCampo(
                        $hoja,
                        $campos,
                        'organizacion',
                        $fila
                    ),
            ];
        }

        return [
            'hoja' =>
                $hoja->getTitle(),

            'fila_encabezados' =>
                $filaEncabezados,

            'campos' =>
                $campos,

            'personas' =>
                $personas,

            'advertencias' =>
                $advertencias,

            'puntuacion' =>
                $mejorPuntuacion,
        ];
    }

    /**
     * Identificar un encabezado.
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
                '/^(NO|NO\.|NRO|NRO\.|NUM|NUM\.|NUMERO|NÚMERO)$/u',
                $texto
            )
        ) {
            return 'numero';
        }

        /*
        |--------------------------------------------------------------------------
        | Nombre
        |--------------------------------------------------------------------------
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
        | Matrícula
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
        | Empleo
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
        | Compañía
        |--------------------------------------------------------------------------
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
        | Organización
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

        return null;
    }

    /**
     * Dar peso a los campos encontrados.
     */
    private function calcularPuntuacion(
        array $campos
    ): int {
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

            'area' =>
                1,

            'estudios' =>
                1,

            'compania' =>
                1,

            'empleo' =>
                1,

            'numero' =>
                1,

            'organizacion' =>
                1,
        ];

        $puntuacion =
            0;

        foreach (
            $campos as $campo
        ) {
            $puntuacion +=
                $pesos[
                    $campo
                ]
                ?? 0;
        }

        return $puntuacion;
    }

    /**
     * Obtener valor de un campo.
     */
    private function valorCampo(
        Worksheet $hoja,
        array $campos,
        string $campo,
        int $fila
    ): mixed {
        $columna =
            $campos[
                $campo
            ]
            ?? null;

        if (
            !is_int(
                $columna
            )
        ) {
            return null;
        }

        return $this->valorCelda(
            $hoja,
            $columna,
            $fila
        );
    }

    /**
     * Obtener texto limpio de un campo.
     */
    private function textoCampo(
        Worksheet $hoja,
        array $campos,
        string $campo,
        int $fila
    ): ?string {
        return $this->limpiarTexto(
            $this->valorCampo(
                $hoja,
                $campos,
                $campo,
                $fila
            )
        );
    }

    /**
     * Obtener valor directo de una celda.
     */
    private function valorCelda(
        Worksheet $hoja,
        int $columna,
        int $fila
    ): mixed {
        try {
            $coordenada =
                Coordinate::stringFromColumnIndex(
                    $columna
                )
                . $fila;

            return $hoja
                ->getCell(
                    $coordenada
                )
                ->getValue();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Limpiar texto.
     */
    private function limpiarTexto(
        mixed $valor
    ): ?string {
        if (
            $valor === null
            ||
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

        if (
            $texto === ''
        ) {
            return null;
        }

        $texto =
            preg_replace(
                '/\s+/u',
                ' ',
                $texto
            );

        if (
            $texto === null
            ||
            trim(
                $texto
            ) === ''
        ) {
            return null;
        }

        return trim(
            $texto
        );
    }

    /**
     * Normalizar encabezados.
     */
    private function normalizar(
        mixed $valor
    ): string {
        $texto =
            $this->limpiarTexto(
                $valor
            );

        if (
            $texto === null
        ) {
            return '';
        }

        return mb_strtoupper(
            $texto,
            'UTF-8'
        );
    }

    /**
     * Detectar textos que probablemente
     * pertenecen al pie del documento.
     */
    private function parecePieDePagina(
        string $texto
    ): bool {
        $texto =
            mb_strtoupper(
                trim(
                    $texto
                ),
                'UTF-8'
            );

        $fragmentos = [
            'CAMPO MILITAR',
            'AEROPUERTO INTERNACIONAL',
            'INSTRUCTOR',
            'REV.',
            'FECHA:',
            'INS-',
            'SEG-',
        ];

        foreach (
            $fragmentos as $fragmento
        ) {
            if (
                str_contains(
                    $texto,
                    $fragmento
                )
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detectar valores repetidos.
     */
    private function detectarDuplicados(
        array $personas,
        string $campo
    ): array {
        $indice =
            [];

        foreach (
            $personas as $persona
        ) {
            $valor =
                $persona[
                    $campo
                ]
                ?? null;

            if (
                !is_string(
                    $valor
                )
                ||
                trim(
                    $valor
                ) === ''
            ) {
                continue;
            }

            $clave =
                mb_strtoupper(
                    trim(
                        $valor
                    ),
                    'UTF-8'
                );

            $indice[
                $clave
            ][] =
                $persona;
        }

        $duplicados =
            [];

        foreach (
            $indice as $valor => $registros
        ) {
            if (
                count(
                    $registros
                ) <= 1
            ) {
                continue;
            }

            $duplicados[] = [
                'valor' =>
                    $valor,

                'cantidad' =>
                    count(
                        $registros
                    ),

                'registros' =>
                    $registros,
            ];
        }

        return $duplicados;
    }
}