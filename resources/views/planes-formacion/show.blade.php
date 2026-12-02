@extends('layouts.app')

@section('title', 'PISApp - Plan ' . $plan->codigo)

@section('page-title', 'Detalle del plan de formación')


@push('styles')

.plan-detail-page .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.plan-detail-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.plan-detail-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.plan-detail-page .header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.plan-detail-page .detail-card {
    padding: 24px;
    margin-bottom: 22px;
}

.plan-detail-page .card-title {
    padding-bottom: 10px;
    margin-bottom: 20px;
    border-bottom: 1px solid #e5e7eb;
    color: #17233c;
    font-size: 17px;
    font-weight: 700;
}

.plan-detail-page .data-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 22px;
}

.plan-detail-page .data-item {
    min-width: 0;
}

.plan-detail-page .data-label {
    margin-bottom: 5px;
    color: #6b7280;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.plan-detail-page .data-value {
    color: #1f2937;
    font-size: 14px;
    line-height: 1.5;
    word-break: break-word;
}

.plan-detail-page .badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.plan-detail-page .badge-green {
    background: #dcfce7;
    color: #166534;
}

.plan-detail-page .badge-gray {
    background: #f3f4f6;
    color: #4b5563;
}

.plan-detail-page .badge-blue {
    background: #e8eef7;
    color: #263754;
}

.plan-detail-page .badge-yellow {
    background: #fef3c7;
    color: #92400e;
}

.plan-detail-page .description-box {
    margin-top: 22px;
    padding: 14px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f8fafc;
    color: #374151;
    font-size: 14px;
    line-height: 1.6;
}

.plan-detail-page .summary-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.plan-detail-page .summary-item {
    padding: 18px;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
    background: #f8fafc;
}

.plan-detail-page .summary-number {
    margin-bottom: 5px;
    color: #17233c;
    font-size: 27px;
    font-weight: 800;
}

.plan-detail-page .summary-label {
    color: #6b7280;
    font-size: 13px;
}

.plan-detail-page .table-responsive {
    overflow-x: auto;
}

.plan-detail-page table {
    width: 100%;
    border-collapse: collapse;
}

