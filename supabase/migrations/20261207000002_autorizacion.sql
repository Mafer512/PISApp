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
