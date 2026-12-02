<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Compatibilidad de despliegues NUEVOS: no cambia tablas que ya existan.
 * Importante: NUNCA establece los consecutivos oficiales REC/INI ni inventa niveles AVSEC.
 * Se deben configurar con datos autorizados y el respaldo verificado.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('consecutivos_grupo')) {
            Schema::create('consecutivos_grupo', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ultimo_numero')->nullable();
                $table->timestamps();
            });
            DB::table('consecutivos_grupo')->insert([
                'id' => 1, 'ultimo_numero' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        if (!Schema::hasTable('niveles_avsec')) {
            Schema::create('niveles_avsec', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 50)->unique();
                $table->string('nombre', 180);
                $table->string('numeral', 50)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('curso_nivel_avsec')) {
            Schema::create('curso_nivel_avsec', function (Blueprint $table) {
                $table->id();
                $table->foreignId('curso_id')->constrained('cursos')->restrictOnDelete();
                $table->foreignId('nivel_avsec_id')->constrained('niveles_avsec')->restrictOnDelete();
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->unique(['curso_id', 'nivel_avsec_id'], 'curso_nivel_avsec_unique');
            });
        }
    }

    // Se deja vacío intencionalmente: revertir una actualización jamás debe
    // eliminar registros institucionales ni tablas que pudieron preexistir.
    public function down(): void {}
};
