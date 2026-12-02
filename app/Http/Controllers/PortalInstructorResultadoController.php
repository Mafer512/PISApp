<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Inscripcion;
use App\Services\ResultadoCapacitacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortalInstructorResultadoController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Guardar calificaciones desde el Portal del Instructor
    |--------------------------------------------------------------------------
    */

    public function storeBulk(
        Request $request,
        CursoProgramado $cursoProgramado,
        ResultadoCapacitacionService $servicio
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Verificar usuario autenticado
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        abort_unless(
            $usuario
                && $usuario->activo
                && $usuario->esInstructor(),
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Verificar instructor asociado
        |--------------------------------------------------------------------------
        */

        $instructor = $usuario->instructor;

        abort_unless(
            $instructor && $instructor->activo,
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Verificar propiedad del curso
        |--------------------------------------------------------------------------
        */

        abort_unless(
            (int) $cursoProgramado->instructor_id
                === (int) $instructor->id,
            403
        );

        /*
        |--------------------------------------------------------------------------
        | Validar datos recibidos
        |--------------------------------------------------------------------------
        */

        $datos = $request->validate([
            'calificaciones' => [
                'required',
                'array',
            ],

            'calificaciones.*' => [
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
        ], [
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
        ]);

        /*
        |--------------------------------------------------------------------------
        | Filtrar capturas vacías
        |--------------------------------------------------------------------------
        */

        $capturas = collect(
            $datos['calificaciones']
        )->filter(function ($fila) {
            return is_array($fila)
                && array_key_exists('calificacion', $fila)
                && $fila['calificacion'] !== null
                && $fila['calificacion'] !== '';
        });

        if ($capturas->isEmpty()) {
            throw ValidationException::withMessages([
                'calificaciones' =>
                    'Captura por lo menos una calificación antes de guardar.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Contadores
        |--------------------------------------------------------------------------
        */

        $registradas = 0;
        $acreditadas = 0;
        $noAcreditadas = 0;

        /*
        |--------------------------------------------------------------------------
        | Guardado seguro mediante transacción
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $cursoProgramado,
            $instructor,
            $capturas,
            $servicio,
            &$registradas,
            &$acreditadas,
            &$noAcreditadas
        ) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear el curso durante el guardado
            |--------------------------------------------------------------------------
            */

            $curso = CursoProgramado::query()
                ->lockForUpdate()
                ->findOrFail($cursoProgramado->id);

            /*
            |--------------------------------------------------------------------------
            | Verificar nuevamente el instructor propietario
            |--------------------------------------------------------------------------
            */

            abort_unless(
                (int) $curso->instructor_id
                    === (int) $instructor->id,
                403
            );

            /*
            |--------------------------------------------------------------------------
            | Validar fecha y hora de finalización
            |--------------------------------------------------------------------------
            */

            $this->validarCursoFinalizado($curso);

            /*
            |--------------------------------------------------------------------------
            | Procesar calificaciones
            |--------------------------------------------------------------------------
            */

            foreach ($capturas as $inscripcionId => $fila) {

                /*
                |--------------------------------------------------------------------------
                | Validar identificador de inscripción
                |--------------------------------------------------------------------------
                */

                if (!ctype_digit((string) $inscripcionId)) {
                    throw ValidationException::withMessages([
                        'calificaciones' =>
                            'Se recibió una inscripción inválida.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Buscar inscripción del curso correspondiente
                |--------------------------------------------------------------------------
                */

                $inscripcion = Inscripcion::query()
                    ->where(
                        'curso_programado_id',
                        $curso->id
                    )
                    ->whereKey((int) $inscripcionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | Validar inscripción cancelada
                |--------------------------------------------------------------------------
                */

                if ($inscripcion->estado === 'cancelada') {
                    throw ValidationException::withMessages([
                        'calificaciones' =>
                            'No se puede registrar una calificación para una inscripción cancelada.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Validar elegibilidad
                |--------------------------------------------------------------------------
                */

                if (!$inscripcion->elegible) {
                    throw ValidationException::withMessages([
                        'calificaciones' =>
                            'Uno de los participantes no es elegible para acreditar este curso.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Normalizar observaciones
                |--------------------------------------------------------------------------
                */

                $observaciones = $fila['observaciones']
                    ?? null;

                if ($observaciones !== null) {
                    $observaciones = trim($observaciones);

                    if ($observaciones === '') {
                        $observaciones = null;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Registrar utilizando el servicio existente
                |--------------------------------------------------------------------------
                */

                $resultado = $servicio->registrar(
                    $inscripcion,
                    (float) $fila['calificacion'],
                    $observaciones
                );

                /*
                |--------------------------------------------------------------------------
                | Actualizar estado de inscripción
                |--------------------------------------------------------------------------
                */

                $inscripcion->update([
                    'estado' => 'finalizada',
                ]);

                /*
                |--------------------------------------------------------------------------
                | Contabilizar resultados
                |--------------------------------------------------------------------------
                */

                $registradas++;

                if ($resultado->acreditado) {
                    $acreditadas++;
                } else {
                    $noAcreditadas++;
                }
            }
        });

        /*
        |--------------------------------------------------------------------------
        | Regresar al Portal del Instructor
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route(
                'portal-instructor.show',
                $cursoProgramado
            )
            ->with(
                'success',
                sprintf(
                    'Calificaciones guardadas correctamente. %d registrada(s), %d acreditada(s) y %d no acreditada(s).',
                    $registradas,
                    $acreditadas,
                    $noAcreditadas
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Validar finalización del curso
    |--------------------------------------------------------------------------
    |
    | Reglas:
    |
    | 1. El curso debe tener fecha de término.
    | 2. No se permite capturar antes de esa fecha.
    | 3. Si es el último día, deben haber terminado
    |    las sesiones correspondientes a esa fecha.
    | 4. Si faltan los horarios de ese último día,
    |    se bloquea la captura hasta el día siguiente.
    |
    */

    private function validarCursoFinalizado(
        CursoProgramado $curso
    ): void {

        if (!$curso->fecha_fin) {
            throw ValidationException::withMessages([
                'calificaciones' =>
                    'El curso no tiene una fecha de finalización definida.',
            ]);
        }

        $ahora = now();

        $fechaFin = Carbon::parse(
            $curso->fecha_fin
        )->startOfDay();

        $hoy = $ahora->copy()->startOfDay();

        /*
        |--------------------------------------------------------------------------
        | El curso todavía no llega a su fecha de término
        |--------------------------------------------------------------------------
        */

        if ($fechaFin->isAfter($hoy)) {
            throw ValidationException::withMessages([
                'calificaciones' =>
                    'No se pueden registrar calificaciones antes de finalizar el curso.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Si ya pasó la fecha de término
        |--------------------------------------------------------------------------
        */

        if ($fechaFin->isBefore($hoy)) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Si hoy es el último día, revisar las sesiones
        |--------------------------------------------------------------------------
        */

        $curso->load('sesiones');

        $fechaFinTexto = $fechaFin->toDateString();

        $sesionesUltimoDia = $curso->sesiones
            ->filter(function ($sesion) use ($fechaFinTexto) {
                if (!$sesion->fecha) {
                    return false;
                }

                return Carbon::parse(
                    $sesion->fecha
                )->toDateString() === $fechaFinTexto;
            });

        /*
        |--------------------------------------------------------------------------
        | Sin horarios del último día: bloquear por seguridad
        |--------------------------------------------------------------------------
        */

        if ($sesionesUltimoDia->isEmpty()) {
            throw ValidationException::withMessages([
                'calificaciones' =>
                    'No se puede confirmar el horario de finalización del curso. La captura estará disponible al día siguiente de la fecha de término.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Obtener hora de término más tardía
        |--------------------------------------------------------------------------
        */

        $ultimaFinalizacion = null;

        foreach ($sesionesUltimoDia as $sesion) {

            if (!$sesion->hora_fin) {
                throw ValidationException::withMessages([
                    'calificaciones' =>
                        'Una sesión del último día no tiene hora de término definida.',
                ]);
            }

            $horaFin = substr(
                (string) $sesion->hora_fin,
                0,
                8
            );

            $fechaHoraFin = Carbon::parse(
                $fechaFinTexto . ' ' . $horaFin,
                config('app.timezone')
            );

            if (
                $ultimaFinalizacion === null
                || $fechaHoraFin->isAfter(
                    $ultimaFinalizacion
                )
            ) {
                $ultimaFinalizacion = $fechaHoraFin;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Bloquear si aún no termina la última sesión
        |--------------------------------------------------------------------------
        */

        if (
            $ultimaFinalizacion !== null
            && $ahora->isBefore($ultimaFinalizacion)
        ) {
            throw ValidationException::withMessages([
                'calificaciones' =>
                    'La captura de calificaciones estará disponible cuando finalice la última sesión del curso, a las '
                    . $ultimaFinalizacion->format('H:i')
                    . '.',
            ]);
        }
    }
}
