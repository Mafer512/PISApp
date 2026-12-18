-- =====================================================================
-- PISApp · Cursos, planes de formación e instructores
-- (PlanFormacionController, CursoOperacionController, InstructorController)
-- =====================================================================

-- Nombre visible de un instructor (Instructor::getNombreAttribute)
create or replace function public.nombre_instructor(p_instructor_id bigint) returns text
language sql stable security definer set search_path = public as $$
    select coalesce(
        nullif(trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)), ''),
        nullif(trim(i.nombre_externo), ''),
        'Instructor sin nombre')
    from public.instructores i
    left join public.personas p on p.id = i.persona_id
    where i.id = p_instructor_id
      -- Un instructor solo puede consultar su propio nombre; el administrador, cualquiera
      and (public.is_admin() or i.id = public.current_instructor_id())
$$;

-- Listado de instructores (InstructorController@index): origen, certificación actual y cursos autorizados
create or replace view public.vista_instructores
with (security_invoker = true) as
select
    i.id,
    i.persona_id,
    i.nombre_externo,
    i.numero_certificacion,
    i.vigencia_certificacion,
    i.archivo_certificacion,
    i.user_id,
    i.activo,
    i.created_at,
    coalesce(
        nullif(trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)), ''),
        nullif(trim(i.nombre_externo), ''),
        'Instructor sin nombre') as nombre,
    case
        when p.id is null then 'Externo'
        when tp.codigo = 'AIFA' then 'AIFA'
        when tp.codigo = 'GN_AVSEC' then 'Guardia Nacional'
        when tp.codigo = 'PRESTADOR' then 'Prestador de servicios'
        else 'Otro'
    end as origen,
    p.curp,
    p.numero_empleado,
    p.matricula_gn,
    cert.id as certificacion_id,
    cert.numero_certificacion as certificacion_numero,
    cert.fecha_vencimiento as certificacion_vencimiento,
    cert.activo as certificacion_activa,
    (select count(*) from public.instructor_curso ic where ic.instructor_id = i.id and ic.activo) as cursos_autorizados,
    public.normalizar(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno, i.nombre_externo,
        p.curp, p.numero_empleado, p.matricula_gn,
        (select string_agg(c.numero_certificacion, ' ') from public.certificaciones_instructor c where c.instructor_id = i.id)
    )) as texto_busqueda
from public.instructores i
left join public.personas p on p.id = i.persona_id
left join public.tipos_personal tp on tp.id = p.tipo_personal_id
left join lateral (
    -- certificacionActual: activa, la de vencimiento más reciente (latestOfMany('fecha_vencimiento'))
    select c.* from public.certificaciones_instructor c
    where c.instructor_id = i.id and c.activo
    order by c.fecha_vencimiento desc, c.id desc
    limit 1
) cert on true;

-- Cursos programados con sus datos visibles (CursoOperacionController@index)
create or replace view public.vista_cursos_programados
with (security_invoker = true) as
select
    cp.id,
    cp.grupo_id,
    cp.curso_id,
    cp.instructor_id,
    cp.modalidad_imparticion_id,
    cp.orden,
    cp.fecha_inicio,
    cp.fecha_fin,
    cp.lugar,
    cp.estado,
    c.codigo as curso_codigo,
    c.nombre as curso_nombre,
    g.codigo as grupo_codigo,
    g.estado as grupo_estado,
    g.fecha_inicio as grupo_fecha_inicio,
    g.modalidad_capacitacion_id,
    mc.nombre as modalidad_nombre,
    case when cp.instructor_id is not null then public.nombre_instructor(cp.instructor_id) end as instructor_nombre,
    public.normalizar(concat_ws(' ', c.nombre, c.codigo, g.codigo)) as texto_busqueda
from public.cursos_programados cp
join public.cursos c on c.id = cp.curso_id
join public.grupos g on g.id = cp.grupo_id
left join public.modalidades_capacitacion mc on mc.id = g.modalidad_capacitacion_id;

-- Conteo de cursos por plan (withCount('cursosDelPlan'))
create or replace view public.vista_planes_formacion
with (security_invoker = true) as
select
    pf.*,
    pe.nombre as perfil_nombre,
    mc.nombre as modalidad_nombre,
    (select count(*) from public.plan_formacion_cursos pc where pc.plan_formacion_id = pf.id) as cursos_count
from public.planes_formacion pf
left join public.perfiles pe on pe.id = pf.perfil_id
left join public.modalidades_capacitacion mc on mc.id = pf.modalidad_capacitacion_id;

