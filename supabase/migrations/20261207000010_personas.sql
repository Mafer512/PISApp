-- =====================================================================
-- Personal — equivalente a PersonaController, StorePersonaRequest,
-- UpdatePersonaRequest y CapacitacionService::cursosRequeridos.
-- =====================================================================

-- Errores de validación por campo (equivalente a ValidationException::withMessages):
-- el detalle viaja como JSON {"campo": ["mensaje"]} y la app lo muestra junto a cada campo.
create or replace function public._validar(p_errores jsonb) returns void
language plpgsql as $$
begin
    if p_errores is not null and p_errores <> '{}'::jsonb then
        raise exception using errcode = 'P0001',
            message = 'Revisa la información del formulario.',
            detail = p_errores::text;
    end if;
end;
$$;

create or replace function public._agregar_error(p_errores jsonb, p_campo text, p_mensaje text) returns jsonb
language sql immutable as $$
    select coalesce(p_errores, '{}'::jsonb)
        || jsonb_build_object(p_campo, coalesce(p_errores -> p_campo, '[]'::jsonb) || to_jsonb(p_mensaje))
$$;

-- Texto o null (trim + nullable)
create or replace function public._texto(p jsonb, p_campo text) returns text
language sql immutable as $$
    select nullif(trim(coalesce(p ->> p_campo, '')), '')
$$;

-- Entero o null
create or replace function public._entero(p jsonb, p_campo text) returns bigint
language sql immutable as $$
    select case when trim(coalesce(p ->> p_campo, '')) ~ '^-?[0-9]{1,18}$' then trim(p ->> p_campo)::bigint end
$$;

-- Booleano tolerante ('1', 'true', 'on', true)
create or replace function public._booleano(p jsonb, p_campo text, p_defecto boolean default false) returns boolean
language sql immutable as $$
    select case
        when p ? p_campo is false or p -> p_campo = 'null'::jsonb then p_defecto
        when lower(trim(p ->> p_campo)) in ('1', 'true', 'on', 'si', 'sí') then true
        else false
    end
$$;

-- ---------------------------------------------------------------------
-- Adscripción actual (Persona::adscripcionActual: es_actual, la más reciente)
-- ---------------------------------------------------------------------
create or replace view public.vista_adscripcion_actual
with (security_invoker = true) as
select distinct on (a.persona_id)
    a.id, a.persona_id, a.organizacion_id, a.area_id, a.perfil_id, a.puesto, a.fecha_inicio, a.fecha_fin
from public.adscripciones_personal a
where a.es_actual
order by a.persona_id, a.id desc;

-- Listado y búsqueda de personal (PersonaController@index)
create or replace view public.vista_personas
with (security_invoker = true) as
select
    p.id,
    p.nombres,
    p.apellido_paterno,
    p.apellido_materno,
    p.curp,
    p.numero_empleado,
    p.matricula_gn,
    p.activo,
    p.tipo_personal_id,
    tp.codigo as tipo_codigo,
    tp.nombre as tipo_nombre,
    p.clasificacion_personal_id,
    p.escolaridad_id,
    e.nombre as escolaridad_nombre,
    e.nivel_orden as escolaridad_nivel,
    aa.organizacion_id,
    o.nombre as organizacion_nombre,
    aa.area_id,
    ar.nombre as area_nombre,
    aa.perfil_id,
    pf.nombre as perfil_nombre,
    aa.puesto,
    public.normalizar(concat_ws(' ',
        p.nombres, p.apellido_paterno, p.apellido_materno,
        p.curp, p.numero_empleado, p.matricula_gn)) as texto_busqueda
from public.personas p
left join public.tipos_personal tp on tp.id = p.tipo_personal_id
left join public.escolaridades e on e.id = p.escolaridad_id
left join public.vista_adscripcion_actual aa on aa.persona_id = p.id
left join public.organizaciones o on o.id = aa.organizacion_id
left join public.areas ar on ar.id = aa.area_id
left join public.perfiles pf on pf.id = aa.perfil_id;