.plan-detail-page th {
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

.plan-detail-page td {
    padding: 13px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.plan-detail-page tbody tr:hover {
    background: #fafafa;
}

.plan-detail-page .course-name {
    color: #17233c;
    font-weight: 700;
}

.plan-detail-page .secondary {
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.4;
}

.plan-detail-page .empty-state {
    padding: 32px;
    border: 1px dashed #d1d5db;
    border-radius: 8px;
    background: #fafafa;
    color: #6b7280;
    text-align: center;
}

.plan-detail-page .status-form {
    display: inline;
}

.plan-detail-page .status-button {
    padding: 9px 13px;
    border: 1px solid;
    border-radius: 8px;
    background: #ffffff;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.plan-detail-page .status-button.deactivate {
    border-color: #fecaca;
    color: #991b1b;
}

.plan-detail-page .status-button.deactivate:hover {
    background: #fef2f2;
}

.plan-detail-page .status-button.activate {
    border-color: #bbf7d0;
    color: #166534;
}

.plan-detail-page .status-button.activate:hover {
    background: #f0fdf4;
}

@media (max-width: 950px) {
    .plan-detail-page .data-grid,
    .plan-detail-page .summary-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .plan-detail-page .page-header {
        flex-direction: column;
    }

    .plan-detail-page .data-grid,
    .plan-detail-page .summary-grid {
        grid-template-columns: 1fr;
    }

    .plan-detail-page .header-actions {
        width: 100%;
        flex-direction: column;
    }

    .plan-detail-page .header-actions .btn,
    .plan-detail-page .status-form,
    .plan-detail-page .status-button {
        width: 100%;
        box-sizing: border-box;
        text-align: center;
    }
}

@endpush


@section('content')

<div class="plan-detail-page">

    {{-- ENCABEZADO --}}

    <div class="page-header">

        <div>

            <h2>
                {{ $plan->nombre }}
            </h2>

            <p>
                Código:
                <strong>
                    {{ $plan->codigo }}
                </strong>
            </p>

        </div>


        <div class="header-actions">

            <a
                href="{{ route('planes-formacion.index') }}"
                class="btn btn-secondary"
            >
                Volver a planes
            </a>


            <a
                href="{{ route('planes-formacion.edit', $plan) }}"
                class="btn btn-primary"
            >
                Editar plan
            </a>


            <form
                method="POST"
                action="{{ route('planes-formacion.estado', $plan) }}"
                class="status-form"
            >

                @csrf
                @method('PATCH')


                <button
                    type="submit"
                    class="
                        status-button
                        {{
                            $plan->activo
                                ? 'deactivate'
                                : 'activate'
                        }}
                    "
                >
                    {{
                        $plan->activo
                            ? 'Desactivar plan'
                            : 'Activar plan'
                    }}
                </button>

            </form>

        </div>

    </div>


    {{-- INFORMACIÓN GENERAL --}}

    <div class="card detail-card">

        <div class="card-title">
            Información general
        </div>


        <div class="data-grid">

            <div class="data-item">

                <div class="data-label">
                    Código
                </div>

                <div class="data-value">
                    {{ $plan->codigo }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Nombre
                </div>

                <div class="data-value">
                    {{ $plan->nombre }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Perfil
                </div>

                <div class="data-value">
                    {{
                        $plan->perfil?->nombre
                        ?? 'Sin perfil'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Modalidad de capacitación
                </div>

                <div class="data-value">
                    {{
                        $plan
                            ->modalidadCapacitacion
                            ?->nombre
                        ?? 'Sin modalidad'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Versión
                </div>

                <div class="data-value">
                    {{
                        $plan->version
                        ?: 'Sin versión'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Estado
                </div>

                <div class="data-value">

                    @if ($plan->activo)

                        <span class="badge badge-green">
                            Activo
                        </span>

                    @else

                        <span class="badge badge-gray">
                            Inactivo
                        </span>

                    @endif

                </div>

            </div>

        </div>


        <div class="description-box">

            {{
                $plan->descripcion
                ?: 'Este plan no tiene descripción registrada.'
            }}

        </div>

    </div>


    {{-- RESUMEN --}}

    <div class="card detail-card">

        <div class="card-title">
            Resumen del plan
        </div>


        <div class="summary-grid">

            <div class="summary-item">

                <div class="summary-number">
                    {{ $plan->cursosDelPlan->count() }}
                </div>

                <div class="summary-label">
                    Cursos en el plan
                </div>

            </div>


            <div class="summary-item">

                <div class="summary-number">
                    {{ $plan->cupo_minimo }}
                </div>

                <div class="summary-label">
                    Cupo mínimo
                </div>

            </div>


            <div class="summary-item">

                <div class="summary-number">
                    {{ $plan->cupo_maximo }}
                </div>

                <div class="summary-label">
                    Cupo máximo
                </div>

            </div>

        </div>

    </div>


    {{-- CURSOS DEL PLAN --}}

    <div class="card detail-card">

        <div class="card-title">
            Secuencia de cursos
        </div>


        @if ($plan->cursosDelPlan->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Orden</th>
                            <th>Curso</th>
                            <th>Tipo</th>
                            <th>Día hábil inicio</th>
                            <th>Días hábiles</th>
                            <th>Horas</th>
                            <th>Obligatorio</th>
                            <th>Observaciones</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($plan->cursosDelPlan as $detalle)

                            <tr>

                                <td>
                                    {{ $detalle->orden }}
                                </td>


                                <td>

                                    <div class="course-name">

                                        {{
                                            $detalle
                                                ->curso
                                                ?->nombre
                                            ?? 'Curso no disponible'
                                        }}

                                    </div>


                                    <div class="secondary">

                                        {{
                                            $detalle
                                                ->curso
                                                ?->codigo
                                            ?? 'Sin código'
                                        }}

                                    </div>

                                </td>


                                <td>

                                    {{
                                        $detalle
                                            ->curso
                                            ?->tipoCurso
                                            ?->nombre
                                        ?? 'Sin tipo'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $detalle->dia_habil_inicio
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    @if (
                                        $detalle
                                            ->duracion_dias_habiles
                                        !== null
                                    )

                                        {{
                                            number_format(
                                                (float) $detalle
                                                    ->duracion_dias_habiles,
                                                2
                                            )
                                        }}

                                    @else

                                        —

                                    @endif

                                </td>


                                <td>

                                    @if (
                                        $detalle->duracion_horas
                                        !== null
                                    )

                                        {{
                                            number_format(
                                                (float) $detalle
                                                    ->duracion_horas,
                                                2
                                            )
                                        }}

                                    @else

                                        —

                                    @endif

                                </td>


                                <td>

                                    @if ($detalle->obligatorio)

                                        <span class="badge badge-blue">
                                            Sí
                                        </span>

                                    @else

                                        <span class="badge badge-yellow">
                                            No
                                        </span>

                                    @endif

                                </td>


                                <td>

                                    {{
                                        $detalle->observaciones
                                        ?: '—'
                                    }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="empty-state">

                Este plan todavía no tiene cursos configurados.

            </div>

        @endif

    </div>

</div>

@endsection