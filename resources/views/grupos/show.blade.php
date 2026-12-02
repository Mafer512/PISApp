@extends('layouts.app')

@section('title', request()->routeIs('cursos.operacion.grupo') ? 'PISApp - Cursos del grupo ' . $grupo->codigo : 'PISApp - Grupo ' . $grupo->codigo)

@section('page-title', request()->routeIs('cursos.operacion.grupo') ? 'Cursos y resultados' : 'Detalle del grupo')

@push('styles')


.grupo-detalle .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 22px;
}

.grupo-detalle .page-header h2 {
    margin: 0 0 6px 0;
    color: #17233c;
}

.grupo-detalle .page-header p {
    margin: 0;
    color: #6b7280;
}

.grupo-detalle .page-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
}

.grupo-detalle .page-header-actions form {
    margin: 0;
}

.grupo-detalle .btn-calendar {
    border: 0;
    cursor: pointer;
}

.grupo-detalle .detail-card {
    padding: 24px;
    margin-bottom: 22px;
}

.grupo-detalle .card-title {
    padding-bottom: 10px;
    margin-bottom: 20px;
    border-bottom: 1px solid #e5e7eb;
    font-size: 17px;
    font-weight: 700;
    color: #17233c;
}

.grupo-detalle .card-title-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
}

.grupo-detalle .card-title-flex form {
    margin: 0;
}

.grupo-detalle .data-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.grupo-detalle .data-label {
    margin-bottom: 5px;
    color: #6b7280;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.grupo-detalle .data-value {
    color: #1f2937;
    font-size: 14px;
}

.grupo-detalle .table-responsive {
    overflow-x: auto;
}

.grupo-detalle table {
    width: 100%;
    border-collapse: collapse;
}

