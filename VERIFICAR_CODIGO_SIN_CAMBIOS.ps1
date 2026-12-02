# No instala, no elimina ni actualiza BD. Compatible PowerShell 5.1.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
Write-Host 'PISApp: revision del codigo para preproduccion' -ForegroundColor Cyan
if (Test-Path .\.env) { Write-Warning 'Hay un archivo .env local. NO incluirlo al compartir el ZIP.' }
$php = (Get-Command php -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty Source)
if (-not $php -and (Test-Path 'C:\php84\php.exe')) { $php='C:\php84\php.exe' }
if (-not $php) { throw 'PHP no encontrado. Instala PHP compatible y revisa composer.json.' }
$errores=0
$archivos = Get-ChildItem -Path app,routes,config,database,bootstrap -Recurse -File -Filter '*.php'
foreach ($f in $archivos) {
    & $php -l $f.FullName *> $null
    if ($LASTEXITCODE -ne 0) { Write-Host "ERROR: $($f.FullName)" -ForegroundColor Red; $errores++ }
}
Write-Host "PHP verificado: $($archivos.Count); fallos: $errores"
if ($errores -gt 0) { throw 'No se debe desplegar con errores de sintaxis.' }
if (-not (Test-Path '.\vendor\autoload.php')) {
    Write-Warning 'Falta vendor: ejecutar composer install en el servidor antes de probar Laravel.'
} elseif (Test-Path '.\.env') {
    & $php artisan route:list
    if ($LASTEXITCODE -ne 0) { throw 'La lista de rutas de Laravel fallo.' }
    & $php artisan view:cache
    if ($LASTEXITCODE -ne 0) { throw 'La compilacion de vistas Blade fallo.' }
    & $php artisan migrate:status
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo validar la conexion y estado de migraciones.' }
} else { Write-Warning 'Falta .env: no se puede ejecutar la app hasta configurarla de forma segura.' }
Write-Host 'Revision estatica OK. Aun faltan pruebas con BD y permisos reales.' -ForegroundColor Green
