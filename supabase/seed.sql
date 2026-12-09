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
