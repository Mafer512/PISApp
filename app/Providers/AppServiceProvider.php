<?php

namespace App\Providers;

use App\Database\PostgresConnectionPisapp;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PostgreSQL (Supabase): búsquedas LIKE insensibles a mayúsculas,
        // como en MySQL, para el que se escribió la aplicación.
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new PostgresConnectionPisapp($connection, $database, $prefix, $config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Detrás del proxy HTTPS del hosting, generar siempre URLs https.
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }
    }
}
