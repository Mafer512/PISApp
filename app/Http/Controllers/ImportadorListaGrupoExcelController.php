<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\ModalidadCapacitacion;
use App\Models\ModalidadImparticion;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\PlanFormacion;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Creación asistida por lista: nunca altera el maestro de personas ni omite
 * el guardián de inscripción existente. Vista previa sin escritura, grupo
 * mediante GrupoController::store y alta con ParticipanteGrupoController.
 */
class ImportadorListaGrupoExcelController extends Controller
{
    private const SESION_PREVIA = 'pisapp_excel_creacion_v2';
    private const SESION_CREADO = 'pisapp_excel_grupo_creado_v2';
    private const VIDA_SEGUNDOS = 3600;
    private const SESION_AUTOMATICA = 'pisapp_excel_propuestas_auto_v3';
    private const CARPETA_LISTAS = 'pisapp/grupos-excel-pendientes';

    public function index(Request $request)
    {
        return view('grupos.importar-excel', $this->datosVista([
            'grupoElegido' => (int) $request->query('grupo_id', 0),
        ]));
    }

    public function previsualizar(Request $request)
    {
        $datos = $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'grupo_id' => ['nullable', 'integer', 'exists:grupos,id'],
        ]);
        $grupo = null;
        if (!empty($datos['grupo_id'])) {
            $grupo = Grupo::query()->with([
                'perfilGrupo', 'modalidadCapacitacion',
                'planFormacion', 'cursosProgramados.curso',
            ])->findOrFail((int) $datos['grupo_id']);
            if ($grupo->estado !== 'programado') {
                throw ValidationException::withMessages([
                    'grupo_id' => 'El grupo debe estar programado para inscribir participantes.',
                ]);
            }
        }
        $filas = $this->leerExcelSeguro($request);
        $revision = $this->revisar($filas, $grupo);

        return view('grupos.importar-excel', $this->datosVista([
            'grupo' => $grupo,
            'grupoElegido' => (int) ($grupo?->id ?? 0),
            'filas' => $revision['filas'],
            'resumen' => $revision['resumen'],
            'nombreArchivo' => $request->file('archivo')->getClientOriginalName(),
        ]));
    }

    /**
     * V3: subir UN archivo. Detecta propuestas por perfil a partir de planes
     * existentes. Nunca escribe grupos, inscripciones o datos maestros.
     */
    public function analizarAutomatico(Request $request)
    {
        $request->validate(['archivo' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        $filas = $this->leerExcelSeguro($request);
        $archivo = $request->file('archivo')->getClientOriginalName();
        $texto = $this->textoNormalizado($archivo);

        // La modalidad INICIAL/RECURRENTE no es intercambiable. Si no se
        // reconoce claramente en el nombre, no se adivina.
        $inicial = (bool) preg_match('/\binicial(?:es)?\b/u', $texto);
        $recurrente = (bool) preg_match('/\brecurrente(?:s)?\b/u', $texto);
        $codigoModalidad = ($inicial xor $recurrente)
            ? ($inicial ? 'INICIAL' : 'RECURRENTE') : null;
        $modalidad = $codigoModalidad
            ? ModalidadCapacitacion::query()->where('activo', true)->where('codigo', $codigoModalidad)->first()
            : null;

        $minima = CarbonImmutable::now('America/Mexico_City')->startOfDay()->addDays(10);
        $fecha = $minima;
        while ($fecha->isWeekend()) { $fecha = $fecha->addDay(); }
        $fechaSolicitada = $this->fechaEnNombre($archivo);
        $mensajesFecha = [];
        if ($fechaSolicitada) {
            $propuesta = CarbonImmutable::parse($fechaSolicitada, 'America/Mexico_City');
            if ($propuesta->lt($minima)) {
                $mensajesFecha[] = 'La lista indica inicio '.$propuesta->format('d/m/Y')
                    .', pero no cumple los 10 días de anticipación. Se propone '.$fecha->format('d/m/Y').
                    ' (primer día hábil posterior al mínimo). Comprueba que el calendario institucional lo permita.';
            } else {
                $fecha = $propuesta;
                if ($fecha->isWeekend()) {
                    $mensajesFecha[] = 'La fecha de inicio del Excel cae en fin de semana. Confirma el calendario antes de crear.';
                }
            }
        } else {
            $mensajesFecha[] = 'No se identificó una fecha inequívoca en el nombre del archivo; se propone '
                .$fecha->format('d/m/Y').'. Confirma antes de crear.';
        }
        $perfiles = Perfil::query()->where('activo', true)->get();
        $planes = PlanFormacion::query()->with(['perfil', 'modalidadCapacitacion', 'cursosDelPlan.curso'])
            ->where('activo', true)->get();
        $imparticion = ModalidadImparticion::query()->where('activo', true)
            ->get()->first(function ($m) {
                $valor = $this->textoNormalizado((string) ($m->nombre ?? $m->codigo ?? ''));
                return str_contains($valor, 'presencial');
            });
        $agrupadas = collect($filas)->groupBy(fn ($fila) => $this->textoNormalizado($fila['perfil']));
        $propuestas = [];
        $enSesion = [];
        $numero = 0;
        foreach ($agrupadas as $clavePerfil => $filasPerfil) {
            $filasPerfil = $filasPerfil->values()->all();
            $primera = $filasPerfil[0]['perfil'];
            $notas = $mensajesFecha;
            $coincidentes = $perfiles->filter(
                fn ($perfil) => $this->perfilCompatible($primera, (string) $perfil->nombre)
            )->values();
            $perfil = $coincidentes->count() === 1 ? $coincidentes->first() : null;
            if ($coincidentes->count() !== 1) {
                $notas[] = $coincidentes->isEmpty()
                    ? 'No existe un perfil activo equivalente en PISApp.'
                    : 'Hay más de un perfil compatible. Requiere revisión para evitar una asignación incorrecta.';
            }
            if (!$modalidad) { $notas[] = 'No se reconoció de forma inequívoca INICIAL o RECURRENTE en el archivo, o la modalidad no está activa.'; }
            $opciones = $perfil && $modalidad
                ? $planes->filter(fn ($plan) => (int) $plan->perfil_id === (int) $perfil->id
                    && (int) $plan->modalidad_capacitacion_id === (int) $modalidad->id)->values()
                : collect();
            $plan = $opciones->count() === 1 ? $opciones->first() : null;
            if ($perfil && $modalidad && $opciones->count() !== 1) {
                $notas[] = $opciones->isEmpty()
                    ? 'No hay plan de formación activo para este perfil y modalidad.'
                    : 'Hay varios planes activos compatibles. No se elegirá uno al azar.';
            }
            $revision = ['filas' => [], 'resumen' => ['total' => count($filasPerfil), 'elegibles' => 0, 'seleccionados' => 0, 'identificados' => 0]];
            $configuracion = null;
            if ($plan && $plan->cursosDelPlan->isNotEmpty()
                && !$plan->cursosDelPlan->contains(fn ($detalle) => !$detalle->curso || !$detalle->curso->activo)
                && (int) $plan->cupo_maximo >= 1 && (int) $plan->cupo_maximo <= 25) {
                $configuracion = [
                    'perfil_grupo_id' => (int) $perfil->id,
                    'modalidad_capacitacion_id' => (int) $modalidad->id,
                    'plan_formacion_id' => (int) $plan->id,
                    'modalidad_imparticion_id' => $imparticion?->id,
                    'fecha_inicio' => $fecha->format('Y-m-d'),
                    'lugar' => 'AIFA',
                    'observaciones' => 'Lista Excel: '.$archivo.'; validación automática pendiente de confirmación.',
                ];
                $temporal = $this->crearGrupoTemporal($plan, $configuracion);
                $revision = $this->revisar($filasPerfil, $temporal);
            } else if ($plan) {
                $notas[] = 'El plan no tiene cursos activos o su cupo máximo está fuera de 1 a 25.';
            }
            // La lista autorizada es la fuente de inscripciones del grupo.
            // No bloquear por falta de historial o registro previo en PISApp;
            // sí validar duplicados, identidad y cupo máximo.
            $minimo = 1;
            // Contar identificadores únicos, no filas repetidas del Excel.
            $propuestos = collect($filasPerfil)->map(function ($fila) {
                $curp = $this->limpiarClave($fila['curp'] ?? '');
                $matricula = $this->limpiarClave($fila['matricula'] ?? '');
                return $curp !== '' ? 'CURP:'.$curp : 'MATRICULA:'.$matricula;
            })->unique()->count();
            if ($configuracion && $propuestos < $minimo) {
                $notas[] = 'La lista incluye '.$propuestos.' personas para este perfil; el mínimo de programación es '
                    .$minimo.'. Esta propuesta requiere completar la lista, sin mezclar perfiles.';
            }
            if ($configuracion && (int) $revision['resumen']['seleccionados'] < $propuestos) {
                $pendientes = $propuestos - (int) $revision['resumen']['seleccionados'];
                $notas[] = 'Hay '.$pendientes.' personas que necesitan alta en PISApp o revisión de identidad. '
                    .'La lista autoriza su capacitación; no se exige historial previo.';
            }
            $puedeCrear = $configuracion !== null && $propuestos >= $minimo;
            $numero++;
            $clave = 'perfil_'.$numero;
            $token = Str::random(48);
            $propuestas[] = [
                'clave' => $clave, 'token' => $token, 'perfil_excel' => $primera,
                'perfil' => $perfil, 'plan' => $plan, 'modalidad' => $modalidad,
                'fecha' => $fecha->format('d/m/Y'), 'minimo' => $minimo,
                'filas' => $revision['filas'], 'resumen' => $revision['resumen'],
                'notas' => $notas, 'puede_crear' => $puedeCrear,
            ];
            if ($puedeCrear) {
                $enSesion[$clave] = [
                    'token' => $token, 'datos' => $configuracion, 'filas' => $filasPerfil,
                ];
            }
        }
        $request->session()->put(self::SESION_AUTOMATICA, [
            'usuario_id' => (int) auth()->id(), 'creado' => time(),
            'propuestas' => $enSesion, 'archivo' => $archivo,
        ]);
        return view('grupos.importar-excel', $this->datosVista([
            'propuestasAuto' => $propuestas, 'archivoAutomatico' => $archivo,
        ]));
    }

    /** Valida de nuevo y prepara una única propuesta para la creación oficial. */
    public function prepararAutomatico(Request $request)
    {
        $datos = $request->validate([
            'clave' => ['required', 'string', 'max:40'],
            'token' => ['required', 'string', 'size:48'],
        ]);
        $etapa = $request->session()->get(self::SESION_AUTOMATICA);
        $propuesta = is_array($etapa) ? ($etapa['propuestas'][$datos['clave']] ?? null) : null;
        if (!self::etapaVigente($etapa) || !is_array($propuesta)
            || !isset($propuesta['token'], $propuesta['datos'], $propuesta['filas'])
            || !hash_equals((string) $propuesta['token'], $datos['token'])) {
            throw ValidationException::withMessages([
                'archivo' => 'La propuesta automática venció o ya fue utilizada. Sube nuevamente el Excel.',
            ]);
        }
        $configuracion = $propuesta['datos'];
        $plan = PlanFormacion::query()->with([
            'perfil', 'modalidadCapacitacion', 'cursosDelPlan.curso',
        ])->where('activo', true)->findOrFail($configuracion['plan_formacion_id']);
        if ((int) $plan->perfil_id !== (int) $configuracion['perfil_grupo_id']
            || (int) $plan->modalidad_capacitacion_id !== (int) $configuracion['modalidad_capacitacion_id']
            || ! $plan->modalidadCapacitacion?->activo) {
            throw ValidationException::withMessages(['archivo' => 'El plan o la modalidad cambiaron. Reanaliza el Excel.']);
        }
        $minima = CarbonImmutable::now('America/Mexico_City')->startOfDay()->addDays(10);
        if (CarbonImmutable::parse($configuracion['fecha_inicio'], 'America/Mexico_City')->lt($minima)) {
            throw ValidationException::withMessages(['archivo' => 'La fecha propuesta ya no respeta los 10 días. Reanaliza la lista.']);
        }
        $temporal = $this->crearGrupoTemporal($plan, $configuracion);
        $revision = $this->revisar($propuesta['filas'], $temporal);
        // Revalida el MINIMO DE PERSONAS EN LA LISTA, no de inscripciones ya
        // comprobadas: la vinculación con el maestro es un paso posterior.
        $idsUnicos = collect($propuesta['filas'])->map(function ($fila) {
            $curp = $this->limpiarClave($fila['curp'] ?? '');
            $matricula = $this->limpiarClave($fila['matricula'] ?? '');
            return $curp !== '' ? 'CURP:'.$curp : 'MATRICULA:'.$matricula;
        })->unique()->count();
        if ($idsUnicos < 1) {
            throw ValidationException::withMessages([
                'archivo' => 'La lista no alcanza el mínimo para programar este perfil. Completa la lista y reanaliza.',
            ]);
        }
        if ($plan->cursosDelPlan->isEmpty()
            || $plan->cursosDelPlan->contains(fn ($detalle) => !$detalle->curso || !$detalle->curso->activo)
            || (int) $plan->cupo_maximo < 1 || (int) $plan->cupo_maximo > 25) {
            throw ValidationException::withMessages([
                'archivo' => 'El plan o sus cursos ya no están activos o tienen cupo incorrecto. Reanaliza el Excel.',
            ]);
        }
        // El paso de creación reutiliza SIN CAMBIOS GrupoController::store.
        $tokenNuevo = Str::random(48);
        $request->session()->put(self::SESION_PREVIA, [
            'token' => $tokenNuevo, 'usuario_id' => (int) auth()->id(),
            'creado' => time(), 'datos' => $configuracion,
            'filas' => $propuesta['filas'], 'archivo' => $etapa['archivo'] ?? 'Lista Excel',
        ]);
        $request->session()->forget(self::SESION_AUTOMATICA);
        return view('grupos.importar-excel', $this->datosVista([
            'grupo' => $temporal, 'filas' => $revision['filas'],
            'resumen' => $revision['resumen'], 'vistaNuevo' => true,
            'nombreArchivo' => $etapa['archivo'] ?? 'Lista Excel',
            'nuevoToken' => $tokenNuevo, 'datosNuevo' => $configuracion,
            'planNuevo' => $plan, 'preparacionAuto' => true,
        ]));
    }

    /** Reconoce la primera fecha corta del nombre, sin inferir días por celda. */
    private function fechaEnNombre(string $archivo): ?string
    {
        $texto = $this->textoNormalizado($archivo);
        $meses = [
            'ene' => 1, 'enero' => 1, 'feb' => 2, 'febrero' => 2,
            'mar' => 3, 'marzo' => 3, 'abr' => 4, 'abril' => 4,
            'may' => 5, 'mayo' => 5, 'jun' => 6, 'junio' => 6,
            'jul' => 7, 'julio' => 7, 'ago' => 8, 'agosto' => 8,
            'sep' => 9, 'sept' => 9, 'septiembre' => 9,
            'oct' => 10, 'octubre' => 10, 'nov' => 11, 'noviembre' => 11,
            'dic' => 12, 'diciembre' => 12,
        ];
        if (!preg_match('/\b(\d{1,2})\s*(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|sept|octubre|noviembre|diciembre|ene|feb|mar|abr|may|jun|jul|ago|sep|oct|nov|dic)\b/u', $texto, $m)) {
            return null;
        }
        $dia = (int) $m[1]; $mes = $meses[$m[2]] ?? 0;
        $anio = (int) CarbonImmutable::now('America/Mexico_City')->year;
        if (!checkdate($mes, $dia, $anio)) { return null; }
        return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
    }

    /** Simulación fiel del catálogo de cursos que crea GrupoController::store. */
    private function crearGrupoTemporal(PlanFormacion $plan, array $datos): Grupo
    {
        $cursos = $plan->cursosDelPlan->sortBy('orden')->values();
        if ((int) $plan->id === 2 && (int) $plan->modalidad_capacitacion_id === 2) {
            $cursos = $cursos->filter(fn ($detalle) => (int) $detalle->curso_id === 2)->values();
        }
        $grupo = new Grupo([
            'perfil_grupo_id' => (int) $plan->perfil_id,
            'modalidad_capacitacion_id' => (int) $plan->modalidad_capacitacion_id,
            'plan_formacion_id' => (int) $plan->id,
            'fecha_inicio' => $datos['fecha_inicio'],
            'cupo_minimo' => 1,
            'cupo_maximo' => (int) $plan->cupo_maximo,
            'estado' => 'programado',
        ]);
        $grupo->setRelation('perfilGrupo', $plan->perfil);
        $grupo->setRelation('modalidadCapacitacion', $plan->modalidadCapacitacion);
        $grupo->setRelation('planFormacion', $plan);
        $grupo->setRelation('cursosProgramados', $cursos->map(function ($detalle) {
            $cp = new CursoProgramado(['curso_id' => $detalle->curso_id, 'orden' => $detalle->orden]);
            $cp->setRelation('curso', $detalle->curso);
            return $cp;
        }));
        return $grupo;
    }

    /** Primera etapa: verificar plan, fecha, identidades y TODO el programa. */
    public function previsualizarNuevo(Request $request)
    {
        $datos = $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'perfil_grupo_id' => ['required', 'integer', 'exists:perfiles,id'],
            'modalidad_capacitacion_id' => ['required', 'integer', 'exists:modalidades_capacitacion,id'],
            'plan_formacion_id' => ['required', 'integer', 'exists:planes_formacion,id'],
            'modalidad_imparticion_id' => ['nullable', 'integer', 'exists:modalidades_imparticion,id'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'lugar' => ['nullable', 'string', 'max:180'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
        $datosGrupo = collect($datos)->except('archivo')->all();
        $plan = PlanFormacion::query()->with([
            'perfil', 'modalidadCapacitacion', 'cursosDelPlan.curso',
        ])->findOrFail($datos['plan_formacion_id']);

        if (!$plan->activo
            || (int) $plan->perfil_id !== (int) $datos['perfil_grupo_id']
            || (int) $plan->modalidad_capacitacion_id !== (int) $datos['modalidad_capacitacion_id']
            || !$plan->modalidadCapacitacion?->activo
        ) {
            throw ValidationException::withMessages([
                'plan_formacion_id' => 'El perfil y la modalidad deben corresponder a un mismo plan activo.',
            ]);
        }
        if (!empty($datos['modalidad_imparticion_id']) &&
            !ModalidadImparticion::whereKey($datos['modalidad_imparticion_id'])->where('activo', true)->exists()) {
            throw ValidationException::withMessages(['modalidad_imparticion_id' => 'Modalidad de impartición inactiva.']);
        }

        $minima = CarbonImmutable::now('America/Mexico_City')->startOfDay()->addDays(10);
        if (CarbonImmutable::parse($datos['fecha_inicio'], 'America/Mexico_City')->lt($minima)) {
            throw ValidationException::withMessages([
                'fecha_inicio' => 'El grupo debe programarse al menos 10 días antes. Primera fecha permitida: '.$minima->format('d/m/Y').'.',
            ]);
        }
        if ((int) $plan->cupo_maximo < 1 || (int) $plan->cupo_maximo > 25) {
            throw ValidationException::withMessages([
                'plan_formacion_id' => 'El plan debe tener cupo máximo entre 1 y 25. El mínimo operativo es 1.',
            ]);
        }

        $cursos = $plan->cursosDelPlan->sortBy('orden')->values();
        // Reproduce la excepción específica usada en GrupoController::store.
        if ((int) $plan->id === 2 && (int) $plan->modalidad_capacitacion_id === 2) {
            $cursos = $cursos->filter(fn ($detalle) => (int) $detalle->curso_id === 2)->values();
        }
        if ($cursos->isEmpty() || $cursos->contains(fn ($detalle) => !$detalle->curso || !$detalle->curso->activo)) {
            throw ValidationException::withMessages([
                'plan_formacion_id' => 'El plan no tiene todos sus cursos activos y configurados.',
            ]);
        }

        $grupoTemporal = new Grupo([
            'perfil_grupo_id' => (int) $plan->perfil_id,
            'modalidad_capacitacion_id' => (int) $plan->modalidad_capacitacion_id,
            'plan_formacion_id' => (int) $plan->id,
            'fecha_inicio' => $datos['fecha_inicio'],
            'cupo_minimo' => 1,
            'cupo_maximo' => (int) $plan->cupo_maximo,
            'estado' => 'programado',
        ]);
        $grupoTemporal->setRelation('perfilGrupo', $plan->perfil);
        $grupoTemporal->setRelation('modalidadCapacitacion', $plan->modalidadCapacitacion);
        $grupoTemporal->setRelation('planFormacion', $plan);
        $grupoTemporal->setRelation('cursosProgramados', $cursos->map(function ($detalle) {
            $cp = new CursoProgramado(['curso_id' => $detalle->curso_id, 'orden' => $detalle->orden]);
            $cp->setRelation('curso', $detalle->curso);
            return $cp;
        }));

        $filas = $this->leerExcelSeguro($request);
        $revision = $this->revisar($filas, $grupoTemporal);
        $token = Str::random(48);
        $request->session()->put(self::SESION_PREVIA, [
            'token' => $token,
            'usuario_id' => (int) auth()->id(),
            'creado' => time(),
            'datos' => $datosGrupo,
            'filas' => $filas,
            'archivo' => $request->file('archivo')->getClientOriginalName(),
        ]);

        return view('grupos.importar-excel', $this->datosVista([
            'grupo' => $grupoTemporal,
            'filas' => $revision['filas'],
            'resumen' => $revision['resumen'],
            'nombreArchivo' => $request->file('archivo')->getClientOriginalName(),
            'vistaNuevo' => true,
            'nuevoToken' => $token,
            'datosNuevo' => $datosGrupo,
            'planNuevo' => $plan,
        ]));
    }

    /**
     * Conserva la lista ORIGINAL de la propuesta en almacenamiento privado;
     * nunca la convierte en inscripciones sin validación adicional.
     * Solo el administrador tiene acceso mediante la ruta protegida.
     */
    public static function guardarListaDeGrupo(Grupo $grupo, array $filas, string $archivo): bool
    {
        if (!$grupo->exists || count($filas) < 1 || count($filas) > 500) {
            return false;
        }
        $filasSeguras = [];
        foreach ($filas as $fila) {
            $filasSeguras[] = [
                'fila' => (int) ($fila['fila'] ?? 0),
                'nombre' => (string) ($fila['nombre'] ?? ''),
                'matricula' => (string) ($fila['matricula'] ?? ''),
                'curp' => (string) ($fila['curp'] ?? ''),
                'perfil' => (string) ($fila['perfil'] ?? ''),
                'estudios' => (string) ($fila['estudios'] ?? ''),
                'compania' => (string) ($fila['compania'] ?? ''),
            ];
        }
        $contenido = json_encode([
            'version' => 1,
            'grupo_id' => (int) $grupo->id,
            'archivo' => mb_substr($archivo, 0, 200),
            'fecha_importacion' => now()->toIso8601String(),
            'importado_por' => (int) auth()->id(),
            'filas' => $filasSeguras,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return Storage::disk('local')->put(self::rutaListaGrupo($grupo->id), $contenido) !== false;
    }

    private static function rutaListaGrupo(int $grupoId): string
    {
        return self::CARPETA_LISTAS.'/grupo_'.$grupoId.'.json';
    }

    private static function recuperarListaDeGrupo(int $grupoId): ?array
    {
        $ruta = self::rutaListaGrupo($grupoId);
        if (!Storage::disk('local')->exists($ruta)) {
            return null;
        }
        try {
            $contenido = json_decode(Storage::disk('local')->get($ruta), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($contenido) || (int) ($contenido['grupo_id'] ?? 0) !== $grupoId
                || !is_array($contenido['filas'] ?? null) || count($contenido['filas']) > 500) {
                return null;
            }
            return $contenido;
        } catch (Throwable $e) {
            report($e);
            return null;
        }
    }

    /** Revisa personas y cursos a partir del Excel guardado; sin alterar el maestro. */
    public function revisarCreado(Request $request, Grupo $grupo)
    {
        $etapa = $request->session()->get(self::SESION_CREADO);
        if (!self::etapaVigente($etapa) || (int) ($etapa['grupo_id'] ?? 0) !== (int) $grupo->id) {
            $etapa = self::recuperarListaDeGrupo((int) $grupo->id);
            if (!$etapa) {
                return redirect()->route('grupos.show', $grupo)
                    ->with('error', 'No se encontró la lista asociada a este grupo.');
            }
        }
        $grupo->load(['perfilGrupo', 'modalidadCapacitacion', 'planFormacion', 'cursosProgramados.curso']);
        $revision = $this->revisar($etapa['filas'], $grupo);
        return view('grupos.importar-excel', $this->datosVista([
            'grupo' => $grupo,
            'grupoElegido' => (int) $grupo->id,
            'filas' => $revision['filas'],
            'resumen' => $revision['resumen'],
            'nombreArchivo' => $etapa['archivo'] ?? 'Lista Excel',
            'recienCreado' => true,
        ]));
    }

    /** Inscribe desde la lista institucional guardada; seguro para reintentos. */
    public function inscribirListaGuardada(Request $request, Grupo $grupo)
    {
        $lista = self::recuperarListaDeGrupo((int) $grupo->id);
        if (!$lista) {
            throw ValidationException::withMessages(['archivo' => 'No hay lista privada vinculada al grupo.']);
        }
        $resultado = app(\App\Services\InscribirListaAutorizadaGrupoService::class)
            ->importar($grupo, $lista['filas'], (string) ($lista['archivo'] ?? 'Lista Excel'));
        return redirect()->route('grupos.excel.revisar', $grupo)
            ->with('success', 'Inscripcion desde Excel: '.$resultado['inscritos'].' nuevas, '.$resultado['personas_creadas']
                .' personas dadas de alta; '.$resultado['ya_inscritos'].' ya inscritas y '.$resultado['pendientes'].' pendientes de revisar.');
    }

    public static function etapaVigente(mixed $etapa): bool
    {
        return is_array($etapa)
            && isset($etapa['usuario_id'], $etapa['creado'])
            && (int) $etapa['usuario_id'] === (int) auth()->id()
            && time() - (int) $etapa['creado'] < self::VIDA_SEGUNDOS
            && time() >= (int) $etapa['creado'];
    }

    public static function nombreSesionPrevia(): string { return self::SESION_PREVIA; }
    public static function nombreSesionCreado(): string { return self::SESION_CREADO; }

    private function datosVista(array $adicional = []): array
    {
        // Accesos posteriores a listas guardadas; la ruta solo admite admins.
        try {
            $archivosListas = Storage::disk('local')->files(self::CARPETA_LISTAS);
        } catch (Throwable $e) {
            report($e);
            $archivosListas = [];
        }
        $idsListas = collect($archivosListas)
            ->map(function ($ruta) {
                return preg_match('/grupo_(\d+)\.json$/', (string) $ruta, $coincide)
                    ? (int) $coincide[1] : null;
            })->filter()->unique()->sortDesc()->take(30)->values()->all();
        return array_merge([
            'gruposDesdeExcel' => Grupo::query()->whereIn('id', $idsListas)
                ->orderByDesc('id')->limit(15)->get(['id', 'codigo', 'estado']),
            'grupos' => Grupo::query()->with(['perfilGrupo', 'modalidadCapacitacion'])
                ->where('estado', 'programado')->orderByDesc('id')->limit(100)->get(),
            'perfiles' => Perfil::orderBy('nombre')->get(),
            'modalidadesCapacitacion' => ModalidadCapacitacion::where('activo', true)->orderBy('nombre')->get(),
            'modalidadesImparticion' => ModalidadImparticion::where('activo', true)->orderBy('nombre')->get(),
            'planesFormacion' => PlanFormacion::with(['perfil', 'modalidadCapacitacion'])
                ->where('activo', true)->orderBy('nombre')->get(),
            'grupoElegido' => 0, 'grupo' => null, 'filas' => null, 'resumen' => null,
            'nombreArchivo' => null, 'vistaNuevo' => false, 'recienCreado' => false,
            'datosNuevo' => [], 'nuevoToken' => null, 'planNuevo' => null,
            'propuestasAuto' => null, 'archivoAutomatico' => null, 'preparacionAuto' => false,
        ], $adicional);
    }

    private function leerExcelSeguro(Request $request): array
    {
        try {
            $filas = $this->leerArchivo($request->file('archivo')->getRealPath());
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer el Excel. Comprueba que sea XLSX válido.']);
        }
        if (!$filas) {
            throw ValidationException::withMessages(['archivo' => 'No se encontraron personas en la hoja activa.']);
        }
        return $filas;
    }

    /**
     * Lista institucional = autorizacion de inscripcion. No exige historial.
     * Las diferencias de la adscripcion registrada son informativas; la
     * identidad contradictoria o los duplicados sí necesitan revisión.
     */
    private function revisar(array $filas, ?Grupo $grupo): array
    {
        $curps = array_values(array_unique(array_filter(array_column($filas, 'curp'))));
        $matriculas = array_values(array_unique(array_filter(array_column($filas, 'matricula'))));
        $personas = ($curps || $matriculas)
            ? Persona::query()->with('adscripcionActual.perfil')->where(function ($q) use ($curps, $matriculas) {
                if ($curps) { $q->whereIn('curp', $curps); }
                if ($matriculas) { $curps ? $q->orWhereIn('matricula_gn', $matriculas) : $q->whereIn('matricula_gn', $matriculas); }
            })->get() : collect();
        $porCurp = []; $porMatricula = [];
        foreach ($personas as $persona) {
            if ($persona->curp) { $porCurp[$this->limpiarClave($persona->curp)][] = $persona; }
            if ($persona->matricula_gn) { $porMatricula[$this->limpiarClave($persona->matricula_gn)][] = $persona; }
        }
        $vistas = [];
        $matriculasVistas = [];
        $cupos = $grupo ? max(0, (int) $grupo->cupo_maximo - ($grupo->exists ? $grupo->participantes()->where('estado', 'activo')->count() : 0)) : 0;
        $yaInscritos = $grupo && $grupo->exists ? array_flip($grupo->participantes()->pluck('persona_id')->all()) : [];
        $autorizados = 0; $seleccionados = 0; $inscritos = 0;
        foreach ($filas as &$fila) {
            $fila['persona'] = null;
            $fila['perfil_bd'] = null;
            $fila['motivos'] = [];
            $fila['candidato'] = false; $fila['seleccionado'] = false;
            $fila['antecedentes'] = null;
            $curp = $this->limpiarClave($fila['curp'] ?? '');
            $matricula = $this->limpiarClave($fila['matricula'] ?? '');
            $identificador = $curp ? 'C:'.$curp : 'M:'.$matricula;
            if ($identificador === 'M:' || isset($vistas[$identificador])
                || ($matricula !== '' && isset($matriculasVistas[$matricula]))) {
                $fila['motivos'][] = 'Sin identificador o repetida en el Excel';
                continue;
            }
            $vistas[$identificador] = true;
            if ($matricula !== '') { $matriculasVistas[$matricula] = true; }
            $coincidencias = collect(array_merge($porCurp[$curp] ?? [], $porMatricula[$matricula] ?? []))->unique('id')->values();
            if ($coincidencias->count() > 1) {
                $fila['motivos'][] = 'CURP y matrícula apuntan a registros diferentes: revisar identidad';
                continue;
            }
            $persona = $coincidencias->first();
            if ($persona) {
                $fila['persona'] = $persona;
                $fila['perfil_bd'] = $persona->adscripcionActual?->perfil?->nombre ?? 'Sin adscripción';
                if (!$persona->activo) { $fila['motivos'][] = 'Registro inactivo: revisar sin reactivarlo automáticamente'; }
                if ($curp !== '' && $persona->curp && $this->limpiarClave($persona->curp) !== $curp) {
                    $fila['motivos'][] = 'CURP diferente al registro existente';
                }
                if ($matricula !== '' && $persona->matricula_gn && $this->limpiarClave($persona->matricula_gn) !== $matricula) {
                    $fila['motivos'][] = 'Matrícula diferente al registro existente';
                }
                if ($grupo && $grupo->exists && isset($yaInscritos[(int) $persona->id])) {
                    $fila['motivos'][] = 'Ya inscrita en este grupo';
                    $inscritos++;
                    $autorizados++;
                    continue;
                }
            } else {
                $fila['perfil_bd'] = 'Alta nueva desde Excel';
                if (!$curp || !$matricula || mb_strlen($curp) !== 18 || !trim((string) ($fila['nombre'] ?? ''))) {
                    $fila['motivos'][] = 'Faltan datos para alta segura: nombre, CURP de 18 caracteres y matrícula';
                }
            }
            if ($grupo && !$this->perfilCompatible((string) $fila['perfil'], (string) ($grupo->perfilGrupo?->nombre ?? ''))) {
                $fila['motivos'][] = 'Perfil de la lista diferente al de este grupo';
            }
            if ($fila['motivos']) { continue; }
            $autorizados++;
            if ($grupo && $cupos > 0) {
                $fila['candidato'] = true;
                $fila['seleccionado'] = true;
                $seleccionados++;
                $cupos--;
            } elseif ($grupo) {
                $fila['motivos'][] = 'Cupo máximo ocupado';
            }
        }
        unset($fila);
        return ['filas' => $filas, 'resumen' => [
            'total' => count($filas),
            'perfiles' => collect($filas)->countBy('perfil')->all(),
            'identificados' => count(array_filter($filas, fn ($f) => $f['persona'] !== null)),
            'elegibles' => $autorizados,
            'seleccionados' => $seleccionados,
            'inscritos' => $inscritos,
        ]];
    }

    private function leerArchivo(string $ruta): array
    {
        $lector = IOFactory::createReaderForFile($ruta);
        $lector->setReadDataOnly(true);
        $libro = $lector->load($ruta);
        try {
            $hoja = $libro->getActiveSheet();
            if ($hoja->getHighestRow() > 5000) {
                throw ValidationException::withMessages(['archivo' => 'Excede 5,000 filas.']);
            }
            $cabecera = null;
            $indice = [];
            for ($r = 1; $r <= min(30, $hoja->getHighestRow()); $r++) {
                $columnas = [];
                for ($c = 1; $c <= min(24, Coordinate::columnIndexFromString($hoja->getHighestColumn())); $c++) {
                    $col = Coordinate::stringFromColumnIndex($c);
                    $columnas[$this->textoNormalizado((string) $hoja->getCell($col.$r)->getValue())] = $c;
                }
                $colNombre = $columnas['nombre'] ?? null;
                $colMatricula = $columnas['matricula'] ?? null;
                $colCurp = $columnas['curp'] ?? null;
                $colPerfil = $columnas['perfil'] ?? null;
                if ($colNombre && $colMatricula && $colCurp && $colPerfil) {
                    $cabecera = $r;
                    $indice = ['nombre' => $colNombre, 'matricula' => $colMatricula,
                        'curp' => $colCurp, 'perfil' => $colPerfil];
                    $indice['estudios'] = $columnas['nivel de estudios'] ?? ($columnas['escolaridad'] ?? ($columnas['estudios'] ?? null));
                    $indice['compania'] = $columnas['cia.'] ?? ($columnas['cia'] ?? null);
                    break;
                }
            }
            if (!$cabecera) {
                throw ValidationException::withMessages([
                    'archivo' => 'No encontré Nombre, Matrícula, CURP y Perfil en las primeras 30 filas.',
                ]);
            }
            $filas = [];
            for ($r = $cabecera + 1; $r <= $hoja->getHighestRow(); $r++) {
                $dato = [];
                foreach ($indice as $campo => $c) {
                    $dato[$campo] = $c ? trim((string) $hoja->getCell(Coordinate::stringFromColumnIndex($c).$r)->getValue()) : '';
                }
                if ((!$dato['nombre'] && !$dato['matricula'] && !$dato['curp'])
                    || (!$dato['matricula'] && !$dato['curp'])) { continue; }
                $filas[] = [
                    'fila' => $r, 'nombre' => $dato['nombre'],
                    'matricula' => $this->limpiarClave($dato['matricula']),
                    'curp' => $this->limpiarClave($dato['curp']),
                    'perfil' => $dato['perfil'] ?: 'Sin perfil',
                    'estudios' => $dato['estudios'] ?? '', 'compania' => $dato['compania'] ?? '',
                ];
                if (count($filas) > 500) {
                    throw ValidationException::withMessages(['archivo' => 'Máximo 500 personas por lista.']);
                }
            }
            return $filas;
        } finally {
            $libro->disconnectWorksheets(); unset($libro);
        }
    }

    private function limpiarClave(?string $valor): string
    {
        return strtoupper(preg_replace('/\s+/u', '', (string) $valor) ?: '');
    }

    private function textoNormalizado(string $valor): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(Str::ascii($valor))) ?: '', " .\t\n\r\0\x0B");
    }

    private function perfilCompatible(string $excel, string $registrado): bool
    {
        $a = $this->textoNormalizado($excel);
        $b = $this->textoNormalizado($registrado);
        if ($a === '' || $b === '') { return false; }
        foreach (['coordinador', 'supervisor', 'inspector'] as $base) {
            if (str_contains($a, $base)) { return str_contains($b, $base); }
        }
        return $a === $b;
    }
}
