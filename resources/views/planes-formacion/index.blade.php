@extends('layouts.app')

@section('title', 'PISApp - Planes de formación')

@section('page-title', 'Planes de formación')


@push('styles')

.planes-page .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.planes-page .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
    font-size: 24px;
}

.planes-page .page-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.planes-page .filter-card {
    padding: 20px;
    margin-bottom: 22px;
}

.planes-page .filters {
    display: grid;
    grid-template-columns:
        minmax(250px, 1fr)
        220px
        auto;
    gap: 14px;
    align-items: end;
}

.planes-page .form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.planes-page .form-group label {
    color: #374151;
    font-size: 13px;
    font-weight: 700;
}

.planes-page .form-group input,
.planes-page .form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #ffffff;
    color: #1f2937;
    font-size: 14px;
    box-sizing: border-box;
}

.planes-page .form-group input:focus,
.planes-page .form-group select:focus {
    outline: none;
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.planes-page .filter-actions {
    display: flex;
    gap: 8px;
}

.planes-page .list-card {
    padding: 0;
    overflow: hidden;
}

.planes-page .list-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #e5e7eb;
}

.planes-page .list-title {
    color: #17233c;
    font-size: 17px;
    font-weight: 700;
}

.planes-page .list-count {
    color: #6b7280;
    font-size: 13px;
}

.planes-page .table-responsive {
    overflow-x: auto;
}

.planes-page table {
    width: 100%;
    border-collapse: collapse;
}

.planes-page th {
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

.planes-page td {
    padding: 14px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.planes-page tbody tr:hover {
    background: #fafafa;
}

.planes-page .plan-code {
    color: #17233c;
    font-weight: 700;
    white-space: nowrap;
}

.planes-page .plan-name {
    color: #17233c;
    font-weight: 700;
}

.planes-page .secondary {
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.4;
}

.planes-page .badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.planes-page .badge-green {
    background: #dcfce7;
    color: #166534;
}

.planes-page .badge-gray {
    background: #f3f4f6;
    color: #4b5563;
}

.planes-page .badge-blue {
    background: #e8eef7;
    color: #263754;
}

.planes-page .capacity {
    white-space: nowrap;
}

.planes-page .actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    min-width: 220px;
}

.planes-page .action-link,
.planes-page .action-button {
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

.planes-page .action-link:hover,
.planes-page .action-button:hover {
    background: #f8fafc;
}

.planes-page .action-button.deactivate {
    border-color: #fecaca;
    color: #991b1b;
}

.planes-page .action-button.activate {
    border-color: #bbf7d0;
    color: #166534;
}

.planes-page .empty-state {
    padding: 40px 24px;
    color: #6b7280;
    text-align: center;
}

.planes-page .pagination-wrapper {
    padding: 18px 22px;
    border-top: 1px solid #e5e7eb;
}

@media (max-width: 900px) {
    .planes-page .filters {
        grid-template-columns: 1fr;
    }

    .planes-page .page-header {
        flex-direction: column;
    }

    .planes-page .filter-actions {
        flex-wrap: wrap;
    }
}

@endpush


@section('content')

<div class="planes-page">

    <div class="page-header">

        <div>

            <h2>
                Planes de formación
            </h2>

            <p>
                Administra los planes que determinan qué cursos
                corresponden a cada perfil y modalidad de capacitación.
            </p>

        </div>


        <a
            href="{{ route('planes-formacion.create') }}"
            class="btn btn-primary"
        >
            Nuevo plan
        </a>

    </div>


    <div class="card filter-card">

        <form
            method="GET"
            action="{{ route('planes-formacion.index') }}"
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
                    href="{{ route('planes-formacion.index') }}"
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
                Planes registrados
            </div>


            <div class="list-count">

                Total:

                <strong>
                    {{ $planes->total() }}
                </strong>

            </div>

        </div>


        @if ($planes->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Código</th>
                            <th>Plan</th>
                            <th>Perfil</th>
                            <th>Modalidad</th>
                            <th>Cursos</th>
                            <th>Cupo</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($planes as $plan)

                            <tr>

                                <td>

                                    <span class="plan-code">
                                        {{ $plan->codigo }}
                                    </span>

                                </td>


                                <td>

                                    <div class="plan-name">
                                        {{ $plan->nombre }}
                                    </div>


                                    @if ($plan->version)

                                        <div class="secondary">

                                            Versión:
                                            {{ $plan->version }}

                                        </div>

                                    @endif


                                    @if ($plan->descripcion)

                                        <div class="secondary">

                                            {{ $plan->descripcion }}

                                        </div>

                                    @endif

                                </td>


                                <td>

                                    {{
                                        $plan
                                            ->perfil
                                            ?->nombre
                                        ?? 'Sin perfil'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $plan
                                            ->modalidadCapacitacion
                                            ?->nombre
                                        ?? 'Sin modalidad'
                                    }}

                                </td>


                                <td>

                                    <span class="badge badge-blue">

                                        {{
                                            $plan
                                                ->cursos_del_plan_count
                                        }}

                                        curso(s)

                                    </span>

                                </td>


                                <td>

                                    <div class="capacity">

                                        {{ $plan->cupo_minimo }}
                                        a
                                        {{ $plan->cupo_maximo }}

                                    </div>

                                </td>


                                <td>

                                    @if ($plan->activo)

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
                                                    'planes-formacion.show',
                                                    $plan
                                                )
                                            }}"
                                            class="action-link"
                                        >
                                            Ver
                                        </a>


                                        <a
                                            href="{{
                                                route(
                                                    'planes-formacion.edit',
                                                    $plan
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
                                                    'planes-formacion.estado',
                                                    $plan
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
                                                        $plan->activo
                                                            ? 'deactivate'
                                                            : 'activate'
                                                    }}
                                                "
                                            >

                                                {{
                                                    $plan->activo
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


            @if ($planes->hasPages())

                <div class="pagination-wrapper">

                    {{ $planes->links() }}

                </div>

            @endif

        @else

            <div class="empty-state">

                No se encontraron planes de formación
                con los filtros seleccionados.

            </div>

        @endif

    </div>

</div>

@endsection