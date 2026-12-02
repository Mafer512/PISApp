<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Instructor;
use App\Models\Persona;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstructorController extends Controller
{
    /**
     * Mostrar catálogo de instructores.
     */
    public function index(Request $request)
    {
        $buscar = trim(
            (string) $request->query('buscar', '')
        );

        $instructores = Instructor::query()
            ->with([
                'persona.tipoPersonal',
                'persona.adscripcionActual.organizacion',
                'certificacionActual',
                'autorizacionesCurso.curso',
            ])
            ->when(
                $buscar !== '',
                function ($query) use ($buscar) {
                    $query->where(
                        function ($query) use ($buscar) {
                            /*
                            |--------------------------------------------------------------------------
                            | Instructor externo
                            |--------------------------------------------------------------------------
                            */

                            $query
                                ->where(
                                    'nombre_externo',
                                    'like',
                                    "%{$buscar}%"
                                )

                                /*
                                |--------------------------------------------------------------------------
                                | Instructor relacionado con Personal
                                |--------------------------------------------------------------------------
                                */

                                ->orWhereHas(
                                    'persona',
                                    function ($personaQuery) use ($buscar) {
                                        $personaQuery
                                            ->where(
                                                'nombres',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhere(
                                                'apellido_paterno',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhere(
                                                'apellido_materno',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhere(
                                                'curp',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhere(
                                                'numero_empleado',
                                                'like',
                                                "%{$buscar}%"
                                            )
                                            ->orWhere(
                                                'matricula_gn',
                                                'like',
                                                "%{$buscar}%"
                                            );
                                    }
                                )

                                /*
                                |--------------------------------------------------------------------------
                                | Búsqueda por certificación existente
                                |--------------------------------------------------------------------------
                                */

                                ->orWhereHas(
                                    'certificaciones',
                                    function ($certificacionQuery) use ($buscar) {
                                        $certificacionQuery->where(
                                            'numero_certificacion',
                                            'like',
                                            "%{$buscar}%"
                                        );
                                    }
                                );
                        }
                    );
                }
            )
            ->orderByDesc('activo')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view(
            'instructores.index',
            compact(
                'instructores',
                'buscar'
            )
        );
    }

    /**
     * Mostrar formulario para registrar instructor.
     */
    public function create()
    {
        /*
        |--------------------------------------------------------------------------
        | Personal disponible
        |--------------------------------------------------------------------------
        */

        $personas = Persona::query()
            ->with([
                'tipoPersonal',
                'adscripcionActual.organizacion',
            ])
            ->where('activo', true)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Cursos activos
        |--------------------------------------------------------------------------
        */

        $cursos = Curso::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'instructores.create',
            compact(
                'personas',
                'cursos'
            )
        );
    }

    /**
     * Guardar instructor.
     *
     * Las certificaciones NO se capturan desde este proceso.
     * Se mostrarán cuando exista información institucional
     * asociada al instructor.
     */
    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validación
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate([
            'persona_id' => [
                'nullable',
                'integer',
                'exists:personas,id',
            ],

            'nombre_externo' => [
                'nullable',
                'string',
                'max:255',
            ],

            'activo' => [
                'nullable',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Cursos autorizados
            |--------------------------------------------------------------------------
            */

            'autorizaciones' => [
                'nullable',
                'array',
            ],

            'autorizaciones.*.curso_id' => [
                'required',
                'integer',
                'distinct',
                'exists:cursos,id',
            ],

            'autorizaciones.*.fecha_autorizacion' => [
                'required',
                'date',
            ],

            'autorizaciones.*.fecha_vencimiento' => [
                'required',
                'date',
            ],

            'autorizaciones.*.activo' => [
                'nullable',
                'boolean',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Instructor interno o externo
        |--------------------------------------------------------------------------
        */

        $this->validarOrigenInstructor($datos);

        /*
        |--------------------------------------------------------------------------
        | Evitar duplicar una persona como instructor
        |--------------------------------------------------------------------------
        */

        if (!empty($datos['persona_id'])) {
            $yaExiste = Instructor::query()
                ->where(
                    'persona_id',
                    $datos['persona_id']
                )
                ->exists();

            if ($yaExiste) {
                throw ValidationException::withMessages([
                    'persona_id' =>
                        'La persona seleccionada ya está registrada como instructor.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Validar fechas de autorizaciones
        |--------------------------------------------------------------------------
        */

        $this->validarFechasAutorizaciones(
            $datos['autorizaciones'] ?? []
        );

        /*
        |--------------------------------------------------------------------------
        | Guardar instructor y cursos autorizados
        |--------------------------------------------------------------------------
        */

        $instructor = DB::transaction(
            function () use ($datos) {
                $instructor = Instructor::create([
                    'persona_id' =>
                        $datos['persona_id'] ?? null,

                    'nombre_externo' =>
                        !empty($datos['persona_id'])
                            ? null
                            : trim(
                                $datos['nombre_externo']
                            ),

                    'activo' =>
                        array_key_exists(
                            'activo',
                            $datos
                        )
                            ? (bool) $datos['activo']
                            : true,
                ]);

                foreach (
                    $datos['autorizaciones'] ?? []
                    as $autorizacion
                ) {
                    $instructor
                        ->autorizacionesCurso()
                        ->create([
                            'curso_id' =>
                                $autorizacion['curso_id'],

                            'fecha_autorizacion' =>
                                $autorizacion[
                                    'fecha_autorizacion'
                                ],

                            'fecha_vencimiento' =>
                                $autorizacion[
                                    'fecha_vencimiento'
                                ],

                            'activo' =>
                                array_key_exists(
                                    'activo',
                                    $autorizacion
                                )
                                    ? (bool) $autorizacion['activo']
                                    : true,
                        ]);
                }

                return $instructor;
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Ir al expediente
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                'instructores.show',
                $instructor
            )
            ->with(
                'success',
                'El instructor fue registrado correctamente.'
            );
    }

    /**
     * Mostrar expediente completo del instructor.
     */
    public function show(Instructor $instructor)
    {
        $instructor->load([
            'persona.tipoPersonal',
            'persona.clasificacionPersonal',
            'persona.escolaridad',
            'persona.adscripcionActual.organizacion',
            'persona.adscripcionActual.area',
            'persona.adscripcionActual.perfil',

            /*
            |--------------------------------------------------------------------------
            | Certificación actual
            |--------------------------------------------------------------------------
            */

            'certificacionActual',

            /*
            |--------------------------------------------------------------------------
            | Historial de certificaciones
            |--------------------------------------------------------------------------
            */

            'certificaciones' =>
                function ($query) {
                    $query
                        ->orderByDesc(
                            'fecha_vencimiento'
                        )
                        ->orderByDesc('id');
                },

            /*
            |--------------------------------------------------------------------------
            | Cursos autorizados
            |--------------------------------------------------------------------------
            */

            'autorizacionesCurso.curso',
        ]);

        return view(
            'instructores.show',
            compact('instructor')
        );
    }

    /**
     * Mostrar formulario de edición.
     */
    public function edit(Instructor $instructor)
    {
        $instructor->load([
            'persona.tipoPersonal',
            'persona.adscripcionActual.organizacion',
            'autorizacionesCurso.curso',
        ]);

        $personas = Persona::query()
            ->with([
                'tipoPersonal',
                'adscripcionActual.organizacion',
            ])
            ->where('activo', true)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        $cursos = Curso::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'instructores.edit',
            compact(
                'instructor',
                'personas',
                'cursos'
            )
        );
    }

    /**
     * Actualizar instructor.
     *
     * Las certificaciones NO se modifican desde este proceso.
     */
    public function update(
        Request $request,
        Instructor $instructor
    ) {
        /*
        |--------------------------------------------------------------------------
        | Validación
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate([
            'persona_id' => [
                'nullable',
                'integer',
                'exists:personas,id',
            ],

            'nombre_externo' => [
                'nullable',
                'string',
                'max:255',
            ],

            'activo' => [
                'nullable',
                'boolean',
            ],

            'autorizaciones' => [
                'nullable',
                'array',
            ],

            'autorizaciones.*.curso_id' => [
                'required',
                'integer',
                'distinct',
                'exists:cursos,id',
            ],

            'autorizaciones.*.fecha_autorizacion' => [
                'required',
                'date',
            ],

            'autorizaciones.*.fecha_vencimiento' => [
                'required',
                'date',
            ],

            'autorizaciones.*.activo' => [
                'nullable',
                'boolean',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Validar origen
        |--------------------------------------------------------------------------
        */

        $this->validarOrigenInstructor($datos);

        /*
        |--------------------------------------------------------------------------
        | Evitar duplicar persona
        |--------------------------------------------------------------------------
        */

        if (!empty($datos['persona_id'])) {
            $yaExiste = Instructor::query()
                ->where(
                    'persona_id',
                    $datos['persona_id']
                )
                ->where(
                    'id',
                    '<>',
                    $instructor->id
                )
                ->exists();

            if ($yaExiste) {
                throw ValidationException::withMessages([
                    'persona_id' =>
                        'La persona seleccionada ya está registrada como instructor.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Autorizaciones recibidas
        |--------------------------------------------------------------------------
        */

        $autorizaciones =
            $datos['autorizaciones'] ?? [];

        /*
        |--------------------------------------------------------------------------
        | Validar fechas
        |--------------------------------------------------------------------------
        */

        $this->validarFechasAutorizaciones(
            $autorizaciones
        );

        /*
        |--------------------------------------------------------------------------
        | Actualización
        |--------------------------------------------------------------------------
        */

        DB::transaction(
            function () use (
                $datos,
                $instructor,
                $autorizaciones
            ) {
                /*
                |--------------------------------------------------------------------------
                | Datos generales
                |--------------------------------------------------------------------------
                */

                $instructor->update([
                    'persona_id' =>
                        $datos['persona_id'] ?? null,

                    'nombre_externo' =>
                        !empty($datos['persona_id'])
                            ? null
                            : trim(
                                $datos['nombre_externo']
                            ),

                    'activo' =>
                        array_key_exists(
                            'activo',
                            $datos
                        )
                            ? (bool) $datos['activo']
                            : $instructor->activo,
                ]);

                /*
                |--------------------------------------------------------------------------
                | IDs de cursos actualmente seleccionados
                |--------------------------------------------------------------------------
                */

                $cursoIds = collect(
                    $autorizaciones
                )
                    ->pluck('curso_id')
                    ->map(
                        fn ($id) => (int) $id
                    )
                    ->values()
                    ->all();

                /*
                |--------------------------------------------------------------------------
                | Desactivar autorizaciones retiradas
                |--------------------------------------------------------------------------
                |
                | Nunca borramos físicamente el historial.
                |
                */

                if (empty($cursoIds)) {
                    $instructor
                        ->autorizacionesCurso()
                        ->update([
                            'activo' => false,
                        ]);
                } else {
                    $instructor
                        ->autorizacionesCurso()
                        ->whereNotIn(
                            'curso_id',
                            $cursoIds
                        )
                        ->update([
                            'activo' => false,
                        ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Crear o actualizar las seleccionadas
                |--------------------------------------------------------------------------
                */

                foreach (
                    $autorizaciones
                    as $autorizacion
                ) {
                    $instructor
                        ->autorizacionesCurso()
                        ->updateOrCreate(
                            [
                                'curso_id' =>
                                    $autorizacion['curso_id'],
                            ],
                            [
                                'fecha_autorizacion' =>
                                    $autorizacion[
                                        'fecha_autorizacion'
                                    ],

                                'fecha_vencimiento' =>
                                    $autorizacion[
                                        'fecha_vencimiento'
                                    ],

                                'activo' =>
                                    array_key_exists(
                                        'activo',
                                        $autorizacion
                                    )
                                        ? (bool) $autorizacion['activo']
                                        : true,
                            ]
                        );
                }
            }
        );

        return redirect()
            ->route(
                'instructores.show',
                $instructor
            )
            ->with(
                'success',
                'El instructor fue actualizado correctamente.'
            );
    }

    /**
     * Desactivar instructor.
     *
     * No se elimina físicamente el instructor ni su historial.
     */
    public function destroy(Instructor $instructor)
    {
        DB::transaction(
            function () use ($instructor) {
                /*
                |--------------------------------------------------------------------------
                | Desactivar instructor
                |--------------------------------------------------------------------------
                */

                $instructor->update([
                    'activo' => false,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Desactivar autorizaciones actuales
                |--------------------------------------------------------------------------
                */

                $instructor
                    ->autorizacionesCurso()
                    ->update([
                        'activo' => false,
                    ]);

                /*
                |--------------------------------------------------------------------------
                | Las certificaciones históricas se conservan.
                |--------------------------------------------------------------------------
                */
            }
        );

        return redirect()
            ->route('instructores.index')
            ->with(
                'success',
                'El instructor fue desactivado correctamente.'
            );
    }

    /**
     * Validar que el instructor sea:
     *
     * - una persona registrada;
     * o
     * - un instructor externo.
     *
     * Nunca ambos al mismo tiempo.
     */
    private function validarOrigenInstructor(
        array $datos
    ): void {
        $tienePersona = !empty(
            $datos['persona_id'] ?? null
        );

        $tieneNombreExterno = !empty(
            trim(
                (string) (
                    $datos['nombre_externo']
                    ?? ''
                )
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Debe existir uno de los dos
        |--------------------------------------------------------------------------
        */

        if (
            !$tienePersona
            && !$tieneNombreExterno
        ) {
            throw ValidationException::withMessages([
                'persona_id' =>
                    'Selecciona una persona que funja como instructor o captura el nombre de un instructor externo.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | No pueden existir ambos
        |--------------------------------------------------------------------------
        */

        if (
            $tienePersona
            && $tieneNombreExterno
        ) {
            throw ValidationException::withMessages([
                'nombre_externo' =>
                    'No captures un nombre externo cuando has seleccionado una persona del catálogo.',
            ]);
        }
    }

    /**
     * Validar fechas de autorizaciones por curso.
     */
    private function validarFechasAutorizaciones(
        array $autorizaciones
    ): void {
        foreach (
            $autorizaciones
            as $indice => $autorizacion
        ) {
            if (
                empty(
                    $autorizacion[
                        'fecha_autorizacion'
                    ] ?? null
                )
                ||
                empty(
                    $autorizacion[
                        'fecha_vencimiento'
                    ] ?? null
                )
            ) {
                continue;
            }

            $fechaAutorizacion = Carbon::parse(
                $autorizacion[
                    'fecha_autorizacion'
                ]
            );

            $fechaVencimiento = Carbon::parse(
                $autorizacion[
                    'fecha_vencimiento'
                ]
            );

            if (
                $fechaVencimiento->lt(
                    $fechaAutorizacion
                )
            ) {
                throw ValidationException::withMessages([
                    "autorizaciones.{$indice}.fecha_vencimiento" =>
                        'La fecha de vencimiento no puede ser anterior a la fecha de autorización.',
                ]);
            }
        }
    }
}