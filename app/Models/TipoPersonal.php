<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoPersonal extends Model
{
    protected $table = 'tipos_personal';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'requiere_curp',
        'requiere_numero_empleado',
        'requiere_matricula',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'requiere_curp' => 'boolean',
            'requiere_numero_empleado' => 'boolean',
            'requiere_matricula' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class);
    }
}