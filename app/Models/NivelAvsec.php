<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NivelAvsec extends Model
{
    protected $table = 'niveles_avsec';

    protected $fillable = [
        'codigo',
        'nombre',
        'numeral',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /**
     * Relaciones entre este nivel y los cursos.
     */
    public function cursosNivel(): HasMany
    {
        return $this->hasMany(
            CursoNivelAvsec::class,
            'nivel_avsec_id'
        );
    }
}