-- ---------------------------------------------------------------------
-- Alta / edición de un plan con sus cursos en una sola transacción
-- (PlanFormacionController@store / @update). La validación de captura
-- (StorePlanFormacionRequest) se hace en la aplicación web; aquí se
-- repiten las reglas que protegen la integridad.
-- ---------------------------------------------------------------------
create or replace function public.guardar_plan_formacion(p_id bigint, p_plan jsonb, p_cursos jsonb)
returns bigint
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_err jsonb := '{}'::jsonb;
    v_id bigint := p_id;
    v_min int := public._entero(p_plan, 'cupo_minimo');
    v_max int := public._entero(p_plan, 'cupo_maximo');
begin
    if jsonb_typeof(p_cursos) is distinct from 'array' or jsonb_array_length(p_cursos) = 0 then
        v_err := public._agregar_error(v_err, 'cursos', 'El plan debe contener al menos un curso.');
    end if;
    if v_min is null or v_min < 1 or v_min > 25 then
        v_err := public._agregar_error(v_err, 'cupo_minimo', 'El cupo mínimo no puede exceder 25 participantes.');
    end if;
    if v_max is null or v_max < 1 or v_max > 25 then
        v_err := public._agregar_error(v_err, 'cupo_maximo', 'El cupo máximo no puede exceder 25 participantes.');
    elsif v_min is not null and v_max < v_min then
        v_err := public._agregar_error(v_err, 'cupo_maximo', 'El cupo máximo debe ser igual o mayor al cupo mínimo.');
    end if;
    if exists (
        select 1 from public.planes_formacion
        where codigo = upper(trim(p_plan ->> 'codigo')) and id is distinct from p_id
    ) then
        v_err := public._agregar_error(v_err, 'codigo',
            case when p_id is null then 'Ya existe un plan con ese código.' else 'Ya existe otro plan con ese código.' end);
    end if;
    perform public._validar(v_err);

    if p_id is null then
        insert into public.planes_formacion (
            perfil_id, modalidad_capacitacion_id, codigo, nombre, descripcion, version,
            cupo_minimo, cupo_maximo, activo)
        values (
            public._entero(p_plan, 'perfil_id'), public._entero(p_plan, 'modalidad_capacitacion_id'),
            upper(trim(p_plan ->> 'codigo')), trim(p_plan ->> 'nombre'), public._texto(p_plan, 'descripcion'),
            public._texto(p_plan, 'version'), v_min, v_max, true)
        returning id into v_id;
    else
        update public.planes_formacion set
            perfil_id = public._entero(p_plan, 'perfil_id'),
            modalidad_capacitacion_id = public._entero(p_plan, 'modalidad_capacitacion_id'),
            codigo = upper(trim(p_plan ->> 'codigo')),
            nombre = trim(p_plan ->> 'nombre'),
            descripcion = public._texto(p_plan, 'descripcion'),
            version = public._texto(p_plan, 'version'),
            cupo_minimo = v_min,
            cupo_maximo = v_max,
            activo = public._booleano(p_plan, 'activo')
        where id = p_id;
        if not found then
            raise exception using errcode = 'P0002', message = 'El plan de formación no existe.';
        end if;
        delete from public.plan_formacion_cursos where plan_formacion_id = p_id;
    end if;

    insert into public.plan_formacion_cursos (
        plan_formacion_id, curso_id, orden, dia_habil_inicio, duracion_dias_habiles,
        duracion_horas, obligatorio, observaciones)
    select v_id, (c ->> 'curso_id')::bigint, (c ->> 'orden')::smallint,
        nullif(c ->> 'dia_habil_inicio', '')::smallint,
        nullif(c ->> 'duracion_dias_habiles', '')::numeric,
        nullif(c ->> 'duracion_horas', '')::numeric,
        coalesce((c ->> 'obligatorio')::boolean, true),
        nullif(trim(c ->> 'observaciones'), '')
    from jsonb_array_elements(p_cursos) c;

    return v_id;
end;
$$;

-- ---------------------------------------------------------------------
-- Alta / edición de instructores con sus cursos autorizados
-- (InstructorController@store / @update)
-- ---------------------------------------------------------------------
create or replace function public.guardar_instructor(p_id bigint, p_datos jsonb, p_autorizaciones jsonb)
returns bigint
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_err jsonb := '{}'::jsonb;
    v_persona_id bigint := public._entero(p_datos, 'persona_id');
    v_externo text := public._texto(p_datos, 'nombre_externo');
    v_id bigint := p_id;
    v_activo boolean;
    v_aut jsonb;
    v_i int := 0;
    v_cursos bigint[] := '{}';
    v_curso bigint;
