<?php

namespace App\Http\Controllers;

use App\Models\CapacitacionHistorica;
use App\Models\CertificacionInstructor;
use App\Models\ResultadoCapacitacion;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VigenciaController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->get('buscar', ''));

        $estado = $request->get('estado', 'todas');

        $tipo = $request->get('tipo', 'todos');

        $diasProximoVencer = max(
            0,
            (int) config(
                'pisapp.dias_proximo_vencer',
                30
            )
        );

        $hoy = now()->startOfDay();

        /*
        |--------------------------------------------------------------------------
        | Vigencias de capacitación normal
        |--------------------------------------------------------------------------
        |
        | Se cargan todos los resultados acreditados y después se comparan con
        | el historial importado para conservar únicamente el antecedente más
        | reciente por persona + curso. Los resultados sin fecha de vencimiento
        | permanecen visibles como "Sin vencimiento".
        |
        */

        $resultados = ResultadoCapacitacion::query()
            ->where('acreditado', true)
            ->with([
                'inscripcion.persona',
                'inscripcion.constancia',
                'inscripcion.cursoProgramado.curso',
                'inscripcion.cursoProgramado.grupo',
            ])
            ->get();

        $vigenciasNormales = $resultados
            ->map(function ($resultado) use (
                $hoy,
                $diasProximoVencer
            ) {
                $inscripcion = $resultado->inscripcion;

                $persona = $inscripcion?->persona;

                $cursoProgramado =
                    $inscripcion?->cursoProgramado;

                $curso =
                    $cursoProgramado?->curso;

                $grupo =
                    $cursoProgramado?->grupo;

                $fechaVencimiento =
                    $resultado->fecha_vencimiento
                        ?->copy()
                        ->startOfDay();

                $estadoVigencia = $this->determinarEstado(
                    $fechaVencimiento,
                    $hoy,
                    $diasProximoVencer
                );

                $diasRestantes = $fechaVencimiento
                    ? (int) $hoy->diffInDays(
                        $fechaVencimiento,
                        false
                    )
                    : null;

                $fechaReferencia =
                    $resultado->fecha_acreditacion;

                return [
                    'id' =>
                        'capacitacion-' . $resultado->id,

                    'tipo' =>
                        'capacitacion',

                    'tipo_label' =>
                        'Capacitación',

                    'persona_id' =>
                        $persona?->id,

                    'instructor_id' =>
                        null,

                    'nombre' =>
                        $persona?->nombre_completo
                        ?? 'Persona no disponible',

                    'concepto' =>
                        $curso?->nombre
                        ?? 'Curso no disponible',

                    'codigo' =>
                        $curso?->codigo,

                    'grupo_id' =>
                        $grupo?->id,

                    'grupo_codigo' =>
                        $grupo?->codigo,

                    'fecha_acreditacion' =>
                        $resultado->fecha_acreditacion,

                    'fecha_emision' =>
                        null,

                    'fecha_vencimiento' =>
                        $fechaVencimiento,

                    'dias_restantes' =>
                        $diasRestantes,

                    'estado' =>
                        $estadoVigencia,

                    'folio' =>
                        $inscripcion?->constancia?->folio,

                    'numero_certificacion' =>
                        null,

                    'tiene_constancia' =>
                        $inscripcion?->constancia !== null,

                    'origen_historial' =>
                        'normal',

                    'clave_capacitacion' =>
                        ($persona?->id ?? 0)
                        . '-'
                        . ($curso?->id ?? 0),

                    'orden_historial' =>
                        (
                            $fechaReferencia?->timestamp
                            ?? 0
                        ) * 10 + 1,
                ];
            })
            ->filter(function ($vigencia) {
                return $vigencia['persona_id'] !== null
                    && $vigencia['codigo'] !== null;
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Vigencias de capacitación histórica
        |--------------------------------------------------------------------------
        |
        | El histórico se conserva íntegro en la base de datos.
        | Aquí solamente excluimos registros que no deben afectar
        | el cálculo operativo de vigencias.
        |
        */

        $historicas = CapacitacionHistorica::query()
            ->with([
                'persona',
                'curso',
            ])
            ->whereNotNull(
                'fecha_vencimiento'
            )

            /*
             * Evitar vencimientos imposibles generados por
             * seriales pequeños de Excel, por ejemplo fechas de 1900.
             */
            ->whereDate(
                'fecha_vencimiento',
                '>=',
                '2000-01-01'
            )
            ->whereDate(
                'fecha_vencimiento',
                '<=',
                '2100-12-31'
            )

            /*
             * Una capacitación histórica futura no debe afectar
             * todavía la vigencia actual.
             *
             * Si no conocemos fecha_curso, conservamos el registro
             * siempre que el vencimiento sea válido.
             */
            ->where(
                function ($query) use ($hoy) {
                    $query
                        ->whereNull(
                            'fecha_curso'
                        )
                        ->orWhereDate(
                            'fecha_curso',
                            '<=',
                            $hoy->toDateString()
                        );
                }
            )

            /*
             * Cuando existen ambas fechas, el vencimiento
             * no puede ser anterior a la fecha del curso.
             */
            ->where(
                function ($query) {
                    $query
                        ->whereNull(
                            'fecha_curso'
                        )
                        ->orWhereColumn(
                            'fecha_vencimiento',
                            '>=',
                            'fecha_curso'
                        );
                }
            )
            ->get();

        $vigenciasHistoricas = $historicas
            ->map(function ($historica) use (
                $hoy,
                $diasProximoVencer
            ) {
                $persona =
                    $historica->persona;

                $curso =
                    $historica->curso;

                $fechaVencimiento =
                    $historica->fecha_vencimiento
                        ?->copy()
                        ->startOfDay();

                $estadoVigencia = $this->determinarEstado(
                    $fechaVencimiento,
                    $hoy,
                    $diasProximoVencer
                );

                $diasRestantes = $fechaVencimiento
                    ? (int) $hoy->diffInDays(
                        $fechaVencimiento,
                        false
                    )
                    : null;

                $fechaReferencia =
                    $historica->fecha_curso;

                return [
                    'id' =>
                        'historica-' . $historica->id,

                    'tipo' =>
                        'capacitacion',

                    'tipo_label' =>
                        'Capacitación',

                    'persona_id' =>
                        $persona?->id,

                    'instructor_id' =>
                        null,

                    'nombre' =>
                        $persona?->nombre_completo
                        ?? 'Persona no disponible',

                    'concepto' =>
                        $curso?->nombre
                        ?? 'Curso no disponible',

                    'codigo' =>
                        $curso?->codigo,

                    'grupo_id' =>
                        null,

                    'grupo_codigo' =>
                        null,

                    'fecha_acreditacion' =>
                        $historica->fecha_curso,

                    'fecha_emision' =>
                        null,

                    'fecha_vencimiento' =>
                        $fechaVencimiento,

                    'dias_restantes' =>
                        $diasRestantes,

                    'estado' =>
                        $estadoVigencia,

                    'folio' =>
                        $historica->folio,

                    'numero_certificacion' =>
                        null,

                    'tiene_constancia' =>
                        false,

                    'origen_historial' =>
                        'historico',

                    'clave_capacitacion' =>
                        $historica->persona_id
                        . '-'
                        . $historica->curso_id,

                    'orden_historial' =>
                        (
                            $fechaReferencia?->timestamp
                            ?? 0
                        ) * 10,
                ];
            })
            ->filter(function ($vigencia) {
                return $vigencia['persona_id'] !== null
                    && $vigencia['codigo'] !== null;
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Unificar historial normal e histórico
        |--------------------------------------------------------------------------
        |
        | Conservamos un solo antecedente por persona + curso.
        | El más reciente determina la vigencia actual.
        |
        | Si ambos tienen exactamente la misma fecha, se prioriza el registro
        | normal generado dentro de PISApp.
        |
        */

        $vigenciasCapacitacion = $vigenciasNormales
            ->concat($vigenciasHistoricas)
            ->groupBy('clave_capacitacion')
            ->map(function ($registros) {
                return $registros
                    ->sortByDesc('orden_historial')
                    ->first();
            })
            ->map(function ($vigencia) {
                unset(
                    $vigencia['clave_capacitacion'],
                    $vigencia['orden_historial']
                );

                return $vigencia;
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Vigencias de certificaciones de instructores
        |--------------------------------------------------------------------------
        */

        $certificaciones = CertificacionInstructor::query()
            ->with([
                'instructor.persona.tipoPersonal',
            ])
            ->get();

        $vigenciasInstructor = $certificaciones
            ->map(function ($certificacion) use (
                $hoy,
                $diasProximoVencer
            ) {
                $instructor =
                    $certificacion->instructor;

                $fechaVencimiento =
                    $certificacion
                        ->fecha_vencimiento
                        ?->copy()
                        ->startOfDay();

                if (! $certificacion->activo) {
                    $estadoVigencia = 'Inactiva';
                } else {
                    $estadoVigencia =
                        $this->determinarEstado(
                            $fechaVencimiento,
                            $hoy,
                            $diasProximoVencer
                        );
                }

                $diasRestantes = $fechaVencimiento
                    ? (int) $hoy->diffInDays(
                        $fechaVencimiento,
                        false
                    )
                    : null;

                return [
                    'id' =>
                        'instructor-' . $certificacion->id,

                    'tipo' =>
                        'instructor',

                    'tipo_label' =>
                        'Instructor',

                    'persona_id' =>
                        null,

                    'instructor_id' =>
                        $instructor?->id,

                    'nombre' =>
                        $instructor?->nombre
                        ?? 'Instructor no disponible',

                    'concepto' =>
                        'Certificación de instructor',

                    'codigo' =>
                        null,

                    'grupo_id' =>
                        null,

                    'grupo_codigo' =>
                        null,

                    'fecha_acreditacion' =>
                        null,

                    'fecha_emision' =>
                        $certificacion->fecha_emision,

                    'fecha_vencimiento' =>
                        $fechaVencimiento,

                    'dias_restantes' =>
                        $diasRestantes,

                    'estado' =>
                        $estadoVigencia,

                    'folio' =>
                        null,

                    'numero_certificacion' =>
                        $certificacion
                            ->numero_certificacion,

                    'tiene_constancia' =>
                        $certificacion
                            ->tieneConstancia(),

                    'certificacion_id' =>
                        $certificacion->id,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | Unir ambos tipos
        |--------------------------------------------------------------------------
        */

        $vigencias = $vigenciasCapacitacion
            ->concat($vigenciasInstructor)
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Filtro por tipo
        |--------------------------------------------------------------------------
        */

        if ($tipo === 'capacitacion') {
            $vigencias = $vigencias
                ->where('tipo', 'capacitacion')
                ->values();
        }

        if ($tipo === 'instructor') {
            $vigencias = $vigencias
                ->where('tipo', 'instructor')
                ->values();
        }

        /*
        |--------------------------------------------------------------------------
        | Búsqueda
        |--------------------------------------------------------------------------
        */

        if ($buscar !== '') {
            $busqueda = Str::lower($buscar);

            $vigencias = $vigencias
                ->filter(function ($vigencia) use ($busqueda) {
                    $texto = Str::lower(
                        implode(' ', [
                            $vigencia['nombre'] ?? '',
                            $vigencia['concepto'] ?? '',
                            $vigencia['codigo'] ?? '',
                            $vigencia['grupo_codigo'] ?? '',
                            $vigencia['folio'] ?? '',
                            $vigencia['numero_certificacion'] ?? '',
                        ])
                    );

                    return Str::contains(
                        $texto,
                        $busqueda
                    );
                })
                ->values();
        }

        /*
        |--------------------------------------------------------------------------
        | Resumen antes de filtrar por estado
        |--------------------------------------------------------------------------
        */

        $resumen = [
            'total' =>
                $vigencias->count(),

            'vigentes' =>
                $vigencias
                    ->where('estado', 'Vigente')
                    ->count(),

            'proximas' =>
                $vigencias
                    ->where(
                        'estado',
                        'Próxima a vencer'
                    )
                    ->count(),

            'vencidas' =>
                $vigencias
                    ->where('estado', 'Vencida')
                    ->count(),

            'sin_vencimiento' =>
                $vigencias
                    ->where(
                        'estado',
                        'Sin vencimiento'
                    )
                    ->count(),

            'inactivas' =>
                $vigencias
                    ->where('estado', 'Inactiva')
                    ->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Filtro por estado
        |--------------------------------------------------------------------------
        */

        $mapaEstados = [
            'vigentes' =>
                'Vigente',

            'proximas' =>
                'Próxima a vencer',

            'vencidas' =>
                'Vencida',

            'sin_vencimiento' =>
                'Sin vencimiento',

            'inactivas' =>
                'Inactiva',
        ];

        if (isset($mapaEstados[$estado])) {
            $vigencias = $vigencias
                ->where(
                    'estado',
                    $mapaEstados[$estado]
                )
                ->values();
        }

        /*
        |--------------------------------------------------------------------------
        | Orden
        |--------------------------------------------------------------------------
        */

        $vigencias = $vigencias
            ->sortBy(function ($vigencia) {
                return $vigencia['fecha_vencimiento']
                    ?->timestamp
                    ?? PHP_INT_MAX;
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Paginación
        |--------------------------------------------------------------------------
        */

        $porPagina = 15;

        $paginaActual = LengthAwarePaginator::resolveCurrentPage();

        $elementosPagina = $vigencias
            ->slice(
                ($paginaActual - 1) * $porPagina,
                $porPagina
            )
            ->values();

        $paginador = new LengthAwarePaginator(
            $elementosPagina,
            $vigencias->count(),
            $porPagina,
            $paginaActual,
            [
                'path' =>
                    $request->url(),

                'query' =>
                    $request->query(),
            ]
        );

        return view(
            'vigencias.index',
            [
                'vigencias' =>
                    $paginador,

                'resumen' =>
                    $resumen,

                'buscar' =>
                    $buscar,

                'estado' =>
                    $estado,

                'tipo' =>
                    $tipo,

                'diasProximoVencer' =>
                    $diasProximoVencer,
            ]
        );
    }

    private function determinarEstado(
        $fechaVencimiento,
        $hoy,
        int $diasProximoVencer
    ): string {
        if (! $fechaVencimiento) {
            return 'Sin vencimiento';
        }

        if ($fechaVencimiento->lt($hoy)) {
            return 'Vencida';
        }

        if (
            $fechaVencimiento->lte(
                $hoy
                    ->copy()
                    ->addDays($diasProximoVencer)
            )
        ) {
            return 'Próxima a vencer';
        }

        return 'Vigente';
    }
}