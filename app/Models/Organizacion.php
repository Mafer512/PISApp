<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organizacion extends Model
{
    protected $table = 'organizaciones';

    protected $fillable = [
        'tipo_organizacion_id',
        'codigo',
        'nombre',
        'razon_social',
        'rfc',
        'correo',
        'telefono',
        'direccion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function tipoOrganizacion(): BelongsTo
    {
        return $this->belongsTo(TipoOrganizacion::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    public function adscripciones(): HasMany
    {
        return $this->hasMany(AdscripcionPersonal::class);
    }
}