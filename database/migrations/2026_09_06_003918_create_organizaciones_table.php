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
        Schema::create('organizaciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tipo_organizacion_id')
                ->constrained('tipos_organizacion')
                ->restrictOnDelete();

            $table->string('codigo', 30)->nullable()->unique();
            $table->string('nombre', 150);
            $table->string('razon_social', 200)->nullable();

            $table->string('rfc', 20)->nullable();
            $table->string('correo', 150)->nullable();
            $table->string('telefono', 30)->nullable();

            $table->text('direccion')->nullable();
            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index('nombre');
            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizaciones');
    }
};