@extends('layouts.app')

@section('title', 'PISApp - Reportes')

@section('page-title', 'Reportes')


@push('styles')

.reportes-page .page-header {
    margin-bottom: 22px;
}

.reportes-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.reportes-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.reportes-page .summary-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.reportes-page .summary-card {
    padding: 20px;
}

.reportes-page .summary-number {
    margin-bottom: 5px;
    color: #17233c;
    font-size: 28px;
    font-weight: 800;
}

.reportes-page .summary-label {
    color: #6b7280;
    font-size: 13px;
}

.reportes-page .vigencias-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.reportes-page .vigencia-card {
    padding: 18px;
}

.reportes-page .vigencia-number {
    margin-bottom: 5px;
    font-size: 25px;
    font-weight: 800;
}

.reportes-page .vigente {
    color: #166534;
}

.reportes-page .proxima {
    color: #92400e;
}

.reportes-page .vencida {
    color: #991b1b;
}

.reportes-page .section-card {
    padding: 0;
    margin-bottom: 22px;
    overflow: hidden;
}

.reportes-page .section-header {
    padding: 20px 22px;
    border-bottom: 1px solid #e5e7eb;
}

.reportes-page .section-title {
    margin-bottom: 4px;
    color: #17233c;
    font-size: 17px;
    font-weight: 700;
}

.reportes-page .section-subtitle {
    color: #6b7280;
    font-size: 13px;
}

.reportes-page .filters {
    display: grid;
    grid-template-columns:
        180px
        180px
        220px
        auto;
    gap: 14px;
    align-items: end;
    padding: 20px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
}

.reportes-page .form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.reportes-page .form-group label {
    color: #374151;
    font-size: 13px;
    font-weight: 700;
}

.reportes-page .form-group input,
.reportes-page .form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #ffffff;
    box-sizing: border-box;
}

.reportes-page .filter-actions {
    display: flex;
    gap: 8px;
}

.reportes-page .table-responsive {
    overflow-x: auto;
}

.reportes-page table {
    width: 100%;
    border-collapse: collapse;
}

