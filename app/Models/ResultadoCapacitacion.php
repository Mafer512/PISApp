<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultadoCapacitacion extends Model
{
    protected $table = 'resultados_capacitacion';

    protected $fillable = [
        'inscripcion_id',
        'calificacion_final',
        'acreditado',
        'fecha_acreditacion',
        'fecha_vencimiento',
        'calificacion_minima_aplicada',
        'vigencia_meses_aplicada',
        'fecha_captura',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'calificacion_final' => 'decimal:2',
            'acreditado' => 'boolean',
            'fecha_acreditacion' => 'date',
            'fecha_vencimiento' => 'date',
            'calificacion_minima_aplicada' => 'decimal:2',
            'vigencia_meses_aplicada' => 'integer',
            'fecha_captura' => 'datetime',
        ];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }
}