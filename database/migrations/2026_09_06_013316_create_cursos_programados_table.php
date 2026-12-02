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
        Schema::create('cursos_programados', function (Blueprint $table) {
            $table->id();

            $table->foreignId('grupo_id')
                ->constrained('grupos')
                ->restrictOnDelete();

            $table->foreignId('curso_id')
                ->constrained('cursos')
                ->restrictOnDelete();

            $table->foreignId('instructor_id')
                ->nullable()
                ->constrained('instructores')
                ->restrictOnDelete();

            $table->foreignId('modalidad_imparticion_id')
                ->nullable()
                ->constrained('modalidades_imparticion')
                ->restrictOnDelete();

            // Orden dentro del grupo
            $table->unsignedSmallInteger('orden');

            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();

            $table->string('lugar', 180)->nullable();

            $table->string('estado', 30)
                ->default('programado');

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->unique(
                ['grupo_id', 'curso_id'],
                'grupo_curso_unique'
            );

            $table->index(['grupo_id', 'orden']);
            $table->index('estado');
            $table->index('fecha_inicio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cursos_programados');
    }
};