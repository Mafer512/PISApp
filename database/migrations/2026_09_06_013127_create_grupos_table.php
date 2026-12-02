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
        Schema::create('grupos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('perfil_grupo_id')
                ->constrained('perfiles')
                ->restrictOnDelete();

            $table->foreignId('modalidad_capacitacion_id')
                ->constrained('modalidades_capacitacion')
                ->restrictOnDelete();

            $table->foreignId('plan_formacion_id')
                ->constrained('planes_formacion')
                ->restrictOnDelete();

            $table->foreignId('modalidad_imparticion_id')
                ->nullable()
                ->constrained('modalidades_imparticion')
                ->restrictOnDelete();

            $table->string('codigo', 50)->unique();

            $table->date('fecha_inicio');

            $table->string('lugar', 180)->nullable();

            $table->unsignedSmallInteger('cupo_minimo')
                ->default(1);

            $table->unsignedSmallInteger('cupo_maximo')
                ->default(25);

            $table->string('estado', 30)
                ->default('programado');

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->index('fecha_inicio');
            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grupos');
    }
};