.grupo-detalle th {
    padding: 12px;
    border-bottom: 1px solid #d1d5db;
    color: #374151;
    font-size: 12px;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.grupo-detalle td {
    padding: 13px 12px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.grupo-detalle tr:last-child td {
    border-bottom: 0;
}

.grupo-detalle .badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.grupo-detalle .badge-blue {
    background: #e8eef7;
    color: #263754;
}

.grupo-detalle .badge-green {
    background: #dcfce7;
    color: #166534;
}

.grupo-detalle .badge-yellow {
    background: #fef3c7;
    color: #92400e;
}

.grupo-detalle .badge-red {
    background: #fee2e2;
    color: #991b1b;
}

.grupo-detalle .badge-gray {
    background: #f3f4f6;
    color: #4b5563;
}

.grupo-detalle .empty-state {
    padding: 28px;
    border: 1px dashed #d1d5db;
    border-radius: 8px;
    background: #fafafa;
    color: #6b7280;
    text-align: center;
}

.grupo-detalle .error-box,
.grupo-detalle .success-box {
    margin-bottom: 22px;
    padding: 14px 16px;
    border-radius: 8px;
    font-size: 14px;
}

.grupo-detalle .error-box {
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #991b1b;
}

.grupo-detalle .success-box {
    border: 1px solid #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}

.grupo-detalle .error-box strong {
    display: block;
    margin-bottom: 6px;
}

.grupo-detalle .error-box ul {
    margin: 0;
    padding-left: 20px;
}

.grupo-detalle .capacity-grid {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}

.grupo-detalle .capacity-item {
    padding: 16px;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
    background: #f8fafc;
}

.grupo-detalle .capacity-number {
    margin-bottom: 4px;
    color: #17233c;
    font-size: 25px;
    font-weight: 800;
}

.grupo-detalle .capacity-label {
    color: #6b7280;
    font-size: 12px;
}

.grupo-detalle .progress {
    width: 100%;
    height: 10px;
    overflow: hidden;
    border-radius: 20px;
    background: #e5e7eb;
}

.grupo-detalle .progress-bar {
    height: 100%;
    border-radius: 20px;
    background: #334155;
}

.grupo-detalle .capacity-help {
    margin-top: 9px;
    color: #6b7280;
    font-size: 12px;
}

.grupo-detalle .capacity-warning {
    margin-top: 14px;
    padding: 11px 13px;
    border-radius: 8px;
    background: #fffbeb;
    color: #92400e;
    font-size: 13px;
}

.grupo-detalle .section-help {
    margin-top: -9px;
    margin-bottom: 17px;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.5;
}

.grupo-detalle .candidate-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 16px;
}

.grupo-detalle .candidate-search {
    width: 100%;
    max-width: 480px;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
}

.grupo-detalle .candidate-search:focus {
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.grupo-detalle .selected-counter {
    color: #6b7280;
    font-size: 13px;
    white-space: nowrap;
}

.grupo-detalle .candidate-list {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 10px;
    max-height: 440px;
    overflow-y: auto;
    padding-right: 4px;
    margin-bottom: 18px;
}

.grupo-detalle .candidate-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 13px;
    border: 1px solid #e5e7eb;
    border-radius: 9px;
    background: #ffffff;
    cursor: pointer;
}

.grupo-detalle .candidate-controls {
    display: flex;
    flex: 1;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

.grupo-detalle .candidate-profile-filter {
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #fff;
    color: #17233c;
    font-size: 13px;
    min-width: 205px;
}

.grupo-detalle .candidate-vigencia {
    display: inline-block;
    margin-top: 9px;
    padding: 5px 9px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    background: #f1f5f9;
    color: #334155;
}
.grupo-detalle .candidate-vigencia--vigente { background: #dcfce7; color: #166534; }
.grupo-detalle .candidate-vigencia--proximo { background: #fef3c7; color: #92400e; }
.grupo-detalle .candidate-vigencia--vencido { background: #fee2e2; color: #991b1b; }
.grupo-detalle .candidate-vigencia--revisar { background: #ede9fe; color: #5b21b6; }
.grupo-detalle .candidate-curso-vigencia {
    display: block;
    margin-top: 5px;
    font-size: 11px;
    line-height: 1.5;
    color: #64748b;
}
.grupo-detalle .candidate-vigencia-help {
    padding: 10px 12px;
    margin: 0 0 13px;
    border-radius: 8px;
    background: #f8fafc;
    font-size: 12px;
    line-height: 1.55;
    color: #475569;
}

.grupo-detalle .candidate-match {
    margin-top: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #166534;
}

.grupo-detalle .candidate-review {
    margin-top: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #92400e;
}

.grupo-detalle .candidate-context {
    margin: 0 0 13px;
    color: #475569;
    line-height: 1.5;
    font-size: 13px;
}

.grupo-detalle .candidate-empty-filter {
    padding: 14px;
    border: 1px dashed #d1d5db;
    border-radius: 8px;
    color: #64748b;
    font-size: 13px;
    display: none;
}

.grupo-detalle .candidate-item:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}

.grupo-detalle .candidate-item input {
    margin-top: 4px;
}

.grupo-detalle .candidate-name {
    display: block;
    color: #17233c;
    font-size: 14px;
    font-weight: 700;
}

.grupo-detalle .candidate-meta {
    display: block;
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.5;
}

.grupo-detalle .form-actions {
    display: flex;
    justify-content: flex-end;
}

.grupo-detalle .person-name {
    color: #17233c;
    font-weight: 700;
}

.grupo-detalle .secondary {
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.4;
}

.grupo-detalle .retire-details {
    min-width: 110px;
}

.grupo-detalle .retire-details summary {
    color: #991b1b;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.grupo-detalle .retire-form {
    display: flex;
    gap: 7px;
    margin-top: 8px;
    min-width: 320px;
}

.grupo-detalle .retire-form input {
    flex: 1;
    min-width: 190px;
    padding: 8px 9px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    font-size: 12px;
}

.grupo-detalle .btn-danger-small {
    padding: 8px 10px;
    border: 0;
    border-radius: 7px;
    background: #991b1b;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.grupo-detalle .btn-danger-small:hover {
    background: #7f1d1d;
}

.grupo-detalle .instructor-form {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 310px;
}

.grupo-detalle .instructor-select {
    width: 100%;
    min-width: 190px;
    padding: 8px 10px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
    font-size: 12px;
    outline: none;
}

.grupo-detalle .instructor-select:focus {
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.grupo-detalle .btn-assign {
    padding: 8px 12px;
    border: 0;
    border-radius: 7px;
    background: #17233c;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
}

.grupo-detalle .btn-assign:hover {
    background: #263754;
}

.grupo-detalle .no-instructor {
    color: #92400e;
    font-size: 12px;
    font-weight: 600;
}

.grupo-detalle .assigned-instructor {
    margin-bottom: 6px;
    color: #166534;
    font-size: 12px;
    font-weight: 700;
}


/*
|--------------------------------------------------------------------------
| Documentos del curso
|--------------------------------------------------------------------------
*/

.grupo-detalle .document-menu {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    min-width: 300px;
}

.grupo-detalle .document-menu > .btn {
    white-space: nowrap;
}

.grupo-detalle .document-dropdown {
    min-width: 150px;
}

.grupo-detalle .document-dropdown summary {
    list-style: none;
}

.grupo-detalle .document-dropdown summary::-webkit-details-marker {
    display: none;
}

.grupo-detalle .document-dropdown summary.btn {
    cursor: pointer;
    white-space: nowrap;
    user-select: none;
}

.grupo-detalle .document-dropdown summary.btn::after {
    content: ' ▾';
    font-size: 10px;
}

.grupo-detalle .document-dropdown[open] summary.btn::after {
    content: ' ▴';
}

.grupo-detalle .document-dropdown-menu {
    margin-top: 6px;
    padding: 6px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #ffffff;
    box-shadow:
        0 6px 18px rgba(15, 23, 42, 0.10);
}

.grupo-detalle .document-dropdown-menu a {
    display: block;
    width: 100%;
    padding: 9px 10px;
    border-radius: 6px;
    color: #17233c;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
}

.grupo-detalle .document-dropdown-menu a:hover {
    background: #f1f5f9;
}


.grupo-detalle .results-course {
    margin-bottom: 18px;
    padding: 18px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    background: #fafafa;
}

.grupo-detalle .results-course:last-child {
    margin-bottom: 0;
}

.grupo-detalle .results-course-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 14px;
}

.grupo-detalle .results-course-name {
    color: #17233c;
    font-size: 15px;
    font-weight: 700;
}

.grupo-detalle .results-meta {
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.5;
}

.grupo-detalle .results-row {
    display: grid;
    grid-template-columns:
        minmax(210px, 1.4fr)
        minmax(140px, .75fr)
        minmax(170px, .9fr)
        minmax(280px, 1.7fr);
    gap: 16px;
    align-items: start;
    padding: 16px 0;
    border-top: 1px solid #e5e7eb;
}

.grupo-detalle .results-person {
    color: #17233c;
    font-weight: 700;
}

.grupo-detalle .results-form {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.grupo-detalle .results-form input,
.grupo-detalle .results-form textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 9px 10px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
    font-size: 13px;
    outline: none;
}

.grupo-detalle .results-form textarea {
    min-height: 64px;
    resize: vertical;
}

.grupo-detalle .results-form input:focus,
.grupo-detalle .results-form textarea:focus {
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.grupo-detalle .btn-result {
    align-self: flex-start;
    padding: 9px 13px;
    border: 0;
    border-radius: 7px;
    background: #17233c;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.grupo-detalle .btn-result:hover {
    background: #263754;
}

.grupo-detalle .results-disabled {
    padding: 10px 12px;
    border-radius: 7px;
    background: #f3f4f6;
    color: #6b7280;
    font-size: 12px;
    line-height: 1.5;
}

.grupo-detalle .results-rule {
    margin-top: 5px;
    color: #6b7280;
    font-size: 12px;
}
/*
|--------------------------------------------------------------------------
| Captura masiva de calificaciones
|--------------------------------------------------------------------------
*/

.grupo-detalle .results-bulk-form {
    margin: 0;
}

.grupo-detalle .results-bulk-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

.grupo-detalle .results-bulk-table th {
    padding: 11px 10px;
    border-bottom: 1px solid #d1d5db;
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}

.grupo-detalle .results-bulk-table td {
    padding: 12px 10px;
    border-bottom: 1px solid #e5e7eb;
    vertical-align: middle;
}

.grupo-detalle .results-bulk-table tbody tr:last-child td {
    border-bottom: 0;
}

.grupo-detalle .results-bulk-person {
    min-width: 220px;
}

.grupo-detalle .results-bulk-grade {
    width: 110px;
    min-width: 110px;
}

.grupo-detalle .results-bulk-status {
    min-width: 135px;
}

.grupo-detalle .results-bulk-validity {
    min-width: 165px;
}

.grupo-detalle .results-bulk-observation {
    min-width: 230px;
}

.grupo-detalle .results-grade-input,
.grupo-detalle .results-observation-input {
    width: 100%;
    box-sizing: border-box;
    padding: 9px 10px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
    font-size: 13px;
    outline: none;
}

.grupo-detalle .results-grade-input:focus,
.grupo-detalle .results-observation-input:focus {
    border-color: #64748b;
    box-shadow:
        0 0 0 2px rgba(100, 116, 139, 0.12);
}

.grupo-detalle .results-bulk-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid #e5e7eb;
}

.grupo-detalle .results-bulk-help {
    color: #6b7280;
    font-size: 12px;
    line-height: 1.5;
}

.grupo-detalle .results-bulk-button {
    padding: 10px 16px;
    border: 0;
    border-radius: 7px;
    background: #17233c;
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
}

.grupo-detalle .results-bulk-button:hover {
    background: #263754;
}

.grupo-detalle .results-pending-text {
    color: #6b7280;
    font-size: 12px;
}

.grupo-detalle .results-blocked-text {
    color: #991b1b;
    font-size: 12px;
    font-weight: 700;
}

@media (max-width: 1000px) {

    .grupo-detalle .capacity-grid {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .grupo-detalle .candidate-list {
        grid-template-columns: 1fr;
    }

    .grupo-detalle .results-row {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {

    .grupo-detalle .data-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {

    .grupo-detalle .page-header,
    .grupo-detalle .card-title-flex,
    .grupo-detalle .candidate-header,
    .grupo-detalle .results-course-header {
        flex-direction: column;
        align-items: stretch;
    }

    .grupo-detalle .page-header-actions {
        justify-content: flex-start;
    }

    .grupo-detalle .page-header-actions form,
    .grupo-detalle .page-header-actions .btn {
        width: 100%;
    }

    .grupo-detalle .capacity-grid,
    .grupo-detalle .results-row {
        grid-template-columns: 1fr;
    }

    .grupo-detalle .candidate-search {
        max-width: none;
    }

    .grupo-detalle .instructor-form {
        flex-direction: column;
        align-items: stretch;
        min-width: 220px;
    }

    .grupo-detalle .instructor-select {
        min-width: 220px;
    }

    .grupo-detalle .document-menu {
        flex-direction: column;
        min-width: 220px;
    }

    .grupo-detalle .document-menu > .btn,
    .grupo-detalle .document-dropdown,
    .grupo-detalle .document-dropdown summary.btn {
        width: 100%;
    }

    .grupo-detalle .results-bulk-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .grupo-detalle .results-bulk-button {
        width: 100%;
    }
}


@endpush

@section('content')

@php

    $participantesActivos =
        $grupo
            ->participantes
            ->where(
                'estado',
                'activo'
            )
            ->count();

    $lugaresDisponibles = max(
        0,
        $grupo->cupo_maximo
            - $participantesActivos
    );

    $faltanParaMinimo = max(
        0,
        $grupo->cupo_minimo
            - $participantesActivos
    );

    $porcentajeCupo =
        $grupo->cupo_maximo > 0
            ? min(
                100,
                round(
                    (
                        $participantesActivos
                        / $grupo->cupo_maximo
                    ) * 100
                )
            )
            : 0;

    $calendarioPendiente =
        $grupo
            ->cursosProgramados
            ->contains(
                function ($cursoProgramado) {
                    return
                        !$cursoProgramado->fecha_inicio
                        || !$cursoProgramado->fecha_fin;
                }
            );

    $claveOrdenPersona =
        function ($persona): string {

            if (!$persona) {
                return '';
            }

            $nombre =
                $persona->nombre_alfabetico;

            return \Illuminate\Support\Str::lower(
                \Illuminate\Support\Str::ascii(
                    $nombre
                )
            );
        };

    $candidatosOrdenados =
        $candidatos
            ->sortBy(
                function ($persona) use (
                    $claveOrdenPersona
                ) {
                    return $claveOrdenPersona(
                        $persona
                    );
                }
            )
            ->values();

    // Esta comparacion SOLO indica coincidencia de perfil: no certifica
    // modalidad, vigencia ni autorizacion para inscribir.
    $cantidadPerfilCoincidente = $candidatosOrdenados
        ->filter(function ($persona) use ($grupo) {
            return (int) ($persona->adscripcionActual?->perfil_id ?? 0)
                === (int) $grupo->perfil_grupo_id;
        })
        ->count();

    $cantidadOtrosPerfiles = $candidatosOrdenados->count()
        - $cantidadPerfilCoincidente;

    $participantesOrdenados =
        $grupo
            ->participantes
            ->sortBy(
                function ($participante) use (
                    $claveOrdenPersona
                ) {
                    return $claveOrdenPersona(
                        $participante->persona
                    );
                }
            )
            ->values();

@endphp

<div class="grupo-detalle" id="detalle-grupo">

    @php $modoCursos = request()->routeIs('cursos.operacion.grupo'); @endphp
    @if ($modoCursos)
        <div class="page-header">
            <div>
                <h2>Cursos y resultados</h2>
                <p>Grupo: <strong>{{ $grupo->codigo }}</strong>. Los resultados se registran para esta edicion y sus participantes, no para el catalogo general.</p>
            </div>
            <div class="page-header-actions">
                <a class="btn btn-secondary" href="{{ route('cursos.operacion.index') }}">Cursos programados</a>
                <a class="btn btn-secondary" href="{{ route('grupos.show', $grupo) }}">Regresar al grupo</a>
            </div>
        </div>
    @else

    <div class="page-header">

        <div>

            <h2>
                {{ $grupo->codigo }}
            </h2>

            <p>
                Consulta la programación, controla el cupo,
                administra participantes, instructores y resultados.
            </p>

        </div>

        <div class="page-header-actions">

            @if (
                $grupo->estado === 'programado'
                && $grupo->cursosProgramados->count() > 0
            )

                <form
                    method="POST"
                    action="{{ route('grupos.calendario', $grupo) }}"
                    onsubmit="return confirm(
                        '¿Deseas regenerar el calendario de este grupo? '
                        + 'Se recalcularán únicamente las fechas de los cursos programados.'
                    );"
                >

                    @csrf
                    @method('PATCH')

                    <button
                        type="submit"
                        class="btn btn-primary btn-calendar"
                    >
                        {{
                            $calendarioPendiente
                                ? 'Generar calendario'
                                : 'Regenerar calendario'
                        }}
                    </button>

                </form>

            @endif

            <a href="#gestion-instructores" class="btn btn-primary">
                Horarios y asignacion de instructores
            </a>

            <a
                href="{{ route('grupos.index') }}"
                class="btn btn-secondary"
            >
                Volver a grupos
            </a>

        </div>

    </div>


    @if (request()->boolean('finalizado') && ($asignacionCompleta ?? false))
        <div class="success-box" role="status" style="padding:22px; border:2px solid #16a34a; margin-bottom:22px;">
            <strong style="display:block; font-size:20px; margin-bottom:8px;">
                Grupo creado y programado exitosamente
            </strong>
            <div>
                {{ $grupo->codigo }} — {{ strtoupper($grupo->modalidadCapacitacion?->nombre ?? 'SIN MODALIDAD') }}.
                Todos los cursos cuentan con horario e instructor asignado.
            </div>
            <div style="margin-top:14px;">
                <a class="btn btn-primary" href="{{ route('grupos.index') }}">Ir a grupos</a>
                <a class="btn btn-secondary" href="{{ route('grupos.show', $grupo) }}">Ver detalle</a>
            </div>
        </div>
    @endif

    @if (session('success'))

        <div class="success-box">
            {{ session('success') }}
        </div>

    @endif


    @if ($errors->any())

        <div class="error-box">

            <strong>
                No fue posible realizar la operación.
            </strong>

            <ul>

                @foreach ($errors->all() as $error)

                    <li>
                        {{ $error }}
                    </li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- INFORMACIÓN GENERAL --}}

    <div class="card detail-card">

        <div class="card-title">
            Información general
        </div>

        <div class="data-grid">

            <div>

                <div class="data-label">
                    Perfil del grupo
                </div>

                <div class="data-value">
                    {{
                        $grupo
                            ->perfilGrupo
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>


            <div>

                <div class="data-label">
                    Modalidad
                </div>

                <div class="data-value">
                    {{
                        $grupo
                            ->modalidadCapacitacion
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>


            <div>

                <div class="data-label">
                    Plan de formación
                </div>

                <div class="data-value">
                    {{
                        $grupo
                            ->planFormacion
                            ?->nombre
                        ?? 'Sin dato'
                    }}
                </div>

            </div>


            <div>

                <div class="data-label">
                    Modalidad de impartición
                </div>

                <div class="data-value">
                    {{
                        $grupo
                            ->modalidadImparticion
                            ?->nombre
                        ?? 'Sin especificar'
                    }}
                </div>

            </div>


            <div>

                <div class="data-label">
                    Fecha de inicio
                </div>

                <div class="data-value">
                    {{
                        $grupo
                            ->fecha_inicio
                            ?->format('d/m/Y')
                        ?? '—'
                    }}
                </div>

            </div>


            <div>

                <div class="data-label">
                    Lugar
                </div>

                <div class="data-value">
                    {{
                        $grupo->lugar
                        ?: 'Sin especificar'
                    }}
                </div>

            </div>


            <div>

                <div class="data-label">
                    Cupo permitido
                </div>

                <div class="data-value">

                    {{ $grupo->cupo_minimo }}

                    a

                    {{ $grupo->cupo_maximo }}

                    participantes

                </div>

            </div>


            <div>

                <div class="data-label">
                    Estado
                </div>

                <div class="data-value">

                    @if ($grupo->estado === 'programado')

                        <span class="badge badge-yellow">
                            Programado
                        </span>

                    @elseif ($grupo->estado === 'en_curso')

                        <span class="badge badge-green">
                            En curso
                        </span>

                    @elseif ($grupo->estado === 'finalizado')

                        <span class="badge badge-gray">
                            Finalizado
                        </span>

                    @else

                        <span class="badge badge-blue">
                            {{ ucfirst($grupo->estado) }}
                        </span>

                    @endif

                </div>

            </div>

        </div>

    </div>


    {{-- CONTROL DE CUPO --}}

    <div class="card detail-card">

        <div class="card-title">
            Control de cupo
        </div>

        <div class="capacity-grid">

            <div class="capacity-item">

                <div class="capacity-number">
                    {{ $participantesActivos }}
                </div>

                <div class="capacity-label">
                    Participantes activos
                </div>

            </div>


            <div class="capacity-item">

                <div class="capacity-number">
                    {{ $grupo->cupo_minimo }}
                </div>

                <div class="capacity-label">
                    Cupo mínimo
                </div>

            </div>


            <div class="capacity-item">

                <div class="capacity-number">
                    {{ $grupo->cupo_maximo }}
                </div>

                <div class="capacity-label">
                    Cupo máximo
                </div>

            </div>


            <div class="capacity-item">

                <div class="capacity-number">
                    {{ $lugaresDisponibles }}
                </div>

                <div class="capacity-label">
                    Lugares disponibles
                </div>

            </div>

        </div>


        <div class="progress">

            <div
                class="progress-bar"
                style="width: {{ $porcentajeCupo }}%;"
            ></div>

        </div>


        <div class="capacity-help">
            Ocupación:
            {{ $porcentajeCupo }}%
        </div>


        @if (
            $grupo->estado === 'programado'
            && $faltanParaMinimo > 0
        )

            <div class="capacity-warning">

                El grupo todavía está por debajo
                del cupo mínimo.

                Faltan

                <strong>
                    {{ $faltanParaMinimo }}
                </strong>

                participante(s).

            </div>

        @endif

    </div>


    {{-- REVISION OPERATIVA DEL GRUPO ACTUAL. NO certifica cumplimiento. --}}
    @php
        $cursosAuditados = $grupo->cursosProgramados->count();
        $cursosConInstructorAudit = $grupo->cursosProgramados->filter(
            fn ($curso) => $curso->instructor_id !== null
        )->count();
        $cursosConFechasAudit = $grupo->cursosProgramados->filter(
            fn ($curso) => $curso->fecha_inicio && $curso->fecha_fin
        )->count();
        $totalInscripcionesAudit = $grupo->cursosProgramados->sum(
            fn ($curso) => $curso->inscripciones->where('estado', '!=', 'cancelada')->count()
        );
        $totalResultadosAudit = $grupo->cursosProgramados->sum(
            fn ($curso) => $curso->inscripciones->filter(
                fn ($inscripcion) => $inscripcion->estado !== 'cancelada' && $inscripcion->resultado !== null
            )->count()
        );
    @endphp
    <div class="card detail-card" aria-label="Revisión operativa del grupo actual">
        <div class="card-title">Revisión operativa del grupo actual</div>
        <p class="section-help" style="margin-top:0">
            Solo datos del grupo <strong>{{ $grupo->codigo }}</strong>.
            Este resumen facilita la revisión, pero NO representa una auditoría
            documental ni una acreditación institucional.
        </p>
        <div class="capacity-grid">
            <div class="capacity-item"><div class="capacity-number">{{ $participantesActivos }}</div>
                <div class="capacity-label">Participantes activos / {{ $grupo->cupo_maximo }} lugares</div></div>
            <div class="capacity-item"><div class="capacity-number">{{ $cursosConFechasAudit }} / {{ $cursosAuditados }}</div>
                <div class="capacity-label">Cursos con fechas programadas</div></div>
            <div class="capacity-item"><div class="capacity-number">{{ $cursosConInstructorAudit }} / {{ $cursosAuditados }}</div>
                <div class="capacity-label">Cursos con instructor asignado</div></div>
            <div class="capacity-item"><div class="capacity-number">{{ $totalResultadosAudit }} / {{ $totalInscripcionesAudit }}</div>
                <div class="capacity-label">Inscripciones con resultado registrado</div></div>
        </div>
        <p style="font-size:12px;color:#64748b;margin:0">
            Los antecedentes del Excel son provisionales. Para auditoría formal se requerirán
            la revisión de fechas, acreditaciones y constancias autorizadas por la empresa.
            Si el curso aún no finaliza, es normal que no tenga resultados.
        </p>
    </div>

    {{-- AGREGAR PARTICIPANTES --}}

    @if (
        $grupo->estado === 'programado'
        && $lugaresDisponibles > 0
    )

        <div class="card detail-card">

            <div class="card-title">
                Agregar participantes
            </div>

            <div class="section-help">

                Puedes seleccionar una o varias personas.

                Hay

                <strong>
                    {{ $lugaresDisponibles }}
                </strong>

                lugar(es) disponible(s).

                <br>
                @if ($esGrupoInicial ?? false)
                    Solo se muestran personas del perfil
                    <strong>{{ $grupo->perfilGrupo?->nombre ?? 'del grupo' }}</strong>
                    cuyos antecedentes para <strong>todos los cursos del plan</strong>
                    estan vencidos o no aparecen registrados al inicio del grupo.
                    La falta de antecedentes NO demuestra que nunca se capacitaron.
                    Las fechas dudosas quedan fuera de la propuesta automatica
                    para revision institucional.
                @elseif ($esGrupoRecurrente ?? false)
                    Solo se muestran personas del perfil
                    <strong>{{ $grupo->perfilGrupo?->nombre ?? 'del grupo' }}</strong>
                    con antecedentes vigentes para <strong>todos los cursos del programa</strong>
                    a la fecha de inicio del grupo.
                    Los historiales dudosos o incompletos se reservan para revisión,
                    sin modificar sus datos ni inscripciones previas.
                @else
                    Se muestran primero personas con el perfil del grupo.
                    Las otras se distinguen para revisión, pero no pueden inscribirse desde aquí.
                @endif

            </div>


            @if ($candidatos->count() > 0)

                <form
                    method="POST"
                    action="{{
                        route(
                            'grupos.participantes.store',
                            $grupo
                        )
                    }}"
                    id="form-participantes"
                >

                    @csrf


                    <div class="candidate-header">

                        <div class="candidate-controls">

                            <input
                                type="search"
                                id="buscar-candidato"
                                class="candidate-search"
                                placeholder="Buscar por nombre, CURP, matricula o perfil..."
                                autocomplete="off"
                            >

                            <select
                                id="filtro-perfil-candidatos"
                                class="candidate-profile-filter"
                                aria-label="Filtrar candidatos por perfil del grupo"
                            >
                                <option value="coincidentes">
                                    @if ($esGrupoInicial ?? false)
                                        Iniciales del plan ({{ $cantidadPerfilCoincidente }})
                                    @elseif ($esGrupoRecurrente ?? false)
                                        Recurrentes del plan ({{ $cantidadPerfilCoincidente }})
                                    @else
                                        Perfil del grupo ({{ $cantidadPerfilCoincidente }})
                                    @endif
                                </option>
                                @unless (($esGrupoRecurrente ?? false) || ($esGrupoInicial ?? false))
                                    <option value="otros">
                                        Otros perfiles: revisar ({{ $cantidadOtrosPerfiles }})
                                    </option>
                                    <option value="todos">
                                        Todos los perfiles ({{ $candidatosOrdenados->count() }})
                                    </option>
                                @endunless
                            </select>

                            <select
                                id="filtro-vigencia-candidatos"
                                class="candidate-profile-filter"
                                aria-label="Filtrar por antecedentes de vigencia"
                            >
                                <option value="todos">{{ ($esGrupoRecurrente ?? false) ? 'Todos los recurrentes del plan' : (($esGrupoInicial ?? false) ? 'Todos los iniciales del plan' : 'Todas las situaciones') }}</option>
                                @unless ($esGrupoInicial ?? false)
                                    <option value="proximo">Próximos a vencer</option>
                                    <option value="vigente">Vigentes según fechas</option>
                                @endunless
                                @unless ($esGrupoRecurrente ?? false)
                                    <option value="vencido">Vencidos</option>
                                    @if ($esGrupoInicial ?? false)
                                        <option value="sin_historial">Sin antecedentes del curso</option>
                                    @else
                                        <option value="sin_vencimiento">Sin vencimiento registrado</option>
                                        <option value="sin_historial">Sin antecedentes del curso</option>
                                        <option value="revisar">Por revisar</option>
                                    @endif
                                @endunless
                            </select>

                        </div>

                        <div
                            id="contador-seleccionados"
                            class="selected-counter"
                            aria-live="polite"
                        >
                            0 seleccionados
                        </div>

                    </div>

                    <p class="candidate-context">
                        La lista solo contiene personas registradas y no inscritas
                        en <strong>este grupo: {{ $grupo->codigo }}</strong>.
                        Al cambiar de filtro, las selecciones realizadas se conservan.
                    </p>

                    <p class="candidate-vigencia-help">
                        @if ($esGrupoInicial ?? false)
                            Evaluacion provisional al inicio del grupo:
                            <strong>{{ $fechaCorteRecurrente ? \Illuminate\Support\Carbon::parse($fechaCorteRecurrente)->format('d/m/Y') : 'sin fecha definida' }}</strong>.
                            Solo se muestran historiales vencidos o ausentes para TODO el plan.
                            Los cursos sin fecha coherente se reservan para revision; el servidor
                            comprobara el mismo criterio al guardar. El documento PDF no se verifica aqui.
                        @elseif ($esGrupoRecurrente ?? false)
                            Vigencia evaluada al inicio del grupo:
                            <strong>{{ $fechaCorteRecurrente ? \Illuminate\Support\Carbon::parse($fechaCorteRecurrente)->format('d/m/Y') : 'sin fecha definida' }}</strong>.
                            Solo se admiten historiales con vigencia valida en todos los cursos.
                            El servidor vuelve a comprobarlo al guardar. Las fechas historicas
                            siguen siendo provisionales y no acreditan constancias PDF.
                        @else
                            La situación de vigencia es <strong>informativa y provisional</strong>.
                            El guardado comprueba perfil, cupo y modalidad del grupo.
                        @endif
                    </p>

                    <div
                        id="lista-candidatos"
                        class="candidate-list"
                    >

                        @foreach ($candidatosOrdenados as $persona)

                            @php

                                $estadoCandidato =
                                    $estadosCapacitacionCandidatos[(int) $persona->id]
                                    ?? null;

                                $coincidePerfilGrupo =
                                    (int) ($persona->adscripcionActual?->perfil_id ?? 0)
                                    === (int) $grupo->perfil_grupo_id;

                                $perfilActual =
                                    $persona
                                        ->adscripcionActual
                                        ?->perfil
                                        ?->nombre
                                    ?? 'Sin perfil';

                                $organizacion =
                                    $persona
                                        ->adscripcionActual
                                        ?->organizacion
                                        ?->nombre
                                    ?? 'Sin organización';

                                $tipoPersonal =
                                    $persona
                                        ->tipoPersonal
                                        ?->nombre
                                    ?? 'Sin tipo';

                                $identificador =
                                    $persona->curp
                                    ?? $persona->numero_empleado
                                    ?? $persona->matricula_gn
                                    ?? 'Sin identificador';

                            @endphp


                            <label
                                class="candidate-item"
                                data-perfil-grupo="{{ $coincidePerfilGrupo ? 'coincidente' : 'otro' }}"
                                data-estados-vigencia="{{ $estadoCandidato['estados'] ?? '' }}"
                                data-search="{{
                                    $persona->nombre_alfabetico
                                    . ' '
                                    . $identificador
                                    . ' '
                                    . $organizacion
                                    . ' '
                                    . $perfilActual
                                    . ' '
                                    . $tipoPersonal
                                    . ' '
                                    . ($persona->curp ?? '')
                                    . ' '
                                    . ($persona->numero_empleado ?? '')
                                    . ' '
                                    . ($persona->matricula_gn ?? '')
                                }}"
                            >

                                <input
                                    type="checkbox"
                                    name="personas[]"
                                    value="{{ $persona->id }}"
                                    class="candidate-checkbox"
                                    @disabled(!$coincidePerfilGrupo)
                                    title="{{ $coincidePerfilGrupo ? 'Coincide con el grupo' : 'Solo consulta: el perfil no coincide con el grupo' }}"
                                    @checked(
                                        in_array(
                                            $persona->id,
                                            old(
                                                'personas',
                                                []
                                            )
                                        )
                                    )
                                >

                                <span>

                                    <span class="candidate-name">
                                        {{ $persona->nombre_alfabetico }}
                                    </span>

                                    <span class="candidate-meta">

                                        {{ $tipoPersonal }}

                                        <br>

                                        {{ $organizacion }}

                                        ·

                                        {{ $perfilActual }}

                                        <br>

                                        {{ $identificador }}

                                    </span>

                                    @if ($coincidePerfilGrupo)
                                        <span class="candidate-match">
                                            Coincide con el perfil del grupo
                                        </span>
                                    @else
                                        <span class="candidate-review">
                                            Perfil diferente: revisar antes de inscribir
                                        </span>
                                    @endif

                                    @if ($estadoCandidato)
                                        <span class="candidate-vigencia candidate-vigencia--{{ $estadoCandidato['clave'] }}">
                                            {{ $estadoCandidato['resumen'] }}
                                        </span>

                                        @foreach (array_slice($estadoCandidato['detalles'], 0, 4) as $detalleCurso)
                                            <span class="candidate-curso-vigencia">
                                                {{ $detalleCurso['curso'] }}:
                                                {{ $detalleCurso['etiqueta'] }}
                                                @if ($detalleCurso['vence'])
                                                    · vence {{ $detalleCurso['vence'] }}
                                                @endif
                                                <span>({{ $detalleCurso['origen'] }})</span>
                                            </span>
                                        @endforeach
                                        @if (count($estadoCandidato['detalles']) > 4)
                                            <span class="candidate-curso-vigencia">
                                                Y {{ count($estadoCandidato['detalles']) - 4 }} curso(s) más.
                                            </span>
                                        @endif
                                    @else
                                        <span class="candidate-curso-vigencia">Sin cursos programados para revisar.</span>
                                    @endif

                                </span>

                            </label>

                        @endforeach

                    </div>

                    <div id="sin-candidatos-filtro" class="candidate-empty-filter" aria-live="polite">
                        No hay personas que coincidan con estos filtros.
                        Puedes modificar la búsqueda o el filtro de situación.
                    </div>

                    <div class="pisapp-auto-selection" style="margin:14px 0;padding:14px;border:1px solid #d1d5db;border-radius:9px;background:#f8fafc;">
                        <strong>Preselección automática — grupo actual</strong>
                        <p id="aviso-preseleccion" role="status" aria-live="polite" style="margin:7px 0;color:#475569;font-size:13px;">
                            PISApp propone hasta {{ $lugaresDisponibles }} personas del perfil y programa. Revisa las marcadas antes de confirmar.
                        </p>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <button type="button" class="btn btn-secondary" id="auto-seleccionar-candidatos">Volver a preseleccionar</button>
                            <button type="button" class="btn btn-secondary" id="limpiar-candidatos">Quitar todas las marcas</button>
                            <label style="font-size:13px;display:inline-flex;gap:5px;align-items:center;">
                                <input type="checkbox" id="solo-candidatos-marcados"> Mostrar solo seleccionados
                            </label>
                        </div>
                        <p style="font-size:12px;color:#64748b;margin:9px 0 0;">
                            La selección es preliminar, nunca una inscripción automática. El servidor vuelve a validar los requisitos al guardar.
                            Antecedentes del Excel: provisionales, pendientes de comprobación documental.
                        </p>
                    </div>
                    <div class="form-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Agregar seleccionados
                        </button>

                    </div>

                </form>

            @else

                <div class="empty-state">
                    @if ($esGrupoInicial ?? false)
                        No se encontraron candidatos iniciales del mismo perfil con todos
                        los cursos del plan vencidos o sin antecedente. Consulta los expedientes
                        pendientes de revision antes de concluir que no hay personal.
                    @elseif ($esGrupoRecurrente ?? false)
                        No se encontraron candidatos con perfil coincidente y vigencia
                        registrada para todos los cursos recurrentes del plan a la fecha
                        de inicio. Esto no demuestra ausencia de capacitación: revisa
                        expedientes con antecedentes faltantes o dudosos.
                    @else
                        No hay personas disponibles para agregar a este grupo.
                    @endif
                </div>

            @endif

        </div>


    @elseif ($grupo->estado !== 'programado')

        <div class="card detail-card">

            <div class="empty-state">

                El grupo ya no se encuentra en estado
                programado, por lo que no admite
                nuevos participantes.

            </div>

        </div>


    @else

        <div class="card detail-card">

            <div class="empty-state">

                El grupo alcanzó su cupo máximo de

                {{ $grupo->cupo_maximo }}

                participantes.

            </div>

        </div>

    @endif


    {{-- PARTICIPANTES --}}

    <div class="card detail-card">

        <div class="card-title">
            Participantes
        </div>


        @if ($grupo->participantes->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>Persona</th>
                            <th>Tipo</th>
                            <th>Organización</th>
                            <th>Perfil al ingresar</th>
                            <th>Fecha de ingreso</th>
                            <th>Estado</th>
                            <th>Acciones</th>

                        </tr>

                    </thead>


                    <tbody>

                        @foreach (
                            $participantesOrdenados
                            as $participante
                        )

                            <tr>

                                <td>

                                    <div class="person-name">
                                        {{
                                            $participante
                                                ->persona
                                                ?->nombre_alfabetico
                                            ?? 'Persona no disponible'
                                        }}
                                    </div>

                                    <div class="secondary">

                                        @if (
                                            $participante
                                                ->persona
                                                ?->curp
                                        )

                                            CURP:

                                            {{
                                                $participante
                                                    ->persona
                                                    ->curp
                                            }}

                                        @elseif (
                                            $participante
                                                ->persona
                                                ?->numero_empleado
                                        )

                                            Empleado:

                                            {{
                                                $participante
                                                    ->persona
                                                    ->numero_empleado
                                            }}

                                        @elseif (
                                            $participante
                                                ->persona
                                                ?->matricula_gn
                                        )

                                            Matrícula:

                                            {{
                                                $participante
                                                    ->persona
                                                    ->matricula_gn
                                            }}

                                        @else

                                            Sin identificador adicional

                                        @endif

                                    </div>

                                </td>


                                <td>

                                    {{
                                        $participante
                                            ->persona
                                            ?->tipoPersonal
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $participante
                                            ->persona
                                            ?->adscripcionActual
                                            ?->organizacion
                                            ?->nombre
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $participante
                                            ->perfilPersona
                                            ?->nombre
                                        ?? 'Sin perfil'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $participante
                                            ->fecha_ingreso
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}

                                </td>


                                <td>

                                    @if (
                                        $participante->estado
                                        === 'activo'
                                    )

                                        <span class="badge badge-green">
                                            Activo
                                        </span>

                                    @elseif (
                                        $participante->estado
                                        === 'retirado'
                                    )

                                        <span class="badge badge-red">
                                            Retirado
                                        </span>

                                        @if (
                                            $participante
                                                ->motivo_retiro
                                        )

                                            <div class="secondary">

                                                {{
                                                    $participante
                                                        ->motivo_retiro
                                                }}

                                            </div>

                                        @endif

                                    @else

                                        <span class="badge badge-gray">

                                            {{
                                                ucfirst(
                                                    $participante
                                                        ->estado
                                                )
                                            }}

                                        </span>

                                    @endif

                                </td>


                                <td>

                                    @if (
                                        $grupo->estado
                                        === 'programado'
                                        && $participante->estado
                                        === 'activo'
                                    )

                                        <details class="retire-details">

                                            <summary>
                                                Retirar
                                            </summary>

                                            <form
                                                method="POST"
                                                action="{{
                                                    route(
                                                        'grupos.participantes.retirar',
                                                        [
                                                            'grupo' =>
                                                                $grupo,

                                                            'participante' =>
                                                                $participante,
                                                        ]
                                                    )
                                                }}"
                                                class="retire-form"
                                            >

                                                @csrf
                                                @method('PATCH')

                                                <input
                                                    type="text"
                                                    name="motivo_retiro"
                                                    maxlength="255"
                                                    minlength="5"
                                                    placeholder="Motivo del retiro"
                                                    required
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn-danger-small"
                                                >
                                                    Confirmar
                                                </button>

                                            </form>

                                        </details>

                                    @else

                                        —

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="empty-state">
                Todavía no se han agregado participantes.
            </div>

        @endif

    </div>


    <div class="card detail-card" id="cursos-del-grupo">
        <div class="card-title">Cursos del grupo</div>
        <p class="section-help" style="margin-top:0">Este grupo tiene {{ $grupo->cursosProgramados->count() }} curso(s) programado(s). La documentación, las calificaciones y los resultados se administran en Cursos.</p>
        @foreach ($grupo->cursosProgramados as $cursoActual)
            <div style="margin-bottom:8px;color:#334155">{{ $cursoActual->curso?->nombre ?? 'Curso del grupo' }}</div>
        @endforeach
        <a class="btn btn-primary" href="{{ route('cursos.operacion.grupo', $grupo) }}">Ver cursos, documentación y resultados</a>
    </div>
    @endif

    @if ($modoCursos)
    {{-- CURSOS PROGRAMADOS --}}

    <div class="card detail-card">

        <div class="card-title card-title-flex">

            <span>
                Cursos programados
            </span>

        </div>


        @if ($grupo->cursosProgramados->count() > 0)

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>

                            <th>Orden</th>
                            <th>Curso</th>
                            <th>Instructor</th>
                            <th>Fecha inicio</th>
                            <th>Fecha fin</th>
                            <th>Modalidad</th>
                            <th>Estado</th>
                            <th>Documentos</th>

                        </tr>

                    </thead>


                    <tbody>

                        @foreach (
                            $grupo->cursosProgramados
                            as $cursoProgramado
                        )

                            @php

                                $instructoresDisponibles =
                                    $instructoresDisponiblesPorCurso
                                        ->get(
                                            $cursoProgramado->id,
                                            collect()
                                        );

                                $papeleriaDisponible =
                                    $cursoProgramado->fecha_inicio
                                    && $cursoProgramado->fecha_fin
                                    && $cursoProgramado->instructor_id;

                            @endphp


                            <tr>

                                <td>

                                    {{ $cursoProgramado->orden }}

                                </td>


                                <td>

                                    {{
                                        $cursoProgramado
                                            ->curso
                                            ?->nombre
                                        ?? 'Curso no disponible'
                                    }}

                                </td>


                                <td>
                                    @if ($cursoProgramado->instructor)
                                        <div class="assigned-instructor">
                                            Asignado: {{ $cursoProgramado->instructor->nombre }}
                                        </div>
                                    @else
                                        <span class="no-instructor">Pendiente de asignación</span>
                                    @endif
                                    @if ($grupo->estado === 'programado')
                                        <a href="{{ route('grupos.show', $grupo) . '#gestion-instructores' }}" class="btn btn-secondary" style="display:inline-block;margin-top:8px;font-size:12px;">
                                            {{ $cursoProgramado->instructor ? 'Cambiar instructor' : 'Asignar instructor' }}
                                        </a>
                                    @endif
                                </td>


                                <td>

                                    {{
                                        $cursoProgramado
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? 'Pendiente'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $cursoProgramado
                                            ->fecha_fin
                                            ?->format('d/m/Y')
                                        ?? 'Pendiente'
                                    }}

                                </td>


                                <td>

                                    {{
                                        $cursoProgramado
                                            ->modalidadImparticion
                                            ?->nombre
                                        ?? 'Sin especificar'
                                    }}

                                </td>


                                <td>

                                    <span class="badge badge-blue">

                                        {{
                                            ucfirst(
                                                $cursoProgramado
                                                    ->estado
                                            )
                                        }}

                                    </span>

                                </td>


                                {{-- DOCUMENTOS --}}

                                <td>

                                    @if ($papeleriaDisponible)

                                        <div class="document-menu">


                                            {{-- ANEXO E HORIZONTAL --}}

                                            <a
                                                href="{{
                                                    route(
                                                        'listas-asistencia.preview',
                                                        $cursoProgramado
                                                    )
                                                }}"
                                                class="btn btn-secondary"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                ANEXO E
                                            </a>


                                            {{-- DOCUMENTACIÓN ADMINISTRATIVA --}}

                                            <details class="document-dropdown">

                                                <summary class="btn btn-secondary">
                                                    Documentación
                                                </summary>


                                                <div class="document-dropdown-menu">

                                                    <a
                                                        href="{{
                                                            route(
                                                                'listas-asistencia.comunicado',
                                                                $cursoProgramado
                                                            )
                                                        }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >
                                                        Comunicado
                                                    </a>


                                                    <a
                                                        href="{{
                                                            route(
                                                                'listas-asistencia.lista-vertical',
                                                                $cursoProgramado
                                                            )
                                                        }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >
                                                        Lista vertical
                                                    </a>

                                                </div>

                                            </details>

                                        </div>


                                    @else

                                        <div class="secondary">

                                            Documentos pendientes.

                                            <br>


                                            @if (
                                                !$cursoProgramado
                                                    ->fecha_inicio
                                                || !$cursoProgramado
                                                    ->fecha_fin
                                            )

                                                Falta generar calendario.

                                            @elseif (
                                                !$cursoProgramado
                                                    ->instructor_id
                                            )

                                                Falta asignar instructor.

                                            @endif

                                        </div>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


        @else

            <div class="empty-state">

                Este grupo todavía no tiene
                cursos programados.

            </div>

        @endif

    </div>


    {{-- CALIFICACIONES Y RESULTADOS --}}

    <div class="card detail-card">

        <div class="card-title">
            Calificaciones y resultados
        </div>

        <div class="section-help">

            Captura las calificaciones asentadas por el instructor
            en el ANEXO E una vez que el curso haya finalizado.

            PISApp determinará automáticamente si cada participante
            acredita y calculará su vigencia cuando corresponda.

        </div>


        @if ($grupo->cursosProgramados->count() > 0)

            @foreach (
                $grupo->cursosProgramados
                as $cursoProgramado
            )

                @php

                    $cursoFinalizado =
                        $cursoProgramado->fecha_fin
                        && !$cursoProgramado
                            ->fecha_fin
                            ->isAfter(
                                today()
                            );

                    $inscripcionesOrdenadas =
                        $cursoProgramado
                            ->inscripciones
                            ->sortBy(
                                function ($inscripcion) use (
                                    $claveOrdenPersona
                                ) {
                                    return $claveOrdenPersona(
                                        $inscripcion->persona
                                    );
                                }
                            )
                            ->values();

                    $inscripcionesCapturables =
                        $inscripcionesOrdenadas
                            ->filter(
                                function ($inscripcion) {
                                    return
                                        $inscripcion->estado
                                            !== 'cancelada'
                                        && $inscripcion->elegible;
                                }
                            );

                    $hayCapturables =
                        $cursoFinalizado
                        && $inscripcionesCapturables
                            ->isNotEmpty();

                    $formularioCursoAnterior =
                        (int) old(
                            'curso_programado_id',
                            0
                        )
                        ===
                        (int) $cursoProgramado->id;

                @endphp


                <div class="results-course">

                    <div class="results-course-header">

                        <div>

                            <div class="results-course-name">

                                {{ $cursoProgramado->orden }}.

                                {{
                                    $cursoProgramado
                                        ->curso
                                        ?->nombre
                                    ?? 'Curso no disponible'
                                }}

                            </div>


                            <div class="results-meta">

                                @if (
                                    $cursoProgramado->fecha_inicio
                                    && $cursoProgramado->fecha_fin
                                )

                                    {{
                                        $cursoProgramado
                                            ->fecha_inicio
                                            ->format('d/m/Y')
                                    }}

                                    a

                                    {{
                                        $cursoProgramado
                                            ->fecha_fin
                                            ->format('d/m/Y')
                                    }}

                                @else

                                    Sin fechas definidas

                                @endif


                                @if (
                                    $cursoProgramado
                                        ->instructor
                                )

                                    <br>

                                    Instructor:

                                    <strong>

                                        {{
                                            $cursoProgramado
                                                ->instructor
                                                ->nombre
                                        }}

                                    </strong>

                                @endif


                                @if (
                                    $cursoProgramado
                                        ->curso
                                        ?->calificacion_minima
                                    !== null
                                )

                                    <br>

                                    Calificación mínima:

                                    <strong>

                                        {{
                                            number_format(
                                                (float)
                                                $cursoProgramado
                                                    ->curso
                                                    ->calificacion_minima,
                                                2
                                            )
                                        }}

                                    </strong>

                                @endif

                            </div>

                        </div>


                        <div>

                            @if ($cursoFinalizado)

                                <span class="badge badge-green">
                                    Disponible para captura
                                </span>

                            @else

                                <span class="badge badge-yellow">
                                    Pendiente de finalizar
                                </span>

                            @endif

                        </div>

                    </div>


                    @if (
                        $inscripcionesOrdenadas
                            ->isEmpty()
                    )

                        <div class="empty-state">

                            Este curso todavía no tiene
                            participantes inscritos.

                        </div>


                    @elseif (!$cursoFinalizado)

                        <div class="results-disabled">

                            La captura de calificaciones estará
                            disponible cuando finalice el curso.

                            @if (
                                $cursoProgramado
                                    ->fecha_fin
                            )

                                <br>

                                Fecha de finalización:

                                <strong>

                                    {{
                                        $cursoProgramado
                                            ->fecha_fin
                                            ->format('d/m/Y')
                                    }}

                                </strong>

                            @endif

                        </div>


                    @elseif (!$hayCapturables)

                        <div class="results-disabled">

                            Este curso no tiene participantes
                            disponibles para captura de calificaciones.

                        </div>


                    @else

                        <form
                            method="POST"
                            action="{{
                                route(
                                    'grupos.cursos.resultados.bulk',
                                    [
                                        'grupo' =>
                                            $grupo,

                                        'cursoProgramado' =>
                                            $cursoProgramado,
                                    ]
                                )
                            }}"
                            class="results-bulk-form"
                        >

                            @csrf


                            <input
                                type="hidden"
                                name="curso_programado_id"
                                value="{{ $cursoProgramado->id }}"
                            >


                            <div class="table-responsive">

                                <table class="results-bulk-table">

                                    <thead>

                                        <tr>

                                            <th>
                                                Participante
                                            </th>

                                            <th>
                                                Calificación
                                            </th>

                                            <th>
                                                Resultado
                                            </th>

                                            <th>
                                                Vigencia
                                            </th>

                                            <th>
                                                Observaciones
                                            </th>

                                        </tr>

                                    </thead>


                                    <tbody>

                                        @foreach (
                                            $inscripcionesOrdenadas
                                            as $inscripcion
                                        )

                                            @php

                                                $resultado =
                                                    $inscripcion
                                                        ->resultado;

                                                $puedeCapturar =
                                                    $inscripcion
                                                        ->estado
                                                    !== 'cancelada'
                                                    && $inscripcion
                                                        ->elegible;

                                                $campoCalificacion =
                                                    'calificaciones.'
                                                    . $inscripcion->id
                                                    . '.calificacion';

                                                $campoObservaciones =
                                                    'calificaciones.'
                                                    . $inscripcion->id
                                                    . '.observaciones';

                                                $valorCalificacion =
                                                    $formularioCursoAnterior
                                                        ? old(
                                                            $campoCalificacion,
                                                            $resultado
                                                                ?->calificacion_final
                                                        )
                                                        : $resultado
                                                            ?->calificacion_final;

                                                $valorObservaciones =
                                                    $formularioCursoAnterior
                                                        ? old(
                                                            $campoObservaciones,
                                                            $resultado
                                                                ?->observaciones
                                                        )
                                                        : $resultado
                                                            ?->observaciones;

                                            @endphp


                                            <tr>

                                                <td
                                                    class="results-bulk-person"
                                                >

                                                    <div
                                                        class="results-person"
                                                    >

                                                        {{
                                                            $inscripcion
                                                                ->persona
                                                                ?->nombre_alfabetico
                                                            ?? 'Persona no disponible'
                                                        }}

                                                    </div>
                                                    
{{-- CONSTANCIA INDIVIDUAL DE ACREDITACIÓN --}}

@if (
    $resultado
    && (bool) $resultado->acreditado
    && $resultado->calificacion_final !== null
    && $inscripcion->estado !== 'cancelada'
    && (bool) $inscripcion->elegible
)
    <div style="margin-top: 9px;">

        <a
            href="{{ route('constancias.show', [
                'grupo' => $grupo,
                'cursoProgramado' => $cursoProgramado,
                'inscripcion' => $inscripcion,
            ]) }}"
            target="_blank"
            rel="noopener noreferrer"
            class="btn btn-secondary"
            style="display: inline-block; font-size: 11px; padding: 7px 10px;"
        >
            Ver constancia
        </a>

    </div>
