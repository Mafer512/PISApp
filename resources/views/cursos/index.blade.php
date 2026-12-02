@extends('layouts.app')

@section('title', 'PISApp - Cursos')

@section('page-title', 'Cursos')


@push('styles')

.cursos-page .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.cursos-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.cursos-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.cursos-page .filter-card {
    padding: 20px;
    margin-bottom: 22px;
}

.cursos-page .filters {
    display: grid;
    grid-template-columns:
        minmax(250px, 1fr)
        220px
        auto;
    gap: 14px;
    align-items: end;
}

.cursos-page .form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.cursos-page .form-group label {
    color: #374151;
    font-size: 13px;
    font-weight: 700;
}

.cursos-page .form-group input,
.cursos-page .form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #ffffff;
    color: #1f2937;
    font-size: 14px;
    box-sizing: border-box;
}

.cursos-page .form-group input:focus,
.cursos-page .form-group select:focus {
    outline: none;
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.cursos-page .filter-actions {
    display: flex;
    gap: 8px;
}

.cursos-page .list-card {
    padding: 0;
    overflow: hidden;
}

.cursos-page .list-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #e5e7eb;
}

.cursos-page .list-title {
    color: #17233c;
    font-size: 17px;
    font-weight: 700;
}

.cursos-page .list-count {
    color: #6b7280;
    font-size: 13px;
}

.cursos-page .table-responsive {
    overflow-x: auto;
}

.cursos-page table {
    width: 100%;
    border-collapse: collapse;
}

