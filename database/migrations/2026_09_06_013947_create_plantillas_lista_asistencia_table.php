<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_lista_asistencia', function (Blueprint $table) {
            $table->id();

            $table->foreignId('curso_id')
                ->constrained('cursos')
                ->restrictOnDelete();

            $table->foreignId('modalidad_capacitacion_id')
                ->constrained('modalidades_capacitacion')
                ->restrictOnDelete();

            $table->string('codigo', 80)->unique();
            $table->string('nombre', 150);

            $table->string('version', 30)->default('1.0');

            $table->unsignedTinyInteger('columnas_firma')
                ->default(1);

            $table->string('ruta_plantilla', 500)
                ->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->unique(
                ['curso_id', 'modalidad_capacitacion_id', 'version'],
                'plantilla_curso_modalidad_version_unique'
            );

            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plantillas_lista_asistencia');
    }
};