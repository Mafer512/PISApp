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
        Schema::create('instructores', function (Blueprint $table) {
            $table->id();

            $table->foreignId('persona_id')
                ->nullable()
                ->constrained('personas')
                ->restrictOnDelete();

            $table->string('nombre_externo', 200)->nullable();

            $table->string('numero_certificacion', 100)->nullable();
            $table->date('vigencia_certificacion')->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instructores');
    }
};