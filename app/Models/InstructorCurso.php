<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstructorCurso extends Model
{
    protected $table = 'instructor_curso';

    protected $fillable = [
        'instructor_id',
        'curso_id',
        'fecha_autorizacion',
        'fecha_vencimiento',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_autorizacion' => 'date',
            'fecha_vencimiento' => 'date',
            'activo' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(
            Instructor::class
        );
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(
            Curso::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Estado de la autorización
    |--------------------------------------------------------------------------
    */

    public function estadoVigencia(): string
    {
        if (!$this->activo) {
            return 'Inactivo';
        }

        if (!$this->fecha_vencimiento) {
            return 'Sin vigencia registrada';
        }

        $hoy = now()->startOfDay();

        $vencimiento = $this
            ->fecha_vencimiento
            ->copy()
            ->startOfDay();

        if ($vencimiento->lt($hoy)) {
            return 'Vencido';
        }

        $dias = config(
            'pisapp.dias_proximo_vencer',
            30
        );

        if (
            $vencimiento->lte(
                $hoy->copy()->addDays($dias)
            )
        ) {
            return 'Próximo a vencer';
        }

        return 'Vigente';
    }

    /*
    |--------------------------------------------------------------------------
    | ¿Puede impartir actualmente el curso?
    |--------------------------------------------------------------------------
    */

    public function puedeImpartir(): bool
    {
        if (!$this->activo) {
            return false;
        }

        return in_array(
            $this->estadoVigencia(),
            [
                'Vigente',
                'Próximo a vencer',
            ],
            true
        );
    }
}