-- ---------------------------------------------------------------------
-- Alta y edición de personas (store / update + validación del FormRequest)
-- ---------------------------------------------------------------------
create or replace function public.guardar_persona(p_id bigint, p_datos jsonb) returns bigint
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_err jsonb := '{}'::jsonb;
    v_tipo public.tipos_personal%rowtype;
    v_persona public.personas%rowtype;
    v_actual public.vista_adscripcion_actual%rowtype;
    v_tipo_id bigint := public._entero(p_datos, 'tipo_personal_id');
    v_clasificacion_id bigint := public._entero(p_datos, 'clasificacion_personal_id');
    v_escolaridad_id bigint := public._entero(p_datos, 'escolaridad_id');
    v_organizacion_id bigint := public._entero(p_datos, 'organizacion_id');
    v_area_id bigint := public._entero(p_datos, 'area_id');
    v_perfil_id bigint := public._entero(p_datos, 'perfil_id');
    v_nombres text := coalesce(public._texto(p_datos, 'nombres'), '');
    v_paterno text := coalesce(public._texto(p_datos, 'apellido_paterno'), '');
    v_materno text := public._texto(p_datos, 'apellido_materno');
    v_curp text := upper(public._texto(p_datos, 'curp'));
    v_empleado text := public._texto(p_datos, 'numero_empleado');
    v_matricula text := public._texto(p_datos, 'matricula_gn');
    v_puesto text := public._texto(p_datos, 'puesto');
    v_activo boolean;
    v_continuar boolean := public._booleano(p_datos, 'continuar_duplicado');
    v_dup_id bigint;
    v_dup_nombre text;
    v_id bigint;
