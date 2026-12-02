<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perfil extends Model
{
    protected $table = 'perfiles';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'nivel_jerarquia',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'nivel_jerarquia' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function adscripciones(): HasMany
    {
        return $this->hasMany(AdscripcionPersonal::class);
    }

    public function planesFormacion(): HasMany
    {
        return $this->hasMany(PlanFormacion::class);
    }
}