.cursos-page th {
    padding: 12px 14px;
    border-bottom: 1px solid #d1d5db;
    background: #f8fafc;
    color: #374151;
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.cursos-page td {
    padding: 14px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.cursos-page tbody tr:hover {
    background: #fafafa;
}

.cursos-page .course-code {
    color: #17233c;
    font-weight: 700;
    white-space: nowrap;
}

.cursos-page .course-name {
    color: #17233c;
    font-weight: 700;
}

.cursos-page .secondary {
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.4;
}

.cursos-page .badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.cursos-page .badge-green {
    background: #dcfce7;
    color: #166534;
}

.cursos-page .badge-gray {
    background: #f3f4f6;
    color: #4b5563;
}

.cursos-page .badge-blue {
    background: #e8eef7;
    color: #263754;
}

.cursos-page .actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    min-width: 220px;
}

.cursos-page .action-link,
.cursos-page .action-button {
    display: inline-block;
    padding: 7px 9px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #334155;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
    cursor: pointer;
}

.cursos-page .action-link:hover,
.cursos-page .action-button:hover {
    background: #f8fafc;
}

.cursos-page .action-button.deactivate {
    border-color: #fecaca;
    color: #991b1b;
}

.cursos-page .action-button.activate {
    border-color: #bbf7d0;
    color: #166534;
}

.cursos-page .empty-state {
    padding: 40px 24px;
    color: #6b7280;
    text-align: center;
}

.cursos-page .pagination-wrapper {
    padding: 18px 22px;
    border-top: 1px solid #e5e7eb;
}

@media (max-width: 900px) {
    .cursos-page .filters {
        grid-template-columns: 1fr;
    }

    .cursos-page .page-header {
        flex-direction: column;
    }

    .cursos-page .filter-actions {
        flex-wrap: wrap;
    }
}

@endpush


@section('content')

<div class="cursos-page">

    <div class="page-header">

        <div>

            <h2>
                Catálogo de cursos
            </h2>

            <p>
                Administra los cursos disponibles para los planes
                de formación y grupos de capacitación.
            </p>

        </div>


        <a
            href="{{ route('cursos.create') }}"
            class="btn btn-primary"
        >
            Nuevo curso
        </a>

    </div>


    <div class="card filter-card">

        <form
            method="GET"
            action="{{ route('cursos.index') }}"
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
                    placeholder="Código, nombre o descripción..."
                    autocomplete="off"
                >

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
                        value="todos"
                        @selected($estado === 'todos')
                    >
                        Todos
                    </option>

                    <option
                        value="activos"
                        @selected($estado === 'activos')
                    >
                        Activos
                    </option>

                    <option
                        value="inactivos"
                        @selected($estado === 'inactivos')
                    >
                        Inactivos
                    </option>

                </select>

            </div>


            <div class="filter-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Buscar
                </button>


                <a
                    href="{{ route('cursos.index') }}"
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
                Cursos registrados
            </div>

            <div class="list-count">

                Total:
                <strong>
                    {{ $cursos->total() }}
                </strong>

            </div>

        </div>


        @if ($cursos->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Código</th>
                            <th>Curso</th>
                            <th>Tipo</th>
                            <th>Duración</th>
                            <th>Vigencia</th>
                            <th>Calificación mínima</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($cursos as $curso)

                            <tr>

                                <td>

                                    <span class="course-code">
                                        {{ $curso->codigo }}
                                    </span>

                                </td>


                                <td>

                                    <div class="course-name">
                                        {{ $curso->nombre }}
                                    </div>

                                    @if ($curso->version_programa)

                                        <div class="secondary">

                                            Versión:
                                            {{ $curso->version_programa }}

                                        </div>

                                    @endif

                                    @if ($curso->tipo_contenido)

                                        <div class="secondary">

                                            Contenido:
                                            {{ $curso->tipo_contenido }}

                                        </div>

                                    @endif

                                </td>


                                <td>

                                    {{
                                        $curso
                                            ->tipoCurso
                                            ?->nombre
                                        ?? 'Sin tipo'
                                    }}

                                </td>


                                <td>

                                    @if (
                                        $curso->duracion_horas
                                        || $curso->duracion_dias
                                    )

                                        @if ($curso->duracion_horas)

                                            {{
                                                number_format(
                                                    (float) $curso
                                                        ->duracion_horas,
                                                    2
                                                )
                                            }}
                                            h

                                        @endif


                                        @if (
                                            $curso->duracion_horas
                                            && $curso->duracion_dias
                                        )

                                            <br>

                                        @endif


                                        @if ($curso->duracion_dias)

                                            {{ $curso->duracion_dias }}
                                            día(s)

                                        @endif

                                    @else

                                        —

                                    @endif

                                </td>


                                <td>

                                    @if ($curso->vigencia_meses !== null)

                                        {{ $curso->vigencia_meses }}
                                        mes(es)

                                    @else

                                        Sin vigencia definida

                                    @endif

                                </td>


                                <td>

                                    {{
                                        number_format(
                                            (float) $curso
                                                ->calificacion_minima,
                                            2
                                        )
                                    }}

                                </td>


                                <td>

                                    @if ($curso->activo)

                                        <span class="badge badge-green">
                                            Activo
                                        </span>

                                    @else

                                        <span class="badge badge-gray">
                                            Inactivo
                                        </span>

                                    @endif

                                </td>


                                <td>

                                    <div class="actions">

                                        <a
                                            href="{{
                                                route(
                                                    'cursos.show',
                                                    $curso
                                                )
                                            }}"
                                            class="action-link"
                                        >
                                            Ver
                                        </a>


                                        <a
                                            href="{{
                                                route(
                                                    'cursos.edit',
                                                    $curso
                                                )
                                            }}"
                                            class="action-link"
                                        >
                                            Editar
                                        </a>


                                        <form
                                            method="POST"
                                            action="{{
                                                route(
                                                    'cursos.estado',
                                                    $curso
                                                )
                                            }}"
                                        >

                                            @csrf
                                            @method('PATCH')


                                            <button
                                                type="submit"
                                                class="
                                                    action-button
                                                    {{
                                                        $curso->activo
                                                            ? 'deactivate'
                                                            : 'activate'
                                                    }}
                                                "
                                            >

                                                {{
                                                    $curso->activo
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }}

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            @if ($cursos->hasPages())

                <div class="pagination-wrapper">

                    {{ $cursos->links() }}

                </div>

            @endif

        @else

            <div class="empty-state">

                No se encontraron cursos con los filtros
                seleccionados.

            </div>

        @endif

    </div>

</div>

@endsection