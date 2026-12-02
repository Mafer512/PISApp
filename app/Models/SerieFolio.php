<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerieFolio extends Model
{
    protected $table = 'serie_folios';

    protected $fillable = [
        'modalidad_capacitacion_id',
        'anio',
        'prefijo',
        'sigla',
        'sufijo',
        'ultimo_numero',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'ultimo_numero' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Modalidad de capacitación:
     * Inicial o Recurrente.
     */
    public function modalidadCapacitacion(): BelongsTo
    {
        return $this->belongsTo(
            ModalidadCapacitacion::class
        );
    }

    /**
     * Folios generados mediante esta serie.
     */
    public function folios(): HasMany
    {
        return $this->hasMany(
            FolioListaAsistencia::class
        );
    }
}