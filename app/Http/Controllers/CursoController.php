<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCursoRequest;
use App\Http\Requests\UpdateCursoRequest;
use App\Models\Curso;
use App\Models\Escolaridad;
use App\Models\FormatoConstancia;
use App\Models\TipoCurso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CursoController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->get('buscar'));
        $estado = $request->get('estado', 'todos');

        $cursos = Curso::query()
            ->with([
                'tipoCurso',
                'formatoConstancia',
                'escolaridadMinima',
            ])
            ->when(
                $buscar !== '',
                function ($query) use ($buscar) {
                    $query->where(function ($subquery) use ($buscar) {
                        $subquery
                            ->where(
                                'codigo',
                                'like',
                                '%' . $buscar . '%'
                            )
                            ->orWhere(
                                'nombre',
                                'like',
                                '%' . $buscar . '%'
                            )
                            ->orWhere(
                                'descripcion',
                                'like',
                                '%' . $buscar . '%'
                            );
                    });
                }
            )
            ->when(
                $estado === 'activos',
                fn ($query) => $query->where('activo', true)
            )
            ->when(
                $estado === 'inactivos',
                fn ($query) => $query->where('activo', false)
            )
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view(
            'cursos.index',
            compact(
                'cursos',
                'buscar',
                'estado'
            )
        );
    }

    public function create(): View
    {
        $tiposCurso = TipoCurso::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $formatosConstancia = FormatoConstancia::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $escolaridades = Escolaridad::query()
            ->where('activo', true)
            ->orderBy('nivel_orden')
            ->orderBy('nombre')
            ->get();

        return view(
            'cursos.create',
            compact(
                'tiposCurso',
                'formatosConstancia',
                'escolaridades'
            )
        );
    }

    public function store(
        StoreCursoRequest $request
    ): RedirectResponse {
        $curso = Curso::create(
            $request->validated()
        );

        return redirect()
            ->route('cursos.show', $curso)
            ->with(
                'success',
                'Curso registrado correctamente.'
            );
    }

    public function show(Curso $curso): View
    {
        $curso->load([
            'tipoCurso',
            'formatoConstancia',
            'escolaridadMinima',
            'planesFormacion',
            'cursosProgramados',
        ]);

        return view(
            'cursos.show',
            compact('curso')
        );
    }

    public function edit(Curso $curso): View
    {
        $tiposCurso = TipoCurso::query()
            ->where(function ($query) use ($curso) {
                $query
                    ->where('activo', true)
                    ->orWhere(
                        'id',
                        $curso->tipo_curso_id
                    );
            })
            ->orderBy('nombre')
            ->get();

        $formatosConstancia = FormatoConstancia::query()
            ->where(function ($query) use ($curso) {
                $query->where('activo', true);

                if ($curso->formato_constancia_id) {
                    $query->orWhere(
                        'id',
                        $curso->formato_constancia_id
                    );
                }
            })
            ->orderBy('nombre')
            ->get();

        $escolaridades = Escolaridad::query()
            ->where(function ($query) use ($curso) {
                $query->where('activo', true);

                if ($curso->escolaridad_minima_id) {
                    $query->orWhere(
                        'id',
                        $curso->escolaridad_minima_id
                    );
                }
            })
            ->orderBy('nivel_orden')
            ->orderBy('nombre')
            ->get();

        return view(
            'cursos.edit',
            compact(
                'curso',
                'tiposCurso',
                'formatosConstancia',
                'escolaridades'
            )
        );
    }

    public function update(
        UpdateCursoRequest $request,
        Curso $curso
    ): RedirectResponse {
        $curso->update(
            $request->validated()
        );

        return redirect()
            ->route('cursos.show', $curso)
            ->with(
                'success',
                'Curso actualizado correctamente.'
            );
    }

    public function cambiarEstado(
        Curso $curso
    ): RedirectResponse {
        $curso->update([
            'activo' => ! $curso->activo,
        ]);

        return redirect()
            ->route('cursos.index')
            ->with(
                'success',
                $curso->activo
                    ? 'Curso activado correctamente.'
                    : 'Curso desactivado correctamente.'
            );
    }
}