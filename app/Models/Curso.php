<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Curso extends Model
{
    protected $table = 'cursos';

    protected $fillable = [
        'tipo_curso_id',
        'formato_constancia_id',
        'escolaridad_minima_id',
        'codigo',
        'nombre',
        'descripcion',
        'vigencia_meses',
        'calificacion_minima',
        'duracion_horas',
        'duracion_dias',
        'tipo_contenido',
        'version_programa',
        'observaciones',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'vigencia_meses' => 'integer',
            'calificacion_minima' => 'decimal:2',
            'duracion_horas' => 'decimal:2',
            'duracion_dias' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function tipoCurso(): BelongsTo
    {
        return $this->belongsTo(TipoCurso::class);
    }

    public function formatoConstancia(): BelongsTo
    {
        return $this->belongsTo(FormatoConstancia::class);
    }

    public function escolaridadMinima(): BelongsTo
    {
        return $this->belongsTo(
            Escolaridad::class,
            'escolaridad_minima_id'
        );
    }

    public function planesFormacion(): HasMany
    {
        return $this->hasMany(PlanFormacionCurso::class);
    }

    public function cursosProgramados(): HasMany
    {
        return $this->hasMany(CursoProgramado::class);
    }

    /**
     * Relaciones de este curso con los niveles AVSEC.
     *
     * Cada relación debe validarse con el programa
     * de instrucción autorizado antes de activarse.
     */
    public function nivelesAvsec(): HasMany
    {
        return $this->hasMany(
            CursoNivelAvsec::class,
            'curso_id'
        );
    }
}
