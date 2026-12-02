<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificacionInstructor extends Model
{
    protected $table = 'certificaciones_instructor';

    protected $fillable = [
        'instructor_id',
        'numero_certificacion',
        'nivel_avsec',
        'fecha_emision',
        'fecha_vencimiento',
        'archivo_constancia',
        'nombre_archivo_original',
        'mime_type',
        'observaciones',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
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

    /*
    |--------------------------------------------------------------------------
    | Estado de vigencia
    |--------------------------------------------------------------------------
    */

    public function estadoVigencia(): string
    {
        if (!$this->activo) {
            return 'Inactiva';
        }

        $hoy = now()->startOfDay();

        $vencimiento = $this
            ->fecha_vencimiento
            ->copy()
            ->startOfDay();

        if ($vencimiento->lt($hoy)) {
            return 'Vencida';
        }

        $diasProximoVencer = config(
            'pisapp.dias_proximo_vencer',
            30
        );

        if (
            $vencimiento->lte(
                $hoy
                    ->copy()
                    ->addDays($diasProximoVencer)
            )
        ) {
            return 'Próxima a vencer';
        }

        return 'Vigente';
    }

    /*
    |--------------------------------------------------------------------------
    | ¿Tiene constancia?
    |--------------------------------------------------------------------------
    */

    public function tieneConstancia(): bool
    {
        return !empty(
            $this->archivo_constancia
        );
    }
}