begin
    if p_id is not null and not exists (select 1 from public.instructores where id = p_id) then
        raise exception using errcode = 'P0002', message = 'El instructor no existe.';
    end if;

    -- validarOrigenInstructor
    if v_persona_id is null and v_externo is null then
        v_err := public._agregar_error(v_err, 'persona_id',
            'Selecciona una persona que funja como instructor o captura el nombre de un instructor externo.');
    elsif v_persona_id is not null and v_externo is not null then
        v_err := public._agregar_error(v_err, 'nombre_externo',
            'No captures un nombre externo cuando has seleccionado una persona del catálogo.');
    end if;
    if v_persona_id is not null then
        if not exists (select 1 from public.personas where id = v_persona_id) then
            v_err := public._agregar_error(v_err, 'persona_id', 'La persona seleccionada no es válida.');
        elsif exists (select 1 from public.instructores where persona_id = v_persona_id and id is distinct from p_id) then
            v_err := public._agregar_error(v_err, 'persona_id', 'La persona seleccionada ya está registrada como instructor.');
        end if;
    end if;
    if v_externo is not null and char_length(v_externo) > 200 then
        v_err := public._agregar_error(v_err, 'nombre_externo', 'El nombre del instructor externo no puede superar 200 caracteres.');
    end if;

    for v_aut in select * from jsonb_array_elements(coalesce(p_autorizaciones, '[]'::jsonb)) loop
        v_curso := public._entero(v_aut, 'curso_id');
        if v_curso is null or not exists (select 1 from public.cursos where id = v_curso) then
            v_err := public._agregar_error(v_err, 'autorizaciones.' || v_i || '.curso_id', 'Selecciona un curso válido.');
        elsif v_curso = any (v_cursos) then
            v_err := public._agregar_error(v_err, 'autorizaciones.' || v_i || '.curso_id', 'Un curso no puede repetirse en las autorizaciones.');
        end if;
        v_cursos := v_cursos || v_curso;
        if public._texto(v_aut, 'fecha_autorizacion') is null then
            v_err := public._agregar_error(v_err, 'autorizaciones.' || v_i || '.fecha_autorizacion', 'La fecha de autorización es obligatoria.');
        end if;
        if public._texto(v_aut, 'fecha_vencimiento') is null then
            v_err := public._agregar_error(v_err, 'autorizaciones.' || v_i || '.fecha_vencimiento', 'La fecha de vencimiento es obligatoria.');
        elsif public._texto(v_aut, 'fecha_autorizacion') is not null
            and (v_aut ->> 'fecha_vencimiento')::date < (v_aut ->> 'fecha_autorizacion')::date then
            v_err := public._agregar_error(v_err, 'autorizaciones.' || v_i || '.fecha_vencimiento',
                'La fecha de vencimiento no puede ser anterior a la fecha de autorización.');
        end if;
        v_i := v_i + 1;
    end loop;
    perform public._validar(v_err);

    if p_id is null then
        insert into public.instructores (persona_id, nombre_externo, activo)
        values (v_persona_id, case when v_persona_id is null then v_externo end,
                case when p_datos ? 'activo' then public._booleano(p_datos, 'activo') else true end)
        returning id into v_id;
    else
        select activo into v_activo from public.instructores where id = p_id;
        update public.instructores set
            persona_id = v_persona_id,
            nombre_externo = case when v_persona_id is null then v_externo end,
            activo = case when p_datos ? 'activo' then public._booleano(p_datos, 'activo') else v_activo end
        where id = p_id;
        -- Los cursos que ya no aparecen se desactivan (se conserva el historial)
        update public.instructor_curso set activo = false
        where instructor_id = p_id and not (curso_id = any (v_cursos));
    end if;

    insert into public.instructor_curso (instructor_id, curso_id, fecha_autorizacion, fecha_vencimiento, activo)
    select v_id, (a ->> 'curso_id')::bigint, (a ->> 'fecha_autorizacion')::date, (a ->> 'fecha_vencimiento')::date,
        case when a ? 'activo' then public._booleano(a, 'activo') else true end
    from jsonb_array_elements(coalesce(p_autorizaciones, '[]'::jsonb)) a
    on conflict (instructor_id, curso_id) do update set
        fecha_autorizacion = excluded.fecha_autorizacion,
        fecha_vencimiento = excluded.fecha_vencimiento,
        activo = excluded.activo;

    return v_id;
end;
$$;

