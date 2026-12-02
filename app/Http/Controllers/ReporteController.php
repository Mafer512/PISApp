<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Grupo;
use App\Models\Instructor;
use App\Models\Persona;
use App\Models\PlanFormacion;
use App\Models\ResultadoCapacitacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function index(Request $request): View
    {
        $fechaDesde = $request->get('fecha_desde');
        $fechaHasta = $request->get('fecha_hasta');
        $estadoVigencia = $request->get(
            'estado_vigencia',
            'todos'
        );

        $hoy = now()->startOfDay();

        $diasProximoVencer = (int) config(
            'pisapp.dias_proximo_vencer',
            30
        );

        $limiteProximoVencer = $hoy
            ->copy()
            ->addDays($diasProximoVencer);

        /*
        |--------------------------------------------------------------------------
        | Indicadores generales
        |--------------------------------------------------------------------------
        */

        $indicadores = [
            'personal_activo' =>
                Persona::query()
                    ->where('activo', true)
                    ->count(),

            'cursos_activos' =>
                Curso::query()
                    ->where('activo', true)
                    ->count(),

            'planes_activos' =>
                PlanFormacion::query()
                    ->where('activo', true)
                    ->count(),

            'grupos' =>
                Grupo::query()
                    ->count(),

            'instructores_activos' =>
                Instructor::query()
                    ->where('activo', true)
                    ->count(),

            'acreditaciones' =>
                ResultadoCapacitacion::query()
                    ->where('acreditado', true)
                    ->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Resumen de vigencias
        |--------------------------------------------------------------------------
        */

        $vigencias = [
            'vigentes' =>
                ResultadoCapacitacion::query()
                    ->where('acreditado', true)
                    ->whereNotNull('fecha_vencimiento')
                    ->whereDate(
                        'fecha_vencimiento',
                        '>',
                        $limiteProximoVencer
                    )
                    ->count(),

            'proximas' =>
                ResultadoCapacitacion::query()
                    ->where('acreditado', true)
                    ->whereNotNull('fecha_vencimiento')
                    ->whereDate(
                        'fecha_vencimiento',
                        '>=',
                        $hoy
                    )
                    ->whereDate(
                        'fecha_vencimiento',
                        '<=',
                        $limiteProximoVencer
                    )
                    ->count(),

            'vencidas' =>
                ResultadoCapacitacion::query()
                    ->where('acreditado', true)
                    ->whereNotNull('fecha_vencimiento')
                    ->whereDate(
                        'fecha_vencimiento',
                        '<',
                        $hoy
                    )
                    ->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Acreditaciones para el reporte
        |--------------------------------------------------------------------------
        */

        $query = ResultadoCapacitacion::query()
            ->where('acreditado', true)
            ->with([
                'inscripcion.persona',
                'inscripcion.modalidadCapacitacion',
                'inscripcion.cursoProgramado.curso',
                'inscripcion.cursoProgramado.grupo',
            ]);

        if ($fechaDesde) {
            $query->whereDate(
                'fecha_acreditacion',
                '>=',
                $fechaDesde
            );
        }

        if ($fechaHasta) {
            $query->whereDate(
                'fecha_acreditacion',
                '<=',
                $fechaHasta
            );
        }

        $this->aplicarFiltroVigencia(
            $query,
            $estadoVigencia,
            $hoy,
            $limiteProximoVencer
        );

        $resultados = $query
            ->orderByDesc('fecha_acreditacion')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Grupos recientes
        |--------------------------------------------------------------------------
        */

        $gruposRecientes = Grupo::query()
            ->with([
                'perfilGrupo',
                'modalidadCapacitacion',
                'planFormacion',
            ])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        /* AUDITORIA_HISTORICA_PISAPP: consultas de solo lectura */
        $historicasBase = \Illuminate\Support\Facades\DB::table('capacitaciones_historicas');
        $fechaHoyHistorico = $hoy->toDateString();
        $fechaLimiteHistorico = $limiteProximoVencer->toDateString();
        $historicasFechasValidas = (clone $historicasBase)
            ->whereNotNull('fecha_curso')
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_curso', '>=', '2000-01-01')
            ->whereDate('fecha_curso', '<=', $fechaHoyHistorico)
            ->whereDate('fecha_vencimiento', '>=', '2000-01-01')
            ->whereDate('fecha_vencimiento', '<=', '2100-12-31')
            ->whereColumn('fecha_vencimiento', '>=', 'fecha_curso');

        $historicas = [
            'total' => (clone $historicasBase)->count(),
            'con_folio' => (clone $historicasBase)
                ->whereNotNull('folio')
                ->where('folio', '<>', '')
                ->count(),
            'vigentes' => (clone $historicasFechasValidas)
                ->whereDate('fecha_vencimiento', '>', $fechaLimiteHistorico)->count(),
            'proximas' => (clone $historicasFechasValidas)
                ->whereDate('fecha_vencimiento', '>=', $fechaHoyHistorico)
                ->whereDate('fecha_vencimiento', '<=', $fechaLimiteHistorico)->count(),
            'vencidas' => (clone $historicasFechasValidas)
                ->whereDate('fecha_vencimiento', '<', $fechaHoyHistorico)->count(),
        ];
        $historicas['por_revisar'] = $historicas['total']
            - $historicas['vigentes']
            - $historicas['proximas']
            - $historicas['vencidas'];
        return view(
            'reportes.index',
            compact(
                'indicadores',
                'vigencias',
                'resultados',
                'gruposRecientes',
                'fechaDesde',
                'fechaHasta',
                'estadoVigencia',
                'diasProximoVencer',
                'historicas'
            )
        );
    }

    private function aplicarFiltroVigencia(
        Builder $query,
        string $estado,
        $hoy,
        $limiteProximoVencer
    ): void {
        if ($estado === 'vigentes') {
            $query
                ->whereNotNull('fecha_vencimiento')
                ->whereDate(
                    'fecha_vencimiento',
                    '>',
                    $limiteProximoVencer
                );

            return;
        }

        if ($estado === 'proximas') {
            $query
                ->whereNotNull('fecha_vencimiento')
                ->whereDate(
                    'fecha_vencimiento',
                    '>=',
                    $hoy
                )
                ->whereDate(
                    'fecha_vencimiento',
                    '<=',
                    $limiteProximoVencer
                );

            return;
        }

        if ($estado === 'vencidas') {
            $query
                ->whereNotNull('fecha_vencimiento')
                ->whereDate(
                    'fecha_vencimiento',
                    '<',
                    $hoy
                );

            return;
        }

        if ($estado === 'sin_vencimiento') {
            $query->whereNull(
                'fecha_vencimiento'
            );
        }
    }
}