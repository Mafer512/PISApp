# VERSIÓN WEB SIN PHP — GITHUB PAGES + SUPABASE

## 1. Qué cambió

PISApp ahora se publica como **aplicación web estática** en GitHub Pages, sin servidor PHP.
La lógica de negocio que vivía en Laravel se trasladó a **PostgreSQL de Supabase** (funciones SQL y reglas RLS):

| Laravel (PHP) | Versión web |
|---|---|
| `database/migrations`, `database/seeders`, `config/duraciones_capacitacion.php` | `supabase/migrations/*.sql`, `supabase/seed.sql` |
| `app/Services/*` (CodigoGrupoService, GeneradorCalendarioGrupoService, AsignacionInstructorService, FolioListaAsistenciaService, ResultadoCapacitacionService…) | Funciones SQL (RPC) en `supabase/migrations/…_grupos.sql`, `…_resultados.sql`, `…_listas_asistencia.sql`… |
| `GeneradorHorariosPropuestosService` | `web/src/lib/horarios.js` (propuesta en el navegador) + `guardar_horarios_grupo` (guardado atómico, el servidor vuelve a validar) |
| Middleware de roles, `Policies` | Funciones `is_admin()` / `current_instructor_id()` + reglas RLS (`…_seguridad.sql`) |
| `FormRequest` (validaciones) | Validaciones dentro de cada RPC, con los mismos mensajes |
| Controladores y rutas | Una RPC por acción + enrutador `web/src/lib/router.js` (`#/grupos/…`) |
| Vistas Blade | `web/src/views/**` (mismos estilos institucionales) |
| PDF con DomPDF (lista de asistencia, constancia) | Páginas imprimibles: *Imprimir → Guardar como PDF* |
| Exportación Excel de auditoría | Exportación CSV (abre en Excel) desde Reportes |
| Comandos `artisan pisapp:*` (administrador, consecutivos, folios, acceso de instructor) | Pantalla **Configuración** |
| Disco privado `storage/app/private` | Supabase Storage, bucket privado `archivos` |
| Sesión Laravel | Supabase Auth (correo y contraseña) |

La aplicación Laravel original se conserva en el repositorio como referencia; la versión publicable vive en `web/` y `supabase/`.

## 2. Publicar (una sola vez)

### 2.1 Supabase

1. Cree un proyecto **nuevo** en <https://supabase.com> (región sugerida: la más cercana a México).
2. **Authentication → Sign In / Providers → Email**: desactive *Allow new users to sign up*. Las cuentas solo las crea el Administrador desde la app.
3. Abra `supabase/instalar.sql` y, al final, **cambie la contraseña inicial** (busque `CONTRASEÑA INICIAL`; si quiere, cambie también el correo `admin@pisapp.local`).
   Si deja la contraseña de ejemplo, la instalación se cancela sin modificar nada.
4. Péguelo completo en **SQL Editor → New query** y presione **Run**.
   Crea tablas, reglas de seguridad, funciones, el bucket `archivos`, los catálogos iniciales y la cuenta del administrador. Todo corre en una sola transacción: si algo falla, no queda nada a medias.
5. En **Project Settings → API** copie la **Project URL** y la **anon / publishable key**. Esa clave es pública por diseño; la seguridad la aplican las reglas RLS.
   **Nunca** use la clave `service_role` / `sb_secret_…` en la aplicación web.

### 2.2 GitHub

1. **Settings → Secrets and variables → Actions → pestaña Variables → New repository variable**:
   - `SUPABASE_URL` = Project URL
   - `SUPABASE_ANON_KEY` = anon / publishable key
2. **Settings → Pages → Build and deployment → Source: GitHub Actions**.
3. **Actions → Publicar PISApp en GitHub Pages → Run workflow**. Cada `push` a `main` que toque `web/` vuelve a publicar.
4. La app queda en **<https://mafer512.github.io/PISApp/>**.

### 2.3 Primer acceso

1. Entre con el correo y la contraseña que definió en el instalador.
2. Menú de usuario → **Cambiar contraseña** (pantalla Mi cuenta): cambie la contraseña.
3. **Configuración** (solo administradores):
   - **Consecutivos de grupo**: capture el último número usado de REC e INI (el siguiente grupo toma el número siguiente).
   - **Series de folios**: el instalador crea las series 2026 y 2027 de ambas modalidades desde 0. Capture el último folio oficial usado antes de confirmar la primera lista.
   - **Niveles AVSEC**: dé de alta los niveles y marque qué cursos cubre cada uno (sin esto no se pueden asignar instructores).
   - **Duraciones de cursos**: revise los minutos por curso y modalidad.
   - **Usuarios**: dé de alta a los administradores y las cuentas del Portal del Instructor (primero registre al instructor en **Instructores**).

### 2.4 Actualizaciones de la base de datos

`instalar.sql` es solo para una instalación nueva (se detiene si PISApp ya está instalado). Cuando se agregue un archivo en `supabase/migrations/`, en una base ya instalada se corre **solo ese archivo** en el SQL Editor.

| Archivo | Qué agrega |
|---|---|
| `20261218000001_importacion_mariadb.sql` | Columnas `fecha_emision` y `archivo_documento` de autorizaciones aeroportuarias, para importar el respaldo de la base MariaDB original sin perder datos. |

Para regenerar el instalador después de cambiar migraciones o datos iniciales:

```bash
bash supabase/generar_instalar.sh
```

## 3. Desarrollo local

```bash
cd web
cp .env.example .env      # y llene VITE_SUPABASE_URL / VITE_SUPABASE_ANON_KEY
npm install
npm run dev               # http://localhost:5173
npm test                  # pruebas de horarios, fechas y escape de HTML
npm run build             # genera web/dist
```

Alternativa sin variables: edite `config.js` en la raíz del sitio publicado (solo URL y clave publicable).

## 4. Diferencias respecto a la versión PHP

- **PDF** (lista de asistencia Anexo E, comunicado, lista vertical Anexo A, constancia): se generan con el diálogo de impresión del navegador (*Guardar como PDF*) con el mismo diseño.
- **Auditoría histórica**: se exporta en CSV (abre directamente en Excel) en lugar de `.xlsx`.
- **Recuperación de contraseña por correo y registro público**: no se incluyen; el Administrador restablece contraseñas desde Configuración → Usuarios.
- **Seguridad**: toda escritura sensible pasa por funciones del servidor con validación de rol; las funciones internas (`_…`) no se pueden llamar desde el navegador; el instructor solo ve sus propios cursos.

## 5. Solución de problemas

- *La app muestra "Falta configurar la conexión a Supabase"*: faltan las variables `SUPABASE_URL` / `SUPABASE_ANON_KEY` o el flujo no se volvió a ejecutar después de crearlas.
- *`PISApp ya está instalado en este proyecto`*: el instalador se detuvo para no duplicar datos. Use un proyecto nuevo o aplique solo las migraciones nuevas.
- *`Cambia la CONTRASEÑA INICIAL…`*: edite la contraseña al final de `instalar.sql` y vuelva a ejecutarlo.
- *`permission denied` sobre el esquema `auth` al ejecutar el instalador*: su proyecto restringe la escritura en `auth`. Cree la cuenta en **Authentication → Users → Add user** y avise al equipo técnico para vincularla a `public.users`.
- *"No existe una serie de folios activa para la modalidad seleccionada en el año…"*: cree la serie del año del curso en Configuración → Series de folios.
- *La propuesta automática de horarios no cabe*: la jornada es de 08:00 a 16:00 (igual que en Laravel). Algunos cursos, como Tronco Común inicial (16 h 25 min en 2 días), requieren captura manual o más días.
