<?php

namespace App\Console\Commands;

use App\Services\MotorGruposService;
use Illuminate\Console\Command;

class SimularGruposAutomaticos extends Command
{
    protected $signature =
        'pisapp:simular-grupos-automaticos
        {--detalle : Mostrar los participantes de cada grupo sugerido}';

    protected $description =
        'Simula la formación automática de grupos sin modificar la base de datos.';

    public function handle(
        MotorGruposService $motor
    ): int {
        $this->info(
            'Calculando grupos sugeridos...'
        );

        $resultado =
            $motor->simular();

        $resumen =
            $resultado[
                'resumen'
            ];

        $this->newLine();

        $this->table(
            [
                'Concepto',
                'Cantidad',
            ],
            [
                [
                    'Personas ocupadas excluidas',
                    $resumen[
                        'personas_ocupadas_excluidas'
                    ],
                ],
                [
                    'Personas activas disponibles',
                    $resumen[
                        'personas_activas_disponibles'
                    ],
                ],
                [
                    'Candidatos válidos',
                    $resumen[
                        'candidatos_validos'
                    ],
                ],
                [
                    'Perfil no soportado',
                    $resumen[
                        'perfil_no_soportado'
                    ],
                ],
                [
                    'Sin cursos requeridos',
                    $resumen[
                        'sin_cursos_requeridos'
                    ],
                ],
                [
                    'No elegibles por escolaridad',
                    $resumen[
                        'no_elegible_escolaridad'
                    ],
                ],
                [
                    'Plan no disponible',
                    $resumen[
                        'plan_no_disponible'
                    ],
                ],
                [
                    'Grupos sugeridos',
                    $resumen[
                        'grupos_sugeridos'
                    ],
                ],
                [
                    'Personas dentro de grupos',
                    $resumen[
                        'personas_en_grupos'
                    ],
                ],
                [
                    'Personas pendientes de cupo mínimo',
                    $resumen[
                        'personas_pendientes'
                    ],
                ],
            ]
        );

        $grupos =
            collect(
                $resultado[
                    'grupos'
                ]
            );

        if (
            $grupos->isNotEmpty()
        ) {
            $this->newLine();

            $this->info(
                'Grupos sugeridos'
            );

            $this->table(
                [
                    '#',
                    'Plan',
                    'Perfil',
                    'Modalidad',
                    'Personas',
                    'Prioridad inicial',
                    'Vencimiento inicial',
                ],
                $grupos
                    ->values()
                    ->map(
                        function (
                            array $grupo,
                            int $indice
                        ) {
                            return [
                                $indice + 1,

                                $grupo[
                                    'plan_codigo'
                                ],

                                $grupo[
                                    'perfil'
                                ],

                                $grupo[
                                    'modalidad'
                                ],

                                $grupo[
                                    'cantidad'
                                ],

                                $grupo[
                                    'prioridad_inicial'
                                ]
                                ?? '—',

                                $grupo[
                                    'vencimiento_inicial'
                                ]
                                ?? '—',
                            ];
                        }
                    )
                    ->all()
            );
        } else {
            $this->newLine();

            $this->warn(
                'No se pudieron formar grupos completos.'
            );
        }

        $pendientes =
            collect(
                $resultado[
                    'pendientes'
                ]
            );

        if (
            $pendientes->isNotEmpty()
        ) {
            $this->newLine();

            $this->warn(
                'Pendientes por cupo mínimo'
            );

            $this->table(
                [
                    'Plan',
                    'Perfil',
                    'Modalidad',
                    'Personas',
                    'Faltan',
                ],
                $pendientes
                    ->map(
                        fn (
                            array $pendiente
                        ) => [
                            $pendiente[
                                'plan_codigo'
                            ],

                            $pendiente[
                                'perfil'
                            ],

                            $pendiente[
                                'modalidad'
                            ],

                            $pendiente[
                                'cantidad'
                            ],

                            $pendiente[
                                'faltan_para_minimo'
                            ],
                        ]
                    )
                    ->all()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Detalle opcional
        |--------------------------------------------------------------------------
        */

        if (
            $this->option(
                'detalle'
            )
        ) {
            foreach (
                $grupos
                as $indice => $grupo
            ) {
                $this->newLine();

                $this->line(
                    '<fg=cyan>'
                    . 'Grupo '
                    . ($indice + 1)
                    . ' — '
                    . $grupo[
                        'plan_codigo'
                    ]
                    . '</>'
                );

                $this->table(
                    [
                        'Persona',
                        'Matrícula',
                        'Prioridad',
                        'Curso crítico',
                        'Vencimiento',
                    ],
                    collect(
                        $grupo[
                            'participantes'
                        ]
                    )
                        ->map(
                            fn (
                                array $persona
                            ) => [
                                $persona[
                                    'nombre'
                                ],

                                $persona[
                                    'matricula_gn'
                                ]
                                ?? '—',

                                $persona[
                                    'estado_prioritario'
                                ],

                                $persona[
                                    'curso_prioritario_codigo'
                                ]
                                ?? '—',

                                $persona[
                                    'fecha_vencimiento'
                                ]
                                ?? '—',
                            ]
                        )
                        ->all()
                );
            }
        }

        $this->newLine();

        $this->warn(
            'MODO SIMULACIÓN: no se creó ni modificó ningún grupo.'
        );

        return self::SUCCESS;
    }
}