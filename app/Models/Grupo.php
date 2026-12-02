<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    protected $table = 'grupos';

    protected $fillable = [
        'perfil_grupo_id',
        'modalidad_capacitacion_id',
        'plan_formacion_id',
        'modalidad_imparticion_id',
        'codigo',
        'fecha_inicio',
        'lugar',
        'cupo_minimo',
        'cupo_maximo',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'cupo_minimo' => 'integer',
            'cupo_maximo' => 'integer',
        ];
    }

    public function perfilGrupo(): BelongsTo
    {
        return $this->belongsTo(Perfil::class, 'perfil_grupo_id');
    }

    public function modalidadCapacitacion(): BelongsTo
    {
        return $this->belongsTo(ModalidadCapacitacion::class);
    }

    public function planFormacion(): BelongsTo
    {
        return $this->belongsTo(PlanFormacion::class);
    }

    public function modalidadImparticion(): BelongsTo
    {
        return $this->belongsTo(ModalidadImparticion::class);
    }

    public function participantes(): HasMany
    {
        return $this->hasMany(ParticipanteGrupo::class);
    }

    public function cursosProgramados(): HasMany
    {
        return $this->hasMany(CursoProgramado::class);
    }
}