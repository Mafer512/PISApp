<?php

namespace App\Console\Commands;

use App\Models\Persona;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;

class NormalizarNombresPersonas extends Command
{
    protected $signature =
        'personas:normalizar-nombres
        {--limit=0 : Limitar la cantidad de personas analizadas}';

    protected $description =
        'Simula la separación de nombres y apellidos sin modificar la base de datos.';

    private const PARTICULAS = [
        'de',
        'del',
        'la',
        'las',
        'los',
        'san',
        'santa',
    ];

    private const APELLIDOS_COMPUESTOS_ANTERIORES = [
        ['de', 'la', 'cruz'],
        ['de', 'la', 'rosa'],
        ['de', 'los', 'santos'],
        ['del', 'angel'],
        ['de', 'leon'],
        ['de', 'dios'],
        ['de', 'paz'],
        ['de', 'santiago'],
        ['de', 'olmos'],
        ['de', 'luna'],
        ['del', 'rio'],
        ['san', 'martin'],
    ];

    private const APELLIDOS_COMPUESTOS_FINALES = [
        ['de', 'la', 'cruz'],
        ['de', 'la', 'rosa'],
        ['de', 'los', 'santos'],
        ['del', 'angel'],
        ['de', 'leon'],
        ['de', 'dios'],
        ['de', 'paz'],
        ['de', 'santiago'],
        ['de', 'olmos'],
        ['de', 'luna'],
        ['del', 'rio'],
        ['san', 'martin'],
        ['de', 'jesus'],
    ];

    private const FRASES_NOMBRE = [
        ['de', 'jesus'],
        ['del', 'carmen'],
        ['del', 'rocio'],
        ['de', 'los', 'angeles'],
        ['del', 'consuelo'],
        ['de', 'dios'],
    ];

    public function handle(): int
    {
        $limit = max(
            0,
            (int) $this->option('limit')
        );

        $this->newLine();

        $this->info(
            'PISApp - Simulación V2 de normalización de nombres'
        );

        $this->line(
            'Este proceso NO modificará la base de datos.'
        );

        $this->newLine();

        $query = Persona::query()
            ->where(function ($query) {
                $query
                    ->whereNull('apellido_paterno')
                    ->orWhere(
                        'apellido_paterno',
                        ''
                    );
            })
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit(
                $limit
            );
        }

        $personas = $query->get([
            'id',
            'nombres',
            'apellido_paterno',
            'apellido_materno',
            'curp',
            'numero_empleado',
            'matricula_gn',
        ]);

        if ($personas->isEmpty()) {
            $this->info(
                'No hay personas pendientes de normalizar.'
            );

            return self::SUCCESS;
        }

        $estadisticas =
            $this->construirEstadisticas(
                $personas
            );

        $marcaTiempo =
            now()->format(
                'Ymd_His'
            );

        $rutaCompleta =
            storage_path(
                'app/normalizacion_nombres_preview_v2_'
                . $marcaTiempo
                . '.csv'
            );

        $rutaRevision =
            storage_path(
                'app/normalizacion_nombres_revision_v2_'
                . $marcaTiempo
                . '.csv'
            );

        $archivoCompleto =
            $this->crearCsv(
                $rutaCompleta
            );

        $archivoRevision =
            $this->crearCsv(
                $rutaRevision
            );

        $encabezados = [
            'ID',
            'IDENTIFICADOR',
            'ORIGINAL',
            'NOMBRES_PROPUESTOS',
            'APELLIDO_PATERNO_PROPUESTO',
            'APELLIDO_MATERNO_PROPUESTO',
            'NOMBRE_ALFABETICO_PROPUESTO',
            'ESTADO',
            'CONFIANZA',
            'MOTIVO',
        ];

        $this->escribirFilaCsv(
            $archivoCompleto,
            $encabezados
        );

        $this->escribirFilaCsv(
            $archivoRevision,
            $encabezados
        );

