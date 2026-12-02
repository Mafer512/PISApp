<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class ImportacionHistoricaService
{
    private const HOJAS = [
        'P. Operativo',
        'Personal no operativo',
        'Bajas',
    ];

    private const FILA_ENCABEZADOS = 3;

    private const PRIMERA_FILA_DATOS = 4;

    /*
    |--------------------------------------------------------------------------
    | Rango defensivo de fechas
    |--------------------------------------------------------------------------
    |
    | Evita que valores numéricos pequeños del Excel, por ejemplo:
    |
    | 4
    | 18
    | 29
    | 210
    |
    | terminen interpretados como fechas de 1900.
    |
    */

    private const FECHA_MINIMA = '2000-01-01';

    private const FECHA_MAXIMA = '2100-12-31';

    private const CURSOS = [
        'ITC' => [
            'nombre' => 'Tronco Común',
            'modalidad' => 'Inicial',
        ],

        'IGS' => [
            'nombre' => 'Guardia',
            'modalidad' => 'Inicial',
        ],

        'IPYV' => [
            'nombre' => 'Patrullaje y Vigilancia',
            'modalidad' => 'Inicial',
        ],

        'IXQM' => [
            'nombre' => 'Equipaje de Mano',
            'modalidad' => 'Inicial',
        ],

        'IXQD' => [
            'nombre' => 'Equipaje Documentado',
            'modalidad' => 'Inicial',
        ],

        'ICCTV' => [
            'nombre' => 'Circuito Cerrado TV',
            'modalidad' => 'Inicial',
        ],

        'IS' => [
            'nombre' => 'Supervisor',
            'modalidad' => 'Inicial',
        ],

        'IC' => [
            'nombre' => 'Coordinador',
            'modalidad' => 'Inicial',
        ],

        'RTC' => [
            'nombre' => 'Tronco Común',
            'modalidad' => 'Recurrente',
        ],

        'RGS' => [
            'nombre' => 'Guardia',
            'modalidad' => 'Recurrente',
        ],

        'RPYV' => [
            'nombre' => 'Patrullaje y Vigilancia',
            'modalidad' => 'Recurrente',
        ],

        'RXQM' => [
            'nombre' => 'Equipaje de Mano',
            'modalidad' => 'Recurrente',
        ],

        'RXQD' => [
            'nombre' => 'Equipaje Documentado',
            'modalidad' => 'Recurrente',
        ],

        'RCCTV' => [
            'nombre' => 'Circuito Cerrado TV',
            'modalidad' => 'Recurrente',
        ],

        'RS' => [
            'nombre' => 'Supervisor',
            'modalidad' => 'Recurrente',
        ],

        'RC' => [
            'nombre' => 'Coordinador',
            'modalidad' => 'Recurrente',
        ],
    ];

    /**
     * Analizar el archivo histórico
     * sin modificar la base de datos.
     */
    public function analizar(
        string $rutaArchivo
    ): array {
        if (
            !is_file(
                $rutaArchivo
            )
        ) {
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

        $personas = [];

        $errores = [];

        $advertencias = [];

        $hojasAnalizadas = [];

        $indiceMatriculas = [];

        $totalCapacitaciones = 0;

        try {
            foreach (
                self::HOJAS as $nombreHoja
            ) {
                $hoja =
                    $spreadsheet
                        ->getSheetByName(
                            $nombreHoja
                        );

                if (
                    !$hoja
                ) {
                    $errores[] = [
                        'hoja' =>
                            $nombreHoja,

                        'fila' =>
                            null,

                        'mensaje' =>
                            'La hoja requerida no existe en el archivo.',
                    ];

                    continue;
                }

                $bloques =
                    $this
                        ->detectarBloquesCapacitacion(
                            $hoja
                        );

                $resultado =
                    $this
                        ->analizarHoja(
                            $hoja,
                            $nombreHoja,
                            $bloques,
                            $indiceMatriculas
                        );

                $personas =
                    array_merge(
                        $personas,
                        $resultado[
                            'personas'
                        ]
                    );

                $errores =
                    array_merge(
                        $errores,
                        $resultado[
                            'errores'
                        ]
                    );

                $advertencias =
                    array_merge(
                        $advertencias,
                        $resultado[
                            'advertencias'
                        ]
                    );

                $totalCapacitaciones +=
                    $resultado[
                        'total_capacitaciones'
                    ];

                $hojasAnalizadas[] = [
                    'nombre' =>
                        $nombreHoja,

                    'personas' =>
                        count(
                            $resultado[
                                'personas'
                            ]
                        ),

                    'capacitaciones' =>
                        $resultado[
                            'total_capacitaciones'
                        ],

                    'bloques_detectados' =>
                        count(
                            $bloques
                        ),
                ];
            }

            $duplicados = [];

            foreach (
                $indiceMatriculas
                as $matricula => $registros
            ) {
                if (
                    count(
                        $registros
                    ) <= 1
                ) {
                    continue;
                }

                $duplicados[] = [
                    'matricula' =>
                        $matricula,

                    'cantidad' =>
                        count(
                            $registros
                        ),

                    'registros' =>
                        $registros,
                ];
            }

            return [
                'resumen' => [
                    'hojas_esperadas' =>
                        count(
                            self::HOJAS
                        ),

                    'hojas_analizadas' =>
                        count(
                            $hojasAnalizadas
                        ),

                    'personas_detectadas' =>
                        count(
                            $personas
                        ),

                    'capacitaciones_detectadas' =>
                        $totalCapacitaciones,

                    'matriculas_duplicadas' =>
                        count(
                            $duplicados
                        ),

                    'errores' =>
                        count(
                            $errores
                        ),

                    'advertencias' =>
                        count(
                            $advertencias
                        ),
                ],

                'hojas' =>
                    $hojasAnalizadas,

                'personas' =>
                    $personas,

                'duplicados' =>
                    $duplicados,

                'errores' =>
                    $errores,

                'advertencias' =>
                    $advertencias,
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
     * Detectar automáticamente bloques
     * mediante encabezados:
     *
     * #FOLIO_ITC
     * #FOLIO_RTC
     * #FOLIO_RXQM
     * etc.
     */
    private function detectarBloquesCapacitacion(
        Worksheet $hoja
    ): array {
        $bloques = [];

        $ultimaColumna =
            Coordinate::columnIndexFromString(
                $hoja
                    ->getHighestDataColumn()
            );

        for (
            $columna = 1;
            $columna <= $ultimaColumna;
            $columna++
        ) {
            $encabezado =
                $this->valorCelda(
                    $hoja,
                    $columna,
                    self::FILA_ENCABEZADOS
                );

            if (
                !is_string(
                    $encabezado
                )
            ) {
                continue;
            }

            $encabezado =
                trim(
                    $encabezado
                );

            if (
                !preg_match(
                    '/^#FOLIO_([A-Z0-9]+)$/i',
                    $encabezado,
                    $coincidencia
                )
            ) {
                continue;
            }

            $codigo =
                strtoupper(
                    trim(
                        $coincidencia[
                            1
                        ]
                    )
                );

            $configuracion =
                self::CURSOS[
                    $codigo
                ]
                ?? [
                    'nombre' =>
                        $codigo,

                    'modalidad' =>
                        'Desconocida',
                ];

            $bloques[] = [
                'codigo' =>
                    $codigo,

                'nombre' =>
                    $configuracion[
                        'nombre'
                    ],

                'modalidad' =>
                    $configuracion[
                        'modalidad'
                    ],

                'columna_folio' =>
                    $columna,

                'columna_instructor' =>
                    $columna + 1,

                'columna_fecha_curso' =>
                    $columna + 2,

                'columna_fecha_vencimiento' =>
                    $columna + 3,

                'columna_vigencia_excel' =>
                    $columna + 4,

                'columna_no_aprobado_1' =>
                    $columna + 5,

                'columna_no_aprobado_2' =>
                    $columna + 6,

                'columna_no_aprobado_3' =>
                    $columna + 7,
            ];
        }

        return $bloques;
    }

    /**
     * Analizar una hoja.
     */
    private function analizarHoja(
        Worksheet $hoja,
        string $nombreHoja,
        array $bloques,
        array &$indiceMatriculas
    ): array {
        $personas = [];

        $errores = [];

        $advertencias = [];

        $totalCapacitaciones = 0;

        $ultimaFila =
            $hoja
                ->getHighestDataRow();

        for (
            $fila =
                self::PRIMERA_FILA_DATOS;
            $fila <= $ultimaFila;
            $fila++
        ) {
            $numeroExcel =
                $this->limpiarValor(
                    $this->valorCelda(
                        $hoja,
                        1,
                        $fila
                    )
                );

            $nombre =
                $this->limpiarTexto(
                    $this->valorCelda(
                        $hoja,
                        2,
                        $fila
                    )
                );

            $matricula =
                $this->limpiarTexto(
                    $this->valorCelda(
                        $hoja,
                        3,
                        $fila
                    )
                );

            $grado =
                $this->limpiarTexto(
                    $this->valorCelda(
                        $hoja,
                        4,
                        $fila
                    )
                );

            $estudios =
                $this->limpiarTexto(
                    $this->valorCelda(
                        $hoja,
                        5,
                        $fila
                    )
                );

            $especialidad =
                $this->limpiarTexto(
                    $this->valorCelda(
                        $hoja,
                        6,
                        $fila
                    )
                );

            $perfil =
                $this->limpiarTexto(
                    $this->valorCelda(
                        $hoja,
                        7,
                        $fila
                    )
                );

            /*
            |--------------------------------------------------------------------------
            | Ignorar filas sin persona
            |--------------------------------------------------------------------------
            */

            if (
                $nombre === null
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Matrícula
            |--------------------------------------------------------------------------
            */

            if (
                $matricula === null
            ) {
                $advertencias[] = [
                    'tipo' =>
                        'persona',

                    'hoja' =>
                        $nombreHoja,

                    'fila' =>
                        $fila,

                    'mensaje' =>
                        'La persona no tiene matrícula.',

                    'nombre' =>
                        $nombre,
                ];
            } else {
                $claveMatricula =
                    strtoupper(
                        trim(
                            $matricula
                        )
                    );

                $indiceMatriculas[
                    $claveMatricula
                ][] = [
                    'hoja' =>
                        $nombreHoja,

                    'fila' =>
                        $fila,

                    'nombre' =>
                        $nombre,

                    'matricula' =>
                        $matricula,
                ];
            }

            $capacitaciones = [];

            foreach (
                $bloques as $bloque
            ) {
                /*
                |--------------------------------------------------------------------------
                | Valores originales del bloque
                |--------------------------------------------------------------------------
                */

                $folioRaw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_folio'
                        ],
                        $fila
                    );

                $instructorRaw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_instructor'
                        ],
                        $fila
                    );

                $fechaCursoRaw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_fecha_curso'
                        ],
                        $fila
                    );

                $fechaVencimientoRaw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_fecha_vencimiento'
                        ],
                        $fila
                    );

                $vigenciaRaw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_vigencia_excel'
                        ],
                        $fila
                    );

                $noAprobado1Raw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_no_aprobado_1'
                        ],
                        $fila
                    );

                $noAprobado2Raw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_no_aprobado_2'
                        ],
                        $fila
                    );

                $noAprobado3Raw =
                    $this->valorCelda(
                        $hoja,
                        $bloque[
                            'columna_no_aprobado_3'
                        ],
                        $fila
                    );

                /*
                |--------------------------------------------------------------------------
                | Convertir fechas
                |--------------------------------------------------------------------------
                |
                | La columna "Vigencia" del Excel NO se importa como fecha.
                | PISApp calculará la vigencia usando las fechas reales.
                |
                */

                $fechaCurso =
                    $this->convertirFechaCelda(
                        $hoja,
                        $bloque[
                            'columna_fecha_curso'
                        ],
                        $fila
                    );

                $fechaVencimiento =
                    $this->convertirFechaCelda(
                        $hoja,
                        $bloque[
                            'columna_fecha_vencimiento'
                        ],
                        $fila
                    );

                /*
                |--------------------------------------------------------------------------
                | Determinar si realmente existe información de capacitación
                |--------------------------------------------------------------------------
                |
                | Una fórmula precargada como =J4+365 no cuenta como dato real
                | cuando la celda base está vacía.
                |
                */

                $fechaCursoTieneDato =
                    !$this->esValorVacio(
                        $fechaCursoRaw
                    )
                    &&
                    (
                        !$this->esFormulaExcel(
                            $fechaCursoRaw
                        )
                        ||
                        $fechaCurso !== null
                    );

                $fechaVencimientoTieneDato =
                    !$this->esValorVacio(
                        $fechaVencimientoRaw
                    )
                    &&
                    (
                        !$this->esFormulaExcel(
                            $fechaVencimientoRaw
                        )
                        ||
                        $fechaVencimiento !== null
                    );

                $hayCapacitacion =
                    !$this->esValorVacio(
                        $folioRaw
                    )
                    ||
                    !$this->esValorVacio(
                        $instructorRaw
                    )
                    ||
                    $fechaCursoTieneDato
                    ||
                    $fechaVencimientoTieneDato
                    ||
                    !$this->esValorVacio(
                        $noAprobado1Raw
                    )
                    ||
                    !$this->esValorVacio(
                        $noAprobado2Raw
                    )
                    ||
                    !$this->esValorVacio(
                        $noAprobado3Raw
                    );

                if (
                    !$hayCapacitacion
                ) {
                    continue;
                }

                $folio =
                    $this->limpiarValor(
                        $folioRaw
                    );

                $instructor =
                    $this->limpiarTexto(
                        $instructorRaw
                    );

                $requiereRevision =
                    false;

                $problemas = [];

                $sugerenciaRevision =
                    null;

                /*
                |--------------------------------------------------------------------------
                | Vigencia colocada en columna de vencimiento
                |--------------------------------------------------------------------------
                |
                | Caso observado:
                |
                | "23 días por vencer"
                |
                | dentro de la columna que debería contener una fecha.
                |
                */

                $vigenciaEnVencimiento =
                    $this->esTextoVigencia(
                        $fechaVencimientoRaw
                    )
                    &&
                    $this->esValorVacio(
                        $vigenciaRaw
                    );

                if (
                    $vigenciaEnVencimiento
                ) {
                    $requiereRevision =
                        true;

                    $problemas[] =
                        'vigencia_en_vencimiento';

                    $advertencias[] =
                        $this
                            ->crearAdvertenciaCapacitacion(
                                $nombreHoja,
                                $fila,
                                $nombre,
                                $bloque,
                                'estructura',
                                'fecha_vencimiento',
                                $this->coordenadaCelda(
                                    $bloque[
                                        'columna_fecha_vencimiento'
                                    ],
                                    $fila
                                ),
                                'El valor de vigencia parece estar colocado en la columna de vencimiento.',
                                $fechaVencimientoRaw
                            );
                }

                /*
                |--------------------------------------------------------------------------
                | Detectar bloque desplazado
                |--------------------------------------------------------------------------
                */

                $desplazadoIzquierda =
                    $this
                        ->pareceBloqueDesplazadoIzquierda(
                            $hoja,
                            $bloque,
                            $fila,
                            $folioRaw,
                            $instructorRaw,
                            $fechaCursoRaw
                        );

                if (
                    $desplazadoIzquierda
                ) {
                    $requiereRevision =
                        true;

                    $problemas[] =
                        'posible_desplazamiento_izquierda';

                    $columnaAnterior =
                        $bloque[
                            'columna_folio'
                        ] - 1;

                    $valorAnterior =
                        $this->valorCelda(
                            $hoja,
                            $columnaAnterior,
                            $fila
                        );

                    $sugerenciaRevision = [
                        'accion_sugerida' =>
                            'revisar_manualmente',

                        'folio' =>
                            $this->limpiarValor(
                                $valorAnterior
                            ),

                        'instructor' =>
                            $this->limpiarTexto(
                                $folioRaw
                            ),

                        'fecha_curso' =>
                            $this->convertirFechaCelda(
                                $hoja,
                                $bloque[
                                    'columna_instructor'
                                ],
                                $fila
                            ),

                        'fecha_vencimiento' =>
                            null,

                        'vigencia_excel_detectada' =>
                            $this->valorParaReporte(
                                $fechaCursoRaw
                            ),

                        'celda_inicio_probable' =>
                            $this->coordenadaCelda(
                                $columnaAnterior,
                                $fila
                            ),
                    ];

                    $advertencias[] =
                        $this
                            ->crearAdvertenciaCapacitacion(
                                $nombreHoja,
                                $fila,
                                $nombre,
                                $bloque,
                                'estructura',
                                'estructura_bloque',
                                $this->coordenadaCelda(
                                    $bloque[
                                        'columna_folio'
                                    ],
                                    $fila
                                ),
                                'Los datos de esta capacitación parecen estar desplazados una columna hacia la izquierda.',
                                implode(
                                    ' | ',
                                    [
                                        $this->valorParaReporte(
                                            $valorAnterior
                                        ),

                                        $this->valorParaReporte(
                                            $folioRaw
                                        ),

                                        $this->valorParaReporte(
                                            $instructorRaw
                                        ),

                                        $this->valorParaReporte(
                                            $fechaCursoRaw
                                        ),
                                    ]
                                )
                            );

                    /*
                    |--------------------------------------------------------------------------
                    | No importar automáticamente datos desplazados
                    |--------------------------------------------------------------------------
                    */

                    $folio =
                        null;

                    $instructor =
                        null;

                    $fechaCurso =
                        null;

                    $fechaVencimiento =
                        null;
                }

                /*
                |--------------------------------------------------------------------------
                | Fecha de curso inválida
                |--------------------------------------------------------------------------
                */

                if (
                    !$desplazadoIzquierda
                    &&
                    !$this->esValorVacio(
                        $fechaCursoRaw
                    )
                    &&
                    $fechaCurso === null
                ) {
                    $requiereRevision =
                        true;

                    $problemas[] =
                        'fecha_curso_invalida';

                    $advertencias[] =
                        $this
                            ->crearAdvertenciaCapacitacion(
                                $nombreHoja,
                                $fila,
                                $nombre,
                                $bloque,
                                'fecha',
                                'fecha_curso',
                                $this->coordenadaCelda(
                                    $bloque[
                                        'columna_fecha_curso'
                                    ],
                                    $fila
                                ),
                                'La fecha de curso no pudo interpretarse.',
                                $fechaCursoRaw
                            );
                }

                /*
                |--------------------------------------------------------------------------
                | Fecha de vencimiento inválida
                |--------------------------------------------------------------------------
                */

                if (
                    !$desplazadoIzquierda
                    &&
                    !$this->esValorVacio(
                        $fechaVencimientoRaw
                    )
                    &&
                    $fechaVencimiento === null
                    &&
                    !$vigenciaEnVencimiento
                    &&
                    !$this->formulaFechaDependeDeValorVacio(
                        $hoja,
                        $fechaVencimientoRaw
                    )
                ) {
                    $requiereRevision =
                        true;

                    $problemas[] =
                        'fecha_vencimiento_invalida';

                    $advertencias[] =
                        $this
                            ->crearAdvertenciaCapacitacion(
                                $nombreHoja,
                                $fila,
                                $nombre,
                                $bloque,
                                'fecha',
                                'fecha_vencimiento',
                                $this->coordenadaCelda(
                                    $bloque[
                                        'columna_fecha_vencimiento'
                                    ],
                                    $fila
                                ),
                                'La fecha de vencimiento no pudo interpretarse.',
                                $fechaVencimientoRaw
                            );
                }

                /*
                |--------------------------------------------------------------------------
                | Fecha de curso futura
                |--------------------------------------------------------------------------
                |
                | Como estamos importando HISTORIAL, una fecha de curso posterior
                | al día actual no debe convertirse silenciosamente en antecedente.
                |
                | Se conserva para revisión manual, pero la persistencia la omitirá
                | mientras requiere_revision sea true.
                |
                */

                if (
                    !$desplazadoIzquierda
                    &&
                    $fechaCurso !== null
                    &&
                    $this->esFechaPosteriorAHoy(
                        $fechaCurso
                    )
                ) {
                    $requiereRevision =
                        true;

                    $problemas[] =
                        'fecha_curso_futura';

                    $advertencias[] =
                        $this
                            ->crearAdvertenciaCapacitacion(
                                $nombreHoja,
                                $fila,
                                $nombre,
                                $bloque,
                                'fecha',
                                'fecha_curso',
                                $this->coordenadaCelda(
                                    $bloque[
                                        'columna_fecha_curso'
                                    ],
                                    $fila
                                ),
                                'La fecha de curso está en el futuro y requiere revisión.',
                                $fechaCursoRaw
                            );
                }

                /*
                |--------------------------------------------------------------------------
                | Vencimiento anterior al curso
                |--------------------------------------------------------------------------
                */

                if (
                    !$desplazadoIzquierda
                    &&
                    $fechaCurso !== null
                    &&
                    $fechaVencimiento !== null
                    &&
                    $fechaVencimiento < $fechaCurso
                ) {
                    $requiereRevision =
                        true;

                    $problemas[] =
                        'vencimiento_anterior_al_curso';

                    $advertencias[] =
                        $this
                            ->crearAdvertenciaCapacitacion(
                                $nombreHoja,
                                $fila,
                                $nombre,
                                $bloque,
                                'fecha',
                                'fecha_vencimiento',
                                $this->coordenadaCelda(
                                    $bloque[
                                        'columna_fecha_vencimiento'
                                    ],
                                    $fila
                                ),
                                'La fecha de vencimiento es anterior a la fecha del curso.',
                                $fechaVencimientoRaw
                            );
                }

                /*
                |--------------------------------------------------------------------------
                | Capacitación detectada
                |--------------------------------------------------------------------------
                */

                $capacitaciones[] = [
                    'codigo_excel' =>
                        $bloque[
                            'codigo'
                        ],

                    'curso' =>
                        $bloque[
                            'nombre'
                        ],

                    'modalidad' =>
                        $bloque[
                            'modalidad'
                        ],

                    'folio' =>
                        $folio,

                    'instructor' =>
                        $instructor,

                    'fecha_curso' =>
                        $fechaCurso,

                    'fecha_vencimiento' =>
                        $fechaVencimiento,

                    'no_aprobado_1' =>
                        $this->limpiarValor(
                            $noAprobado1Raw
                        ),

                    'no_aprobado_2' =>
                        $this->limpiarValor(
                            $noAprobado2Raw
                        ),

                    'no_aprobado_3' =>
                        $this->limpiarValor(
                            $noAprobado3Raw
                        ),

                    'requiere_revision' =>
                        $requiereRevision,

                    'problemas' =>
                        $problemas,

                    'sugerencia_revision' =>
                        $sugerenciaRevision,

                    /*
                    |--------------------------------------------------------------------------
                    | Trazabilidad
                    |--------------------------------------------------------------------------
                    */

                    'origen_excel' => [
                        'folio' =>
                            $this->valorParaReporte(
                                $folioRaw
                            ),

                        'instructor' =>
                            $this->valorParaReporte(
                                $instructorRaw
                            ),

                        'fecha_curso' =>
                            $this->valorParaReporte(
                                $fechaCursoRaw
                            ),

                        'fecha_vencimiento' =>
                            $this->valorParaReporte(
                                $fechaVencimientoRaw
                            ),

                        'vigencia' =>
                            $this->valorParaReporte(
                                $vigenciaRaw
                            ),
                    ],
                ];

                $totalCapacitaciones++;
            }

            /*
            |--------------------------------------------------------------------------
            | Persona analizada
            |--------------------------------------------------------------------------
            */

            $personas[] = [
                'hoja' =>
                    $nombreHoja,

                'fila_excel' =>
                    $fila,

                'numero_excel' =>
                    $numeroExcel,

                'nombre' =>
                    $nombre,

                'matricula' =>
                    $matricula,

                'grado' =>
                    $grado,

                'estudios' =>
                    $estudios,

                'especialidad' =>
                    $especialidad,

                'perfil' =>
                    $perfil,

                'estado_origen' =>
                    $this->estadoOrigen(
                        $nombreHoja
                    ),

                'activo_sugerido' =>
                    $nombreHoja !== 'Bajas',

                'capacitaciones' =>
                    $capacitaciones,
            ];
        }

        return [
            'personas' =>
                $personas,

            'errores' =>
                $errores,

            'advertencias' =>
                $advertencias,

            'total_capacitaciones' =>
                $totalCapacitaciones,
        ];
    }

    /**
     * Construir una advertencia
     * con contexto de la capacitación.
     */
    private function crearAdvertenciaCapacitacion(
        string $hoja,
        int $fila,
        string $nombre,
        array $bloque,
        string $tipo,
        string $campo,
        string $celda,
        string $mensaje,
        mixed $valor
    ): array {
        return [
            'tipo' =>
                $tipo,

            'hoja' =>
                $hoja,

            'fila' =>
                $fila,

            'mensaje' =>
                $mensaje,

            'nombre' =>
                $nombre,

            'codigo' =>
                $bloque[
                    'codigo'
                ],

            'curso' =>
                $bloque[
                    'nombre'
                ],

            'modalidad' =>
                $bloque[
                    'modalidad'
                ],

            'campo' =>
                $campo,

            'celda' =>
                $celda,

            'valor' =>
                $this->valorParaReporte(
                    $valor
                ),
        ];
    }

    /**
     * Obtener valor bruto de una celda.
     */
    private function valorCelda(
        Worksheet $hoja,
        int $columna,
        int $fila
    ): mixed {
        return $hoja
            ->getCell(
                $this->coordenadaCelda(
                    $columna,
                    $fila
                )
            )
            ->getValue();
    }

    /**
     * Convertir columna + fila
     * a coordenada de Excel.
     *
     * Ejemplo:
     *
     * 78 + 559 = BZ559
     */
    private function coordenadaCelda(
        int $columna,
        int $fila
    ): string {
        return
            Coordinate::stringFromColumnIndex(
                $columna
            )
            . $fila;
    }

    /**
     * Convertir una celda de fecha.
     */
    private function convertirFechaCelda(
        Worksheet $hoja,
        int $columna,
        int $fila
    ): ?string {
        return $this
            ->convertirFechaCoordenada(
                $hoja,
                $this->coordenadaCelda(
                    $columna,
                    $fila
                )
            );
    }

    /**
     * Resolver fechas y fórmulas.
     *
     * Entiende:
     *
     * =J4+365
     * =$J$4+365
     * =BF148+365
     * =$BY$178+365
     * =J4-30
     */
    private function convertirFechaCoordenada(
        Worksheet $hoja,
        string $coordenada,
        array $visitadas = []
    ): ?string {
        $coordenada =
            strtoupper(
                trim(
                    $coordenada
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Prevenir referencias circulares
        |--------------------------------------------------------------------------
        */

        if (
            $coordenada === ''
            ||
            in_array(
                $coordenada,
                $visitadas,
                true
            )
        ) {
            return null;
        }

        $visitadas[] =
            $coordenada;

        $celda =
            $hoja
                ->getCell(
                    $coordenada
                );

        $valor =
            $celda
                ->getValue();

        /*
        |--------------------------------------------------------------------------
        | Valor directo
        |--------------------------------------------------------------------------
        */

        if (
            !$this->esFormulaExcel(
                $valor
            )
        ) {
            return $this
                ->convertirFecha(
                    $valor
                );
        }

        $formula =
            trim(
                (string) $valor
            );

        /*
        |--------------------------------------------------------------------------
        | Fórmula simple: =CELDA +/- DÍAS
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^=\s*\$?([A-Z]{1,3})\$?(\d+)\s*([+-])\s*(\d+)\s*$/i',
                $formula,
                $coincidencia
            )
        ) {
            $referencia =
                strtoupper(
                    $coincidencia[
                        1
                    ]
                )
                .
                $coincidencia[
                    2
                ];

            $operador =
                $coincidencia[
                    3
                ];

            $dias =
                (int)
                $coincidencia[
                    4
                ];

            $fechaBase =
                $this
                    ->convertirFechaCoordenada(
                        $hoja,
                        $referencia,
                        $visitadas
                    );

            if (
                $fechaBase === null
            ) {
                return null;
            }

            try {
                $modificador =
                    (
                        $operador === '-'
                            ? '-'
                            : '+'
                    )
                    . $dias
                    . ' days';

                $fechaCalculada =
                    (
                        new DateTimeImmutable(
                            $fechaBase
                        )
                    )
                        ->modify(
                            $modificador
                        )
                        ->format(
                            'Y-m-d'
                        );

                return
                    $this->fechaDentroDeRango(
                        $fechaCalculada
                    )
                        ? $fechaCalculada
                        : null;
            } catch (
                Throwable
            ) {
                return null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Resultado calculado previamente por Excel
        |--------------------------------------------------------------------------
        */

        try {
            $valorCalculadoAnterior =
                $celda
                    ->getOldCalculatedValue();

            if (
                !$this->esValorVacio(
                    $valorCalculadoAnterior
                )
                &&
                !$this->esFormulaExcel(
                    $valorCalculadoAnterior
                )
            ) {
                $fecha =
                    $this->convertirFecha(
                        $valorCalculadoAnterior
                    );

                if (
                    $fecha !== null
                ) {
                    return $fecha;
                }
            }
        } catch (
            Throwable
        ) {
            /*
             * Continuamos con getCalculatedValue().
             */
        }

        /*
        |--------------------------------------------------------------------------
        | Intentar calcular la fórmula
        |--------------------------------------------------------------------------
        */

        try {
            $valorCalculado =
                $celda
                    ->getCalculatedValue();

            if (
                !$this->esValorVacio(
                    $valorCalculado
                )
                &&
                !$this->esFormulaExcel(
                    $valorCalculado
                )
            ) {
                $fecha =
                    $this->convertirFecha(
                        $valorCalculado
                    );

                if (
                    $fecha !== null
                ) {
                    return $fecha;
                }
            }
        } catch (
            Throwable
        ) {
            /*
             * No se inventa una fecha.
             */
        }

        return null;
    }

    /**
     * Detectar si una fórmula depende
     * de una celda sin información.
     *
     * Ejemplo:
     *
     * =BF148+365
     *
     * con BF148 = --
     */
    private function formulaFechaDependeDeValorVacio(
        Worksheet $hoja,
        mixed $valor
    ): bool {
        if (
            !$this->esFormulaExcel(
                $valor
            )
        ) {
            return false;
        }

        $formula =
            trim(
                (string) $valor
            );

        if (
            !preg_match(
                '/^=\s*\$?([A-Z]{1,3})\$?(\d+)\s*[+-]\s*\d+\s*$/i',
                $formula,
                $coincidencia
            )
        ) {
            return false;
        }

        $referencia =
            strtoupper(
                $coincidencia[
                    1
                ]
            )
            .
            $coincidencia[
                2
            ];

        $valorBase =
            $hoja
                ->getCell(
                    $referencia
                )
                ->getValue();

        return $this
            ->esValorVacio(
                $valorBase
            );
    }

    /**
     * Saber si un valor es una fórmula.
     */
    private function esFormulaExcel(
        mixed $valor
    ): bool {
        return
            is_string(
                $valor
            )
            &&
            str_starts_with(
                ltrim(
                    $valor
                ),
                '='
            );
    }

    /**
     * Detectar textos calculados de vigencia.
     *
     * Ejemplos:
     *
     * 23 días por vencer
     * 317 días por vencer
     * 616 días vencido
     */
    private function esTextoVigencia(
        mixed $valor
    ): bool {
        if (
            !is_string(
                $valor
            )
        ) {
            return false;
        }

        $texto =
            trim(
                $valor
            );

        return
            preg_match(
                '/^\d+\s+d[ií]a(?:s)?\s+(?:por\s+vencer|vencid[oa]s?)$/iu',
                $texto
            )
            === 1;
    }

    /**
     * Detectar de forma estricta
     * un bloque desplazado una columna
     * hacia la izquierda.
     */
    private function pareceBloqueDesplazadoIzquierda(
        Worksheet $hoja,
        array $bloque,
        int $fila,
        mixed $folioRaw,
        mixed $instructorRaw,
        mixed $fechaCursoRaw
    ): bool {
        $columnaFolio =
            $bloque[
                'columna_folio'
            ];

        if (
            $columnaFolio <= 1
        ) {
            return false;
        }

        $valorAnterior =
            $this->valorCelda(
                $hoja,
                $columnaFolio - 1,
                $fila
            );

        /*
         * Exigimos el patrón completo
         * para evitar falsos positivos.
         */

        if (
            $this->esValorVacio(
                $valorAnterior
            )
            ||
            !is_numeric(
                $valorAnterior
            )
            ||
            $this->esValorVacio(
                $folioRaw
            )
            ||
            is_numeric(
                $folioRaw
            )
            ||
            $this->esValorVacio(
                $instructorRaw
            )
            ||
            !$this->esTextoVigencia(
                $fechaCursoRaw
            )
        ) {
            return false;
        }

        /*
         * La columna donde debería encontrarse
         * el instructor contiene una fecha.
         */

        return
            $this->convertirFechaCelda(
                $hoja,
                $bloque[
                    'columna_instructor'
                ],
                $fila
            )
            !== null;
    }

    /**
     * Comprobar rango razonable de fecha.
     */
    private function fechaDentroDeRango(
        string $fecha
    ): bool {
        return
            $fecha >= self::FECHA_MINIMA
            &&
            $fecha <= self::FECHA_MAXIMA;
    }

    /**
     * Detectar una fecha de curso futura.
     */
    private function esFechaPosteriorAHoy(
        string $fecha
    ): bool {
        try {
            $fechaCurso =
                new DateTimeImmutable(
                    $fecha
                );

            $hoy =
                new DateTimeImmutable(
                    'today'
                );

            return
                $fechaCurso > $hoy;
        } catch (
            Throwable
        ) {
            return false;
        }
    }

    /**
     * Convertir fecha Excel.
     */
    private function convertirFecha(
        mixed $valor
    ): ?string {
        if (
            $this->esValorVacio(
                $valor
            )
        ) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Objeto DateTime
        |--------------------------------------------------------------------------
        */

        if (
            $valor
            instanceof
            DateTimeInterface
        ) {
            $fecha =
                $valor
                    ->format(
                        'Y-m-d'
                    );

            return
                $this->fechaDentroDeRango(
                    $fecha
                )
                    ? $fecha
                    : null;
        }

        /*
        |--------------------------------------------------------------------------
        | Serial numérico de Excel
        |--------------------------------------------------------------------------
        |
        | Primero convertimos el número.
        | Luego comprobamos que el resultado esté dentro del rango permitido.
        |
        | Esto evita:
        |
        | 4   -> 1900-01-04
        | 18  -> 1900-01-18
        | 29  -> 1900-01-29
        |
        */

        if (
            is_numeric(
                $valor
            )
        ) {
            $numero =
                (float) $valor;

            if (
                $numero <= 0
                ||
                $numero > 100000
            ) {
                return null;
            }

            try {
                $fecha =
                    Date::excelToDateTimeObject(
                        $numero
                    )
                    ->format(
                        'Y-m-d'
                    );

                return
                    $this->fechaDentroDeRango(
                        $fecha
                    )
                        ? $fecha
                        : null;
            } catch (
                Throwable
            ) {
                return null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Texto
        |--------------------------------------------------------------------------
        */

        if (
            !is_string(
                $valor
            )
        ) {
            return null;
        }

        $texto =
            trim(
                $valor
            );

        if (
            $texto === ''
            ||
            $this->esFormulaExcel(
                $texto
            )
        ) {
            return null;
        }

        $fecha =
            $this->convertirFechaTexto(
                $texto
            );

        if (
            $fecha === null
        ) {
            return null;
        }

        return
            $this->fechaDentroDeRango(
                $fecha
            )
                ? $fecha
                : null;
    }

    /**
     * Convertir únicamente formatos
     * conocidos.
     *
     * Evita interpretar textos descriptivos
     * accidentalmente como fechas.
     */
    private function convertirFechaTexto(
        string $texto
    ): ?string {
        $texto =
            trim(
                $texto
            );

        if (
            $texto === ''
        ) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Formatos numéricos
        |--------------------------------------------------------------------------
        */

        $formatos = [
            '!Y-m-d',
            '!d/m/Y',
            '!d-m-Y',
            '!d.m.Y',
            '!d/m/y',
            '!d-m-y',
            '!d.m.y',
        ];

        foreach (
            $formatos as $formato
        ) {
            $fecha =
                DateTimeImmutable::createFromFormat(
                    $formato,
                    $texto
                );

            $errores =
                DateTimeImmutable::getLastErrors();

            if (
                $fecha !== false
                &&
                (
                    $errores === false
                    ||
                    (
                        $errores[
                            'warning_count'
                        ] === 0
                        &&
                        $errores[
                            'error_count'
                        ] === 0
                    )
                )
            ) {
                return $fecha
                    ->format(
                        'Y-m-d'
                    );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Meses abreviados en español
        |--------------------------------------------------------------------------
        |
        | 17-ene-24
        | 05-ago-26
        | 18-sep-25
        |
        */

        $meses = [
            'ene' => 1,
            'feb' => 2,
            'mar' => 3,
            'abr' => 4,
            'may' => 5,
            'jun' => 6,
            'jul' => 7,
            'ago' => 8,
            'sep' => 9,
            'sept' => 9,
            'oct' => 10,
            'nov' => 11,
            'dic' => 12,
        ];

        if (
            preg_match(
                '/^(\d{1,2})[-\/\s](ene|feb|mar|abr|may|jun|jul|ago|sep|sept|oct|nov|dic)[-\/\s](\d{2}|\d{4})$/iu',
                $texto,
                $coincidencia
            )
        ) {
            $dia =
                (int)
                $coincidencia[
                    1
                ];

            $mesTexto =
                strtolower(
                    $coincidencia[
                        2
                    ]
                );

            $anio =
                (int)
                $coincidencia[
                    3
                ];

            $mes =
                $meses[
                    $mesTexto
                ]
                ?? null;

            if (
                $mes === null
            ) {
                return null;
            }

            /*
             * Años de dos dígitos.
             *
             * 24 -> 2024
             * 69 -> 2069
             * 70 -> 1970
             */

            if (
                $anio < 100
            ) {
                $anio +=
                    $anio <= 69
                        ? 2000
                        : 1900;
            }

            if (
                !checkdate(
                    $mes,
                    $dia,
                    $anio
                )
            ) {
                return null;
            }

            return sprintf(
                '%04d-%02d-%02d',
                $anio,
                $mes,
                $dia
            );
        }

        return null;
    }

    /**
     * Limpiar texto.
     */
    private function limpiarTexto(
        mixed $valor
    ): ?string {
        if (
            $this->esValorVacio(
                $valor
            )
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

        $texto =
            preg_replace(
                '/\s+/u',
                ' ',
                $texto
            );

        if (
            $texto === null
            ||
            $texto === ''
        ) {
            return null;
        }

        return $texto;
    }

    /**
     * Limpiar valor de texto
     * o número.
     */
    private function limpiarValor(
        mixed $valor
    ): int|float|string|null {
        if (
            $this->esValorVacio(
                $valor
            )
        ) {
            return null;
        }

        if (
            is_int(
                $valor
            )
        ) {
            return $valor;
        }

        if (
            is_float(
                $valor
            )
        ) {
            return
                floor(
                    $valor
                )
                ===
                $valor
                    ? (int) $valor
                    : $valor;
        }

        if (
            is_numeric(
                $valor
            )
        ) {
            $numero =
                (float) $valor;

            return
                floor(
                    $numero
                )
                ===
                $numero
                    ? (int) $numero
                    : $numero;
        }

        if (
            is_string(
                $valor
            )
        ) {
            $texto =
                trim(
                    $valor
                );

            return
                $texto !== ''
                    ? $texto
                    : null;
        }

        return null;
    }

    /**
     * Valores del Excel considerados
     * ausencia de información.
     */
    private function esValorVacio(
        mixed $valor
    ): bool {
        if (
            $valor === null
        ) {
            return true;
        }

        if (
            !is_string(
                $valor
            )
        ) {
            return false;
        }

        $texto =
            strtoupper(
                trim(
                    $valor
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Celdas visualmente inválidas
        |--------------------------------------------------------------------------
        |
        | Excel puede mostrar:
        |
        | ###
        | ####
        | #####
        |
        | No representan información real.
        |
        */

        if (
            preg_match(
                '/^#+$/',
                $texto
            )
        ) {
            return true;
        }

        return in_array(
            $texto,
            [
                '',
                '--',
                '#VALUE!',
                '#VALOR!',
                '#N/A',
                '#REF!',
                '#DIV/0!',
                '#NAME?',
                '#NUM!',
                '#NULL!',
            ],
            true
        );
    }

    /**
     * Convertir un valor a texto
     * para mostrarlo en advertencias.
     */
    private function valorParaReporte(
        mixed $valor
    ): string {
        if (
            $valor === null
        ) {
            return '';
        }

        if (
            $valor
            instanceof
            DateTimeInterface
        ) {
            return $valor
                ->format(
                    'Y-m-d'
                );
        }

        if (
            is_scalar(
                $valor
            )
        ) {
            return trim(
                (string) $valor
            );
        }

        return '';
    }

    /**
     * Clasificación del origen.
     *
     * No reemplaza tipo_personal
     * ni perfil.
     */
    private function estadoOrigen(
        string $hoja
    ): string {
        return match (
            $hoja
        ) {
            'P. Operativo' =>
                'operativo',

            'Personal no operativo' =>
                'no_operativo',

            'Bajas' =>
                'baja',

            default =>
                'desconocido',
        };
    }
}