-- =====================================================================
-- PISApp · Grupos de capacitación
-- GrupoController, ParticipanteGrupoController, VerificarAltasGrupo,
-- CodigoGrupoService, VigenciaCandidatosGrupoService, CursoProgramadoController,
-- ElegibilidadInstructorService, AsignadorAutomaticoInstructorService
-- =====================================================================

-- ---------------------------------------------------------------------
-- Duraciones oficiales en minutos por modalidad y curso
-- (config/duraciones_capacitacion.php). Los valores se cargan en seed.sql.
-- ---------------------------------------------------------------------
create table public.duraciones_capacitacion (
    id bigserial primary key,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    minutos integer not null check (minutos > 0),
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint duracion_modalidad_curso_unique unique (modalidad_capacitacion_id, curso_id)
);
create trigger duraciones_capacitacion_updated_at before update on public.duraciones_capacitacion
    for each row execute function public.set_updated_at();

create or replace function public._duracion_minutos(p_modalidad_id bigint, p_curso_id bigint) returns integer
language sql stable security definer set search_path = public as $$
    select minutos from public.duraciones_capacitacion
    where modalidad_capacitacion_id = p_modalidad_id and curso_id = p_curso_id
$$;

create or replace function public._formatear_duracion(p_minutos integer) returns text
language sql immutable as $$
    select lpad((p_minutos / 60)::text, 2, '0') || ':' || lpad((p_minutos % 60)::text, 2, '0') || ' horas'
$$;

-- ---------------------------------------------------------------------
-- Días hábiles (lunes a viernes, como Carbon::isWeekday)
-- ---------------------------------------------------------------------
create or replace function public._es_dia_habil(p date) returns boolean
language sql immutable as $$ select extract(isodow from p) < 6 $$;

-- Fechas hábiles entre dos fechas (CursoProgramadoController::fechasDelCurso)
create or replace function public._fechas_habiles(p_inicio date, p_fin date) returns date[]
language sql immutable as $$
    select coalesce(array_agg(d::date order by d), '{}')
    from generate_series(p_inicio, p_fin, interval '1 day') d
    where public._es_dia_habil(d::date)
$$;

-- GrupoController::obtenerDiaHabil
create or replace function public._dia_habil(p_base date, p_posicion integer) returns date
language plpgsql immutable as $$
declare
    v date := p_base;
    v_dia integer := 1;
begin
    while not public._es_dia_habil(v) loop
        v := v + 1;
    end loop;
    while v_dia < p_posicion loop
        v := v + 1;
        if public._es_dia_habil(v) then
            v_dia := v_dia + 1;
        end if;
    end loop;
    return v;
end;
$$;

-- GrupoController::sumarDiasHabiles
create or replace function public._sumar_dias_habiles(p_fecha date, p_cantidad integer) returns date
language plpgsql immutable as $$
declare
    v date := p_fecha;
    v_n integer := 0;
begin
    while v_n < p_cantidad loop
        v := v + 1;
        if public._es_dia_habil(v) then
            v_n := v_n + 1;
        end if;
    end loop;
    return v;
end;
$$;

-- GrupoController::aplicarCalendario
create or replace function public._aplicar_calendario(p_grupo_id bigint) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_grupo public.grupos%rowtype;
    v_pc record;
    v_dia integer;
    v_dias integer;
    v_inicio date;
begin
    select * into v_grupo from public.grupos where id = p_grupo_id;
    if v_grupo.id is null or v_grupo.fecha_inicio is null then
        return;
    end if;
    for v_pc in
        select pc.* from public.plan_formacion_cursos pc
        where pc.plan_formacion_id = v_grupo.plan_formacion_id
        order by pc.orden
    loop
        -- Guardia Recurrente (plan 2, modalidad 2, curso 2) inicia el primer día hábil
        v_dia := case
            when v_grupo.plan_formacion_id = 2 and v_grupo.modalidad_capacitacion_id = 2 and v_pc.curso_id = 2 then 1
            else greatest(1, coalesce(v_pc.dia_habil_inicio, 0))
        end;
        v_dias := greatest(1, ceil(coalesce(v_pc.duracion_dias_habiles, 1))::integer);
        v_inicio := public._dia_habil(v_grupo.fecha_inicio, v_dia);
        update public.cursos_programados
        set fecha_inicio = v_inicio,
            fecha_fin = public._sumar_dias_habiles(v_inicio, v_dias - 1)
        where grupo_id = p_grupo_id and curso_id = v_pc.curso_id;
    end loop;
end;
$$;

-- ---------------------------------------------------------------------
-- Código institucional del grupo (CodigoGrupoService)
-- AIFA/<n>/REC|INI/<ddmmaaaa de creación>/NLU; contadores id 2 (REC) y 3 (INI)
-- ---------------------------------------------------------------------
create or replace function public._formatear_codigo_grupo(p_numero bigint, p_abreviatura text, p_fecha date)
returns text language sql immutable as $$
    select 'AIFA/' || p_numero || '/' || p_abreviatura || '/' || to_char(p_fecha, 'DDMMYYYY') || '/NLU'
$$;

create or replace function public.codigos_grupo_siguientes() returns jsonb
language plpgsql stable security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_rec bigint;
    v_ini bigint;
begin
    select ultimo_numero into v_rec from public.consecutivos_grupo where id = 2;
    select ultimo_numero into v_ini from public.consecutivos_grupo where id = 3;
    return jsonb_build_object(
        'RECURRENTE', case when v_rec is not null then public._formatear_codigo_grupo(v_rec + 1, 'REC', public.hoy()) end,
        'INICIAL', case when v_ini is not null then public._formatear_codigo_grupo(v_ini + 1, 'INI', public.hoy()) end);
end;
$$;

create or replace function public._generar_codigo_grupo(p_modalidad_id bigint) returns text
language plpgsql security definer set search_path = public as $$
declare
    v_codigo text;
    v_abrev text;
    v_contador bigint;
    v_ultimo bigint;
    v_existe boolean;
    v_numero bigint;
begin
    select upper(trim(codigo)) into v_codigo from public.modalidades_capacitacion where id = p_modalidad_id;
    if v_codigo = 'RECURRENTE' then
        v_abrev := 'REC'; v_contador := 2;
    elsif v_codigo = 'INICIAL' then
        v_abrev := 'INI'; v_contador := 3;
    else
        perform public._validar(jsonb_build_object('grupo', jsonb_build_array('La modalidad debe ser INICIAL o RECURRENTE.')));
    end if;

    select ultimo_numero, true into v_ultimo, v_existe
    from public.consecutivos_grupo where id = v_contador for update;
    if v_existe is null or v_ultimo is null then
        perform public._validar(jsonb_build_object('grupo', jsonb_build_array(
            'Los consecutivos institucionales por modalidad no están configurados. Configúralos en Configuración › Consecutivos.')));
    end if;

    v_numero := v_ultimo + 1;
    if exists (select 1 from public.grupos where codigo like 'AIFA/' || v_numero || '/' || v_abrev || '/%/NLU') then
        perform public._validar(jsonb_build_object('grupo', jsonb_build_array(
            'El consecutivo ' || v_numero || ' ya se utilizó en ' || v_abrev || '. Revisa la numeración institucional antes de continuar.')));
    end if;
    update public.consecutivos_grupo set ultimo_numero = v_numero, updated_at = now() where id = v_contador;
    return public._formatear_codigo_grupo(v_numero, v_abrev, public.hoy());
end;
$$;

