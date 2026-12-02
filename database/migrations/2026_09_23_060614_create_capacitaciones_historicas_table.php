<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'capacitaciones_historicas',
            function (Blueprint $table) {
                $table->id();

                $table->foreignId('persona_id')
                    ->constrained('personas')
                    ->restrictOnDelete();

                $table->foreignId('curso_id')
                    ->constrained('cursos')
                    ->restrictOnDelete();

                $table->foreignId('modalidad_capacitacion_id')
                    ->constrained('modalidades_capacitacion')
                    ->restrictOnDelete();

                $table->string(
                    'codigo_excel',
                    30
                )->nullable();

                $table->string(
                    'folio',
                    100
                )->nullable();

                $table->string(
                    'instructor_excel',
                    150
                )->nullable();

                $table->date(
                    'fecha_curso'
                )->nullable();

                $table->date(
                    'fecha_vencimiento'
                )->nullable();

                $table->string(
                    'no_aprobado_1',
                    100
                )->nullable();

                $table->string(
                    'no_aprobado_2',
                    100
                )->nullable();

                $table->string(
                    'no_aprobado_3',
                    100
                )->nullable();

                $table->string(
                    'hoja_origen',
                    100
                )->nullable();

                $table->unsignedInteger(
                    'fila_excel'
                )->nullable();

                $table->string(
                    'archivo_origen',
                    255
                )->nullable();

                $table->char(
                    'huella_origen',
                    64
                )->unique();

                $table->timestamps();

                $table->index([
                    'persona_id',
                    'curso_id',
                ]);

                $table->index(
                    'fecha_vencimiento'
                );

                $table->index([
                    'curso_id',
                    'fecha_vencimiento',
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'capacitaciones_historicas'
        );
    }
};