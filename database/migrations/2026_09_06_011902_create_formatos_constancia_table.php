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
        Schema::create('formatos_constancia', function (Blueprint $table) {
            $table->id();

            $table->string('codigo', 30)->unique();
            $table->string('nombre', 100)->unique();

            $table->string('descripcion', 255)->nullable();

            // Ruta futura de la plantilla utilizada para generar la constancia
            $table->string('ruta_plantilla', 255)->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formatos_constancia');
    }
};