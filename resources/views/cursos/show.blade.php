@extends('layouts.app')

@section('title', 'PISApp - Curso ' . $curso->codigo)

@section('page-title', 'Detalle del curso')


@push('styles')

.curso-detail-page .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.curso-detail-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.curso-detail-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.curso-detail-page .header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.curso-detail-page .detail-card {
    padding: 24px;
    margin-bottom: 22px;
}

.curso-detail-page .card-title {
    padding-bottom: 10px;
    margin-bottom: 20px;
    border-bottom: 1px solid #e5e7eb;
    color: #17233c;
    font-size: 17px;
    font-weight: 700;
}

.curso-detail-page .data-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 22px;
}

.curso-detail-page .data-item {
    min-width: 0;
}

.curso-detail-page .data-label {
    margin-bottom: 5px;
    color: #6b7280;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.curso-detail-page .data-value {
    color: #1f2937;
    font-size: 14px;
    line-height: 1.5;
    word-break: break-word;
}

.curso-detail-page .badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.curso-detail-page .badge-green {
    background: #dcfce7;
    color: #166534;
}

.curso-detail-page .badge-gray {
    background: #f3f4f6;
    color: #4b5563;
}

.curso-detail-page .badge-blue {
    background: #e8eef7;
    color: #263754;
}

.curso-detail-page .text-section {
    margin-top: 22px;
}

.curso-detail-page .text-section:first-child {
    margin-top: 0;
}

.curso-detail-page .text-title {
    margin-bottom: 7px;
    color: #374151;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.curso-detail-page .text-content {
    padding: 14px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f8fafc;
    color: #374151;
    font-size: 14px;
    line-height: 1.6;
    white-space: pre-line;
}

.curso-detail-page .summary-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.curso-detail-page .summary-item {
    padding: 18px;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
    background: #f8fafc;
}

.curso-detail-page .summary-number {
    margin-bottom: 5px;
    color: #17233c;
    font-size: 27px;
    font-weight: 800;
}

.curso-detail-page .summary-label {
    color: #6b7280;
    font-size: 13px;
}

.curso-detail-page .status-form {
    display: inline;
}

.curso-detail-page .status-button {
    padding: 9px 13px;
    border: 1px solid;
    border-radius: 8px;
    background: #ffffff;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.curso-detail-page .status-button.deactivate {
    border-color: #fecaca;
    color: #991b1b;
}

.curso-detail-page .status-button.deactivate:hover {
    background: #fef2f2;
}

.curso-detail-page .status-button.activate {
    border-color: #bbf7d0;
    color: #166534;
}

.curso-detail-page .status-button.activate:hover {
    background: #f0fdf4;
}

@media (max-width: 950px) {
    .curso-detail-page .data-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .curso-detail-page .page-header {
        flex-direction: column;
    }

    .curso-detail-page .data-grid,
    .curso-detail-page .summary-grid {
        grid-template-columns: 1fr;
    }

    .curso-detail-page .header-actions {
        width: 100%;
        flex-direction: column;
    }

    .curso-detail-page .header-actions .btn,
    .curso-detail-page .status-form,
    .curso-detail-page .status-button {
        width: 100%;
        box-sizing: border-box;
        text-align: center;
    }
}

@endpush


@section('content')

