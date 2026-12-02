<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Escolaridad extends Model
{
    protected $table = 'escolaridades';

    protected $fillable = [
        'codigo',
        'nombre',
        'nivel_orden',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'nivel_orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class);
    }
}