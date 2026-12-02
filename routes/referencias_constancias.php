<?php

use App\Http\Controllers\ReferenciaConstanciaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('/personas/{persona}/referencias-constancias', [ReferenciaConstanciaController::class, 'guardar'])
        ->name('personas.referencias-constancias.guardar');
    Route::delete('/personas/{persona}/referencias-constancias/{referencia}', [ReferenciaConstanciaController::class, 'eliminar'])
        ->name('personas.referencias-constancias.eliminar');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/personas/{persona}/carpeta-constancias', [ReferenciaConstanciaController::class, 'guardarCarpeta'])
        ->name('personas.carpeta-constancias.guardar');
    Route::delete('/personas/{persona}/carpeta-constancias', [ReferenciaConstanciaController::class, 'eliminarCarpeta'])
        ->name('personas.carpeta-constancias.eliminar');
});
