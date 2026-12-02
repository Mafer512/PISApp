<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapacitacionHistorica extends Model
{
    protected $table =
        'capacitaciones_historicas';

    protected $fillable = [
        'persona_id',
        'curso_id',
        'modalidad_capacitacion_id',
        'codigo_excel',
        'folio',
        'instructor_excel',
        'fecha_curso',
        'fecha_vencimiento',
        'no_aprobado_1',
        'no_aprobado_2',
        'no_aprobado_3',
        'hoja_origen',
        'fila_excel',
        'archivo_origen',
        'huella_origen',
    ];

    protected function casts(): array
    {
        return [
            'fecha_curso' =>
                'date',

            'fecha_vencimiento' =>
                'date',

            'fila_excel' =>
                'integer',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(
            Persona::class
        );
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(
            Curso::class
        );
    }

    public function modalidadCapacitacion(): BelongsTo
    {
        return $this->belongsTo(
            ModalidadCapacitacion::class
        );
    }
}