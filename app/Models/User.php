<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'rol',
    'activo',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Conversiones de atributos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /**
     * Instructor asociado con esta cuenta.
     */
    public function instructor(): HasOne
    {
        return $this->hasOne(Instructor::class, 'user_id');
    }

    /**
     * Determina si el usuario es administrador.
     *
     * Se reconocen los dos valores utilizados
     * en PISApp: admin y administrador.
     */
    public function esAdministrador(): bool
    {
        return in_array(
            $this->rol,
            ['admin', 'administrador'],
            true
        );
    }

    /**
     * Determina si el usuario es instructor.
     */
    public function esInstructor(): bool
    {
        return $this->rol === 'instructor';
    }

    /**
     * Verifica si la cuenta puede acceder al sistema.
     *
     * Los administradores deben estar activos.
     * Los instructores, además, deben tener
     * un instructor activo asociado.
     */
    public function puedeAcceder(): bool
    {
        if (!$this->activo) {
            return false;
        }

        if ($this->esAdministrador()) {
            return true;
        }

        if ($this->esInstructor()) {
            $instructor = $this->instructor;

            return $instructor !== null
                && (bool) $instructor->activo;
        }

        return false;
    }
}
