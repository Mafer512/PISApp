<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FolioListaAsistencia extends Model
{
    protected $table = 'folio_lista_asistencias';

    protected $fillable = [
        'serie_folio_id',
        'curso_programado_id',
        'numero',
        'folio',
        'fecha_folio',
        'es_manual',
        'estado',
        'confirmado_at',
        'observaciones',
        'datos_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'fecha_folio' => 'date',
            'es_manual' => 'boolean',
            'confirmado_at' => 'datetime',
            'datos_snapshot' => 'array',
        ];
    }

    /**
     * Serie de folios utilizada.
     */
    public function serieFolio(): BelongsTo
    {
        return $this->belongsTo(
            SerieFolio::class
        );
    }

    /**
     * Curso programado al que pertenece
     * la lista de asistencia.
     */
    public function cursoProgramado(): BelongsTo
    {
        return $this->belongsTo(
            CursoProgramado::class
        );
    }
}