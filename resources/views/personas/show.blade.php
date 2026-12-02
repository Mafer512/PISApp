@extends('layouts.app')

@section('title', 'PISApp - Expediente')

@section('page-title', 'Expediente')

@push('styles')
    .expediente-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 25px;
    }

    .expediente-header h2 {
        font-size: 28px;
        margin-bottom: 6px;
    }

    .expediente-header p {
        color: var(--muted);
    }

    .header-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .btn-primary {
        display: inline-block;
        background: #17233c;
        color: white;
        border: 1px solid #17233c;
        border-radius: 8px;
        padding: 10px 16px;
        text-decoration: none;
        font-size: 14px;
        cursor: pointer;
    }

    .btn-primary:hover {
        background: #263754;
    }

    .expediente-card {
        background: white;
        border: 1px solid var(--border);
        border-radius: 12px;
        margin-bottom: 24px;
        overflow: hidden;
    }

    .expediente-card-header {
        padding: 18px 22px;
        background: #fafbfc;
        border-bottom: 1px solid var(--border);
    }

    .expediente-card-header h3 {
        font-size: 18px;
    }

    .expediente-card-body {
        padding: 22px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 22px;
    }

    .info-label {
        color: var(--muted);
        font-size: 12px;
        margin-bottom: 5px;
    }

    .info-value {
        font-size: 15px;
        font-weight: 600;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .data-table,
    .capacitacion-table {
        width: 100%;
        border-collapse: collapse;
    }

    .capacitacion-table {
        min-width: 950px;
    }

    .data-table {
        min-width: 850px;
    }

    .data-table th,
    .capacitacion-table th {
        text-align: left;
        background: #f9fafb;
        color: #4b5563;
        font-size: 13px;
        padding: 14px 16px;
        border-bottom: 1px solid var(--border);
    }

    .data-table td,
    .capacitacion-table td {
        padding: 15px 16px;
        border-bottom: 1px solid #eef0f3;
        font-size: 14px;
        vertical-align: middle;
    }

    .data-table tbody tr:last-child td,
    .capacitacion-table tbody tr:last-child td {
        border-bottom: none;
    }

    .data-table tbody tr:hover,
    .capacitacion-table tbody tr:hover {
        background: #fafbfc;
    }

    .badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .estado-activo,
    .estado-vigente {
        background: var(--success-bg);
        color: var(--success-text);
    }

    .estado-inactivo,
    .estado-vencido,
    .estado-no-acreditado {
        background: var(--danger-bg);
        color: var(--danger-text);
    }

    .estado-proximo {
        background: var(--warning-bg);
        color: var(--warning-text);
    }

    .estado-no-cursado,
    .estado-historico {
        background: #e5e7eb;
        color: #374151;
    }

    .modalidad {
        background: #e8eef7;
        color: #263754;
    }

    .escolaridad-cumple {
        color: var(--success-text);
        font-weight: 700;
    }

    .escolaridad-no-cumple {
        color: var(--danger-text);
        font-weight: 700;
    }

    .success-box {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        padding: 14px 18px;
        border-radius: 9px;
        margin-bottom: 22px;
    }

    .empty-state {
        padding: 40px;
        text-align: center;
        color: var(--muted);
    }

    @media (max-width: 900px) {
        .info-grid {
            grid-template-columns: 1fr;
        }

        .expediente-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }
@endpush


@section('content')

    <div class="expediente-header">

        <div>
            <h2>
                {{ $persona->nombre_completo }}
            </h2>

            <p>
                Expediente individual de capacitación.
            </p>
        </div>

        <div class="header-actions">

            <a
                href="{{ route('personas.edit', $persona) }}"
                class="btn-primary"
            >
                Editar persona
            </a>

            <a
                href="{{ route('personas.index') }}"
                class="btn btn-secondary"
            >
                Volver a Personal
            </a>

        </div>

    </div>


    @if (session('success'))

        <div class="success-box">
            {{ session('success') }}
        </div>

    @endif


    {{-- DATOS GENERALES --}}

    <div class="expediente-card">

        <div class="expediente-card-header">
            <h3>Datos generales</h3>
        </div>

        <div class="expediente-card-body">

            <div class="info-grid">

                <div>
                    <div class="info-label">
                        Tipo de personal
                    </div>

                    <div class="info-value">
                        {{ $persona->tipoPersonal?->nombre ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Clasificación
                    </div>

                    <div class="info-value">
                        {{ $persona->clasificacionPersonal?->nombre ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Escolaridad
                    </div>

                    <div class="info-value">
                        {{ $persona->escolaridad?->nombre ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        CURP
                    </div>

                    <div class="info-value">
                        {{ $persona->curp ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Número de empleado
                    </div>

                    <div class="info-value">
                        {{ $persona->numero_empleado ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Matrícula GN
                    </div>

                    <div class="info-value">
                        {{ $persona->matricula_gn ?? '—' }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Estado
                    </div>

                    <div class="info-value">

                        @if ($persona->activo)

                            <span class="badge estado-activo">
                                Activo
                            </span>

                        @else

                            <span class="badge estado-inactivo">
                                Inactivo
                            </span>

                        @endif

                    </div>
                </div>

            </div>

        </div>

    </div>


    {{-- ADSCRIPCIÓN ACTUAL --}}

    <div class="expediente-card">

        <div class="expediente-card-header">
            <h3>Adscripción actual</h3>
        </div>

        <div class="expediente-card-body">

            <div class="info-grid">

                <div>
                    <div class="info-label">
                        Organización
                    </div>

                    <div class="info-value">
                        {{
                            $persona
                                ->adscripcionActual
                                ?->organizacion
                                ?->nombre
                            ?? '—'
                        }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Área
                    </div>

                    <div class="info-value">
                        {{
                            $persona
                                ->adscripcionActual
                                ?->area
                                ?->nombre
                            ?? '—'
                        }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Perfil
                    </div>

                    <div class="info-value">
                        {{
                            $persona
                                ->adscripcionActual
                                ?->perfil
                                ?->nombre
                            ?? '—'
                        }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Puesto
                    </div>

                    <div class="info-value">
                        {{
                            $persona
                                ->adscripcionActual
                                ?->puesto
                            ?? '—'
                        }}
                    </div>
                </div>

                <div>
                    <div class="info-label">
                        Fecha de inicio
                    </div>

                    <div class="info-value">

                        @if (
                            $persona
                                ->adscripcionActual
                                ?->fecha_inicio
                        )

                            {{
                                $persona
                                    ->adscripcionActual
                                    ->fecha_inicio
                                    ->format('d/m/Y')
                            }}

                        @else
                            —
                        @endif

                    </div>
                </div>

            </div>

        </div>

    </div>


    {{-- HISTORIAL DE ADSCRIPCIONES --}}

    <div class="expediente-card">

        <div class="expediente-card-header">
            <h3>Historial de adscripciones</h3>
        </div>

        @if ($persona->adscripciones->count() > 0)

            <div class="table-responsive">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Organización</th>
                            <th>Área</th>
                            <th>Perfil</th>
                            <th>Puesto</th>
                            <th>Inicio</th>
                            <th>Fin</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($persona->adscripciones as $adscripcion)

                            <tr>

                                <td>
                                    {{
                                        $adscripcion
                                            ->organizacion
                                            ?->nombre
                                        ?? '—'
                                    }}
                                </td>

                                <td>
                                    {{
                                        $adscripcion
                                            ->area
                                            ?->nombre
                                        ?? '—'
                                    }}
                                </td>

                                <td>
                                    {{
                                        $adscripcion
                                            ->perfil
                                            ?->nombre
                                        ?? '—'
                                    }}
                                </td>

                                <td>
                                    {{ $adscripcion->puesto ?? '—' }}
                                </td>

                                <td>
                                    {{
                                        $adscripcion
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </td>

                                <td>
                                    {{
                                        $adscripcion
                                            ->fecha_fin
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </td>

                                <td>

                                    @if ($adscripcion->es_actual)

                                        <span class="badge estado-activo">
                                            Actual
                                        </span>

                                    @else

                                        <span class="badge estado-historico">
                                            Histórica
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="empty-state">
                No existen adscripciones registradas.
            </div>

        @endif

    </div>


    {{-- HISTORIAL DE CAPACITACIÓN: no confundir inscripciones con constancias --}}
    <div class="expediente-card" id="historial-capacitacion">
        <div class="expediente-card-header">
            <h3>Historial de capacitación registrado</h3>
        </div>
        @if ($historial->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Modalidad</th>
                            <th>Fecha</th>
                            <th>Vencimiento registrado</th>
                            <th>Folio histórico</th>
                            <th>Estado / revisión</th>
                            <th>Origen y trazabilidad</th>
                            <th>Grupo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($historial as $registro)
                            <tr>
                                <td>{{ $registro['curso'] }}</td>
                                <td><span class="badge modalidad">{{ $registro['modalidad'] }}</span></td>
                                <td>
                                    @if ($registro['fecha'])
                                        {{ \Illuminate\Support\Carbon::parse($registro['fecha'])->format('d/m/Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($registro['vencimiento'])
                                        {{ \Illuminate\Support\Carbon::parse($registro['vencimiento'])->format('d/m/Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($registro['folio'])
                                        <strong>{{ $registro['folio'] }}</strong>
                                        <div class="info-label">Referencia; PDF no vinculado</div>
                                    @else
                                        <span class="info-label">Sin folio registrado</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $registro['resultado'] }}
                                    @if ($registro['alerta'])
                                        <div style="margin-top:8px; color:#92400e; font-weight:600;">
                                            Por revisar: {{ $registro['alerta'] }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    {{ $registro['origen'] }}
                                    @if ($registro['origen_detalle'])
                                        <div class="info-label" style="margin-top:5px;">{{ $registro['origen_detalle'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $registro['grupo'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">No hay registros de capacitación disponibles en PISApp para esta persona.</div>
        @endif
        <div class="expediente-card-body" style="padding-top:0; color:var(--muted); font-size:13px;">
            Una inscripción sin resultado registrado no acredita por sí sola la conclusión del curso.
            Los registros importados no equivalen a constancias documentales verificadas.
        </div>
    </div>

    {{-- CONSTANCIAS: listo para integracion con la empresa, sin enlaces manuales. --}}
    <div class="expediente-card" id="documentos-capacitacion">
        <div class="expediente-card-header">
            <h3>Constancias de esta persona</h3>
        </div>
        <div class="expediente-card-body">
            <p style="color:#6b7280; line-height:1.55;">
                Aquí se consultarán <strong>todas las constancias disponibles</strong> de
                {{ $persona->nombre_completo }} cuando la empresa habilite la conexión
                con su repositorio documental autorizado. La consulta corresponderá
                exclusivamente a este expediente.
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:18px;margin-bottom:18px;">
                <div style="padding:12px 16px;border:1px solid #e5e7eb;border-radius:10px;min-width:190px;">
                    <div style="font-size:12px;color:#64748b;">Capacitaciones en PISApp</div>
                    <strong style="font-size:23px;color:#17233c;">{{ $historial->count() }}</strong>
                </div>
                <div style="padding:12px 16px;border:1px solid #e5e7eb;border-radius:10px;min-width:190px;">
                    <div style="font-size:12px;color:#64748b;">Conexión documental</div>
                    <strong style="color:{{ $conexionConstanciasDisponible ? '#166534' : '#92400e' }};font-size:14px;">
                        {{ $conexionConstanciasDisponible ? 'Disponible' : 'Pendiente de la empresa' }}
                    </strong>
                </div>
            </div>

            @if (! $conexionConstanciasDisponible)
                <div style="padding:18px;border:1px solid #e5e7eb;background:#f8fafc;border-radius:10px;line-height:1.55;">
                    <strong>Consulta de constancias pendiente de conexión institucional.</strong>
                    <p style="margin-top:7px;color:#6b7280;">
                        El apartado ya está preparado. No necesitas escribir enlaces ni subir
                        documentos a PISApp. La empresa habilitará el acceso autorizado.
                        Que aún no se muestren PDFs aquí <strong>no significa que no existan</strong>.
                    </p>
                </div>
            @elseif (count($constanciasInstitucionales) === 0)
                <div class="empty-state">
                    El repositorio institucional no devolvió constancias consultables
                    para este expediente. Consulta con el administrador documental
                    si esperabas encontrar alguna.
                </div>
            @else
                <div class="table-responsive" style="margin-top:12px;">
                    <table class="data-table">
                        <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Modalidad</th>
                            <th>Fecha del curso</th>
                            <th>Emisión</th>
                            <th>Folio</th>
                            <th>Documento</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($constanciasInstitucionales as $constancia)
                            <tr>
                                <td>{{ $constancia['curso'] ?? '—' }}</td>
                                <td>{{ $constancia['modalidad'] ?? '—' }}</td>
                                <td>{{ $constancia['fecha_curso'] ?? '—' }}</td>
                                <td>{{ $constancia['fecha_emision'] ?? '—' }}</td>
                                <td>{{ $constancia['folio'] ?? '—' }}</td>
                                <td>
                                    @php
                                        $urlDocumento = $constancia['url'] ?? null;
                                        $esHttps = is_string($urlDocumento)
                                            && preg_match('~^https://[^\s]+$~i', $urlDocumento) === 1
                                            && filter_var($urlDocumento, FILTER_VALIDATE_URL);
                                    @endphp
                                    @if ($esHttps)
                                        <a href="{{ $urlDocumento }}" target="_blank"
                                           rel="noopener noreferrer" class="btn btn-secondary">
                                            Ver PDF
                                        </a>
                                    @else
                                        <span class="info-label">Sin enlace disponible</span>
                                    @endif
                                    <div class="info-label" style="margin-top:6px;">
                                        {{ $constancia['documento'] ?? 'Constancia' }}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p style="color:#6b7280;font-size:12px;margin-top:14px;">
                Los cursos que aparecen en el historial son registros de capacitación;
                no equivalen por sí solos a constancias PDF verificadas.
                EC1099 / EC1102: integración documental pendiente.
            </p>
        </div>
    </div>

    {{-- CAPACITACIÓN REQUERIDA --}}

    <div class="expediente-card">

        <div class="expediente-card-header">
            <h3>Capacitación requerida</h3>
        </div>

        @if ($cursos->count() > 0)

            <div class="table-responsive">

                <table class="capacitacion-table">

                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Estado</th>
                            <th>Modalidad</th>
                            <th>Calificación</th>
                            <th>Acreditación</th>
                            <th>Vencimiento</th>
                            <th>Escolaridad</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($cursos as $curso)

                            @php
                                $claseEstado = match (
                                    $curso['estado']
                                ) {
                                    'Vigente'
                                        => 'estado-vigente',

                                    'Próximo a vencer'
                                        => 'estado-proximo',

                                    'Vencido'
                                        => 'estado-vencido',

                                    'No acreditado'
                                        => 'estado-no-acreditado',

                                    default
                                        => 'estado-no-cursado',
                                };
                            @endphp

                            <tr>

                                <td>
                                    <strong>
                                        {{ $curso['curso'] }}
                                    </strong>
                                </td>

                                <td>
                                    <span
                                        class="badge {{ $claseEstado }}"
                                    >
                                        {{ $curso['estado'] }}
                                    </span>
                                </td>

                                <td>
                                    <span class="badge modalidad">
                                        {{
                                            $curso[
                                                'modalidad_sugerida'
                                            ]
                                        }}
                                    </span>
                                </td>

                                <td>
                                    {{
                                        $curso['calificacion']
                                        ?? '—'
                                    }}
                                </td>

                                <td>

                                    @if (
                                        $curso[
                                            'fecha_acreditacion'
                                        ]
                                    )

                                        {{
                                            $curso[
                                                'fecha_acreditacion'
                                            ]->format('d/m/Y')
                                        }}

                                    @else
                                        —
                                    @endif

                                </td>

                                <td>

                                    @if (
                                        $curso[
                                            'fecha_vencimiento'
                                        ]
                                    )

                                        {{
                                            $curso[
                                                'fecha_vencimiento'
                                            ]->format('d/m/Y')
                                        }}

                                    @else
                                        —
                                    @endif

                                </td>

                                <td>

                                    @if (
                                        $curso[
                                            'elegible_escolaridad'
                                        ]
                                    )

                                        <span
                                            class="escolaridad-cumple"
                                        >
                                            Cumple
                                        </span>

                                    @else

                                        <span
                                            class="escolaridad-no-cumple"
                                        >
                                            No cumple
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="empty-state">
                No se encontraron cursos requeridos
                para el perfil actual de esta persona.
            </div>

        @endif

    </div>

@endsection