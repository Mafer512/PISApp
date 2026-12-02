# PISApp — Entrega de código consolidada (26 noviembre 2026)

**ESTADO: ENTREGA TÉCNICA PARA VALIDACIÓN / PREPRODUCCIÓN. NO AUTORIZADA COMO PRODUCCIÓN SIN PRUEBAS.**

Este paquete conserva el proyecto Laravel de `PISApp-ENTREGA.zip` y actualiza el código de `app/`, `routes/` y `resources/views/` con la copia más reciente aportada para revisión (`PISApp_codigo_para_revision.zip`), así como la creación desde Excel V5 corregida y la reparación del error 500 de la vista de importación.

## Qué contiene
- Código Laravel, controladores, vistas, modelos, servicios, rutas, migraciones y assets CSS/JS de la entrega de origen.
- Menú Cursos con catálogo y cursos programados; Grupos con acceso a creación desde Excel.
- Importador Excel institucional V5: reconoce propuestas por perfil, modalidad y plan; permite grupos de **1 a 25 participantes** y alta controlada de personal desde lista autorizada; sin exigir historial previo para inscribirse.
- Normativa de programación: **10 días mínimos de anticipación** (independiente del cupo mínimo 1).
- Paneles de instructores, programación y resultados, expediente, constancias referenciadas e información histórica del conjunto de archivos recibido.
- Migraciones documentales exactas añadidas posteriormente; migración complementaria **no destructiva** para tablas auxiliares ausentes en instalaciones nuevas.

**NO INCLUYE:** `.env` real, usuarios y contraseñas, base de datos (`.sql`), hojas Excel con datos de personas, constancias oficiales PDF, archivos privados de `storage/`, dependencias `vendor/` y `node_modules/`, compilación de assets `public/build/`, ni una conexión real con el repositorio documental empresarial.

## Restricciones del alcance
1. El ZIP original del usuario es de inicios de noviembre y **no es una copia completa del disco local a 26/11**. `app/routes/views` se integraron desde una captura posterior, pero otros componentes del proyecto (config, migrations anteriores, JS/CSS y tests) parten del ZIP antiguo. Comparar antes de reemplazar un sistema existente.
2. Las migraciones de constancias provienen de paquetes anteriores que se integraron. **La estructura de la base de datos operativa real no se ha recibido**. Un DBA debe inspeccionar `php artisan migrate:status`, revisar las migraciones pendientes y respaldar antes de ejecutar `migrate --force`. Migrar no importa los expedientes ni conserva por sí solo las personas, grupos y folios de la instancia local.
3. Los consecutivos REC/INI en `consecutivos_grupo` **no están inicializados con números oficiales**; un responsable debe autorizarlos, verificar grupos emitidos y configurarlos una sola vez.
4. La tabla de niveles AVSEC se crea vacía en instalaciones nuevas. Los niveles y autorizaciones tienen que provenir del catálogo institucional validado. No asignar instructores sin esa información.
5. El Excel como origen de inscritos es una regla de proceso proporcionada por el usuario. Validar formalmente su aplicación con la empresa, identidades, duplicados y posibles permisos para operar sobre personas.
6. El apartado de PDF oficiales continúa **pendiente de integración** con el repositorio de la empresa. No hay sincronización automática por hospedar el código.
7. La creación / inscripción desde Excel V5 y los permisos por rol necesitan pruebas end-to-end sobre una copia de la base institucional. No se ejecutaron aquí por falta de `vendor` y de BD empresarial. El análisis PHP estático no reemplaza pruebas reales.

## Procedimiento sugerido por el área de TI (entorno de PREPRODUCCIÓN)
1. Guardar por separado un **respaldo cifrado** de la BD, y si corresponde del almacenamiento privado, mediante un canal autorizado. No enviarlo en este ZIP público.
2. Descomprimir a una carpeta nueva; **no copiar encima de la app operativa** ni usar `migrate:fresh`, `db:wipe` ni `db:seed` sobre la base existente.
3. En el servidor instalar PHP compatible con `composer.json`, extensiones para Laravel/PhpSpreadsheet, Composer, y MariaDB/MySQL. Requiere PHP `^8.3`; el desarrollo se probó localmente con PHP 8.4 y Laravel 13.
4. Ejecutar `composer install --no-dev --prefer-dist --optimize-autoloader` desde la raíz del proyecto, verificando `composer.lock`.
5. Crear `.env` a partir de `.env.example` **en el servidor**, con clave de aplicación persistente, host y credenciales propias de la empresa, URL real HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, `PISAPP_HORAS_DEMO=false`. **No usar el APP_KEY de desarrollo**. Si se migra una BD que contenga datos cifrados, gestionar su clave con el administrador antes de cualquier cambio.
6. Dar permisos de escritura solo a `storage/` y `bootstrap/cache/`. Servir exclusivamente desde `public/` (no exponer la raíz Laravel). Deshabilitar listados de carpetas y los backups accesibles por HTTP.
7. Ejecutar comprobaciones no destructivas: `php artisan about`, `php artisan route:list`, `php artisan migrate:status`, `php artisan view:cache`; revisar los resultados. En Windows ejecutar el script `VERIFICAR_CODIGO_SIN_CAMBIOS.ps1` desde esta carpeta.
8. Una vez respaldada y revisada la BD, TI decide las migraciones pendientes. **Nunca ejecutar una migración directamente en producción sin probar su resultado en una copia.**
9. Probar: autenticación y roles; catálogo personal, cursos, instructor/participante; importación de Excel autorizada, creación grupo 1 persona y 25, separación por perfiles, 10 días, folio sin repetición, matrícula/CURP contradictorios, calificaciones y constancias; respaldos y restauración; acceso sólo HTTPS.
10. Solo después de aprobación formal, desplegar controladamente en producción y monitorear logs / errores.

## Operación y respaldo de datos
- **Código:** este ZIP; actualización posterior como versión nueva, no copiar sobre archivos modificados sin comparar.
- **Datos:** BD MariaDB/MySQL cifrada y restaurada por TI; NO contenida aquí. Los usuarios y el historial no aparecerán automáticamente al subir el ZIP.
- **Constancias:** repositorio institucional por integrar; emisión por grupo puede vincular documentos individuales por persona y curso después de validación.
- **Archivos privados:** contenidos en `storage/app/private` del servidor operativo, si existen, son independientes del código y requieren manejo autorizado.

## Avisos de entrega
El código se integró a partir de fuentes facilitadas en esta conversación. Se verificó la sintaxis PHP de los archivos incluidos y la existencia de archivos requeridos; **no se certifica que el sistema funcione íntegramente en un servidor nuevo sin pruebas de integración y migraciones/BD revisadas**.
