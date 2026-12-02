@extends('layouts.app')

@section('title', 'PISApp - Expediente del instructor')

@section('page-title', 'Expediente del instructor')

@push('styles')

    .page-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        margin-bottom: 24px;
    }

    .page-heading h2 {
        margin: 0 0 6px 0;
        font-size: 26px;
    }

    .page-heading p {
        margin: 0;
        color: #6b7280;
    }

    .actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 24px;
        margin-bottom: 22px;
    }

    .card-title {
        font-size: 17px;
        font-weight: 700;
        color: #17233c;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e5e7eb;
    }

    .data-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
    }

    .data-item {
        min-width: 0;
    }

    .data-label {
        font-size: 12px;
        font-weight: 700;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: .03em;
        margin-bottom: 5px;
    }

    .data-value {
        color: #111827;
        font-size: 14px;
        word-break: break-word;
    }

    .badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }

    .badge-green {
        background: #dcfce7;
        color: #166534;
    }

    .badge-yellow {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-red {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-gray {
        background: #f3f4f6;
        color: #4b5563;
    }

    .empty-state {
        padding: 28px;
        border: 1px dashed #d1d5db;
        border-radius: 10px;
        text-align: center;
        color: #6b7280;
        background: #fafafa;
    }

    .empty-state strong {
        display: block;
        color: #374151;
        margin-bottom: 6px;
    }

    .notice {
        margin-top: 15px;
        padding: 12px 14px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        color: #1e40af;
        font-size: 13px;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        text-align: left;
        padding: 12px;
        border-bottom: 1px solid #d1d5db;
        color: #374151;
        font-size: 12px;
        text-transform: uppercase;
    }

    td {
        padding: 13px 12px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 14px;
        vertical-align: middle;
    }

    tbody tr:last-child td {
        border-bottom: none;
    }

    .btn-document {
        display: inline-block;
        padding: 8px 12px;
        background: #17233c;
        color: #ffffff;
        text-decoration: none;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-document:hover {
        opacity: .9;
    }

    .certification-box {
        padding: 20px;
        border: 1px solid #dbe4f0;
        border-radius: 10px;
        background: #f8fafc;
    }

    .certification-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 18px;
    }

    .certification-number {
        font-size: 18px;
        font-weight: 700;
        color: #17233c;
    }

    @media (max-width: 900px) {
        .page-heading {
            flex-direction: column;
        }

        .data-grid {
            grid-template-columns: 1fr;
        }

        .certification-header {
            flex-direction: column;
        }
    }

@endpush


@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | Certificación actual
    |--------------------------------------------------------------------------
    */

    $certificacion = $instructor->certificacionActual;

    $estadoCertificacion = $certificacion
        ? $certificacion->estadoVigencia()
        : null;

    $claseCertificacion = match ($estadoCertificacion) {
        'Vigente' => 'badge-green',
        'Próxima a vencer' => 'badge-yellow',
        'Vencida' => 'badge-red',
        'Inactiva' => 'badge-gray',
        default => 'badge-gray',
    };
@endphp


{{-- ENCABEZADO --}}
<div class="page-heading">

    <div>

        <h2>
            {{ $instructor->nombre }}
        </h2>

        <p>
            Consulta la información, certificación y cursos
            autorizados del instructor.
        </p>

    </div>


    <div class="actions">

        <a
            href="{{ route('instructores.edit', $instructor) }}"
            class="btn btn-primary"
        >
            Editar instructor
        </a>

        <a
            href="{{ route('instructores.index') }}"
            class="btn btn-secondary"
        >
            Volver a instructores
        </a>

    </div>

</div>


{{-- DATOS DEL INSTRUCTOR --}}
<div class="card">

    <div class="card-title">
        Datos del instructor
    </div>


    <div class="data-grid">

        <div class="data-item">

            <div class="data-label">
                Nombre
            </div>

            <div class="data-value">
                {{ $instructor->nombre }}
            </div>

        </div>


        <div class="data-item">

            <div class="data-label">
                Origen
            </div>

            <div class="data-value">
                {{ $instructor->origen }}
            </div>

        </div>


        <div class="data-item">

            <div class="data-label">
                Estado
            </div>

            <div class="data-value">

                @if ($instructor->activo)

                    <span class="badge badge-green">
                        Activo
                    </span>

                @else

                    <span class="badge badge-red">
                        Inactivo
                    </span>

                @endif

            </div>

        </div>


        {{-- INFORMACIÓN DE PERSONAL INTERNO --}}
        @if ($instructor->persona)

            <div class="data-item">

                <div class="data-label">
                    Tipo de personal
                </div>

                <div class="data-value">
                    {{
                        $instructor->persona
                            ->tipoPersonal
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    CURP
                </div>

                <div class="data-value">
                    {{
                        $instructor->persona->curp
                        ?? 'No registrado'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Escolaridad
                </div>

                <div class="data-value">
                    {{
                        $instructor->persona
                            ->escolaridad
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Organización
                </div>

                <div class="data-value">
                    {{
                        $instructor->persona
                            ->adscripcionActual
                            ?->organizacion
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Área
                </div>

                <div class="data-value">
                    {{
                        $instructor->persona
                            ->adscripcionActual
                            ?->area
                            ?->nombre
                        ?? 'No aplica'
                    }}
                </div>

            </div>


            <div class="data-item">

                <div class="data-label">
                    Perfil
                </div>

                <div class="data-value">
                    {{
                        $instructor->persona
                            ->adscripcionActual
                            ?->perfil
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>

        @endif

    </div>

</div>


{{-- CERTIFICACIÓN ACTUAL --}}
<div class="card">

    <div class="card-title">
        Certificación actual
    </div>


    @if ($certificacion)

        <div class="certification-box">

            <div class="certification-header">

                <div>

                    <div class="data-label">
                        Número de certificación
                    </div>

                    <div class="certification-number">
                        {{
                            $certificacion->numero_certificacion
                            ?? 'Sin número registrado'
                        }}
                    </div>

                </div>


                <span
                    class="badge {{ $claseCertificacion }}"
                >
                    {{ $estadoCertificacion }}
                </span>

            </div>


            <div class="data-grid">

                <div class="data-item">

                    <div class="data-label">
                        Fecha de emisión
                    </div>

                    <div class="data-value">
                        {{
                            $certificacion->fecha_emision
                                ?->format('d/m/Y')
                            ?? 'No registrada'
                        }}
                    </div>

                </div>


                <div class="data-item">

                    <div class="data-label">
                        Fecha de vencimiento
                    </div>

                    <div class="data-value">
                        {{
                            $certificacion->fecha_vencimiento
                                ?->format('d/m/Y')
                            ?? 'No registrada'
                        }}
                    </div>

                </div>


                <div class="data-item">

                    <div class="data-label">
                        Constancia
                    </div>

                    <div class="data-value">

                        @if ($certificacion->tieneConstancia())

                            <a
                                href="{{
                                    route(
                                        'instructores.certificaciones.constancia',
                                        $certificacion
                                    )
                                }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn-document"
                            >
                                Ver constancia
                            </a>

                        @else

                            Sin archivo registrado

                        @endif

                    </div>

                </div>

            </div>


            @if ($certificacion->observaciones)

                <div
                    class="data-item"
                    style="margin-top: 20px;"
                >

                    <div class="data-label">
                        Observaciones
                    </div>

                    <div class="data-value">
                        {{ $certificacion->observaciones }}
                    </div>

                </div>

            @endif

        </div>

    @else

        <div class="empty-state">

            <strong>
                Sin certificación registrada
            </strong>

            No existe actualmente una certificación
            asociada a este instructor.

            <div class="notice">
                Cuando se incorporen las certificaciones institucionales,
                PISApp mostrará automáticamente aquí la información
                correspondiente.
            </div>

        </div>

    @endif

</div>


{{-- HISTORIAL DE CERTIFICACIONES --}}
<div class="card">

    <div class="card-title">
        Historial de certificaciones
    </div>


    @if ($instructor->certificaciones->isEmpty())

        <div class="empty-state">
            No existen certificaciones históricas registradas.
        </div>

    @else

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Certificación</th>
                        <th>Emisión</th>
                        <th>Vencimiento</th>
                        <th>Estado</th>
                        <th>Documento</th>
                    </tr>

                </thead>


                <tbody>

                    @foreach ($instructor->certificaciones as $item)

                        @php
                            $estado = $item->estadoVigencia();

                            $clase = match ($estado) {
                                'Vigente' => 'badge-green',
                                'Próxima a vencer' => 'badge-yellow',
                                'Vencida' => 'badge-red',
                                'Inactiva' => 'badge-gray',
                                default => 'badge-gray',
                            };
                        @endphp


                        <tr>

                            <td>
                                {{
                                    $item->numero_certificacion
                                    ?? 'Sin número'
                                }}
                            </td>


                            <td>
                                {{
                                    $item->fecha_emision
                                        ?->format('d/m/Y')
                                    ?? '—'
                                }}
                            </td>


                            <td>
                                {{
                                    $item->fecha_vencimiento
                                        ?->format('d/m/Y')
                                    ?? '—'
                                }}
                            </td>


                            <td>

                                <span
                                    class="badge {{ $clase }}"
                                >
                                    {{ $estado }}
                                </span>

                            </td>


                            <td>

                                @if ($item->tieneConstancia())

                                    <a
                                        href="{{
                                            route(
                                                'instructores.certificaciones.constancia',
                                                $item
                                            )
                                        }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn-document"
                                    >
                                        Ver constancia
                                    </a>

                                @else

                                    Sin archivo

                                @endif

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>


{{-- CURSOS AUTORIZADOS --}}
<div class="card">

    <div class="card-title">
        Cursos autorizados
    </div>


    @if ($instructor->autorizacionesCurso->isEmpty())

        <div class="empty-state">
            Este instructor todavía no tiene cursos autorizados.
        </div>

    @else

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Curso</th>
                        <th>Autorización</th>
                        <th>Vencimiento</th>
                        <th>Estado</th>
                    </tr>

                </thead>


                <tbody>

                    @foreach (
                        $instructor->autorizacionesCurso
                        as $autorizacion
                    )

                        @php
                            $estadoAutorizacion =
                                $autorizacion->estadoVigencia();

                            $claseAutorizacion = match (
                                $estadoAutorizacion
                            ) {
                                'Vigente' => 'badge-green',
                                'Próximo a vencer' => 'badge-yellow',
                                'Vencido' => 'badge-red',
                                'Inactivo' => 'badge-gray',
                                default => 'badge-gray',
                            };
                        @endphp


                        <tr>

                            <td>
                                {{
                                    $autorizacion
                                        ->curso
                                        ?->nombre
                                    ?? 'Curso no disponible'
                                }}
                            </td>


                            <td>
                                {{
                                    $autorizacion
                                        ->fecha_autorizacion
                                        ?->format('d/m/Y')
                                    ?? '—'
                                }}
                            </td>


                            <td>
                                {{
                                    $autorizacion
                                        ->fecha_vencimiento
                                        ?->format('d/m/Y')
                                    ?? '—'
                                }}
                            </td>


                            <td>

                                <span
                                    class="badge {{ $claseAutorizacion }}"
                                >
                                    {{ $estadoAutorizacion }}
                                </span>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>

@endsection