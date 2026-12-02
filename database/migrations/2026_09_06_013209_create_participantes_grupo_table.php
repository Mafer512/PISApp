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
        Schema::create('participantes_grupo', function (Blueprint $table) {
            $table->id();

            $table->foreignId('grupo_id')
                ->constrained('grupos')
                ->restrictOnDelete();

            $table->foreignId('persona_id')
                ->constrained('personas')
                ->restrictOnDelete();

            // Perfil que tenía la persona al incorporarse al grupo
            $table->foreignId('perfil_persona_id')
                ->nullable()
                ->constrained('perfiles')
                ->restrictOnDelete();

            $table->date('fecha_ingreso');

            $table->string('estado', 30)
                ->default('activo');

            $table->string('motivo_retiro', 255)
                ->nullable();

            $table->timestamps();

            $table->unique(
                ['grupo_id', 'persona_id'],
                'grupo_persona_unique'
            );

            $table->index('estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participantes_grupo');
    }
};