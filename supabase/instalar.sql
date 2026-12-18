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


-- >>>>> migrations/20261207000001_esquema.sql
-- =====================================================================
-- PISApp — Esquema de base de datos para Supabase (PostgreSQL)
-- Equivalente a database/migrations/* del proyecto Laravel original
-- (mismas tablas, columnas, llaves e índices). Las tablas internas de
-- Laravel (sessions, cache, jobs, password_reset_tokens) no se necesitan:
-- la sesión la administra Supabase Auth.
-- =====================================================================

create extension if not exists pgcrypto with schema extensions;
create extension if not exists unaccent with schema extensions;

-- Zona horaria institucional
create or replace function public.app_tz() returns text
language sql immutable as $$ select 'America/Mexico_City'::text $$;

-- Fecha de hoy en la zona horaria institucional
create or replace function public.hoy() returns date
language sql stable as $$ select (now() at time zone public.app_tz())::date $$;

-- Mantener updated_at como los timestamps de Eloquent
create or replace function public.set_updated_at() returns trigger
language plpgsql as $$
begin
    new.updated_at := now();
    return new;
end;
$$;

-- Texto normalizado para búsquedas (sin acentos ni mayúsculas, como la
-- intercalación utf8mb4_unicode_ci de MySQL que usaba el sistema original)
create or replace function public.normalizar(p text) returns text
language sql immutable parallel safe as $$
    select lower(extensions.unaccent('extensions.unaccent'::regdictionary, coalesce(p, '')))
$$;

-- ---------------------------------------------------------------------
-- Usuarios (perfil). La credencial vive en auth.users (Supabase Auth).
-- rol: administrador | instructor  (App\Models\User)
-- ---------------------------------------------------------------------
create table public.users (
    id bigserial primary key,
    auth_id uuid unique references auth.users (id) on delete set null,
    name varchar(255) not null,
    email varchar(255) not null unique,
    rol varchar(30) not null default 'administrador',
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint users_rol_check check (rol in ('administrador', 'admin', 'instructor'))
);
create index users_rol_index on public.users (rol);
create index users_activo_index on public.users (activo);

-- ---------------------------------------------------------------------
-- Catálogos de organización y personal
-- ---------------------------------------------------------------------
create table public.tipos_organizacion (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(100) not null unique,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table public.organizaciones (
    id bigserial primary key,
    tipo_organizacion_id bigint not null references public.tipos_organizacion (id) on delete restrict,
    codigo varchar(30) unique,
    nombre varchar(150) not null,
    razon_social varchar(200),
    rfc varchar(20),
    correo varchar(150),
    telefono varchar(30),
    direccion text,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index organizaciones_nombre_index on public.organizaciones (nombre);
create index organizaciones_activo_index on public.organizaciones (activo);

create table public.areas (
    id bigserial primary key,
    organizacion_id bigint not null references public.organizaciones (id) on delete restrict,
    codigo varchar(30),
    nombre varchar(150) not null,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint areas_organizacion_id_nombre_unique unique (organizacion_id, nombre)
);
create index areas_activo_index on public.areas (activo);

create table public.escolaridades (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(100) not null unique,
    nivel_orden smallint not null,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index escolaridades_nivel_orden_index on public.escolaridades (nivel_orden);
create index escolaridades_activo_index on public.escolaridades (activo);

create table public.tipos_personal (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(100) not null unique,
    descripcion varchar(255),
    requiere_curp boolean not null default false,
    requiere_numero_empleado boolean not null default false,
    requiere_matricula boolean not null default false,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index tipos_personal_activo_index on public.tipos_personal (activo);

create table public.clasificaciones_personal (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(100) not null unique,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index clasificaciones_personal_activo_index on public.clasificaciones_personal (activo);

create table public.perfiles (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(120) not null unique,
    descripcion varchar(255),
    nivel_jerarquia smallint not null default 1,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index perfiles_nivel_jerarquia_index on public.perfiles (nivel_jerarquia);
create index perfiles_activo_index on public.perfiles (activo);

create table public.personas (
    id bigserial primary key,
    tipo_personal_id bigint not null references public.tipos_personal (id) on delete restrict,
    clasificacion_personal_id bigint not null references public.clasificaciones_personal (id) on delete restrict,
    escolaridad_id bigint references public.escolaridades (id) on delete restrict,
    nombres varchar(100) not null,
    apellido_paterno varchar(100) not null,
    apellido_materno varchar(100),
    curp varchar(18) unique,
    numero_empleado varchar(50) unique,
    matricula_gn varchar(50) unique,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index personas_nombre_completo_index on public.personas (nombres, apellido_paterno, apellido_materno);
create index personas_activo_index on public.personas (activo);

create table public.adscripciones_personal (
    id bigserial primary key,
    persona_id bigint not null references public.personas (id) on delete restrict,
    organizacion_id bigint not null references public.organizaciones (id) on delete restrict,
    area_id bigint references public.areas (id) on delete restrict,
    perfil_id bigint references public.perfiles (id) on delete restrict,
    puesto varchar(150),
    fecha_inicio date,
    fecha_fin date,
    es_actual boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index adscripciones_personal_persona_id_es_actual_index on public.adscripciones_personal (persona_id, es_actual);
create index adscripciones_personal_organizacion_id_index on public.adscripciones_personal (organizacion_id);
create index adscripciones_personal_area_id_index on public.adscripciones_personal (area_id);
create index adscripciones_personal_perfil_id_index on public.adscripciones_personal (perfil_id);

-- ---------------------------------------------------------------------
-- Cursos y planes de formación
-- ---------------------------------------------------------------------
create table public.tipos_curso (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(100) not null unique,
    descripcion varchar(255),
    vigencia_predeterminada_meses smallint,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index tipos_curso_activo_index on public.tipos_curso (activo);

create table public.formatos_constancia (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(100) not null unique,
    descripcion varchar(255),
    ruta_plantilla varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index formatos_constancia_activo_index on public.formatos_constancia (activo);

create table public.cursos (
    id bigserial primary key,
    tipo_curso_id bigint not null references public.tipos_curso (id) on delete restrict,
    formato_constancia_id bigint references public.formatos_constancia (id) on delete restrict,
    escolaridad_minima_id bigint references public.escolaridades (id) on delete restrict,
    codigo varchar(30) not null unique,
    nombre varchar(180) not null,
    descripcion text,
    vigencia_meses smallint,
    calificacion_minima numeric(5, 2) not null default 80,
    duracion_horas numeric(6, 2),
    duracion_dias smallint,
    tipo_contenido varchar(30),
    version_programa varchar(50),
    observaciones text,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index cursos_nombre_index on public.cursos (nombre);
create index cursos_activo_index on public.cursos (activo);

create table public.modalidades_capacitacion (
    id bigserial primary key,
    codigo varchar(20) not null unique,
    nombre varchar(50) not null unique,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index modalidades_capacitacion_activo_index on public.modalidades_capacitacion (activo);

create table public.planes_formacion (
    id bigserial primary key,
    perfil_id bigint not null references public.perfiles (id) on delete restrict,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    codigo varchar(50) not null unique,
    nombre varchar(150) not null,
    descripcion varchar(255),
    version varchar(30),
    cupo_minimo smallint not null default 10,
    cupo_maximo smallint not null default 25,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index planes_perfil_modalidad_activo_index on public.planes_formacion (perfil_id, modalidad_capacitacion_id, activo);

create table public.plan_formacion_cursos (
    id bigserial primary key,
    plan_formacion_id bigint not null references public.planes_formacion (id) on delete restrict,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    orden smallint not null,
    dia_habil_inicio smallint,
    duracion_dias_habiles numeric(4, 2),
    duracion_horas numeric(6, 2),
    obligatorio boolean not null default true,
    observaciones varchar(255),
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint plan_curso_unique unique (plan_formacion_id, curso_id),
    constraint plan_orden_unique unique (plan_formacion_id, orden) deferrable initially immediate
);
create index plan_formacion_cursos_dia_habil_inicio_index on public.plan_formacion_cursos (dia_habil_inicio);

create table public.modalidades_imparticion (
    id bigserial primary key,
    codigo varchar(30) not null unique,
    nombre varchar(80) not null unique,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index modalidades_imparticion_activo_index on public.modalidades_imparticion (activo);

-- ---------------------------------------------------------------------
-- Instructores
-- ---------------------------------------------------------------------
create table public.instructores (
    id bigserial primary key,
    persona_id bigint references public.personas (id) on delete restrict,
    nombre_externo varchar(200),
    numero_certificacion varchar(100),
    vigencia_certificacion date,
    archivo_certificacion varchar(255),
    user_id bigint unique references public.users (id) on delete set null on update cascade,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index instructores_activo_index on public.instructores (activo);

create table public.instructor_curso (
    id bigserial primary key,
    instructor_id bigint not null references public.instructores (id) on delete restrict,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    fecha_autorizacion date,
    fecha_vencimiento date,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint instructor_curso_unique unique (instructor_id, curso_id)
);

create table public.certificaciones_instructor (
    id bigserial primary key,
    instructor_id bigint not null references public.instructores (id) on delete restrict on update cascade,
    numero_certificacion varchar(100),
    nivel_avsec varchar(50),
    fecha_emision date,
    fecha_inicio_vigencia date,
    fecha_vencimiento date not null,
    archivo_constancia varchar(255),
    nombre_archivo_original varchar(255),
    mime_type varchar(100),
    observaciones text,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index certificaciones_instructor_instructor_id_fecha_vencimiento_index
    on public.certificaciones_instructor (instructor_id, fecha_vencimiento);
create index certificaciones_instructor_nivel_avsec_index on public.certificaciones_instructor (nivel_avsec);

-- Niveles AVSEC: catálogo institucional (no se inventan; los captura un responsable)
create table public.niveles_avsec (
    id bigserial primary key,
    codigo varchar(50) not null unique,
    nombre varchar(180) not null,
    numeral varchar(50),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table public.curso_nivel_avsec (
    id bigserial primary key,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    nivel_avsec_id bigint not null references public.niveles_avsec (id) on delete restrict,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint curso_nivel_avsec_unique unique (curso_id, nivel_avsec_id)
);

create table public.autorizaciones_aeroportuarias_instructor (
    id bigserial primary key,
    instructor_id bigint not null references public.instructores (id) on delete restrict,
    nivel_avsec_id bigint not null references public.niveles_avsec (id) on delete restrict,
    aeropuerto varchar(180) not null,
    tipo_documento varchar(60) not null,
    numero_documento varchar(120),
    estado varchar(30) not null default 'PENDIENTE',
    fecha_inicio date,
    fecha_vencimiento date,
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index aut_aero_instructor_nivel_index
    on public.autorizaciones_aeroportuarias_instructor (instructor_id, nivel_avsec_id, aeropuerto, estado);

create table public.habilitaciones_instructor (
    id bigserial primary key,
    instructor_id bigint not null references public.instructores (id) on delete restrict,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    aeropuerto varchar(180) not null,
    tipo_habilitacion varchar(40) not null,
    estado varchar(30) not null default 'PENDIENTE',
    fecha_inicio date,
    fecha_vencimiento date,
    aprobado_por bigint references public.users (id) on delete set null,
    fecha_aprobacion timestamptz,
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index habilitaciones_instructor_busqueda_index
    on public.habilitaciones_instructor (instructor_id, curso_id, aeropuerto, tipo_habilitacion);

-- ---------------------------------------------------------------------
-- Grupos, cursos programados, sesiones e inscripciones
-- ---------------------------------------------------------------------
-- Contadores de código de grupo: id 2 = REC, id 3 = INI (id 1 = registro legado)
create table public.consecutivos_grupo (
    id bigint primary key,
    ultimo_numero bigint,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

create table public.grupos (
    id bigserial primary key,
    perfil_grupo_id bigint not null references public.perfiles (id) on delete restrict,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    plan_formacion_id bigint not null references public.planes_formacion (id) on delete restrict,
    modalidad_imparticion_id bigint references public.modalidades_imparticion (id) on delete restrict,
    codigo varchar(50) not null unique,
    fecha_inicio date not null,
    lugar varchar(180),
    cupo_minimo smallint not null default 1,
    cupo_maximo smallint not null default 25,
    estado varchar(30) not null default 'programado',
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index grupos_fecha_inicio_index on public.grupos (fecha_inicio);
create index grupos_estado_index on public.grupos (estado);

create table public.participantes_grupo (
    id bigserial primary key,
    grupo_id bigint not null references public.grupos (id) on delete restrict,
    persona_id bigint not null references public.personas (id) on delete restrict,
    perfil_persona_id bigint references public.perfiles (id) on delete restrict,
    fecha_ingreso date not null,
    estado varchar(30) not null default 'activo',
    motivo_retiro varchar(255),
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint grupo_persona_unique unique (grupo_id, persona_id)
);
create index participantes_grupo_estado_index on public.participantes_grupo (estado);

create table public.cursos_programados (
    id bigserial primary key,
    grupo_id bigint not null references public.grupos (id) on delete restrict,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    instructor_id bigint references public.instructores (id) on delete restrict,
    modalidad_imparticion_id bigint references public.modalidades_imparticion (id) on delete restrict,
    orden smallint not null,
    fecha_inicio date,
    fecha_fin date,
    lugar varchar(180),
    estado varchar(30) not null default 'programado',
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint grupo_curso_unique unique (grupo_id, curso_id)
);
create index cursos_programados_grupo_id_orden_index on public.cursos_programados (grupo_id, orden);
create index cursos_programados_estado_index on public.cursos_programados (estado);
create index cursos_programados_fecha_inicio_index on public.cursos_programados (fecha_inicio);
create index cursos_programados_instructor_id_index on public.cursos_programados (instructor_id);

create table public.sesiones_curso (
    id bigserial primary key,
    curso_programado_id bigint not null references public.cursos_programados (id) on delete restrict,
    instructor_id bigint references public.instructores (id) on delete restrict,
    fecha date not null,
    hora_inicio time(0) not null,
    hora_fin time(0) not null,
    lugar varchar(180),
    estado varchar(30) not null default 'programada',
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index sesiones_curso_curso_programado_id_index on public.sesiones_curso (curso_programado_id);
create index sesiones_curso_fecha_hora_inicio_hora_fin_index on public.sesiones_curso (fecha, hora_inicio, hora_fin);
create index sesiones_curso_instructor_id_index on public.sesiones_curso (instructor_id);
create index sesiones_curso_estado_index on public.sesiones_curso (estado);

create table public.inscripciones (
    id bigserial primary key,
    persona_id bigint not null references public.personas (id) on delete restrict,
    curso_programado_id bigint not null references public.cursos_programados (id) on delete restrict,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    elegible boolean not null default true,
    motivo_elegibilidad varchar(255),
    motivo_modalidad varchar(255),
    fecha_inscripcion timestamptz not null default now(),
    estado varchar(30) not null default 'inscrito',
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint persona_curso_programado_unique unique (persona_id, curso_programado_id)
);
create index inscripciones_curso_programado_id_index on public.inscripciones (curso_programado_id);
create index inscripciones_estado_index on public.inscripciones (estado);
create index inscripciones_fecha_inscripcion_index on public.inscripciones (fecha_inscripcion);

create table public.resultados_capacitacion (
    id bigserial primary key,
    inscripcion_id bigint not null unique references public.inscripciones (id) on delete restrict,
    calificacion_final numeric(5, 2),
    acreditado boolean,
    fecha_acreditacion date,
    fecha_vencimiento date,
    calificacion_minima_aplicada numeric(5, 2),
    vigencia_meses_aplicada smallint,
    fecha_captura timestamptz,
    observaciones text,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index resultados_capacitacion_acreditado_index on public.resultados_capacitacion (acreditado);
create index resultados_capacitacion_fecha_vencimiento_index on public.resultados_capacitacion (fecha_vencimiento);

create table public.dias_inhabiles (
    id bigserial primary key,
    fecha date not null unique,
    tipo varchar(30) not null default 'inhabil',
    descripcion varchar(180),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index dias_inhabiles_activo_index on public.dias_inhabiles (activo);

-- ---------------------------------------------------------------------
-- Documentos, constancias y listas de asistencia
-- ---------------------------------------------------------------------
create table public.tipos_documento (
    id bigserial primary key,
    codigo varchar(40) not null unique,
    nombre varchar(120) not null unique,
    descripcion varchar(255),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index tipos_documento_activo_index on public.tipos_documento (activo);

create table public.documentos (
    id bigserial primary key,
    tipo_documento_id bigint not null references public.tipos_documento (id) on delete restrict,
    persona_id bigint not null references public.personas (id) on delete restrict,
    inscripcion_id bigint references public.inscripciones (id) on delete restrict,
    grupo_id bigint references public.grupos (id) on delete restrict,
    nombre_original varchar(255) not null,
    disco varchar(50) not null default 'supabase',
    ruta varchar(500) not null,
    mime_type varchar(100),
    tamano_bytes bigint,
    checksum varchar(128),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index documentos_persona_id_index on public.documentos (persona_id);
create index documentos_inscripcion_id_index on public.documentos (inscripcion_id);
create index documentos_grupo_id_index on public.documentos (grupo_id);
create index documentos_activo_index on public.documentos (activo);

create table public.plantillas_lista_asistencia (
    id bigserial primary key,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    codigo varchar(80) not null unique,
    nombre varchar(150) not null,
    version varchar(30) not null default '1.0',
    columnas_firma smallint not null default 1,
    ruta_plantilla varchar(500),
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint plantilla_curso_modalidad_version_unique unique (curso_id, modalidad_capacitacion_id, version)
);
create index plantillas_lista_asistencia_activo_index on public.plantillas_lista_asistencia (activo);

create table public.constancias (
    id bigserial primary key,
    inscripcion_id bigint not null unique references public.inscripciones (id) on delete restrict,
    formato_constancia_id bigint not null references public.formatos_constancia (id) on delete restrict,
    documento_id bigint references public.documentos (id) on delete restrict,
    generada_por_user_id bigint references public.users (id) on delete restrict,
    folio varchar(100) unique,
    fecha_emision date not null,
    estado varchar(30) not null default 'generada',
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index constancias_fecha_emision_index on public.constancias (fecha_emision);
create index constancias_estado_index on public.constancias (estado);

create table public.serie_folios (
    id bigserial primary key,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    anio smallint not null,
    prefijo varchar(20) not null default 'AIFA',
    sigla varchar(10) not null,
    sufijo varchar(20) not null default 'MEX',
    ultimo_numero integer not null default 0,
    activo boolean not null default true,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint serie_folios_modalidad_anio_unique unique (modalidad_capacitacion_id, anio)
);
create index serie_folios_anio_activo_index on public.serie_folios (anio, activo);

create table public.folio_lista_asistencias (
    id bigserial primary key,
    serie_folio_id bigint not null references public.serie_folios (id) on delete restrict,
    curso_programado_id bigint not null unique references public.cursos_programados (id) on delete restrict,
    numero integer not null,
    folio varchar(120) not null unique,
    fecha_folio date not null,
    es_manual boolean not null default false,
    estado varchar(30) not null default 'confirmado',
    confirmado_at timestamptz,
    observaciones text,
    datos_snapshot jsonb,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint folio_lista_serie_numero_unique unique (serie_folio_id, numero)
);
create index folio_lista_estado_fecha_index on public.folio_lista_asistencias (estado, fecha_folio);

-- ---------------------------------------------------------------------
-- Historial de capacitación importado y referencias de constancias
-- ---------------------------------------------------------------------
create table public.capacitaciones_historicas (
    id bigserial primary key,
    persona_id bigint not null references public.personas (id) on delete restrict,
    curso_id bigint not null references public.cursos (id) on delete restrict,
    modalidad_capacitacion_id bigint not null references public.modalidades_capacitacion (id) on delete restrict,
    codigo_excel varchar(30),
    folio varchar(100),
    instructor_excel varchar(150),
    fecha_curso date,
    fecha_vencimiento date,
    no_aprobado_1 varchar(100),
    no_aprobado_2 varchar(100),
    no_aprobado_3 varchar(100),
    hoja_origen varchar(100),
    fila_excel integer,
    archivo_origen varchar(255),
    huella_origen varchar(64) not null unique,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);
create index capacitaciones_historicas_persona_id_curso_id_index on public.capacitaciones_historicas (persona_id, curso_id);
create index capacitaciones_historicas_fecha_vencimiento_index on public.capacitaciones_historicas (fecha_vencimiento);
create index capacitaciones_historicas_curso_id_fecha_vencimiento_index on public.capacitaciones_historicas (curso_id, fecha_vencimiento);

create table public.referencias_constancias (
    id bigserial primary key,
    persona_id bigint not null references public.personas (id) on delete cascade,
    capacitacion_historica_id bigint references public.capacitaciones_historicas (id) on delete set null,
    inscripcion_id bigint references public.inscripciones (id) on delete set null,
    titulo varchar(180) not null,
    ubicacion varchar(2048) not null,
    anio_documento smallint,
    observaciones text,
    creado_por_user_id bigint references public.users (id) on delete set null,
    actualizado_por_user_id bigint references public.users (id) on delete set null,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now(),
    constraint ref_const_hist_unica unique (capacitacion_historica_id),
    constraint ref_const_insc_unica unique (inscripcion_id)
);
create index referencias_constancias_persona_id_index on public.referencias_constancias (persona_id);

create table public.carpetas_constancias_persona (
    id bigserial primary key,
    persona_id bigint not null unique references public.personas (id) on delete cascade,
    ubicacion varchar(2048) not null,
    actualizado_por_user_id bigint references public.users (id) on delete set null,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

-- updated_at automático en todas las tablas
do $$
declare
    t record;
begin
    for t in
        select c.table_name
        from information_schema.columns c
        join information_schema.tables tb on tb.table_schema = c.table_schema and tb.table_name = c.table_name
        where c.table_schema = 'public' and c.column_name = 'updated_at' and tb.table_type = 'BASE TABLE'
    loop
        execute format(
            'create trigger %I before update on public.%I for each row execute function public.set_updated_at()',
            t.table_name || '_updated_at', t.table_name
        );
    end loop;
end;
$$;


-- >>>>> migrations/20261207000002_autorizacion.sql
-- =====================================================================
-- Autorización: equivalente a App\Models\User (esAdministrador,
-- esInstructor, puedeAcceder), al middleware rol:administrador y a las
-- verificaciones del Portal del Instructor.
-- Todas son SECURITY DEFINER para usarse dentro de las políticas RLS
-- sin recursión; solo devuelven booleanos o identificadores.
-- =====================================================================

-- Error de validación con el mismo mensaje que mostraba Laravel
create or replace function public._error(p_mensaje text) returns void
language plpgsql as $$
begin
    raise exception using errcode = 'P0001', message = p_mensaje;
end;
$$;

-- Usuario autenticado y activo ------------------------------------------
create or replace function public.current_user_id() returns bigint
language sql stable security definer set search_path = public as $$
    select u.id from public.users u where u.auth_id = auth.uid() and u.activo
$$;

-- User::esAdministrador()
create or replace function public.is_admin() returns boolean
language sql stable security definer set search_path = public as $$
    select exists (
        select 1 from public.users u
        where u.auth_id = auth.uid() and u.activo and u.rol in ('administrador', 'admin')
    )
$$;

-- Instructor vinculado a la cuenta (User::instructor) si la cuenta es de
-- instructor, está activa y el instructor también (User::puedeAcceder)
create or replace function public.current_instructor_id() returns bigint
language sql stable security definer set search_path = public as $$
    select i.id
    from public.users u
    join public.instructores i on i.user_id = u.id
    where u.auth_id = auth.uid() and u.activo and u.rol = 'instructor' and i.activo
$$;

-- Alcance del Portal del Instructor: solo sus cursos programados -------
create or replace function public.instructor_ve_curso_programado(p_id bigint) returns boolean
language sql stable security definer set search_path = public as $$
    select exists (
        select 1 from public.cursos_programados cp
        where cp.id = p_id and cp.instructor_id = public.current_instructor_id()
    )
$$;

create or replace function public.instructor_ve_grupo(p_id bigint) returns boolean
language sql stable security definer set search_path = public as $$
    select exists (
        select 1 from public.cursos_programados cp
        where cp.grupo_id = p_id and cp.instructor_id = public.current_instructor_id()
    )
$$;

create or replace function public.instructor_ve_inscripcion(p_id bigint) returns boolean
language sql stable security definer set search_path = public as $$
    select exists (
        select 1
        from public.inscripciones i
        join public.cursos_programados cp on cp.id = i.curso_programado_id
        where i.id = p_id and cp.instructor_id = public.current_instructor_id()
    )
$$;

create or replace function public.instructor_ve_persona(p_id bigint) returns boolean
language sql stable security definer set search_path = public as $$
    select exists (
        select 1
        from public.inscripciones i
        join public.cursos_programados cp on cp.id = i.curso_programado_id
        where i.persona_id = p_id and cp.instructor_id = public.current_instructor_id()
    )
$$;

-- Exige un administrador activo (middleware rol:administrador)
create or replace function public._requiere_admin() returns public.users
language plpgsql stable security definer set search_path = public as $$
declare
    v_user public.users%rowtype;
begin
    select * into v_user from public.users
    where auth_id = auth.uid() and activo and rol in ('administrador', 'admin');
    if not found then
        raise exception using errcode = '42501',
            message = 'No tienes autorización para realizar esta acción.';
    end if;
    return v_user;
end;
$$;

-- ---------------------------------------------------------------------
-- Cuentas de acceso en Supabase Auth (equivalente a User::create con
-- contraseña "hashed"). Se crean ya confirmadas: no hay registro público.
-- ---------------------------------------------------------------------
create or replace function public._auth_create(p_email text, p_password text, p_name text) returns uuid
language plpgsql security definer set search_path = public, extensions as $$
declare
    v_id uuid := gen_random_uuid();
    v_email text := lower(trim(p_email));
begin
    insert into auth.users (
        instance_id, id, aud, role, email, encrypted_password, email_confirmed_at,
        raw_app_meta_data, raw_user_meta_data, created_at, updated_at,
        confirmation_token, email_change, email_change_token_new, recovery_token
    ) values (
        '00000000-0000-0000-0000-000000000000', v_id, 'authenticated', 'authenticated', v_email,
        extensions.crypt(p_password, extensions.gen_salt('bf')), now(),
        '{"provider": "email", "providers": ["email"]}'::jsonb,
        jsonb_build_object('name', p_name),
        now(), now(), '', '', '', ''
    );

    insert into auth.identities (id, user_id, provider_id, identity_data, provider, last_sign_in_at, created_at, updated_at)
    values (
        gen_random_uuid(), v_id, v_id::text,
        jsonb_build_object('sub', v_id::text, 'email', v_email, 'email_verified', true, 'phone_verified', false),
        'email', now(), now(), now()
    );

    return v_id;
end;
$$;

create or replace function public._auth_set_password(p_auth_id uuid, p_password text) returns void
language sql security definer set search_path = public, extensions as $$
    update auth.users
    set encrypted_password = extensions.crypt(p_password, extensions.gen_salt('bf')), updated_at = now()
    where id = p_auth_id
$$;

create or replace function public._auth_set_email(p_auth_id uuid, p_email text) returns void
language plpgsql security definer set search_path = public as $$
begin
    update auth.users set email = lower(trim(p_email)), updated_at = now() where id = p_auth_id;
    update auth.identities
    set identity_data = coalesce(identity_data, '{}'::jsonb) || jsonb_build_object('email', lower(trim(p_email))),
        updated_at = now()
    where user_id = p_auth_id and provider = 'email';
end;
$$;

-- Bloqueo de acceso de una cuenta desactivada (User::activo = false)
create or replace function public._auth_set_banned(p_auth_id uuid, p_banned boolean) returns void
language sql security definer set search_path = public as $$
    update auth.users
    set banned_until = case when p_banned then 'infinity'::timestamptz else null end, updated_at = now()
    where id = p_auth_id
$$;

create or replace function public._auth_check_password(p_auth_id uuid, p_password text) returns boolean
language sql stable security definer set search_path = public, extensions as $$
    select exists (
        select 1 from auth.users
        where id = p_auth_id and encrypted_password = extensions.crypt(p_password, encrypted_password)
    )
$$;

-- ---------------------------------------------------------------------
-- Sesión: perfil del usuario autenticado (equivalente a auth()->user())
-- ---------------------------------------------------------------------
create or replace function public.app_bootstrap() returns jsonb
language plpgsql stable security definer set search_path = public as $$
declare
    v_user public.users%rowtype;
    v_inst_id bigint;
    v_inst_activo boolean;
    v_inst_nombre text;
begin
    select * into v_user from public.users where auth_id = auth.uid();
    if not found then
        return null;
    end if;

    if v_user.rol = 'instructor' then
        select i.id, i.activo,
               coalesce(nullif(trim(concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno)), ''),
                        i.nombre_externo, 'Instructor')
        into v_inst_id, v_inst_activo, v_inst_nombre
        from public.instructores i
        left join public.personas p on p.id = i.persona_id
        where i.user_id = v_user.id;
    end if;

    return jsonb_build_object(
        'user', jsonb_build_object(
            'id', v_user.id,
            'name', v_user.name,
            'email', v_user.email,
            'rol', v_user.rol,
            'activo', v_user.activo
        ),
        'es_administrador', v_user.rol in ('administrador', 'admin'),
        'es_instructor', v_user.rol = 'instructor',
        'instructor', case when v_inst_id is null then null else jsonb_build_object(
            'id', v_inst_id, 'activo', v_inst_activo, 'nombre', v_inst_nombre
        ) end,
        'puede_acceder', v_user.activo and (
            v_user.rol in ('administrador', 'admin')
            or (v_user.rol = 'instructor' and coalesce(v_inst_activo, false))
        )
    );
end;
$$;


-- >>>>> migrations/20261207000010_personas.sql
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


-- >>>>> migrations/20261207000020_catalogos.sql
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



-- >>>>> migrations/20261207000030_grupos.sql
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


-- >>>>> migrations/20261207000040_resultados.sql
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


-- >>>>> migrations/20261207000050_listas_asistencia.sql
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


-- >>>>> migrations/20261207000060_vigencias_reportes.sql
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


-- >>>>> migrations/20261207000070_configuracion.sql
-- =====================================================================
-- PISApp · Configuración: cuentas de acceso, consecutivos y series de folios
-- (en Laravel se administraban con seeders / artisan; aquí desde la pantalla
-- Configuración, solo para administradores activos)
-- =====================================================================

create or replace function public._validar_contrasena(p_password text, p_campo text) returns void
language plpgsql immutable as $$
begin
    if p_password is null or char_length(p_password) < 8 then
        perform public._validar(jsonb_build_object(p_campo, jsonb_build_array('La contraseña debe tener al menos 8 caracteres.')));
    end if;
    if char_length(p_password) > 72 then
        perform public._validar(jsonb_build_object(p_campo, jsonb_build_array('La contraseña no puede superar 72 caracteres.')));
    end if;
end;
$$;

-- Alta de una cuenta (administrador o instructor)
create or replace function public.crear_usuario(
    p_name text, p_email text, p_password text, p_rol text, p_instructor_id bigint default null
) returns bigint
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_name text := trim(coalesce(p_name, ''));
    v_email text := lower(trim(coalesce(p_email, '')));
    v_errores jsonb := '{}'::jsonb;
    v_auth uuid;
    v_id bigint;
begin
    if v_name = '' then
        v_errores := public._agregar_error(v_errores, 'name', 'El nombre es obligatorio.');
    elsif char_length(v_name) > 255 then
        v_errores := public._agregar_error(v_errores, 'name', 'El nombre no puede superar 255 caracteres.');
    end if;
    if v_email !~ '^[^@\s]+@[^@\s]+\.[^@\s]+$' then
        v_errores := public._agregar_error(v_errores, 'email', 'Captura un correo electrónico válido.');
    elsif exists (select 1 from public.users where lower(email) = v_email)
        or exists (select 1 from auth.users where lower(email) = v_email) then
        v_errores := public._agregar_error(v_errores, 'email', 'El correo electrónico ya pertenece a otra cuenta.');
    end if;
    if coalesce(p_rol, '') not in ('administrador', 'instructor') then
        v_errores := public._agregar_error(v_errores, 'rol', 'Selecciona un rol válido.');
    end if;
    if p_rol = 'instructor' then
        if p_instructor_id is null then
            v_errores := public._agregar_error(v_errores, 'instructor_id', 'Selecciona el instructor que usará la cuenta.');
        elsif not exists (select 1 from public.instructores where id = p_instructor_id) then
            v_errores := public._agregar_error(v_errores, 'instructor_id', 'El instructor seleccionado no existe.');
        elsif exists (select 1 from public.instructores where id = p_instructor_id and user_id is not null) then
            v_errores := public._agregar_error(v_errores, 'instructor_id', 'El instructor ya tiene una cuenta de acceso.');
        end if;
    end if;
    if p_password is null or char_length(p_password) < 8 then
        v_errores := public._agregar_error(v_errores, 'password', 'La contraseña debe tener al menos 8 caracteres.');
    elsif char_length(p_password) > 72 then
        v_errores := public._agregar_error(v_errores, 'password', 'La contraseña no puede superar 72 caracteres.');
    end if;
    perform public._validar(v_errores);

    v_auth := public._auth_create(v_email, p_password, v_name);
    insert into public.users (auth_id, name, email, rol, activo)
    values (v_auth, v_name, v_email, p_rol, true)
    returning id into v_id;
    if p_rol = 'instructor' then
        update public.instructores set user_id = v_id where id = p_instructor_id;
    end if;
    return v_id;
end;
$$;

-- Activar / desactivar una cuenta (la desactivada no puede iniciar sesión)
create or replace function public.cambiar_estado_usuario(p_id bigint, p_activo boolean) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_user public.users%rowtype;
begin
    select * into v_user from public.users where id = p_id for update;
    if v_user.id is null then
        raise exception using errcode = 'P0002', message = 'La cuenta no existe.';
    end if;
    if not p_activo and v_user.id = v_admin.id then
        perform public._validar(jsonb_build_object('activo', jsonb_build_array('No puedes desactivar tu propia cuenta.')));
    end if;
    if not p_activo and v_user.rol in ('administrador', 'admin') and not exists (
        select 1 from public.users where id <> p_id and activo and rol in ('administrador', 'admin')) then
        perform public._validar(jsonb_build_object('activo', jsonb_build_array('Debe quedar al menos un administrador activo.')));
    end if;
    update public.users set activo = p_activo where id = p_id;
    if v_user.auth_id is not null then
        perform public._auth_set_banned(v_user.auth_id, not p_activo);
    end if;
end;
$$;

-- Restablecer la contraseña de otra cuenta
create or replace function public.restablecer_contrasena(p_id bigint, p_password text) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_user public.users%rowtype;
begin
    select * into v_user from public.users where id = p_id;
    if v_user.id is null or v_user.auth_id is null then
        raise exception using errcode = 'P0002', message = 'La cuenta no existe.';
    end if;
    perform public._validar_contrasena(p_password, 'password');
    perform public._auth_set_password(v_user.auth_id, p_password);
end;
$$;

-- Mi cuenta: cambiar la contraseña propia (cualquier usuario activo)
create or replace function public.cambiar_mi_contrasena(p_actual text, p_nueva text) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_user public.users%rowtype;
begin
    select * into v_user from public.users where auth_id = auth.uid() and activo;
    if v_user.id is null then
        raise exception using errcode = '42501', message = 'No tienes autorización para realizar esta acción.';
    end if;
    if not public._auth_check_password(v_user.auth_id, coalesce(p_actual, '')) then
        perform public._validar(jsonb_build_object('password_actual', jsonb_build_array('La contraseña actual no es correcta.')));
    end if;
    perform public._validar_contrasena(p_nueva, 'password');
    if p_nueva = p_actual then
        perform public._validar(jsonb_build_object('password', jsonb_build_array('La nueva contraseña debe ser diferente de la actual.')));
    end if;
    perform public._auth_set_password(v_user.auth_id, p_nueva);
end;
$$;

-- Último número de los consecutivos de grupo (2 = REC, 3 = INI)
create or replace function public.guardar_consecutivo_grupo(p_id bigint, p_ultimo integer) returns void
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
begin
    if p_ultimo is null or p_ultimo < 0 then
        perform public._validar(jsonb_build_object('ultimo_numero', jsonb_build_array('El último número debe ser 0 o mayor.')));
    end if;
    update public.consecutivos_grupo set ultimo_numero = p_ultimo where id = p_id;
    if not found then
        raise exception using errcode = 'P0002', message = 'El consecutivo no existe.';
    end if;
end;
$$;

-- Series de folios del ANEXO E (alta y edición)
-- p_datos: {modalidad_capacitacion_id, anio, prefijo, sigla, sufijo, ultimo_numero, activo}
create or replace function public.guardar_serie_folio(p_id bigint, p_datos jsonb) returns bigint
language plpgsql security definer set search_path = public as $$
declare
    v_admin public.users := public._requiere_admin();
    v_errores jsonb := '{}'::jsonb;
    v_modalidad bigint := public._entero(p_datos, 'modalidad_capacitacion_id');
    v_anio integer := public._entero(p_datos, 'anio');
    v_prefijo text := upper(trim(coalesce(p_datos ->> 'prefijo', '')));
    v_sigla text := upper(trim(coalesce(p_datos ->> 'sigla', '')));
    v_sufijo text := upper(trim(coalesce(p_datos ->> 'sufijo', '')));
    v_ultimo integer := coalesce(public._entero(p_datos, 'ultimo_numero'), 0);
    v_activo boolean := public._booleano(p_datos, 'activo', true);
    v_usado integer;
    v_id bigint;
begin
    if v_modalidad is null or not exists (select 1 from public.modalidades_capacitacion where id = v_modalidad) then
        v_errores := public._agregar_error(v_errores, 'modalidad_capacitacion_id', 'Selecciona una modalidad válida.');
    end if;
    if v_anio is null or v_anio < 2000 or v_anio > 2100 then
        v_errores := public._agregar_error(v_errores, 'anio', 'Captura un año entre 2000 y 2100.');
    end if;
    if v_prefijo = '' or char_length(v_prefijo) > 20 then
        v_errores := public._agregar_error(v_errores, 'prefijo', 'El prefijo es obligatorio (máximo 20 caracteres).');
    end if;
    if v_sigla = '' or char_length(v_sigla) > 10 then
        v_errores := public._agregar_error(v_errores, 'sigla', 'La sigla es obligatoria (máximo 10 caracteres).');
    end if;
    if v_sufijo = '' or char_length(v_sufijo) > 20 then
        v_errores := public._agregar_error(v_errores, 'sufijo', 'El sufijo es obligatorio (máximo 20 caracteres).');
    end if;
    if v_ultimo < 0 then
        v_errores := public._agregar_error(v_errores, 'ultimo_numero', 'El último número debe ser 0 o mayor.');
    end if;
    if v_modalidad is not null and v_anio is not null and exists (
        select 1 from public.serie_folios
        where modalidad_capacitacion_id = v_modalidad and anio = v_anio and id is distinct from p_id) then
        v_errores := public._agregar_error(v_errores, 'anio', 'Ya existe una serie para esa modalidad y año.');
    end if;
    if p_id is not null then
        select max(numero) into v_usado from public.folio_lista_asistencias where serie_folio_id = p_id;
        if v_usado is not null and v_ultimo < v_usado then
            v_errores := public._agregar_error(v_errores, 'ultimo_numero',
                'El último número no puede ser menor que el folio más alto ya confirmado (' || v_usado || ').');
        end if;
    end if;
    perform public._validar(v_errores);

    if p_id is null then
        insert into public.serie_folios (modalidad_capacitacion_id, anio, prefijo, sigla, sufijo, ultimo_numero, activo)
        values (v_modalidad, v_anio, v_prefijo, v_sigla, v_sufijo, v_ultimo, v_activo)
        returning id into v_id;
    else
        update public.serie_folios set
            modalidad_capacitacion_id = v_modalidad, anio = v_anio, prefijo = v_prefijo, sigla = v_sigla,
            sufijo = v_sufijo, ultimo_numero = v_ultimo, activo = v_activo
        where id = p_id
        returning id into v_id;
        if v_id is null then
            raise exception using errcode = 'P0002', message = 'La serie no existe.';
        end if;
    end if;
    return v_id;
end;
$$;


-- >>>>> migrations/20261207000099_seguridad.sql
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


-- >>>>> migrations/20261218000001_importacion_mariadb.sql
-- =====================================================================
-- PISApp · Columnas de la base original (MariaDB) que la versión web no
-- usaba, para importar el respaldo sin perder información.
-- Se puede volver a ejecutar sin dañar nada.
-- =====================================================================
alter table public.autorizaciones_aeroportuarias_instructor
    add column if not exists fecha_emision date,
    add column if not exists archivo_documento varchar(255);


-- >>>>> seed.sql
-- =====================================================================
-- PISApp — Datos iniciales (equivalente a database/seeders/* y a los
-- comandos artisan de configuración del proyecto Laravel original)
--
-- ⚠️  ANTES DE EJECUTAR: al final de este archivo cambia el correo y la
--     contraseña del administrador inicial (busca "CONTRASEÑA INICIAL").
--     Si dejas la contraseña de ejemplo, la instalación se cancela.
--     El sitio es público: usa una contraseña robusta y cámbiala después
--     del primer acceso desde "Mi cuenta".
-- =====================================================================

-- ---------------------------------------------------------------------
-- Catálogos (CatalogosInicialesSeeder + CursosYPlanesSeeder)
-- ---------------------------------------------------------------------
-- tipos_organizacion (7)
insert into public.tipos_organizacion (id, codigo, nombre, descripcion, activo) values
    (1, 'AIFA', 'AIFA', null, true),
    (2, 'GN', 'Guardia Nacional', null, true),
    (3, 'AEROLINEA', 'Aerolínea', null, true),
    (4, 'PRESTADOR', 'Prestador de servicios', null, true),
    (5, 'DEPENDENCIA_GOB', 'Dependencia gubernamental', null, true),
    (6, 'CONCESIONARIO', 'Concesionario', null, true),
    (7, 'OTRO', 'Otro', null, true)
on conflict (id) do nothing;

-- organizaciones (7)
insert into public.organizaciones (id, tipo_organizacion_id, codigo, nombre, razon_social, rfc, correo, telefono, direccion, activo) values
    (1, 1, 'AIFA', 'Aeropuerto Internacional Felipe Ángeles', null, null, null, null, null, true),
    (2, 2, 'GN', 'Guardia Nacional', null, null, null, null, null, true),
    (3, 3, 'AEROMEXICO', 'Aeroméxico', null, null, null, null, null, true),
    (4, 3, 'VOLARIS', 'Volaris', null, null, null, null, null, true),
    (5, 4, 'PRESTADOR_X', 'Prestador de servicios X', null, null, null, null, null, true),
    (6, 5, 'DEPENDENCIA_GUB', 'Dependencia gubernamental', null, null, null, null, null, true),
    (7, 7, 'OTRA_ENTIDAD', 'Otra entidad', null, null, null, null, null, true)
on conflict (id) do nothing;

-- areas (2)
insert into public.areas (id, organizacion_id, codigo, nombre, descripcion, activo) values
    (1, 1, 'SSA', 'Subdirección de Seguridad de la Aviación', 'Subdirección de Seguridad de la Aviación.', true),
    (2, 1, 'COORD_INSTRUCCION', 'Coordinación de Instrucción', 'Coordinación de Instrucción.', true)
on conflict (id) do nothing;

-- tipos_personal (4)
insert into public.tipos_personal (id, codigo, nombre, descripcion, requiere_curp, requiere_numero_empleado, requiere_matricula, activo) values
    (1, 'AIFA', 'AIFA', null, true, true, false, true),
    (2, 'GN_AVSEC', 'Guardia Nacional AVSEC', null, true, false, true, true),
    (3, 'PRESTADOR', 'Prestador de servicios', null, false, false, false, true),
    (4, 'OTRO', 'Otro', null, false, false, false, true)
on conflict (id) do nothing;

-- clasificaciones_personal (2)
insert into public.clasificaciones_personal (id, codigo, nombre, descripcion, activo) values
    (1, 'SEGURIDAD', 'Personal de Seguridad', null, true),
    (2, 'NO_SEGURIDAD', 'Personal No Seguridad', null, true)
on conflict (id) do nothing;

-- escolaridades (4)
insert into public.escolaridades (id, codigo, nombre, nivel_orden, descripcion, activo) values
    (1, 'SIN_SECUNDARIA', 'Sin secundaria terminada', 1, null, true),
    (2, 'SECUNDARIA', 'Secundaria terminada', 2, null, true),
    (3, 'BACHILLERATO', 'Bachillerato terminado', 3, null, true),
    (4, 'LICENCIATURA', 'Licenciatura', 4, null, true)
on conflict (id) do nothing;

-- perfiles (5)
insert into public.perfiles (id, codigo, nombre, descripcion, nivel_jerarquia, activo) values
    (1, 'GUARDIA', 'Guardia de Seguridad', null, 1, true),
    (2, 'INSPECTOR', 'Inspector de Seguridad', null, 2, true),
    (3, 'SUPERVISOR', 'Supervisor de Seguridad', null, 3, true),
    (4, 'COORDINADOR', 'Coordinador de Seguridad', null, 4, true),
    (5, 'AUDITOR', 'Auditor de Calidad', null, 5, true)
on conflict (id) do nothing;

-- tipos_curso (2)
insert into public.tipos_curso (id, codigo, nombre, descripcion, vigencia_predeterminada_meses, activo) values
    (1, 'SEGURIDAD', 'Seguridad', null, 12, true),
    (2, 'NO_SEGURIDAD', 'No Seguridad', null, 24, true)
on conflict (id) do nothing;

-- modalidades_capacitacion (2)
insert into public.modalidades_capacitacion (id, codigo, nombre, descripcion, activo) values
    (1, 'INICIAL', 'Inicial', null, true),
    (2, 'RECURRENTE', 'Recurrente', null, true)
on conflict (id) do nothing;

-- modalidades_imparticion (3)
insert into public.modalidades_imparticion (id, codigo, nombre, descripcion, activo) values
    (1, 'PRESENCIAL', 'Presencial', null, true),
    (2, 'EN_LINEA', 'En línea', null, true),
    (3, 'MIXTA', 'Mixta', null, true)
on conflict (id) do nothing;

-- tipos_documento (9)
insert into public.tipos_documento (id, codigo, nombre, descripcion, activo) values
    (1, 'CONSTANCIA', 'Constancia', null, true),
    (2, 'EVALUACION', 'Evaluación', null, true),
    (3, 'LISTA_ASISTENCIA', 'Lista de asistencia', null, true),
    (4, 'EXAMEN', 'Examen', null, true),
    (5, 'IDENTIFICACION', 'Identificación', null, true),
    (6, 'COMPROBANTE', 'Comprobante', null, true),
    (7, 'OFICIO', 'Oficio', null, true),
    (8, 'RECONOCIMIENTO', 'Reconocimiento', null, true),
    (9, 'OTRO', 'Otro', null, true)
on conflict (id) do nothing;

-- formatos_constancia (2)
insert into public.formatos_constancia (id, codigo, nombre, descripcion, ruta_plantilla, activo) values
    (1, 'FORMATO_1', 'Formato de constancia 1', 'Concientización AVSEC, Plan Local de Seguridad y Plan de Contingencia.', null, true),
    (2, 'FORMATO_2', 'Formato de constancia 2', 'Cursos para personal de Seguridad.', null, true)
on conflict (id) do nothing;

-- cursos (9)
insert into public.cursos (id, tipo_curso_id, formato_constancia_id, escolaridad_minima_id, codigo, nombre, descripcion, vigencia_meses, calificacion_minima, duracion_horas, duracion_dias, tipo_contenido, version_programa, observaciones, activo) values
    (1, 1, 2, 2, 'TRONCO_COMUN', 'Tronco Común', null, 12, 80, null, null, null, null, null, true),
    (2, 1, 2, 2, 'GUARDIA_SEGURIDAD', 'Guardia de Seguridad', null, 12, 80, null, null, null, null, null, true),
    (3, 1, 2, 3, 'INSPECTOR_PEATONAL', 'Inspector peatonal y vehicular', null, 12, 80, null, null, null, null, null, true),
    (4, 1, 2, 3, 'PASAJEROS_EQUIPAJE_MANO', 'Inspección de pasajeros y equipaje de mano', null, 12, 80, null, null, null, null, null, true),
    (5, 1, 2, 3, 'EQUIPAJE_DOCUMENTADO', 'Inspección de equipaje documentado', null, 12, 80, null, null, null, null, null, true),
    (6, 1, 2, 3, 'CCTV', 'CCTV', null, 12, 80, null, null, null, null, null, true),
    (7, 1, 2, 3, 'SUPERVISOR_SEGURIDAD', 'Supervisor de Seguridad', null, 12, 80, null, null, null, null, null, true),
    (8, 1, 2, 4, 'COORDINADOR_SEGURIDAD', 'Coordinador de Seguridad', null, 12, 80, null, null, null, null, null, true),
    (9, 1, 2, 4, 'AUDITOR_CALIDAD', 'Auditor de Calidad', null, 12, 80, null, null, null, null, null, true)
on conflict (id) do nothing;

-- planes_formacion (8)
insert into public.planes_formacion (id, perfil_id, modalidad_capacitacion_id, codigo, nombre, descripcion, version, cupo_minimo, cupo_maximo, activo) values
    (1, 1, 1, 'GUARDIA_INICIAL', 'Guardia Inicial', null, '1.0', 1, 25, true),
    (2, 1, 2, 'GUARDIA_RECURRENTE', 'Guardia Recurrente', null, '1.0', 1, 25, true),
    (3, 2, 1, 'INSPECTOR_INICIAL', 'Inspector Inicial', null, '1.0', 1, 25, true),
    (4, 2, 2, 'INSPECTOR_RECURRENTE', 'Inspector Recurrente', null, '1.0', 1, 25, true),
    (5, 3, 1, 'SUPERVISOR_INICIAL', 'Supervisor Inicial', null, '1.0', 1, 25, true),
    (6, 3, 2, 'SUPERVISOR_RECURRENTE', 'Supervisor Recurrente', null, '1.0', 1, 25, true),
    (7, 4, 1, 'COORDINADOR_INICIAL', 'Coordinador Inicial', null, '1.0', 1, 25, true),
    (8, 4, 2, 'COORDINADOR_RECURRENTE', 'Coordinador Recurrente', null, '1.0', 1, 25, true)
on conflict (id) do nothing;

-- plan_formacion_cursos (46)
insert into public.plan_formacion_cursos (id, plan_formacion_id, curso_id, orden, dia_habil_inicio, duracion_dias_habiles, duracion_horas, obligatorio, observaciones) values
    (1, 2, 1, 1, 1, 1, null, true, null),
    (2, 2, 2, 2, 2, 2, null, true, null),
    (3, 1, 1, 1, 1, 2, null, true, null),
    (4, 1, 2, 2, 3, 2, null, true, null),
    (5, 4, 1, 1, 1, 1, null, true, null),
    (6, 4, 2, 2, 2, 1, null, true, null),
    (7, 4, 3, 3, 4, 1, null, true, null),
    (8, 4, 4, 4, 4, 1, null, true, null),
    (9, 4, 5, 5, 5, 1, null, true, null),
    (10, 4, 6, 6, 6, 1, null, true, null),
    (11, 3, 1, 1, 1, 2, null, true, null),
    (12, 3, 2, 2, 3, 2, null, true, null),
    (13, 3, 3, 3, 5, 2, null, true, null),
    (14, 3, 4, 4, 7, 2, null, true, null),
    (15, 3, 5, 5, 9, 1, null, true, null),
    (16, 3, 6, 6, 10, 1, null, true, null),
    (17, 5, 1, 1, 1, 2, null, true, null),
    (18, 5, 2, 2, 3, 2, null, true, null),
    (19, 5, 3, 3, 5, 2, null, true, null),
    (20, 5, 4, 4, 7, 2, null, true, null),
    (21, 5, 5, 5, 9, 1, null, true, null),
    (22, 5, 6, 6, 10, 1, null, true, null),
    (23, 5, 7, 7, 11, 1, null, true, null),
    (24, 6, 1, 1, 1, 1, null, true, null),
    (25, 6, 2, 2, 2, 1, null, true, null),
    (26, 6, 3, 3, 4, 1, null, true, null),
    (27, 6, 4, 4, 4, 1, null, true, null),
    (28, 6, 5, 5, 5, 1, null, true, null),
    (29, 6, 6, 6, 6, 1, null, true, null),
    (30, 6, 7, 7, 7, 1, null, true, null),
    (31, 7, 1, 1, 1, 2, null, true, null),
    (32, 7, 2, 2, 3, 2, null, true, null),
    (33, 7, 3, 3, 5, 2, null, true, null),
    (34, 7, 4, 4, 7, 2, null, true, null),
    (35, 7, 5, 5, 9, 1, null, true, null),
    (36, 7, 6, 6, 10, 1, null, true, null),
    (37, 7, 7, 7, 11, 1, null, true, null),
    (38, 7, 8, 8, 12, 1, null, true, null),
    (39, 8, 1, 1, 1, 1, null, true, null),
    (40, 8, 2, 2, 2, 1, null, true, null),
    (41, 8, 3, 3, 4, 1, null, true, null),
    (42, 8, 4, 4, 4, 1, null, true, null),
    (43, 8, 5, 5, 5, 1, null, true, null),
    (44, 8, 6, 6, 6, 1, null, true, null),
    (45, 8, 7, 7, 7, 1, null, true, null),
    (46, 8, 8, 8, 8, 1, null, true, null)
on conflict (id) do nothing;

-- ---------------------------------------------------------------------
-- Consecutivos de código de grupo (CodigoGrupoService / artisan
-- grupos:configurar-consecutivo): id 2 = REC (recurrente), id 3 = INI
-- (inicial). Ajusta el último número en Configuración → Consecutivos.
-- ---------------------------------------------------------------------
insert into public.consecutivos_grupo (id, ultimo_numero) values
    (2, 0),
    (3, 0)
on conflict (id) do nothing;

-- ---------------------------------------------------------------------
-- Series de folios del ANEXO E: AIFA/numero/SIGLA/ddmmaaaa/MEX
-- (modalidad 1 = Inicial → INI, modalidad 2 = Recurrente → REC).
-- Para otros años: Configuración → Series de folios.
-- ---------------------------------------------------------------------
insert into public.serie_folios (modalidad_capacitacion_id, anio, prefijo, sigla, sufijo, ultimo_numero, activo) values
    (1, 2026, 'AIFA', 'INI', 'MEX', 0, true),
    (2, 2026, 'AIFA', 'REC', 'MEX', 0, true),
    (1, 2027, 'AIFA', 'INI', 'MEX', 0, true),
    (2, 2027, 'AIFA', 'REC', 'MEX', 0, true)
on conflict (modalidad_capacitacion_id, anio) do nothing;

-- ---------------------------------------------------------------------
-- Duración de cada curso por modalidad, en minutos (base de la
-- propuesta de horarios y de la asignación de instructores).
-- Editable en Configuración → Duraciones.
-- ---------------------------------------------------------------------
insert into public.duraciones_capacitacion (modalidad_capacitacion_id, curso_id, minutos) values
    (1, 1, 985), (1, 2, 1080), (1, 3, 630), (1, 4, 655), (1, 5, 375), (1, 6, 380), (1, 7, 510),
    (2, 1, 480), (2, 2, 620), (2, 3, 450), (2, 4, 520), (2, 5, 270), (2, 6, 295), (2, 7, 235)
on conflict (modalidad_capacitacion_id, curso_id) do nothing;

-- Secuencias después de insertar con id explícito
select setval(pg_get_serial_sequence('public.tipos_organizacion', 'id'), greatest((select max(id) from public.tipos_organizacion), 1));
select setval(pg_get_serial_sequence('public.organizaciones', 'id'), greatest((select max(id) from public.organizaciones), 1));
select setval(pg_get_serial_sequence('public.areas', 'id'), greatest((select max(id) from public.areas), 1));
select setval(pg_get_serial_sequence('public.tipos_personal', 'id'), greatest((select max(id) from public.tipos_personal), 1));
select setval(pg_get_serial_sequence('public.clasificaciones_personal', 'id'), greatest((select max(id) from public.clasificaciones_personal), 1));
select setval(pg_get_serial_sequence('public.escolaridades', 'id'), greatest((select max(id) from public.escolaridades), 1));
select setval(pg_get_serial_sequence('public.perfiles', 'id'), greatest((select max(id) from public.perfiles), 1));
select setval(pg_get_serial_sequence('public.tipos_curso', 'id'), greatest((select max(id) from public.tipos_curso), 1));
select setval(pg_get_serial_sequence('public.modalidades_capacitacion', 'id'), greatest((select max(id) from public.modalidades_capacitacion), 1));
select setval(pg_get_serial_sequence('public.modalidades_imparticion', 'id'), greatest((select max(id) from public.modalidades_imparticion), 1));
select setval(pg_get_serial_sequence('public.tipos_documento', 'id'), greatest((select max(id) from public.tipos_documento), 1));
select setval(pg_get_serial_sequence('public.formatos_constancia', 'id'), greatest((select max(id) from public.formatos_constancia), 1));
select setval(pg_get_serial_sequence('public.cursos', 'id'), greatest((select max(id) from public.cursos), 1));
select setval(pg_get_serial_sequence('public.planes_formacion', 'id'), greatest((select max(id) from public.planes_formacion), 1));
select setval(pg_get_serial_sequence('public.plan_formacion_cursos', 'id'), greatest((select max(id) from public.plan_formacion_cursos), 1));

-- ---------------------------------------------------------------------
-- Administrador inicial (en Laravel se creaba a mano con tinker)
-- ---------------------------------------------------------------------
do $$
declare
    v_email text := 'admin@pisapp.local';           -- CORREO DEL ADMINISTRADOR (puedes cambiarlo)
    v_password text := 'CAMBIA-ESTA-CONTRASEÑA';    -- CONTRASEÑA INICIAL (cámbiala antes de ejecutar)
    v_nombre text := 'Administrador PISApp';
    v_auth uuid;
begin
    if v_password = 'CAMBIA-ESTA-CONTRASEÑA' then
        raise exception 'Cambia la CONTRASEÑA INICIAL del administrador en la sección final de seed.sql antes de ejecutar.';
    end if;
    if char_length(v_password) < 8 then
        raise exception 'La contraseña inicial debe tener al menos 8 caracteres.';
    end if;

    if not exists (select 1 from public.users where lower(email) = lower(v_email)) then
        select id into v_auth from auth.users where lower(email) = lower(v_email);
        if v_auth is null then
            v_auth := public._auth_create(v_email, v_password, v_nombre);
        end if;
        insert into public.users (auth_id, name, email, rol, activo)
        values (v_auth, v_nombre, lower(v_email), 'administrador', true);
    end if;
end;
$$;


-- Que la API (PostgREST) vea de inmediato las tablas y funciones nuevas.
notify pgrst, 'reload schema';

commit;
