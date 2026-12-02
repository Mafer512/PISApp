<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';

    protected $fillable = [
        'persona_id',
        'curso_programado_id',
        'modalidad_capacitacion_id',
        'elegible',
        'motivo_elegibilidad',
        'motivo_modalidad',
        'fecha_inscripcion',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'elegible' => 'boolean',
            'fecha_inscripcion' => 'datetime',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function cursoProgramado(): BelongsTo
    {
        return $this->belongsTo(CursoProgramado::class);
    }

    public function modalidadCapacitacion(): BelongsTo
    {
        return $this->belongsTo(ModalidadCapacitacion::class);
    }

    public function resultado(): HasOne
    {
        return $this->hasOne(ResultadoCapacitacion::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    public function constancia(): HasOne
    {
        return $this->hasOne(Constancia::class);
    }
}