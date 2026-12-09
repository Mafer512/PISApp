-- =====================================================================
-- Seguridad: Row Level Security, privilegios y almacenamiento.
-- Equivalente al middleware rol:administrador y a las verificaciones del
-- Portal del Instructor.
--
-- Regla general:
--   * Administrador activo: lee todo.
--   * Instructor activo: lee únicamente sus cursos programados, los grupos
--     de esos cursos, sus participantes, inscripciones y resultados, y su
--     propio expediente de instructor.
--   * Escritura directa (solo administrador): catálogos y expedientes.
--   * Grupos, inscripciones, horarios, asignaciones, folios, resultados,
--     constancias, consecutivos y usuarios: SOLO mediante las funciones
--     del servidor, que validan las reglas de negocio.
-- Este archivo debe ejecutarse al final (cubre tablas y funciones previas).
-- =====================================================================

-- RLS en todas las tablas de negocio
do $$
declare
    t record;
begin
    for t in select tablename from pg_tables where schemaname = 'public' loop
        execute format('alter table public.%I enable row level security', t.tablename);
    end loop;
end;
$$;

-- Sin acceso anónimo. Lectura para usuarios autenticados (filtrada por RLS).
revoke all on all tables in schema public from anon, authenticated;
revoke all on all sequences in schema public from anon, authenticated;
grant select on all tables in schema public to authenticated;
grant usage, select on all sequences in schema public to authenticated;

-- ---------------------------------------------------------------------
-- Catálogos: lectura para cualquier usuario activo; escritura administrador
-- ---------------------------------------------------------------------
do $$
declare
    t text;
begin
    foreach t in array array[
        'tipos_organizacion', 'organizaciones', 'areas', 'escolaridades', 'tipos_personal',
        'clasificaciones_personal', 'perfiles', 'tipos_curso', 'formatos_constancia', 'cursos',
        'modalidades_capacitacion', 'planes_formacion', 'plan_formacion_cursos',
        'modalidades_imparticion', 'niveles_avsec', 'curso_nivel_avsec', 'dias_inhabiles',
        'tipos_documento', 'plantillas_lista_asistencia', 'serie_folios', 'duraciones_capacitacion'
    ] loop
        execute format(
            'create policy %I on public.%I for select to authenticated using ((select public.current_user_id()) is not null)',
            t || '_lectura', t);
        if t <> 'serie_folios' then
            execute format('grant insert, update, delete on public.%I to authenticated', t);
            execute format(
                'create policy %I on public.%I for all to authenticated using ((select public.is_admin())) with check ((select public.is_admin()))',
                t || '_admin', t);
        end if;
    end loop;
end;
$$;

-- ---------------------------------------------------------------------
-- Expedientes: administrador lee y escribe; instructor lee lo propio
-- ---------------------------------------------------------------------
grant insert, update, delete on
    public.personas, public.adscripciones_personal, public.instructores, public.instructor_curso,
    public.certificaciones_instructor, public.autorizaciones_aeroportuarias_instructor,
    public.habilitaciones_instructor, public.capacitaciones_historicas, public.referencias_constancias,
    public.carpetas_constancias_persona, public.documentos
to authenticated;

create policy personas_admin on public.personas for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy personas_instructor on public.personas for select to authenticated
    using (public.instructor_ve_persona(id));

create policy adscripciones_admin on public.adscripciones_personal for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy adscripciones_instructor on public.adscripciones_personal for select to authenticated
    using (public.instructor_ve_persona(persona_id));

create policy instructores_admin on public.instructores for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy instructores_propio on public.instructores for select to authenticated
    using (id = (select public.current_instructor_id()));

create policy instructor_curso_admin on public.instructor_curso for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy instructor_curso_propio on public.instructor_curso for select to authenticated
    using (instructor_id = (select public.current_instructor_id()));

create policy certificaciones_admin on public.certificaciones_instructor for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy certificaciones_propias on public.certificaciones_instructor for select to authenticated
    using (instructor_id = (select public.current_instructor_id()));

create policy autorizaciones_admin on public.autorizaciones_aeroportuarias_instructor for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy autorizaciones_propias on public.autorizaciones_aeroportuarias_instructor for select to authenticated
    using (instructor_id = (select public.current_instructor_id()));

