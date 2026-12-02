<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Illuminate\Support\Str;

class LectorListaGrupoService
{
    private const ALIAS = [
        'numero' => ['no', 'numero', 'num', 'n'],
        'empleo' => ['empleo', 'grado', 'rango'],
        'nombre' => [
            'nombre', 'nombres', 'nombre completo',
            'nombre del participante'
        ],
        'matricula' => [
            'matricula', 'numero de matricula',
            'num matricula'
        ],
        'curp' => ['curp'],
        'area' => [
            'area donde labora', 'area', 'adscripcion',
            'area de adscripcion'
        ],
        'escolaridad' => [
            'nivel de estudios', 'escolaridad',
            'grado de estudios'
        ],
        'curso' => [
            'curso', 'nombre del curso', 'capacitacion'
        ],
        'compania' => ['cia', 'compania', 'compañia'],
        'perfil' => ['perfil', 'puesto', 'cargo'],
    ];

    public function previsualizar(string $rutaArchivo): array
    {
        if (!is_file($rutaArchivo)) {
            throw ValidationException::withMessages([
                'archivo' => 'No se encontró el archivo Excel.',
            ]);
        }

        $lector = new Xlsx();
        $lector->setReadDataOnly(true);

        $libro = $lector->load($rutaArchivo);

        try {
            // Solo primera hoja. Las auxiliares se ignoran.
            $hoja = $libro->getSheet(0);

            $encabezado = $this->detectarEncabezados($hoja);

            if ($encabezado === null) {
                throw ValidationException::withMessages([
                    'archivo' =>
                        'No se encontraron los encabezados '
                        . 'Nombre, Matrícula y CURP '
                        . 'en las primeras 30 filas.',
                ]);
            }

            $filaEncabezados = $encabezado['fila'];
            $columnas = $encabezado['columnas'];

            $participantes = [];
            $errores = [];
            $identificadores = [];

            $cursoGeneral = '';

            for (
                $fila = $filaEncabezados + 1;
                $fila <= $hoja->getHighestDataRow();
                $fila++
            ) {
                $nombre = $this->dato(
                    $hoja, $columnas, 'nombre', $fila
                );

                $matricula = $this->dato(
                    $hoja, $columnas, 'matricula', $fila
                );

                $curp = strtoupper($this->dato(
                    $hoja, $columnas, 'curp', $fila
                ));

                $numero = $this->dato(
                    $hoja, $columnas, 'numero', $fila
                );

                $curso = $this->dato(
                    $hoja, $columnas, 'curso', $fila
                );

                // Las celdas de curso pueden estar vacías
                // porque el título aplica a todo el grupo.
                if ($curso !== '') {
                    if (
                        $cursoGeneral !== '' &&
                        $this->normalizar($curso)
                            !== $this->normalizar($cursoGeneral)
                    ) {
                        $errores[] = [
                            'fila' => $fila,
                            'mensaje' =>
                                'Se encontró otro nombre de curso. '
                                . 'Revisar si el archivo contiene '
                                . 'más de una capacitación.',
                        ];
                    }

                    if ($cursoGeneral === '') {
                        $cursoGeneral = $curso;
                    }
                }

                // Ignorar filas sin datos de identificación.
// Pueden contener formatos, fórmulas o numeraciones residuales.
if (
    $nombre === '' &&
    $matricula === '' &&
    $curp === ''
) {
    continue;
}

                if (
                    $nombre === '' ||
                    $matricula === '' ||
                    $curp === ''
                ) {
                    $errores[] = [
                        'fila' => $fila,
                        'mensaje' =>
                            'Registro incompleto: faltan '
                            . 'nombre, matrícula o CURP.',
                    ];

                    continue;
                }

                // Detectar duplicados dentro del mismo Excel.
                foreach ([
                    'CURP' => $curp,
                    'matrícula' => strtoupper($matricula),
                ] as $tipo => $valor) {
                    $clave = $tipo . ':' . $valor;

                    if (isset($identificadores[$clave])) {
                        $errores[] = [
                            'fila' => $fila,
                            'mensaje' =>
                                "Posible duplicado por {$tipo}. "
                                . 'Primera aparición: fila '
                                . $identificadores[$clave] . '.',
                        ];
                    } else {
                        $identificadores[$clave] = $fila;
                    }
                }

                $participantes[] = [
                    'fila_excel' => $fila,
                    'numero' => $numero,
                    'empleo' => $this->dato(
                        $hoja, $columnas, 'empleo', $fila
                    ),
                    'nombre' => $nombre,
                    'matricula' => $matricula,
                    'curp' => $curp,
                    'area' => $this->dato(
                        $hoja, $columnas, 'area', $fila
                    ),
                    'escolaridad' => $this->dato(
                        $hoja, $columnas, 'escolaridad', $fila
                    ),
                    'curso_excel' => $curso,
                    'compania' => $this->dato(
                        $hoja, $columnas, 'compania', $fila
                    ),
                    'perfil' => $this->dato(
                        $hoja, $columnas, 'perfil', $fila
                    ),
                ];
            }

            if (count($participantes) === 0) {
                throw ValidationException::withMessages([
                    'archivo' =>
                        'No se encontraron participantes válidos '
                        . 'en la primera hoja.',
                ]);
            }

            return [
                'tipo' => 'LISTA_GRUPO',
                'hoja' => $hoja->getTitle(),
                'fila_encabezados' => $filaEncabezados,
                'columnas_detectadas' => $columnas,
                'curso_detectado' => $cursoGeneral,
                'total_participantes' => count($participantes),
                'participantes' => $participantes,
                'errores' => $errores,
                'guardado' => false,
            ];
        } finally {
            $libro->disconnectWorksheets();
        }
    }

    private function detectarEncabezados($hoja): ?array
    {
        $limite = min(30, $hoja->getHighestDataRow());
        $maxColumna = Coordinate::columnIndexFromString(
            $hoja->getHighestDataColumn()
        );

        for ($fila = 1; $fila <= $limite; $fila++) {
            $columnas = [];

            for ($columna = 1; $columna <= $maxColumna; $columna++) {
                $texto = $this->normalizar(
    (string) $hoja->getCell(
        Coordinate::stringFromColumnIndex($columna) . $fila
    )->getValue()
);

                foreach (self::ALIAS as $campo => $aliases) {
                    foreach ($aliases as $alias) {
                        if (
                            $texto === $this->normalizar($alias)
                            && !isset($columnas[$campo])
                        ) {
                            $columnas[$campo] = $columna;
                            break;
                        }
                    }
                }
            }

            if (
                isset(
                    $columnas['nombre'],
                    $columnas['matricula'],
                    $columnas['curp']
                )
            ) {
                return [
                    'fila' => $fila,
                    'columnas' => $columnas,
                ];
            }
        }

        return null;
    }

    private function dato(
        $hoja,
        array $columnas,
        string $campo,
        int $fila
    ): string {
        if (!isset($columnas[$campo])) {
            return '';
        }

        $celda = $hoja->getCell(
            Coordinate::stringFromColumnIndex(
                $columnas[$campo]
            ) . $fila
        );

        return trim((string) $celda->getValue());
    }

    private function normalizar(string $texto): string
    {
        return preg_replace(
            '/[^a-z0-9]+/',
            '',
            mb_strtolower(Str::ascii($texto))
        ) ?? '';
    }
}
