-- =====================================================================
-- PISApp · Vigencias (VigenciaController@index)
-- Une resultados acreditados, historial importado y certificaciones de
-- instructores. Por persona y curso se conserva el antecedente más reciente.
-- =====================================================================

create or replace view public.vista_vigencias
with (security_invoker = true) as
with normales as (
    select
        'capacitacion-' || r.id as id,
        'capacitacion'::text as tipo,
        'Capacitación'::text as tipo_label,
        p.id as persona_id,
        null::bigint as instructor_id,
        trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)) as nombre,
        c.nombre as concepto,
        c.codigo,
        g.id as grupo_id,
        g.codigo as grupo_codigo,
        r.fecha_acreditacion,
        null::date as fecha_emision,
        r.fecha_vencimiento,
        co.folio,
        null::text as numero_certificacion,
        co.id is not null as tiene_constancia,
        'normal'::text as origen_historial,
        null::bigint as certificacion_id,
        true as activo,
        p.id || '-' || c.id as clave,
        coalesce(extract(epoch from r.fecha_acreditacion::timestamp), 0) * 10 + 1 as orden
    from public.resultados_capacitacion r
    join public.inscripciones i on i.id = r.inscripcion_id
    join public.personas p on p.id = i.persona_id
    join public.cursos_programados cp on cp.id = i.curso_programado_id
    join public.cursos c on c.id = cp.curso_id
    join public.grupos g on g.id = cp.grupo_id
    left join public.constancias co on co.inscripcion_id = i.id
    where r.acreditado
),
historicas as (
    select
        'historica-' || h.id,
        'capacitacion'::text,
        'Capacitación'::text,
        p.id,
        null::bigint,
        trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)),
        c.nombre,
        c.codigo,
        null::bigint,
        null::varchar,
        h.fecha_curso,
        null::date,
        h.fecha_vencimiento,
        h.folio,
        null::text,
        false,
        'historico'::text,
        null::bigint,
        true,
        h.persona_id || '-' || h.curso_id,
        coalesce(extract(epoch from h.fecha_curso::timestamp), 0) * 10
    from public.capacitaciones_historicas h
    join public.personas p on p.id = h.persona_id
    join public.cursos c on c.id = h.curso_id
    where h.fecha_vencimiento between date '2000-01-01' and date '2100-12-31'
      and (h.fecha_curso is null or h.fecha_curso <= public.hoy())
      and (h.fecha_curso is null or h.fecha_vencimiento >= h.fecha_curso)
),
capacitacion as (
    select distinct on (u.clave) u.*
    from (select * from normales union all select * from historicas) u
    order by u.clave, u.orden desc, (u.origen_historial = 'normal') desc, u.id
),
certificaciones as (
    select
        'instructor-' || ci.id,
        'instructor'::text,
        'Instructor'::text,
        null::bigint,
        i.id,
        public.nombre_instructor(i.id),
        'Certificación de instructor'::varchar,
        null::varchar,
        null::bigint,
        null::varchar,
        null::date,
        ci.fecha_emision,
        ci.fecha_vencimiento,
        null::varchar,
        ci.numero_certificacion::text,
        coalesce(ci.archivo_constancia, '') <> '',
        null::text,
        ci.id,
        ci.activo,
        null::text,
        0::numeric
    from public.certificaciones_instructor ci
    join public.instructores i on i.id = ci.instructor_id
),
todas as (
    select * from capacitacion
    union all
    select * from certificaciones
)
select
    t.id,
    t.tipo,
    t.tipo_label,
    t.persona_id,
    t.instructor_id,
    t.nombre,
    t.concepto,
    t.codigo,
    t.grupo_id,
    t.grupo_codigo,
    t.fecha_acreditacion,
    t.fecha_emision,
    t.fecha_vencimiento,
    case when t.fecha_vencimiento is null then null else t.fecha_vencimiento - public.hoy() end as dias_restantes,
    case
        when t.tipo = 'instructor' and not t.activo then 'Inactiva'
        when t.fecha_vencimiento is null then 'Sin vencimiento'
        when t.fecha_vencimiento < public.hoy() then 'Vencida'
        when t.fecha_vencimiento <= public.hoy() + 30 then 'Próxima a vencer'
        else 'Vigente'
    end as estado,
    t.folio,
    t.numero_certificacion,
    t.tiene_constancia,
    t.origen_historial,
    t.certificacion_id,
    public.normalizar(concat_ws(' ', t.nombre, t.concepto, t.codigo, t.grupo_codigo, t.folio, t.numero_certificacion)) as texto_busqueda
