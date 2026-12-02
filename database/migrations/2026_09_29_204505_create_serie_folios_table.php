<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSerieFoliosTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(
            'serie_folios',
            function (Blueprint $table) {

                $table->id();

                /*
                |--------------------------------------------------------------------------
                | Modalidad de capacitación
                |--------------------------------------------------------------------------
                |
                | Cada modalidad tendrá su propia serie:
                |
                | Inicial     = INI
                | Recurrente = REC
                |
                */

                $table
                    ->foreignId(
                        'modalidad_capacitacion_id'
                    )
                    ->constrained(
                        'modalidades_capacitacion'
                    )
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Año
                |--------------------------------------------------------------------------
                */

                $table
                    ->unsignedSmallInteger(
                        'anio'
                    );

                /*
                |--------------------------------------------------------------------------
                | Componentes del folio
                |--------------------------------------------------------------------------
                */

                $table
                    ->string(
                        'prefijo',
                        20
                    )
                    ->default(
                        'AIFA'
                    );

                $table
                    ->string(
                        'sigla',
                        10
                    );

                $table
                    ->string(
                        'sufijo',
                        20
                    )
                    ->default(
                        'MEX'
                    );

                /*
                |--------------------------------------------------------------------------
                | Último número utilizado
                |--------------------------------------------------------------------------
                |
                | Para 2026:
                |
                | Inicial:
                | último = 94
                | siguiente = 95
                |
                | Recurrente:
                | último = 281
                | siguiente = 282
                |
                */

                $table
                    ->unsignedInteger(
                        'ultimo_numero'
                    )
                    ->default(0);

                $table
                    ->boolean(
                        'activo'
                    )
                    ->default(true);

                $table->timestamps();

                /*
                |--------------------------------------------------------------------------
                | Restricciones
                |--------------------------------------------------------------------------
                */

                $table->unique(
                    [
                        'modalidad_capacitacion_id',
                        'anio',
                    ],
                    'serie_folios_modalidad_anio_unique'
                );

                $table->index(
                    [
                        'anio',
                        'activo',
                    ],
                    'serie_folios_anio_activo_index'
                );
            }
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(
            'serie_folios'
        );
    }
}