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
        Schema::create('perfiles', function (Blueprint $table) {
            $table->id();

            $table->string('codigo', 30)->unique();
            $table->string('nombre', 120)->unique();
            $table->string('descripcion', 255)->nullable();

            // Permite ordenar los perfiles por nivel operativo.
            $table->unsignedTinyInteger('nivel_jerarquia')->default(1);

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index('nivel_jerarquia');
            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perfiles');
    }
};