@endif


                                                    <div
                                                        class="results-meta"
                                                    >

                                                        Inscripción:

                                                        <strong>

                                                            {{
                                                                ucfirst(
                                                                    $inscripcion
                                                                        ->estado
                                                                )
                                                            }}

                                                        </strong>

                                                        <br>


                                                        @if (
                                                            $inscripcion
                                                                ->elegible
                                                        )

                                                            Elegible

                                                        @else

                                                            No elegible

                                                        @endif

                                                    </div>

                                                </td>


                                                <td
                                                    class="results-bulk-grade"
                                                >

                                                    @if ($puedeCapturar)

                                                        <input
                                                            type="number"
                                                            name="calificaciones[{{ $inscripcion->id }}][calificacion]"
                                                            min="0"
                                                            max="100"
                                                            step="0.01"
                                                            value="{{ $valorCalificacion }}"
                                                            class="results-grade-input"
                                                            placeholder="0 - 100"
                                                            inputmode="decimal"
                                                        >

                                                    @elseif (
                                                        $inscripcion
                                                            ->estado
                                                        === 'cancelada'
                                                    )

                                                        <span
                                                            class="results-blocked-text"
                                                        >
                                                            Baja
                                                        </span>

                                                    @else

                                                        <span
                                                            class="results-blocked-text"
                                                        >
                                                            No elegible
                                                        </span>

                                                    @endif

                                                </td>


                                                <td
                                                    class="results-bulk-status"
                                                >

                                                    @if ($resultado)

                                                        @if (
                                                            $resultado
                                                                ->acreditado
                                                        )

                                                            <span
                                                                class="badge badge-green"
                                                            >
                                                                Acreditado
                                                            </span>

                                                        @else

                                                            <span
                                                                class="badge badge-red"
                                                            >
                                                                No acreditado
                                                            </span>

                                                        @endif


                                                        @if (
                                                            $resultado
                                                                ->calificacion_minima_aplicada
                                                            !== null
                                                        )

                                                            <div
                                                                class="results-rule"
                                                            >

                                                                Mínima:

                                                                {{
                                                                    number_format(
                                                                        (float)
                                                                        $resultado
                                                                            ->calificacion_minima_aplicada,
                                                                        2
                                                                    )
                                                                }}

                                                            </div>

                                                        @endif

                                                    @else

                                                        <span
                                                            class="badge badge-gray"
                                                        >
                                                            Pendiente
                                                        </span>

                                                    @endif

                                                </td>


                                                <td
                                                    class="results-bulk-validity"
                                                >

                                                    @if (
                                                        $resultado
                                                        && $resultado
                                                            ->acreditado
                                                    )

                                                        <div
                                                            class="results-meta"
                                                        >

                                                            Acreditación:

                                                            <br>

                                                            <strong>

                                                                {{
                                                                    $resultado
                                                                        ->fecha_acreditacion
                                                                        ?->format(
                                                                            'd/m/Y'
                                                                        )
                                                                    ?? '—'
                                                                }}

                                                            </strong>

                                                            <br><br>

                                                            Vencimiento:

                                                            <br>

                                                            <strong>

                                                                {{
                                                                    $resultado
                                                                        ->fecha_vencimiento
                                                                        ?->format(
                                                                            'd/m/Y'
                                                                        )
                                                                    ?? 'Sin vencimiento'
                                                                }}

                                                            </strong>

                                                        </div>


                                                    @elseif ($resultado)

                                                        <span
                                                            class="results-pending-text"
                                                        >
                                                            No genera vigencia.
                                                        </span>


                                                    @else

                                                        <span
                                                            class="results-pending-text"
                                                        >
                                                            Sin resultado.
                                                        </span>

                                                    @endif

                                                </td>


                                                <td
                                                    class="results-bulk-observation"
                                                >

                                                    @if ($puedeCapturar)

                                                        <input
                                                            type="text"
                                                            name="calificaciones[{{ $inscripcion->id }}][observaciones]"
                                                            maxlength="1000"
                                                            value="{{ $valorObservaciones }}"
                                                            class="results-observation-input"
                                                            placeholder="Opcional"
                                                        >

                                                    @elseif (
                                                        $inscripcion
                                                            ->estado
                                                        === 'cancelada'
                                                    )

                                                        <span
                                                            class="results-pending-text"
                                                        >
                                                            Participante dado
                                                            de baja.
                                                        </span>

                                                    @else

                                                        <span
                                                            class="results-pending-text"
                                                        >
                                                            No disponible para
                                                            acreditación.
                                                        </span>

                                                    @endif

                                                </td>

                                            </tr>

                                        @endforeach

                                    </tbody>

                                </table>

                            </div>


                            <div class="results-bulk-actions">

                                <div class="results-bulk-help">

                                    Captura únicamente las
                                    calificaciones disponibles
                                    en el ANEXO E.

                                    <br>

                                    Una casilla vacía permanece
                                    pendiente y no se registra
                                    como calificación 0.

                                </div>


                                <button
                                    type="submit"
                                    class="results-bulk-button"
                                >
                                    Guardar calificaciones
                                </button>

                            </div>

                        </form>

                    @endif

                </div>

            @endforeach


        @else

            <div class="empty-state">
                No hay cursos programados.
            </div>

        @endif

    </div>
