<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('referencias_constancias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->unsignedBigInteger('capacitacion_historica_id')->nullable();
            $table->unsignedBigInteger('inscripcion_id')->nullable();
            $table->string('titulo', 180);
            $table->string('ubicacion', 2048);
            $table->unsignedSmallInteger('anio_documento')->nullable();
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('creado_por_user_id')->nullable();
            $table->unsignedBigInteger('actualizado_por_user_id')->nullable();
            $table->timestamps();
            $table->unique('capacitacion_historica_id', 'ref_const_hist_unica');
            $table->unique('inscripcion_id', 'ref_const_insc_unica');
            $table->index('persona_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referencias_constancias');
    }
};
