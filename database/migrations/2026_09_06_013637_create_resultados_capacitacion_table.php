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
        Schema::create('resultados_capacitacion', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inscripcion_id')
                ->unique()
                ->constrained('inscripciones')
                ->restrictOnDelete();

            $table->decimal('calificacion_final', 5, 2)
                ->nullable();

            $table->boolean('acreditado')
                ->nullable();

            $table->date('fecha_acreditacion')
                ->nullable();

            $table->date('fecha_vencimiento')
                ->nullable();

            // Guardamos la regla aplicada en ese momento
            $table->decimal('calificacion_minima_aplicada', 5, 2)
                ->nullable();

            $table->unsignedSmallInteger('vigencia_meses_aplicada')
                ->nullable();

            $table->dateTime('fecha_captura')
                ->nullable();

            $table->text('observaciones')
                ->nullable();

            $table->timestamps();

            $table->index('acreditado');
            $table->index('fecha_vencimiento');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resultados_capacitacion');
    }
};