.reportes-page th {
    padding: 12px 13px;
    border-bottom: 1px solid #d1d5db;
    background: #f8fafc;
    color: #374151;
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.reportes-page td {
    padding: 13px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.reportes-page .principal {
    color: #17233c;
    font-weight: 700;
}

.reportes-page .secondary {
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
}

.reportes-page .badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.reportes-page .badge-green {
    background: #dcfce7;
    color: #166534;
}

.reportes-page .badge-yellow {
    background: #fef3c7;
    color: #92400e;
}

.reportes-page .badge-red {
    background: #fee2e2;
    color: #991b1b;
}

.reportes-page .badge-gray {
    background: #f3f4f6;
    color: #4b5563;
}

.reportes-page .badge-blue {
    background: #e8eef7;
    color: #263754;
}

.reportes-page .empty-state {
    padding: 34px 24px;
    color: #6b7280;
    text-align: center;
}

.reportes-page .pagination-wrapper {
    padding: 18px 22px;
    border-top: 1px solid #e5e7eb;
}

@media (max-width: 950px) {
    .reportes-page .summary-grid,
    .reportes-page .vigencias-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .reportes-page .filters {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .reportes-page .summary-grid,
    .reportes-page .vigencias-grid,
    .reportes-page .filters {
        grid-template-columns: 1fr;
    }
}

@endpush


@section('content')

<div class="reportes-page">

    <div class="page-header">

        <h2>
            Reportes generales
        </h2>

        <p>
            Consulta indicadores operativos,
            acreditaciones, vigencias y actividad
            de capacitación registrada en PISApp.
        </p>

    </div>


    {{-- INDICADORES GENERALES --}}

    <div class="summary-grid">

        <div class="card summary-card">

            <div class="summary-number">
                {{ $indicadores['personal_activo'] }}
            </div>

            <div class="summary-label">
                Personal activo
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $indicadores['cursos_activos'] }}
            </div>

            <div class="summary-label">
                Cursos activos
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $indicadores['planes_activos'] }}
            </div>

            <div class="summary-label">
                Planes de formación activos
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $indicadores['grupos'] }}
            </div>

            <div class="summary-label">
                Grupos registrados
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $indicadores['instructores_activos'] }}
            </div>

            <div class="summary-label">
                Instructores activos
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $indicadores['acreditaciones'] }}
            </div>

            <div class="summary-label">
                Acreditaciones
            </div>

        </div>

    </div>


    {{-- VIGENCIAS --}}

    <div class="vigencias-grid">

        <div class="card vigencia-card">

            <div class="vigencia-number vigente">
                {{ $vigencias['vigentes'] }}
            </div>

            <div class="summary-label">
                Vigencias activas
            </div>

        </div>


        <div class="card vigencia-card">

            <div class="vigencia-number proxima">
                {{ $vigencias['proximas'] }}
            </div>

            <div class="summary-label">
                Próximas a vencer
                ({{ $diasProximoVencer }} días)
            </div>

        </div>


        <div class="card vigencia-card">

            <div class="vigencia-number vencida">
                {{ $vigencias['vencidas'] }}
            </div>

            <div class="summary-label">
                Vigencias vencidas
            </div>

        </div>

    </div>


    @include('reportes.partials.guia_auditoria')

        {{-- REPORTE DE ACREDITACIONES --}}

    <div class="card section-card">

        <div class="section-header">

            <div class="section-title">
                Reporte de acreditaciones
            </div>

            <div class="section-subtitle">
                Filtra las acreditaciones por fecha
                y estado actual de vigencia.
            </div>

        </div>


        <form
            method="GET"
            action="{{ route('reportes.index') }}"
            class="filters"
        >

            <div class="form-group">

                <label for="fecha_desde">
                    Desde
                </label>

                <input
                    type="date"
                    id="fecha_desde"
                    name="fecha_desde"
                    value="{{ $fechaDesde }}"
                >

            </div>


            <div class="form-group">

                <label for="fecha_hasta">
                    Hasta
                </label>

                <input
                    type="date"
                    id="fecha_hasta"
                    name="fecha_hasta"
                    value="{{ $fechaHasta }}"
                >

            </div>


            <div class="form-group">

                <label for="estado_vigencia">
                    Estado de vigencia
                </label>

                <select
                    id="estado_vigencia"
                    name="estado_vigencia"
                >

                    <option
                        value="todos"
                        @selected(
                            $estadoVigencia === 'todos'
                        )
                    >
                        Todos
                    </option>

                    <option
                        value="vigentes"
                        @selected(
                            $estadoVigencia === 'vigentes'
                        )
                    >
                        Vigentes
                    </option>

                    <option
                        value="proximas"
                        @selected(
                            $estadoVigencia === 'proximas'
                        )
                    >
                        Próximas a vencer
                    </option>

                    <option
                        value="vencidas"
                        @selected(
                            $estadoVigencia === 'vencidas'
                        )
                    >
                        Vencidas
                    </option>

                    <option
                        value="sin_vencimiento"
                        @selected(
                            $estadoVigencia === 'sin_vencimiento'
                        )
                    >
                        Sin vencimiento
                    </option>

                </select>

            </div>


            <div class="filter-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Aplicar
                </button>

                <a
                    href="{{ route('reportes.index') }}"
                    class="btn btn-secondary"
                >
                    Limpiar
                </a>

            </div>

        </form>


        @if ($resultados->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Persona</th>
                            <th>Curso</th>
                            <th>Grupo</th>
                            <th>Modalidad</th>
                            <th>Calificación</th>
                            <th>Acreditación</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($resultados as $resultado)

                            @php

                                $inscripcion =
                                    $resultado->inscripcion;

                                $persona =
                                    $inscripcion?->persona;

                                $cursoProgramado =
                                    $inscripcion
                                        ?->cursoProgramado;

                                $curso =
                                    $cursoProgramado?->curso;

                                $grupo =
                                    $cursoProgramado?->grupo;

                                $vencimiento =
                                    $resultado
                                        ->fecha_vencimiento;

                                $hoyVista =
                                    now()->startOfDay();

                                $limiteVista =
                                    $hoyVista
                                        ->copy()
                                        ->addDays(
                                            $diasProximoVencer
                                        );

                                if (! $vencimiento) {
                                    $estadoFila =
                                        'Sin vencimiento';
                                } elseif (
                                    $vencimiento->lt(
                                        $hoyVista
                                    )
                                ) {
                                    $estadoFila =
                                        'Vencida';
                                } elseif (
                                    $vencimiento->lte(
                                        $limiteVista
                                    )
                                ) {
                                    $estadoFila =
                                        'Próxima a vencer';
                                } else {
                                    $estadoFila =
                                        'Vigente';
                                }

                            @endphp


                            <tr>

                                <td>

                                    <div class="principal">

                                        {{
                                            $persona
                                                ?->nombre_completo
                                            ?? 'Persona no disponible'
                                        }}

                                    </div>

                                    @if ($persona?->numero_empleado)

                                        <div class="secondary">

                                            Empleado:
                                            {{
                                                $persona
                                                    ->numero_empleado
                                            }}

                                        </div>

                                    @endif

                                </td>


                                <td>

                                    <div class="principal">

                                        {{
                                            $curso?->nombre
                                            ?? 'Curso no disponible'
                                        }}

                                    </div>

                                    @if ($curso?->codigo)

                                        <div class="secondary">
                                            {{ $curso->codigo }}
                                        </div>

                                    @endif

                                </td>


                                <td>

                                    {{
                                        $grupo?->codigo
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $inscripcion
                                            ?->modalidadCapacitacion
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $resultado
                                            ->calificacion_final
                                        !== null
                                            ? number_format(
                                                (float)
                                                $resultado
                                                    ->calificacion_final,
                                                2
                                            )
                                            : '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $resultado
                                            ->fecha_acreditacion
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $vencimiento
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    @if ($estadoFila === 'Vigente')

                                        <span class="badge badge-green">
                                            Vigente
                                        </span>

                                    @elseif (
                                        $estadoFila
                                        === 'Próxima a vencer'
                                    )

                                        <span class="badge badge-yellow">
                                            Próxima a vencer
                                        </span>

                                    @elseif (
                                        $estadoFila === 'Vencida'
                                    )

                                        <span class="badge badge-red">
                                            Vencida
                                        </span>

                                    @else

                                        <span class="badge badge-gray">
                                            Sin vencimiento
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            @if ($resultados->hasPages())

                <div class="pagination-wrapper">

                    {{ $resultados->links() }}

                </div>

            @endif

        @else

            <div class="empty-state">

                No hay acreditaciones que coincidan
                con los filtros seleccionados.

            </div>

        @endif

    </div>


    @include('reportes.partials.auditoria_historica')

        {{-- GRUPOS RECIENTES --}}

    <div class="card section-card">

        <div class="section-header">

            <div class="section-title">
                Grupos recientes
            </div>

            <div class="section-subtitle">
                Últimos grupos registrados en PISApp.
            </div>

        </div>


        @if ($gruposRecientes->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Grupo</th>
                            <th>Perfil</th>
                            <th>Modalidad</th>
                            <th>Plan</th>
                            <th>Inicio</th>
                            <th>Estado</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach (
                            $gruposRecientes as $grupo
                        )

                            <tr>

                                <td>

                                    <a
                                        href="{{
                                            route(
                                                'grupos.show',
                                                $grupo
                                            )
                                        }}"
                                        class="principal"
                                    >
                                        {{ $grupo->codigo }}
                                    </a>

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->perfilGrupo
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->modalidadCapacitacion
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->planFormacion
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $grupo
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    <span class="badge badge-blue">

                                        {{
                                            ucfirst(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $grupo->estado
                                                )
                                            )
                                        }}

                                    </span>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="empty-state">
                No hay grupos registrados.
            </div>

        @endif

    </div>

</div>

@endsection