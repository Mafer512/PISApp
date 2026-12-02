@extends('layouts.app')

@section('title', 'PISApp - Vigencias')

@section('page-title', 'Vigencias')

@push('styles')


    .vigencias-page .page-header {
        margin-bottom: 22px;
    }

    .vigencias-page .page-header h2 {
        margin: 0 0 6px 0;
        color: #17233c;
        font-size: 24px;
    }

    .vigencias-page .page-header p {
        margin: 0;
        color: #6b7280;
        font-size: 14px;
    }

    .vigencias-page .summary-grid {
        display: grid;
        grid-template-columns:
            repeat(6, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .vigencias-page .summary-card {
        padding: 18px;
    }

    .vigencias-page .summary-number {
        margin-bottom: 5px;
        color: #17233c;
        font-size: 27px;
        font-weight: 800;
    }

    .vigencias-page .summary-label {
        color: #6b7280;
        font-size: 13px;
    }

    .vigencias-page .filter-card {
        padding: 20px;
        margin-bottom: 22px;
    }

    .vigencias-page .filters {
        display: grid;
        grid-template-columns:
            minmax(250px, 1fr)
            200px
            200px
            auto;
        gap: 14px;
        align-items: end;
    }

    .vigencias-page .form-group {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .vigencias-page .form-group label {
        color: #374151;
        font-size: 13px;
        font-weight: 700;
    }

    .vigencias-page .form-group input,
    .vigencias-page .form-group select {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #ffffff;
        box-sizing: border-box;
    }

    .vigencias-page .filter-actions {
        display: flex;
        gap: 8px;
    }

    .vigencias-page .list-card {
        padding: 0;
        overflow: hidden;
    }

    .vigencias-page .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 20px 22px;
        border-bottom: 1px solid #e5e7eb;
    }

    .vigencias-page .list-title {
        color: #17233c;
        font-size: 17px;
        font-weight: 700;
    }

    .vigencias-page .list-count {
        color: #6b7280;
        font-size: 13px;
    }

    .vigencias-page .table-responsive {
        overflow-x: auto;
    }

    .vigencias-page table {
        width: 100%;
        border-collapse: collapse;
    }

    .vigencias-page th {
        padding: 12px 13px;
        background: #f8fafc;
        border-bottom: 1px solid #d1d5db;
        color: #374151;
        font-size: 12px;
        font-weight: 700;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .vigencias-page td {
        padding: 13px;
        border-bottom: 1px solid #eef0f3;
        color: #374151;
        font-size: 14px;
        vertical-align: top;
    }

    .vigencias-page .principal {
        color: #17233c;
        font-weight: 700;
    }

    .vigencias-page .secondary {
        margin-top: 4px;
        color: #6b7280;
        font-size: 12px;
    }

    .vigencias-page .badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .vigencias-page .badge-green {
        background: #dcfce7;
        color: #166534;
    }

    .vigencias-page .badge-yellow {
        background: #fef3c7;
        color: #92400e;
    }

    .vigencias-page .badge-red {
        background: #fee2e2;
        color: #991b1b;
    }

    .vigencias-page .badge-gray {
        background: #f3f4f6;
        color: #4b5563;
    }

    .vigencias-page .badge-blue {
        background: #e8eef7;
        color: #263754;
    }

    .vigencias-page .days-positive {
        color: #166534;
        font-weight: 700;
    }

    .vigencias-page .days-warning {
        color: #92400e;
        font-weight: 700;
    }

    .vigencias-page .days-negative {
        color: #991b1b;
        font-weight: 700;
    }

    .vigencias-page .action-link {
        display: inline-block;
        padding: 7px 9px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
    }

    .vigencias-page .action-link:hover {
        background: #f8fafc;
    }

    .vigencias-page .empty-state {
        padding: 40px 24px;
        color: #6b7280;
        text-align: center;
    }

    /*
    |--------------------------------------------------------------------------
    | Paginación personalizada
    |--------------------------------------------------------------------------
    |
    | No utilizamos $vigencias->links().
    | Así evitamos los SVG gigantes de la paginación predeterminada.
    |
    */

    .vigencias-page .pagination-wrapper {
        padding: 18px 22px;
        border-top: 1px solid #e5e7eb;
    }

    .vigencias-page .pagination-custom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
    }

    .vigencias-page .pagination-info {
        color: #6b7280;
        font-size: 13px;
        white-space: nowrap;
    }

    .vigencias-page .pagination-buttons {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .vigencias-page .pagination-button {
        display: inline-flex;
        min-width: 36px;
        height: 36px;
        padding: 0 11px;
        align-items: center;
        justify-content: center;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        box-sizing: border-box;
    }

    .vigencias-page .pagination-button:hover {
        background: #f8fafc;
    }

    .vigencias-page .pagination-button.active {
        border-color: #17233c;
        background: #17233c;
        color: #ffffff;
    }

    .vigencias-page .pagination-button.disabled {
        background: #f8fafc;
        color: #9ca3af;
        cursor: default;
    }

    .vigencias-page .pagination-dots {
        display: inline-flex;
        height: 36px;
        padding: 0 4px;
        align-items: center;
        justify-content: center;
        color: #6b7280;
        font-size: 13px;
    }

    .vigencias-page .notice {
        margin-bottom: 22px;
        padding: 13px 15px;
        border-radius: 8px;
        background: #f8fafc;
        color: #64748b;
        font-size: 13px;
    }

    @media (max-width: 1100px) {
        .vigencias-page .summary-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }

        .vigencias-page .filters {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 700px) {
        .vigencias-page .summary-grid,
        .vigencias-page .filters {
            grid-template-columns: 1fr;
        }

        .vigencias-page .filter-actions {
            flex-direction: column;
        }

        .vigencias-page .pagination-custom {
            flex-direction: column;
            align-items: stretch;
        }

        .vigencias-page .pagination-info {
            text-align: center;
        }

        .vigencias-page .pagination-buttons {
            justify-content: center;
        }
    }


@endpush


@section('content')

<div class="vigencias-page">

    <div class="page-header">
        <h2>
            Control de vigencias
        </h2>

        <p>
            Consulta vencimientos de capacitación
            y certificaciones de instructores.
        </p>
    </div>


    <div class="notice">
        Una vigencia se considera
        <strong>próxima a vencer</strong>
        cuando faltan
        {{ $diasProximoVencer }}
        días o menos para su vencimiento.

        Los registros que no tienen fecha de vencimiento
        se muestran como
        <strong>sin vencimiento</strong>.
    </div>


    <div class="summary-grid">

        <div class="card summary-card">
            <div class="summary-number">
                {{ $resumen['total'] }}
            </div>

            <div class="summary-label">
                Total
            </div>
        </div>


        <div class="card summary-card">
            <div class="summary-number">
                {{ $resumen['vigentes'] }}
            </div>

            <div class="summary-label">
                Vigentes
            </div>
        </div>


        <div class="card summary-card">
            <div class="summary-number">
                {{ $resumen['proximas'] }}
            </div>

            <div class="summary-label">
                Próximas a vencer
            </div>
        </div>


        <div class="card summary-card">
            <div class="summary-number">
                {{ $resumen['vencidas'] }}
            </div>

            <div class="summary-label">
                Vencidas
            </div>
        </div>


        <div class="card summary-card">
            <div class="summary-number">
                {{ $resumen['sin_vencimiento'] ?? 0 }}
            </div>

            <div class="summary-label">
                Sin vencimiento
            </div>
        </div>


        <div class="card summary-card">
            <div class="summary-number">
                {{ $resumen['inactivas'] }}
            </div>

            <div class="summary-label">
                Inactivas
            </div>
        </div>

    </div>


    <div class="card filter-card">

        <form
            method="GET"
            action="{{ route('vigencias.index') }}"
            class="filters"
        >

            <div class="form-group">

                <label for="buscar">
                    Buscar
                </label>

                <input
                    type="search"
                    id="buscar"
                    name="buscar"
                    value="{{ $buscar }}"
                    placeholder="Persona, curso, grupo, folio..."
                >

            </div>


            <div class="form-group">

                <label for="tipo">
                    Tipo
                </label>

                <select
                    id="tipo"
                    name="tipo"
                >

                    <option
                        value="todos"
                        @selected($tipo === 'todos')
                    >
                        Todos
                    </option>

                    <option
                        value="capacitacion"
                        @selected($tipo === 'capacitacion')
                    >
                        Capacitación
                    </option>

                    <option
                        value="instructor"
                        @selected($tipo === 'instructor')
                    >
                        Instructor
                    </option>

                </select>

            </div>


            <div class="form-group">

                <label for="estado">
                    Estado
                </label>

                <select
                    id="estado"
                    name="estado"
                >

                    <option
                        value="todas"
                        @selected($estado === 'todas')
                    >
                        Todas
                    </option>

                    <option
                        value="vigentes"
                        @selected($estado === 'vigentes')
                    >
                        Vigentes
                    </option>

                    <option
                        value="proximas"
                        @selected($estado === 'proximas')
                    >
                        Próximas a vencer
                    </option>

                    <option
                        value="vencidas"
                        @selected($estado === 'vencidas')
                    >
                        Vencidas
                    </option>

                    <option
                        value="sin_vencimiento"
                        @selected($estado === 'sin_vencimiento')
                    >
                        Sin vencimiento
                    </option>

                    <option
                        value="inactivas"
                        @selected($estado === 'inactivas')
                    >
                        Inactivas
                    </option>

                </select>

            </div>


            <div class="filter-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Filtrar
                </button>

                <a
                    href="{{ route('vigencias.index') }}"
                    class="btn btn-secondary"
                >
                    Limpiar
                </a>

            </div>

        </form>

    </div>


    <div class="card list-card">

        <div class="list-header">

            <div class="list-title">
                Vigencias registradas
            </div>

            <div class="list-count">
                Resultados:

                <strong>
                    {{ $vigencias->total() }}
                </strong>
            </div>

        </div>


        @if ($vigencias->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Tipo</th>
                            <th>Persona / Instructor</th>
                            <th>Curso / Certificación</th>
                            <th>Grupo</th>
                            <th>Emisión / Acreditación</th>
                            <th>Vencimiento</th>
                            <th>Días</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($vigencias as $vigencia)

                            <tr>

                                <td>
                                    <span class="badge badge-blue">
                                        {{ $vigencia['tipo_label'] }}
                                    </span>
                                </td>


                                <td>
                                    <div class="principal">
                                        {{ $vigencia['nombre'] }}
                                    </div>
                                </td>


                                <td>

                                    <div class="principal">
                                        {{ $vigencia['concepto'] }}
                                    </div>


                                    @if ($vigencia['codigo'])

                                        <div class="secondary">
                                            {{ $vigencia['codigo'] }}
                                        </div>

                                    @endif


                                    @if (
                                        $vigencia[
                                            'numero_certificacion'
                                        ]
                                    )

                                        <div class="secondary">
                                            No.:
                                            {{
                                                $vigencia[
                                                    'numero_certificacion'
                                                ]
                                            }}
                                        </div>

                                    @endif


                                    @if ($vigencia['folio'])

                                        <div class="secondary">
                                            Folio:
                                            {{ $vigencia['folio'] }}
                                        </div>

                                    @endif

                                </td>


                                <td>
                                    {{
                                        $vigencia['grupo_codigo']
                                        ?: '—'
                                    }}
                                </td>


                                <td>

                                    @if (
                                        $vigencia[
                                            'fecha_acreditacion'
                                        ]
                                    )

                                        {{
                                            $vigencia[
                                                'fecha_acreditacion'
                                            ]->format('d/m/Y')
                                        }}

                                    @elseif (
                                        $vigencia[
                                            'fecha_emision'
                                        ]
                                    )

                                        {{
                                            $vigencia[
                                                'fecha_emision'
                                            ]->format('d/m/Y')
                                        }}

                                    @else

                                        —

                                    @endif

                                </td>


                                <td>

                                    @if (
                                        $vigencia[
                                            'fecha_vencimiento'
                                        ]
                                    )

                                        {{
                                            $vigencia[
                                                'fecha_vencimiento'
                                            ]->format('d/m/Y')
                                        }}

                                    @else

                                        Sin vencimiento

                                    @endif

                                </td>


                                <td>

                                    @if (
                                        $vigencia['dias_restantes']
                                        === null
                                    )

                                        No aplica

                                    @elseif (
                                        $vigencia['dias_restantes']
                                        < 0
                                    )

                                        @php
                                            $diasVencidos =
                                                abs(
                                                    $vigencia[
                                                        'dias_restantes'
                                                    ]
                                                );
                                        @endphp

                                        <span class="days-negative">
                                            Venció hace
                                            {{ $diasVencidos }}
                                            {{
                                                $diasVencidos === 1
                                                    ? 'día'
                                                    : 'días'
                                            }}
                                        </span>

                                    @elseif (
                                        $vigencia['dias_restantes']
                                        <= $diasProximoVencer
                                    )

                                        <span class="days-warning">
                                            {{
                                                $vigencia[
                                                    'dias_restantes'
                                                ]
                                            }}
                                            {{
                                                $vigencia[
                                                    'dias_restantes'
                                                ] === 1
                                                    ? 'día'
                                                    : 'días'
                                            }}
                                        </span>

                                    @else

                                        <span class="days-positive">
                                            {{
                                                $vigencia[
                                                    'dias_restantes'
                                                ]
                                            }}
                                            {{
                                                $vigencia[
                                                    'dias_restantes'
                                                ] === 1
                                                    ? 'día'
                                                    : 'días'
                                            }}
                                        </span>

                                    @endif

                                </td>


                                <td>

                                    @switch($vigencia['estado'])

                                        @case('Vigente')

                                            <span class="badge badge-green">
                                                Vigente
                                            </span>

                                            @break


                                        @case('Próxima a vencer')

                                            <span class="badge badge-yellow">
                                                Próxima a vencer
                                            </span>

                                            @break


                                        @case('Vencida')

                                            <span class="badge badge-red">
                                                Vencida
                                            </span>

                                            @break


                                        @case('Sin vencimiento')

                                            <span class="badge badge-blue">
                                                Sin vencimiento
                                            </span>

                                            @break


                                        @default

                                            <span class="badge badge-gray">
                                                {{ $vigencia['estado'] }}
                                            </span>

                                    @endswitch

                                </td>


                                <td>

                                    @if (
                                        $vigencia['tipo']
                                        === 'capacitacion'
                                        && $vigencia['persona_id']
                                    )

                                        <a
                                            href="{{
                                                route(
                                                    'personas.show',
                                                    $vigencia[
                                                        'persona_id'
                                                    ]
                                                )
                                            }}"
                                            class="action-link"
                                        >
                                            Expediente
                                        </a>

                                    @elseif (
                                        $vigencia['tipo']
                                        === 'instructor'
                                        && $vigencia['instructor_id']
                                    )

                                        <a
                                            href="{{
                                                route(
                                                    'instructores.show',
                                                    $vigencia[
                                                        'instructor_id'
                                                    ]
                                                )
                                            }}"
                                            class="action-link"
                                        >
                                            Instructor
                                        </a>

                                    @else

                                        —

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            @if ($vigencias->hasPages())

                <div class="pagination-wrapper">

                    <nav
                        class="pagination-custom"
                        aria-label="Paginación de vigencias"
                    >

                        <div class="pagination-info">

                            Página

                            <strong>
                                {{ $vigencias->currentPage() }}
                            </strong>

                            de

                            <strong>
                                {{ $vigencias->lastPage() }}
                            </strong>

                        </div>


                        <div class="pagination-buttons">

                            @if ($vigencias->onFirstPage())

                                <span
                                    class="pagination-button disabled"
                                    aria-disabled="true"
                                >
                                    Anterior
                                </span>

                            @else

                                <a
                                    href="{{
                                        $vigencias->previousPageUrl()
                                    }}"
                                    class="pagination-button"
                                    rel="prev"
                                >
                                    Anterior
                                </a>

                            @endif


                            @php
                                $paginaActual =
                                    $vigencias->currentPage();

                                $ultimaPagina =
                                    $vigencias->lastPage();

                                $desde =
                                    max(
                                        1,
                                        $paginaActual - 2
                                    );

                                $hasta =
                                    min(
                                        $ultimaPagina,
                                        $paginaActual + 2
                                    );
                            @endphp


                            @if ($desde > 1)

                                <a
                                    href="{{ $vigencias->url(1) }}"
                                    class="pagination-button"
                                >
                                    1
                                </a>

                                @if ($desde > 2)

                                    <span class="pagination-dots">
                                        …
                                    </span>

                                @endif

                            @endif


                            @for (
                                $pagina = $desde;
                                $pagina <= $hasta;
                                $pagina++
                            )

                                @if (
                                    $pagina
                                    === $paginaActual
                                )

                                    <span
                                        class="pagination-button active"
                                        aria-current="page"
                                    >
                                        {{ $pagina }}
                                    </span>

                                @else

                                    <a
                                        href="{{
                                            $vigencias->url(
                                                $pagina
                                            )
                                        }}"
                                        class="pagination-button"
                                    >
                                        {{ $pagina }}
                                    </a>

                                @endif

                            @endfor


                            @if (
                                $hasta
                                < $ultimaPagina
                            )

                                @if (
                                    $hasta
                                    < $ultimaPagina - 1
                                )

                                    <span class="pagination-dots">
                                        …
                                    </span>

                                @endif

                                <a
                                    href="{{
                                        $vigencias->url(
                                            $ultimaPagina
                                        )
                                    }}"
                                    class="pagination-button"
                                >
                                    {{ $ultimaPagina }}
                                </a>

                            @endif


                            @if ($vigencias->hasMorePages())

                                <a
                                    href="{{
                                        $vigencias->nextPageUrl()
                                    }}"
                                    class="pagination-button"
                                    rel="next"
                                >
                                    Siguiente
                                </a>

                            @else

                                <span
                                    class="pagination-button disabled"
                                    aria-disabled="true"
                                >
                                    Siguiente
                                </span>

                            @endif

                        </div>

                    </nav>

                </div>

            @endif

        @else

            <div class="empty-state">
                No se encontraron vigencias
                con los filtros seleccionados.
            </div>

        @endif

    </div>

</div>

@endsection