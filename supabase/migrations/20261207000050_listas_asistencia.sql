-- =====================================================================
-- PISApp · Listas de asistencia (ANEXO E) y folios
-- FolioListaAsistenciaService (vistaPrevia / confirmar) y ListaAsistenciaController
-- =====================================================================

-- Persona::nombre_alfabetico (versión SQL para el snapshot del folio)
create or replace function public._nombre_alfabetico(p_nombres text, p_paterno text, p_materno text) returns text
language sql immutable as $$
    select case
        when coalesce(trim(p_paterno), '') <> '' or coalesce(trim(p_materno), '') <> ''
            then trim(concat_ws(' ', nullif(trim(p_paterno), ''), nullif(trim(p_materno), ''), nullif(trim(p_nombres), '')))
        else trim(coalesce(p_nombres, ''))
    end
$$;

-- Calcula el folio siguiente y el snapshot del curso, sin guardar nada.
-- Devuelve {serie_id, numero, folio, fecha_folio, snapshot}
create or replace function public._preparar_lista(p_cp_id bigint, p_numero integer)
returns jsonb language plpgsql stable security definer set search_path = public as $$
declare
    v_cp public.cursos_programados%rowtype;
    v_grupo public.grupos%rowtype;
    v_curso public.cursos%rowtype;
    v_mod public.modalidades_capacitacion%rowtype;
    v_serie public.serie_folios%rowtype;
    v_pfc public.plan_formacion_cursos%rowtype;
    v_anio integer;
    v_numero integer;
    v_folio text;
    v_participantes jsonb;
begin
    select * into v_cp from public.cursos_programados where id = p_cp_id;
    if v_cp.id is null then
        raise exception using errcode = 'P0002', message = 'El curso programado no existe.';
    end if;
    select * into v_grupo from public.grupos where id = v_cp.grupo_id;
    if v_grupo.id is null then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array('El curso programado no pertenece a un grupo válido.')));
    end if;
    select * into v_curso from public.cursos where id = v_cp.curso_id;
    if v_curso.id is null then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array('El curso programado no tiene un curso válido asignado.')));
    end if;
    select * into v_mod from public.modalidades_capacitacion where id = v_grupo.modalidad_capacitacion_id;
    if v_mod.id is null then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array('El grupo no tiene una modalidad de capacitación.')));
    end if;
    if v_cp.fecha_inicio is null then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array('El curso programado no tiene fecha de inicio.')));
    end if;
    if v_cp.instructor_id is null then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array(
            'Debe asignarse un instructor antes de generar la lista de asistencia.')));
    end if;

    v_anio := extract(year from v_cp.fecha_inicio)::integer;
    select * into v_serie from public.serie_folios
    where modalidad_capacitacion_id = v_mod.id and anio = v_anio and activo
    order by id limit 1;
    if v_serie.id is null then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array(
            'No existe una serie de folios activa para la modalidad seleccionada en el año ' || v_anio || '.')));
    end if;

    if p_numero is not null then
        if p_numero < 1 then
            perform public._validar(jsonb_build_object('numero', jsonb_build_array('El número manual debe ser mayor a cero.')));
        end if;
        v_numero := p_numero;
    else
        v_numero := v_serie.ultimo_numero + 1;
    end if;
    if exists (select 1 from public.folio_lista_asistencias where serie_folio_id = v_serie.id and numero = v_numero) then
        perform public._validar(jsonb_build_object('numero', jsonb_build_array(
            'El número de folio ' || v_numero || ' ya se encuentra utilizado.')));
    end if;
    v_folio := v_serie.prefijo || '/' || v_numero || '/' || v_serie.sigla || '/'
        || to_char(v_cp.fecha_inicio, 'DDMMYYYY') || '/' || v_serie.sufijo;
    if exists (select 1 from public.folio_lista_asistencias where folio = v_folio) then
        perform public._validar(jsonb_build_object('folio', jsonb_build_array('El folio ' || v_folio || ' ya existe.')));
    end if;

    select * into v_pfc from public.plan_formacion_cursos
    where plan_formacion_id = v_grupo.plan_formacion_id and curso_id = v_cp.curso_id
    order by id limit 1;

    -- Inscripciones vigentes de participantes activos del grupo, en orden alfabético
    select coalesce(jsonb_agg(x.dato order by x.clave, x.inscripcion_id), '[]'::jsonb)
    into v_participantes
    from (
        select
            i.id as inscripcion_id,
            public.normalizar(public._nombre_alfabetico(p.nombres, p.apellido_paterno, p.apellido_materno)) as clave,
            jsonb_build_object(
                'inscripcion_id', i.id,
                'persona_id', p.id,
                'matricula_gn', p.matricula_gn,
                'numero_empleado', p.numero_empleado,
                'nombre', public._nombre_alfabetico(p.nombres, p.apellido_paterno, p.apellido_materno),
                'curp', p.curp,
                'perfil', coalesce(pf.nombre, pg.nombre),
                'organizacion', o.nombre
            ) as dato
        from public.inscripciones i
        join public.personas p on p.id = i.persona_id
        left join public.vista_adscripcion_actual a on a.persona_id = p.id
        left join public.perfiles pf on pf.id = a.perfil_id
        left join public.organizaciones o on o.id = a.organizacion_id
        left join public.perfiles pg on pg.id = v_grupo.perfil_grupo_id
        where i.curso_programado_id = v_cp.id
          and i.estado = 'inscrito'
          and exists (
              select 1 from public.participantes_grupo x
              where x.grupo_id = v_grupo.id and x.persona_id = i.persona_id and x.estado = 'activo')
    ) x;

    return jsonb_build_object(
        'serie_id', v_serie.id,
        'numero', v_numero,
        'folio', v_folio,
        'fecha_folio', v_cp.fecha_inicio,
        'snapshot', jsonb_build_object(
            'grupo', jsonb_build_object(
                'id', v_grupo.id,
                'codigo', v_grupo.codigo,
                'lugar', coalesce(nullif(v_cp.lugar, ''), v_grupo.lugar),
                'perfil', (select nombre from public.perfiles where id = v_grupo.perfil_grupo_id)),
            'curso', jsonb_build_object(
                'id', v_curso.id,
                'nombre', v_curso.nombre,
                'fecha_inicio', v_cp.fecha_inicio,
                'fecha_fin', v_cp.fecha_fin,
                'duracion_horas', coalesce(v_pfc.duracion_horas, v_curso.duracion_horas),
                'duracion_dias', coalesce(v_pfc.duracion_dias_habiles, v_curso.duracion_dias),
                'duracion_minutos', public._duracion_minutos(v_grupo.modalidad_capacitacion_id, v_cp.curso_id)),
            'modalidad', jsonb_build_object(
                'id', v_mod.id,
                'codigo', v_mod.codigo,
                'nombre', v_mod.nombre,
                'sigla_folio', v_serie.sigla),
            'instructor', jsonb_build_object(
                'id', v_cp.instructor_id,
                'nombre', public.nombre_instructor(v_cp.instructor_id)),
            'participantes', v_participantes));
