<?php

namespace App\Database;

use Illuminate\Database\PostgresConnection;

/**
 * Conexión PostgreSQL de PISApp: igual a la de Laravel, pero con búsquedas
 * LIKE insensibles a mayúsculas (ver PostgresGrammarBusquedaInsensible).
 */
class PostgresConnectionPisapp extends PostgresConnection
{
    protected function getDefaultQueryGrammar()
    {
        return new PostgresGrammarBusquedaInsensible($this);
    }
}
