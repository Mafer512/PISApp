<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesionCurso extends Model
{
    protected $table = 'sesiones_curso';

    protected $fillable = [
        'curso_programado_id',
        'instructor_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'lugar',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    public function cursoProgramado(): BelongsTo
    {
        return $this->belongsTo(CursoProgramado::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }
}