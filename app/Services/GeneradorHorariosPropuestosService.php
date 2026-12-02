<?php

namespace App\Services;

use App\Models\Grupo;
use Illuminate\Support\Carbon;

class GeneradorHorariosPropuestosService
{
    /**
     * Generar propuestas sin modificar la base de datos.
     *
     * La jornada debe proporcionarse explícitamente.
     * No se inventan horarios institucionales.
     */
    public function generar(
        int $grupoId,
        ?string $horaInicio = null,
        ?string $horaFin = null
    ): array {
        $grupo = Grupo::with([
            'planFormacion.cursosDelPlan',
            'cursosProgramados.curso',
            'cursosProgramados.sesiones',
        ])->findOrFail($grupoId);

        $inicioJornada = $this->aMinutos($horaInicio);
        $finJornada = $this->aMinutos($horaFin);

        $ocupacion = [];
        $resultados = [];

        // Respetar todas las sesiones existentes del grupo.
        foreach ($grupo->cursosProgramados as $programado) {
            foreach ($programado->sesiones as $sesion) {
                if (
                    !$sesion->fecha ||
                    !$sesion->hora_inicio ||
                    !$sesion->hora_fin
                ) {
                    continue;
                }

                $fecha = Carbon::parse(
                    $sesion->fecha
                )->toDateString();

                $inicio = $this->aMinutos(
                    (string) $sesion->hora_inicio
                );

                $fin = $this->aMinutos(
                    (string) $sesion->hora_fin
                );

                if (
                    $inicio !== null &&
                    $fin !== null &&
                    $fin > $inicio
                ) {
                    $ocupacion[$fecha][] = [$inicio, $fin];
                }
            }
        }

        foreach (
            $grupo->cursosProgramados->sortBy('orden')
            as $programado
        ) {
            $problemas = [];
            $sesiones = [];
            $fechas = [];

            $detalle = $grupo->planFormacion
                ?->cursosDelPlan
                ?->firstWhere(
                    'curso_id',
                    $programado->curso_id
                );

            $duracion = $this->resolverDuracion(
                (int) $grupo->modalidad_capacitacion_id,
                (int) $programado->curso_id,
                $detalle?->duracion_horas,
                $programado->curso?->duracion_horas
            );

            $minutosTotales = $duracion['minutos'];

            /*
            |--------------------------------------------------------------------------
            | Obtener fechas válidas
            |--------------------------------------------------------------------------
            */

            if (
                !$programado->fecha_inicio ||
                !$programado->fecha_fin
            ) {
                $problemas[] = 'Faltan fechas del curso.';
            } else {
                $fecha = Carbon::parse(
                    $programado->fecha_inicio
                )->startOfDay();

                $fechaFin = Carbon::parse(
                    $programado->fecha_fin
                )->startOfDay();

                if ($fecha->gt($fechaFin)) {
                    $problemas[] =
                        'La fecha de término es anterior al inicio.';
                } elseif ($fecha->diffInDays($fechaFin) > 365) {
                    $problemas[] =
                        'El rango de fechas supera un año.';
                } else {
                    while ($fecha->lte($fechaFin)) {
                        if ($fecha->isWeekday()) {
                            $fechas[] = $fecha->toDateString();
                        }

                        $fecha->addDay();
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Validaciones
            |--------------------------------------------------------------------------
            */

            if ($minutosTotales <= 0) {
                $problemas[] =
                    'Falta una duración válida del curso.';
            }

            if (
                $inicioJornada === null ||
                $finJornada === null ||
                $finJornada <= $inicioJornada
            ) {
                $problemas[] =
                    'Falta una jornada válida de capacitación.';
            }

            if (empty($fechas)) {
                $problemas[] =
                    'No hay días hábiles disponibles.';
            }

            if ($programado->sesiones->isNotEmpty()) {
                $problemas[] =
                    'El curso ya tiene sesiones; no se reemplazarán.';
            }

            if (
                $minutosTotales > 0 &&
                $minutosTotales % 5 !== 0
            ) {
                $problemas[] =
                    'La duración requiere una precisión menor a 5 minutos.';
            }

            /*
            |--------------------------------------------------------------------------
            | Distribuir la duración entre días disponibles
            |--------------------------------------------------------------------------
            */

            if (empty($problemas)) {
                /*
                 * Reservar al menos cinco minutos para cada fecha,
                 * sin exigir que todos los días tengan igual duración.
                 * Esto permite distribuir una jornada compartida entre
                 * cursos sin cambiar las fechas institucionales.
                 */
                $capacidades = [];
                $espacios = [];

                foreach ($fechas as $fecha) {
                    $libres = $this->espaciosLibres(
                        $inicioJornada,
                        $finJornada,
                        $ocupacion[$fecha] ?? []
                    );
                    $espacios[$fecha] = $libres;
                    $capacidades[$fecha] = empty($libres)
                        ? 0
                        : max(array_map(
                            fn ($e) => intdiv($e[1] - $e[0], 5) * 5,
                            $libres
                        ));
                }

                if ($minutosTotales < count($fechas) * 5) {
                    $problemas[] = 'No alcanza para una sesión de 5 minutos por día.';
                } elseif (array_sum($capacidades) < $minutosTotales ||
                    in_array(0, $capacidades, true)) {
                    $problemas[] = 'No hay capacidad suficiente en los días del curso dentro de la jornada.';
                } else {
                    $restantes = $minutosTotales;
                    $numeroFechas = count($fechas);

                    foreach ($fechas as $indice => $fecha) {
                        $diasPendientes = $numeroFechas - $indice - 1;
                        $capacidadesFuturas = 0;
                        for ($j = $indice + 1; $j < $numeroFechas; $j++) {
                            $capacidadesFuturas += $capacidades[$fechas[$j]];
                        }

                        $minimoHoy = max(5, $restantes - $capacidadesFuturas);
                        $maximoHoy = min(
                            $capacidades[$fecha],
                            $restantes - ($diasPendientes * 5)
                        );

                        if ($minimoHoy > $maximoHoy) {
                            $problemas[] = "No hay distribución válida para el {$fecha} dentro de la jornada.";
                            $sesiones = [];
                            break;
                        }

                        $objetivo = intdiv(
                            intdiv($restantes + 4, 5) + ($numeroFechas - $indice) - 1,
                            ($numeroFechas - $indice)
                        ) * 5;
                        $duracionDia = min($maximoHoy, max($minimoHoy, $objetivo));

                        $inicioEncontrado = null;
                        foreach ($espacios[$fecha] as [$libreInicio, $libreFin]) {
                            if ($libreFin - $libreInicio >= $duracionDia) {
                                $inicioEncontrado = $libreInicio;
                                break;
                            }
                        }

                        if ($inicioEncontrado === null) {
                            $problemas[] = "No cabe la sesión del {$fecha} en la jornada.";
                            $sesiones = [];
                            break;
                        }

                        $sesiones[] = [
                            'fecha' => $fecha,
                            'hora_inicio' => $this->aHora($inicioEncontrado),
                            'hora_fin' => $this->aHora($inicioEncontrado + $duracionDia),
                            'duracion_minutos' => $duracionDia,
                        ];
                        $restantes -= $duracionDia;
                    }

                    if (empty($problemas) && $restantes !== 0) {
                        $problemas[] = 'No fue posible completar la duración del curso.';
                        $sesiones = [];
                    }

                    if (empty($problemas)) {
                        foreach ($sesiones as $sesion) {
                            $ocupacion[$sesion['fecha']][] = [
                                $this->aMinutos($sesion['hora_inicio']),
                                $this->aMinutos($sesion['hora_fin']),
                            ];
                        }
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Resultado del curso
            |--------------------------------------------------------------------------
            */

            $resultados[] = [
                'curso_programado_id' => $programado->id,

                'curso' => $programado->curso?->nombre,

                // Compatibilidad con el módulo actual.
                // Es un número decimal de horas, no HH:MM.
                'duracion_horas' => $minutosTotales > 0
                    ? $minutosTotales / 60
                    : null,

                // Representación exacta recomendada.
                'duracion_minutos' => $minutosTotales,

                'duracion_formateada' => $minutosTotales > 0
                    ? $this->formatearDuracion($minutosTotales)
                    : null,

                'origen_duracion' => $duracion['origen'],

                'sesiones_propuestas' => $sesiones,

                'problemas' => $problemas,

                'estado' => empty($problemas)
                    ? 'PROPUESTA_GENERADA'
                    : 'PENDIENTE',
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Resultado general: propuesta no guardada
        |--------------------------------------------------------------------------
        */

        return [
            'grupo_id' => $grupo->id,

            'codigo' => $grupo->codigo,

            'estado' => 'SIMULACION_NO_GUARDADA',

            'jornada' => [
                'inicio' => $horaInicio,
                'fin' => $horaFin,
            ],

            'cursos' => $resultados,

            'aprobacion_habilitada' => false,

            'advertencia' =>
                'Las sesiones son propuestas preliminares. '
                . 'Falta verificar pausas, días inhábiles, '
                . 'disponibilidad de instructores y autorización '
                . 'institucional. No se guardaron datos.',
        ];
    }

    /**
     * Intervalos disponibles dentro de la jornada, sin empalmes.
     * Los intervalos son [inicio, fin) en minutos.
     */
    private function espaciosLibres(int $inicio, int $fin, array $ocupados): array
    {
        usort($ocupados, fn ($a, $b) => $a[0] <=> $b[0]);
        $libres = [];
        $cursor = $inicio;

        foreach ($ocupados as [$desde, $hasta]) {
            if ($hasta <= $cursor || $desde >= $fin) {
                continue;
            }
            if ($desde > $cursor) {
                $libres[] = [$cursor, min($desde, $fin)];
            }
            $cursor = max($cursor, min($hasta, $fin));
            if ($cursor >= $fin) {
                break;
            }
        }

        if ($cursor < $fin) {
            $libres[] = [$cursor, $fin];
        }

        return $libres;
    }

    /**
     * Obtener duración en minutos.
     *
     * 1. Configuración por modalidad recibida.
     * 2. Duración existente en el plan.
     * 3. Duración del catálogo de cursos.
     * 4. Demostración, solo si está habilitada.
     */
    private function resolverDuracion(
        int $modalidadId,
        int $cursoId,
        $horasPlan,
        $horasCurso
    ): array {
        $duraciones = config(
            'duraciones_capacitacion.modalidades',
            []
        );

        $minutosConfigurados =
            $duraciones[$modalidadId][$cursoId] ?? null;

        if (
            is_numeric($minutosConfigurados) &&
            (int) $minutosConfigurados > 0
        ) {
            return [
                'minutos' => (int) $minutosConfigurados,
                'origen' => 'DURACION_CONFIGURADA_POR_MODALIDAD',
            ];
        }

        if (is_numeric($horasPlan) && (float) $horasPlan > 0) {
            return [
                'minutos' => (int) round(
                    (float) $horasPlan * 60
                ),
                'origen' => 'PLAN_FORMACION',
            ];
        }

        if (is_numeric($horasCurso) && (float) $horasCurso > 0) {
            return [
                'minutos' => (int) round(
                    (float) $horasCurso * 60
                ),
                'origen' => 'CATALOGO_CURSOS',
            ];
        }

        $horasDemo = config('planificacion.horas_demo', []);
        $horas = $horasDemo[$cursoId] ?? null;

        if (is_numeric($horas) && (float) $horas > 0) {
            return [
                'minutos' => (int) round((float) $horas * 60),
                'origen' => 'DEMOSTRACION',
            ];
        }

        return [
            'minutos' => 0,
            'origen' => 'SIN_DURACION',
        ];
    }

    /**
     * Convertir HH:MM o HH:MM:SS a minutos.
     */
    private function aMinutos(?string $hora): ?int
    {
        if (
            $hora === null ||
            !preg_match(
                '/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/',
                $hora
            )
        ) {
            return null;
        }

        $partes = explode(':', $hora);

        return ((int) $partes[0] * 60)
            + (int) $partes[1];
    }

    /**
     * Convertir minutos del día a HH:MM.
     */
    private function aHora(int $minutos): string
    {
        return sprintf(
            '%02d:%02d',
            intdiv($minutos, 60),
            $minutos % 60
        );
    }

    /**
     * Mostrar duración sin errores decimales.
     */
    private function formatearDuracion(int $minutos): string
    {
        return sprintf(
            '%02d:%02d',
            intdiv($minutos, 60),
            $minutos % 60
        );
    }
}
