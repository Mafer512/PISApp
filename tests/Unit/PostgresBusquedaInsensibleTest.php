<?php

use App\Database\PostgresConnectionPisapp;

/*
 * En PostgreSQL (Supabase) las búsquedas LIKE deben comportarse como en
 * MySQL: sin distinguir mayúsculas. Solo se compila el SQL; no se conecta.
 */
function conexionPostgresSinRed(): PostgresConnectionPisapp
{
    return new PostgresConnectionPisapp(fn () => null, 'pisapp', '', ['driver' => 'pgsql']);
}

test('where like se traduce a ilike en PostgreSQL', function () {
    $sql = conexionPostgresSinRed()->table('personas')
        ->where('nombres', 'like', '%garcia%')
        ->orWhere('curp', 'not like', 'X%')
        ->toSql();

    expect($sql)->toContain('"nombres"::text ilike ?')
        ->and($sql)->toContain('"curp"::text not ilike ?');
});

test('whereLike sensible a mayúsculas conserva like', function () {
    $sql = conexionPostgresSinRed()->table('personas')
        ->whereLike('nombres', 'Ana%', caseSensitive: true)
        ->toSql();

    expect($sql)->toContain('"nombres"::text like ?')
        ->and($sql)->not->toContain('ilike');
});
