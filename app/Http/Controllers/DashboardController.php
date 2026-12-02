<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Grupo;
use App\Models\Persona;
use App\Models\ResultadoCapacitacion;

class DashboardController extends Controller
{
    public function index()
    {
        $totalPersonas = Persona::where('activo', true)->count();

        $totalCursos = Curso::where('activo', true)->count();

        $totalGrupos = Grupo::count();

        $totalAcreditaciones = ResultadoCapacitacion::where(
            'acreditado',
            true
        )->count();

        return view('dashboard', compact(
            'totalPersonas',
            'totalCursos',
            'totalGrupos',
            'totalAcreditaciones'
        ));
    }
}