        $conteos = [];
        $muestra = [];
        $totalRevision = 0;

        foreach ($personas as $persona) {
            $propuesta =
                $this->proponerSeparacion(
                    (string) $persona->nombres,
                    $estadisticas
                );

            $estado =
                $propuesta['estado'];

            $conteos[$estado] =
                ($conteos[$estado] ?? 0) + 1;

            $identificador =
                $persona->curp
                ?: $persona->numero_empleado
                ?: $persona->matricula_gn
                ?: '';

            $fila = [
                $persona->id,
                $identificador,
                $propuesta['original'],
                $propuesta['nombres'],
                $propuesta['apellido_paterno'],
                $propuesta['apellido_materno'],
                $propuesta['nombre_alfabetico'],
                $estado,
                $propuesta['confianza'],
                $propuesta['motivo'],
            ];

            $this->escribirFilaCsv(
                $archivoCompleto,
                $fila
            );

            if (
                $this->requiereRevision(
                    $estado
                )
            ) {
                $totalRevision++;

                $this->escribirFilaCsv(
                    $archivoRevision,
                    $fila
                );
            }

            if (count($muestra) < 40) {
                $muestra[] = [
                    $persona->id,
                    $propuesta['original'],
                    $propuesta[
                        'nombre_alfabetico'
                    ],
                    $estado,
                    $propuesta['confianza'],
                ];
            }
        }

        fclose(
            $archivoCompleto
        );

        fclose(
            $archivoRevision
        );

        $this->table(
            [
                'ID',
                'Original',
                'Propuesta alfabética',
                'Estado',
                'Confianza',
            ],
            $muestra
        );

        $this->newLine();

        $this->info(
            'Resumen de la simulación V2'
        );

        $filasResumen = [];

        foreach (
            $conteos as
            $estado => $cantidad
        ) {
            $filasResumen[] = [
                $estado,
                $cantidad,
            ];
        }

        $filasResumen[] = [
            'TOTAL_ANALIZADAS',
            $personas->count(),
        ];

        $filasResumen[] = [
            'TOTAL_REQUIERE_REVISION',
            $totalRevision,
        ];

        $this->table(
            [
                'Estado',
                'Cantidad',
            ],
            $filasResumen
        );

        $this->newLine();

        $this->warn(
            'IMPORTANTE: no se modificó ningún registro.'
        );

        $this->line(
            'CSV completo:'
        );

        $this->line(
            $rutaCompleta
        );

        $this->newLine();

        $this->line(
            'CSV solamente para revisión:'
        );

        $this->line(
            $rutaRevision
        );

        $this->newLine();

