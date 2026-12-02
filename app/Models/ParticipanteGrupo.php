<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipanteGrupo extends Model
{
    protected $table = 'participantes_grupo';

    protected $fillable = [
        'grupo_id',
        'persona_id',
        'perfil_persona_id',
        'fecha_ingreso',
        'estado',
        'motivo_retiro',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'date',
        ];
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function perfilPersona(): BelongsTo
    {
        return $this->belongsTo(Perfil::class, 'perfil_persona_id');
    }
}