<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CursoProgramado extends Model
{
    protected $table = 'cursos_programados';

    protected $fillable = [
        'grupo_id',
        'curso_id',
        'instructor_id',
        'modalidad_imparticion_id',
        'orden',
        'fecha_inicio',
        'fecha_fin',
        'lugar',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function modalidadImparticion(): BelongsTo
    {
        return $this->belongsTo(ModalidadImparticion::class);
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionCurso::class);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }
}