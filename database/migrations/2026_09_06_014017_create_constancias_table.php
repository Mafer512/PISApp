<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('constancias', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inscripcion_id')
                ->constrained('inscripciones')
                ->restrictOnDelete();

            $table->foreignId('formato_constancia_id')
                ->constrained('formatos_constancia')
                ->restrictOnDelete();

            $table->foreignId('documento_id')
                ->nullable()
                ->constrained('documentos')
                ->restrictOnDelete();

            $table->foreignId('generada_por_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('folio', 100)
                ->nullable()
                ->unique();

            $table->date('fecha_emision');

            $table->string('estado', 30)
                ->default('generada');

            $table->timestamps();

            $table->unique('inscripcion_id');

            $table->index('fecha_emision');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('constancias');
    }
};
