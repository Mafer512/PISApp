<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Alta del administrador inicial
|--------------------------------------------------------------------------
|
| La entrega no incluye usuarios. Este comando crea (o, con --actualizar,
| restablece) una cuenta de administrador. Es idempotente: si el correo
| ya existe y no se pasa --actualizar, no modifica nada.
|
| Sin argumentos toma ADMIN_EMAIL, ADMIN_PASSWORD y ADMIN_NAME del entorno.
|
*/

Artisan::command(
    'pisapp:admin {email?} {--password=} {--name=Administrador} {--actualizar}',
    function () {
        $email = $this->argument('email') ?: env('ADMIN_EMAIL');
        $password = $this->option('password') ?: env('ADMIN_PASSWORD');
        $name = env('ADMIN_NAME') ?: $this->option('name');

        if (!$email || !$password) {
            $this->warn('Sin ADMIN_EMAIL / ADMIN_PASSWORD: no se crea administrador.');

            return 0;
        }

        if (mb_strlen($password) < 8) {
            $this->error('La contraseña del administrador debe tener al menos 8 caracteres.');

            return 1;
        }

        $usuario = User::where('email', $email)->first();

        if ($usuario && !$this->option('actualizar')) {
            $this->info("El administrador {$email} ya existe; no se modificó.");

            return 0;
        }

        $usuario ??= new User(['email' => $email]);
        $usuario->fill([
            'name' => $name,
            'password' => $password,
            'rol' => 'administrador',
            'activo' => true,
        ])->save();

        $this->info("Administrador {$email} listo.");

        return 0;
    }
)->purpose('Crear o restablecer el administrador inicial de PISApp');

/*
|--------------------------------------------------------------------------
| Catálogos iniciales solo en una base nueva
|--------------------------------------------------------------------------
|
| Ejecuta DatabaseSeeder únicamente si los catálogos están vacíos, para
| no sobrescribir ajustes hechos después desde la aplicación. Pensado para
| el arranque del contenedor.
|
*/

Artisan::command('pisapp:catalogos-iniciales', function () {
    if (\Illuminate\Support\Facades\DB::table('tipos_organizacion')->exists()) {
        $this->info('Los catálogos ya existen; no se modificaron.');

        return 0;
    }

    $this->call('db:seed', ['--force' => true]);

    return 0;
})->purpose('Cargar los catálogos iniciales solo si la base está vacía');

/*
|--------------------------------------------------------------------------
| Acceso de un instructor al Portal del Instructor
|--------------------------------------------------------------------------
|
| Crea la cuenta (rol instructor) y la vincula con el registro de
| instructores. La interfaz administrativa no ofrece esta alta.
|
*/

Artisan::command(
    'pisapp:instructor-acceso {instructor_id} {email} {--password=}',
    function () {
        $instructor = \App\Models\Instructor::find((int) $this->argument('instructor_id'));

        if (!$instructor) {
            $this->error('No existe el instructor indicado.');

            return 1;
        }

        if ($instructor->user_id) {
            $this->error('El instructor ya tiene una cuenta de acceso vinculada.');

            return 1;
        }

        $email = (string) $this->argument('email');
        $password = (string) $this->option('password');

        if (mb_strlen($password) < 8) {
            $this->error('Indica --password con al menos 8 caracteres.');

            return 1;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Ese correo ya pertenece a otra cuenta.');

            return 1;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($instructor, $email, $password) {
            $usuario = User::create([
                'name' => $instructor->persona
                    ? trim($instructor->persona->nombres . ' ' . $instructor->persona->apellido_paterno)
                    : ($instructor->nombre_externo ?: 'Instructor'),
                'email' => $email,
                'password' => $password,
                'rol' => 'instructor',
                'activo' => true,
            ]);

            $instructor->forceFill(['user_id' => $usuario->id])->save();
        });

        $this->info("Acceso al portal creado para {$email}.");

        return 0;
    }
)->purpose('Crear la cuenta del Portal del Instructor para un instructor existente');