-- ---------------------------------------------------------------------
-- Alta de grupo (StoreGrupoRequest + GrupoController@store)
-- ---------------------------------------------------------------------
create or replace function public.crear_grupo(p_datos jsonb) returns bigint
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_err jsonb := '{}'::jsonb;
    v_perfil bigint := public._entero(p_datos, 'perfil_grupo_id');
    v_modalidad bigint := public._entero(p_datos, 'modalidad_capacitacion_id');
    v_plan_id bigint := public._entero(p_datos, 'plan_formacion_id');
    v_imparticion bigint := public._entero(p_datos, 'modalidad_imparticion_id');
    v_lugar text := public._texto(p_datos, 'lugar');
    v_obs text := public._texto(p_datos, 'observaciones');
    v_fecha_txt text := public._texto(p_datos, 'fecha_inicio');
    v_fecha date;
    v_minimo date := public.hoy() + 10;
    v_plan public.planes_formacion%rowtype;
    v_grupo_id bigint;
    v_guardia boolean;
begin
    if v_perfil is null then
        v_err := public._agregar_error(v_err, 'perfil_grupo_id', 'Selecciona el perfil del grupo.');
    elsif not exists (select 1 from public.perfiles where id = v_perfil) then
        v_err := public._agregar_error(v_err, 'perfil_grupo_id', 'El perfil seleccionado no es válido.');
    end if;
    if v_modalidad is null then
        v_err := public._agregar_error(v_err, 'modalidad_capacitacion_id', 'Selecciona la modalidad de capacitación.');
    elsif not exists (select 1 from public.modalidades_capacitacion where id = v_modalidad and activo) then
        v_err := public._agregar_error(v_err, 'modalidad_capacitacion_id', 'La modalidad de capacitación seleccionada no es válida o está inactiva.');
    end if;
    if v_plan_id is null then
        v_err := public._agregar_error(v_err, 'plan_formacion_id', 'Selecciona un plan de formación.');
    else
        select * into v_plan from public.planes_formacion where id = v_plan_id;
        if v_plan.id is null then
            v_err := public._agregar_error(v_err, 'plan_formacion_id', 'El plan de formación seleccionado no es válido o está inactivo.');
        end if;
    end if;
    if v_imparticion is not null and not exists (select 1 from public.modalidades_imparticion where id = v_imparticion and activo) then
        v_err := public._agregar_error(v_err, 'modalidad_imparticion_id', 'La modalidad de impartición seleccionada no es válida o está inactiva.');
    end if;
    if v_fecha_txt is null then
        v_err := public._agregar_error(v_err, 'fecha_inicio', 'Selecciona la fecha de inicio del grupo.');
    elsif v_fecha_txt !~ '^\d{4}-\d{2}-\d{2}$' then
        v_err := public._agregar_error(v_err, 'fecha_inicio', 'La fecha de inicio no es válida.');
    else
        begin
            v_fecha := v_fecha_txt::date;
        exception when others then
            v_err := public._agregar_error(v_err, 'fecha_inicio', 'La fecha de inicio no es válida.');
        end;
    end if;
    if v_lugar is not null and char_length(v_lugar) > 180 then
        v_err := public._agregar_error(v_err, 'lugar', 'El lugar no puede superar los 180 caracteres.');
    end if;

    if v_plan.id is not null and v_perfil is not null and v_modalidad is not null then
        if v_plan.perfil_id <> v_perfil then
            v_err := public._agregar_error(v_err, 'plan_formacion_id', 'El plan de formación seleccionado no corresponde al perfil del grupo.');
        end if;
        if v_plan.modalidad_capacitacion_id <> v_modalidad then
            v_err := public._agregar_error(v_err, 'plan_formacion_id', 'El plan de formación seleccionado no corresponde a la modalidad de capacitación elegida.');
        end if;
        if not v_plan.activo then
            v_err := public._agregar_error(v_err, 'plan_formacion_id', 'El plan de formación seleccionado está inactivo.');
        end if;
        if v_fecha is not null and v_fecha < v_minimo then
            v_err := public._agregar_error(v_err, 'fecha_inicio',
                'La programación exige al menos 10 días de anticipación. Primera fecha permitida: ' || to_char(v_minimo, 'DD/MM/YYYY') || '.');
        end if;
    end if;
    perform public._validar(v_err);

    v_guardia := v_plan.id = 2 and v_modalidad = 2;
    if v_guardia and not exists (select 1 from public.plan_formacion_cursos where plan_formacion_id = v_plan.id and curso_id = 2) then
        perform public._validar(jsonb_build_object('plan_formacion_id', jsonb_build_array(
            'El plan Guardia Recurrente no tiene configurado el curso Guardia de Seguridad.')));
    end if;

    insert into public.grupos (
        perfil_grupo_id, modalidad_capacitacion_id, plan_formacion_id, modalidad_imparticion_id,
        codigo, fecha_inicio, lugar, cupo_minimo, cupo_maximo, estado, observaciones)
    values (
        v_perfil, v_modalidad, v_plan.id, v_imparticion,
        public._generar_codigo_grupo(v_plan.modalidad_capacitacion_id), v_fecha, v_lugar, 1,
        coalesce(v_plan.cupo_maximo, 25), 'programado', v_obs)
    returning id into v_grupo_id;

    insert into public.cursos_programados (grupo_id, curso_id, instructor_id, modalidad_imparticion_id, orden, lugar, estado)
    select v_grupo_id, pc.curso_id, null, v_imparticion, pc.orden, v_lugar, 'programado'
    from public.plan_formacion_cursos pc
    where pc.plan_formacion_id = v_plan.id and (not v_guardia or pc.curso_id = 2)
    order by pc.orden;

    perform public._aplicar_calendario(v_grupo_id);
    return v_grupo_id;
end;
$$;

create or replace function public.generar_calendario_grupo(p_grupo_id bigint) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
begin
    perform public._aplicar_calendario(p_grupo_id);
end;
$$;

-- Listado de grupos (GrupoController@index)
create or replace view public.vista_grupos
with (security_invoker = true) as
select
    g.*,
    pe.nombre as perfil_nombre,
    mc.nombre as modalidad_nombre,
    mc.codigo as modalidad_codigo,
    pf.nombre as plan_nombre,
    pf.codigo as plan_codigo,
    mi.nombre as imparticion_nombre,
    (select count(*) from public.participantes_grupo pg where pg.grupo_id = g.id and pg.estado = 'activo') as participantes_activos_count,
    (select count(*) from public.cursos_programados cp where cp.grupo_id = g.id) as cursos_count
from public.grupos g
left join public.perfiles pe on pe.id = g.perfil_grupo_id
left join public.modalidades_capacitacion mc on mc.id = g.modalidad_capacitacion_id
left join public.planes_formacion pf on pf.id = g.plan_formacion_id
left join public.modalidades_imparticion mi on mi.id = g.modalidad_imparticion_id;

-- ---------------------------------------------------------------------
-- Vigencia de candidatos (VigenciaCandidatosGrupoService)
-- ---------------------------------------------------------------------
create or replace function public._fecha_legible(p date) returns text
language sql immutable as $$ select to_char(p, 'DD/MM/YYYY') $$;

create or replace function public._clasificar_fechas(
    p_fecha date, p_vence date, p_hoy date, p_dias_alerta integer, p_no_aprobado boolean, p_tiene_antecedente boolean)
returns jsonb language plpgsql immutable as $$
declare
    v_dias integer;
    v_clave text;
    v_etiqueta text;
