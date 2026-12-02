<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificaciones_instructor', function (Blueprint $table) {
            $table->id();

            $table->foreignId('instructor_id')
                ->constrained('instructores')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string(
                'numero_certificacion',
                100
            )->nullable();

            $table->date(
                'fecha_emision'
            )->nullable();

            $table->date(
                'fecha_vencimiento'
            );

            $table->string(
                'archivo_constancia'
            )->nullable();

            $table->string(
                'nombre_archivo_original'
            )->nullable();

            $table->string(
                'mime_type',
                100
            )->nullable();

            $table->text(
                'observaciones'
            )->nullable();

            $table->boolean(
                'activo'
            )->default(true);

            $table->timestamps();

            $table->index([
                'instructor_id',
                'fecha_vencimiento',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'certificaciones_instructor'
        );
    }
};