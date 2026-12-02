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
        Schema::create('planes_formacion', function (Blueprint $table) {
            $table->id();

            $table->foreignId('perfil_id')
                ->constrained('perfiles')
                ->restrictOnDelete();

            $table->foreignId('modalidad_capacitacion_id')
                ->constrained('modalidades_capacitacion')
                ->restrictOnDelete();

            $table->string('codigo', 50)->unique();
            $table->string('nombre', 150);
            $table->string('descripcion', 255)->nullable();

            $table->string('version', 30)->nullable();

            $table->unsignedSmallInteger('cupo_minimo')->default(10);
            $table->unsignedSmallInteger('cupo_maximo')->default(25);

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index([
                'perfil_id',
                'modalidad_capacitacion_id',
                'activo'
            ], 'planes_perfil_modalidad_activo_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planes_formacion');
    }
};