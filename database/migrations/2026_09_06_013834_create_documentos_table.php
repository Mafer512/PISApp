<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tipo_documento_id')
                ->constrained('tipos_documento')
                ->restrictOnDelete();

            $table->foreignId('persona_id')
                ->constrained('personas')
                ->restrictOnDelete();

            $table->foreignId('inscripcion_id')
                ->nullable()
                ->constrained('inscripciones')
                ->restrictOnDelete();

            $table->foreignId('grupo_id')
                ->nullable()
                ->constrained('grupos')
                ->restrictOnDelete();

            $table->string('nombre_original', 255);

            $table->string('disco', 50)->default('local');
            $table->string('ruta', 500);

            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('tamano_bytes')->nullable();

            $table->string('checksum', 128)->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index('persona_id');
            $table->index('inscripcion_id');
            $table->index('grupo_id');
            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};