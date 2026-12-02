<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferenciaConstancia extends Model
{
    protected $table = 'referencias_constancias';

    protected $fillable = [
        'persona_id', 'capacitacion_historica_id', 'inscripcion_id',
        'titulo', 'ubicacion', 'anio_documento', 'observaciones',
        'creado_por_user_id', 'actualizado_por_user_id',
    ];
}
