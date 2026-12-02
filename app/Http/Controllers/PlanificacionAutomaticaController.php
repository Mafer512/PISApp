<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use App\Services\BorradorIntegralPlanificacionService;
use Illuminate\Contracts\View\View;

class PlanificacionAutomaticaController extends Controller
{
    /**
     * Muestra el borrador de planificación del grupo.
     *
     * Solo lectura: no guarda sesiones ni asignaciones.
     */
    public function show(
        Grupo $grupo,
        BorradorIntegralPlanificacionService $planificador
    ): View {
        $borrador = $planificador->generar(
            (int) $grupo->id,
            '08:00',
            '16:00'
        );

        return view('planificacion-automatica.show', [
            'grupo' => $grupo,
            'borrador' => $borrador,
        ]);
    }
}