begin
    if not p_tiene_antecedente then
        return jsonb_build_object('clave', 'sin_historial', 'etiqueta', 'Sin antecedente para el curso', 'fecha', null, 'vence', null);
    end if;
    if p_no_aprobado then
        v_clave := 'revisar'; v_etiqueta := 'Por revisar: marca de no aprobación';
    elsif p_fecha is null or p_fecha < date '2000-01-01' or p_fecha > p_hoy then
        v_clave := 'revisar'; v_etiqueta := 'Por revisar: fecha del curso';
    elsif p_vence is null then
        v_clave := 'sin_vencimiento'; v_etiqueta := 'Sin vencimiento registrado';
    elsif p_vence < date '2000-01-01' or p_vence > date '2100-12-31' or p_vence < p_fecha then
        v_clave := 'revisar'; v_etiqueta := 'Por revisar: fecha de vencimiento';
    elsif p_vence < p_hoy then
        v_clave := 'vencido'; v_etiqueta := 'Vencido según fechas';
    else
        v_dias := p_vence - p_hoy;
        if v_dias <= greatest(0, p_dias_alerta) then
            v_clave := 'proximo'; v_etiqueta := 'Próximo a vencer (' || v_dias || ' días)';
        else
            v_clave := 'vigente'; v_etiqueta := 'Vigente según fechas (' || v_dias || ' días)';
        end if;
    end if;
    return jsonb_build_object('clave', v_clave, 'etiqueta', v_etiqueta,
        'fecha', public._fecha_legible(p_fecha),
        'vence', case when v_clave = 'sin_vencimiento' then null else public._fecha_legible(p_vence) end);
end;
$$;

-- Devuelve {persona_id: {clave, resumen, detalles, estados, cumple_para_recurrente, cumple_para_inicial}}
create or replace function public._evaluar_candidatos(p_grupo_id bigint, p_personas bigint[], p_fecha_corte date)
returns jsonb language plpgsql stable security definer set search_path = public as $$
declare
    v_hoy date := coalesce(p_fecha_corte, public.hoy());
    v_salida jsonb := '{}'::jsonb;
    v_persona bigint;
    v_curso record;
    v_ult record;
    v_det jsonb;
    v_detalles jsonb;
    v_principal jsonb;
    v_rec boolean;
    v_ini boolean;
    v_n integer;
begin
    foreach v_persona in array coalesce(p_personas, '{}') loop
        v_detalles := '[]'::jsonb;
        for v_curso in
            select distinct on (cp.curso_id) cp.curso_id, c.nombre, cp.orden
            from public.cursos_programados cp
            join public.cursos c on c.id = cp.curso_id
            where cp.grupo_id = p_grupo_id
            order by cp.curso_id, cp.orden
        loop
            select * into v_ult from (
                select h.id, h.fecha_curso as fecha, h.fecha_vencimiento as vence, false as formal,
                    (coalesce(nullif(trim(h.no_aprobado_1), ''), '0') <> '0'
                        or coalesce(nullif(trim(h.no_aprobado_2), ''), '0') <> '0'
                        or coalesce(nullif(trim(h.no_aprobado_3), ''), '0') <> '0') as no_aprobado,
                    'Histórico Excel (sin PDF verificado)' as origen
                from public.capacitaciones_historicas h
                where h.persona_id = v_persona and h.curso_id = v_curso.curso_id
                union all
                select r.id, r.fecha_acreditacion, r.fecha_vencimiento, true, false, 'Resultado acreditado en PISApp'
                from public.resultados_capacitacion r
                join public.inscripciones i on i.id = r.inscripcion_id
                join public.cursos_programados cp on cp.id = i.curso_programado_id
                where r.acreditado and i.persona_id = v_persona and cp.curso_id = v_curso.curso_id
            ) a
            order by a.fecha desc nulls last, a.formal desc, a.id desc
            limit 1;

            if v_ult.id is null then
                v_det := public._clasificar_fechas(null, null, v_hoy, 30, false, false);
            else
                v_det := public._clasificar_fechas(v_ult.fecha, v_ult.vence, v_hoy, 30, v_ult.no_aprobado, true);
            end if;
            v_det := v_det || jsonb_build_object(
                'curso', v_curso.nombre,
                'origen', coalesce(v_ult.origen, 'Sin antecedente para este curso'),
                'orden', v_curso.orden);
            v_detalles := v_detalles || jsonb_build_array(v_det);
            v_ult := null;
        end loop;

        v_n := jsonb_array_length(v_detalles);
        if v_n = 0 then
            continue;
        end if;

        select coalesce(jsonb_agg(d order by
            case d ->> 'clave' when 'revisar' then 0 when 'vencido' then 1 when 'proximo' then 2
                when 'sin_vencimiento' then 3 when 'sin_historial' then 4 when 'vigente' then 5 else 99 end,
            (d ->> 'orden')::int), '[]'::jsonb)
        into v_detalles
        from jsonb_array_elements(v_detalles) d;

        v_principal := v_detalles -> 0;
        select bool_and(d ->> 'clave' in ('vigente', 'proximo')), bool_and(d ->> 'clave' in ('vencido', 'sin_historial'))
        into v_rec, v_ini
        from jsonb_array_elements(v_detalles) d;

        v_salida := v_salida || jsonb_build_object(v_persona::text, jsonb_build_object(
            'clave', v_principal ->> 'clave',
            'resumen', case when v_n = 1 then v_principal ->> 'etiqueta'
                else (v_principal ->> 'etiqueta') || ' · ' || v_n || ' cursos revisados' end,
            'detalles', v_detalles,
            'estados', (select string_agg(distinct d ->> 'clave', ',') from jsonb_array_elements(v_detalles) d),
            'cumple_para_recurrente', coalesce(v_rec, false),
            'cumple_para_inicial', coalesce(v_ini, false)));
    end loop;
    return v_salida;
end;
$$;

-- Candidatos para agregar al grupo (GrupoController@show)
create or replace function public.grupo_candidatos(p_grupo_id bigint) returns jsonb
language plpgsql stable security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_grupo public.grupos%rowtype;
    v_modalidad text;
    v_es_rec boolean;
    v_es_ini boolean;
    v_hay_cursos boolean;
    v_ids bigint[];
    v_eval jsonb;
begin
    select * into v_grupo from public.grupos where id = p_grupo_id;
    if v_grupo.id is null then
        raise exception using errcode = 'P0002', message = 'El grupo no existe.';
    end if;
    select upper(trim(nombre)) into v_modalidad from public.modalidades_capacitacion where id = v_grupo.modalidad_capacitacion_id;
    v_es_rec := v_modalidad = 'RECURRENTE';
    v_es_ini := v_modalidad = 'INICIAL';
    v_hay_cursos := exists (select 1 from public.cursos_programados where grupo_id = p_grupo_id);

    select coalesce(array_agg(p.id), '{}') into v_ids
    from public.personas p
    join public.vista_adscripcion_actual a on a.persona_id = p.id and a.perfil_id is not null
    where p.activo
      and not exists (select 1 from public.participantes_grupo pg where pg.grupo_id = p_grupo_id and pg.persona_id = p.id);

    v_eval := public._evaluar_candidatos(p_grupo_id, v_ids,
        case when v_es_rec or v_es_ini then v_grupo.fecha_inicio end);

    return coalesce((
        select jsonb_agg(jsonb_build_object(
            'id', p.id,
            'nombre', trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)),
            'nombres', p.nombres,
            'apellido_paterno', p.apellido_paterno,
            'apellido_materno', p.apellido_materno,
            'curp', p.curp,
            'numero_empleado', p.numero_empleado,
            'matricula_gn', p.matricula_gn,
            'tipo', tp.nombre,
            'organizacion', o.nombre,
            'perfil', pf.nombre,
            'perfil_id', a.perfil_id,
            'evaluacion', v_eval -> p.id::text
        ) order by p.apellido_paterno, p.apellido_materno nulls first, p.nombres, p.id)
        from public.personas p
        join public.vista_adscripcion_actual a on a.persona_id = p.id
        left join public.tipos_personal tp on tp.id = p.tipo_personal_id
        left join public.organizaciones o on o.id = a.organizacion_id
        left join public.perfiles pf on pf.id = a.perfil_id
        where p.id = any (v_ids)
          and (
              not (v_es_rec or v_es_ini)
              or (v_hay_cursos and v_grupo.fecha_inicio is not null
                  and a.perfil_id = v_grupo.perfil_grupo_id
                  and coalesce(((v_eval -> p.id::text) ->>
                      case when v_es_rec then 'cumple_para_recurrente' else 'cumple_para_inicial' end)::boolean, false))
          )
    ), '[]'::jsonb);