from todas t;

-- =====================================================================
-- Reportes (ReporteController@index y ReporteAuditoriaExportacionController)
-- =====================================================================

-- Acreditaciones formales registradas en PISApp
create or replace view public.vista_reporte_acreditaciones
with (security_invoker = true) as
select
    r.id,
    r.calificacion_final,
    r.fecha_acreditacion,
    r.fecha_vencimiento,
    p.id as persona_id,
    trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)) as persona_nombre,
    p.numero_empleado,
    c.nombre as curso_nombre,
    c.codigo as curso_codigo,
    g.id as grupo_id,
    g.codigo as grupo_codigo,
    mc.nombre as modalidad_nombre
from public.resultados_capacitacion r
join public.inscripciones i on i.id = r.inscripcion_id
left join public.personas p on p.id = i.persona_id
left join public.cursos_programados cp on cp.id = i.curso_programado_id
left join public.cursos c on c.id = cp.curso_id
left join public.grupos g on g.id = cp.grupo_id
left join public.modalidades_capacitacion mc on mc.id = i.modalidad_capacitacion_id
where r.acreditado;

-- Historial importado con su clasificación provisional por fechas
create or replace view public.vista_auditoria_historica
with (security_invoker = true) as
select
    ch.id,
    trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)) as persona_nombre,
    p.matricula_gn,
    p.curp,
    p.activo as persona_activa,
    c.nombre as curso_nombre,
    ch.codigo_excel,
    mc.nombre as modalidad,
    ch.fecha_curso,
    ch.fecha_vencimiento,
    ch.folio,
    ch.archivo_origen,
    ch.hoja_origen,
    ch.fila_excel,
    case
        when ch.fecha_curso is null or ch.fecha_vencimiento is null
            or ch.fecha_curso < date '2000-01-01' or ch.fecha_curso > public.hoy()
            or ch.fecha_vencimiento < date '2000-01-01' or ch.fecha_vencimiento > date '2100-12-31'
            or ch.fecha_vencimiento < ch.fecha_curso then 'por_revisar'
        when ch.fecha_vencimiento < public.hoy() then 'vencidas'
        when ch.fecha_vencimiento <= public.hoy() + 30 then 'proximas'
        else 'vigentes'
    end as clasificacion,
    public.normalizar(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno, p.matricula_gn, p.curp)) as texto_busqueda
from public.capacitaciones_historicas ch
left join public.personas p on p.id = ch.persona_id
left join public.cursos c on c.id = ch.curso_id
left join public.modalidades_capacitacion mc on mc.id = ch.modalidad_capacitacion_id;

-- Indicadores de la pantalla de reportes en una sola consulta
create or replace function public.reporte_resumen() returns jsonb
language plpgsql stable security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_hoy date := public.hoy();
    v_limite date := public.hoy() + 30;
begin
    return jsonb_build_object(
        'indicadores', jsonb_build_object(
            'personal_activo', (select count(*) from public.personas where activo),
            'cursos_activos', (select count(*) from public.cursos where activo),
            'planes_activos', (select count(*) from public.planes_formacion where activo),
            'grupos', (select count(*) from public.grupos),
            'instructores_activos', (select count(*) from public.instructores where activo),
            'acreditaciones', (select count(*) from public.resultados_capacitacion where acreditado)),
        'vigencias', (
            select jsonb_build_object(
                'vigentes', count(*) filter (where fecha_vencimiento > v_limite),
                'proximas', count(*) filter (where fecha_vencimiento between v_hoy and v_limite),
                'vencidas', count(*) filter (where fecha_vencimiento < v_hoy))
            from public.resultados_capacitacion where acreditado and fecha_vencimiento is not null),
        'historicas', (
            select jsonb_build_object(
                'total', count(*),
                'con_folio', count(*) filter (where coalesce(folio, '') <> ''),
                'vigentes', count(*) filter (where clasificacion = 'vigentes'),
                'proximas', count(*) filter (where clasificacion = 'proximas'),
                'vencidas', count(*) filter (where clasificacion = 'vencidas'),
                'por_revisar', count(*) filter (where clasificacion = 'por_revisar'))
            from public.vista_auditoria_historica));
end;
$$;
