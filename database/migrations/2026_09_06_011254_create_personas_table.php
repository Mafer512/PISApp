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
        Schema::create('personas', function (Blueprint $table) {
            $table->id();

            // Catálogos
            $table->foreignId('tipo_personal_id')
                ->constrained('tipos_personal')
                ->restrictOnDelete();

            $table->foreignId('clasificacion_personal_id')
                ->constrained('clasificaciones_personal')
                ->restrictOnDelete();

            $table->foreignId('escolaridad_id')
                ->nullable()
                ->constrained('escolaridades')
                ->restrictOnDelete();

            // Identidad
            $table->string('nombres', 100);
            $table->string('apellido_paterno', 100);
            $table->string('apellido_materno', 100)->nullable();

            // Identificadores institucionales
            $table->char('curp', 18)->nullable()->unique();
            $table->string('numero_empleado', 50)->nullable()->unique();
            $table->string('matricula_gn', 50)->nullable()->unique();

            // Estado
            $table->boolean('activo')->default(true);

            $table->timestamps();

            // Ayuda para búsqueda preventiva de duplicados
            $table->index([
                'nombres',
                'apellido_paterno',
                'apellido_materno'
            ], 'personas_nombre_completo_index');

            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};