end;
$$;

-- ---------------------------------------------------------------------
-- Alta de participantes con sus inscripciones
-- (VerificarAltasGrupo + ParticipanteGrupoController@store)
-- ---------------------------------------------------------------------
create or replace function public.agregar_participantes(p_grupo_id bigint, p_personas bigint[]) returns integer
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_grupo public.grupos%rowtype;
    v_plan public.planes_formacion%rowtype;
    v_modalidad text;
    v_ids bigint[];
    v_activos integer;
    v_disponibles integer;
    v_persona record;
    v_eval jsonb;
    v_ocupados text;
    v_cp record;
    v_req jsonb;
    v_requeridos jsonb;
    v_cod text;
    v_mod_id bigint;
    v_estado text;
    v_nombre_curso text;
    v_perfil bigint;
begin
    select array_agg(distinct x) into v_ids from unnest(coalesce(p_personas, '{}')) x where x > 0;
    if v_ids is null or cardinality(v_ids) = 0 then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array('Selecciona al menos una persona.')));
    end if;
    if cardinality(v_ids) > 500 then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array('Selecciona como máximo 500 personas a la vez.')));
    end if;

    select * into v_grupo from public.grupos where id = p_grupo_id for update;
    if v_grupo.id is null then
        raise exception using errcode = 'P0002', message = 'El grupo no existe.';
    end if;
    if v_grupo.estado <> 'programado' then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array('Solo puedes inscribir participantes en un grupo programado.')));
    end if;
    select * into v_plan from public.planes_formacion where id = v_grupo.plan_formacion_id;
    if v_plan.id is null or v_plan.modalidad_capacitacion_id <> v_grupo.modalidad_capacitacion_id or v_plan.perfil_id <> v_grupo.perfil_grupo_id then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array(
            'El perfil o la modalidad del grupo no coinciden con su plan de formación. Revisa la configuración.')));
    end if;

    select count(*) into v_activos from public.participantes_grupo where grupo_id = p_grupo_id and estado = 'activo';
    v_disponibles := greatest(0, greatest(1, v_grupo.cupo_maximo) - v_activos);
    if cardinality(v_ids) > v_disponibles then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array(
            'No hay cupo suficiente. El grupo tiene ' || v_disponibles || ' lugar(es) disponible(s).')));
    end if;
    if exists (select 1 from public.participantes_grupo where grupo_id = p_grupo_id and persona_id = any (v_ids)) then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array(
            'Una o más personas seleccionadas ya están registradas en este grupo.')));
    end if;
    if (select count(*) from public.personas where id = any (v_ids)) <> cardinality(v_ids) then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array('Alguna persona seleccionada no existe en PISApp.')));
    end if;
    if exists (
        select 1 from public.personas p
        left join public.vista_adscripcion_actual a on a.persona_id = p.id
        where p.id = any (v_ids)
          and (not p.activo or a.id is null or a.perfil_id is distinct from v_grupo.perfil_grupo_id)
    ) then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array(
            'Una persona está inactiva o no corresponde al perfil del grupo. Revisa los participantes seleccionados.')));
    end if;

    select upper(trim(nombre)) into v_modalidad from public.modalidades_capacitacion where id = v_grupo.modalidad_capacitacion_id;
    if v_modalidad in ('RECURRENTE', 'INICIAL') then
        if v_grupo.fecha_inicio is null or not exists (select 1 from public.cursos_programados where grupo_id = p_grupo_id) then
            perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                case when v_modalidad = 'RECURRENTE'
                    then 'Este grupo recurrente necesita fecha de inicio y cursos programados antes de inscribir.'
                    else 'El grupo inicial requiere fecha de inicio y cursos programados antes de inscribir.' end)));
        end if;
        v_eval := public._evaluar_candidatos(p_grupo_id, v_ids, v_grupo.fecha_inicio);
        if exists (
            select 1 from unnest(v_ids) x
            where not coalesce(((v_eval -> x::text) ->>
                case when v_modalidad = 'RECURRENTE' then 'cumple_para_recurrente' else 'cumple_para_inicial' end)::boolean, false)
        ) then
            perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                case when v_modalidad = 'RECURRENTE'
                    then 'Hay personas sin vigencia valida para todos los cursos recurrentes de este grupo en la fecha prevista de inicio. Revisa su expediente antes de inscribirlas.'
                    else 'Hay personas con cursos vigentes, fechas dudosas o antecedentes sin vencimiento. No se consideran candidatas INICIALES para todo el plan. Revisa su expediente.' end)));
        end if;
    end if;

    -- Personas que ya están en otro grupo programado o en curso
    select string_agg(distinct trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)), ', ')
    into v_ocupados
    from public.participantes_grupo pg
    join public.grupos g on g.id = pg.grupo_id
    join public.personas p on p.id = pg.persona_id
    where pg.persona_id = any (v_ids) and pg.estado = 'activo'
      and g.estado in ('programado', 'en_curso') and g.id <> p_grupo_id;
    if v_ocupados is not null then
        perform public._validar(jsonb_build_object('personas', jsonb_build_array(
            'No es posible agregar a una o más personas porque ya pertenecen a otro grupo programado o en curso: ' || v_ocupados || '.')));
    end if;

    for v_persona in
        select p.id, trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)) as nombre, a.perfil_id
        from public.personas p
        join public.vista_adscripcion_actual a on a.persona_id = p.id
        where p.id = any (v_ids)
    loop
        v_perfil := v_persona.perfil_id;
        if v_perfil is null then
            perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                'La persona "' || v_persona.nombre || '" no tiene un perfil actual asignado.')));
        end if;

        insert into public.participantes_grupo (grupo_id, persona_id, perfil_persona_id, fecha_ingreso, estado)
        values (p_grupo_id, v_persona.id, v_perfil, public.hoy(), 'activo');
        -- CapacitacionService::cursosRequeridos de la persona
        v_requeridos := public.persona_cursos_requeridos(v_persona.id);

        for v_cp in
            select cp.id, cp.curso_id, c.nombre from public.cursos_programados cp
            join public.cursos c on c.id = cp.curso_id
            where cp.grupo_id = p_grupo_id order by cp.orden
        loop
            select r into v_req
            from jsonb_array_elements(v_requeridos) r
            where (r ->> 'curso_id')::bigint = v_cp.curso_id
            limit 1;
            v_nombre_curso := coalesce(v_req ->> 'curso', v_cp.nombre);
            if v_req is null then
                perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                    'La persona "' || v_persona.nombre || '" no es compatible actualmente con el curso "' || v_cp.nombre || '" del grupo.')));
            end if;
            if not coalesce((v_req ->> 'elegible_escolaridad')::boolean, false) then
                perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                    'La persona "' || v_persona.nombre || '" no cumple la escolaridad mínima requerida para el curso "' || v_nombre_curso || '".')));
            end if;
            v_cod := upper(trim(coalesce(v_req ->> 'modalidad_sugerida', '')));
            select id into v_mod_id from public.modalidades_capacitacion where activo and upper(trim(codigo)) = v_cod;
            if v_mod_id is null then
                perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                    'No fue posible determinar la modalidad de capacitación para "' || v_persona.nombre || '" en uno de los cursos del grupo.')));
            end if;
            -- La modalidad calculada debe coincidir con la modalidad única del grupo
            if v_mod_id <> v_grupo.modalidad_capacitacion_id then
                perform public._validar(jsonb_build_object('personas', jsonb_build_array(
                    'La modalidad calculada de una inscripción no coincide con la modalidad única del grupo. No se guardaron esas inscripciones.')));
            end if;
            v_estado := trim(coalesce(v_req ->> 'estado', ''));
            insert into public.inscripciones (
                persona_id, curso_programado_id, modalidad_capacitacion_id, elegible,
                motivo_elegibilidad, motivo_modalidad, fecha_inscripcion, estado)
            values (
                v_persona.id, v_cp.id, v_mod_id, true,
                'Participante activo, con perfil actual y escolaridad compatible con el curso.',
                left('Modalidad ' || v_cod || ' calculada automáticamente para el curso "' || v_nombre_curso
                    || '" según el historial vigente de la persona'
                    || case when v_estado <> '' then ' (estado: ' || v_estado || ').' else '.' end, 255),
                now(), 'inscrito')
            on conflict (persona_id, curso_programado_id) do nothing;
            v_req := null;
            v_mod_id := null;
        end loop;
    end loop;

    return cardinality(v_ids);
