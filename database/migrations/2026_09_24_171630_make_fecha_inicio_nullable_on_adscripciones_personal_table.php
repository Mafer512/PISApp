<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'adscripciones_personal',
            function (Blueprint $table) {
                $table
                    ->date('fecha_inicio')
                    ->nullable()
                    ->change();
            }
        );
    }

    public function down(): void
    {
        if (
            DB::table('adscripciones_personal')
                ->whereNull('fecha_inicio')
                ->exists()
        ) {
            throw new \RuntimeException(
                'No se puede revertir esta migración mientras existan '
                . 'adscripciones históricas sin fecha de inicio.'
            );
        }

        Schema::table(
            'adscripciones_personal',
            function (Blueprint $table) {
                $table
                    ->date('fecha_inicio')
                    ->nullable(false)
                    ->change();
            }
        );
    }
};