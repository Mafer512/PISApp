<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Instructor extends Model
{
    protected $table = 'instructores';

    /*
    |--------------------------------------------------------------------------
    | Campos
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'persona_id',
        'user_id',
        'nombre_externo',
        'numero_certificacion',
        'vigencia_certificacion',
        'archivo_certificacion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'vigencia_certificacion' => 'date',
            'activo' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Usuario
    |--------------------------------------------------------------------------
    |
    | Cuenta utilizada por el instructor para acceder
    | al Portal del Instructor.
    |
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Persona
    |--------------------------------------------------------------------------
    */

    public function persona(): BelongsTo
    {
        return $this->belongsTo(
            Persona::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Cursos programados
    |--------------------------------------------------------------------------
    */

    public function cursosProgramados(): HasMany
    {
        return $this->hasMany(
            CursoProgramado::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Sesiones
    |--------------------------------------------------------------------------
    */

    public function sesiones(): HasMany
    {
        return $this->hasMany(
            SesionCurso::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Autorizaciones por curso
    |--------------------------------------------------------------------------
    */

    public function autorizacionesCurso(): HasMany
    {
        return $this->hasMany(
            InstructorCurso::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Historial de certificaciones
    |--------------------------------------------------------------------------
    */

    public function certificaciones(): HasMany
    {
        return $this->hasMany(
            CertificacionInstructor::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Certificación actual
    |--------------------------------------------------------------------------
    */

    public function certificacionActual(): HasOne
    {
        return $this
            ->hasOne(
                CertificacionInstructor::class
            )
            ->where(
                'activo',
                true
            )
            ->latestOfMany(
                'fecha_vencimiento'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Nombre
    |--------------------------------------------------------------------------
    */

    public function getNombreAttribute(): string
    {
        if ($this->persona) {
            return $this->persona->nombre_completo;
        }

        return $this->nombre_externo
            ?: 'Instructor sin nombre';
    }

    /*
    |--------------------------------------------------------------------------
    | Origen
    |--------------------------------------------------------------------------
    */

    public function getOrigenAttribute(): string
    {
        if (!$this->persona) {
            return 'Externo';
        }

        $codigo = $this->persona
            ->tipoPersonal
            ?->codigo;

        return match ($codigo) {
            'AIFA' =>
                'AIFA',

            'GN_AVSEC' =>
                'Guardia Nacional',

            'PRESTADOR' =>
                'Prestador de servicios',

            default =>
                'Otro',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Acceso al portal
    |--------------------------------------------------------------------------
    */

    public function tieneAccesoPortal(): bool
    {
        return $this->user !== null
            && $this->user->activo
            && $this->user->esInstructor();
    }
}