end;
$$;

-- ParticipanteGrupoController@retirar
create or replace function public.retirar_participante(p_participante_id bigint, p_motivo text) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_part public.participantes_grupo%rowtype;
    v_grupo public.grupos%rowtype;
    v_motivo text := trim(coalesce(p_motivo, ''));
begin
    if v_motivo = '' then
        perform public._validar(jsonb_build_object('motivo_retiro', jsonb_build_array('Indica el motivo del retiro.')));
    elsif char_length(v_motivo) < 5 then
        perform public._validar(jsonb_build_object('motivo_retiro', jsonb_build_array('El motivo del retiro debe tener al menos 5 caracteres.')));
    elsif char_length(v_motivo) > 255 then
        perform public._validar(jsonb_build_object('motivo_retiro', jsonb_build_array('El motivo del retiro no puede superar 255 caracteres.')));
    end if;
    select * into v_part from public.participantes_grupo where id = p_participante_id for update;
    if v_part.id is null then
        raise exception using errcode = 'P0002', message = 'El participante no existe.';
    end if;
    select * into v_grupo from public.grupos where id = v_part.grupo_id for update;
    if v_grupo.estado <> 'programado' then
        perform public._validar(jsonb_build_object('motivo_retiro', jsonb_build_array('Solo se pueden retirar participantes antes de iniciar el grupo.')));
    end if;
    if v_part.estado <> 'activo' then
        perform public._validar(jsonb_build_object('motivo_retiro', jsonb_build_array('Este participante ya no se encuentra activo en el grupo.')));
    end if;
    update public.participantes_grupo set estado = 'retirado', motivo_retiro = v_motivo where id = v_part.id;
    update public.inscripciones set estado = 'cancelada',
        observaciones = 'Inscripción cancelada por retiro del participante del grupo.'
    where persona_id = v_part.persona_id and estado = 'inscrito'
      and curso_programado_id in (select id from public.cursos_programados where grupo_id = v_grupo.id);
end;
$$;

-- ---------------------------------------------------------------------
-- Elegibilidad de instructores (ElegibilidadInstructorService::evaluar)
-- ---------------------------------------------------------------------
create or replace function public._aeropuerto_curso(p_cp_id bigint) returns text
language sql stable security definer set search_path = public as $$
    select upper(trim(coalesce(nullif(trim(g.lugar), ''), cp.lugar, '')))
    from public.cursos_programados cp join public.grupos g on g.id = cp.grupo_id
    where cp.id = p_cp_id
$$;

create or replace function public._evaluar_instructor(p_cp_id bigint, p_instructor_id bigint, p_aeropuerto text)
returns jsonb language plpgsql stable security definer set search_path = public as $$
declare
    v_cp public.cursos_programados%rowtype;
    v_aero text := upper(trim(coalesce(p_aeropuerto, '')));
    v_rel public.instructor_curso%rowtype;
    v_nivel record;
    v_cert boolean := false;
    v_hay_niveles boolean := false;
begin
    select * into v_cp from public.cursos_programados where id = p_cp_id;
    if coalesce(p_instructor_id, 0) <= 0 or v_aero = '' then
        return jsonb_build_object('elegible', false, 'estado', 'PARAMETROS_INVALIDOS');
    end if;
    if v_cp.fecha_inicio is null or v_cp.fecha_fin is null then
        return jsonb_build_object('elegible', false, 'estado', 'CURSO_SIN_FECHAS');
    end if;
    if v_cp.fecha_fin < v_cp.fecha_inicio then
        return jsonb_build_object('elegible', false, 'estado', 'FECHAS_INVALIDAS');
    end if;
    if not exists (select 1 from public.instructores where id = p_instructor_id and activo) then
        return jsonb_build_object('elegible', false, 'estado', 'INSTRUCTOR_INACTIVO');
    end if;
    select * into v_rel from public.instructor_curso
    where instructor_id = p_instructor_id and curso_id = v_cp.curso_id and activo limit 1;
    if v_rel.id is null then
        return jsonb_build_object('elegible', false, 'estado', 'CURSO_NO_HABILITADO');
    end if;
    if v_rel.fecha_autorizacion is not null and v_rel.fecha_autorizacion > v_cp.fecha_inicio then
        return jsonb_build_object('elegible', false, 'estado', 'AUTORIZACION_CURSO_NO_VIGENTE');
    end if;
    if v_rel.fecha_vencimiento is not null and v_rel.fecha_vencimiento < v_cp.fecha_fin then
        return jsonb_build_object('elegible', false, 'estado', 'AUTORIZACION_CURSO_VENCIDA');
    end if;

    for v_nivel in
        select n.id, n.codigo from public.curso_nivel_avsec cn
        join public.niveles_avsec n on n.id = cn.nivel_avsec_id
        where cn.curso_id = v_cp.curso_id and cn.activo and n.activo
        order by n.id
    loop
        v_hay_niveles := true;
        if not exists (
            select 1 from public.certificaciones_instructor
            where instructor_id = p_instructor_id and nivel_avsec = v_nivel.codigo and activo
              and fecha_inicio_vigencia is not null and fecha_vencimiento is not null
              and fecha_inicio_vigencia <= v_cp.fecha_inicio and fecha_vencimiento >= v_cp.fecha_fin
        ) then
            continue;
        end if;
        v_cert := true;
        if exists (
            select 1 from public.autorizaciones_aeroportuarias_instructor
            where instructor_id = p_instructor_id and nivel_avsec_id = v_nivel.id and upper(aeropuerto) = v_aero
              and estado = 'VERIFICADA' and tipo_documento = 'AUTORIZACION_AFAC_COMPARTIDA'
              and fecha_inicio is not null and fecha_vencimiento is not null
              and fecha_inicio <= v_cp.fecha_inicio and fecha_vencimiento >= v_cp.fecha_fin
        ) then
            return jsonb_build_object('elegible', true, 'estado', 'ELEGIBLE', 'nivel_avsec', v_nivel.codigo,
                'fuente_habilitacion', 'DOCUMENTAL_VERIFICADA', 'documentos_verificados', true);
        end if;
        if exists (
            select 1 from public.habilitaciones_instructor
            where instructor_id = p_instructor_id and curso_id = v_cp.curso_id and upper(aeropuerto) = v_aero
              and estado = 'APROBADA' and tipo_habilitacion = 'ADMINISTRATIVA_INTERNA'
              and aprobado_por is not null and fecha_aprobacion is not null
              and fecha_inicio is not null and fecha_vencimiento is not null
              and fecha_inicio <= v_cp.fecha_inicio and fecha_vencimiento >= v_cp.fecha_fin
        ) then
            return jsonb_build_object('elegible', true, 'estado', 'ELEGIBLE', 'nivel_avsec', v_nivel.codigo,
                'fuente_habilitacion', 'ADMINISTRATIVA_INTERNA', 'documentos_verificados', false);
        end if;
    end loop;

    if not v_hay_niveles then
        return jsonb_build_object('elegible', false, 'estado', 'CURSO_SIN_CLASIFICACION_AVSEC');
    end if;
    if not v_cert then
        return jsonb_build_object('elegible', false, 'estado', 'SIN_CERTIFICACION_AVSEC_VIGENTE');
    end if;
    return jsonb_build_object('elegible', false, 'estado', 'SIN_HABILITACION_VIGENTE');
