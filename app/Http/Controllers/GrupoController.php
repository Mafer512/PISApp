<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGrupoRequest;
use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Instructor;
use App\Models\ModalidadCapacitacion;
use App\Models\ModalidadImparticion;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\PlanFormacion;
use App\Services\BorradorGruposService;
use App\Services\CrearGrupoSugeridoService;
use App\Services\CodigoGrupoService;
use App\Services\ElegibilidadInstructorService;
use App\Services\GeneradorHorariosPropuestosService;
use App\Services\MotorGruposService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GrupoController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LISTADO DE GRUPOS
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request,
        MotorGruposService $motorGruposService,
        BorradorGruposService $borradorGruposService
    ): View {
        $grupos = Grupo::query()
            ->with([
                'perfilGrupo',
                'modalidadCapacitacion',
                'planFormacion',
                'modalidadImparticion',
            ])
            ->withCount([
                'participantes as participantes_activos_count' =>
                    function ($query) {
                        $query->where('estado', 'activo');
                    },
            ])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $mostrarSugerencias = $request->boolean('sugerencias');
        $forzarActualizacion = $request->boolean('actualizar');
        $usarAnalisisGlobal = $request->boolean('global');

        $sugerencias = null;
        $errorSugerencias = null;

        if ($usarAnalisisGlobal) {
            session()->forget([
                'importacion_historica.grupos.usar_filtro',
                'importacion_historica.grupos.persona_ids',
                'importacion_historica.grupos.archivo',
            ]);

            Cache::forget(BorradorGruposService::CACHE_KEY);
            $borradorGruposService->olvidar();
        }

        $usarFiltroImportacion = session(
            'importacion_historica.grupos.usar_filtro',
            false
        ) === true;

        $personaIdsImportacion = collect(
            session(
                'importacion_historica.grupos.persona_ids',
                []
            )
        )
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values();

        if ($mostrarSugerencias) {
            try {
                @set_time_limit(180);
                @ini_set('max_execution_time', '180');

                if ($forzarActualizacion) {
                    Cache::forget(BorradorGruposService::CACHE_KEY);
                    $borradorGruposService->olvidar();
                }

                $simulacion = Cache::get(
                    BorradorGruposService::CACHE_KEY
                );

                if (is_array($simulacion)) {
                    $filtroCacheAplicado = (bool) data_get(
                        $simulacion,
                        'filtro_personas.aplicado',
                        false
                    );

                    $idsCache = collect(
                        data_get(
                            $simulacion,
                            'filtro_personas.ids_solicitados',
                            []
                        )
                    )
                        ->map(fn ($id) => (int) $id)
                        ->filter(fn (int $id) => $id > 0)
                        ->unique()
                        ->sort()
                        ->values();

                    if ($usarFiltroImportacion) {
                        $cacheCoincide =
                            $filtroCacheAplicado
                            && $idsCache->all()
                                === $personaIdsImportacion->all();

                        if (!$cacheCoincide) {
                            Cache::forget(
                                BorradorGruposService::CACHE_KEY
                            );

                            $borradorGruposService->olvidar();
                            $simulacion = null;
                        }
                    } elseif ($filtroCacheAplicado) {
                        Cache::forget(
                            BorradorGruposService::CACHE_KEY
                        );

                        $borradorGruposService->olvidar();
                        $simulacion = null;
                    }
                }

                if (!is_array($simulacion)) {
                    if ($usarFiltroImportacion) {
                        $simulacion = $motorGruposService->simular(
                            $personaIdsImportacion->all()
                        );
                    } else {
                        $simulacion = $motorGruposService->simular();
                    }

                    Cache::put(
                        BorradorGruposService::CACHE_KEY,
                        $simulacion,
                        now()->addMinutes(30)
                    );
                }

                $sugerencias = $borradorGruposService->aplicar(
                    $simulacion
                );

            } catch (\Throwable $exception) {
                report($exception);

                $errorSugerencias =
                    'No fue posible calcular las sugerencias automáticas. '
                    . 'Revisa la configuración de los planes '
                    . 'y vuelve a intentarlo.';
            }
        }

        $modalidadesImparticion = ModalidadImparticion::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view(
            'grupos.index',
            compact(
                'grupos',
                'mostrarSugerencias',
                'sugerencias',
                'errorSugerencias',
                'modalidadesImparticion'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO PARA CREAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        $perfiles = Perfil::query()
            ->orderBy('nombre')
            ->get();

        $modalidadesCapacitacion = ModalidadCapacitacion::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $modalidadesImparticion = ModalidadImparticion::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $planesFormacion = PlanFormacion::query()
            ->with([
                'perfil',
                'modalidadCapacitacion',
            ])
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        /*
         * Vista previa informativa de los consecutivos REC e INI.
         * NO reserva ni modifica números. generar() sigue siendo
         * la única operación que asigna un folio al guardar.
         */
        $contadoresCodigo = DB::table('consecutivos_grupo')
            ->whereIn('id', [2, 3])
            ->pluck('ultimo_numero', 'id');

        $fechaCodigo = Carbon::now('America/Mexico_City')->format('dmY');
        $vistasPreviasCodigoGrupo = [
            'RECURRENTE' => $contadoresCodigo->get(2) !== null
                ? CodigoGrupoService::formatear(
                    ((int) $contadoresCodigo->get(2)) + 1,
                    'REC',
                    $fechaCodigo
                )
                : null,
            'INICIAL' => $contadoresCodigo->get(3) !== null
                ? CodigoGrupoService::formatear(
                    ((int) $contadoresCodigo->get(3)) + 1,
                    'INI',
                    $fechaCodigo
                )
                : null,
        ];

        return view(
            'grupos.create',
            compact(
                'perfiles',
                'modalidadesCapacitacion',
                'modalidadesImparticion',
                'planesFormacion',
                'vistasPreviasCodigoGrupo'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREACIÓN MANUAL DE GRUPOS
    |--------------------------------------------------------------------------
    */

    public function store(
        StoreGrupoRequest $request,
        CodigoGrupoService $codigoGrupoService
    ): RedirectResponse {
        $datos = $request->validated();

        // Creación desde Excel: únicamente reusa ESTE flujo oficial.
        // El token y los datos en sesión evitan cambios ocultos entre la
        // vista previa y la creación real del grupo.
        $tokenListaExcel = (string) $request->input('token_lista_excel', '');
        $listaExcelPendiente = null;
        if ($tokenListaExcel !== '') {
            $listaExcelPendiente = $request->session()->get(
                \App\Http\Controllers\ImportadorListaGrupoExcelController::nombreSesionPrevia()
            );
            if (!\App\Http\Controllers\ImportadorListaGrupoExcelController::etapaVigente($listaExcelPendiente)
                || !isset($listaExcelPendiente['token'], $listaExcelPendiente['datos'], $listaExcelPendiente['filas'])
                || !is_string($listaExcelPendiente['token'])
                || !hash_equals($listaExcelPendiente['token'], $tokenListaExcel)
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'La vista previa de Excel venció o no pertenece a esta sesión. Repite el análisis.',
                ]);
            }
            foreach ([
                'perfil_grupo_id', 'modalidad_capacitacion_id',
                'plan_formacion_id', 'modalidad_imparticion_id',
                'fecha_inicio', 'lugar', 'observaciones',
            ] as $campo) {
                if (trim((string) ($datos[$campo] ?? '')) !== trim((string) ($listaExcelPendiente['datos'][$campo] ?? ''))) {
                    throw ValidationException::withMessages([
                        'archivo' => 'La configuración cambió después de analizar el Excel. Vuelve a revisarla.',
                    ]);
                }
            }
            if (!is_array($listaExcelPendiente['filas']) || !$listaExcelPendiente['filas']) {
                throw ValidationException::withMessages(['archivo' => 'La lista anterior está vacía.']);
            }
            // La segunda confirmación también respeta los 10 días.
            $fechaMinimaExcel = \Carbon\CarbonImmutable::now('America/Mexico_City')->startOfDay()->addDays(10);
            if (\Carbon\CarbonImmutable::parse($datos['fecha_inicio'], 'America/Mexico_City')->lt($fechaMinimaExcel)) {
                throw ValidationException::withMessages(['fecha_inicio' => 'La fecha ya no cumple los 10 días mínimos. Reanaliza el Excel.']);
            }
        }

        $plan = PlanFormacion::query()
            ->with([
                'cursosDelPlan' => function ($query) {
                    $query->orderBy('orden');
                },
                'modalidadCapacitacion',
            ])
            ->findOrFail($datos['plan_formacion_id']);

        /*
         * Guardia recurrente:
         * conservar únicamente el curso Guardia
         * de Seguridad para el plan 2 y modalidad 2.
         */
        $esGuardiaRecurrente =
            (int) $plan->id === 2
            && (int) $datos['modalidad_capacitacion_id'] === 2;

        $cursosParaProgramar = $plan->cursosDelPlan;

        if ($esGuardiaRecurrente) {
            $cursosParaProgramar = $cursosParaProgramar
                ->filter(
                    fn ($cursoPlan) =>
                        (int) $cursoPlan->curso_id === 2
                )
                ->values();

            if ($cursosParaProgramar->isEmpty()) {
                throw ValidationException::withMessages([
                    'plan_formacion_id' =>
                        'El plan Guardia Recurrente no tiene configurado '
                        . 'el curso Guardia de Seguridad.',
                ]);
            }
        }

        $grupo = DB::transaction(function () use (
            $datos,
            $plan,
            $cursosParaProgramar,
            $codigoGrupoService
        ) {
            $grupo = Grupo::create([
                'perfil_grupo_id' =>
                    $datos['perfil_grupo_id'],

                'modalidad_capacitacion_id' =>
                    $datos['modalidad_capacitacion_id'],

                'plan_formacion_id' => $plan->id,

                'modalidad_imparticion_id' =>
                    $datos['modalidad_imparticion_id'] ?? null,

                'codigo' => $codigoGrupoService->generar(
                    $plan->modalidadCapacitacion
                ),
                'fecha_inicio' => $datos['fecha_inicio'],
                'lugar' => $datos['lugar'] ?? null,
                'cupo_minimo' => 1,
                'cupo_maximo' => $plan->cupo_maximo ?? 25,
                'estado' => 'programado',

                'observaciones' =>
                    $datos['observaciones'] ?? null,
            ]);

            foreach ($cursosParaProgramar as $cursoPlan) {
                CursoProgramado::create([
                    'grupo_id' => $grupo->id,
                    'curso_id' => $cursoPlan->curso_id,
                    'instructor_id' => null,

                    'modalidad_imparticion_id' =>
                        $datos['modalidad_imparticion_id'] ?? null,

                    'orden' => $cursoPlan->orden,
                    'fecha_inicio' => null,
                    'fecha_fin' => null,
                    'lugar' => $datos['lugar'] ?? null,
                    'estado' => 'programado',
                    'observaciones' => null,
                ]);
            }

            $this->aplicarCalendario($grupo);

            return $grupo;
        }, 3);

        if ($listaExcelPendiente !== null) {
            // La lista institucional autoriza a las personas a tomar los cursos.
            // Se conserva en almacenamiento PRIVADO y se inscriben desde ella
            // sin exigir historial previo en el concentrado de PISApp.
            $listaGuardada = false;
            try {
                $listaGuardada = \App\Http\Controllers\ImportadorListaGrupoExcelController::guardarListaDeGrupo(
                    $grupo,
                    $listaExcelPendiente['filas'],
                    (string) ($listaExcelPendiente['archivo'] ?? 'Lista Excel')
                );
            } catch (\Throwable $excepcionLista) {
                report($excepcionLista);
            }
            $resultadoLista = null;
            $errorInscripciones = null;
            try {
                $resultadoLista = app(\App\Services\InscribirListaAutorizadaGrupoService::class)->importar(
                    $grupo,
                    $listaExcelPendiente['filas'],
                    (string) ($listaExcelPendiente['archivo'] ?? 'Lista Excel')
                );
            } catch (\Throwable $excepcionInscripciones) {
                report($excepcionInscripciones);
                $errorInscripciones = 'El grupo se creó, pero hubo un problema al registrar sus inscripciones. '
                    .'Conservamos la lista y puedes reintentar la inscripción desde la pantalla de revisión.';
            }
            $request->session()->forget(
                \App\Http\Controllers\ImportadorListaGrupoExcelController::nombreSesionPrevia()
            );
            $request->session()->put(
                \App\Http\Controllers\ImportadorListaGrupoExcelController::nombreSesionCreado(),
                [
                    'usuario_id' => (int) auth()->id(),
                    'creado' => time(),
                    'grupo_id' => (int) $grupo->id,
                    'filas' => $listaExcelPendiente['filas'],
                    'archivo' => $listaExcelPendiente['archivo'] ?? 'Lista Excel',
                ]
            );
            $mensajeLista = $resultadoLista
                ? 'Grupo '.$grupo->codigo.' creado. Inscritos: '.$resultadoLista['inscritos']
                    .'; nuevas personas registradas en PISApp: '.$resultadoLista['personas_creadas']
                    .'; pendientes: '.$resultadoLista['pendientes'].'.'
                : 'Grupo '.$grupo->codigo.' creado. '.$errorInscripciones;
            if (!$listaGuardada) {
                $mensajeLista .= ' ADVERTENCIA: no se guardó la copia privada de la lista; conserva el Excel original.';
            }
            return redirect()->route('grupos.excel.revisar', $grupo)->with('success', $mensajeLista);
        }

        return redirect()
            ->route('grupos.instructores', $grupo)
            ->with(
                'success',
                'El grupo fue creado correctamente. '
                . 'Ahora asigna los instructores a los cursos programados.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | CREAR GRUPO DESDE SUGERENCIA AUTOMÁTICA
    |--------------------------------------------------------------------------
    */

    public function crearDesdeSugerencia(
        Request $request,
        int $indice,
        CrearGrupoSugeridoService $crearGrupoSugeridoService
    ): RedirectResponse {
        $datos = $request->validate([
            'fecha_inicio' => [
                'required',
                'date',
            ],
            'modalidad_imparticion_id' => [
                'nullable',
                'integer',
                'exists:modalidades_imparticion,id',
            ],
            'lugar' => [
                'nullable',
                'string',
                'max:180',
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $grupo = $crearGrupoSugeridoService->crear(
                $indice,
                $datos
            );

        } catch (ValidationException $exception) {
            throw $exception;

        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route(
                    'grupos.index',
                    ['sugerencias' => 1]
                )
                ->withInput()
                ->with(
                    'error',
                    'No fue posible crear el grupo sugerido. '
                    . 'La operación fue cancelada y no se '
                    . 'guardaron datos parciales.'
                );
        }

        return redirect()
            ->route(
                'grupos.planificacion-automatica',
                $grupo
            )
            ->with(
                'success',
                'El grupo '
                . $grupo->codigo
                . ' fue creado correctamente desde la sugerencia automática. '
                . 'Consulta el borrador de horarios e instructores '
                . 'antes de confirmar cualquier asignación.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | GENERAR CALENDARIO DE CURSOS
    |--------------------------------------------------------------------------
    */

    public function generarCalendario(
        Grupo $grupo
    ): RedirectResponse {
        $this->aplicarCalendario($grupo);

        return redirect()
            ->route('grupos.show', $grupo)
            ->with(
                'success',
                'El calendario del grupo fue generado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | MÓDULO DE HORARIOS E INSTRUCTORES
    |--------------------------------------------------------------------------
    */

    public function instructores(Grupo $grupo): RedirectResponse
    {
        // Ruta anterior conservada para compatibilidad con enlaces y redirecciones.
        return redirect()->to(
            route('grupos.show', $grupo) . '#gestion-instructores'
        );
    }

    /*
     * Datos compartidos por la pantalla principal de gestion del grupo.
     * Reutiliza el calculo original sin alterar las reglas de asignacion.
     */
    private function datosModuloInstructores(Grupo $grupo): array
    {
        /*
         * Fechas e instructores disponibles
         * para los cursos del grupo actual.
         */
        $fechasPorCurso = collect();
        $instructoresDisponiblesPorCurso = collect();

        foreach ($grupo->cursosProgramados as $cursoProgramado) {
            $fechasPorCurso->put(
                $cursoProgramado->id,
                $this->obtenerFechasHabilesCurso($cursoProgramado)
            );

            $instructoresDisponiblesPorCurso->put(
                $cursoProgramado->id,
                $this->obtenerInstructoresDisponiblesParaCurso(
                    $cursoProgramado
                )
            );
        }

        /*
         * Simulación de horarios.
         * No modifica la base de datos.
         */
        $jornadaPropuesta = [
            'inicio' => '08:00',
            'fin' => '16:00',
        ];

        $simulacionHorarios = app(
            GeneradorHorariosPropuestosService::class
        )->generar(
            (int) $grupo->id,
            $jornadaPropuesta['inicio'],
            $jornadaPropuesta['fin']
        );

        $propuestasPorCurso = collect(
            $simulacionHorarios['cursos'] ?? []
        )->keyBy('curso_programado_id');

        /*
         * Progreso de horarios guardados.
         */
        $totalCursos = $grupo->cursosProgramados->count();

        $cursosConHorario = $grupo->cursosProgramados
            ->filter(function ($cursoProgramado) use (
                $grupo,
                $fechasPorCurso
            ) {
                $fechasEsperadas = $fechasPorCurso
                    ->get($cursoProgramado->id, collect())
                    ->map(
                        fn ($fecha) => $fecha->toDateString()
                    )
                    ->sort()
                    ->values()
                    ->all();

                if (empty($fechasEsperadas)) {
                    return false;
                }

                $sesiones = $cursoProgramado->sesiones;

                if ($sesiones->count() !== count($fechasEsperadas)) {
                    return false;
                }

                $duracionRequerida = $this->duracionCursoEnMinutos(
                    $grupo,
                    $cursoProgramado
                );

                if ($duracionRequerida === null) {
                    return false;
                }

                $fechasRegistradas = [];
                $totalMinutos = 0;

                foreach ($sesiones as $sesion) {
                    if (
                        !$sesion->fecha ||
                        !$sesion->hora_inicio ||
                        !$sesion->hora_fin
                    ) {
                        return false;
                    }

                    $fecha = Carbon::parse(
                        $sesion->fecha
                    )->toDateString();

                    $fechasRegistradas[] = $fecha;

                    $inicio = $this->convertirHoraAMinutos(
                        (string) $sesion->hora_inicio
                    );

                    $fin = $this->convertirHoraAMinutos(
                        (string) $sesion->hora_fin
                    );

                    if (
                        $inicio === null ||
                        $fin === null ||
                        $fin <= $inicio
                    ) {
                        return false;
                    }

                    $totalMinutos += $fin - $inicio;
                }

                sort($fechasRegistradas);

                return $fechasRegistradas === $fechasEsperadas
                    && $totalMinutos === $duracionRequerida;
            })
            ->count();

        $horariosCompletos =
            $totalCursos > 0
            && $cursosConHorario === $totalCursos;

        /*
         * Progreso de asignaciones.
         */
        $cursosConInstructor = $grupo->cursosProgramados
            ->filter(function ($cursoProgramado) {
                return $cursoProgramado->sesiones->isNotEmpty()
                    && $cursoProgramado->instructor_id !== null;
            })
            ->count();

        $asignacionCompleta =
            $totalCursos > 0
            && $horariosCompletos
            && $cursosConInstructor === $totalCursos;

        return compact(
            'fechasPorCurso',
            'instructoresDisponiblesPorCurso',
            'totalCursos',
            'cursosConHorario',
            'horariosCompletos',
            'cursosConInstructor',
            'asignacionCompleta',
            'jornadaPropuesta',
            'propuestasPorCurso'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETALLE DEL GRUPO
    |--------------------------------------------------------------------------
    */

    public function show(
        Grupo $grupo
    ): View {
        $grupo->load([
            'perfilGrupo',
            'modalidadCapacitacion',
            'planFormacion',
            'modalidadImparticion',

            'participantes' => function ($query) {
                $query
                    ->with([
                        'persona.tipoPersonal',
                        'persona.adscripcionActual.organizacion',
                        'persona.adscripcionActual.perfil',
                        'perfilPersona',
                    ])
                    ->orderBy('fecha_ingreso')
                    ->orderBy('id');
            },

            'cursosProgramados' => function ($query) {
                $query
                    ->with([
                        'curso',
                        'instructor.persona',
                        'modalidadImparticion',

                        'sesiones' => function ($query) {
                            $query
                                ->orderBy('fecha')
                                ->orderBy('hora_inicio');
                        },

                        'inscripciones' => function ($query) {
                            $query
                                ->with([
                                    'persona',
                                    'resultado',
                                ])
                                ->orderBy('id');
                        },
                    ])
                    ->orderBy('orden');
            },
        ]);

        $personaIdsRegistradas = $grupo
            ->participantes
            ->pluck('persona_id');

        $candidatos = Persona::query()
            ->with([
                'tipoPersonal',
                'adscripcionActual.organizacion',
                'adscripcionActual.perfil',
            ])
            ->where('activo', true)
            ->whereHas(
                'adscripcionActual',
                function ($query) {
                    $query->whereNotNull('perfil_id');
                }
            )
            ->when(
                $personaIdsRegistradas->isNotEmpty(),
                function ($query) use ($personaIdsRegistradas) {
                    $query->whereNotIn(
                        'id',
                        $personaIdsRegistradas->all()
                    );
                }
            )
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        // En grupos RECURRENTES solo se muestran personas del MISMO perfil
        // con antecedentes vigentes para TODOS los cursos del grupo a la
        // fecha de inicio. No se consulta ni se muestra otro grupo.
        $esGrupoRecurrente = mb_strtoupper(trim((string) ($grupo->modalidadCapacitacion?->nombre ?? '')))
            === 'RECURRENTE';
        $esGrupoInicial = mb_strtoupper(trim((string) ($grupo->modalidadCapacitacion?->nombre ?? '')))
            === 'INICIAL';
        // Corte institucional del curso: inicio programado del grupo.
        $fechaCorteRecurrente = $grupo->fecha_inicio
            ? Carbon::parse($grupo->fecha_inicio)->format('Y-m-d')
            : null;

        $estadosCapacitacionCandidatos = app(
            \App\Services\VigenciaCandidatosGrupoService::class
        )->evaluar(
            $grupo,
            $candidatos,
            ($esGrupoRecurrente || $esGrupoInicial) ? $fechaCorteRecurrente : null
        );

        if ($esGrupoRecurrente) {
            $hayCursos = $grupo->cursosProgramados->isNotEmpty();
            $candidatos = $candidatos->filter(function ($persona) use (
                $grupo, $hayCursos, $fechaCorteRecurrente, $estadosCapacitacionCandidatos
            ) {
                return $hayCursos
                    && $fechaCorteRecurrente !== null
                    && (int) ($persona->adscripcionActual?->perfil_id ?? 0)
                        === (int) $grupo->perfil_grupo_id
                    && ($estadosCapacitacionCandidatos[(int) $persona->id]['cumple_para_recurrente'] ?? false) === true;
            })->values();
        }

        // Para grupos INICIALES, solo candidatos del mismo perfil con
        // TODOS los cursos del plan vencidos o sin antecedente registrado.
        // Un historial incompleto o dudoso se reserva para revision manual.
        if ($esGrupoInicial) {
            $hayCursos = $grupo->cursosProgramados->isNotEmpty();
            $candidatos = $candidatos->filter(function ($persona) use (
                $grupo, $hayCursos, $fechaCorteRecurrente, $estadosCapacitacionCandidatos
            ) {
                return $hayCursos
                    && $fechaCorteRecurrente !== null
                    && (int) ($persona->adscripcionActual?->perfil_id ?? 0)
                        === (int) $grupo->perfil_grupo_id
                    && ($estadosCapacitacionCandidatos[(int) $persona->id]['cumple_para_inicial'] ?? false) === true;
            })->values();
        }

        $datosInstructores = $this->datosModuloInstructores($grupo);

        return view(
            'grupos.show',
            array_merge(
                compact(
                    'grupo', 'candidatos', 'estadosCapacitacionCandidatos',
                    'esGrupoRecurrente', 'esGrupoInicial', 'fechaCorteRecurrente'
                ),
                $datosInstructores
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DURACIÓN DEL CURSO POR MODALIDAD
    |--------------------------------------------------------------------------
    */

    private function duracionCursoEnMinutos(
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): ?int {
        $modalidad = (int) $grupo->modalidad_capacitacion_id;
        $curso = (int) $cursoProgramado->curso_id;

        $minutos = config(
            "duraciones_capacitacion.modalidades.{$modalidad}.{$curso}"
        );

        if (!is_numeric($minutos) || (int) $minutos <= 0) {
            return null;
        }

        return (int) $minutos;
    }

    /*
    |--------------------------------------------------------------------------
    | CONVERTIR HORAS A MINUTOS
    |--------------------------------------------------------------------------
    */

    private function convertirHoraAMinutos(
        string $hora
    ): ?int {
        $hora = substr(trim($hora), 0, 5);

        if (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
            return null;
        }

        [$horas, $minutos] = array_map(
            'intval',
            explode(':', $hora)
        );

        if (
            $horas < 0 ||
            $horas > 23 ||
            $minutos < 0 ||
            $minutos > 59
        ) {
            return null;
        }

        return ($horas * 60) + $minutos;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER FECHAS HÁBILES DEL CURSO
    |--------------------------------------------------------------------------
    */

    private function obtenerFechasHabilesCurso(
        CursoProgramado $cursoProgramado
    ) {
        $fechas = collect();

        if (
            !$cursoProgramado->fecha_inicio ||
            !$cursoProgramado->fecha_fin
        ) {
            return $fechas;
        }

        $fechaActual = Carbon::parse(
            $cursoProgramado->fecha_inicio
        )->startOfDay();

        $fechaFinal = Carbon::parse(
            $cursoProgramado->fecha_fin
        )->startOfDay();

        if ($fechaActual->gt($fechaFinal)) {
            return $fechas;
        }

        if ($fechaActual->diffInDays($fechaFinal) > 365) {
            return $fechas;
        }

        while ($fechaActual->lte($fechaFinal)) {
            if ($fechaActual->isWeekday()) {
                $fechas->push($fechaActual->copy());
            }

            $fechaActual->addDay();
        }

        return $fechas;
    }

    /*
    |--------------------------------------------------------------------------
    | INSTRUCTORES ELEGIBLES Y DISPONIBLES
    |--------------------------------------------------------------------------
    */

    private function obtenerInstructoresDisponiblesParaCurso(
        CursoProgramado $cursoProgramado
    ) {
        if (
            !$cursoProgramado->fecha_inicio ||
            !$cursoProgramado->fecha_fin
        ) {
            return collect();
        }

        $cursoProgramado->loadMissing('sesiones');

        /*
         * No permitir asignaciones sin sesiones.
         */
        if ($cursoProgramado->sesiones->isEmpty()) {
            return collect();
        }

        $fechaInicio = Carbon::parse(
            $cursoProgramado->fecha_inicio
        )->toDateString();

        $fechaFin = Carbon::parse(
            $cursoProgramado->fecha_fin
        )->toDateString();

        if ($fechaFin < $fechaInicio) {
            return collect();
        }

        /*
         * Obtener el aeropuerto del grupo.
         */
        $lugarGrupo = Grupo::query()
            ->whereKey($cursoProgramado->grupo_id)
            ->value('lugar');

        $aeropuerto = strtoupper(trim(
            (string) ($lugarGrupo ?: $cursoProgramado->lugar)
        ));

        if ($aeropuerto === '') {
            return collect();
        }

        /*
         * Servicio general para todos los instructores.
         *
         * No hay excepciones para Carlos,
         * José, Mario ni ninguna otra persona.
         */
        $candidatos = app(
            ElegibilidadInstructorService::class
        )->candidatos(
            $cursoProgramado,
            $aeropuerto
        );

        $idsElegibles = collect($candidatos)
            ->pluck('instructor_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if (empty($idsElegibles)) {
            return collect();
        }

        /*
         * Recuperar instructores con su persona.
         */
        $instructores = Instructor::query()
            ->with('persona')
            ->where('activo', true)
            ->whereIn('id', $idsElegibles)
            ->get();

        /*
         * Filtrar conflictos de disponibilidad.
         *
         * Se mantiene la restricción existente:
         * no asignar dos cursos diferentes
         * al mismo instructor el mismo día.
         */
        return $instructores
            ->filter(function ($instructor) use (
                $cursoProgramado,
                $fechaInicio,
                $fechaFin
            ) {
                foreach ($cursoProgramado->sesiones as $sesion) {
                    $fechaSesion = Carbon::parse(
                        $sesion->fecha
                    )->toDateString();

                    /*
                     * Conflictos en sesiones de
                     * otros cursos programados.
                     */
                    $conflictoSesion = DB::table(
                        'sesiones_curso as sc'
                    )
                        ->join(
                            'cursos_programados as cp',
                            'cp.id',
                            '=',
                            'sc.curso_programado_id'
                        )
                        ->where(
                            'sc.instructor_id',
                            $instructor->id
                        )
                        ->where(
                            'sc.curso_programado_id',
                            '<>',
                            $cursoProgramado->id
                        )
                        ->whereDate(
                            'sc.fecha',
                            $fechaSesion
                        )
                        ->whereNotIn(
                            'sc.estado',
                            ['cancelada', 'cancelado']
                        )
                        ->whereNotIn(
                            'cp.estado',
                            ['cancelada', 'cancelado']
                        )
                        ->exists();

                    if ($conflictoSesion) {
                        return false;
                    }

                    /*
                     * Conflictos cuando el curso tiene
                     * instructor asignado, aunque las
                     * sesiones estén desincronizadas.
                     */
                    $conflictoCurso = CursoProgramado::query()
                        ->where(
                            'instructor_id',
                            $instructor->id
                        )
                        ->where(
                            'id',
                            '<>',
                            $cursoProgramado->id
                        )
                        ->whereNotIn(
                            'estado',
                            ['cancelada', 'cancelado']
                        )
                        ->whereHas(
                            'sesiones',
                            function ($query) use ($fechaSesion) {
                                $query
                                    ->whereDate(
                                        'fecha',
                                        $fechaSesion
                                    )
                                    ->whereNotIn(
                                        'estado',
                                        ['cancelada', 'cancelado']
                                    );
                            }
                        )
                        ->exists();

                    if ($conflictoCurso) {
                        return false;
                    }
                }

                /*
                 * Cursos asignados sin sesiones.
                 */
                $conflictoSinHorario = CursoProgramado::query()
                    ->where(
                        'instructor_id',
                        $instructor->id
                    )
                    ->where(
                        'id',
                        '<>',
                        $cursoProgramado->id
                    )
                    ->whereDoesntHave('sesiones')
                    ->whereNotNull('fecha_inicio')
                    ->whereNotNull('fecha_fin')
                    ->whereNotIn(
                        'estado',
                        ['cancelada', 'cancelado']
                    )
                    ->whereDate(
                        'fecha_inicio',
                        '<=',
                        $fechaFin
                    )
                    ->whereDate(
                        'fecha_fin',
                        '>=',
                        $fechaInicio
                    )
                    ->exists();

                return !$conflictoSinHorario;
            })
            ->sortBy(
                fn ($instructor) =>
                    mb_strtolower(
                        (string) $instructor->nombre
                    )
            )
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | APLICAR CALENDARIO DEL PLAN DE FORMACIÓN
    |--------------------------------------------------------------------------
    */

    private function aplicarCalendario(
        Grupo $grupo
    ): void {
        $grupo->load([
            'planFormacion.cursosDelPlan' => function ($query) {
                $query->orderBy('orden');
            },
            'cursosProgramados',
        ]);

        if (
            !$grupo->fecha_inicio ||
            !$grupo->planFormacion
        ) {
            return;
        }

        $fechaBase = Carbon::parse(
            $grupo->fecha_inicio
        )->startOfDay();

        foreach (
            $grupo->planFormacion->cursosDelPlan
            as $cursoPlan
        ) {
            $cursoProgramado = $grupo
                ->cursosProgramados
                ->firstWhere(
                    'curso_id',
                    $cursoPlan->curso_id
                );

            if (!$cursoProgramado) {
                continue;
            }

            /*
             * Guardia recurrente:
             * empezar el primer día hábil.
             */
            $esGuardiaRecurrente =
                (int) $grupo->plan_formacion_id === 2
                && (int) $grupo->modalidad_capacitacion_id === 2
                && (int) $cursoPlan->curso_id === 2;

            $diaHabilInicio = $esGuardiaRecurrente
                ? 1
                : max(
                    1,
                    (int) $cursoPlan->dia_habil_inicio
                );

            $duracionDias = (float) (
                $cursoPlan->duracion_dias_habiles ?? 1
            );

            $diasOcupados = max(
                1,
                (int) ceil($duracionDias)
            );

            $fechaInicio = $this->obtenerDiaHabil(
                $fechaBase,
                $diaHabilInicio
            );

            $fechaFin = $this->sumarDiasHabiles(
                $fechaInicio,
                $diasOcupados - 1
            );

            $cursoProgramado->update([
                'fecha_inicio' =>
                    $fechaInicio->toDateString(),

                'fecha_fin' =>
                    $fechaFin->toDateString(),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER EL DÍA HÁBIL N
    |--------------------------------------------------------------------------
    */

    private function obtenerDiaHabil(
        Carbon $fechaBase,
        int $posicion
    ): Carbon {
        $fecha = $fechaBase->copy();

        while ($fecha->isWeekend()) {
            $fecha->addDay();
        }

        $diaActual = 1;

        while ($diaActual < $posicion) {
            $fecha->addDay();

            if ($fecha->isWeekday()) {
                $diaActual++;
            }
        }

        return $fecha;
    }

    /*
    |--------------------------------------------------------------------------
    | SUMAR DÍAS HÁBILES
    |--------------------------------------------------------------------------
    */

    private function sumarDiasHabiles(
        Carbon $fecha,
        int $cantidad
    ): Carbon {
        $resultado = $fecha->copy();
        $agregados = 0;

        while ($agregados < $cantidad) {
            $resultado->addDay();

            if ($resultado->isWeekday()) {
                $agregados++;
            }
        }

        return $resultado;
    }
}
