<?php

namespace App\Http\Controllers;

use App\Services\BorradorGruposService;
use App\Services\ImportacionHistoricaPersistenciaService;
use App\Services\ImportacionHistoricaService;
use App\Services\MotorGruposService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ImportacionHistoricaController extends Controller
{
    /**
     * Pantalla principal de importación.
     */
    public function index(): View
    {
        return view('importaciones.historica');
    }

    /**
     * Leer Excel y mostrar la previsualización
     * sin modificar la base de datos.
     */
    public function previsualizar(
        Request $request,
        ImportacionHistoricaService $importacionService
    ): View|RedirectResponse {
        set_time_limit(180);

        $request->validate(
            [
                'archivo' => [
                    'required',
                    'file',
                    'mimes:xlsx,xls',
                    'max:15360',
                ],
            ],
            [
                'archivo.required' =>
                    'Selecciona el archivo Excel que deseas analizar.',

                'archivo.file' =>
                    'El archivo seleccionado no es válido.',

                'archivo.mimes' =>
                    'El archivo debe ser de tipo Excel (.xlsx o .xls).',

                'archivo.max' =>
                    'El archivo no puede superar los 15 MB.',
            ]
        );

        $archivo = $request->file('archivo');

        if (!$archivo) {
            return back()->withErrors([
                'archivo' => 'No fue posible recibir el archivo.',
            ]);
        }

        /*
        |--------------------------------------------------
        | Guardar el Excel en almacenamiento privado.
        |
        | No eliminamos otras previsualizaciones.
        |--------------------------------------------------
        */

        $extension = strtolower(
            $archivo->getClientOriginalExtension()
        );

        $nombreTemporal = Str::uuid() . '.' . $extension;

        $rutaTemporal = $archivo->storeAs(
            'importaciones-historicas',
            $nombreTemporal,
            'local'
        );

        if (!$rutaTemporal) {
            return back()->withErrors([
                'archivo' =>
                    'No fue posible guardar temporalmente el archivo.',
            ]);
        }

        $rutaAbsoluta = Storage::disk('local')
            ->path($rutaTemporal);

        /*
        |--------------------------------------------------
        | Analizar el concentrado.
        |--------------------------------------------------
        */

        try {
            $resultado = $importacionService->analizar(
                $rutaAbsoluta
            );
        } catch (Throwable $exception) {
            report($exception);

            Storage::disk('local')->delete($rutaTemporal);

            return back()->withErrors([
                'archivo' =>
                    'No fue posible analizar el archivo Excel. '
                    . 'Verifica que corresponda a la base histórica esperada.',
            ]);
        }

        /*
        |--------------------------------------------------
        | Identificador independiente de previsualización.
        |--------------------------------------------------
        */

        $idPrevisualizacion = (string) Str::uuid();

        $request->session()->put(
            'importacion_historica.previsualizaciones.'
                . $idPrevisualizacion,
            [
                'ruta' => $rutaTemporal,
                'nombre' => $archivo->getClientOriginalName(),
            ]
        );

        /*
        |--------------------------------------------------
        | Mostrar los resultados sin importar datos.
        |--------------------------------------------------
        */

        return view('importaciones.historica', [
            'resultado' => $resultado,
            'nombreArchivo' => $archivo->getClientOriginalName(),
            'idPrevisualizacion' => $idPrevisualizacion,
        ]);
    }

    /**
     * Confirmar importación y preparar grupos.
     */
    public function confirmar(
        Request $request,
        ImportacionHistoricaService $importacionService,
        ImportacionHistoricaPersistenciaService $persistenciaService,
        MotorGruposService $motorGruposService,
        BorradorGruposService $borradorGruposService
    ): RedirectResponse {
        set_time_limit(180);

        /*
        |--------------------------------------------------
        | Recuperar la previsualización exacta.
        |--------------------------------------------------
        */

        $idPrevisualizacion = $request->input(
            'previsualizacion_id'
        );

        if (
            !is_string($idPrevisualizacion)
            || !Str::isUuid($idPrevisualizacion)
        ) {
            return redirect()
                ->route('importaciones.historica.index')
                ->withErrors([
                    'archivo' =>
                        'La previsualización no es válida. '
                        . 'Analiza nuevamente el concentrado.',
                ]);
        }

        $claveSesion =
            'importacion_historica.previsualizaciones.'
            . $idPrevisualizacion;

        $previsualizacion = $request->session()->get(
            $claveSesion
        );

        $rutaTemporal = is_array($previsualizacion)
            ? ($previsualizacion['ruta'] ?? null)
            : null;

        $nombreArchivo = is_array($previsualizacion)
            ? ($previsualizacion['nombre'] ?? null)
            : null;

        /*
        |--------------------------------------------------
        | Verificar que el archivo exista.
        |--------------------------------------------------
        */

        if (
            !is_string($rutaTemporal)
            || !Str::startsWith(
                $rutaTemporal,
                'importaciones-historicas/'
            )
            || !Storage::disk('local')->exists($rutaTemporal)
        ) {
            return redirect()
                ->route('importaciones.historica.index')
                ->withErrors([
                    'archivo' =>
                        'La previsualización ya no está disponible. '
                        . 'Vuelve a analizar el archivo Excel.',
                ]);
        }

        if (
            !is_string($nombreArchivo)
            || trim($nombreArchivo) === ''
        ) {
            $nombreArchivo = basename($rutaTemporal);
        }

        $rutaAbsoluta = Storage::disk('local')
            ->path($rutaTemporal);

        /*
        |--------------------------------------------------
        | FASE 1: Analizar nuevamente el mismo Excel.
        |--------------------------------------------------
        */

        try {
            $resultado = $importacionService->analizar(
                $rutaAbsoluta
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('importaciones.historica.index')
                ->withErrors([
                    'archivo' =>
                        'No fue posible volver a analizar el archivo '
                        . 'antes de importarlo.',
                ]);
        }

        /*
        |--------------------------------------------------
        | Impedir importar archivos con errores.
        |--------------------------------------------------
        */

        if (
            (int) data_get($resultado, 'resumen.errores', 0) > 0
        ) {
            Storage::disk('local')->delete($rutaTemporal);

            $request->session()->forget($claveSesion);

            return redirect()
                ->route('importaciones.historica.index')
                ->withErrors([
                    'archivo' =>
                        'El archivo contiene errores que impiden '
                        . 'importarlo. Corrige el archivo y vuelve '
                        . 'a analizarlo.',
                ]);
        }

        /*
        |--------------------------------------------------
        | FASE 2: Guardar personas e historial.
        |--------------------------------------------------
        */

        try {
            $resumen = $persistenciaService->importar(
                $resultado,
                $nombreArchivo
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('importaciones.historica.index')
                ->withErrors([
                    'archivo' =>
                        'La importación no pudo completarse. '
                        . 'Los cambios de la importación fueron cancelados.',
                ]);
        }

        /*
        |--------------------------------------------------
        | Seleccionar personas activas importadas.
        |--------------------------------------------------
        */

        $personaIds = collect(
            $resumen['personas_importadas'] ?? []
        )
            ->filter(
                fn (array $persona) =>
                    ($persona['activo'] ?? false) === true
            )
            ->pluck('persona_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        /*
        |--------------------------------------------------
        | Conservar el alcance de esta importación.
        |--------------------------------------------------
        */

        $request->session()->put([
            'importacion_historica.grupos.usar_filtro' =>
                true,

            'importacion_historica.grupos.persona_ids' =>
                $personaIds,

            'importacion_historica.grupos.archivo' =>
                $nombreArchivo,
        ]);

        /*
        |--------------------------------------------------
        | Resumen inicial de sugerencias.
        |--------------------------------------------------
        */

        $resumen['grupos'] = [
            'personas_enviadas_al_motor' =>
                count($personaIds),

            'personas_ocupadas_excluidas' => 0,
            'personas_activas_disponibles' => 0,
            'candidatos_validos' => 0,
            'grupos_sugeridos' => 0,
            'personas_en_grupos' => 0,
            'personas_pendientes' => 0,
            'perfil_no_soportado' => 0,
            'sin_cursos_requeridos' => 0,
            'no_elegible_escolaridad' => 0,
            'plan_no_disponible' => 0,
            'motor_correcto' => false,
        ];

        /*
        |--------------------------------------------------
        | FASE 3: Preparar sugerencias automáticas.
        |--------------------------------------------------
        */

        $motorCorrecto = true;
        $errorMotor = null;

        try {
            $simulacion = $motorGruposService->simular(
                $personaIds
            );

            Cache::put(
                BorradorGruposService::CACHE_KEY,
                $simulacion,
                now()->addMinutes(30)
            );

            $borradorGruposService->olvidar();

            $resumen['grupos'] = [
                'personas_enviadas_al_motor' =>
                    count($personaIds),

                'personas_ocupadas_excluidas' =>
                    data_get(
                        $simulacion,
                        'resumen.personas_ocupadas_excluidas',
                        0
                    ),

                'personas_activas_disponibles' =>
                    data_get(
                        $simulacion,
                        'resumen.personas_activas_disponibles',
                        0
                    ),

                'candidatos_validos' =>
                    data_get(
                        $simulacion,
                        'resumen.candidatos_validos',
                        0
                    ),

                'grupos_sugeridos' =>
                    data_get(
                        $simulacion,
                        'resumen.grupos_sugeridos',
                        0
                    ),

                'personas_en_grupos' =>
                    data_get(
                        $simulacion,
                        'resumen.personas_en_grupos',
                        0
                    ),

                'personas_pendientes' =>
                    data_get(
                        $simulacion,
                        'resumen.personas_pendientes',
                        0
                    ),

                'perfil_no_soportado' =>
                    data_get(
                        $simulacion,
                        'resumen.perfil_no_soportado',
                        0
                    ),

                'sin_cursos_requeridos' =>
                    data_get(
                        $simulacion,
                        'resumen.sin_cursos_requeridos',
                        0
                    ),

                'no_elegible_escolaridad' =>
                    data_get(
                        $simulacion,
                        'resumen.no_elegible_escolaridad',
                        0
                    ),

                'plan_no_disponible' =>
                    data_get(
                        $simulacion,
                        'resumen.plan_no_disponible',
                        0
                    ),

                'motor_correcto' => true,
            ];
        } catch (Throwable $exception) {
            report($exception);

            $motorCorrecto = false;

            $errorMotor =
                'La importación se guardó correctamente, '
                . 'pero no fue posible generar las sugerencias '
                . 'automáticas de grupos en este momento.';

            Cache::forget(
                BorradorGruposService::CACHE_KEY
            );

            $borradorGruposService->olvidar();
        }

        /*
        |--------------------------------------------------
        | Limpiar únicamente el archivo confirmado.
        |--------------------------------------------------
        */

        Storage::disk('local')->delete($rutaTemporal);

        $request->session()->forget($claveSesion);

        /*
        |--------------------------------------------------
        | Mensaje de resultado.
        |--------------------------------------------------
        */

        $mensaje =
            'La importación histórica terminó correctamente.';

        if ($motorCorrecto) {
            $gruposSugeridos = (int) data_get(
                $resumen,
                'grupos.grupos_sugeridos',
                0
            );

            $personasPendientes = (int) data_get(
                $resumen,
                'grupos.personas_pendientes',
                0
            );

            if ($gruposSugeridos > 0) {
                $mensaje .=
                    ' Se generaron '
                    . $gruposSugeridos
                    . ' sugerencia(s) de grupo para revisión.';
            } else {
                $mensaje .=
                    ' No se generaron grupos sugeridos automáticamente.';
            }

            if ($personasPendientes > 0) {
                $mensaje .=
                    ' '
                    . $personasPendientes
                    . ' persona(s) quedaron pendientes '
                    . 'por no alcanzar el cupo mínimo.';
            }
        }

        /*
        |--------------------------------------------------
        | Regresar a la pantalla principal.
        |--------------------------------------------------
        */

        $redirect = redirect()
            ->route('importaciones.historica.index')
            ->with('success', $mensaje)
            ->with('importacion_resultado', $resumen);

        if (!$motorCorrecto && $errorMotor) {
            $redirect->with(
                'warning_motor_grupos',
                $errorMotor
            );
        }

        return $redirect;
    }
}