end;
$$;

-- El instructor ya imparte otro curso el mismo día o tiene otro curso sin horario en el periodo
create or replace function public._instructor_tiene_conflicto(p_instructor_id bigint, p_cp_id bigint)
returns boolean language sql stable security definer set search_path = public as $$
    select exists (
        select 1
        from public.sesiones_curso propia
        join public.sesiones_curso sc on sc.fecha = propia.fecha
        join public.cursos_programados cp on cp.id = sc.curso_programado_id
        where propia.curso_programado_id = p_cp_id
          and sc.curso_programado_id <> p_cp_id
          and (sc.instructor_id = p_instructor_id or cp.instructor_id = p_instructor_id)
          and sc.estado not in ('cancelada', 'cancelado')
          and cp.estado not in ('cancelada', 'cancelado')
    ) or exists (
        select 1
        from public.cursos_programados otro, public.cursos_programados este
        where este.id = p_cp_id
          and otro.instructor_id = p_instructor_id and otro.id <> p_cp_id
          and not exists (select 1 from public.sesiones_curso s where s.curso_programado_id = otro.id)
          and otro.fecha_inicio is not null and otro.fecha_fin is not null
          and otro.estado not in ('cancelado', 'cancelada')
          and otro.fecha_inicio <= este.fecha_fin and otro.fecha_fin >= este.fecha_inicio
    )
$$;

-- Instructores autorizados para el curso con su evaluación (gestión de instructores)
create or replace function public.instructores_para_curso(p_cp_id bigint) returns jsonb
language plpgsql stable security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_aero text := public._aeropuerto_curso(p_cp_id);
    v_tiene_sesiones boolean := exists (select 1 from public.sesiones_curso where curso_programado_id = p_cp_id);
begin
    return coalesce((
        select jsonb_agg(x order by (x ->> 'disponible')::boolean desc, x ->> 'nombre')
        from (
            select jsonb_build_object(
                'id', i.id,
                'nombre', public.nombre_instructor(i.id),
                'evaluacion', e.ev,
                'conflicto', c.conflicto,
                'disponible', coalesce((e.ev ->> 'elegible')::boolean, false) and v_tiene_sesiones and not c.conflicto
            ) as x
            from public.instructores i
            join public.instructor_curso ic on ic.instructor_id = i.id and ic.activo
            join public.cursos_programados cp on cp.id = p_cp_id and cp.curso_id = ic.curso_id
            cross join lateral (select public._evaluar_instructor(p_cp_id, i.id, v_aero) as ev) e
            cross join lateral (select public._instructor_tiene_conflicto(i.id, p_cp_id) as conflicto) c
            where i.activo
        ) t
    ), '[]'::jsonb);
end;
$$;

create or replace function public._validar_grupo_programado(p_cp_id bigint, p_campo text)
returns public.cursos_programados language plpgsql security definer set search_path = public as $$
declare
    v_cp public.cursos_programados%rowtype;
    v_estado text;
begin
    select * into v_cp from public.cursos_programados where id = p_cp_id for update;
    if v_cp.id is null then
        raise exception using errcode = 'P0002', message = 'El curso programado no existe.';
    end if;
    select estado into v_estado from public.grupos where id = v_cp.grupo_id for update;
    if v_estado <> 'programado' then
        perform public._validar(jsonb_build_object(p_campo, jsonb_build_array('Solo se pueden modificar grupos programados.')));
    end if;
    return v_cp;
end;
$$;

-- Asignación automática tras guardar el horario (AsignadorAutomaticoInstructorService)
create or replace function public._asignar_instructor_automatico(p_cp_id bigint) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_cp public.cursos_programados%rowtype;
    v_aero text := public._aeropuerto_curso(p_cp_id);
    v_cand record;
begin
    select * into v_cp from public.cursos_programados where id = p_cp_id for update;
    if v_aero is null or v_aero = '' then
        return jsonb_build_object('asignado', false, 'estado', 'PARAMETROS_INVALIDOS');
    end if;
    if v_cp.instructor_id is not null then
        return jsonb_build_object('asignado', false, 'estado', 'CURSO_YA_TIENE_INSTRUCTOR');
    end if;
    if v_cp.estado <> 'programado' then
        return jsonb_build_object('asignado', false, 'estado', 'CURSO_NO_PROGRAMADO');
    end if;
    if not exists (select 1 from public.sesiones_curso where curso_programado_id = p_cp_id) then
        return jsonb_build_object('asignado', false, 'estado', 'CURSO_SIN_SESIONES');
    end if;
    for v_cand in
        select i.id from public.instructores i
        join public.instructor_curso ic on ic.instructor_id = i.id and ic.activo and ic.curso_id = v_cp.curso_id
        where i.activo
        order by i.id
        for update of i
    loop
        if not coalesce((public._evaluar_instructor(p_cp_id, v_cand.id, v_aero) ->> 'elegible')::boolean, false) then
            continue;
        end if;
        if public._instructor_tiene_conflicto(v_cand.id, p_cp_id) then
            continue;
        end if;
        update public.cursos_programados set instructor_id = v_cand.id where id = p_cp_id;
        update public.sesiones_curso set instructor_id = v_cand.id where curso_programado_id = p_cp_id;
        return jsonb_build_object('asignado', true, 'estado', 'ASIGNADO', 'instructor_id', v_cand.id,
            'instructor_nombre', public.nombre_instructor(v_cand.id));
    end loop;
    return jsonb_build_object('asignado', false, 'estado', 'SIN_INSTRUCTOR_ELEGIBLE');
end;
$$;

