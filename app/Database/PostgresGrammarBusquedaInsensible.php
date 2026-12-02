<?php

namespace App\Database;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/**
 * PISApp se escribió para MySQL, donde LIKE no distingue mayúsculas y
 * minúsculas. En PostgreSQL (Supabase) LIKE sí las distingue, de modo que
 * los buscadores dejarían de encontrar "garcía" al buscar "GARCIA".
 *
 * Esta gramática traduce where(..., 'like', ...) a ILIKE para conservar el
 * comportamiento original sin modificar cada consulta. whereLike() con
 * caseSensitive: true sigue usando LIKE.
 */
class PostgresGrammarBusquedaInsensible extends PostgresGrammar
{
    protected function whereBasic(Builder $query, $where)
    {
        $operador = strtolower(trim((string) $where['operator']));

        if ($operador === 'like') {
            $where['operator'] = 'ilike';
        } elseif ($operador === 'not like') {
            $where['operator'] = 'not ilike';
        }

        return parent::whereBasic($query, $where);
    }

    protected function whereLike(Builder $query, $where)
    {
        $where['operator'] = ($where['not'] ? 'not ' : '')
            . ($where['caseSensitive'] ? 'like' : 'ilike');

        // Se omite la traducción de whereBasic() para respetar caseSensitive.
        return parent::whereBasic($query, $where);
    }
}
