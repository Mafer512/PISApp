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
        Schema::create('plan_formacion_cursos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plan_formacion_id')
                ->constrained('planes_formacion')
                ->restrictOnDelete();

            $table->foreignId('curso_id')
                ->constrained('cursos')
                ->restrictOnDelete();

            // Posición del curso dentro del plan
            $table->unsignedSmallInteger('orden');

            // Día hábil en el que inicia dentro de la secuencia
            $table->unsignedSmallInteger('dia_habil_inicio')->nullable();

            // Permite 0.5, 1, 2 días, etc.
            $table->decimal('duracion_dias_habiles', 4, 2)->nullable();

            $table->decimal('duracion_horas', 6, 2)->nullable();

            $table->boolean('obligatorio')->default(true);

            $table->string('observaciones', 255)->nullable();

            $table->timestamps();

            $table->unique(
                ['plan_formacion_id', 'curso_id'],
                'plan_curso_unique'
            );

            $table->unique(
                ['plan_formacion_id', 'orden'],
                'plan_orden_unique'
            );

            $table->index('dia_habil_inicio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_formacion_cursos');
    }
};