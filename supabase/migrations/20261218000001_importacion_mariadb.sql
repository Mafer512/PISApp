-- =====================================================================
-- PISApp · Columnas de la base original (MariaDB) que la versión web no
-- usaba, para importar el respaldo sin perder información.
-- Se puede volver a ejecutar sin dañar nada.
-- =====================================================================
alter table public.autorizaciones_aeroportuarias_instructor
    add column if not exists fecha_emision date,
    add column if not exists archivo_documento varchar(255);
