<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Documento extends Model
{
    protected $table = 'documentos';

    protected $fillable = [
        'tipo_documento_id',
        'persona_id',
        'inscripcion_id',
        'grupo_id',
        'nombre_original',
        'disco',
        'ruta',
        'mime_type',
        'tamano_bytes',
        'checksum',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'tamano_bytes' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }
}