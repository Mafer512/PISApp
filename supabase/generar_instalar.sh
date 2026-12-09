#!/usr/bin/env bash
# Regenera supabase/instalar.sql a partir de migrations/*.sql + seed.sql.
# Uso (desde la raíz del repositorio o desde supabase/): bash supabase/generar_instalar.sh
set -euo pipefail
cd "$(dirname "$0")"
salida=instalar.sql
{
    cat <<'CAB'
-- =====================================================================
-- PISApp — INSTALADOR COMPLETO PARA SUPABASE (generado, no editar a mano)
-- Contiene supabase/migrations/*.sql + supabase/seed.sql en orden.
-- Uso: Supabase → SQL Editor → New query → pegar todo → Run.
-- ⚠️  Antes de ejecutar, cambie la CONTRASEÑA INICIAL del administrador
--     (busque 'CONTRASEÑA INICIAL' al final). Si la deja sin cambiar,
--     la instalación se cancela sin modificar nada.
-- Todo corre en una sola transacción: si algo falla, no queda nada a medias.
-- Para regenerarlo: bash supabase/generar_instalar.sh
-- =====================================================================

begin;

do $$
begin
    if to_regclass('public.cursos') is not null then
        raise exception 'PISApp ya está instalado en este proyecto (existe la tabla public.cursos). Usa un proyecto nuevo de Supabase.';
    end if;
end;
$$;

CAB
    for f in migrations/*.sql seed.sql; do
        printf '\n-- >>>>> %s\n' "$f"
        cat "$f"
        printf '\n'
    done
    cat <<'PIE'

-- Que la API (PostgREST) vea de inmediato las tablas y funciones nuevas.
notify pgrst, 'reload schema';

commit;
PIE
} > "$salida"
echo "Generado $salida ($(wc -l < "$salida") líneas)"
