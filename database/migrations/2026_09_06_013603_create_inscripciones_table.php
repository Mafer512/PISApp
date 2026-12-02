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
        Schema::create('inscripciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('persona_id')
                ->constrained('personas')
                ->restrictOnDelete();

            $table->foreignId('curso_programado_id')
                ->constrained('cursos_programados')
                ->restrictOnDelete();

            $table->foreignId('modalidad_capacitacion_id')
                ->constrained('modalidades_capacitacion')
                ->restrictOnDelete();

            // Resultado de la validación previa
            $table->boolean('elegible')->default(true);

            $table->string('motivo_elegibilidad', 255)
                ->nullable();

            // Explicación de por qué se determinó Inicial/Recurrente
            $table->string('motivo_modalidad', 255)
                ->nullable();

            $table->dateTime('fecha_inscripcion');

            $table->string('estado', 30)
                ->default('inscrito');

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->unique(
                ['persona_id', 'curso_programado_id'],
                'persona_curso_programado_unique'
            );

            $table->index('estado');
            $table->index('fecha_inscripcion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscripciones');
    }
};