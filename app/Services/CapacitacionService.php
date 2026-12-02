<?php

namespace App\Services;

use App\Models\CapacitacionHistorica;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\PlanFormacionCurso;
use App\Models\ResultadoCapacitacion;
use Illuminate\Support\Collection;

class CapacitacionService
{
    /**
     * Determina los cursos requeridos para una persona
     * de acuerdo con su perfil actual e historial.
     */
    public function cursosRequeridos(Persona $persona): Collection
    {
        /*
        |--------------------------------------------------------------------------
        | Cargar información básica de la persona
        |--------------------------------------------------------------------------
        */

        $persona->load([
            'adscripcionActual.perfil',
            'escolaridad',
        ]);

        $perfil = $persona->adscripcionActual?->perfil;

        /*
        |--------------------------------------------------------------------------
        | Sin perfil no podemos determinar capacitación requerida
        |--------------------------------------------------------------------------
        */

        if (!$perfil) {
            return collect();
        }

        /*
        |--------------------------------------------------------------------------
        | Obtener cursos pertenecientes a los planes activos del perfil
        |--------------------------------------------------------------------------
        |
        | Un perfil puede tener plan Inicial y Recurrente.
        | Como aquí queremos saber qué cursos requiere la persona,
        | eliminamos cursos duplicados posteriormente.
        |
        */

        $detalles = PlanFormacionCurso::query()
            ->with([
                'curso.escolaridadMinima',
            ])
            ->whereHas(
                'planFormacion',
                function ($query) use ($perfil) {
                    $query
                        ->where('perfil_id', $perfil->id)
                        ->where('activo', true);
                }
            )
            ->whereHas(
                'curso',
                function ($query) {
                    $query->where('activo', true);
                }
            )
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->unique('curso_id')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Analizar cada curso
        |--------------------------------------------------------------------------
        */

        return $detalles
            ->map(function (PlanFormacionCurso $detalle) use ($persona) {

                $curso = $detalle->curso;

                /*
                |--------------------------------------------------------------------------
                | Última inscripción normal
                |--------------------------------------------------------------------------
                */

                $ultimaInscripcion = Inscripcion::query()
                    ->with('resultado')
                    ->where('persona_id', $persona->id)
                    ->whereHas(
                        'cursoProgramado',
                        function ($query) use ($curso) {
                            $query->where(
                                'curso_id',
                                $curso->id
                            );
                        }
                    )
                    ->orderByDesc('fecha_inscripcion')
                    ->orderByDesc('id')
                    ->first();

                /*
                |--------------------------------------------------------------------------
                | Último resultado normal acreditado
                |--------------------------------------------------------------------------
                */

                $ultimoResultadoAcreditado =
                    ResultadoCapacitacion::query()
                        ->where('acreditado', true)
                        ->whereHas(
                            'inscripcion',
                            function ($query) use ($persona, $curso) {

                                $query
                                    ->where(
                                        'persona_id',
                                        $persona->id
                                    )
                                    ->whereHas(
                                        'cursoProgramado',
                                        function ($cursoQuery) use ($curso) {

                                            $cursoQuery->where(
                                                'curso_id',
                                                $curso->id
                                            );
                                        }
                                    );
                            }
                        )
                        ->orderByDesc('fecha_acreditacion')
                        ->orderByDesc('id')
                        ->first();

                /*
                |--------------------------------------------------------------------------
                | Última capacitación histórica
                |--------------------------------------------------------------------------
                */

                $ultimaCapacitacionHistorica =
                    CapacitacionHistorica::query()
                        ->where(
                            'persona_id',
                            $persona->id
                        )
                        ->where(
                            'curso_id',
                            $curso->id
                        )
                        ->orderByDesc('fecha_curso')
                        ->orderByDesc('id')
                        ->first();

                /*
                |--------------------------------------------------------------------------
                | Elegir el antecedente más reciente
                |--------------------------------------------------------------------------
                |
                | Aquí comparamos:
                |
                | 1. Resultado acreditado generado dentro de PISApp.
                | 2. Capacitación histórica importada desde Excel.
                |
                | La más reciente será la que determine vigencia y modalidad.
                |
                */

                $antecedente =
                    $this->obtenerAntecedenteMasReciente(
                        $ultimoResultadoAcreditado,
                        $ultimaCapacitacionHistorica
                    );

                /*
                |--------------------------------------------------------------------------
                | Respuesta para la interfaz
                |--------------------------------------------------------------------------
                */

                return [
                    'curso_id' =>
                        $curso->id,

                    'codigo' =>
                        $curso->codigo,

                    'curso' =>
                        $curso->nombre,

                    'estado' =>
                        $this->determinarEstado(
                            $ultimaInscripcion,
                            $antecedente
                        ),

                    'modalidad_sugerida' =>
                        $this->determinarModalidad(
                            $antecedente
                        ),

                    'calificacion' =>
                        $ultimaInscripcion
                            ?->resultado
                            ?->calificacion_final,

                    'fecha_acreditacion' =>
                        $antecedente[
                            'fecha_acreditacion'
                        ]
                        ?? null,

                    'fecha_vencimiento' =>
                        $antecedente[
                            'fecha_vencimiento'
                        ]
                        ?? null,

                    'origen_historial' =>
                        $antecedente[
                            'origen'
                        ]
                        ?? null,

                    'elegible_escolaridad' =>
                        $this->cumpleEscolaridad(
                            $persona,
                            $curso
                        ),
                ];
            })
            ->values();
    }