end;
$$;

-- Vista previa (FolioListaAsistenciaService::vistaPrevia): si el folio ya se confirmó,
-- devuelve el snapshot guardado; si no, una propuesta que todavía no consume el número.
create or replace function public.lista_asistencia(p_cp_id bigint) returns jsonb
language plpgsql stable security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_reg public.folio_lista_asistencias%rowtype;
    v_grupo_id bigint;
begin
    select grupo_id into v_grupo_id from public.cursos_programados where id = p_cp_id;
    select * into v_reg from public.folio_lista_asistencias where curso_programado_id = p_cp_id;
    if v_reg.id is not null then
        return jsonb_build_object(
            'ya_confirmado', true,
            'numero', v_reg.numero,
            'folio', v_reg.folio,
            'fecha_folio', v_reg.fecha_folio,
            'es_manual', v_reg.es_manual,
            'confirmado_at', v_reg.confirmado_at,
            'snapshot', coalesce(v_reg.datos_snapshot, '{}'::jsonb),
            'curso_programado_id', p_cp_id,
            'grupo_id', v_grupo_id);
    end if;
    return public._preparar_lista(p_cp_id, null) - 'serie_id' || jsonb_build_object(
        'ya_confirmado', false,
        'es_manual', false,
        'curso_programado_id', p_cp_id,
        'grupo_id', v_grupo_id);
end;
$$;

-- Confirmación definitiva del folio (FolioListaAsistenciaService::confirmar)
create or replace function public.confirmar_folio_lista(p_cp_id bigint) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_existente public.folio_lista_asistencias%rowtype;
    v_prep jsonb;
begin
    perform 1 from public.cursos_programados where id = p_cp_id for update;
    if not found then
        raise exception using errcode = 'P0002', message = 'El curso programado no existe.';
    end if;
    select * into v_existente from public.folio_lista_asistencias where curso_programado_id = p_cp_id for update;
    if v_existente.id is not null then
        return jsonb_build_object('folio', v_existente.folio, 'numero', v_existente.numero);
    end if;

    -- Bloquea la serie para que dos confirmaciones simultáneas no tomen el mismo número
    perform 1
    from public.serie_folios s
    join public.grupos g on g.modalidad_capacitacion_id = s.modalidad_capacitacion_id
    join public.cursos_programados cp on cp.grupo_id = g.id
    where cp.id = p_cp_id and s.anio = extract(year from cp.fecha_inicio) and s.activo
    for update of s;

    v_prep := public._preparar_lista(p_cp_id, null);
    insert into public.folio_lista_asistencias (
        serie_folio_id, curso_programado_id, numero, folio, fecha_folio, es_manual, estado, confirmado_at, datos_snapshot)
    values (
        (v_prep ->> 'serie_id')::bigint, p_cp_id, (v_prep ->> 'numero')::integer, v_prep ->> 'folio',
        (v_prep ->> 'fecha_folio')::date, false, 'confirmado', now(), v_prep -> 'snapshot');
    update public.serie_folios
    set ultimo_numero = greatest(ultimo_numero, (v_prep ->> 'numero')::integer)
    where id = (v_prep ->> 'serie_id')::bigint;
    return jsonb_build_object('folio', v_prep ->> 'folio', 'numero', (v_prep ->> 'numero')::integer);
end;
$$;
