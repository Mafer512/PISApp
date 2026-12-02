<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(
            'folio_lista_asistencias',
            function (Blueprint $table) {

                $table->id();

                /*
                |--------------------------------------------------------------------------
                | Serie de folios
                |--------------------------------------------------------------------------
                */

                $table
                    ->foreignId(
                        'serie_folio_id'
                    )
                    ->constrained(
                        'serie_folios'
                    )
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Curso programado
                |--------------------------------------------------------------------------
                |
                | Cada curso programado tendrá solamente
                | un folio confirmado para su ANEXO E.
                |
                */

                $table
                    ->foreignId(
                        'curso_programado_id'
                    )
                    ->constrained(
                        'cursos_programados'
                    )
                    ->restrictOnDelete();

                /*
                |--------------------------------------------------------------------------
                | Número consecutivo
                |--------------------------------------------------------------------------
                */

                $table
                    ->unsignedInteger(
                        'numero'
                    );

                /*
                |--------------------------------------------------------------------------
                | Folio completo
                |--------------------------------------------------------------------------
                |
                | Ejemplo:
                |
                | AIFA/95/INI/20102026/MEX
                |
                */

                $table
                    ->string(
                        'folio',
                        120
                    )
                    ->unique();

                /*
                |--------------------------------------------------------------------------
                | Fecha incluida en el folio
                |--------------------------------------------------------------------------
                */

                $table
                    ->date(
                        'fecha_folio'
                    );

                /*
                |--------------------------------------------------------------------------
                | Origen del número
                |--------------------------------------------------------------------------
                |
                | false = generado automáticamente.
                | true  = capturado manualmente.
                |
                */

                $table
                    ->boolean(
                        'es_manual'
                    )
                    ->default(false);

                /*
                |--------------------------------------------------------------------------
                | Estado
                |--------------------------------------------------------------------------
                */

                $table
                    ->string(
                        'estado',
                        30
                    )
                    ->default(
                        'confirmado'
                    );

                /*
                |--------------------------------------------------------------------------
                | Fecha de confirmación
                |--------------------------------------------------------------------------
                */

                $table
                    ->timestamp(
                        'confirmado_at'
                    )
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | Observaciones
                |--------------------------------------------------------------------------
                */

                $table
                    ->text(
                        'observaciones'
                    )
                    ->nullable();

                /*
                |--------------------------------------------------------------------------
                | Snapshot de la lista
                |--------------------------------------------------------------------------
                |
                | Permitirá conservar posteriormente
                | los datos utilizados para producir
                | el ANEXO E.
                |
                */

                $table
                    ->json(
                        'datos_snapshot'
                    )
                    ->nullable();

                $table->timestamps();

                /*
                |--------------------------------------------------------------------------
                | Restricciones
                |--------------------------------------------------------------------------
                */

                $table->unique(
                    'curso_programado_id',
                    'folio_lista_curso_unique'
                );

                $table->unique(
                    [
                        'serie_folio_id',
                        'numero',
                    ],
                    'folio_lista_serie_numero_unique'
                );

                $table->index(
                    [
                        'estado',
                        'fecha_folio',
                    ],
                    'folio_lista_estado_fecha_index'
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
            'folio_lista_asistencias'
        );
    }
};