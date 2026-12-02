<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Preparar los accesos para el portal administrativo
     * y el portal de instructores.
     */
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Usuarios
        |--------------------------------------------------------------------------
        |
        | Se agrega:
        |
        | - rol:
        |   administrador / instructor
        |
        | - activo:
        |   permite bloquear el acceso sin eliminar al usuario.
        |
        */

        Schema::table('users', function (Blueprint $table) {

            $table
                ->string(
                    'rol',
                    30
                )
                ->default(
                    'administrador'
                )
                ->after(
                    'password'
                )
                ->index();

            $table
                ->boolean(
                    'activo'
                )
                ->default(
                    true
                )
                ->after(
                    'rol'
                )
                ->index();
        });


        /*
        |--------------------------------------------------------------------------
        | Instructores
        |--------------------------------------------------------------------------
        |
        | Un instructor puede tener una cuenta de usuario.
        |
        | La relación es opcional porque:
        |
        | - pueden existir instructores históricos;
        | - no todos tienen que tener acceso al portal;
        | - eliminar una cuenta NO debe borrar al instructor.
        |
        */

        Schema::table('instructores', function (Blueprint $table) {

            $table
                ->foreignId(
                    'user_id'
                )
                ->nullable()
                ->unique()
                ->after(
                    'persona_id'
                )
                ->constrained(
                    'users'
                )
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }


    /**
     * Revertir los cambios.
     */
    public function down(): void
    {
        Schema::table('instructores', function (Blueprint $table) {

            $table->dropConstrainedForeignId(
                'user_id'
            );
        });


        Schema::table('users', function (Blueprint $table) {

            $table->dropIndex([
                'activo',
            ]);

            $table->dropIndex([
                'rol',
            ]);

            $table->dropColumn([
                'activo',
                'rol',
            ]);
        });
    }
};