</div>

    @endif
    @if (!$modoCursos)
{{-- Gestion del instructor vinculada exclusivamente a este grupo. --}}
<section id="gestion-instructores" style="scroll-margin-top: 24px; margin-top: 32px;">
    @include('grupos._estilos_instructores')
    <div class="card detail-card">
        <div class="card-title">Instructores del grupo actual</div>
        <p class="section-help" style="margin-top:0">
            Grupo <strong>{{ $grupo->codigo }}</strong>.
            Consulta el instructor asignado o la primera opción disponible.
            Las opciones administrativas permanecen ocultas hasta que decidas cambiarlas.
        </p>
        @foreach ($grupo->cursosProgramados as $cursoProgramado)
            @php
                $opcionesCurso = $instructoresDisponiblesPorCurso->get($cursoProgramado->id, collect());
                $primeroDisponible = $opcionesCurso->first();
            @endphp
            <div style="padding:12px 0;border-top:1px solid #e5e7eb;">
                <strong>{{ $cursoProgramado->curso?->nombre ?? 'Curso programado' }}</strong>
                <div style="font-size:13px;margin-top:5px;">
                    @if ($cursoProgramado->instructor)
                        <span style="color:#166534;font-weight:700">Asignado: {{ $cursoProgramado->instructor->nombre }}</span>
                    @elseif ($primeroDisponible)
                        <span>Opción disponible: <strong>{{ $primeroDisponible->nombre }}</strong></span>
                        <span style="color:#92400e">(pendiente de confirmar)</span>
                    @else
                        <span style="color:#92400e">Aún no hay instructor elegible y disponible confirmado</span>
                    @endif
                </div>
            </div>
        @endforeach
        <button type="button" class="btn btn-secondary"
            id="pisapp-toggle-instructores" aria-expanded="false"
            aria-controls="pisapp-instructores-avanzado"
            style="margin-top:12px">Cambiar instructor / revisar horarios</button>
    </div>
    <div id="pisapp-instructores-avanzado" hidden>
        @include('grupos._propuesta_confirmacion')
        @include('grupos._gestion_instructores')
    </div>
