<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonaRequest;
use App\Http\Requests\UpdatePersonaRequest;
use App\Models\AdscripcionPersonal;
use App\Models\CapacitacionHistorica;
use App\Models\Curso;
use App\Models\Area;
use App\Models\ClasificacionPersonal;
use App\Models\Escolaridad;
use App\Models\Organizacion;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\TipoPersonal;
use App\Services\CapacitacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersonaController extends Controller
{
    /**
     * Mostrar el catálogo de personal.
     */
    public function index(Request $request)
    {
        $buscar = trim(
            (string) $request->query('buscar', '')
        );

        $tipo = strtoupper(
            trim(
                (string) $request->query('tipo', '')
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Validar filtro de tipo
        |--------------------------------------------------------------------------
        |
        | Permitimos cualquier tipo activo configurado en el catálogo:
        | AIFA, GN AVSEC, prestadores, otros, etc.
        |
        */

        if (
            $tipo !== ''
            && !TipoPersonal::query()
                ->where('codigo', $tipo)
                ->where('activo', true)
                ->exists()
        ) {
            $tipo = '';
        }

        $personas = Persona::query()
            ->with([
                'tipoPersonal',
                'clasificacionPersonal',
                'escolaridad',
                'adscripcionActual.organizacion',
                'adscripcionActual.area',
                'adscripcionActual.perfil',
            ])

            /*
            |--------------------------------------------------------------------------
            | Filtrar por tipo
            |--------------------------------------------------------------------------
            */

            ->when(
                $tipo !== '',
                function ($query) use ($tipo) {
                    $query->whereHas(
                        'tipoPersonal',
                        function ($tipoQuery) use ($tipo) {
                            $tipoQuery->where(
                                'codigo',
                                $tipo
                            );
                        }
                    );
                }
            )

            /*
            |--------------------------------------------------------------------------
            | Buscador
            |--------------------------------------------------------------------------
            |
            | Permite buscar por:
            |
            | - ID interno de PISApp
            | - Nombre
            | - Apellido paterno
            | - Apellido materno
            | - CURP
            | - Número de empleado AIFA
            | - Matrícula GN
            |
            */

            ->when(
                $buscar !== '',
                function ($query) use ($buscar) {
                    $query->where(
                        function ($query) use ($buscar) {
                            $query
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
                                )
                                // Buscar el nombre completo aunque esté dividido
                                // entre nombres y apellidos en la base de datos.
                                // El texto se envía como parámetro SQL, nunca concatenado.
                                ->orWhereRaw(
                                    "CONCAT_WS(' ', nombres, apellido_paterno, apellido_materno) LIKE ?",
                                    ["%{$buscar}%"]
                                );

                            /*
                            |--------------------------------------------------------------------------
                            | ID interno
                            |--------------------------------------------------------------------------
                            |
                            | Solo buscamos por ID cuando el texto introducido
                            | es completamente numérico.
                            |
                            */

                            if (ctype_digit($buscar)) {
                                $query->orWhere(
                                    'id',
                                    (int) $buscar
                                );
                            }
                        }
                    );
                }
            )

            /*
            |--------------------------------------------------------------------------
            | Orden
            |--------------------------------------------------------------------------
            */

            ->orderByDesc('activo')
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->paginate(15)
            ->withQueryString();

        return view(
            'personas.index',
            compact(
                'personas',
                'buscar',
                'tipo'
            )
        );
    }

    /**
     * Mostrar formulario para registrar persona.
     */
    public function create()
    {
        return view(
            'personas.create',
            $this->catalogosFormulario()
        );
    }

    /**
     * Guardar nueva persona.
     */
    public function store(
        StorePersonaRequest $request
    ) {
        $datos = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | Validaciones adicionales
        |--------------------------------------------------------------------------
        */

        $this->validarAreaOrganizacion(
            $datos
        );

        $this->validarPosibleDuplicado(
            $datos
        );

        /*
        |--------------------------------------------------------------------------
        | Crear persona y primera adscripción
        |--------------------------------------------------------------------------
        */

        $persona = DB::transaction(
            function () use ($datos) {

                $persona = Persona::create([
                    'tipo_personal_id' =>
                        $datos['tipo_personal_id'],

                    'clasificacion_personal_id' =>
                        $datos[
                            'clasificacion_personal_id'
                        ],

                    'escolaridad_id' =>
                        $datos['escolaridad_id'],

                    'nombres' =>
                        $datos['nombres'],

                    'apellido_paterno' =>
                        $datos['apellido_paterno'],

                    'apellido_materno' =>
                        $datos[
                            'apellido_materno'
                        ] ?? null,

                    'curp' =>
                        $datos['curp']
                            ?? null,

                    'numero_empleado' =>
                        $datos[
                            'numero_empleado'
                        ] ?? null,

                    'matricula_gn' =>
                        $datos[
                            'matricula_gn'
                        ] ?? null,

                    'activo' =>
                        true,
                ]);

                $this->crearAdscripcion(
                    $persona,
                    $datos
                );

                return $persona;
            }
        );

        return redirect()
            ->route(
                'personas.show',
                $persona
            )
            ->with(
                'success',
                'La persona fue registrada correctamente.'
            );
    }

    /**
     * Mostrar expediente individual.
     */
    public function show(
        Persona $persona,
        CapacitacionService $capacitacionService
    ) {
        /*
        |--------------------------------------------------------------------------
        | Información general + historial de adscripciones
        |--------------------------------------------------------------------------
        */

        $persona->load([
            'tipoPersonal',
            'clasificacionPersonal',
            'escolaridad',
            'adscripcionActual.organizacion',
            'adscripcionActual.area',
            'adscripcionActual.perfil',

            'adscripciones' => function ($query) {
                $query
                    ->with([
                        'organizacion',
                        'area',
                        'perfil',
                    ])
                    ->orderByDesc('fecha_inicio')
                    ->orderByDesc('id');
            },
        ]);

        /*
        |--------------------------------------------------------------------------
        | Cursos requeridos
        |--------------------------------------------------------------------------
        */

        $cursos = $capacitacionService
            ->cursosRequeridos($persona);

        /*
         * Historial documental interno, independiente de los cursos requeridos.
         * No interpreta una inscripción como una capacitación acreditada.
         */
        $inscripcionesHistorial = $persona->inscripciones()
            ->with(['cursoProgramado.curso', 'cursoProgramado.grupo', 'resultado'])
            ->orderByDesc('fecha_inscripcion')
            ->orderByDesc('id')
            ->get();

        $historicas = CapacitacionHistorica::query()
            ->where('persona_id', $persona->id)
            ->orderByDesc('fecha_curso')
            ->orderByDesc('id')
            ->get();

        $catalogoCursos = Curso::query()
            ->whereIn('id', $historicas->pluck('curso_id')->filter()->unique())
            ->get(['id', 'nombre'])
            ->keyBy('id');

        // Modalidades del catalogo: no asumir IDs fijos (1/2).
        $modalidades = DB::table('modalidades_capacitacion')
            ->pluck('codigo', 'id');

        $historial = collect();

        foreach ($inscripcionesHistorial as $inscripcion) {
            $programado = $inscripcion->cursoProgramado;
            $resultado = $inscripcion->resultado;
            $modalidadId = $inscripcion->modalidad_capacitacion_id
                ?? $programado?->grupo?->modalidad_capacitacion_id;

            $historial->push([
                'curso' => $programado?->curso?->nombre ?? 'Curso sin identificar',
                'modalidad' => $modalidades->get($modalidadId) ?? 'Sin información',
                'fecha' => $resultado?->fecha_acreditacion
                    ?? $programado?->fecha_inicio
                    ?? $inscripcion->fecha_inscripcion,
                'resultado' => $resultado
                    ? ($resultado->acreditado ? 'Acreditado' : 'No acreditado')
                    : 'Sin resultado registrado',
                'origen' => 'PISApp',
                'referencia_tipo' => 'inscripcion',
                'referencia_registro_id' => $inscripcion->id,
                'grupo' => $programado?->grupo?->codigo,
                'folio' => null,
                'vencimiento' => $resultado?->fecha_vencimiento,
                'alerta' => null,
                'origen_detalle' => 'Registro interno PISApp',
            ]);
        }

        foreach ($historicas as $historica) {
            $fechaCurso = $historica->fecha_curso;
            $fechaVencimiento = $historica->fecha_vencimiento;
            $fechaCursoTexto = $fechaCurso ? substr((string) $fechaCurso, 0, 10) : null;
            $fechaVencimientoTexto = $fechaVencimiento ? substr((string) $fechaVencimiento, 0, 10) : null;

            // No corregir datos historicos automaticamente: senalar anomalias.
            $alertas = [];
            if (!$fechaCursoTexto) {
                $alertas[] = 'Fecha del curso no registrada';
            } elseif ($fechaCursoTexto > now()->toDateString()) {
                $alertas[] = 'Fecha historica futura: verificar origen';
            }
            if ($fechaVencimientoTexto && ($fechaVencimientoTexto < '2000-01-01' || $fechaVencimientoTexto > '2100-12-31')) {
                $alertas[] = 'Vencimiento fuera de rango: revisar Excel';
            }
            if ($fechaCursoTexto && $fechaVencimientoTexto && $fechaVencimientoTexto < $fechaCursoTexto) {
                $alertas[] = 'Vencimiento anterior al curso';
            }

            $historial->push([
                'curso' => $catalogoCursos->get($historica->curso_id)?->nombre
                    ?? 'Curso sin identificar',
                'modalidad' => $modalidades->get($historica->modalidad_capacitacion_id) ?? 'Sin información',
                'fecha' => $fechaCursoTexto,
                'resultado' => 'Antecedente importado; acreditacion documental no verificada',
                'origen' => 'Historico',
                'referencia_tipo' => 'historica',
                'referencia_registro_id' => $historica->id,
                'grupo' => null,
                'folio' => trim((string) ($historica->folio ?? '')) ?: null,
                'vencimiento' => $fechaVencimientoTexto,
                'alerta' => $alertas ? implode('; ', array_unique($alertas)) : null,
                'origen_detalle' => implode(' / ', array_filter([
                    $historica->archivo_origen,
                    $historica->hoja_origen,
                    $historica->fila_excel ? 'Fila '.$historica->fila_excel : null,
                ])),
            ]);
        }

        $historial = $historial->sortByDesc(function ($item) {
            try {
                return $item['fecha']
                    ? \Illuminate\Support\Carbon::parse($item['fecha'])->timestamp
                    : 0;
            } catch (\Throwable $e) {
                return 0;
            }
        })->values();

        // Referencias documentales: consulta independiente, no modifica historiales.
        $referenciasConstancias = \App\Models\ReferenciaConstancia::query()
            ->where('persona_id', $persona->id)
            ->get()
            ->keyBy(function ($referencia) {
                return ($referencia->capacitacion_historica_id
                    ? 'historica:'.$referencia->capacitacion_historica_id
                    : 'inscripcion:'.$referencia->inscripcion_id);
            });

        // Una sola carpeta autorizada por persona. No se leen PDFs ni se conecta a la red.
        $carpetaConstancias = DB::table('carpetas_constancias_persona')
            ->where('persona_id', $persona->id)
            ->first();

        // Apartado documental preparado para el repositorio institucional.
        // No consulta PDFs ni modifica datos hasta que la empresa conecte el servicio.
        $servicioConstancias = app(\App\Services\ConstanciasInstitucionalesService::class);
        $conexionConstanciasDisponible = $servicioConstancias->conexionDisponible();
        $constanciasInstitucionales = $servicioConstancias->listarParaPersona($persona);

        return view('personas.show', compact(
            'persona', 'cursos', 'historial', 'referenciasConstancias',
            'carpetaConstancias', 'conexionConstanciasDisponible',
            'constanciasInstitucionales'
        ));
    }

    /**
     * Mostrar formulario de edición.
     */
    public function edit(
        Persona $persona
    ) {
        $persona->load([
            'tipoPersonal',
            'clasificacionPersonal',
            'escolaridad',
            'adscripcionActual.organizacion',
            'adscripcionActual.area',
            'adscripcionActual.perfil',
        ]);

        return view(
            'personas.edit',
            array_merge(
                [
                    'persona' =>
                        $persona,
                ],
                $this->catalogosFormulario()
            )
        );
    }

    /**
     * Actualizar persona.
     */
    public function update(
        UpdatePersonaRequest $request,
        Persona $persona
    ) {
        $datos = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | Validaciones adicionales
        |--------------------------------------------------------------------------
        */

        $this->validarAreaOrganizacion(
            $datos
        );

        $this->validarPosibleDuplicado(
            $datos,
            $persona
        );

        /*
        |--------------------------------------------------------------------------
        | Actualización
        |--------------------------------------------------------------------------
        */

        DB::transaction(
            function () use (
                $datos,
                $persona
            ) {
                /*
                |--------------------------------------------------------------------------
                | Datos personales
                |--------------------------------------------------------------------------
                */

                $persona->update([
                    'tipo_personal_id' =>
                        $datos['tipo_personal_id'],

                    'clasificacion_personal_id' =>
                        $datos[
                            'clasificacion_personal_id'
                        ],

                    'escolaridad_id' =>
                        $datos['escolaridad_id'],

                    'nombres' =>
                        $datos['nombres'],

                    'apellido_paterno' =>
                        $datos['apellido_paterno'],

                    'apellido_materno' =>
                        $datos[
                            'apellido_materno'
                        ] ?? null,

                    'curp' =>
                        $datos['curp']
                            ?? null,

                    'numero_empleado' =>
                        $datos[
                            'numero_empleado'
                        ] ?? null,

                    'matricula_gn' =>
                        $datos[
                            'matricula_gn'
                        ] ?? null,

                    'activo' =>
                        array_key_exists(
                            'activo',
                            $datos
                        )
                            ? (bool) $datos['activo']
                            : $persona->activo,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Obtener adscripción actual
                |--------------------------------------------------------------------------
                */

                $actual = $persona
                    ->adscripcionActual()
                    ->first();

                /*
                |--------------------------------------------------------------------------
                | Si no tiene adscripción, crear una
                |--------------------------------------------------------------------------
                */

                if (!$actual) {
                    $this->crearAdscripcion(
                        $persona,
                        $datos
                    );

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | Detectar cambio de adscripción
                |--------------------------------------------------------------------------
                */

                $cambioOrganizacion =
                    (int) $actual->organizacion_id
                    !==
                    (int) $datos['organizacion_id'];

                $cambioArea =
                    (int) ($actual->area_id ?? 0)
                    !==
                    (int) ($datos['area_id'] ?? 0);

                $cambioPerfil =
                    (int) $actual->perfil_id
                    !==
                    (int) $datos['perfil_id'];

                $puestoActual = trim(
                    (string) (
                        $actual->puesto ?? ''
                    )
                );

                $puestoNuevo = trim(
                    (string) (
                        $datos['puesto'] ?? ''
                    )
                );

                $cambioPuesto =
                    $puestoActual
                    !==
                    $puestoNuevo;

                $cambioAdscripcion =
                    $cambioOrganizacion
                    || $cambioArea
                    || $cambioPerfil
                    || $cambioPuesto;

                /*
                |--------------------------------------------------------------------------
                | Sin cambios de adscripción
                |--------------------------------------------------------------------------
                */

                if (!$cambioAdscripcion) {
                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | Cerrar adscripción anterior
                |--------------------------------------------------------------------------
                */

                $actual->update([
                    'fecha_fin' =>
                        now()->toDateString(),

                    'es_actual' =>
                        false,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Crear nueva adscripción
                |--------------------------------------------------------------------------
                */

                $this->crearAdscripcion(
                    $persona,
                    $datos
                );
            }
        );

        return redirect()
            ->route(
                'personas.show',
                $persona
            )
            ->with(
                'success',
                'La información de la persona fue actualizada correctamente.'
            );
    }

    /**
     * Obtener catálogos utilizados
     * tanto en create como en edit.
     */
    private function catalogosFormulario(): array
    {
        $tiposPersonal =
            TipoPersonal::query()
                ->where(
                    'activo',
                    true
                )
                ->orderBy('nombre')
                ->get();

        $clasificaciones =
            ClasificacionPersonal::query()
                ->where(
                    'activo',
                    true
                )
                ->orderBy('nombre')
                ->get();

        $escolaridades =
            Escolaridad::query()
                ->where(
                    'activo',
                    true
                )
                ->orderBy(
                    'nivel_orden'
                )
                ->get();

        $organizaciones =
            Organizacion::query()
                ->where(
                    'activo',
                    true
                )
                ->orderBy('nombre')
                ->get();

        $areas =
            Area::query()
                ->with('organizacion')
                ->where(
                    'activo',
                    true
                )
                ->orderBy('nombre')
                ->get();

        /*
        |--------------------------------------------------------------------------
        | Áreas para JavaScript
        |--------------------------------------------------------------------------
        */

        $areasParaJs =
            $areas
                ->map(
                    function ($area) {
                        return [
                            'id' =>
                                $area->id,

                            'organizacion_id' =>
                                $area
                                    ->organizacion_id,

                            'nombre' =>
                                $area->nombre,
                        ];
                    }
                )
                ->values();

        $perfiles =
            Perfil::query()
                ->where(
                    'activo',
                    true
                )
                ->orderBy(
                    'nivel_jerarquia'
                )
                ->get();

        return compact(
            'tiposPersonal',
            'clasificaciones',
            'escolaridades',
            'organizaciones',
            'areas',
            'areasParaJs',
            'perfiles'
        );
    }

    /**
     * Comprobar que el área seleccionada
     * pertenezca a la organización.
     */
    private function validarAreaOrganizacion(
        array $datos
    ): void {
        if (
            empty(
                $datos['area_id']
            )
        ) {
            return;
        }

        $areaValida =
            Area::query()
                ->where(
                    'id',
                    $datos['area_id']
                )
                ->where(
                    'organizacion_id',
                    $datos[
                        'organizacion_id'
                    ]
                )
                ->exists();

        if (!$areaValida) {
            throw ValidationException::withMessages([
                'area_id' =>
                    'El área seleccionada no pertenece a la organización indicada.',
            ]);
        }
    }

    /**
     * Detectar posibles duplicados
     * cuando no existe CURP.
     */
    private function validarPosibleDuplicado(
        array $datos,
        ?Persona $personaActual = null
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Si existe CURP, la regla UNIQUE ya controla duplicados
        |--------------------------------------------------------------------------
        */

        if (
            !empty(
                $datos['curp']
            )
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Usuario confirmó que sí desea continuar
        |--------------------------------------------------------------------------
        */

        if (
            !empty(
                $datos[
                    'continuar_duplicado'
                ]
            )
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Buscar persona con mismo nombre
        |--------------------------------------------------------------------------
        */

        $query =
            Persona::query()
                ->where(
                    'nombres',
                    $datos['nombres']
                )
                ->where(
                    'apellido_paterno',
                    $datos[
                        'apellido_paterno'
                    ]
                );

        if (
            !empty(
                $datos[
                    'apellido_materno'
                ]
            )
        ) {
            $query->where(
                'apellido_materno',
                $datos[
                    'apellido_materno'
                ]
            );
        } else {
            $query->whereNull(
                'apellido_materno'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Misma organización actual
        |--------------------------------------------------------------------------
        */

        $query->whereHas(
            'adscripciones',
            function (
                $adscripcionQuery
            ) use ($datos) {
                $adscripcionQuery
                    ->where(
                        'organizacion_id',
                        $datos[
                            'organizacion_id'
                        ]
                    )
                    ->where(
                        'es_actual',
                        true
                    );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Al editar no comparar a la persona consigo misma
        |--------------------------------------------------------------------------
        */

        if ($personaActual) {
            $query->where(
                'id',
                '<>',
                $personaActual->id
            );
        }

        $posibleDuplicado =
            $query->first();

        if (!$posibleDuplicado) {
            return;
        }

        throw ValidationException::withMessages([
            'posible_duplicado' =>
                'Posible registro duplicado. Se encontró a "' .
                $posibleDuplicado
                    ->nombre_completo .
                '" en la misma organización. Revisa el registro existente o confirma que se trata de otra persona.',
        ]);
    }

    /**
     * Crear una nueva adscripción.
     */
    private function crearAdscripcion(
        Persona $persona,
        array $datos
    ): void {
        AdscripcionPersonal::create([
            'persona_id' =>
                $persona->id,

            'organizacion_id' =>
                $datos[
                    'organizacion_id'
                ],

            'area_id' =>
                $datos['area_id']
                    ?? null,

            'perfil_id' =>
                $datos['perfil_id'],

            'puesto' =>
                $datos['puesto']
                    ?? null,

            'fecha_inicio' =>
                now()->toDateString(),

            'fecha_fin' =>
                null,

            'es_actual' =>
                true,
        ]);
    }
}