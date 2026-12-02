@extends('layouts.app')

@section('title', 'PISApp - Personal')

@section('page-title', 'Personal')


@push('styles')

.personal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 25px;
}

.personal-header h2 {
    font-size: 27px;
    margin-bottom: 6px;
}

.personal-header p {
    color: var(--muted);
}

.personal-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
}


/*
|--------------------------------------------------------------------------
| Filtros de personal
|--------------------------------------------------------------------------
*/

.personal-filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.filter-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 42px;

    padding: 10px 17px;

    border-radius: 8px;
    border: 1px solid #d1d5db;

    background: white;
    color: #374151;

    text-decoration: none;

    font-size: 14px;
    font-weight: 600;

    transition:
        background 0.2s ease,
        color 0.2s ease,
        border-color 0.2s ease;
}

.filter-button:hover {
    background: #f3f4f6;
}

.filter-button.active {
    background: var(--sidebar-bg);
    border-color: var(--sidebar-bg);
    color: white;
}


/*
|--------------------------------------------------------------------------
| Buscador
|--------------------------------------------------------------------------
*/

.search-card {
    background: white;

    border: 1px solid var(--border);
    border-radius: 12px;

    padding: 18px;
    margin-bottom: 22px;
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-form input[type="text"] {
    flex: 1;
    min-width: 0;

    padding: 11px 13px;

    border: 1px solid #d1d5db;
    border-radius: 7px;

    font-size: 14px;

    color: var(--text);
    background: white;
}

.search-form input[type="text"]:focus {
    outline: none;

    border-color: #475569;

    box-shadow:
        0 0 0 2px rgba(71, 85, 105, 0.12);
}

.search-form button {
    border: none;

    background: var(--sidebar-bg);
    color: white;

    padding: 11px 22px;

    border-radius: 7px;

    cursor: pointer;

    font-size: 14px;
}

.search-form button:hover {
    background: var(--sidebar-active);
}


/*
|--------------------------------------------------------------------------
| Tabla
|--------------------------------------------------------------------------
*/

.personal-table-card {
    background: white;

    border: 1px solid var(--border);
    border-radius: 12px;

    overflow: hidden;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.personal-table {
    width: 100%;
    min-width: 1220px;

    border-collapse: collapse;
}

.personal-table th {
    text-align: left;

    background: #f9fafb;
    color: #4b5563;

    font-size: 13px;

    padding: 15px;

    border-bottom: 1px solid var(--border);
}

.personal-table td {
    padding: 15px;

    border-bottom: 1px solid #eef0f3;

    font-size: 14px;

    vertical-align: top;
}

.personal-table tbody tr:last-child td {
    border-bottom: none;
}

.personal-table tbody tr:hover {
    background: #fafbfc;
}

.person-name {
    font-weight: 700;
    color: #111827;
}

.person-secondary {
    color: var(--muted);

    font-size: 12px;

    margin-top: 4px;
}


/*
|--------------------------------------------------------------------------
| ID personal
|--------------------------------------------------------------------------
*/

.id-badge {
    display: inline-block;

    min-width: 60px;

    padding: 5px 9px;

    border-radius: 7px;

    background: #f3f4f6;
    color: #374151;

    font-size: 12px;
    font-weight: 700;

    text-align: center;
}


/*
|--------------------------------------------------------------------------
| Badges
|--------------------------------------------------------------------------
*/

.badge {
    display: inline-block;

    padding: 5px 9px;

    border-radius: 20px;

    font-size: 12px;

    background: #e8eef7;
    color: #263754;
}

.status-active {
    background: var(--success-bg);
    color: var(--success-text);
}

.status-inactive {
    background: var(--danger-bg);
    color: var(--danger-text);
}


/*
|--------------------------------------------------------------------------
| Acciones
|--------------------------------------------------------------------------
*/

.actions-cell {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.action-button {
    display: inline-block;

    background: var(--sidebar-bg);
    color: white;

    text-decoration: none;

    padding: 8px 12px;

    border-radius: 7px;

    font-size: 12px;

    white-space: nowrap;
}

.action-button:hover {
    background: var(--sidebar-active);
}

.action-button-secondary {
    display: inline-block;

    background: white;
    color: #374151;

    border: 1px solid #d1d5db;

    text-decoration: none;

    padding: 8px 12px;

    border-radius: 7px;

    font-size: 12px;

    white-space: nowrap;
}

.action-button-secondary:hover {
    background: #f3f4f6;
}


/*
|--------------------------------------------------------------------------
| Estado vacío
|--------------------------------------------------------------------------
*/

.empty-state {
    text-align: center;

    padding: 50px 25px;

    color: var(--muted);
}


/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;

    gap: 15px;

    padding: 16px 18px;

    border-top: 1px solid var(--border);

    background: #fafbfc;
}

.pagination-info {
    color: var(--muted);
    font-size: 13px;
}

.pagination-buttons {
    display: flex;
    gap: 8px;
}

.page-button {
    display: inline-block;

    padding: 8px 12px;

    border-radius: 7px;
    border: 1px solid #d1d5db;

    background: white;
    color: #374151;

    text-decoration: none;

    font-size: 13px;
}

.page-button:hover {
    background: #f3f4f6;
}

.page-button.disabled {
    color: #9ca3af;

    cursor: default;

    background: #f9fafb;
}


/*
|--------------------------------------------------------------------------
| Responsive
|--------------------------------------------------------------------------
*/

@media (max-width: 900px) {

    .personal-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .personal-header-actions {
        width: 100%;
        justify-content: flex-start;
    }

    .personal-header-actions .btn {
        flex: 1;
        text-align: center;
    }

    .personal-filters {
        width: 100%;
    }

    .filter-button {
        flex: 1;
        min-width: 150px;
    }

    .search-form {
        flex-direction: column;
    }

    .pagination-wrapper {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 600px) {

    .personal-header-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .personal-header-actions .btn {
        width: 100%;
    }
}

@endpush


@section('content')

    {{-- ENCABEZADO --}}

    <div class="personal-header">

        <div>

            <h2>
                Catálogo de personal
            </h2>

            <p>
                Consulta y administración del personal registrado.
            </p>

        </div>


        <div class="personal-header-actions">

            <a
                href="{{ route('importaciones.historica.index') }}"
                class="btn btn-secondary"
            >
                Importar concentrado
            </a>


            <a
                href="{{ route('personas.create') }}"
                class="btn btn-primary"
            >
                + Registrar persona
            </a>

        </div>

    </div>


    {{-- FILTROS DE PERSONAL --}}

    <div class="personal-filters">

        {{-- TODO --}}

        <a
            href="{{
                route(
                    'personas.index',
                    $buscar !== ''
                        ? ['buscar' => $buscar]
                        : []
                )
            }}"
            class="filter-button {{
                $tipo === ''
                    ? 'active'
                    : ''
            }}"
        >
            Todo el personal
        </a>


        {{-- AIFA --}}

        <a
            href="{{
                route(
                    'personas.index',
                    array_filter([
                        'tipo' => 'AIFA',

                        'buscar' =>
                            $buscar !== ''
                                ? $buscar
                                : null,
                    ])
                )
            }}"
            class="filter-button {{
                $tipo === 'AIFA'
                    ? 'active'
                    : ''
            }}"
        >
            Personal AIFA
        </a>


        {{-- GUARDIA NACIONAL --}}

        <a
            href="{{
                route(
                    'personas.index',
                    array_filter([
                        'tipo' => 'GN_AVSEC',

                        'buscar' =>
                            $buscar !== ''
                                ? $buscar
                                : null,
                    ])
                )
            }}"
            class="filter-button {{
                $tipo === 'GN_AVSEC'
                    ? 'active'
                    : ''
            }}"
        >
            Guardia Nacional
        </a>


        {{-- PRESTADOR DE SERVICIOS --}}

        <a
            href="{{
                route(
                    'personas.index',
                    array_filter([
                        'tipo' => 'PRESTADOR',

                        'buscar' =>
                            $buscar !== ''
                                ? $buscar
                                : null,
                    ])
                )
            }}"
            class="filter-button {{
                $tipo === 'PRESTADOR'
                    ? 'active'
                    : ''
            }}"
        >
            Prestador de servicios
        </a>


        {{-- OTRO --}}

        <a
            href="{{
                route(
                    'personas.index',
                    array_filter([
                        'tipo' => 'OTRO',

                        'buscar' =>
                            $buscar !== ''
                                ? $buscar
                                : null,
                    ])
                )
            }}"
            class="filter-button {{
                $tipo === 'OTRO'
                    ? 'active'
                    : ''
            }}"
        >
            Otro
        </a>

    </div>


    {{-- BUSCADOR --}}

    <div class="search-card">

        <form
            method="GET"
            action="{{ route('personas.index') }}"
            class="search-form"
        >

            @if ($tipo !== '')

                <input
                    type="hidden"
                    name="tipo"
                    value="{{ $tipo }}"
                >

            @endif


            <input
                type="text"
                name="buscar"
                value="{{ $buscar }}"
                placeholder="Buscar por ID personal, nombre, CURP, empleado o matrícula..."
            >


            <button type="submit">
                Buscar
            </button>


            @if ($buscar !== '')

                <a
                    href="{{
                        route(
                            'personas.index',

                            $tipo !== ''
                                ? ['tipo' => $tipo]
                                : []
                        )
                    }}"
                    class="btn btn-secondary"
                >
                    Limpiar
                </a>

            @endif

        </form>

    </div>


    {{-- TABLA --}}

    <div class="personal-table-card">

        @if ($personas->count() > 0)

            <div class="table-responsive">

                <table class="personal-table">

                    <thead>

                        <tr>
                            <th>ID personal</th>
                            <th>Persona</th>
                            <th>Tipo</th>
                            <th>Organización</th>
                            <th>Área</th>
                            <th>Perfil</th>
                            <th>Escolaridad</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>


                    <tbody>

                        @foreach ($personas as $persona)

                            <tr>

                                {{-- ID PERSONAL --}}

                                <td>

                                    <span class="id-badge">
                                        {{
                                            str_pad(
                                                (string) $persona->id,
                                                6,
                                                '0',
                                                STR_PAD_LEFT
                                            )
                                        }}
                                    </span>

                                </td>


                                {{-- PERSONA --}}

                                <td>

                                    <div class="person-name">
                                        {{ $persona->nombre_completo }}
                                    </div>


                                    <div class="person-secondary">

                                        @if (
                                            $persona
                                                ->tipoPersonal
                                                ?->codigo
                                            === 'GN_AVSEC'
                                            && $persona->matricula_gn
                                        )

                                            Matrícula GN:
                                            {{ $persona->matricula_gn }}


                                        @elseif (
                                            $persona
                                                ->tipoPersonal
                                                ?->codigo
                                            === 'AIFA'
                                            && $persona->numero_empleado
                                        )

                                            No. empleado:
                                            {{ $persona->numero_empleado }}


                                        @elseif ($persona->curp)

                                            CURP:
                                            {{ $persona->curp }}


                                        @elseif ($persona->numero_empleado)

                                            No. empleado:
                                            {{ $persona->numero_empleado }}


                                        @elseif ($persona->matricula_gn)

                                            Matrícula GN:
                                            {{ $persona->matricula_gn }}


                                        @else

                                            Sin identificador adicional

                                        @endif

                                    </div>

                                </td>


                                {{-- TIPO --}}

                                <td>

                                    {{
                                        $persona
                                            ->tipoPersonal
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                {{-- ORGANIZACIÓN --}}

                                <td>

                                    {{
                                        $persona
                                            ->adscripcionActual
                                            ?->organizacion
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                {{-- ÁREA --}}

                                <td>

                                    {{
                                        $persona
                                            ->adscripcionActual
                                            ?->area
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                {{-- PERFIL --}}

                                <td>

                                    @if (
                                        $persona
                                            ->adscripcionActual
                                            ?->perfil
                                    )

                                        <span class="badge">

                                            {{
                                                $persona
                                                    ->adscripcionActual
                                                    ->perfil
                                                    ->nombre
                                            }}

                                        </span>

                                    @else

                                        —

                                    @endif

                                </td>


                                {{-- ESCOLARIDAD --}}

                                <td>

                                    {{
                                        $persona
                                            ->escolaridad
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                {{-- ESTADO --}}

                                <td>

                                    @if ($persona->activo)

                                        <span
                                            class="badge status-active"
                                        >
                                            Activo
                                        </span>

                                    @else

                                        <span
                                            class="badge status-inactive"
                                        >
                                            Inactivo
                                        </span>

                                    @endif

                                </td>


                                {{-- ACCIONES --}}

                                <td>

                                    <div class="actions-cell">

                                        <a
                                            href="{{
                                                route(
                                                    'personas.show',
                                                    $persona
                                                )
                                            }}"
                                            class="action-button"
                                        >
                                            Ver expediente
                                        </a>


                                        <a
                                            href="{{
                                                route(
                                                    'personas.edit',
                                                    $persona
                                                )
                                            }}"
                                            class="action-button-secondary"
                                        >
                                            Editar
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            {{-- PAGINACIÓN --}}

            @if ($personas->hasPages())

                <div class="pagination-wrapper">

                    <div class="pagination-info">

                        Página
                        {{ $personas->currentPage() }}
                        de
                        {{ $personas->lastPage() }}

                    </div>


                    <div class="pagination-buttons">

                        @if ($personas->onFirstPage())

                            <span
                                class="page-button disabled"
                            >
                                Anterior
                            </span>

                        @else

                            <a
                                href="{{
                                    $personas
                                        ->previousPageUrl()
                                }}"
                                class="page-button"
                            >
                                Anterior
                            </a>

                        @endif


                        @if ($personas->hasMorePages())

                            <a
                                href="{{
                                    $personas
                                        ->nextPageUrl()
                                }}"
                                class="page-button"
                            >
                                Siguiente
                            </a>

                        @else

                            <span
                                class="page-button disabled"
                            >
                                Siguiente
                            </span>

                        @endif

                    </div>

                </div>

            @endif


        @else

            {{-- SIN RESULTADOS --}}

            <div class="empty-state">

                @if ($buscar !== '')

                    No se encontraron personas que coincidan con
                    "<strong>{{ $buscar }}</strong>".


                @elseif ($tipo === 'AIFA')

                    No hay personal AIFA registrado todavía.


                @elseif ($tipo === 'GN_AVSEC')

                    No hay personal de Guardia Nacional
                    registrado todavía.


                @elseif ($tipo === 'PRESTADOR')

                    No hay prestadores de servicios
                    registrados todavía.


                @elseif ($tipo === 'OTRO')

                    No hay personal del tipo Otro
                    registrado todavía.


                @else

                    No hay personal registrado todavía.

                @endif

            </div>

        @endif

    </div>

@endsection