-- ---------------------------------------------------------------------
-- Horario manual de un curso programado (CursoProgramadoController@guardarHorario)
-- p_sesiones: [{fecha:'aaaa-mm-dd', hora_inicio:'hh:mm', hora_fin:'hh:mm'}]
-- ---------------------------------------------------------------------
create or replace function public.guardar_horario(p_cp_id bigint, p_sesiones jsonb) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_cp public.cursos_programados%rowtype := public._validar_grupo_programado(p_cp_id, 'sesiones');
    v_grupo public.grupos%rowtype;
    v_duracion integer;
    v_esperadas date[];
    v_recibidas date[] := '{}';
    v_s jsonb;
    v_i integer := 0;
    v_fecha date;
    v_ini time;
    v_fin time;
    v_total integer := 0;
    v_asignacion jsonb;
begin
    select * into v_grupo from public.grupos where id = v_cp.grupo_id;
    if v_cp.fecha_inicio is null or v_cp.fecha_fin is null then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array('Primero debes registrar las fechas del curso.')));
    end if;
    if jsonb_typeof(p_sesiones) is distinct from 'array' or jsonb_array_length(p_sesiones) = 0 then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array('Captura al menos una sesión.')));
    end if;
    v_duracion := public._duracion_minutos(v_grupo.modalidad_capacitacion_id, v_cp.curso_id);
    if v_duracion is null then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array(
            'Este curso todavía no tiene una duración confirmada para su modalidad.')));
    end if;
    if v_cp.fecha_inicio > v_cp.fecha_fin then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array('La fecha final es anterior a la inicial.')));
    end if;
    if v_cp.fecha_fin - v_cp.fecha_inicio > 365 then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array('El periodo del curso es demasiado extenso.')));
    end if;
    v_esperadas := public._fechas_habiles(v_cp.fecha_inicio, v_cp.fecha_fin);
    if cardinality(v_esperadas) = 0 then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array('El curso no tiene días hábiles disponibles.')));
    end if;

    for v_s in select * from jsonb_array_elements(p_sesiones) loop
        if coalesce(v_s ->> 'fecha', '') !~ '^\d{4}-\d{2}-\d{2}$'
            or coalesce(v_s ->> 'hora_inicio', '') !~ '^\d{2}:\d{2}$'
            or coalesce(v_s ->> 'hora_fin', '') !~ '^\d{2}:\d{2}$' then
            perform public._validar(jsonb_build_object('sesiones.' || v_i, jsonb_build_array('Captura la fecha y el horario completo de cada sesión.')));
        end if;
        v_fecha := (v_s ->> 'fecha')::date;
        v_ini := (v_s ->> 'hora_inicio')::time;
        v_fin := (v_s ->> 'hora_fin')::time;
        if not (v_fecha = any (v_esperadas)) then
            perform public._validar(jsonb_build_object('sesiones.' || v_i || '.fecha', jsonb_build_array('La fecha no pertenece a los días hábiles del curso.')));
        end if;
        if v_fecha = any (v_recibidas) then
            perform public._validar(jsonb_build_object('sesiones.' || v_i || '.fecha', jsonb_build_array('Ya registraste una sesión para este día.')));
        end if;
        v_recibidas := v_recibidas || v_fecha;
        if v_fin <= v_ini then
            perform public._validar(jsonb_build_object('sesiones.' || v_i || '.hora_fin', jsonb_build_array('La hora de término debe ser posterior al inicio.')));
        end if;
        v_total := v_total + (extract(epoch from (v_fin - v_ini)) / 60)::integer;
        v_i := v_i + 1;
    end loop;

    if cardinality(v_recibidas) <> cardinality(v_esperadas) then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array('Debes registrar una sesión para cada día hábil del curso.')));
    end if;
    if v_total <> v_duracion then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array(
            'La duración capturada es de ' || public._formatear_duracion(v_total) || ', pero el curso requiere '
            || public._formatear_duracion(v_duracion) || '. Revisa los horarios antes de guardar.')));
    end if;

    -- Empalmes con otros cursos del mismo grupo
    select (s ->> 'fecha')::date into v_fecha
    from jsonb_array_elements(p_sesiones) s
    where exists (
        select 1 from public.sesiones_curso sc
        join public.cursos_programados cp on cp.id = sc.curso_programado_id
        where cp.grupo_id = v_cp.grupo_id and cp.id <> v_cp.id
          and sc.fecha = (s ->> 'fecha')::date
          and sc.hora_inicio < (s ->> 'hora_fin')::time and sc.hora_fin > (s ->> 'hora_inicio')::time
          and sc.estado not in ('cancelada', 'cancelado')
    )
    limit 1;
    if found then
        perform public._validar(jsonb_build_object('sesiones', jsonb_build_array(
            'Existe un empalme con otro curso del mismo grupo el día ' || to_char(v_fecha, 'YYYY-MM-DD') || '.')));
    end if;

    delete from public.sesiones_curso where curso_programado_id = v_cp.id;
    insert into public.sesiones_curso (curso_programado_id, instructor_id, fecha, hora_inicio, hora_fin, lugar, estado)
    select v_cp.id, null, (s ->> 'fecha')::date, (s ->> 'hora_inicio')::time, (s ->> 'hora_fin')::time,
        coalesce(nullif(v_cp.lugar, ''), v_grupo.lugar), 'programada'
    from jsonb_array_elements(p_sesiones) s
    order by (s ->> 'fecha')::date;
    update public.cursos_programados set instructor_id = null where id = v_cp.id;

    v_asignacion := public._asignar_instructor_automatico(v_cp.id);
    return v_asignacion || jsonb_build_object('total_minutos', v_total, 'duracion', public._formatear_duracion(v_total));
end;
$$;

-- CursoProgramadoController@asignarInstructor
create or replace function public.asignar_instructor(p_cp_id bigint, p_instructor_id bigint) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_cp public.cursos_programados%rowtype := public._validar_grupo_programado(p_cp_id, 'instructor_id');
    v_grupo public.grupos%rowtype;
    v_duracion integer;
    v_total integer;
    v_ev jsonb;
    v_fecha date;
begin
    select * into v_grupo from public.grupos where id = v_cp.grupo_id;
    if p_instructor_id is null or not exists (select 1 from public.instructores where id = p_instructor_id) then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('Selecciona un instructor válido.')));
    end if;
    if v_cp.fecha_inicio is null or v_cp.fecha_fin is null then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('Primero debes establecer las fechas del curso.')));
    end if;
    if not exists (select 1 from public.sesiones_curso where curso_programado_id = p_cp_id) then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('Primero debes guardar el horario del curso.')));
    end if;
    v_duracion := public._duracion_minutos(v_grupo.modalidad_capacitacion_id, v_cp.curso_id);
    if v_duracion is null then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'Este curso todavía no tiene una duración confirmada para su modalidad.')));
    end if;
    if exists (select 1 from public.sesiones_curso where curso_programado_id = p_cp_id and hora_fin <= hora_inicio) then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('Existe una sesión con horario inválido.')));
    end if;
    select coalesce(sum(extract(epoch from (hora_fin - hora_inicio)) / 60), 0)::integer into v_total
    from public.sesiones_curso where curso_programado_id = p_cp_id;
    if v_total <> v_duracion then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'Las sesiones no cumplen con la duración establecida para este curso.')));
    end if;
    perform 1 from public.instructores where id = p_instructor_id and activo for update;
    if not found then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('El instructor seleccionado no está activo.')));
    end if;
    v_ev := public._evaluar_instructor(p_cp_id, p_instructor_id, public._aeropuerto_curso(p_cp_id));
    if not coalesce((v_ev ->> 'elegible')::boolean, false) then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'El instructor no cumple los requisitos de habilitación para este curso y aeropuerto. Motivo: ' || (v_ev ->> 'estado') || '.')));
    end if;

    select propia.fecha into v_fecha
    from public.sesiones_curso propia
    join public.sesiones_curso sc on sc.fecha = propia.fecha
    join public.cursos_programados cp on cp.id = sc.curso_programado_id
    where propia.curso_programado_id = p_cp_id and sc.curso_programado_id <> p_cp_id
      and (sc.instructor_id = p_instructor_id or cp.instructor_id = p_instructor_id)
      and sc.estado not in ('cancelada', 'cancelado') and cp.estado not in ('cancelada', 'cancelado')
    order by propia.fecha
    limit 1;
    if found then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'El instructor ya tiene otro curso asignado el día ' || to_char(v_fecha, 'DD/MM/YYYY')
            || '. No puede impartir dos cursos diferentes el mismo día.')));
    end if;
    if public._instructor_tiene_conflicto(p_instructor_id, p_cp_id) then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'El instructor tiene otro curso sin horario detallado durante estas fechas.')));
    end if;

    update public.cursos_programados set instructor_id = p_instructor_id where id = p_cp_id;
    update public.sesiones_curso set instructor_id = p_instructor_id where curso_programado_id = p_cp_id;
