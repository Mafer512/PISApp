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
