<?php

use App\Http\Controllers\ReporteAuditoriaExportacionController;
use Illuminate\Support\Facades\Route;

// Permisos consistentes con Reportes actuales: solo administrador autenticado.
Route::middleware(['web', 'auth', 'rol:administrador'])->group(function () {
    Route::get('/reportes/auditoria/exportar', [ReporteAuditoriaExportacionController::class, 'exportar'])
        ->name('reportes.auditoria.exportar');
});
