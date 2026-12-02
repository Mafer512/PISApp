<?php

namespace App\Console\Commands;

use App\Services\ImportacionHistoricaService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class VincularAdscripcionesHistoricas extends Command
{
    protected $signature =
        'pisapp:vincular-adscripciones-historicas
        {archivo : Ruta completa del Excel histórico}
        {--commit : Crear realmente las adscripciones}';

    protected $description =
        'Relaciona personal histórico GN AVSEC con su perfil '
        . 'y crea su adscripción actual sin modificar capacitaciones.';

    private const MAPA_PERFILES = [
        'INSPECTOR' => 'INSPECTOR',
        'GUARDIA DE SEGURIDAD' => 'GUARDIA',
        'SUPERVISOR' => 'SUPERVISOR',
        'COORDINADOR' => 'COORDINADOR',
    ];

    public function handle(
        ImportacionHistoricaService $importacionService
    ): int {
        $archivo = (string) $this->argument('archivo');

        if (!is_file($archivo)) {
            $this->error(
                'No se encontró el archivo indicado.'
            );

            return self::FAILURE;
        }

        try {
            $resultado =
                $importacionService->analizar(
                    $archivo
                );

            $organizacionGn =
                DB::table('organizaciones')
                    ->where('codigo', 'GN')
                    ->where('activo', true)
                    ->first();

            if (!$organizacionGn) {
                $this->error(
                    'No existe la organización activa GN.'
                );

                return self::FAILURE;
            }

            $tipoGn =
                DB::table('tipos_personal')
                    ->where('codigo', 'GN_AVSEC')
                    ->first();

            if (!$tipoGn) {
                $this->error(
                    'No existe el tipo de personal GN_AVSEC.'
                );

                return self::FAILURE;
            }

            $codigosPerfil =
                array_values(
                    self::MAPA_PERFILES
                );

            $perfiles =
                DB::table('perfiles')
                    ->whereIn(
                        'codigo',
                        $codigosPerfil
                    )
                    ->where('activo', true)
                    ->pluck(
                        'id',
                        'codigo'
                    );

            foreach (
                $codigosPerfil
                as $codigoPerfil
            ) {
                if (!$perfiles->has($codigoPerfil)) {
                    $this->error(
                        "No existe el perfil activo: {$codigoPerfil}"
                    );

                    return self::FAILURE;
                }
            }

            $filasExcel =
                collect(
                    $resultado['personas']
                    ?? []
                );

            $filasReconocidas =
                $filasExcel
                    ->map(function (array $persona) {
                        $matricula =
                            $this->normalizarMatricula(
                                $persona['matricula']
                                ?? null
                            );

                        $perfilExcel =
                            $this->normalizarTexto(
                                $persona['perfil']
                                ?? null
                            );

                        $codigoPerfil =
                            self::MAPA_PERFILES[
                                $perfilExcel
                            ]
                            ?? null;

                        if (
                            $matricula === null
                            ||
                            $codigoPerfil === null
                        ) {
                            return null;
                        }

                        return [
                            'matricula' =>
                                $matricula,

                            'perfil_excel' =>
                                $perfilExcel,

                            'perfil_codigo' =>
                                $codigoPerfil,
                        ];
                    })
                    ->filter()
                    ->values();

            $porMatricula =
                $filasReconocidas
                    ->groupBy('matricula');

            $conflictosExcel =
                $porMatricula
                    ->filter(
                        function (Collection $filas) {
                            return
                                $filas
                                    ->pluck('perfil_codigo')
                                    ->unique()
                                    ->count()
                                > 1;
                        }
                    );

            $matriculasConsistentes =
                $porMatricula
                    ->reject(
                        fn (
                            Collection $filas,
                            string $matricula
                        ) =>
                            $conflictosExcel
                                ->has($matricula)
                    )
                    ->map(
                        fn (Collection $filas) =>
                            $filas->first()
                    );

            /*
            |--------------------------------------------------------------------------
            | Personal activo GN AVSEC
            |--------------------------------------------------------------------------
            |
            | Cargamos todas las personas GN activas y normalizamos
            | la matrícula en PHP para evitar diferencias de mayúsculas
            | o espacios.
            |
            */

            $personasDb =
                DB::table('personas')
                    ->where(
                        'tipo_personal_id',
                        $tipoGn->id
                    )
                    ->where(
                        'activo',
                        true
                    )
                    ->whereNotNull(
                        'matricula_gn'
                    )
                    ->get([
                        'id',
                        'matricula_gn',
                    ])
                    ->map(
                        function ($persona) {
                            return [
                                'id' =>
                                    $persona->id,

                                'matricula' =>
                                    $this
                                        ->normalizarMatricula(
                                            $persona
                                                ->matricula_gn
                                        ),
                            ];
                        }
                    )
                    ->filter(
                        fn (array $persona) =>
                            $persona['matricula']
                            !== null
                    )
                    ->groupBy('matricula');

            $adscripcionesActuales =
                DB::table(
                    'adscripciones_personal'
                )
                    ->where(
                        'es_actual',
                        true
                    )
                    ->pluck('persona_id')
                    ->mapWithKeys(
                        fn ($personaId) => [
                            (int) $personaId =>
                                true,
                        ]
                    );

            $insertables = [];

            $sinPersona = 0;

            $matriculaDuplicadaBd = 0;

            $yaTenianAdscripcion = 0;

            foreach (
                $matriculasConsistentes
                as $matricula => $filaExcel
            ) {
                $coincidencias =
                    $personasDb->get(
                        $matricula
                    );

                if (
                    !$coincidencias
                    ||
                    $coincidencias->isEmpty()
                ) {
                    $sinPersona++;

                    continue;
                }

                if (
                    $coincidencias->count()
                    !== 1
                ) {
                    $matriculaDuplicadaBd++;

                    continue;
                }

                $persona =
                    $coincidencias->first();

                $personaId =
                    (int) $persona['id'];

                if (
                    $adscripcionesActuales
                        ->has($personaId)
                ) {
                    $yaTenianAdscripcion++;

                    continue;
                }

                $perfilCodigo =
                    $filaExcel[
                        'perfil_codigo'
                    ];

                $insertables[] = [
                    'persona_id' =>
                        $personaId,

                    'organizacion_id' =>
                        $organizacionGn->id,

                    'area_id' =>
                        null,

                    'perfil_id' =>
                        $perfiles[
                            $perfilCodigo
                        ],

                    'puesto' =>
                        null,

                    /*
                    |--------------------------------------------------------------------------
                    | Fecha desconocida
                    |--------------------------------------------------------------------------
                    |
                    | El Excel histórico no contiene la fecha real
                    | de inicio de la adscripción.
                    |
                    | No inventamos una fecha.
                    |
                    */

                    'fecha_inicio' =>
                        null,

                    'fecha_fin' =>
                        null,

                    'es_actual' =>
                        true,

                    'created_at' =>
                        now(),

                    'updated_at' =>
                        now(),
                ];
            }

            $this->newLine();

            $this->info(
                'Resumen de vinculación histórica'
            );

            $this->table(
                [
                    'Concepto',
                    'Cantidad',
                ],
                [
                    [
                        'Filas Excel analizadas',
                        $filasExcel->count(),
                    ],
                    [
                        'Filas con perfil reconocido',
                        $filasReconocidas->count(),
                    ],
                    [
                        'Matrículas reconocidas',
                        $porMatricula->count(),
                    ],
                    [
                        'Conflictos de perfil en Excel',
                        $conflictosExcel->count(),
                    ],
                    [
                        'Sin persona activa GN en BD',
                        $sinPersona,
                    ],
                    [
                        'Matrícula duplicada en BD',
                        $matriculaDuplicadaBd,
                    ],
                    [
                        'Ya tenían adscripción actual',
                        $yaTenianAdscripcion,
                    ],
                    [
                        'Listas para crear',
                        count($insertables),
                    ],
                ]
            );

            if (!$this->option('commit')) {
                $this->newLine();

                $this->warn(
                    'MODO SIMULACIÓN: no se modificó la base de datos.'
                );

                $this->line(
                    'Para crear las adscripciones usa --commit.'
                );

                return self::SUCCESS;
            }

            if (count($insertables) === 0) {
                $this->warn(
                    'No existen adscripciones nuevas para crear.'
                );

                return self::SUCCESS;
            }

            DB::transaction(
                function () use ($insertables) {
                    collect(
                        $insertables
                    )
                        ->chunk(500)
                        ->each(
                            function (
                                Collection $bloque
                            ) {
                                DB::table(
                                    'adscripciones_personal'
                                )->insert(
                                    $bloque->values()->all()
                                );
                            }
                        );
                }
            );

            $this->newLine();

            $this->info(
                count($insertables)
                . ' adscripciones creadas correctamente.'
            );

            return self::SUCCESS;

        } catch (Throwable $exception) {
            report($exception);

            $this->error(
                'Ocurrió un error: '
                . $exception->getMessage()
            );

            return self::FAILURE;
        }
    }

    private function normalizarMatricula(
        mixed $valor
    ): ?string {
        if ($valor === null) {
            return null;
        }

        $matricula =
            strtoupper(
                trim(
                    (string) $valor
                )
            );

        return
            $matricula === ''
                ? null
                : $matricula;
    }

    private function normalizarTexto(
        mixed $valor
    ): string {
        if ($valor === null) {
            return '';
        }

        return
            Str::upper(
                trim(
                    Str::ascii(
                        (string) $valor
                    )
                )
            );
    }
}