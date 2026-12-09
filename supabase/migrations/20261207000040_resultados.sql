-- =====================================================================
-- PISApp · Calificaciones y resultados de capacitación
-- ResultadoCapacitacionService, ResultadoCapacitacionController@storeBulk,
-- PortalInstructorResultadoController@storeBulk
-- =====================================================================

-- Carbon::addMonthsNoOverflow: si el día no existe en el mes destino, se usa el último día
create or replace function public._sumar_meses_sin_desborde(p_fecha date, p_meses integer) returns date
language sql immutable as $$
    select least(
        (date_trunc('month', p_fecha::timestamp) + make_interval(months => p_meses))::date + (extract(day from p_fecha)::integer - 1),
        (date_trunc('month', p_fecha::timestamp) + make_interval(months => p_meses + 1))::date - 1
    )
$$;

-- ResultadoCapacitacionService::registrar
create or replace function public._registrar_resultado(p_inscripcion_id bigint, p_calificacion numeric, p_observaciones text)
returns boolean language plpgsql security definer set search_path = public as $$
declare
    v_cp public.cursos_programados%rowtype;
    v_curso public.cursos%rowtype;
    v_vigencia integer;
    v_minima numeric;
    v_acreditado boolean;
    v_obs text := nullif(trim(coalesce(p_observaciones, '')), '');
    v_fecha_acr date;
    v_venc date;
begin
    if p_calificacion < 0 or p_calificacion > 100 then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('La calificación debe estar entre 0 y 100.')));
    end if;
    select cp.* into v_cp from public.cursos_programados cp
    join public.inscripciones i on i.curso_programado_id = cp.id
    where i.id = p_inscripcion_id;
    select * into v_curso from public.cursos where id = v_cp.curso_id;
    if v_cp.fecha_fin is null then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('El curso programado no tiene una fecha de finalización definida.')));
    end if;
    if v_curso.calificacion_minima is null then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('El curso no tiene configurada una calificación mínima de acreditación.')));
    end if;
    v_minima := v_curso.calificacion_minima;
    v_vigencia := coalesce(v_curso.vigencia_meses,
        (select vigencia_predeterminada_meses from public.tipos_curso where id = v_curso.tipo_curso_id));
    if v_vigencia is not null and v_vigencia <= 0 then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array(
            'La vigencia configurada para el curso debe ser mayor a 0 meses o quedar sin definir para indicar que no tiene vencimiento.')));
    end if;

    v_acreditado := p_calificacion >= v_minima;
    if v_acreditado then
        v_fecha_acr := v_cp.fecha_fin;
        if v_vigencia is not null then
            v_venc := public._sumar_meses_sin_desborde(v_cp.fecha_fin, v_vigencia);
        end if;
    end if;

    insert into public.resultados_capacitacion (
        inscripcion_id, calificacion_final, acreditado, fecha_acreditacion, fecha_vencimiento,
        calificacion_minima_aplicada, vigencia_meses_aplicada, fecha_captura, observaciones)
    values (p_inscripcion_id, p_calificacion, v_acreditado, v_fecha_acr, v_venc, v_minima, v_vigencia, now(), v_obs)
    on conflict (inscripcion_id) do update set
        calificacion_final = excluded.calificacion_final,
        acreditado = excluded.acreditado,
        fecha_acreditacion = excluded.fecha_acreditacion,
        fecha_vencimiento = excluded.fecha_vencimiento,
        calificacion_minima_aplicada = excluded.calificacion_minima_aplicada,
        vigencia_meses_aplicada = excluded.vigencia_meses_aplicada,
        fecha_captura = excluded.fecha_captura,
        observaciones = excluded.observaciones;

    update public.inscripciones set estado = 'finalizada' where id = p_inscripcion_id;
    return v_acreditado;
end;
$$;

-- Registra las calificaciones capturadas (las casillas vacías se ignoran).
-- p_calificaciones: {"<inscripcion_id>": {"calificacion": "95", "observaciones": "..."}}
create or replace function public._registrar_calificaciones(p_cp_id bigint, p_calificaciones jsonb, p_portal boolean)
returns jsonb language plpgsql security definer set search_path = public as $$
declare
    v_item record;
    v_insc public.inscripciones%rowtype;
    v_texto text;
    v_calif numeric;
    v_obs text;
    v_registradas integer := 0;
    v_acreditadas integer := 0;
