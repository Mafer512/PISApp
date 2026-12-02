<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoCurso extends Model
{
    protected $table = 'tipos_curso';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'vigencia_predeterminada_meses',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'vigencia_predeterminada_meses' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }
}