<div class="curso-detail-page">

    {{-- ENCABEZADO --}}

    <div class="page-header">

        <div>

            <h2>
                {{ $curso->nombre }}
            </h2>

            <p>
                Código:
                <strong>
                    {{ $curso->codigo }}
                </strong>
            </p>

        </div>


        <div class="header-actions">

            <a
                href="{{ route('cursos.index') }}"
                class="btn btn-secondary"
            >
                Volver a cursos
            </a>


            <a
                href="{{ route('cursos.edit', $curso) }}"
                class="btn btn-primary"
            >
                Editar curso
            </a>


            <form
                method="POST"
                action="{{ route('cursos.estado', $curso) }}"
                class="status-form"
            >

                @csrf
                @method('PATCH')


                <button
                    type="submit"
                    class="
                        status-button
                        {{
                            $curso->activo
                                ? 'deactivate'
                                : 'activate'
                        }}
                    "
                >
                    {{
                        $curso->activo
                            ? 'Desactivar curso'
                            : 'Activar curso'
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
                    {{ $curso->codigo }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Nombre
                </div>

                <div class="data-value">
                    {{ $curso->nombre }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Tipo de curso
                </div>

                <div class="data-value">
                    {{
                        $curso->tipoCurso?->nombre
                        ?? 'Sin tipo'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Estado
                </div>

                <div class="data-value">

                    @if ($curso->activo)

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


            <div class="data-item">

                <div class="data-label">
                    Formato de constancia
                </div>

                <div class="data-value">
                    {{
                        $curso->formatoConstancia?->nombre
                        ?? 'Sin formato asignado'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Escolaridad mínima
                </div>

                <div class="data-value">
                    {{
                        $curso->escolaridadMinima?->nombre
                        ?? 'Sin requisito'
                    }}
                </div>

            </div>

        </div>

    </div>


    {{-- REGLAS ACADÉMICAS --}}

    <div class="card detail-card">

        <div class="card-title">
            Reglas académicas
        </div>


        <div class="data-grid">

            <div class="data-item">

                <div class="data-label">
                    Calificación mínima
                </div>

                <div class="data-value">

                    {{
                        number_format(
                            (float) $curso->calificacion_minima,
                            2
                        )
                    }}

                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Vigencia
                </div>

                <div class="data-value">

                    @if ($curso->vigencia_meses !== null)

                        {{ $curso->vigencia_meses }}
                        mes(es)

                    @else

                        Sin vigencia definida

                    @endif

                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Duración en horas
                </div>

                <div class="data-value">

                    @if ($curso->duracion_horas !== null)

                        {{
                            number_format(
                                (float) $curso->duracion_horas,
                                2
                            )
                        }}
                        hora(s)

                    @else

                        Sin definir

                    @endif

                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Duración en días
                </div>

                <div class="data-value">

                    @if ($curso->duracion_dias !== null)

                        {{ $curso->duracion_dias }}
                        día(s)

                    @else

                        Sin definir

                    @endif

                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Tipo de contenido
                </div>

                <div class="data-value">
                    {{
                        $curso->tipo_contenido
                        ?: 'Sin especificar'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Versión del programa
                </div>

                <div class="data-value">
                    {{
                        $curso->version_programa
                        ?: 'Sin especificar'
                    }}
                </div>

            </div>

        </div>

    </div>


    {{-- USO DEL CURSO --}}

    <div class="card detail-card">

        <div class="card-title">
            Uso del curso
        </div>


        <div class="summary-grid">

            <div class="summary-item">

                <div class="summary-number">
                    {{ $curso->planesFormacion->count() }}
                </div>

                <div class="summary-label">
                    Registro(s) en planes de formación
                </div>

            </div>


            <div class="summary-item">

                <div class="summary-number">
                    {{ $curso->cursosProgramados->count() }}
                </div>

                <div class="summary-label">
                    Grupo(s) / programación(es) del curso
                </div>

            </div>

        </div>

    </div>


    {{-- DESCRIPCIÓN Y OBSERVACIONES --}}

    <div class="card detail-card">

        <div class="card-title">
            Información complementaria
        </div>


        <div class="text-section">

            <div class="text-title">
                Descripción
            </div>

            <div class="text-content">
                {{
                    $curso->descripcion
                    ?: 'Este curso no tiene descripción registrada.'
                }}
            </div>

        </div>


        <div class="text-section">

            <div class="text-title">
                Observaciones
            </div>

            <div class="text-content">
                {{
                    $curso->observaciones
                    ?: 'No hay observaciones registradas.'
                }}
            </div>

        </div>

    </div>

</div>

@endsection