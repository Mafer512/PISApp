<?php

namespace App\Services;

use App\Models\CursoProgramado;
use App\Models\FolioListaAsistencia;
use App\Models\PlanFormacionCurso;
use App\Models\SerieFolio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FolioListaAsistenciaService
{
    /**
     * Genera una vista previa de la lista de asistencia.
     *
     * IMPORTANTE:
     * - NO crea FolioListaAsistencia.
     * - NO modifica SerieFolio.
     * - NO consume ningún número.
     * - El folio mostrado es solamente una propuesta.
     */
    public function vistaPrevia(
        CursoProgramado $cursoProgramado
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Cargar información
        |--------------------------------------------------------------------------
        */

        $cursoProgramado =
            $this->cargarCurso(
                $cursoProgramado->id,
                false
            );

        /*
        |--------------------------------------------------------------------------
        | Si el curso ya tiene folio confirmado
        |--------------------------------------------------------------------------
        |
        | En ese caso la "vista previa" realmente debe mostrar
        | el folio definitivo existente, no proponer uno nuevo.
        |
        */

        $folioExistente =
            FolioListaAsistencia::query()
                ->where(
                    'curso_programado_id',
                    $cursoProgramado->id
                )
                ->first();

        if ($folioExistente) {
            return [
                'ya_confirmado' => true,

                'numero' =>
                    $folioExistente->numero,

                'folio' =>
                    $folioExistente->folio,

                'fecha_folio' =>
                    $folioExistente->fecha_folio,

                'es_manual' =>
                    $folioExistente->es_manual,

                'serie' =>
                    $folioExistente->serieFolio,

                'snapshot' =>
                    $folioExistente->datos_snapshot ?? [],

                'curso_programado' =>
                    $cursoProgramado,

                'registro' =>
                    $folioExistente,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Validar información requerida
        |--------------------------------------------------------------------------
        */

        [
            'grupo' => $grupo,
            'modalidad' => $modalidad,
            'fecha_inicio' => $fechaInicio,
        ] = $this->validarContexto(
            $cursoProgramado
        );

        /*
        |--------------------------------------------------------------------------
        | Obtener serie
        |--------------------------------------------------------------------------
        |
        | La vista previa solamente lee la serie.
        | NO utilizamos lockForUpdate().
        |
        */

        $serie =
            $this->obtenerSerie(
                $modalidad->id,
                (int) $fechaInicio->format('Y'),
                false
            );

        /*
        |--------------------------------------------------------------------------
        | Calcular siguiente número PROPUESTO
        |--------------------------------------------------------------------------
        */

        $numero =
            ((int) $serie->ultimo_numero) + 1;

        /*
        |--------------------------------------------------------------------------
        | Verificar número
        |--------------------------------------------------------------------------
        */

        $this->validarNumeroDisponible(
            $serie,
            $numero
        );

        /*
        |--------------------------------------------------------------------------
        | Construir folio propuesto
        |--------------------------------------------------------------------------
        */

        $folio =
            $this->construirFolio(
                $serie,
                $numero,
                $fechaInicio
            );

        /*
        |--------------------------------------------------------------------------
        | Verificar folio completo
        |--------------------------------------------------------------------------
        */

        $this->validarFolioDisponible(
            $folio
        );

        /*
        |--------------------------------------------------------------------------
        | Construir snapshot provisional
        |--------------------------------------------------------------------------
        */

        $snapshot =
            $this->construirSnapshot(
                $cursoProgramado,
                $grupo,
                $modalidad,
                $serie
            );

        return [
            'ya_confirmado' =>
                false,

            'numero' =>
                $numero,

            'folio' =>
                $folio,

            'fecha_folio' =>
                $fechaInicio,

            'es_manual' =>
                false,

            'serie' =>
                $serie,

            'snapshot' =>
                $snapshot,

            'curso_programado' =>
                $cursoProgramado,

            'registro' =>
                null,
        ];
    }

    /**
     * Confirmar y asignar un folio a una lista de asistencia.
     *
     * Si el curso ya tiene un folio confirmado,
     * se devuelve el mismo y NO se consume otro número.
     *
     * Si $numeroManual es null:
     * se utiliza automáticamente el siguiente número disponible.
     *
     * Si $numeroManual contiene un número:
     * se utiliza como excepción administrativa,
     * siempre que no esté ocupado.
     */
    public function confirmar(
        CursoProgramado $cursoProgramado,
        ?int $numeroManual = null,
        ?string $observaciones = null
    ): FolioListaAsistencia {
        return DB::transaction(
            function () use (
                $cursoProgramado,
                $numeroManual,
                $observaciones
            ) {
                /*
                |--------------------------------------------------------------------------
                | Bloquear curso programado
                |--------------------------------------------------------------------------
                |
                | Impide que dos solicitudes simultáneas generen
                | dos folios diferentes para el mismo curso.
                |
                */

                $cursoProgramado =
                    $this->cargarCurso(
                        $cursoProgramado->id,
                        true
                    );

                /*
                |--------------------------------------------------------------------------
                | Si ya existe un folio, devolverlo
                |--------------------------------------------------------------------------
                */

                $folioExistente =
                    FolioListaAsistencia::query()
                        ->where(
                            'curso_programado_id',
                            $cursoProgramado->id
                        )
                        ->lockForUpdate()
                        ->first();

                if ($folioExistente) {
                    return $folioExistente;
                }

                /*
                |--------------------------------------------------------------------------
                | Validar contexto
                |--------------------------------------------------------------------------
                */

                [
                    'grupo' => $grupo,
                    'modalidad' => $modalidad,
                    'fecha_inicio' => $fechaInicio,
                ] = $this->validarContexto(
                    $cursoProgramado
                );

                /*
                |--------------------------------------------------------------------------
                | Bloquear serie
                |--------------------------------------------------------------------------
                |
                | Esta es la protección principal contra
                | números automáticos duplicados.
                |
                */

                $serie =
                    $this->obtenerSerie(
                        $modalidad->id,
                        (int) $fechaInicio->format('Y'),
                        true
                    );

                /*
                |--------------------------------------------------------------------------
                | Determinar número
                |--------------------------------------------------------------------------
                */

                if ($numeroManual !== null) {
                    if ($numeroManual < 1) {
                        throw ValidationException::withMessages([
                            'numero' =>
                                'El número manual debe ser mayor a cero.',
                        ]);
                    }

                    $numero =
                        $numeroManual;

                    $esManual =
                        true;
                } else {
                    $numero =
                        ((int) $serie->ultimo_numero) + 1;

                    $esManual =
                        false;
                }

                /*
                |--------------------------------------------------------------------------
                | Evitar número duplicado
                |--------------------------------------------------------------------------
                */

                $this->validarNumeroDisponible(
                    $serie,
                    $numero
                );

                /*
                |--------------------------------------------------------------------------
                | Construir folio
                |--------------------------------------------------------------------------
                */

                $folio =
                    $this->construirFolio(
                        $serie,
                        $numero,
                        $fechaInicio
                    );

                /*
                |--------------------------------------------------------------------------
                | Evitar folio duplicado
                |--------------------------------------------------------------------------
                */

                $this->validarFolioDisponible(
                    $folio
                );

                /*
                |--------------------------------------------------------------------------
                | Construir snapshot definitivo
                |--------------------------------------------------------------------------
                */

                $snapshot =
                    $this->construirSnapshot(
                        $cursoProgramado,
                        $grupo,
                        $modalidad,
                        $serie
                    );

                /*
                |--------------------------------------------------------------------------
                | Crear registro definitivo
                |--------------------------------------------------------------------------
                */

                $registro =
                    FolioListaAsistencia::create([
                        'serie_folio_id' =>
                            $serie->id,

                        'curso_programado_id' =>
                            $cursoProgramado->id,

                        'numero' =>
                            $numero,

                        'folio' =>
                            $folio,

                        'fecha_folio' =>
                            $fechaInicio,

                        'es_manual' =>
                            $esManual,

                        'estado' =>
                            'confirmado',

                        'confirmado_at' =>
                            now(),

                        'observaciones' =>
                            $observaciones,

                        'datos_snapshot' =>
                            $snapshot,
                    ]);

                /*
                |--------------------------------------------------------------------------
                | Avanzar contador
                |--------------------------------------------------------------------------
                |
                | Para automático siempre avanzará una posición.
                |
                | Para manual solamente avanzamos si el número elegido
                | está por encima del contador actual.
                |
                */

                if (
                    $numero
                    > $serie->ultimo_numero
                ) {
                    $serie->update([
                        'ultimo_numero' =>
                            $numero,
                    ]);
                }

                return $registro;
            }
        );
    }

    /**
     * Carga el curso programado con toda la información
     * necesaria para la lista ANEXO E.
     */
    private function cargarCurso(
        int $cursoProgramadoId,
        bool $bloquear
    ): CursoProgramado {
        // El curso define el grupo fuente de la lista. Nunca usar
        // inscripciones pertenecientes a otros grupos.
        $grupoId = CursoProgramado::query()
            ->findOrFail($cursoProgramadoId)
            ->grupo_id;

        $query =
            CursoProgramado::query()
                ->with([
                    'grupo.modalidadCapacitacion',
                    'grupo.perfilGrupo',
                    'curso',
                    'instructor.persona',

                    'inscripciones' =>
                        function ($query) use ($grupoId) {
                            $query
                                ->where('estado', 'inscrito')
                                ->whereIn('persona_id', function ($subconsulta) use ($grupoId) {
                                    $subconsulta
                                        ->select('persona_id')
                                        ->from('participantes_grupo')
                                        ->where('grupo_id', $grupoId)
                                        ->where('estado', 'activo');
                                })
                                ->with([
                                    'persona.adscripcionActual.perfil',
                                ]);
                        },
                ]);

        if ($bloquear) {
            $query->lockForUpdate();
        }

        return $query->findOrFail(
            $cursoProgramadoId
        );
    }

    /**
     * Valida los datos indispensables para generar
     * una lista de asistencia.
     */
    private function validarContexto(
        CursoProgramado $cursoProgramado
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Grupo
        |--------------------------------------------------------------------------
        */

        $grupo =
            $cursoProgramado->grupo;

        if (!$grupo) {
            throw ValidationException::withMessages([
                'folio' =>
                    'El curso programado no pertenece a un grupo válido.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Curso
        |--------------------------------------------------------------------------
        */

        if (!$cursoProgramado->curso) {
            throw ValidationException::withMessages([
                'folio' =>
                    'El curso programado no tiene un curso válido asignado.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Modalidad de capacitación
        |--------------------------------------------------------------------------
        */

        $modalidad =
            $grupo->modalidadCapacitacion;

        if (!$modalidad) {
            throw ValidationException::withMessages([
                'folio' =>
                    'El grupo no tiene una modalidad de capacitación.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Fecha
        |--------------------------------------------------------------------------
        */

        $fechaInicio =
            $cursoProgramado->fecha_inicio;

        if (!$fechaInicio) {
            throw ValidationException::withMessages([
                'folio' =>
                    'El curso programado no tiene fecha de inicio.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Instructor
        |--------------------------------------------------------------------------
        */

        if (!$cursoProgramado->instructor) {
            throw ValidationException::withMessages([
                'folio' =>
                    'Debe asignarse un instructor antes de generar la lista de asistencia.',
            ]);
        }

        return [
            'grupo' =>
                $grupo,

            'modalidad' =>
                $modalidad,

            'fecha_inicio' =>
                $fechaInicio,
        ];
    }

    /**
     * Obtiene la serie activa correspondiente a modalidad y año.
     */
    private function obtenerSerie(
        int $modalidadCapacitacionId,
        int $anio,
        bool $bloquear
    ): SerieFolio {
        $query =
            SerieFolio::query()
                ->where(
                    'modalidad_capacitacion_id',
                    $modalidadCapacitacionId
                )
                ->where(
                    'anio',
                    $anio
                )
                ->where(
                    'activo',
                    true
                );

        if ($bloquear) {
            $query->lockForUpdate();
        }

        $serie =
            $query->first();

        if (!$serie) {
            throw ValidationException::withMessages([
                'folio' =>
                    'No existe una serie de folios activa para la modalidad seleccionada en el año '
                    . $anio
                    . '.',
            ]);
        }

        return $serie;
    }

    /**
     * Valida que un número todavía no haya sido utilizado
     * dentro de la misma serie.
     */
    private function validarNumeroDisponible(
        SerieFolio $serie,
        int $numero
    ): void {
        $numeroOcupado =
            FolioListaAsistencia::query()
                ->where(
                    'serie_folio_id',
                    $serie->id
                )
                ->where(
                    'numero',
                    $numero
                )
                ->exists();

        if ($numeroOcupado) {
            throw ValidationException::withMessages([
                'numero' =>
                    'El número de folio '
                    . $numero
                    . ' ya se encuentra utilizado.',
            ]);
        }
    }

    /**
     * Construye el folio institucional.
     *
     * Ejemplo:
     * AIFA/95/INI/20102026/MEX
     */
    private function construirFolio(
        SerieFolio $serie,
        int $numero,
        $fechaInicio
    ): string {
        $fechaTexto =
            $fechaInicio->format('dmY');

        return
            $serie->prefijo
            . '/'
            . $numero
            . '/'
            . $serie->sigla
            . '/'
            . $fechaTexto
            . '/'
            . $serie->sufijo;
    }

    /**
     * Verifica que el folio completo no exista.
     */
    private function validarFolioDisponible(
        string $folio
    ): void {
        $folioOcupado =
            FolioListaAsistencia::query()
                ->where(
                    'folio',
                    $folio
                )
                ->exists();

        if ($folioOcupado) {
            throw ValidationException::withMessages([
                'folio' =>
                    'El folio '
                    . $folio
                    . ' ya existe.',
            ]);
        }
    }

    /**
     * Obtiene las duraciones configuradas para el curso.
     */
    private function obtenerDuracion(
        CursoProgramado $cursoProgramado
    ): array {
        $grupo =
            $cursoProgramado->grupo;

        $detallePlan =
            PlanFormacionCurso::query()
                ->where(
                    'plan_formacion_id',
                    $grupo->plan_formacion_id
                )
                ->where(
                    'curso_id',
                    $cursoProgramado->curso_id
                )
                ->first();

        $duracionHoras =
            $detallePlan?->duracion_horas
            ?? $cursoProgramado
                ->curso
                ?->duracion_horas;

        $duracionDias =
            $detallePlan?->duracion_dias_habiles
            ?? $cursoProgramado
                ->curso
                ?->duracion_dias;

        return [
            'horas' =>
                $duracionHoras,

            'dias' =>
                $duracionDias,
        ];
    }

    /**
     * Construye el arreglo de participantes de la lista.
     */
    private function obtenerParticipantes(
        CursoProgramado $cursoProgramado
    ): array {
        $grupo =
            $cursoProgramado->grupo;

        return $cursoProgramado
            ->inscripciones
            ->sortBy(
                function ($inscripcion) {
                    return
                        $inscripcion
                            ->persona
                            ?->nombre_alfabetico
                        ?? '';
                }
            )
            ->values()
            ->map(
                function ($inscripcion) use (
                    $grupo
                ) {
                    $persona =
                        $inscripcion->persona;

                    return [
                        'inscripcion_id' =>
                            $inscripcion->id,

                        'persona_id' =>
                            $persona?->id,

                        'matricula_gn' =>
                            $persona?->matricula_gn,

                        'numero_empleado' =>
                            $persona?->numero_empleado,

                        'nombre' =>
                            $persona
                                ?->nombre_alfabetico,

                        'curp' =>
                            $persona?->curp,

                        'perfil' =>
                            $persona
                                ?->adscripcionActual
                                ?->perfil
                                ?->nombre
                            ?? $grupo
                                ->perfilGrupo
                                ?->nombre,
                    ];
                }
            )
            ->all();
    }

    /**
     * Construye la fotografía de los datos utilizados
     * por el ANEXO E.
     */
    private function construirSnapshot(
        CursoProgramado $cursoProgramado,
        $grupo,
        $modalidad,
        SerieFolio $serie
    ): array {
        $duracion =
            $this->obtenerDuracion(
                $cursoProgramado
            );

        $participantes =
            $this->obtenerParticipantes(
                $cursoProgramado
            );

        return [
            'grupo' => [
                'id' =>
                    $grupo->id,

                'codigo' =>
                    $grupo->codigo,

                'lugar' =>
                    $cursoProgramado->lugar
                    ?: $grupo->lugar,

                'perfil' =>
                    $grupo
                        ->perfilGrupo
                        ?->nombre,
            ],

            'curso' => [
                'id' =>
                    $cursoProgramado
                        ->curso
                        ?->id,

                'nombre' =>
                    $cursoProgramado
                        ->curso
                        ?->nombre,

                'fecha_inicio' =>
                    $cursoProgramado
                        ->fecha_inicio
                        ?->format('Y-m-d'),

                'fecha_fin' =>
                    $cursoProgramado
                        ->fecha_fin
                        ?->format('Y-m-d'),

                'duracion_horas' =>
                    $duracion['horas'],

                'duracion_dias' =>
                    $duracion['dias'],
            ],

            'modalidad' => [
                'id' =>
                    $modalidad->id,

                'codigo' =>
                    $modalidad->codigo,

                'nombre' =>
                    $modalidad->nombre,

                'sigla_folio' =>
                    $serie->sigla,
            ],

            'instructor' => [
                'id' =>
                    $cursoProgramado
                        ->instructor
                        ?->id,

                'nombre' =>
                    $cursoProgramado
                        ->instructor
                        ?->nombre,
            ],

            'participantes' =>
                $participantes,
        ];
    }
}