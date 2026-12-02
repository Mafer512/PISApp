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
        Schema::create('sesiones_curso', function (Blueprint $table) {
            $table->id();

            $table->foreignId('curso_programado_id')
                ->constrained('cursos_programados')
                ->restrictOnDelete();

            $table->foreignId('instructor_id')
                ->nullable()
                ->constrained('instructores')
                ->restrictOnDelete();

            $table->date('fecha');

            $table->time('hora_inicio');
            $table->time('hora_fin');

            $table->string('lugar', 180)->nullable();

            $table->string('estado', 30)
                ->default('programada');

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->index(['fecha', 'hora_inicio', 'hora_fin']);
            $table->index('instructor_id');
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesiones_curso');
    }
};