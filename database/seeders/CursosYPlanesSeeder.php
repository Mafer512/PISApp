<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CursosYPlanesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $tipoSeguridad = DB::table('tipos_curso')
            ->where('codigo', 'SEGURIDAD')
            ->value('id');

        $formatoSeguridad = DB::table('formatos_constancia')
            ->where('codigo', 'FORMATO_2')
            ->value('id');

        $secundaria = DB::table('escolaridades')
            ->where('codigo', 'SECUNDARIA')
            ->value('id');

        $bachillerato = DB::table('escolaridades')
            ->where('codigo', 'BACHILLERATO')
            ->value('id');

        $licenciatura = DB::table('escolaridades')
            ->where('codigo', 'LICENCIATURA')
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | Cursos AVSEC
        |--------------------------------------------------------------------------
        */

        $cursos = [
            [
                'codigo' => 'TRONCO_COMUN',
                'nombre' => 'Tronco Común',
                'escolaridad_minima_id' => $secundaria,
            ],
            [
                'codigo' => 'GUARDIA_SEGURIDAD',
                'nombre' => 'Guardia de Seguridad',
                'escolaridad_minima_id' => $secundaria,
            ],
            [
                'codigo' => 'INSPECTOR_PEATONAL',
                'nombre' => 'Inspector peatonal y vehicular',
                'escolaridad_minima_id' => $bachillerato,
            ],
            [
                'codigo' => 'PASAJEROS_EQUIPAJE_MANO',
                'nombre' => 'Inspección de pasajeros y equipaje de mano',
                'escolaridad_minima_id' => $bachillerato,
            ],
            [
                'codigo' => 'EQUIPAJE_DOCUMENTADO',
                'nombre' => 'Inspección de equipaje documentado',
                'escolaridad_minima_id' => $bachillerato,
            ],
            [
                'codigo' => 'CCTV',
                'nombre' => 'CCTV',
                'escolaridad_minima_id' => $bachillerato,
            ],
            [
                'codigo' => 'SUPERVISOR_SEGURIDAD',
                'nombre' => 'Supervisor de Seguridad',
                'escolaridad_minima_id' => $bachillerato,
            ],
            [
                'codigo' => 'COORDINADOR_SEGURIDAD',
                'nombre' => 'Coordinador de Seguridad',
                'escolaridad_minima_id' => $licenciatura,
            ],
            [
                'codigo' => 'AUDITOR_CALIDAD',
                'nombre' => 'Auditor de Calidad',
                'escolaridad_minima_id' => $licenciatura,
            ],
        ];

        foreach ($cursos as $curso) {
            DB::table('cursos')->updateOrInsert(
                ['codigo' => $curso['codigo']],
                [
                    'tipo_curso_id' => $tipoSeguridad,
                    'formato_constancia_id' => $formatoSeguridad,
                    'escolaridad_minima_id' => $curso['escolaridad_minima_id'],
                    'nombre' => $curso['nombre'],

                    // Regla inicial para cursos de Seguridad
                    'vigencia_meses' => 12,

                    'calificacion_minima' => 80,
                    'activo' => true,

                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | IDs de catálogos
        |--------------------------------------------------------------------------
        */

        $inicial = DB::table('modalidades_capacitacion')
            ->where('codigo', 'INICIAL')
            ->value('id');

        $recurrente = DB::table('modalidades_capacitacion')
            ->where('codigo', 'RECURRENTE')
            ->value('id');

        $guardia = DB::table('perfiles')
            ->where('codigo', 'GUARDIA')
            ->value('id');

        $inspector = DB::table('perfiles')
            ->where('codigo', 'INSPECTOR')
            ->value('id');

        $supervisor = DB::table('perfiles')
            ->where('codigo', 'SUPERVISOR')
            ->value('id');

        $coordinador = DB::table('perfiles')
            ->where('codigo', 'COORDINADOR')
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | Planes de formación
        |--------------------------------------------------------------------------
        */

        $planes = [
            [
                'codigo' => 'GUARDIA_INICIAL',
                'nombre' => 'Guardia Inicial',
                'perfil_id' => $guardia,
                'modalidad_capacitacion_id' => $inicial,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'GUARDIA_RECURRENTE',
                'nombre' => 'Guardia Recurrente',
                'perfil_id' => $guardia,
                'modalidad_capacitacion_id' => $recurrente,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'INSPECTOR_INICIAL',
                'nombre' => 'Inspector Inicial',
                'perfil_id' => $inspector,
                'modalidad_capacitacion_id' => $inicial,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'INSPECTOR_RECURRENTE',
                'nombre' => 'Inspector Recurrente',
                'perfil_id' => $inspector,
                'modalidad_capacitacion_id' => $recurrente,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'SUPERVISOR_INICIAL',
                'nombre' => 'Supervisor Inicial',
                'perfil_id' => $supervisor,
                'modalidad_capacitacion_id' => $inicial,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'SUPERVISOR_RECURRENTE',
                'nombre' => 'Supervisor Recurrente',
                'perfil_id' => $supervisor,
                'modalidad_capacitacion_id' => $recurrente,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'COORDINADOR_INICIAL',
                'nombre' => 'Coordinador Inicial',
                'perfil_id' => $coordinador,
                'modalidad_capacitacion_id' => $inicial,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
            [
                'codigo' => 'COORDINADOR_RECURRENTE',
                'nombre' => 'Coordinador Recurrente',
                'perfil_id' => $coordinador,
                'modalidad_capacitacion_id' => $recurrente,
                'cupo_minimo' => 1,
                'cupo_maximo' => 25,
            ],
        ];

        foreach ($planes as $plan) {
            DB::table('planes_formacion')->updateOrInsert(
                ['codigo' => $plan['codigo']],
                [
                    'nombre' => $plan['nombre'],
                    'perfil_id' => $plan['perfil_id'],
                    'modalidad_capacitacion_id' => $plan['modalidad_capacitacion_id'],
                    'version' => '1.0',
                    'cupo_minimo' => $plan['cupo_minimo'],
                    'cupo_maximo' => $plan['cupo_maximo'],
                    'activo' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Detalle de planes
        |--------------------------------------------------------------------------
        */

        $this->guardarDetalle('GUARDIA_RECURRENTE', [
            ['TRONCO_COMUN', 1, 1, 1],
            ['GUARDIA_SEGURIDAD', 2, 2, 2],
        ], $now);

        $this->guardarDetalle('GUARDIA_INICIAL', [
            ['TRONCO_COMUN', 1, 1, 2],
            ['GUARDIA_SEGURIDAD', 2, 3, 2],
        ], $now);

        $this->guardarDetalle('INSPECTOR_RECURRENTE', [
            ['TRONCO_COMUN', 1, 1, 1],
            ['GUARDIA_SEGURIDAD', 2, 2, 1],
            ['INSPECTOR_PEATONAL', 3, 4, 1],
            ['PASAJEROS_EQUIPAJE_MANO', 4, 4, 1],
            ['EQUIPAJE_DOCUMENTADO', 5, 5, 1],
            ['CCTV', 6, 6, 1],
        ], $now);

        $this->guardarDetalle('INSPECTOR_INICIAL', [
            ['TRONCO_COMUN', 1, 1, 2],
            ['GUARDIA_SEGURIDAD', 2, 3, 2],
            ['INSPECTOR_PEATONAL', 3, 5, 2],
            ['PASAJEROS_EQUIPAJE_MANO', 4, 7, 2],
            ['EQUIPAJE_DOCUMENTADO', 5, 9, 1],
            ['CCTV', 6, 10, 1],
        ], $now);

        /*
        |--------------------------------------------------------------------------
        | Supervisor
        |--------------------------------------------------------------------------
        */

        $this->copiarPlan(
            'INSPECTOR_INICIAL',
            'SUPERVISOR_INICIAL',
            $now
        );

        $this->agregarCurso(
            'SUPERVISOR_INICIAL',
            'SUPERVISOR_SEGURIDAD',
            7,
            11,
            1,
            $now
        );

        $this->copiarPlan(
            'INSPECTOR_RECURRENTE',
            'SUPERVISOR_RECURRENTE',
            $now
        );

        $this->agregarCurso(
            'SUPERVISOR_RECURRENTE',
            'SUPERVISOR_SEGURIDAD',
            7,
            7,
            1,
            $now
        );

        /*
        |--------------------------------------------------------------------------
        | Coordinador
        |--------------------------------------------------------------------------
        */

        $this->copiarPlan(
            'SUPERVISOR_INICIAL',
            'COORDINADOR_INICIAL',
            $now
        );

        $this->agregarCurso(
            'COORDINADOR_INICIAL',
            'COORDINADOR_SEGURIDAD',
            8,
            12,
            1,
            $now
        );

        $this->copiarPlan(
            'SUPERVISOR_RECURRENTE',
            'COORDINADOR_RECURRENTE',
            $now
        );

        $this->agregarCurso(
            'COORDINADOR_RECURRENTE',
            'COORDINADOR_SEGURIDAD',
            8,
            8,
            1,
            $now
        );
    }

    private function guardarDetalle(
        string $codigoPlan,
        array $detalle,
        $now
    ): void {
        $planId = DB::table('planes_formacion')
            ->where('codigo', $codigoPlan)
            ->value('id');

        foreach ($detalle as $fila) {
            [$codigoCurso, $orden, $diaInicio, $duracion] = $fila;

            $cursoId = DB::table('cursos')
                ->where('codigo', $codigoCurso)
                ->value('id');

            DB::table('plan_formacion_cursos')->updateOrInsert(
                [
                    'plan_formacion_id' => $planId,
                    'curso_id' => $cursoId,
                ],
                [
                    'orden' => $orden,
                    'dia_habil_inicio' => $diaInicio,
                    'duracion_dias_habiles' => $duracion,
                    'obligatorio' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    private function copiarPlan(
        string $planOrigen,
        string $planDestino,
        $now
    ): void {
        $origenId = DB::table('planes_formacion')
            ->where('codigo', $planOrigen)
            ->value('id');

        $destinoId = DB::table('planes_formacion')
            ->where('codigo', $planDestino)
            ->value('id');

        $detalles = DB::table('plan_formacion_cursos')
            ->where('plan_formacion_id', $origenId)
            ->orderBy('orden')
            ->get();

        foreach ($detalles as $detalle) {
            DB::table('plan_formacion_cursos')->updateOrInsert(
                [
                    'plan_formacion_id' => $destinoId,
                    'curso_id' => $detalle->curso_id,
                ],
                [
                    'orden' => $detalle->orden,
                    'dia_habil_inicio' => $detalle->dia_habil_inicio,
                    'duracion_dias_habiles' => $detalle->duracion_dias_habiles,
                    'duracion_horas' => $detalle->duracion_horas,
                    'obligatorio' => $detalle->obligatorio,
                    'observaciones' => $detalle->observaciones,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    private function agregarCurso(
        string $codigoPlan,
        string $codigoCurso,
        int $orden,
        int $diaInicio,
        float $duracion,
        $now
    ): void {
        $planId = DB::table('planes_formacion')
            ->where('codigo', $codigoPlan)
            ->value('id');

        $cursoId = DB::table('cursos')
            ->where('codigo', $codigoCurso)
            ->value('id');

        DB::table('plan_formacion_cursos')->updateOrInsert(
            [
                'plan_formacion_id' => $planId,
                'curso_id' => $cursoId,
            ],
            [
                'orden' => $orden,
                'dia_habil_inicio' => $diaInicio,
                'duracion_dias_habiles' => $duracion,
                'obligatorio' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}