begin
    if p_id is not null then
        select * into v_persona from public.personas where id = p_id for update;
        if not found then
            raise exception using errcode = 'P0002', message = 'La persona solicitada no existe.';
        end if;
    end if;

    select * into v_tipo from public.tipos_personal where id = v_tipo_id;

    -- prepareForValidation: sin número de empleado / matrícula si el tipo no los requiere
    if v_tipo.id is not null and not v_tipo.requiere_numero_empleado then v_empleado := null; end if;
    if v_tipo.id is not null and not v_tipo.requiere_matricula then v_matricula := null; end if;

    if v_tipo_id is null then
        v_err := public._agregar_error(v_err, 'tipo_personal_id', 'Este campo es obligatorio.');
    elsif v_tipo.id is null then
        v_err := public._agregar_error(v_err, 'tipo_personal_id', 'El tipo de personal seleccionado no es válido.');
    end if;
    if v_clasificacion_id is null then
        v_err := public._agregar_error(v_err, 'clasificacion_personal_id', 'Este campo es obligatorio.');
    elsif not exists (select 1 from public.clasificaciones_personal where id = v_clasificacion_id) then
        v_err := public._agregar_error(v_err, 'clasificacion_personal_id', 'La clasificación seleccionada no es válida.');
    end if;
    if v_escolaridad_id is null then
        v_err := public._agregar_error(v_err, 'escolaridad_id', 'Este campo es obligatorio.');
    elsif not exists (select 1 from public.escolaridades where id = v_escolaridad_id) then
        v_err := public._agregar_error(v_err, 'escolaridad_id', 'La escolaridad seleccionada no es válida.');
    end if;
    if v_organizacion_id is null then
        v_err := public._agregar_error(v_err, 'organizacion_id', 'Este campo es obligatorio.');
    elsif not exists (select 1 from public.organizaciones where id = v_organizacion_id) then
        v_err := public._agregar_error(v_err, 'organizacion_id', 'La organización seleccionada no es válida.');
    end if;
    if v_area_id is not null and not exists (select 1 from public.areas where id = v_area_id) then
        v_err := public._agregar_error(v_err, 'area_id', 'El área seleccionada no es válida.');
    end if;
    if v_perfil_id is null then
        v_err := public._agregar_error(v_err, 'perfil_id', 'Este campo es obligatorio.');
    elsif not exists (select 1 from public.perfiles where id = v_perfil_id) then
        v_err := public._agregar_error(v_err, 'perfil_id', 'El perfil seleccionado no es válido.');
    end if;

    if v_nombres = '' then
        v_err := public._agregar_error(v_err, 'nombres', 'Este campo es obligatorio.');
    elsif char_length(v_nombres) > 150 then
        v_err := public._agregar_error(v_err, 'nombres', 'El nombre no puede superar 150 caracteres.');
    end if;
    if v_paterno = '' then
        v_err := public._agregar_error(v_err, 'apellido_paterno', 'Este campo es obligatorio.');
    elsif char_length(v_paterno) > 100 then
        v_err := public._agregar_error(v_err, 'apellido_paterno', 'El apellido paterno no puede superar 100 caracteres.');
    end if;
    if v_materno is not null and char_length(v_materno) > 100 then
        v_err := public._agregar_error(v_err, 'apellido_materno', 'El apellido materno no puede superar 100 caracteres.');
    end if;

    if v_curp is null then
        if coalesce(v_tipo.requiere_curp, false) then
            v_err := public._agregar_error(v_err, 'curp', 'Este campo es obligatorio.');
        end if;
    elsif char_length(v_curp) <> 18 then
        v_err := public._agregar_error(v_err, 'curp', 'La CURP debe contener exactamente 18 caracteres.');
    elsif exists (select 1 from public.personas where curp = v_curp and id is distinct from p_id) then
        v_err := public._agregar_error(v_err, 'curp',
            case when p_id is null then 'Ya existe una persona registrada con esta CURP.'
                 else 'Ya existe otra persona registrada con esta CURP.' end);
    end if;

    if v_empleado is null then
        if coalesce(v_tipo.requiere_numero_empleado, false) then
            v_err := public._agregar_error(v_err, 'numero_empleado', 'Este campo es obligatorio.');
        end if;
    elsif char_length(v_empleado) > 50 then
        v_err := public._agregar_error(v_err, 'numero_empleado', 'El número de empleado no puede superar 50 caracteres.');
    elsif exists (select 1 from public.personas where numero_empleado = v_empleado and id is distinct from p_id) then
        v_err := public._agregar_error(v_err, 'numero_empleado',
            case when p_id is null then 'Este número de empleado ya está registrado.'
                 else 'Este número de empleado ya está registrado por otra persona.' end);
    end if;

    if v_matricula is null then
        if coalesce(v_tipo.requiere_matricula, false) then
            v_err := public._agregar_error(v_err, 'matricula_gn', 'Este campo es obligatorio.');
        end if;
    elsif char_length(v_matricula) > 50 then
        v_err := public._agregar_error(v_err, 'matricula_gn', 'La matrícula no puede superar 50 caracteres.');
    elsif exists (select 1 from public.personas where matricula_gn = v_matricula and id is distinct from p_id) then
        v_err := public._agregar_error(v_err, 'matricula_gn',
            case when p_id is null then 'Esta matrícula ya está registrada.'
                 else 'Esta matrícula ya está registrada por otra persona.' end);
    end if;

    if v_puesto is not null and char_length(v_puesto) > 150 then
        v_err := public._agregar_error(v_err, 'puesto', 'El puesto no puede superar 150 caracteres.');
    end if;

    perform public._validar(v_err);

    -- validarAreaOrganizacion
    if v_area_id is not null and not exists (
        select 1 from public.areas where id = v_area_id and organizacion_id = v_organizacion_id
    ) then
        perform public._validar(jsonb_build_object('area_id',
            jsonb_build_array('El área seleccionada no pertenece a la organización indicada.')));
    end if;

    -- validarPosibleDuplicado (solo sin CURP y sin confirmación explícita)
    if v_curp is null and not v_continuar then
        select p.id, trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno))
        into v_dup_id, v_dup_nombre
        from public.personas p
        where p.nombres = v_nombres
          and p.apellido_paterno = v_paterno
          and (case when v_materno is not null then p.apellido_materno = v_materno else p.apellido_materno is null end)
          and exists (
              select 1 from public.adscripciones_personal a
              where a.persona_id = p.id and a.organizacion_id = v_organizacion_id and a.es_actual
          )
          and p.id is distinct from p_id
        order by p.id
        limit 1;

        if v_dup_id is not null then
            perform public._validar(jsonb_build_object('posible_duplicado', jsonb_build_array(
                'Posible registro duplicado. Se encontró a "' || v_dup_nombre
                || '" en la misma organización. Revisa el registro existente o confirma que se trata de otra persona.')));
        end if;
    end if;

    if p_id is null then
        insert into public.personas (
            tipo_personal_id, clasificacion_personal_id, escolaridad_id, nombres, apellido_paterno,
            apellido_materno, curp, numero_empleado, matricula_gn, activo
        ) values (
            v_tipo_id, v_clasificacion_id, v_escolaridad_id, v_nombres, v_paterno,
            v_materno, v_curp, v_empleado, v_matricula, true
        ) returning id into v_id;

        insert into public.adscripciones_personal (persona_id, organizacion_id, area_id, perfil_id, puesto, fecha_inicio, es_actual)
        values (v_id, v_organizacion_id, v_area_id, v_perfil_id, v_puesto, public.hoy(), true);

        return v_id;
    end if;

    v_activo := case when p_datos ? 'activo' then public._booleano(p_datos, 'activo') else v_persona.activo end;

    update public.personas set
        tipo_personal_id = v_tipo_id,
        clasificacion_personal_id = v_clasificacion_id,
        escolaridad_id = v_escolaridad_id,
        nombres = v_nombres,
        apellido_paterno = v_paterno,
        apellido_materno = v_materno,
        curp = v_curp,
        numero_empleado = v_empleado,
        matricula_gn = v_matricula,
        activo = v_activo
    where id = p_id;

    -- Cambio de adscripción: se conserva la anterior en el historial y se crea una nueva
    select * into v_actual from public.vista_adscripcion_actual where persona_id = p_id;
    if v_actual.id is null then
        insert into public.adscripciones_personal (persona_id, organizacion_id, area_id, perfil_id, puesto, fecha_inicio, es_actual)
        values (p_id, v_organizacion_id, v_area_id, v_perfil_id, v_puesto, public.hoy(), true);
    elsif v_actual.organizacion_id is distinct from v_organizacion_id
        or coalesce(v_actual.area_id, 0) <> coalesce(v_area_id, 0)
        or v_actual.perfil_id is distinct from v_perfil_id
        or coalesce(trim(v_actual.puesto), '') <> coalesce(v_puesto, '') then
        update public.adscripciones_personal set fecha_fin = public.hoy(), es_actual = false where id = v_actual.id;
        insert into public.adscripciones_personal (persona_id, organizacion_id, area_id, perfil_id, puesto, fecha_inicio, es_actual)
        values (p_id, v_organizacion_id, v_area_id, v_perfil_id, v_puesto, public.hoy(), true);
    end if;

    return p_id;
