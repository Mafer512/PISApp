# PISApp

Sistema de gestión de capacitación (Laravel 13, PHP 8.4): personal, cursos y planes de formación, grupos, instructores, horarios, listas de asistencia (Anexo E), resultados, constancias, vigencias y reportes. Incluye un Portal del Instructor.

> Lee también [ENTREGA_EMPRESA_LEER_PRIMERO.md](ENTREGA_EMPRESA_LEER_PRIMERO.md): describe el alcance y las restricciones de la entrega original. El primer commit del repositorio conserva esa entrega sin modificaciones (`SHA256_ARCHIVOS.txt` corresponde a ese commit).

## Arquitectura de despliegue

| Pieza | Servicio |
|---|---|
| Aplicación (PHP + Apache, imagen Docker) | Render — [`render.yaml`](render.yaml), [`Dockerfile`](Dockerfile) |
| Base de datos PostgreSQL | Supabase |

Al arrancar, el contenedor ejecuta las migraciones, carga los catálogos iniciales **solo si la base está vacía** y crea el administrador definido en `ADMIN_EMAIL` / `ADMIN_PASSWORD` (si ya existe, no lo modifica). Esto se controla con `RUN_MIGRATIONS=true`; para una base institucional existente déjalo en `false` y que TI ejecute las migraciones manualmente.

## Desplegar

1. **Supabase**: crea un proyecto (región *East US (North Virginia)*, la más cercana al servidor de Render) y copia la cadena de conexión **Session pooler** (botón *Connect* → *Session pooler*, puerto 5432, compatible con IPv4):
   `postgresql://postgres.<ref>:<contraseña>@aws-0-<región>.pooler.supabase.com:5432/postgres`
   Si la contraseña tiene caracteres especiales, codifícalos para URL (`@` → `%40`, `#` → `%23`, etc.).
2. **Render**: *New* → *Blueprint* → selecciona este repositorio. Render pedirá:
   - `DB_URL`: la cadena del paso 1.
   - `ADMIN_EMAIL` y `ADMIN_PASSWORD` (mínimo 8 caracteres).
   - `PISAPP_CONSECUTIVO_REC`, `PISAPP_CONSECUTIVO_INI`, `PISAPP_FOLIO_INI`, `PISAPP_FOLIO_REC`: próximo número de grupo y de folio por modalidad (ver abajo). Para un entorno de pruebas puede ser `1`.

   `APP_KEY` la genera Render y `APP_URL` se toma de la URL pública del servicio.
3. Al terminar el despliegue, abre `https://<servicio>.onrender.com/up` (debe responder 200) y entra con el administrador.

En el plan gratuito de Render el servicio se suspende tras 15 minutos sin uso; la primera visita posterior tarda alrededor de un minuto. El disco del contenedor no es persistente: los archivos subidos a `storage/` se pierden al redesplegar (los datos en Supabase no).

## Configuración inicial obligatoria (una sola vez)

La entrega no trae numeración oficial. Un responsable debe definirla con datos autorizados; ambos comandos se niegan a reiniciar o sobrescribir contadores ya usados.

```bash
# Próximo número de grupo REC e INI  →  códigos AIFA/<n>/INI/<ddmmaaaa>/NLU
php artisan pisapp:grupos:configurar-consecutivo <proximo_REC> <proximo_INI>

# Series de folios de listas de asistencia del año  →  AIFA/<n>/INI/<ddmmaaaa>/MEX
php artisan pisapp:folios:configurar-serie <año> <proximo_INI> <proximo_REC>
```

En Render (el plan gratuito no tiene consola) se configuran con las variables `PISAPP_CONSECUTIVO_REC`, `PISAPP_CONSECUTIVO_INI`, `PISAPP_FOLIO_INI` y `PISAPP_FOLIO_REC`: el contenedor las aplica al arrancar (folios del año actual y el siguiente) y, una vez en uso, no las vuelve a cambiar.

Otros comandos:

