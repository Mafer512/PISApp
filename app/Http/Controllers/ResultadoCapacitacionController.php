<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Services\ResultadoCapacitacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResultadoCapacitacionController extends Controller
{
    /**
     * Registrar o actualizar una sola calificación.
     *
     * Se conserva por compatibilidad con el flujo anterior.
     */
    public function store(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado,
        Inscripcion $inscripcion,
        ResultadoCapacitacionService $servicio
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Verificar autorización administrativa
        |--------------------------------------------------------------------------
        */

        $this->verificarAccesoAdministrador($request);

        /*
        |--------------------------------------------------------------------------
        | Validar relaciones y elegibilidad
        |--------------------------------------------------------------------------
        */

        $this->validarCursoDelGrupo(
            $grupo,
            $cursoProgramado
        );

        $this->validarInscripcionDelCurso(
            $cursoProgramado,
            $inscripcion
        );

        $this->validarCursoEvaluable(
            $cursoProgramado
        );

        $this->validarInscripcionEvaluable(
            $inscripcion
        );

        /*
        |--------------------------------------------------------------------------
        | Validar datos recibidos
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate(
            [
                'calificacion' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:100',
                ],

                'observaciones' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ],
            [
                'calificacion.required' =>
                    'Captura la calificación.',

                'calificacion.numeric' =>
                    'La calificación debe ser un número.',

                'calificacion.min' =>
                    'La calificación mínima permitida es 0.',

                'calificacion.max' =>
                    'La calificación máxima permitida es 100.',

                'observaciones.max' =>
                    'Las observaciones no pueden superar 1000 caracteres.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Guardar mediante transacción
        |--------------------------------------------------------------------------
        */

        $resultado = DB::transaction(
            function () use (
                $inscripcion,
                $datos,
                $servicio
            ) {

                $inscripcionBloqueada =
                    Inscripcion::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $inscripcion->id
                        );

                $resultado =
                    $servicio->registrar(
                        $inscripcionBloqueada,
                        (float) $datos['calificacion'],
                        $this->normalizarObservaciones(
                            $datos['observaciones']
                                ?? null
                        )
                    );

                $inscripcionBloqueada->update([
                    'estado' => 'finalizada',
                ]);

                return $resultado;
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Regresar al detalle del grupo
        |--------------------------------------------------------------------------
        */

        $mensaje =
            $resultado->acreditado
                ? 'Calificación registrada correctamente. El participante acreditó el curso.'
                : 'Calificación registrada correctamente. El participante no acreditó el curso.';

        return redirect()
            ->route(
                'grupos.show',
                $grupo
            )
            ->with(
                'success',
                $mensaje
            );
    }

    /**
     * Registrar o actualizar varias calificaciones
     * pertenecientes al mismo curso programado.
     */
    public function storeBulk(
        Request $request,
        Grupo $grupo,
        CursoProgramado $cursoProgramado,
        ResultadoCapacitacionService $servicio
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Verificar autorización administrativa
        |--------------------------------------------------------------------------
        */

        $this->verificarAccesoAdministrador($request);

        /*
        |--------------------------------------------------------------------------
        | Validar curso y fecha
        |--------------------------------------------------------------------------
        */

        $this->validarCursoDelGrupo(
            $grupo,
            $cursoProgramado
        );

        $this->validarCursoEvaluable(
            $cursoProgramado
        );

        /*
        |--------------------------------------------------------------------------
        | Validar calificaciones
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate(
            [
                'calificaciones' => [
                    'required',
                    'array',
                ],

                'calificaciones.*.calificacion' => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:100',
                ],

                'calificaciones.*.observaciones' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ],
            [
                'calificaciones.required' =>
                    'No se recibieron calificaciones.',

                'calificaciones.array' =>
                    'El formato de las calificaciones no es válido.',

                'calificaciones.*.calificacion.numeric' =>
                    'Todas las calificaciones deben ser numéricas.',

                'calificaciones.*.calificacion.min' =>
                    'La calificación mínima permitida es 0.',

                'calificaciones.*.calificacion.max' =>
                    'La calificación máxima permitida es 100.',

                'calificaciones.*.observaciones.max' =>
                    'Las observaciones no pueden superar 1000 caracteres.',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Filtrar filas sin calificación
        |--------------------------------------------------------------------------
        */

        $capturas =
            collect(
                $datos['calificaciones']
            )
                ->filter(
                    function ($fila) {
                        return is_array($fila)
                            && array_key_exists(
                                'calificacion',
                                $fila
                            )
                            && $fila['calificacion'] !== null
                            && $fila['calificacion'] !== '';
                    }
                );

        if ($capturas->isEmpty()) {
            throw ValidationException::withMessages([
                'calificaciones' =>
                    'Captura por lo menos una calificación antes de guardar.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Contadores de resultados
        |--------------------------------------------------------------------------
        */

        $registradas = 0;
        $acreditadas = 0;
        $noAcreditadas = 0;

        /*
        |--------------------------------------------------------------------------
        | Guardado mediante transacción
        |--------------------------------------------------------------------------
        */

        DB::transaction(
            function () use (
                $capturas,
                $cursoProgramado,
                $servicio,
                &$registradas,
                &$acreditadas,
                &$noAcreditadas
            ) {

                foreach (
                    $capturas
                    as $inscripcionId => $fila
                ) {

                    if (
                        !ctype_digit(
                            (string) $inscripcionId
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'calificaciones' =>
                                'Se recibió una inscripción inválida.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Bloquear inscripción
                    |--------------------------------------------------------------------------
                    */

                    $inscripcion =
                        Inscripcion::query()
                            ->lockForUpdate()
                            ->findOrFail(
                                (int) $inscripcionId
                            );

                    /*
                    |--------------------------------------------------------------------------
                    | Validar pertenencia y elegibilidad
                    |--------------------------------------------------------------------------
                    */

                    $this->validarInscripcionDelCurso(
                        $cursoProgramado,
                        $inscripcion
                    );

                    $this->validarInscripcionEvaluable(
                        $inscripcion
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Registrar resultado
                    |--------------------------------------------------------------------------
                    */

                    $resultado =
                        $servicio->registrar(
                            $inscripcion,
                            (float) $fila['calificacion'],
                            $this->normalizarObservaciones(
                                $fila['observaciones']
                                    ?? null
                            )
                        );

                    $inscripcion->update([
                        'estado' => 'finalizada',
                    ]);

                    $registradas++;

                    if ($resultado->acreditado) {
                        $acreditadas++;
                    } else {
                        $noAcreditadas++;
                    }
                }
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Regresar al detalle del grupo
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                'grupos.show',
                $grupo
            )
            ->with(
                'success',
                sprintf(
                    'Calificaciones guardadas correctamente. %d resultado(s) registrado(s): %d acreditado(s) y %d no acreditado(s).',
                    $registradas,
                    $acreditadas,
                    $noAcreditadas
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar acceso administrativo
    |--------------------------------------------------------------------------
    |
    | Protege ambos métodos de guardado.
    |
    | Se aceptan los roles administrador y admin
    | para mantener compatibilidad con las cuentas
    | existentes de PISApp.
    |
    */

    private function verificarAccesoAdministrador(
        Request $request
    ): void {

        $usuario = $request->user();

        abort_unless(
            $usuario
                && (bool) $usuario->activo
                && in_array(
                    $usuario->rol,
                    ['administrador', 'admin'],
                    true
                ),
            403,
            'No tienes autorización para registrar calificaciones desde la administración.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validar que el curso pertenezca al grupo
    |--------------------------------------------------------------------------
    */

    private function validarCursoDelGrupo(
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): void {

        if (
            (int) $cursoProgramado->grupo_id
            !== (int) $grupo->id
        ) {
            abort(404);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validar que la inscripción pertenezca al curso
    |--------------------------------------------------------------------------
    */

    private function validarInscripcionDelCurso(
        CursoProgramado $cursoProgramado,
        Inscripcion $inscripcion
    ): void {

        if (
            (int) $inscripcion->curso_programado_id
            !== (int) $cursoProgramado->id
        ) {
            abort(404);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validar fecha de finalización
    |--------------------------------------------------------------------------
    |
    | Se conserva la regla administrativa existente.
    | La validación por hora del Portal del Instructor
    | permanece en su propio controlador.
    |
    */

    private function validarCursoEvaluable(
        CursoProgramado $cursoProgramado
    ): void {

        if (!$cursoProgramado->fecha_fin) {
            throw ValidationException::withMessages([
                'calificacion' =>
                    'El curso no tiene una fecha de finalización definida.',
            ]);
        }

        if (
            $cursoProgramado->fecha_fin->isAfter(
                today()
            )
        ) {
            throw ValidationException::withMessages([
                'calificacion' =>
                    'La calificación no puede capturarse antes de finalizar el curso.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validar inscripción evaluable
    |--------------------------------------------------------------------------
    */

    private function validarInscripcionEvaluable(
        Inscripcion $inscripcion
    ): void {

        if (
            $inscripcion->estado === 'cancelada'
        ) {
            throw ValidationException::withMessages([
                'calificacion' =>
                    'No se puede registrar una calificación para una inscripción cancelada.',
            ]);
        }

        if (!$inscripcion->elegible) {
            throw ValidationException::withMessages([
                'calificacion' =>
                    'La persona no es elegible para acreditar este curso.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar observaciones
    |--------------------------------------------------------------------------
    */

    private function normalizarObservaciones(
        ?string $observaciones
    ): ?string {

        if ($observaciones === null) {
            return null;
        }

        $observaciones = trim(
            $observaciones
        );

        return $observaciones !== ''
            ? $observaciones
            : null;
    }
}