end;
$$;

-- ---------------------------------------------------------------------
-- Estado de una acreditación (CapacitacionService::determinarEstado)
-- ---------------------------------------------------------------------
create or replace function public._estado_vigencia(p_vencimiento date) returns text
language sql stable as $$
    select case
        when p_vencimiento is null then 'Vigente'
        when p_vencimiento < public.hoy() then 'Vencido'
        when p_vencimiento <= public.hoy() + 30 then 'Próximo a vencer'
        else 'Vigente'
    end
$$;

-- CapacitacionService::cursosRequeridos — cursos de los planes activos del perfil actual
create or replace function public.persona_cursos_requeridos(p_persona_id bigint) returns jsonb
language sql stable security invoker set search_path = public as $$
    with persona as (
        select p.id, e.nivel_orden as nivel_persona, aa.perfil_id
        from public.personas p
        left join public.escolaridades e on e.id = p.escolaridad_id
        left join public.vista_adscripcion_actual aa on aa.persona_id = p.id
        where p.id = p_persona_id
    ),
    detalles as (
        select distinct on (pfc.curso_id) pfc.curso_id, pfc.orden, pfc.id
        from persona pe
        join public.planes_formacion pl on pl.perfil_id = pe.perfil_id and pl.activo
        join public.plan_formacion_cursos pfc on pfc.plan_formacion_id = pl.id
        join public.cursos c on c.id = pfc.curso_id and c.activo
        order by pfc.curso_id, pfc.orden, pfc.id
    ),
    filas as (
        select
            d.orden, d.id as detalle_id,
            c.id as curso_id, c.codigo, c.nombre as curso,
            ui.id as ultima_inscripcion_id,
            ur.calificacion_final,
            ra.fecha_acreditacion as fecha_normal, ra.fecha_vencimiento as venc_normal, ra.id as res_id,
            h.fecha_curso as fecha_hist, h.fecha_vencimiento as venc_hist, h.id as hist_id,
            em.nivel_orden as nivel_minimo,
            pe.nivel_persona
        from detalles d
        cross join persona pe
        join public.cursos c on c.id = d.curso_id
        left join public.escolaridades em on em.id = c.escolaridad_minima_id
        left join lateral (
            select i.id from public.inscripciones i
            join public.cursos_programados cp on cp.id = i.curso_programado_id
            where i.persona_id = pe.id and cp.curso_id = c.id
            order by i.fecha_inscripcion desc, i.id desc limit 1
        ) ui on true
        left join public.resultados_capacitacion ur on ur.inscripcion_id = ui.id
        left join lateral (
            select r.* from public.resultados_capacitacion r
            join public.inscripciones i on i.id = r.inscripcion_id
            join public.cursos_programados cp on cp.id = i.curso_programado_id
            where r.acreditado and i.persona_id = pe.id and cp.curso_id = c.id
            order by r.fecha_acreditacion desc nulls last, r.id desc limit 1
        ) ra on true
        left join lateral (
            select hh.* from public.capacitaciones_historicas hh
            where hh.persona_id = pe.id and hh.curso_id = c.id
            order by hh.fecha_curso desc nulls last, hh.id desc limit 1
        ) h on true
    ),
    antecedentes as (
        select f.*,
            -- obtenerAntecedenteMasReciente
            case
                when f.res_id is null and f.hist_id is null then null
                when f.res_id is not null and f.hist_id is null then 'normal'
                when f.res_id is null and f.hist_id is not null then 'historico'
                when f.fecha_normal is not null and f.fecha_hist is not null then
                    case when f.fecha_normal >= f.fecha_hist then 'normal' else 'historico' end
                when f.fecha_normal is not null then 'normal'
                when f.fecha_hist is not null then 'historico'
                else 'normal'
            end as origen
        from filas f
    )
    select coalesce(jsonb_agg(jsonb_build_object(
        'curso_id', a.curso_id,
        'codigo', a.codigo,
        'curso', a.curso,
        'estado', case
            when a.ultima_inscripcion_id is null and a.origen is null then 'No cursado'
            when a.origen is null then 'No acreditado'
            else public._estado_vigencia(case a.origen when 'normal' then a.venc_normal else a.venc_hist end)
        end,
        'modalidad_sugerida', case
            when a.origen is null then 'INICIAL'
            when (case a.origen when 'normal' then a.venc_normal else a.venc_hist end) is null then 'RECURRENTE'
            when (case a.origen when 'normal' then a.venc_normal else a.venc_hist end) < public.hoy() then 'INICIAL'
            else 'RECURRENTE'
        end,
        'calificacion', a.calificacion_final,
        'fecha_acreditacion', case a.origen when 'normal' then a.fecha_normal when 'historico' then a.fecha_hist end,
        'fecha_vencimiento', case a.origen when 'normal' then a.venc_normal when 'historico' then a.venc_hist end,
        'origen_historial', a.origen,
        'elegible_escolaridad', case
            when a.nivel_minimo is null then true
            when a.nivel_persona is null then false
            else a.nivel_persona >= a.nivel_minimo
        end
    ) order by a.orden, a.detalle_id), '[]'::jsonb)
    from antecedentes a