create policy habilitaciones_admin on public.habilitaciones_instructor for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy habilitaciones_propias on public.habilitaciones_instructor for select to authenticated
    using (instructor_id = (select public.current_instructor_id()));

create policy historicas_admin on public.capacitaciones_historicas for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy referencias_admin on public.referencias_constancias for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy carpetas_admin on public.carpetas_constancias_persona for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));
create policy documentos_admin on public.documentos for all to authenticated
    using ((select public.is_admin())) with check ((select public.is_admin()));

-- ---------------------------------------------------------------------
-- Operación de grupos: lectura (administrador / instructor asignado);
-- escritura solo por funciones del servidor
-- ---------------------------------------------------------------------
create policy grupos_lectura on public.grupos for select to authenticated
    using ((select public.is_admin()) or public.instructor_ve_grupo(id));

create policy cursos_programados_lectura on public.cursos_programados for select to authenticated
    using ((select public.is_admin()) or instructor_id = (select public.current_instructor_id()));

create policy sesiones_lectura on public.sesiones_curso for select to authenticated
    using ((select public.is_admin()) or public.instructor_ve_curso_programado(curso_programado_id));

create policy participantes_lectura on public.participantes_grupo for select to authenticated
    using ((select public.is_admin()) or public.instructor_ve_grupo(grupo_id));

create policy inscripciones_lectura on public.inscripciones for select to authenticated
    using ((select public.is_admin()) or public.instructor_ve_curso_programado(curso_programado_id));

create policy resultados_lectura on public.resultados_capacitacion for select to authenticated
    using ((select public.is_admin()) or public.instructor_ve_inscripcion(inscripcion_id));

create policy constancias_lectura on public.constancias for select to authenticated
    using ((select public.is_admin()));

create policy folios_lectura on public.folio_lista_asistencias for select to authenticated
    using ((select public.is_admin()) or public.instructor_ve_curso_programado(curso_programado_id));

create policy consecutivos_lectura on public.consecutivos_grupo for select to authenticated
    using ((select public.is_admin()));

-- Usuarios: el administrador ve todas las cuentas; cada quien la suya
create policy users_lectura on public.users for select to authenticated
    using ((select public.is_admin()) or auth_id = auth.uid());

-- ---------------------------------------------------------------------
-- Funciones: solo usuarios autenticados. Las internas (prefijo _), incluidas
-- las que administran cuentas de Supabase Auth (_auth_*), nunca se exponen
-- por RPC: solo las invocan otras funciones security definer, que ya
-- comprobaron el rol del usuario.
-- ---------------------------------------------------------------------
revoke execute on all functions in schema public from public, anon;
grant execute on all functions in schema public to authenticated;

do $$
declare
    f record;
begin
    for f in
        select p.oid::regprocedure as firma
        from pg_proc p join pg_namespace n on n.oid = p.pronamespace
        where n.nspname = 'public' and p.proname like '\_%'
    loop
        execute format('revoke execute on function %s from authenticated', f.firma);
    end loop;
end;
$$;

-- Excepción: función de solo lectura usada por persona_cursos_requeridos (security invoker)
grant execute on function public._estado_vigencia(date) to authenticated;

-- ---------------------------------------------------------------------
-- Supabase Storage: bucket privado para constancias de certificación de
-- instructores y copias de listas (equivalente al disco privado de Laravel)
-- ---------------------------------------------------------------------
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values ('archivos', 'archivos', false, 10485760,
        array['application/pdf', 'image/jpeg', 'image/png', 'image/webp',
              'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
              'application/vnd.ms-excel', 'text/csv'])
on conflict (id) do update
    set public = false,
        file_size_limit = excluded.file_size_limit,
        allowed_mime_types = excluded.allowed_mime_types;

create policy archivos_admin_lectura on storage.objects for select to authenticated
    using (bucket_id = 'archivos' and (select public.is_admin()));
create policy archivos_admin_alta on storage.objects for insert to authenticated
    with check (bucket_id = 'archivos' and (select public.is_admin()));
create policy archivos_admin_cambio on storage.objects for update to authenticated
    using (bucket_id = 'archivos' and (select public.is_admin()));
create policy archivos_admin_baja on storage.objects for delete to authenticated
    using (bucket_id = 'archivos' and (select public.is_admin()));
