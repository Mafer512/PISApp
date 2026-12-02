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
        Schema::create('adscripciones_personal', function (Blueprint $table) {
            $table->id();

            $table->foreignId('persona_id')
                ->constrained('personas')
                ->restrictOnDelete();

            $table->foreignId('organizacion_id')
                ->constrained('organizaciones')
                ->restrictOnDelete();

            $table->foreignId('area_id')
                ->nullable()
                ->constrained('areas')
                ->restrictOnDelete();

            $table->foreignId('perfil_id')
                ->nullable()
                ->constrained('perfiles')
                ->restrictOnDelete();

            $table->string('puesto', 150)->nullable();

            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();

            $table->boolean('es_actual')->default(true);

            $table->timestamps();

            $table->index(['persona_id', 'es_actual']);
            $table->index('organizacion_id');
            $table->index('area_id');
            $table->index('perfil_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adscripciones_personal');
    }
};