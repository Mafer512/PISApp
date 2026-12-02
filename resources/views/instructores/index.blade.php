@extends('layouts.app')

@section('title', 'PISApp - Instructores')

@section('page-title', 'Instructores')


@push('styles')

    .instructor-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 24px;
    }

    .instructor-header h2 {
        margin: 0 0 6px 0;
        font-size: 26px;
    }

    .instructor-header p {
        margin: 0;
        color: #6b7280;
    }

    .search-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 18px;
        margin-bottom: 22px;
    }

    .search-form {
        display: flex;
        gap: 10px;
    }

    .search-form input {
        flex: 1;
        padding: 11px 13px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        font-size: 14px;
    }

    .table-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        overflow: hidden;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .instructor-table {
        width: 100%;
        min-width: 1000px;
        border-collapse: collapse;
    }

    .instructor-table th {
        background: #f9fafb;
        color: #4b5563;
        text-align: left;
        padding: 15px;
        font-size: 13px;
        font-weight: 700;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }

    .instructor-table td {
        padding: 15px;
        border-bottom: 1px solid #eef0f3;
        font-size: 14px;
        vertical-align: middle;
    }

    .instructor-table tbody tr:last-child td {
        border-bottom: none;
    }

    .instructor-table tbody tr:hover {
        background: #fafafa;
    }

    .instructor-name a {
        font-weight: 700;
        color: #111827;
        text-decoration: none;
    }

    .instructor-name a:hover {
        text-decoration: underline;
    }

    .secondary-text {
        color: #6b7280;
        font-size: 12px;
        margin-top: 4px;
    }

    .course-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 28px;
        padding: 0 9px;
        background: #eef2f7;
        color: #374151;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }

    .status {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-vigente {
        background: #dcfce7;
        color: #166534;
    }

    .status-proximo {
        background: #fef3c7;
        color: #92400e;
    }

    .status-vencido {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-neutral {
        background: #e5e7eb;
        color: #374151;
    }

    .empty-state {
        padding: 50px 20px;
        text-align: center;
        color: #6b7280;
    }

    .empty-state strong {
        display: block;
        color: #374151;
        font-size: 17px;
        margin-bottom: 7px;
    }

    .pagination-wrapper {
        margin-top: 20px;
    }

    @media (max-width: 900px) {
        .instructor-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .search-form {
            flex-direction: column;
        }
    }

@endpush


@section('content')

<div class="instructor-header">

    <div>
        <h2>
            Catálogo de instructores
        </h2>

        <p>
            Control de instructores, certificaciones,
            vigencias y cursos autorizados.
        </p>
    </div>

    <a
        href="{{ route('instructores.create') }}"
        class="btn btn-primary"
    >
        + Registrar instructor
    </a>

</div>


<div class="search-card">

    <form
        method="GET"
        action="{{ route('instructores.index') }}"
        class="search-form"
    >

        <input
            type="text"
            name="buscar"
            value="{{ $buscar }}"
            placeholder="Buscar instructor, CURP, matrícula o certificación..."
            autocomplete="off"
        >

        <button
            type="submit"
            class="btn btn-primary"
        >
            Buscar
        </button>

        @if ($buscar !== '')

            <a
                href="{{ route('instructores.index') }}"
                class="btn btn-secondary"
            >
                Limpiar
            </a>

        @endif

    </form>

</div>


<div class="table-card">

    @if ($instructores->count() > 0)

        <div class="table-responsive">

            <table class="instructor-table">

                <thead>

                    <tr>
                        <th>Instructor</th>
                        <th>Origen</th>
                        <th>Certificación actual</th>
                        <th>Vencimiento</th>
                        <th>Cursos autorizados</th>
                        <th>Estado certificación</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($instructores as $instructor)

                        @php
                            $certificacion =
                                $instructor->certificacionActual;

                            $estado =
                                $certificacion
                                    ? $certificacion->estadoVigencia()
                                    : 'Sin certificación';

                            $claseEstado = match ($estado) {
                                'Vigente' =>
                                    'status-vigente',

                                'Próxima a vencer' =>
                                    'status-proximo',

                                'Vencida',
                                'Inactiva' =>
                                    'status-vencido',

                                default =>
                                    'status-neutral',
                            };

                            $cantidadCursos =
                                $instructor
                                    ->autorizacionesCurso
                                    ->where(
                                        'activo',
                                        true
                                    )
                                    ->count();
                        @endphp

                        <tr>

                            <td>

                                <div class="instructor-name">

                                    <a
                                        href="{{ route(
                                            'instructores.show',
                                            $instructor
                                        ) }}"
                                    >
                                        {{ $instructor->nombre }}
                                    </a>

                                </div>

                                @if ($instructor->persona)

                                    <div class="secondary-text">

                                        @if (
                                            $instructor
                                                ->persona
                                                ->numero_empleado
                                        )

                                            No. empleado:
                                            {{
                                                $instructor
                                                    ->persona
                                                    ->numero_empleado
                                            }}

                                        @elseif (
                                            $instructor
                                                ->persona
                                                ->matricula_gn
                                        )

                                            Matrícula GN:
                                            {{
                                                $instructor
                                                    ->persona
                                                    ->matricula_gn
                                            }}

                                        @else

                                            Personal registrado

                                        @endif

                                    </div>

                                @else

                                    <div class="secondary-text">
                                        Instructor externo
                                    </div>

                                @endif

                            </td>


                            <td>
                                {{ $instructor->origen }}
                            </td>


                            <td>

                                @if ($certificacion)

                                    {{
                                        $certificacion
                                            ->numero_certificacion
                                        ?? '—'
                                    }}

                                @else

                                    <span class="secondary-text">
                                        Sin certificación
                                    </span>

                                @endif

                            </td>


                            <td>

                                @if ($certificacion)

                                    {{
                                        $certificacion
                                            ->fecha_vencimiento
                                            ->format('d/m/Y')
                                    }}

                                @else

                                    —

                                @endif

                            </td>


                            <td>

                                <span class="course-count">
                                    {{ $cantidadCursos }}
                                </span>

                            </td>


                            <td>

                                <span
                                    class="status {{ $claseEstado }}"
                                >
                                    {{ $estado }}
                                </span>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @else

        <div class="empty-state">

            <strong>

                @if ($buscar !== '')
                    No se encontraron instructores
                @else
                    No hay instructores registrados
                @endif

            </strong>

            @if ($buscar !== '')

                No existen resultados para
                “{{ $buscar }}”.

            @else

                Registra un instructor para comenzar
                a administrar sus certificaciones,
                constancias y cursos autorizados.

            @endif

        </div>

    @endif

</div>


@if ($instructores->hasPages())

    <div class="pagination-wrapper">
        {{ $instructores->links() }}
    </div>

@endif

@endsection