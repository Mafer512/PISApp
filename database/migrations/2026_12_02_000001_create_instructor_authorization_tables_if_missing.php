<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estructuras que el código de elegibilidad de instructores consulta
 * (ElegibilidadInstructorService, ValidadorNivelAvsecService,
 * ValidadorAutorizacionAeroportuariaService y la habilitación interna de
 * CursoProgramadoController) pero que ninguna migración de la entrega creaba.
 *
 * Sin ellas, en cuanto se cargan niveles AVSEC la asignación de instructores
 * responde con error 500.
 *
 * Migración NO destructiva: solo crea lo que falta. No inserta datos
 * oficiales; niveles, certificaciones y autorizaciones deben provenir del
 * catálogo institucional validado.
 */
return new class extends Migration
{
    public function up(): void
    {
        /*
         * Nivel AVSEC (código de niveles_avsec) y fecha de inicio de vigencia
         * de cada certificación del instructor.
         */
        if (Schema::hasTable('certificaciones_instructor')) {
            Schema::table('certificaciones_instructor', function (Blueprint $table) {
                if (!Schema::hasColumn('certificaciones_instructor', 'nivel_avsec')) {
                    $table->string('nivel_avsec', 50)->nullable()->index();
                }

                if (!Schema::hasColumn('certificaciones_instructor', 'fecha_inicio_vigencia')) {
                    $table->date('fecha_inicio_vigencia')->nullable();
                }
            });
        }

        /*
         * Autorizaciones oficiales (p. ej. AFAC) por instructor, nivel AVSEC
         * y aeropuerto. Solo las de estado VERIFICADA habilitan al instructor.
         */
        if (!Schema::hasTable('autorizaciones_aeroportuarias_instructor')) {
            Schema::create('autorizaciones_aeroportuarias_instructor', function (Blueprint $table) {
                $table->id();
                $table->foreignId('instructor_id')
                    ->constrained('instructores')
                    ->restrictOnDelete();
                $table->foreignId('nivel_avsec_id')
                    ->constrained('niveles_avsec')
                    ->restrictOnDelete();
                $table->string('aeropuerto', 180);
                $table->string('tipo_documento', 60);
                $table->string('numero_documento', 120)->nullable();
                $table->string('estado', 30)->default('PENDIENTE');
                $table->date('fecha_inicio')->nullable();
                $table->date('fecha_vencimiento')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->index(
                    ['instructor_id', 'nivel_avsec_id', 'aeropuerto', 'estado'],
                    'aut_aero_instructor_nivel_index'
                );
            });
        }

        /*
         * Habilitaciones administrativas internas confirmadas desde la
         * pantalla de asignación de instructores.
         */
        if (!Schema::hasTable('habilitaciones_instructor')) {
            Schema::create('habilitaciones_instructor', function (Blueprint $table) {
                $table->id();
                $table->foreignId('instructor_id')
                    ->constrained('instructores')
                    ->restrictOnDelete();
                $table->foreignId('curso_id')
                    ->constrained('cursos')
                    ->restrictOnDelete();
                $table->string('aeropuerto', 180);
                $table->string('tipo_habilitacion', 40);
                $table->string('estado', 30)->default('PENDIENTE');
                $table->date('fecha_inicio')->nullable();
                $table->date('fecha_vencimiento')->nullable();
                $table->foreignId('aprobado_por')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->dateTime('fecha_aprobacion')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->index(
                    ['instructor_id', 'curso_id', 'aeropuerto', 'tipo_habilitacion'],
                    'habilitaciones_instructor_busqueda_index'
                );
            });
        }
    }

    // Igual que la migración complementaria de la entrega: revertir nunca debe
    // eliminar registros institucionales ni tablas que pudieron preexistir.
    public function down(): void {}
};
