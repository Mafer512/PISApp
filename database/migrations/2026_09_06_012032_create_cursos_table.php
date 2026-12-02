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
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();

            // Relaciones con catálogos
            $table->foreignId('tipo_curso_id')
                ->constrained('tipos_curso')
                ->restrictOnDelete();

            $table->foreignId('formato_constancia_id')
                ->nullable()
                ->constrained('formatos_constancia')
                ->restrictOnDelete();

            $table->foreignId('escolaridad_minima_id')
                ->nullable()
                ->constrained('escolaridades')
                ->restrictOnDelete();

            // Identificación del curso
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 180);
            $table->text('descripcion')->nullable();

            // Reglas académicas
            $table->unsignedSmallInteger('vigencia_meses')->nullable();

            $table->decimal('calificacion_minima', 5, 2)
                ->default(80.00);

            // Información académica complementaria
            $table->decimal('duracion_horas', 6, 2)->nullable();
            $table->unsignedSmallInteger('duracion_dias')->nullable();

            $table->string('tipo_contenido', 30)->nullable();
            $table->string('version_programa', 50)->nullable();

            $table->text('observaciones')->nullable();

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
        Schema::dropIfExists('cursos');
    }
};