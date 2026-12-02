<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanFormacion extends Model
{
    protected $table = 'planes_formacion';

    protected $fillable = [
        'perfil_id',
        'modalidad_capacitacion_id',
        'codigo',
        'nombre',
        'descripcion',
        'version',
        'cupo_minimo',
        'cupo_maximo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'cupo_minimo' => 'integer',
            'cupo_maximo' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class);
    }

    public function modalidadCapacitacion(): BelongsTo
    {
        return $this->belongsTo(ModalidadCapacitacion::class);
    }

    public function cursosDelPlan(): HasMany
    {
        return $this->hasMany(PlanFormacionCurso::class);
    }
}