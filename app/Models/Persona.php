<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Persona extends Model
{
    protected $table = 'personas';

    protected $fillable = [
        'tipo_personal_id',
        'clasificacion_personal_id',
        'escolaridad_id',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'curp',
        'numero_empleado',
        'matricula_gn',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function tipoPersonal(): BelongsTo
    {
        return $this->belongsTo(
            TipoPersonal::class
        );
    }

    public function clasificacionPersonal(): BelongsTo
    {
        return $this->belongsTo(
            ClasificacionPersonal::class
        );
    }

    public function escolaridad(): BelongsTo
    {
        return $this->belongsTo(
            Escolaridad::class
        );
    }

    public function adscripciones(): HasMany
    {
        return $this->hasMany(
            AdscripcionPersonal::class
        );
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(
            Inscripcion::class
        );
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(
            Documento::class
        );
    }

    public function adscripcionActual()
    {
        return $this
            ->hasOne(
                AdscripcionPersonal::class
            )
            ->where(
                'es_actual',
                true
            )
            ->latestOfMany();
    }

    /**
     * Nombre tradicional:
     * Nombres + apellido paterno + apellido materno.
     */
    public function getNombreCompletoAttribute(): string
    {
        return trim(
            implode(
                ' ',
                array_filter(
                    [
                        trim(
                            (string) $this->nombres
                        ),
                        trim(
                            (string) $this->apellido_paterno
                        ),
                        trim(
                            (string) $this->apellido_materno
                        ),
                    ],
                    fn ($valor) =>
                        $valor !== ''
                )
            )
        );
    }

    /**
     * Nombre para listas oficiales y orden alfabético:
     *
     * Apellido paterno
     * + apellido materno
     * + nombres.
     *
     * Para registros históricos donde todo el nombre
     * fue importado dentro de "nombres", se genera
     * solamente una presentación alfabética.
     *
     * NO modifica la base de datos.
     */
    public function getNombreAlfabeticoAttribute(): string
    {
        $nombres =
            trim(
                (string) $this->nombres
            );

        $apellidoPaterno =
            trim(
                (string) $this->apellido_paterno
            );

        $apellidoMaterno =
            trim(
                (string) $this->apellido_materno
            );

        /*
        |--------------------------------------------------------------------------
        | Persona normalizada
        |--------------------------------------------------------------------------
        */

        if (
            $apellidoPaterno !== ''
            || $apellidoMaterno !== ''
        ) {
            return trim(
                implode(
                    ' ',
                    array_filter(
                        [
                            $apellidoPaterno,
                            $apellidoMaterno,
                            $nombres,
                        ],
                        fn ($valor) =>
                            $valor !== ''
                    )
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Persona histórica
        |--------------------------------------------------------------------------
        */

        return $this->reordenarNombreHistorico(
            $nombres
        );
    }

    /**
     * Reorganiza visualmente nombres históricos.
     *
     * Ejemplo:
     *
     * Felipe Neri Loera Palacio
     *
     * pasa a:
     *
     * Loera Palacio Felipe Neri
     *
     * La base de datos NO se modifica.
     */
    private function reordenarNombreHistorico(
        string $nombre
    ): string {
        $nombre =
            trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    $nombre
                )
                ?? $nombre
            );

        if ($nombre === '') {
            return '';
        }

        $partes =
            preg_split(
                '/\s+/u',
                $nombre,
                -1,
                PREG_SPLIT_NO_EMPTY
            )
            ?: [];

        $cantidad =
            count(
                $partes
            );

        /*
        |--------------------------------------------------------------------------
        | No existe información suficiente
        |--------------------------------------------------------------------------
        */

        if ($cantidad < 3) {
            return $nombre;
        }

        $normalizadas =
            array_map(
                fn ($parte) =>
                    Str::lower(
                        Str::ascii(
                            $parte
                        )
                    ),
                $partes
            );

        /*
        |--------------------------------------------------------------------------
        | Apellido compuesto al final
        |--------------------------------------------------------------------------
        |
        | Ejemplos:
        |
        | Cristal Aparicio De La Cruz
        | -> Aparicio De La Cruz Cristal
        |
        | Carolina Elizondo De Leon
        | -> Elizondo De Leon Carolina
        |
        | Erick Secundino Gonzalez Del Angel
        | -> Gonzalez Del Angel Erick Secundino
        |
        */

        $apellidosCompuestosFinales = [
            [
                'de',
                'la',
                'cruz',
            ],
            [
                'de',
                'la',
                'rosa',
            ],
            [
                'de',
                'los',
                'santos',
            ],
            [
                'del',
                'angel',
            ],
            [
                'de',
                'leon',
            ],
            [
                'de',
                'paz',
            ],
            [
                'de',
                'olmos',
            ],
            [
                'de',
                'luna',
            ],
            [
                'del',
                'rio',
            ],
            [
                'san',
                'martin',
            ],
            [
                'de',
                'jesus',
            ],
        ];

        foreach (
            $apellidosCompuestosFinales
            as $patron
        ) {
            $longitud =
                count(
                    $patron
                );

            if (
                $cantidad
                < $longitud + 2
            ) {
                continue;
            }

            if (
                array_slice(
                    $normalizadas,
                    -$longitud
                ) !== $patron
            ) {
                continue;
            }

            $indicePaterno =
                $cantidad
                - $longitud
                - 1;

            $apellidoPaterno =
                $partes[
                    $indicePaterno
                ];

            $apellidoMaterno =
                implode(
                    ' ',
                    array_slice(
                        $partes,
                        -$longitud
                    )
                );

            $nombres =
                implode(
                    ' ',
                    array_slice(
                        $partes,
                        0,
                        $indicePaterno
                    )
                );

            return $this->construirNombreAlfabetico(
                $apellidoPaterno,
                $apellidoMaterno,
                $nombres
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Apellido paterno compuesto antes del apellido materno
        |--------------------------------------------------------------------------
        |
        | Ejemplos:
        |
        | Felipe De La Cruz Martinez
        | -> De La Cruz Martinez Felipe
        |
        | Encarnacion De Leon Espinoza
        | -> De Leon Espinoza Encarnacion
        |
        | Importante:
        |
        | "De Jesus" NO se incluye aquí porque frecuentemente
        | forma parte del nombre de pila:
        |
        | Alejandro De Jesus Diaz Leonar
        | -> Diaz Leonar Alejandro De Jesus
        |
        */

        $apellidosCompuestosPaternos = [
            [
                'de',
                'la',
                'cruz',
            ],
            [
                'de',
                'la',
                'rosa',
            ],
            [
                'de',
                'los',
                'santos',
            ],
            [
                'del',
                'angel',
            ],
            [
                'de',
                'leon',
            ],
            [
                'de',
                'paz',
            ],
            [
                'de',
                'olmos',
            ],
            [
                'de',
                'luna',
            ],
            [
                'del',
                'rio',
            ],
            [
                'san',
                'martin',
            ],
        ];

        foreach (
            $apellidosCompuestosPaternos
            as $patron
        ) {
            $longitud =
                count(
                    $patron
                );

            if (
                $cantidad
                < $longitud + 2
            ) {
                continue;
            }

            $inicio =
                $cantidad
                - $longitud
                - 1;

            if (
                array_slice(
                    $normalizadas,
                    $inicio,
                    $longitud
                ) !== $patron
            ) {
                continue;
            }

            $apellidoPaterno =
                implode(
                    ' ',
                    array_slice(
                        $partes,
                        $inicio,
                        $longitud
                    )
                );

            $apellidoMaterno =
                $partes[
                    $cantidad - 1
                ];

            $nombres =
                implode(
                    ' ',
                    array_slice(
                        $partes,
                        0,
                        $inicio
                    )
                );

            return $this->construirNombreAlfabetico(
                $apellidoPaterno,
                $apellidoMaterno,
                $nombres
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Regla histórica general
        |--------------------------------------------------------------------------
        |
        | Los dos últimos elementos se muestran como apellidos.
        |
        | Felipe Neri Loera Palacio
        | -> Loera Palacio Felipe Neri
        |
        | Abel Alejandro Canchola Mendoza
        | -> Canchola Mendoza Abel Alejandro
        |
        */

        $apellidoPaterno =
            $partes[
                $cantidad - 2
            ];

        $apellidoMaterno =
            $partes[
                $cantidad - 1
            ];

        $nombres =
            implode(
                ' ',
                array_slice(
                    $partes,
                    0,
                    $cantidad - 2
                )
            );

        return $this->construirNombreAlfabetico(
            $apellidoPaterno,
            $apellidoMaterno,
            $nombres
        );
    }

    /**
     * Construir nombre para presentación alfabética.
     */
    private function construirNombreAlfabetico(
        string $apellidoPaterno,
        string $apellidoMaterno,
        string $nombres
    ): string {
        return trim(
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
    }
}