    /**
     * Obtener el antecedente acreditado más reciente,
     * considerando información normal e histórica.
     */
    private function obtenerAntecedenteMasReciente(
        ?ResultadoCapacitacion $resultadoNormal,
        ?CapacitacionHistorica $historica
    ): ?array {
        /*
        |--------------------------------------------------------------------------
        | No existe ningún antecedente
        |--------------------------------------------------------------------------
        */

        if (
            !$resultadoNormal
            &&
            !$historica
        ) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | Solo existe resultado normal
        |--------------------------------------------------------------------------
        */

        if (
            $resultadoNormal
            &&
            !$historica
        ) {
            return $this->antecedenteDesdeResultado(
                $resultadoNormal
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Solo existe capacitación histórica
        |--------------------------------------------------------------------------
        */

        if (
            !$resultadoNormal
            &&
            $historica
        ) {
            return $this->antecedenteDesdeHistorica(
                $historica
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Existen ambos
        |--------------------------------------------------------------------------
        */

        $fechaNormal =
            $resultadoNormal
                ?->fecha_acreditacion;

        $fechaHistorica =
            $historica
                ?->fecha_curso;

        /*
        |--------------------------------------------------------------------------
        | Ambos tienen fecha
        |--------------------------------------------------------------------------
        */

        if (
            $fechaNormal
            &&
            $fechaHistorica
        ) {
            if (
                $fechaNormal->gte(
                    $fechaHistorica
                )
            ) {
                return $this
                    ->antecedenteDesdeResultado(
                        $resultadoNormal
                    );
            }

            return $this
                ->antecedenteDesdeHistorica(
                    $historica
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Solo el resultado normal tiene fecha
        |--------------------------------------------------------------------------
        */

        if ($fechaNormal) {
            return $this
                ->antecedenteDesdeResultado(
                    $resultadoNormal
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Solo la histórica tiene fecha
        |--------------------------------------------------------------------------
        */

        if ($fechaHistorica) {
            return $this
                ->antecedenteDesdeHistorica(
                    $historica
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Ninguno tiene fecha
        |--------------------------------------------------------------------------
        |
        | En caso de empate sin fecha damos prioridad al resultado
        | generado directamente dentro de PISApp.
        |
        */

        return $this
            ->antecedenteDesdeResultado(
                $resultadoNormal
            );
    }

    /**
     * Normalizar un resultado normal de PISApp.
     */
    private function antecedenteDesdeResultado(
        ResultadoCapacitacion $resultado
    ): array {
        return [
            'origen' =>
                'normal',

            'fecha_acreditacion' =>
                $resultado
                    ->fecha_acreditacion,

            'fecha_vencimiento' =>
                $resultado
                    ->fecha_vencimiento,
        ];
    }

    /**
     * Normalizar una capacitación histórica.
     */
    private function antecedenteDesdeHistorica(
        CapacitacionHistorica $historica
    ): array {
        return [
            'origen' =>
                'historico',

            'fecha_acreditacion' =>
                $historica
                    ->fecha_curso,

            'fecha_vencimiento' =>
                $historica
                    ->fecha_vencimiento,
        ];
    }

    /**
     * Determinar el estado actual del curso.
     */
    private function determinarEstado(
        ?Inscripcion $ultimaInscripcion,
        ?array $antecedente
    ): string {
        /*
        |--------------------------------------------------------------------------
        | Nunca cursado
        |--------------------------------------------------------------------------
        |
        | No existe inscripción normal ni capacitación histórica.
        |
        */

        if (
            !$ultimaInscripcion
            &&
            !$antecedente
        ) {
            return 'No cursado';
        }

        /*
        |--------------------------------------------------------------------------
        | Tiene inscripción pero nunca ha acreditado
        |--------------------------------------------------------------------------
        */

        if (!$antecedente) {
            return 'No acreditado';
        }

        /*
        |--------------------------------------------------------------------------
        | Acreditado sin fecha de vencimiento
        |--------------------------------------------------------------------------
        */

        $fechaVencimiento =
            $antecedente[
                'fecha_vencimiento'
            ]
            ?? null;

        if (!$fechaVencimiento) {
            return 'Vigente';
        }

        /*
        |--------------------------------------------------------------------------
        | Comparar fechas sin tomar en cuenta la hora
        |--------------------------------------------------------------------------
        */

        $hoy =
            now()
                ->startOfDay();

        $vencimiento =
            $fechaVencimiento
                ->copy()
                ->startOfDay();

        /*
        |--------------------------------------------------------------------------
        | Vencido
        |--------------------------------------------------------------------------
        */

        if ($vencimiento->lt($hoy)) {
            return 'Vencido';
        }

        /*
        |--------------------------------------------------------------------------
        | Próximo a vencer
        |--------------------------------------------------------------------------
        */

        $diasProximoVencer = max(
            0,
            (int) config(
                'pisapp.dias_proximo_vencer',
                30
            )
        );

        $limiteProximoVencer =
            $hoy
                ->copy()
                ->addDays(
                    $diasProximoVencer
                );

        if (
            $vencimiento->lte(
                $limiteProximoVencer
            )
        ) {
            return 'Próximo a vencer';
        }

        return 'Vigente';
    }

    /**
     * Determinar modalidad Inicial o Recurrente.
     */
    private function determinarModalidad(
        ?array $antecedente
    ): string {
        /*
        |--------------------------------------------------------------------------
        | Nunca acreditado
        |--------------------------------------------------------------------------
        */

        if (!$antecedente) {
            return 'INICIAL';
        }

        /*
        |--------------------------------------------------------------------------
        | Acreditación sin vencimiento
        |--------------------------------------------------------------------------
        */

        $fechaVencimiento =
            $antecedente[
                'fecha_vencimiento'
            ]
            ?? null;

        if (!$fechaVencimiento) {
            return 'RECURRENTE';
        }

        /*
        |--------------------------------------------------------------------------
        | Comparar solamente la fecha
        |--------------------------------------------------------------------------
        |
        | Si vence HOY todavía no se considera vencido.
        |
        */

        $hoy =
            now()
                ->startOfDay();

        $vencimiento =
            $fechaVencimiento
                ->copy()
                ->startOfDay();

        return $vencimiento->lt($hoy)
            ? 'INICIAL'
            : 'RECURRENTE';
    }

    /**
     * Verificar requisito de escolaridad.
     */
    private function cumpleEscolaridad(
        Persona $persona,
        Curso $curso
    ): bool {
        /*
        |--------------------------------------------------------------------------
        | Curso sin escolaridad mínima
        |--------------------------------------------------------------------------
        */

        if (!$curso->escolaridadMinima) {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | Persona sin escolaridad registrada
        |--------------------------------------------------------------------------
        */

        if (!$persona->escolaridad) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Comparación por nivel académico
        |--------------------------------------------------------------------------
        */

        return (int) $persona
            ->escolaridad
            ->nivel_orden

            >=

            (int) $curso
                ->escolaridadMinima
                ->nivel_orden;
    }
}