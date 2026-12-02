<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModalidadImparticion extends Model
{
    protected $table = 'modalidades_imparticion';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class);
    }

    public function cursosProgramados(): HasMany
    {
        return $this->hasMany(CursoProgramado::class);
    }
}