$$;

-- Historial de capacitación de una persona (PersonaController@show)
create or replace function public.persona_historial(p_persona_id bigint) returns jsonb
language sql stable security invoker set search_path = public as $$
    with internas as (
        select
            coalesce(c.nombre, 'Curso sin identificar') as curso,
            coalesce(mc.codigo, 'Sin información') as modalidad,
            coalesce(r.fecha_acreditacion, cp.fecha_inicio, (i.fecha_inscripcion at time zone public.app_tz())::date) as fecha,
            case when r.id is null then 'Sin resultado registrado'
                 when r.acreditado then 'Acreditado' else 'No acreditado' end as resultado,
            'PISApp' as origen,
            g.codigo as grupo,
            null::text as folio,
            r.fecha_vencimiento as vencimiento,
            null::text as alerta,
            'Registro interno PISApp' as origen_detalle,
            i.id as orden_id
        from public.inscripciones i
        left join public.cursos_programados cp on cp.id = i.curso_programado_id
        left join public.cursos c on c.id = cp.curso_id
        left join public.grupos g on g.id = cp.grupo_id
        left join public.resultados_capacitacion r on r.inscripcion_id = i.id
        left join public.modalidades_capacitacion mc on mc.id = coalesce(i.modalidad_capacitacion_id, g.modalidad_capacitacion_id)
        where i.persona_id = p_persona_id
    ),
    historicas as (
        select
            coalesce(c.nombre, 'Curso sin identificar') as curso,
            coalesce(mc.codigo, 'Sin información') as modalidad,
            h.fecha_curso as fecha,
            'Antecedente importado; acreditacion documental no verificada' as resultado,
            'Historico' as origen,
            null::text as grupo,
            nullif(trim(coalesce(h.folio, '')), '') as folio,
            h.fecha_vencimiento as vencimiento,
            nullif(concat_ws('; ',
                case when h.fecha_curso is null then 'Fecha del curso no registrada'
                     when h.fecha_curso > public.hoy() then 'Fecha historica futura: verificar origen' end,
                case when h.fecha_vencimiento is not null
                      and (h.fecha_vencimiento < date '2000-01-01' or h.fecha_vencimiento > date '2100-12-31')
                     then 'Vencimiento fuera de rango: revisar Excel' end,
                case when h.fecha_curso is not null and h.fecha_vencimiento is not null and h.fecha_vencimiento < h.fecha_curso
                     then 'Vencimiento anterior al curso' end
            ), '') as alerta,
            nullif(concat_ws(' / ', h.archivo_origen, h.hoja_origen,
                case when h.fila_excel is not null then 'Fila ' || h.fila_excel end), '') as origen_detalle,
            h.id as orden_id
        from public.capacitaciones_historicas h
        left join public.cursos c on c.id = h.curso_id
        left join public.modalidades_capacitacion mc on mc.id = h.modalidad_capacitacion_id
        where h.persona_id = p_persona_id
    ),
    todo as (
        select * from internas
        union all
        select * from historicas
    )
    select coalesce(jsonb_agg(to_jsonb(t) - 'orden_id' order by t.fecha desc nulls last, t.orden_id desc), '[]'::jsonb)
    from todo t
$$;
