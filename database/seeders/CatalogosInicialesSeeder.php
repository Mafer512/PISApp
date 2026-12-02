<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogosInicialesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        /*
        |--------------------------------------------------------------------------
        | Tipos de organización
        |--------------------------------------------------------------------------
        */

        $tiposOrganizacion = [
            [
                'codigo' => 'AIFA',
                'nombre' => 'AIFA',
            ],
            [
                'codigo' => 'GN',
                'nombre' => 'Guardia Nacional',
            ],
            [
                'codigo' => 'AEROLINEA',
                'nombre' => 'Aerolínea',
            ],
            [
                'codigo' => 'PRESTADOR',
                'nombre' => 'Prestador de servicios',
            ],
            [
                'codigo' => 'DEPENDENCIA_GOB',
                'nombre' => 'Dependencia gubernamental',
            ],
            [
                'codigo' => 'CONCESIONARIO',
                'nombre' => 'Concesionario',
            ],
            [
                'codigo' => 'OTRO',
                'nombre' => 'Otro',
            ],
        ];

        foreach ($tiposOrganizacion as $item) {

            DB::table('tipos_organizacion')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    [
                        'nombre' => $item['nombre'],
                        'activo' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
        }

        /*
        |--------------------------------------------------------------------------
        | IDs de tipos de organización
        |--------------------------------------------------------------------------
        */

        $tipoAifaId = DB::table('tipos_organizacion')
            ->where('codigo', 'AIFA')
            ->value('id');

        $tipoGnId = DB::table('tipos_organizacion')
            ->where('codigo', 'GN')
            ->value('id');

        $tipoAerolineaId = DB::table('tipos_organizacion')
            ->where('codigo', 'AEROLINEA')
            ->value('id');

        $tipoPrestadorId = DB::table('tipos_organizacion')
            ->where('codigo', 'PRESTADOR')
            ->value('id');

        $tipoDependenciaId = DB::table('tipos_organizacion')
            ->where('codigo', 'DEPENDENCIA_GOB')
            ->value('id');

        $tipoOtroId = DB::table('tipos_organizacion')
            ->where('codigo', 'OTRO')
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | Organizaciones
        |--------------------------------------------------------------------------
        */

        $organizaciones = [
            [
                'codigo' => 'AIFA',
                'tipo_organizacion_id' => $tipoAifaId,
                'nombre' =>
                    'Aeropuerto Internacional Felipe Ángeles',
            ],
            [
                'codigo' => 'GN',
                'tipo_organizacion_id' => $tipoGnId,
                'nombre' => 'Guardia Nacional',
            ],
            [
                'codigo' => 'AEROMEXICO',
                'tipo_organizacion_id' => $tipoAerolineaId,
                'nombre' => 'Aeroméxico',
            ],
            [
                'codigo' => 'VOLARIS',
                'tipo_organizacion_id' => $tipoAerolineaId,
                'nombre' => 'Volaris',
            ],
            [
                'codigo' => 'PRESTADOR_X',
                'tipo_organizacion_id' => $tipoPrestadorId,
                'nombre' => 'Prestador de servicios X',
            ],
            [
                'codigo' => 'DEPENDENCIA_GUB',
                'tipo_organizacion_id' => $tipoDependenciaId,
                'nombre' => 'Dependencia gubernamental',
            ],
            [
                'codigo' => 'OTRA_ENTIDAD',
                'tipo_organizacion_id' => $tipoOtroId,
                'nombre' => 'Otra entidad',
            ],
        ];

        foreach ($organizaciones as $item) {

            DB::table('organizaciones')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    [
                        'tipo_organizacion_id' =>
                            $item['tipo_organizacion_id'],

                        'nombre' =>
                            $item['nombre'],

                        'activo' =>
                            true,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Áreas AIFA
        |--------------------------------------------------------------------------
        */

        $organizacionAifaId = DB::table('organizaciones')
            ->where('codigo', 'AIFA')
            ->value('id');

        DB::table('areas')->updateOrInsert(
            [
                'organizacion_id' =>
                    $organizacionAifaId,

                'nombre' =>
                    'Subdirección de Seguridad de la Aviación',
            ],
            [
                'codigo' =>
                    'SSA',

                'descripcion' =>
                    'Subdirección de Seguridad de la Aviación.',

                'activo' =>
                    true,

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now,
            ]
        );

        DB::table('areas')->updateOrInsert(
            [
                'organizacion_id' =>
                    $organizacionAifaId,

                'nombre' =>
                    'Coordinación de Instrucción',
            ],
            [
                'codigo' =>
                    'COORD_INSTRUCCION',

                'descripcion' =>
                    'Coordinación de Instrucción.',

                'activo' =>
                    true,

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Guardia Nacional
        |--------------------------------------------------------------------------
        |
        | El Plan Maestro permite que una organización no tenga áreas.
        | Por eso no inventamos un área de Guardia Nacional.
        |
        */

        /*
        |--------------------------------------------------------------------------
        | Tipos de personal
        |--------------------------------------------------------------------------
        */

        $tiposPersonal = [
            [
                'codigo' => 'AIFA',
                'nombre' => 'AIFA',
                'requiere_curp' => true,
                'requiere_numero_empleado' => true,
                'requiere_matricula' => false,
            ],
            [
                'codigo' => 'GN_AVSEC',
                'nombre' => 'Guardia Nacional AVSEC',
                'requiere_curp' => true,
                'requiere_numero_empleado' => false,
                'requiere_matricula' => true,
            ],
            [
                'codigo' => 'PRESTADOR',
                'nombre' => 'Prestador de servicios',
                'requiere_curp' => false,
                'requiere_numero_empleado' => false,
                'requiere_matricula' => false,
            ],
            [
                'codigo' => 'OTRO',
                'nombre' => 'Otro',
                'requiere_curp' => false,
                'requiere_numero_empleado' => false,
                'requiere_matricula' => false,
            ],
        ];

        foreach ($tiposPersonal as $item) {

            DB::table('tipos_personal')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    array_merge(
                        $item,
                        [
                            'activo' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Clasificaciones de personal
        |--------------------------------------------------------------------------
        */

        $clasificaciones = [
            [
                'codigo' => 'SEGURIDAD',
                'nombre' => 'Personal de Seguridad',
            ],
            [
                'codigo' => 'NO_SEGURIDAD',
                'nombre' => 'Personal No Seguridad',
            ],
        ];

        foreach ($clasificaciones as $item) {

            DB::table('clasificaciones_personal')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    [
                        'nombre' =>
                            $item['nombre'],

                        'activo' =>
                            true,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Escolaridades
        |--------------------------------------------------------------------------
        */

        $escolaridades = [
            [
                'codigo' => 'SIN_SECUNDARIA',
                'nombre' => 'Sin secundaria terminada',
                'nivel_orden' => 1,
            ],
            [
                'codigo' => 'SECUNDARIA',
                'nombre' => 'Secundaria terminada',
                'nivel_orden' => 2,
            ],
            [
                'codigo' => 'BACHILLERATO',
                'nombre' => 'Bachillerato terminado',
                'nivel_orden' => 3,
            ],
            [
                'codigo' => 'LICENCIATURA',
                'nombre' => 'Licenciatura',
                'nivel_orden' => 4,
            ],
        ];

        foreach ($escolaridades as $item) {

            DB::table('escolaridades')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    array_merge(
                        $item,
                        [
                            'activo' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Perfiles AVSEC
        |--------------------------------------------------------------------------
        */

        $perfiles = [
            [
                'codigo' => 'GUARDIA',
                'nombre' => 'Guardia de Seguridad',
                'nivel_jerarquia' => 1,
            ],
            [
                'codigo' => 'INSPECTOR',
                'nombre' => 'Inspector de Seguridad',
                'nivel_jerarquia' => 2,
            ],
            [
                'codigo' => 'SUPERVISOR',
                'nombre' => 'Supervisor de Seguridad',
                'nivel_jerarquia' => 3,
            ],
            [
                'codigo' => 'COORDINADOR',
                'nombre' => 'Coordinador de Seguridad',
                'nivel_jerarquia' => 4,
            ],
            [
                'codigo' => 'AUDITOR',
                'nombre' => 'Auditor de Calidad',
                'nivel_jerarquia' => 5,
            ],
        ];

        foreach ($perfiles as $item) {

            DB::table('perfiles')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    array_merge(
                        $item,
                        [
                            'activo' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Desactivar perfil AVSEC incorrecto
        |--------------------------------------------------------------------------
        |
        | Lo habíamos creado anteriormente, pero el Plan Maestro no lo
        | contempla como perfil independiente.
        |
        | No lo eliminamos físicamente para evitar romper relaciones
        | existentes. Simplemente deja de aparecer en formularios nuevos.
        |
        */

        DB::table('perfiles')
            ->where(
                'codigo',
                'AVSEC'
            )
            ->update([
                'activo' => false,
                'updated_at' => $now,
            ]);

        /*
        |--------------------------------------------------------------------------
        | Tipos de curso
        |--------------------------------------------------------------------------
        */

        $tiposCurso = [
            [
                'codigo' => 'SEGURIDAD',
                'nombre' => 'Seguridad',
                'vigencia_predeterminada_meses' => 12,
            ],
            [
                'codigo' => 'NO_SEGURIDAD',
                'nombre' => 'No Seguridad',
                'vigencia_predeterminada_meses' => 24,
            ],
        ];

        foreach ($tiposCurso as $item) {

            DB::table('tipos_curso')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    array_merge(
                        $item,
                        [
                            'activo' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Modalidades de capacitación
        |--------------------------------------------------------------------------
        */

        $modalidadesCapacitacion = [
            [
                'codigo' => 'INICIAL',
                'nombre' => 'Inicial',
            ],
            [
                'codigo' => 'RECURRENTE',
                'nombre' => 'Recurrente',
            ],
        ];

        foreach ($modalidadesCapacitacion as $item) {

            DB::table('modalidades_capacitacion')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    [
                        'nombre' =>
                            $item['nombre'],

                        'activo' =>
                            true,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Modalidades de impartición
        |--------------------------------------------------------------------------
        */

        $modalidadesImparticion = [
            [
                'codigo' => 'PRESENCIAL',
                'nombre' => 'Presencial',
            ],
            [
                'codigo' => 'EN_LINEA',
                'nombre' => 'En línea',
            ],
            [
                'codigo' => 'MIXTA',
                'nombre' => 'Mixta',
            ],
        ];

        foreach ($modalidadesImparticion as $item) {

            DB::table('modalidades_imparticion')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    [
                        'nombre' =>
                            $item['nombre'],

                        'activo' =>
                            true,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Tipos de documento
        |--------------------------------------------------------------------------
        */

        $tiposDocumento = [
            [
                'codigo' => 'CONSTANCIA',
                'nombre' => 'Constancia',
            ],
            [
                'codigo' => 'EVALUACION',
                'nombre' => 'Evaluación',
            ],
            [
                'codigo' => 'LISTA_ASISTENCIA',
                'nombre' => 'Lista de asistencia',
            ],
            [
                'codigo' => 'EXAMEN',
                'nombre' => 'Examen',
            ],
            [
                'codigo' => 'IDENTIFICACION',
                'nombre' => 'Identificación',
            ],
            [
                'codigo' => 'COMPROBANTE',
                'nombre' => 'Comprobante',
            ],
            [
                'codigo' => 'OFICIO',
                'nombre' => 'Oficio',
            ],
            [
                'codigo' => 'RECONOCIMIENTO',
                'nombre' => 'Reconocimiento',
            ],
            [
                'codigo' => 'OTRO',
                'nombre' => 'Otro',
            ],
        ];

        foreach ($tiposDocumento as $item) {

            DB::table('tipos_documento')
                ->updateOrInsert(
                    [
                        'codigo' => $item['codigo'],
                    ],
                    [
                        'nombre' =>
                            $item['nombre'],

                        'activo' =>
                            true,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Formatos de constancia
        |--------------------------------------------------------------------------
        */

        $formatosConstancia = [
            [
                'codigo' => 'FORMATO_1',
                'nombre' =>
                    'Formato de constancia 1',

                'descripcion' =>
                    'Concientización AVSEC, Plan Local de Seguridad y Plan de Contingencia.',
            ],
            [
                'codigo' => 'FORMATO_2',
                'nombre' =>
                    'Formato de constancia 2',

                'descripcion' =>
                    'Cursos para personal de Seguridad.',
            ],
        ];

        foreach ($formatosConstancia as $item) {

            DB::table('formatos_constancia')
                ->updateOrInsert(
                    [
                        'codigo' =>
                            $item['codigo'],
                    ],
                    [
                        'nombre' =>
                            $item['nombre'],

                        'descripcion' =>
                            $item['descripcion'],

                        'activo' =>
                            true,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]
                );
        }
    }
}