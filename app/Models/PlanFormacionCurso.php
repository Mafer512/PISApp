<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanFormacionCurso extends Model
{
    protected $table = 'plan_formacion_cursos';

    protected $fillable = [
        'plan_formacion_id',
        'curso_id',
        'orden',
        'dia_habil_inicio',
        'duracion_dias_habiles',
        'duracion_horas',
        'obligatorio',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'dia_habil_inicio' => 'integer',
            'duracion_dias_habiles' => 'decimal:2',
            'duracion_horas' => 'decimal:2',
            'obligatorio' => 'boolean',
        ];
    }

    public function planFormacion(): BelongsTo
    {
        return $this->belongsTo(PlanFormacion::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }
}