```bash
php artisan pisapp:admin correo@dominio --password=... [--actualizar]   # crear o restablecer administrador
php artisan pisapp:instructor-acceso <instructor_id> correo --password=...  # cuenta del Portal del Instructor
```

Para asignar instructores, los cursos deben tener clasificación AVSEC (`niveles_avsec`, `curso_nivel_avsec`) y los instructores certificaciones vigentes (`certificaciones_instructor`). Esos datos deben venir del catálogo institucional validado; la aplicación no los inventa ni los captura.

## Desarrollo local

```bash
composer install
cp .env.example .env          # ajusta DB_* (o usa DB_CONNECTION=sqlite)
php artisan key:generate
php artisan migrate
php artisan pisapp:catalogos-iniciales
php artisan pisapp:admin admin@pisapp.local --password=CambiaEsto123
php artisan serve
```

## Verificar que el sistema funciona

```bash
php artisan test
```

La suite ([`tests/`](tests/)) recorre, sobre una base limpia: inicio de sesión y permisos por rol, todas las pantallas administrativas, alta de personas e instructor, creación de grupo con su código, inscripción de participantes, captura de horarios, habilitación y asignación de instructor, lista de asistencia con folio y PDF, Anexo A en Word, captura de calificaciones, constancia y Portal del Instructor. También comprueba que en PostgreSQL las búsquedas no distingan mayúsculas.

Para correrla contra PostgreSQL/Supabase **sin tocar los datos reales**, usa un esquema aparte: las pruebas borran y recrean solo los esquemas del `search_path`.

```bash
# crea antes el esquema: CREATE SCHEMA pisapp_pruebas;
DB_CONNECTION=pgsql DB_URL="postgresql://..." DB_SEARCH_PATH=pisapp_pruebas php artisan test
```

Revisión manual sugerida tras desplegar: entrar como administrador → Personas (alta y búsqueda) → Instructores → Grupos → Nuevo grupo → agregar participantes → capturar horarios → Lista de asistencia → Reportes y Vigencias.

## Cambios respecto a la entrega del 26/11/2026

- **PostgreSQL / Supabase**: conexión `pgsql` con búsquedas `LIKE` insensibles a mayúsculas como en MySQL (`app/Database/`), `DB_SEARCH_PATH` configurable, soporte de proxy HTTPS (`TRUSTED_PROXIES`, `APP_FORCE_HTTPS`).
- **Migración nueva no destructiva** `2026_12_02_000001_…`: crea `habilitaciones_instructor`, `autorizaciones_aeroportuarias_instructor` y las columnas `certificaciones_instructor.nivel_avsec` / `fecha_inicio_vigencia`, que el código de elegibilidad de instructores consultaba pero ninguna migración creaba (error 500 al cargar niveles AVSEC).
- **Rutas retiradas**: `grupos.documentacion.oficio-inicio` y `grupos.documentacion.anexo-a` apuntaban a métodos inexistentes (error 500) y ninguna vista las enlazaba.
- **Comandos nuevos**: `pisapp:admin`, `pisapp:instructor-acceso`, `pisapp:catalogos-iniciales`, `pisapp:folios:configurar-serie`.
- **Despliegue**: `Dockerfile`, `docker/`, `render.yaml`, `.dockerignore`.
- **Pruebas**: `tests/` con la suite descrita arriba.

### Pendientes conocidos (requieren decisión institucional)

- **Horarios automáticos**: el generador usa una jornada fija de 08:00 a 16:00. Con las duraciones de `config/duraciones_capacitacion.php` y los días del plan sembrado, algunos cursos no caben (p. ej. Tronco Común inicial: 16 h 25 min en 2 días hábiles = máximo 16 h). La captura manual de horarios sí funciona. Hay que confirmar la jornada oficial o los días por curso.
- **Oficio de inicio**: la ruta existía, pero su implementación nunca se entregó.
- **Archivos privados** (listas Excel guardadas, constancias) en disco local del contenedor: para conservarlos entre despliegues conviene un almacenamiento persistente (p. ej. Supabase Storage).
