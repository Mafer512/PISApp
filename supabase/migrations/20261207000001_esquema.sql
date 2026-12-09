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
