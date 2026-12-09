# PISApp — Programa Institucional de Seguridad · Gestión de Capacitación
### Personal, cursos, grupos, instructores, listas de asistencia, resultados, constancias y vigencias
**Aeropuerto Internacional Felipe Ángeles (AIFA)**

---

[![Supabase](https://img.shields.io/badge/Supabase-PostgreSQL-3ECF8E?logo=supabase&logoColor=white)](https://supabase.com)
[![Vite](https://img.shields.io/badge/Vite-8-646CFF?logo=vite&logoColor=white)](https://vite.dev)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES2022-F7DF1E?logo=javascript&logoColor=black)](web/src)
[![GitHub Pages](https://img.shields.io/badge/GitHub_Pages-publicado-222?logo=github&logoColor=white)](https://mafer512.github.io/PISApp/)
[![Pruebas web](https://img.shields.io/badge/Pruebas_web-13%20passed-success?logo=nodedotjs&logoColor=white)](web/tests)
[![Laravel](https://img.shields.io/badge/Laravel-13_(referencia)-FF2D20?logo=laravel&logoColor=white)](#9-versión-laravel-original-referencia)

---

> **Versión web sin PHP (GitHub Pages + Supabase):** la carpeta [`web/`](web/) contiene la aplicación estática y [`supabase/`](supabase/) la base de datos con toda la lógica de negocio.
> Sitio: **<https://mafer512.github.io/PISApp/>** · Guía de publicación: [docs/despliegue_github_pages_supabase.md](docs/despliegue_github_pages_supabase.md).

---

## 1. VISIÓN GENERAL

**PISApp** administra el ciclo completo de capacitación del personal de seguridad de la aviación (AVSEC) del AIFA: desde el registro de la persona hasta la constancia y el control de vigencias.

| Módulo | Qué hace |
|---|---|
| **Personas** | Alta, edición y búsqueda del personal (AIFA, Guardia Nacional, prestadores), con historial de cursos y vigencias por persona. |
| **Cursos y planes de formación** | Catálogo de cursos por perfil y modalidad (Inicial / Recurrente) con orden, días hábiles y duración. |
| **Instructores** | Registro, certificaciones, autorizaciones y habilitaciones; elegibilidad por nivel AVSEC. |
| **Grupos** | Código automático (`AIFA/<n>/INI|REC/…`), calendario por días hábiles, participantes, horarios (manual o propuesta automática 08:00–16:00) y asignación de instructores (manual o automática). |
| **Listas de asistencia** | Anexo E con folio oficial (`AIFA/<n>/INI/<ddmmaaaa>/MEX`), comunicado y lista vertical Anexo A, imprimibles a PDF. |
| **Resultados y constancias** | Calificaciones por grupo o desde el Portal del Instructor; acreditación automática y constancia imprimible. |
| **Vigencias y reportes** | Vigencias de personal e instructores (vigente / próxima a vencer / vencida), indicadores y exportación de auditoría histórica. |
| **Portal del Instructor** | El instructor ve solo sus cursos y captura calificaciones al terminar la última sesión. |
| **Configuración** | Usuarios, duraciones, niveles AVSEC, series de folios y consecutivos de grupo. |

---

## 2. ARQUITECTURA TÉCNICA

```
[Navegador]  https://mafer512.github.io/PISApp/
     │   Aplicación estática (Vite + JavaScript, enrutador #/…)
     │   web/src/views/** · web/src/lib/** (sesión, formularios, horarios)
     ▼ HTTPS
[Supabase]
     ├── Auth ............. inicio de sesión por correo; sin registro público
     ├── PostgREST ........ lectura de tablas y vistas (respetando RLS)
     ├── RPC (funciones) .. toda escritura con reglas de negocio:
     │                      crear_grupo, guardar_horario, asignar_instructor,
     │                      confirmar_folio_lista, registrar_resultados_instructor…
     ├── RLS .............. is_admin() / current_instructor_id(): el instructor
     │                      solo ve sus cursos; funciones internas _… bloqueadas
     └── Storage .......... bucket privado "archivos"
```

---

## 3. FLUJO OPERATIVO

```
 Personas ──► Nuevo grupo (plan + modalidad + fecha) ──► Código AIFA/<n>/INI|REC/…
                     │
                     ▼
            Participantes (candidatos por perfil)
                     │
                     ▼
            Horarios por curso ──► Instructor (manual / automático, por nivel AVSEC)
                     │
                     ▼
            Lista de asistencia ──► Confirmar folio (Anexo E) ──► PDF
                     │
                     ▼
            Calificaciones (admin o Portal del Instructor)
                     │
                     ▼
            Acreditación ──► Constancia ──► Vigencias y reportes
```

### Reglas de negocio clave
1. **Consecutivos atómicos:** el código de grupo y el folio de lista se asignan con bloqueo de fila; no se repiten.
2. **Folio inmutable:** una vez confirmado, el Anexo E conserva la fotografía de los datos (participantes, instructor, fechas).
3. **Horario completo:** el instructor solo se asigna cuando las sesiones suman exactamente la duración del curso.
4. **Captura al terminar:** el instructor captura calificaciones hasta que concluye la última sesión del curso.
5. **Vigencia:** se calcula desde la acreditación con los meses del curso; "próxima a vencer" = 30 días.

---

## 4. ROLES

| Rol | Facultades |
|---|---|
| **Administrador** | Todo el sistema: personas, catálogos, grupos, horarios, instructores, folios, calificaciones, constancias, reportes y Configuración. |
| **Instructor** | Portal del Instructor: sus cursos, horario, participantes y captura de calificaciones. |

No hay cuentas de demostración: el instalador crea **un** administrador con la contraseña que usted define; el resto de las cuentas se crean en **Configuración → Usuarios**.

---

## 5. PUBLICAR (UNA SOLA VEZ)

Resumen (detalle en [docs/despliegue_github_pages_supabase.md](docs/despliegue_github_pages_supabase.md)):

1. **Supabase:** proyecto nuevo → *Authentication → Email*: desactivar *Allow new users to sign up*.
2. Editar en [`supabase/instalar.sql`](supabase/instalar.sql) la **CONTRASEÑA INICIAL** (y, si se desea, el correo `admin@pisapp.local`) → *SQL Editor → Run*.
3. **GitHub:** *Settings → Secrets and variables → Actions → Variables*: `SUPABASE_URL` y `SUPABASE_ANON_KEY` (clave publicable; **nunca** la `service_role`).
4. *Settings → Pages → Source: GitHub Actions* → *Actions → Publicar PISApp en GitHub Pages → Run workflow*.
5. Entrar a <https://mafer512.github.io/PISApp/>, cambiar la contraseña y completar **Configuración** (consecutivos, series de folios, niveles AVSEC).

---

## 6. DESARROLLO LOCAL Y PRUEBAS

```bash
cd web
cp .env.example .env      # VITE_SUPABASE_URL / VITE_SUPABASE_ANON_KEY
npm install
npm run dev               # http://localhost:5173
npm test                  # horarios propuestos, fechas, nombres y escape de HTML
npm run build             # genera web/dist
```

Revisión manual sugerida tras publicar: Personas (alta y búsqueda) → Instructores → Grupos → Nuevo grupo → participantes → horarios → instructor → Lista de asistencia (confirmar folio y PDF) → calificaciones → constancia → Vigencias y Reportes → Portal del Instructor.

---

## 7. ESTRUCTURA DEL REPOSITORIO

```
web/                      Aplicación publicable (GitHub Pages)
  src/lib/                api, sesión, enrutador, formularios, formatos, horarios
  src/views/pages/        pantallas (personas, cursos, grupos, listas, portal…)
  src/styles/             estilos institucionales (mismos de las vistas Blade)
  tests/                  pruebas con node --test
supabase/
  migrations/*.sql        esquema, autorización, lógica de negocio (RPC) y seguridad (RLS)
  seed.sql                catálogos iniciales, folios, duraciones y administrador
  instalar.sql            instalador completo (generado con generar_instalar.sh)
.github/workflows/        compilación y publicación en GitHub Pages
docs/                     guía de despliegue
app/ database/ resources/ routes/ tests/ …   versión Laravel original (referencia)
```

---

## 8. EQUIVALENCIAS LARAVEL → WEB

| Laravel | Versión web |
|---|---|
| `database/migrations`, seeders, `config/duraciones_capacitacion.php` | `supabase/migrations/*.sql`, `supabase/seed.sql` |
| `CodigoGrupoService`, `GeneradorCalendarioGrupoService` | RPC `crear_grupo`, `generar_calendario_grupo` |
| `AsignacionInstructorService`, elegibilidad AVSEC | RPC `instructores_para_curso`, `asignar_instructor`, `asignar_instructor_automatico` |
| `GeneradorHorariosPropuestosService` | `web/src/lib/horarios.js` + RPC `guardar_horarios_grupo` |
| `FolioListaAsistenciaService` + DomPDF | RPC `lista_asistencia`, `confirmar_folio_lista` + páginas imprimibles |
| `ResultadoCapacitacionService`, Portal del Instructor | RPC de calificaciones + `#/portal-instructor` |
| Vigencias y reportes (Excel) | Vistas `vista_vigencias`, `vista_reporte_acreditaciones`, `vista_auditoria_historica` + CSV |
| Comandos `artisan pisapp:*` | Pantalla **Configuración** |
| Middleware de rol y policies | RLS + `_requiere_admin()` en cada RPC administrativa |

### Pendientes de la versión web
- **Importaciones desde Excel**: lista de capacitación (`grupos.lista.*`), grupos desde Excel (`grupos.excel.*`) e historial de capacitaciones (`importaciones.historica.*`). Por ahora los participantes se agregan desde la ficha del grupo.
- **Grupos sugeridos y planificación automática** (`grupos.sugeridos.*`, `grupos.planificacion-automatica`).
- **Documentación del grupo y Anexo A en Word**: la lista vertical Anexo A sí está disponible en versión imprimible/PDF.
- **Días inhábiles**: la tabla existe pero, igual que en Laravel, el calendario solo excluye sábados y domingos.
- **Jornada de horarios automáticos**: fija de 08:00 a 16:00 (como en Laravel); algunos cursos no caben (p. ej. Tronco Común inicial: 16 h 25 min en 2 días) y requieren captura manual o confirmar la jornada oficial.

---

## 9. VERSIÓN LARAVEL ORIGINAL (REFERENCIA)

La aplicación Laravel 13 (PHP 8.4) se conserva completa (`app/`, `database/`, `resources/`, `routes/`, `tests/`) junto con su despliegue en Render ([`render.yaml`](render.yaml), [`Dockerfile`](Dockerfile)).
Lee también [ENTREGA_EMPRESA_LEER_PRIMERO.md](ENTREGA_EMPRESA_LEER_PRIMERO.md): describe el alcance de la entrega original; el primer commit del repositorio la conserva sin modificaciones (`SHA256_ARCHIVOS.txt` corresponde a ese commit).

```bash
composer install
cp .env.example .env          # ajusta DB_* (o usa DB_CONNECTION=sqlite)
php artisan key:generate
php artisan migrate
php artisan pisapp:catalogos-iniciales
php artisan pisapp:admin admin@pisapp.local --password=CambiaEsto123
php artisan serve
php artisan test              # suite del flujo principal
```

Para correr la suite contra PostgreSQL/Supabase **sin tocar datos reales**, usa un esquema aparte (`DB_SEARCH_PATH=pisapp_pruebas`): las pruebas borran y recrean solo los esquemas del `search_path`.