</section>

{{-- Conserva el botón Continuar existente, pero lo dirige al cierre del flujo. --}}
@if ($asignacionCompleta ?? false)
<script>
document.addEventListener('DOMContentLoaded', function () {
    var contenedor = document.getElementById('gestion-instructores');
    if (!contenedor) return;
    contenedor.querySelectorAll('a').forEach(function (enlace) {
        if (enlace.textContent.trim().toLowerCase() === 'continuar') {
            enlace.href = @json(route('grupos.show', $grupo) . '?finalizado=1');
        }
    });
});
</script>
@endif
    @endif

@endsection


@push('scripts')

<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const buscador =
            document.getElementById(
                'buscar-candidato'
            );

        const candidatos =
            document.querySelectorAll(
                '.candidate-item'
            );

        const checkboxes =
            document.querySelectorAll(
                '.candidate-checkbox'
            );

        const contador =
            document.getElementById(
                'contador-seleccionados'
            );

        const lugaresDisponibles =
            {{ $lugaresDisponibles }};


        function seleccionadosActuales() {

            return document.querySelectorAll(
                '.candidate-checkbox:checked'
            ).length;
        }


        function actualizarContador() {

            if (!contador) {
                return;
            }

            const cantidad =
                seleccionadosActuales();

            contador.textContent =
                cantidad
                + (
                    cantidad === 1
                        ? ' seleccionado'
                        : ' seleccionados'
                )
                + ' de '
                + lugaresDisponibles
                + ' disponibles';
        }


        checkboxes.forEach(
            function (checkbox) {

                checkbox.addEventListener(
                    'change',
                    function () {

                        if (
                            seleccionadosActuales()
                            > lugaresDisponibles
                        ) {

                            checkbox.checked = false;

                            alert(
                                'Solo hay '
                                + lugaresDisponibles
                                + ' lugar(es) disponible(s) en el grupo.'
                            );
                        }

                        actualizarContador();
                        if (soloMarcados && soloMarcados.checked) filtrarCandidatos();
                    }
                );
            }
        );


        const filtroVigencia = document.getElementById('filtro-vigencia-candidatos');
        const filtroPerfil = document.getElementById('filtro-perfil-candidatos');
        const mensajeSinCandidatos = document.getElementById('sin-candidatos-filtro');

        function filtrarCandidatos() {
            const texto = buscador ? buscador.value.trim().toLowerCase() : '';
            const perfilSeleccionado = filtroPerfil ? filtroPerfil.value : 'todos';
            const vigenciaSeleccionada = filtroVigencia ? filtroVigencia.value : 'todos';
            let visibles = 0;

            candidatos.forEach(function (candidato) {
                const contenido = (candidato.dataset.search || '').toLowerCase();
                const mismoPerfil = candidato.dataset.perfilGrupo === 'coincidente';
                const coincideFiltro = perfilSeleccionado === 'todos'
                    || (perfilSeleccionado === 'coincidentes' && mismoPerfil)
                    || (perfilSeleccionado === 'otros' && !mismoPerfil);
                const estadosVigencia = (candidato.dataset.estadosVigencia || '').split(',');
                const coincideVigencia = vigenciaSeleccionada === 'todos'
                    || estadosVigencia.includes(vigenciaSeleccionada);
                const checkActual = candidato.querySelector('.candidate-checkbox');
                const coincideMarcados = !soloMarcados || !soloMarcados.checked || (checkActual && checkActual.checked);
                const mostrar = contenido.includes(texto) && coincideFiltro && coincideVigencia && coincideMarcados;
                candidato.style.display = mostrar ? '' : 'none';
                if (mostrar) visibles++;
            });

            if (mensajeSinCandidatos) {
                mensajeSinCandidatos.style.display = visibles === 0 ? 'block' : 'none';
            }
        }

        if (buscador) buscador.addEventListener('input', filtrarCandidatos);
        if (filtroPerfil) filtroPerfil.addEventListener('change', filtrarCandidatos);
        if (filtroVigencia) filtroVigencia.addEventListener('change', filtrarCandidatos);

        const botonAuto = document.getElementById('auto-seleccionar-candidatos');
        const botonLimpiar = document.getElementById('limpiar-candidatos');
        const soloMarcados = document.getElementById('solo-candidatos-marcados');
        const avisoAuto = document.getElementById('aviso-preseleccion');
        const formularioInscripcion = document.getElementById('form-participantes');
        const modalidadAuto = @json(($esGrupoInicial ?? false) ? 'INI' : (($esGrupoRecurrente ?? false) ? 'REC' : 'OTRA'));
        const huboSeleccionPrevia = @json(old('personas') !== null);

        function seleccionables() {
            return Array.from(candidatos).filter(function (tarjeta) {
                const check = tarjeta.querySelector('.candidate-checkbox');
                if (!check || check.disabled || tarjeta.dataset.perfilGrupo !== 'coincidente') return false;
                // Solo modalidades para las que el controlador ya evaluó TODO el programa.
                return modalidadAuto === 'INI' || modalidadAuto === 'REC';
            });
        }
        function prelacion(tarjeta) {
            const estados = (tarjeta.dataset.estadosVigencia || '').split(',');
            if (modalidadAuto === 'REC') return estados.includes('proximo') ? 0 : 1;
            if (modalidadAuto === 'INI') return estados.includes('vencido') ? 0 : 1;
            return 2;
        }
        function preseleccionar() {
            checkboxes.forEach(function (c) {c.checked = false;});
            const tarjetas = seleccionables().sort(function(a,b){return prelacion(a)-prelacion(b);});
            const cantidad = Math.min(lugaresDisponibles, tarjetas.length);
            tarjetas.slice(0,cantidad).forEach(function (tarjeta) {
                tarjeta.querySelector('.candidate-checkbox').checked = true;
            });
            actualizarContador();
            filtrarCandidatos();
            if(avisoAuto) avisoAuto.textContent = cantidad
                ? 'Se marcaron '+cantidad+' personas compatibles con el perfil y el plan. Es una propuesta provisional; puedes quitar o cambiar marcas. Nadie ha sido inscrito.'
                : 'No hay candidatos comprobados automáticamente para esta modalidad. No se seleccionó a nadie.';
        }
        if (botonAuto) botonAuto.addEventListener('click',preseleccionar);
        if (botonLimpiar) botonLimpiar.addEventListener('click',function(){
            checkboxes.forEach(function(c){c.checked=false;});
            actualizarContador(); filtrarCandidatos();
            if(avisoAuto) avisoAuto.textContent='Marcas retiradas. No se ha guardado ninguna inscripción.';
        });
        if (soloMarcados) soloMarcados.addEventListener('change',filtrarCandidatos);
        if(formularioInscripcion) formularioInscripcion.addEventListener('submit',function(e){
            const n=seleccionadosActuales();
            if(n===0){ e.preventDefault(); alert('No hay participantes seleccionados.'); return; }
            if(!window.confirm('Confirmar la inscripción de '+n+' persona(s) al grupo actual? El servidor validará nuevamente los requisitos.')){
                e.preventDefault();
            }
        });

        filtrarCandidatos();
        // Si Laravel recuperó una selección por errores del formulario, respetarla.
        // Solo se preselecciona por defecto cuando TODO el plan ya pasó el filtro del controlador.
        if (!huboSeleccionPrevia && (modalidadAuto === 'INI' || modalidadAuto === 'REC')) {
            preseleccionar();
        } else {
            actualizarContador();
            if (modalidadAuto === 'OTRA' && avisoAuto) {
                avisoAuto.textContent = 'Esta modalidad no tiene validación automática del plan. Selecciona las personas manualmente y revisa sus requisitos.';
            }
        }
    }
);

