<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CursoOperacionController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('buscar', ''));
        $busqueda = mb_substr($busqueda, 0, 120);

        $cursosProgramados = CursoProgramado::query()
            ->with([
                'curso',
                'grupo.perfilGrupo',
                'grupo.modalidadCapacitacion',
                'instructor',
            ])
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($consulta) use ($busqueda) {
                    $consulta->whereHas('curso', function ($q) use ($busqueda) {
                        $q->where('nombre', 'like', '%' . $busqueda . '%');
                    })->orWhereHas('grupo', function ($q) use ($busqueda) {
                        $q->where('codigo', 'like', '%' . $busqueda . '%');
                    });
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('cursos.operacion_index', compact('cursosProgramados', 'busqueda'));
    }
}
