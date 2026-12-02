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
        Schema::create('areas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organizacion_id')
                ->constrained('organizaciones')
                ->restrictOnDelete();

            $table->string('codigo', 30)->nullable();
            $table->string('nombre', 150);
            $table->string('descripcion', 255)->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->unique(['organizacion_id', 'nombre']);
            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};