begin
    if jsonb_typeof(p_calificaciones) is distinct from 'object' then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('No se recibieron calificaciones.')));
    end if;
    for v_item in select key, value from jsonb_each(p_calificaciones) order by key loop
        v_texto := trim(coalesce(v_item.value ->> 'calificacion', ''));
        if v_texto = '' then
            continue;
        end if;
        if v_item.key !~ '^\d+$' then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('Se recibió una inscripción inválida.')));
        end if;
        if v_texto !~ '^\d+(\.\d+)?$' then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('Todas las calificaciones deben ser numéricas.')));
        end if;
        v_calif := v_texto::numeric;
        if v_calif < 0 then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('La calificación mínima permitida es 0.')));
        elsif v_calif > 100 then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('La calificación máxima permitida es 100.')));
        end if;
        v_obs := v_item.value ->> 'observaciones';
        if v_obs is not null and char_length(v_obs) > 1000 then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('Las observaciones no pueden superar 1000 caracteres.')));
        end if;

        select * into v_insc from public.inscripciones
        where id = v_item.key::bigint and curso_programado_id = p_cp_id for update;
        if v_insc.id is null then
            raise exception using errcode = 'P0002', message = 'La inscripción no pertenece a este curso.';
        end if;
        if v_insc.estado = 'cancelada' then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array(
                'No se puede registrar una calificación para una inscripción cancelada.')));
        end if;
        if not v_insc.elegible then
            perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array(
                case when p_portal then 'Uno de los participantes no es elegible para acreditar este curso.'
                    else 'La persona no es elegible para acreditar este curso.' end)));
        end if;

        if public._registrar_resultado(v_insc.id, v_calif, v_obs) then
            v_acreditadas := v_acreditadas + 1;
        end if;
        v_registradas := v_registradas + 1;
    end loop;

    if v_registradas = 0 then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array('Captura por lo menos una calificación antes de guardar.')));
    end if;
    return jsonb_build_object('registradas', v_registradas, 'acreditadas', v_acreditadas,
        'no_acreditadas', v_registradas - v_acreditadas);
end;
$$;

-- Administración (ResultadoCapacitacionController@storeBulk)
create or replace function public.registrar_resultados(p_cp_id bigint, p_calificaciones jsonb) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_cp public.cursos_programados%rowtype;
begin
    select * into v_cp from public.cursos_programados where id = p_cp_id for update;
    if v_cp.id is null then
        raise exception using errcode = 'P0002', message = 'El curso programado no existe.';
    end if;
    if v_cp.fecha_fin is null then
        perform public._validar(jsonb_build_object('calificacion', jsonb_build_array('El curso no tiene una fecha de finalización definida.')));
    end if;
    if v_cp.fecha_fin > public.hoy() then
        perform public._validar(jsonb_build_object('calificacion', jsonb_build_array('La calificación no puede capturarse antes de finalizar el curso.')));
    end if;
    return public._registrar_calificaciones(p_cp_id, p_calificaciones, false);
end;
$$;

-- ¿Ya terminó la última sesión del curso? (PortalInstructorResultadoController::validarCursoFinalizado)
create or replace function public._curso_finalizado_portal(p_cp_id bigint) returns text
language plpgsql stable security definer set search_path = public as $$
declare
    v_cp public.cursos_programados%rowtype;
    v_hoy date := public.hoy();
    v_ultima time;
begin
    select * into v_cp from public.cursos_programados where id = p_cp_id;
    if v_cp.fecha_fin is null then
        return 'El curso no tiene una fecha de finalización definida.';
    end if;
    if v_cp.fecha_fin > v_hoy then
        return 'No se pueden registrar calificaciones antes de finalizar el curso.';
    end if;
    if v_cp.fecha_fin < v_hoy then
        return null;
    end if;
    select max(hora_fin) into v_ultima from public.sesiones_curso
    where curso_programado_id = p_cp_id and fecha = v_cp.fecha_fin;
    if v_ultima is null then
        return 'No se puede confirmar el horario de finalización del curso. La captura estará disponible al día siguiente de la fecha de término.';
    end if;
    if (now() at time zone public.app_tz())::time < v_ultima then
        return 'La captura estará disponible al concluir la última sesión del curso (' || to_char(v_ultima, 'HH24:MI') || ' h).';
    end if;
    return null;
end;
$$;

-- Portal del Instructor (PortalInstructorResultadoController@storeBulk)
create or replace function public.registrar_resultados_instructor(p_cp_id bigint, p_calificaciones jsonb) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_instructor bigint := public.current_instructor_id();
    v_cp public.cursos_programados%rowtype;
    v_motivo text;
begin
    if v_instructor is null then
        raise exception using errcode = '42501', message = 'No tienes autorización para realizar esta acción.';
    end if;
    select * into v_cp from public.cursos_programados where id = p_cp_id for update;
    if v_cp.id is null or v_cp.instructor_id is distinct from v_instructor then
        raise exception using errcode = '42501', message = 'No tienes autorización para realizar esta acción.';
    end if;
    v_motivo := public._curso_finalizado_portal(p_cp_id);
    if v_motivo is not null then
        perform public._validar(jsonb_build_object('calificaciones', jsonb_build_array(v_motivo)));
    end if;
    return public._registrar_calificaciones(p_cp_id, p_calificaciones, true);
end;
$$;