        return self::SUCCESS;
    }

    private function construirEstadisticas(
        Collection $personas
    ): array {
        $estadisticas = [
            'primero' => [],
            'ultimo' => [],
            'nombre_base' => [],
            'apellido_base' => [],
        ];

        foreach ($personas as $persona) {
            $tokens =
                $this->tokens(
                    (string) $persona->nombres
                );

            if ($tokens === []) {
                continue;
            }

            $this->incrementar(
                $estadisticas['primero'],
                $this->normalizarToken(
                    $tokens[0]
                )
            );

            $this->incrementar(
                $estadisticas['ultimo'],
                $this->normalizarToken(
                    $tokens[
                        count($tokens) - 1
                    ]
                )
            );

            if (
                count($tokens) < 4
                || $this->contieneParticulas(
                    $tokens
                )
            ) {
                continue;
            }

            foreach (
                array_slice(
                    $tokens,
                    0,
                    count($tokens) - 2
                ) as $token
            ) {
                $this->incrementar(
                    $estadisticas[
                        'nombre_base'
                    ],
                    $this->normalizarToken(
                        $token
                    )
                );
            }

            foreach (
                array_slice(
                    $tokens,
                    -2
                ) as $token
            ) {
                $this->incrementar(
                    $estadisticas[
                        'apellido_base'
                    ],
                    $this->normalizarToken(
                        $token
                    )
                );
            }
        }

        return $estadisticas;
    }

    private function proponerSeparacion(
        string $nombreOriginal,
        array $estadisticas
    ): array {
        $original =
            $this->limpiarNombre(
                $nombreOriginal
            );

        $tokens =
            $this->tokens(
                $original
            );

        $cantidad =
            count(
                $tokens
            );

        if ($cantidad < 3) {
            return $this->respuesta(
                $original,
                '',
                '',
                '',
                'INSUFICIENTE',
                'BAJA',
                'El nombre tiene menos de tres palabras.'
            );
        }

        if (
            $this->contieneParticulas(
                $tokens
            )
        ) {
            return $this
                ->proponerConParticulas(
                    $original,
                    $tokens,
                    $estadisticas
                );
        }

        if ($cantidad === 3) {
            return $this
                ->proponerTresPalabras(
                    $original,
                    $tokens,
                    $estadisticas
                );
        }

        return $this->respuesta(
            $original,
            implode(
                ' ',
                array_slice(
                    $tokens,
                    0,
                    $cantidad - 2
                )
            ),
            $tokens[
                $cantidad - 2
            ],
            $tokens[
                $cantidad - 1
            ],
            'PROBABLE_BASE',
            'MEDIA',
            'Cuatro o más palabras sin partículas; se proponen los dos últimos elementos como apellidos.'
        );
    }

    private function proponerTresPalabras(
        string $original,
        array $tokens,
        array $estadisticas
    ): array {
        [
            $puntajeNombre,
            $puntajeApellido,
        ] =
            $this->puntajesToken(
                $tokens[1],
                $estadisticas
            );

        if (
            $puntajeApellido
            >= ($puntajeNombre * 3) + 2
        ) {
            return $this->respuesta(
                $original,
                $tokens[0],
                $tokens[1],
                $tokens[2],
                'PROBABLE_3_DOS_APELLIDOS',
                'ALTA',
                'La palabra intermedia aparece con mucha más frecuencia como apellido dentro de esta misma base.'
            );
        }

        if (
            $puntajeNombre
            >= ($puntajeApellido * 3) + 2
        ) {
            return $this->respuesta(
                $original,
                $tokens[0]
                . ' '
                . $tokens[1],
                $tokens[2],
                '',
                'PROBABLE_3_UN_APELLIDO',
                'ALTA',
                'La palabra intermedia aparece con mucha más frecuencia como nombre dentro de esta misma base.'
            );
        }

        return $this->respuesta(
            $original,
            $tokens[0],
            $tokens[1],
            $tokens[2],
            'REVISAR_3_PALABRAS',
            'BAJA',
            'La evidencia interna no permite decidir si la palabra intermedia es nombre o apellido.'
        );
    }

    private function proponerConParticulas(
        string $original,
        array $tokens,
        array $estadisticas
    ): array {
        $longitudFinal =
            $this->longitudSufijoCompuesto(
                $tokens,
                self::APELLIDOS_COMPUESTOS_FINALES
            );

        if ($longitudFinal > 0) {
            $ultimoApellido =
                implode(
                    ' ',
                    array_slice(
                        $tokens,
                        -$longitudFinal
                    )
                );

            $restantes =
                array_slice(
                    $tokens,
                    0,
                    count($tokens)
                    - $longitudFinal
                );
        } else {
            $ultimoApellido =
                $tokens[
                    count($tokens) - 1
                ];

            $restantes =
                array_slice(
                    $tokens,
                    0,
                    count($tokens) - 1
                );
        }

        if ($restantes === []) {
            return $this
                ->revisionParticulas(
                    $original
                );
        }

        $longitudAnterior =
            $this->longitudSufijoCompuesto(
                $restantes,
                self::APELLIDOS_COMPUESTOS_ANTERIORES
            );

        if ($longitudAnterior > 0) {
            $apellidoAnterior =
                implode(
                    ' ',
                    array_slice(
                        $restantes,
                        -$longitudAnterior
                    )
                );

            $nombres =
                implode(
                    ' ',
                    array_slice(
                        $restantes,
                        0,
                        count($restantes)
                        - $longitudAnterior
                    )
                );

            if ($nombres === '') {
                return $this
                    ->revisionParticulas(
                        $original
                    );
            }

            return $this->respuesta(
                $original,
                $nombres,
                $apellidoAnterior,
                $ultimoApellido,
                'PROBABLE_PARTICULAS',
                'ALTA',
                'Se detectó un apellido compuesto conocido desde el final del nombre.'
            );
        }

        if (count($restantes) < 2) {
            return $this
                ->revisionParticulas(
                    $original
                );
        }

        $candidatoApellido =
            $restantes[
                count($restantes) - 1
            ];

        $prefijo =
            array_slice(
                $restantes,
                0,
                count($restantes) - 1
            );

        if (
            $this->contieneFrase(
                $prefijo,
                self::FRASES_NOMBRE
            )
        ) {
            return $this->respuesta(
                $original,
                implode(
                    ' ',
                    $prefijo
                ),
                $candidatoApellido,
                $ultimoApellido,
                'PROBABLE_PARTICULAS',
                'ALTA',
                'Se detectó una expresión compuesta habitual dentro del nombre de pila.'
            );
        }

        [
            $puntajeNombre,
            $puntajeApellido,
        ] =
            $this->puntajesToken(
                $candidatoApellido,
                $estadisticas
            );

        if (
            $puntajeApellido
            >= ($puntajeNombre * 3) + 2
        ) {
            return $this->respuesta(
                $original,
                implode(
                    ' ',
                    $prefijo
                ),
                $candidatoApellido,
                $ultimoApellido,
                'PROBABLE_PARTICULAS',
                'ALTA',
                'El elemento anterior al apellido final se comporta estadísticamente como apellido.'
            );
        }

        if (
            $puntajeNombre
            >= ($puntajeApellido * 3) + 2
        ) {
            return $this->respuesta(
                $original,
                implode(
                    ' ',
                    $restantes
                ),
                $ultimoApellido,
                '',
                'PROBABLE_PARTICULA_UN_APELLIDO',
                'ALTA',
                'El elemento previo se comporta estadísticamente como nombre; se propone un solo apellido.'
            );
        }

        return $this
            ->revisionParticulas(
                $original
            );
    }

    private function revisionParticulas(
        string $original
    ): array {
        return $this->respuesta(
            $original,
            '',
            '',
            '',
            'REVISAR_PARTICULAS',
            'BAJA',
            'Las partículas presentes no permiten una separación suficientemente confiable.'
        );
    }

    private function puntajesToken(
        string $token,
        array $estadisticas
    ): array {
        $clave =
            $this->normalizarToken(
                $token
            );

        $puntajeNombre =
            (
                $estadisticas[
                    'primero'
                ][$clave] ?? 0
            )
            +
            (
                $estadisticas[
                    'nombre_base'
                ][$clave] ?? 0
            );

        $puntajeApellido =
            (
                $estadisticas[
                    'ultimo'
                ][$clave] ?? 0
            )
            +
            (
                $estadisticas[
                    'apellido_base'
                ][$clave] ?? 0
            );

        return [
            $puntajeNombre,
            $puntajeApellido,
        ];
    }

    private function respuesta(
        string $original,
        string $nombres,
        string $apellidoPaterno,
        string $apellidoMaterno,
        string $estado,
        string $confianza,
        string $motivo
    ): array {
        $nombreAlfabetico =
            trim(
                implode(
                    ' ',
                    array_filter(
                        [
                            trim(
                                $apellidoPaterno
                            ),
                            trim(
                                $apellidoMaterno
                            ),
                            trim(
                                $nombres
                            ),
                        ],
                        fn ($valor) =>
                            $valor !== ''
                    )
                )
            );

        return [
            'original' =>
                $original,

            'nombres' =>
                trim(
                    $nombres
                ),

            'apellido_paterno' =>
                trim(
                    $apellidoPaterno
                ),

            'apellido_materno' =>
                trim(
                    $apellidoMaterno
                ),

            'nombre_alfabetico' =>
                $nombreAlfabetico,

            'estado' =>
                $estado,

            'confianza' =>
                $confianza,

            'motivo' =>
                $motivo,
        ];
    }

    private function requiereRevision(
        string $estado
    ): bool {
        return str_starts_with(
            $estado,
            'REVISAR_'
        )
            || $estado === 'INSUFICIENTE';
    }

    private function tokens(
        string $nombre
    ): array {
        $nombre =
            $this->limpiarNombre(
                $nombre
            );

        if ($nombre === '') {
            return [];
        }

        return preg_split(
            '/\s+/u',
            $nombre,
            -1,
            PREG_SPLIT_NO_EMPTY
        ) ?: [];
    }

    private function limpiarNombre(
        string $nombre
    ): string {
        return trim(
            preg_replace(
                '/\s+/u',
                ' ',
                $nombre
            )
            ?? $nombre
        );
    }

    private function contieneParticulas(
        array $tokens
    ): bool {
        foreach ($tokens as $token) {
            if (
                in_array(
                    $this->normalizarToken(
                        $token
                    ),
                    self::PARTICULAS,
                    true
                )
            ) {
                return true;
            }
        }

        return false;
    }

    private function contieneFrase(
        array $tokens,
        array $frases
    ): bool {
        $normalizados =
            array_map(
                fn ($token) =>
                    $this->normalizarToken(
                        $token
                    ),
                $tokens
            );

        foreach ($frases as $frase) {
            $longitud =
                count(
                    $frase
                );

            for (
                $inicio = 0;
                $inicio <=
                    count(
                        $normalizados
                    ) - $longitud;
                $inicio++
            ) {
                if (
                    array_slice(
                        $normalizados,
                        $inicio,
                        $longitud
                    ) === $frase
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function longitudSufijoCompuesto(
        array $tokens,
        array $patrones
    ): int {
        $normalizados =
            array_map(
                fn ($token) =>
                    $this->normalizarToken(
                        $token
                    ),
                $tokens
            );

        usort(
            $patrones,
            fn ($a, $b) =>
                count($b)
                <=>
                count($a)
        );

        foreach ($patrones as $patron) {
            $longitud =
                count(
                    $patron
                );

            if (
                count(
                    $normalizados
                ) < $longitud
            ) {
                continue;
            }

            if (
                array_slice(
                    $normalizados,
                    -$longitud
                ) === $patron
            ) {
                return $longitud;
            }
        }

        return 0;
    }

    private function normalizarToken(
        string $token
    ): string {
        return Str::lower(
            Str::ascii(
                trim(
                    $token
                )
            )
        );
    }

    private function incrementar(
        array &$frecuencias,
        string $clave
    ): void {
        if ($clave === '') {
            return;
        }

        $frecuencias[$clave] =
            (
                $frecuencias[
                    $clave
                ] ?? 0
            ) + 1;
    }

    private function crearCsv(
        string $ruta
    ) {
        $archivo =
            fopen(
                $ruta,
                'wb'
            );

        if ($archivo === false) {
            throw new RuntimeException(
                'No fue posible crear el archivo CSV: '
                . $ruta
            );
        }

        fwrite(
            $archivo,
            "\xEF\xBB\xBF"
        );

        return $archivo;
    }

    private function escribirFilaCsv(
        $archivo,
        array $fila
    ): void {
        fputcsv(
            $archivo,
            $fila,
            ';',
            '"',
            '\\'
        );
    }
}