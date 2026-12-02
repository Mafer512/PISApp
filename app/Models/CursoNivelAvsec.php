<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CursoNivelAvsec extends Model
{
    protected $table = 'curso_nivel_avsec';

    protected $fillable = [
        'curso_id',
        'nivel_avsec_id',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /**
     * Curso al que corresponde esta relación.
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(
            Curso::class,
            'curso_id'
        );
    }

    /**
     * Nivel AVSEC asociado al curso.
     */
    public function nivelAvsec(): BelongsTo
    {
        return $this->belongsTo(
            NivelAvsec::class,
            'nivel_avsec_id'
        );
    }
}