end;
$$;

-- CursoProgramadoController@aprobarHabilitacionInstructor
create or replace function public.aprobar_habilitacion_instructor(p_cp_id bigint, p_instructor_id bigint) returns text
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_cp public.cursos_programados%rowtype := public._validar_grupo_programado(p_cp_id, 'instructor_id');
    v_aero text := public._aeropuerto_curso(p_cp_id);
    v_ev jsonb;
    v_existente public.habilitaciones_instructor%rowtype;
begin
    if v_cp.estado <> 'programado' then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('Solo puedes registrar habilitaciones para cursos programados.')));
    end if;
    if v_cp.fecha_inicio is null or v_cp.fecha_fin is null then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('El curso necesita fechas de inicio y fin.')));
    end if;
    if v_cp.fecha_fin < v_cp.fecha_inicio then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('El periodo del curso no es válido.')));
    end if;
    if coalesce(v_aero, '') = '' then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('No está definido el aeropuerto para esta programación.')));
    end if;
    perform 1 from public.instructores where id = p_instructor_id and activo for update;
    if not found then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array('El instructor no está activo.')));
    end if;
    v_ev := public._evaluar_instructor(p_cp_id, p_instructor_id, v_aero);
    if coalesce((v_ev ->> 'elegible')::boolean, false) then
        return 'El instructor ya cumple los requisitos de elegibilidad para este curso.';
    end if;
    if v_ev ->> 'estado' <> 'SIN_HABILITACION_VIGENTE' then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'No es posible habilitar al instructor porque tiene otro requisito pendiente. Motivo: ' || (v_ev ->> 'estado') || '.')));
    end if;

    select * into v_existente from public.habilitaciones_instructor
    where instructor_id = p_instructor_id and curso_id = v_cp.curso_id and upper(aeropuerto) = v_aero
      and tipo_habilitacion = 'ADMINISTRATIVA_INTERNA'
    order by id limit 1 for update;
    if v_existente.id is not null and v_existente.estado = 'APROBADA' then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'Ya existe una habilitación interna aprobada para este instructor, curso y aeropuerto, pero no cubre el periodo solicitado. Debe revisarse antes de continuar.')));
    end if;
    if v_existente.id is not null then
        update public.habilitaciones_instructor set
            fecha_inicio = v_cp.fecha_inicio, fecha_vencimiento = v_cp.fecha_fin, estado = 'APROBADA',
            aprobado_por = v_admin.id, fecha_aprobacion = now(),
            observaciones = 'Confirmación administrativa realizada en PISApp para el periodo del curso. No modifica ni verifica documentos oficiales AFAC/AIFA.'
        where id = v_existente.id;
    else
        insert into public.habilitaciones_instructor (
            instructor_id, curso_id, aeropuerto, tipo_habilitacion, estado, fecha_inicio, fecha_vencimiento,
            aprobado_por, fecha_aprobacion, observaciones)
        values (
            p_instructor_id, v_cp.curso_id, v_aero, 'ADMINISTRATIVA_INTERNA', 'APROBADA', v_cp.fecha_inicio, v_cp.fecha_fin,
            v_admin.id, now(),
            'Confirmación administrativa realizada en PISApp para el periodo del curso. No modifica ni verifica documentos oficiales AFAC/AIFA.');
    end if;
    return 'Habilitación administrativa registrada. Ahora puedes comprobar la disponibilidad del instructor para asignarlo.';
end;
$$;

-- CursoProgramadoController@asignarInstructorAutomatico ("Buscar y asignar automáticamente")
create or replace function public.asignar_instructor_automatico(p_cp_id bigint) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_cp public.cursos_programados%rowtype := public._validar_grupo_programado(p_cp_id, 'instructor_id');
    v_grupo public.grupos%rowtype;
    v_duracion integer;
    v_total integer;
begin
    select * into v_grupo from public.grupos where id = v_cp.grupo_id;
    v_duracion := public._duracion_minutos(v_grupo.modalidad_capacitacion_id, v_cp.curso_id);
    select coalesce(sum(extract(epoch from (hora_fin - hora_inicio)) / 60), 0)::integer into v_total
    from public.sesiones_curso where curso_programado_id = p_cp_id;
    if v_duracion is null or v_total <> v_duracion then
        perform public._validar(jsonb_build_object('instructor_id', jsonb_build_array(
            'Primero registra un horario que cumpla la duración del curso.')));
    end if;
    return public._asignar_instructor_automatico(p_cp_id);
end;
$$;

-- HorariosAutomaticosGrupoController@generar: guarda en una sola transacción los
-- horarios propuestos de los cursos pendientes. Si alguno no es válido, no se guarda ninguno.
-- p_horarios: {"<curso_programado_id>": [{fecha, hora_inicio, hora_fin}, …]}
create or replace function public.guardar_horarios_grupo(p_grupo_id bigint, p_horarios jsonb) returns jsonb
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_item record;
    v_guardados integer := 0;
    v_asignados integer := 0;
    v_res jsonb;
begin
    if jsonb_typeof(p_horarios) is distinct from 'object' or p_horarios = '{}'::jsonb then
        perform public._validar(jsonb_build_object('horarios', jsonb_build_array(
            'No hay cursos pendientes con una propuesta de horario válida.')));
    end if;
    for v_item in select key, value from jsonb_each(p_horarios) order by key loop
        if v_item.key !~ '^\d+$' or not exists (
            select 1 from public.cursos_programados where id = v_item.key::bigint and grupo_id = p_grupo_id) then
            perform public._validar(jsonb_build_object('horarios', jsonb_build_array('Uno de los cursos no pertenece a este grupo.')));
        end if;
        if exists (select 1 from public.sesiones_curso where curso_programado_id = v_item.key::bigint) then
            perform public._validar(jsonb_build_object('horarios', jsonb_build_array(
                'Uno de los cursos ya tiene sesiones registradas; no se reemplazarán.')));
        end if;
        v_res := public.guardar_horario(v_item.key::bigint, v_item.value);
        v_guardados := v_guardados + 1;
        if coalesce((v_res ->> 'asignado')::boolean, false) then
            v_asignados := v_asignados + 1;
        end if;
    end loop;
    return jsonb_build_object('guardados', v_guardados, 'asignados', v_asignados);
end;
$$;
