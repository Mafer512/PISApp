<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Constancia extends Model
{
    protected $table = 'constancias';

    protected $fillable = [
        'inscripcion_id',
        'formato_constancia_id',
        'documento_id',
        'generada_por_user_id',
        'folio',
        'fecha_emision',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
        ];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function formatoConstancia(): BelongsTo
    {
        return $this->belongsTo(FormatoConstancia::class);
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function generadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generada_por_user_id');
    }
}