</script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const button=document.getElementById('pisapp-toggle-instructores');
    const panel=document.getElementById('pisapp-instructores-avanzado');
    if (!button || !panel) return;
    const show=function(){panel.hidden=false;button.setAttribute('aria-expanded','true');button.textContent='Ocultar opciones avanzadas';};
    button.addEventListener('click',function(){
        if(panel.hidden) show();
        else {panel.hidden=true;button.setAttribute('aria-expanded','false');button.textContent='Cambiar instructor / revisar horarios';}
    });
    if(window.location.hash && window.location.hash !== '#gestion-instructores') {
        const target=document.getElementById(window.location.hash.substring(1));
        if(target && panel.contains(target)) show();
    }
});
</script>
<script>
// Vista simplificada: los formularios administrativos siguen existiendo,
// pero no distraen de la asignación automática y el instructor actual.
document.addEventListener('DOMContentLoaded', function () {
    var modulo = document.getElementById('gestion-instructores');
    if (!modulo) return;
    function plegar(elemento, rotulo) {
        if (!elemento || elemento.closest('details.pisapp-opciones-instructor')) return;
        var padre = elemento.parentNode;
        var detalle = document.createElement('details');
        detalle.className = 'pisapp-opciones-instructor';
        detalle.style.margin = '8px 0';
        var resumen = document.createElement('summary');
        resumen.textContent = rotulo;
        resumen.style.cssText = 'cursor:pointer;font-weight:700;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;';
        padre.insertBefore(detalle, elemento);
        detalle.appendChild(resumen);
        detalle.appendChild(elemento);
    }
    modulo.querySelectorAll('.registered-instructors').forEach(function (panel) {
        plegar(panel, 'Administración avanzada: instructores y habilitaciones');
    });
    modulo.querySelectorAll('td.instructor-cell').forEach(function (celda) {
        var forma = celda.querySelector('form.instructor-form');
        if (!forma) return;
        var asignado = celda.querySelector('.assigned');
        plegar(forma, asignado ? 'Cambiar instructor' : 'Elegir instructor manualmente');
    });
});
</script>

@endpush
