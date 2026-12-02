<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlanFormacionRequest;
use App\Http\Requests\UpdatePlanFormacionRequest;
use App\Models\Curso;
use App\Models\ModalidadCapacitacion;
use App\Models\Perfil;
use App\Models\PlanFormacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanFormacionController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim(
            (string) $request->get('buscar')
        );

        $estado = $request->get(
            'estado',
            'todos'
        );

        $planes = PlanFormacion::query()
            ->with([
                'perfil',
                'modalidadCapacitacion',
            ])
            ->withCount('cursosDelPlan')
            ->when(
                $buscar !== '',
                function ($query) use ($buscar) {
                    $query->where(
                        function ($subquery) use ($buscar) {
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
                        }
                    );
                }
            )
            ->when(
                $estado === 'activos',
                fn ($query) =>
                    $query->where(
                        'activo',
                        true
                    )
            )
            ->when(
                $estado === 'inactivos',
                fn ($query) =>
                    $query->where(
                        'activo',
                        false
                    )
            )
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view(
            'planes-formacion.index',
            compact(
                'planes',
                'buscar',
                'estado'
            )
        );
    }

    public function create(): View
    {
        $perfiles = Perfil::query()
            ->where(
                'activo',
                true
            )
            ->orderBy(
                'nivel_jerarquia'
            )
            ->orderBy(
                'nombre'
            )
            ->get();

        $modalidades = ModalidadCapacitacion::query()
            ->where(
                'activo',
                true
            )
            ->orderBy(
                'nombre'
            )
            ->get();

        $cursos = Curso::query()
            ->where(
                'activo',
                true
            )
            ->with(
                'tipoCurso'
            )
            ->orderBy(
                'nombre'
            )
            ->get();

        return view(
            'planes-formacion.create',
            compact(
                'perfiles',
                'modalidades',
                'cursos'
            )
        );
    }

    public function store(
        StorePlanFormacionRequest $request
    ): RedirectResponse {
        $datos = $request->validated();

        $plan = DB::transaction(
            function () use ($datos) {
                $cursos = $datos['cursos'];

                unset(
                    $datos['cursos']
                );

                $plan = PlanFormacion::create(
                    $datos
                );

                foreach ($cursos as $curso) {
                    $plan
                        ->cursosDelPlan()
                        ->create($curso);
                }

                return $plan;
            }
        );

        return redirect()
            ->route(
                'planes-formacion.show',
                $plan
            )
            ->with(
                'success',
                'Plan de formación registrado correctamente.'
            );
    }

    public function show(
        PlanFormacion $plan
    ): View {
        $plan->load([
            'perfil',
            'modalidadCapacitacion',
            'cursosDelPlan' => function ($query) {
                $query
                    ->with(
                        'curso.tipoCurso'
                    )
                    ->orderBy(
                        'orden'
                    );
            },
        ]);

        return view(
            'planes-formacion.show',
            compact(
                'plan'
            )
        );
    }

    public function edit(
        PlanFormacion $plan
    ): View {
        $plan->load([
            'cursosDelPlan' => function ($query) {
                $query->orderBy(
                    'orden'
                );
            },
        ]);

        $perfiles = Perfil::query()
            ->where(
                function ($query) use ($plan) {
                    $query
                        ->where(
                            'activo',
                            true
                        )
                        ->orWhere(
                            'id',
                            $plan->perfil_id
                        );
                }
            )
            ->orderBy(
                'nivel_jerarquia'
            )
            ->orderBy(
                'nombre'
            )
            ->get();

        $modalidades = ModalidadCapacitacion::query()
            ->where(
                function ($query) use ($plan) {
                    $query
                        ->where(
                            'activo',
                            true
                        )
                        ->orWhere(
                            'id',
                            $plan->modalidad_capacitacion_id
                        );
                }
            )
            ->orderBy(
                'nombre'
            )
            ->get();

        $cursoIdsActuales = $plan
            ->cursosDelPlan
            ->pluck(
                'curso_id'
            );

        $cursos = Curso::query()
            ->where(
                function ($query) use ($cursoIdsActuales) {
                    $query->where(
                        'activo',
                        true
                    );

                    if (
                        $cursoIdsActuales->isNotEmpty()
                    ) {
                        $query->orWhereIn(
                            'id',
                            $cursoIdsActuales
                        );
                    }
                }
            )
            ->with(
                'tipoCurso'
            )
            ->orderBy(
                'nombre'
            )
            ->get();

        return view(
            'planes-formacion.edit',
            compact(
                'plan',
                'perfiles',
                'modalidades',
                'cursos'
            )
        );
    }

    public function update(
        UpdatePlanFormacionRequest $request,
        PlanFormacion $plan
    ): RedirectResponse {
        $datos = $request->validated();

        DB::transaction(
            function () use (
                $plan,
                $datos
            ) {
                $cursos = $datos['cursos'];

                unset(
                    $datos['cursos']
                );

                $plan->update(
                    $datos
                );

                $plan
                    ->cursosDelPlan()
                    ->delete();

                foreach ($cursos as $curso) {
                    $plan
                        ->cursosDelPlan()
                        ->create($curso);
                }
            }
        );

        return redirect()
            ->route(
                'planes-formacion.show',
                $plan
            )
            ->with(
                'success',
                'Plan de formación actualizado correctamente.'
            );
    }

    public function cambiarEstado(
        PlanFormacion $plan
    ): RedirectResponse {
        $plan->update([
            'activo' =>
                ! $plan->activo,
        ]);

        return redirect()
            ->route(
                'planes-formacion.index'
            )
            ->with(
                'success',
                $plan->activo
                    ? 'Plan de formación activado correctamente.'
                    : 'Plan de formación desactivado correctamente.'
            );
    }
}