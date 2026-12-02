<?php
// Se requiere desde routes/web.php DENTRO del grupo auth + rol:administrador,
// y ANTES del Route::resource('cursos', ...) para que no capture /cursos/operacion.
\Illuminate\Support\Facades\Route::get(
    '/cursos/operacion',
    [\App\Http\Controllers\CursoOperacionController::class, 'index']
)->middleware(['auth', 'rol:administrador'])->name('cursos.operacion.index');

\Illuminate\Support\Facades\Route::get(
    '/cursos/operacion/grupos/{grupo}',
    [\App\Http\Controllers\GrupoController::class, 'show']
)->middleware(['auth', 'rol:administrador'])->name('cursos.operacion.grupo');
