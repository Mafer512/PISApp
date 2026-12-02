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
        Schema::create('instructor_curso', function (Blueprint $table) {
            $table->id();

            $table->foreignId('instructor_id')
                ->constrained('instructores')
                ->restrictOnDelete();

            $table->foreignId('curso_id')
                ->constrained('cursos')
                ->restrictOnDelete();

            $table->date('fecha_autorizacion')->nullable();
            $table->date('fecha_vencimiento')->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->unique(
                ['instructor_id', 'curso_id'],
                'instructor_curso_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instructor_curso');
    }
};