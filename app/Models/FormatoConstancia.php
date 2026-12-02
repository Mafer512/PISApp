<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormatoConstancia extends Model
{
    protected $table = 'formatos_constancia';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'ruta_plantilla',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }

    public function constancias(): HasMany
    {
        return $this->hasMany(Constancia::class);
    }
}