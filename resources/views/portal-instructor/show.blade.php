
@extends('portal-instructor.layout')

@section(
    'title',
    'PISApp - ' .
    ($cursoProgramado->curso?->nombre ?? 'Curso')
)

@push('styles')
<style>
    .back-row {
        margin-bottom: 18px;
    }

    .course-header-card {
        padding: 22px;
        margin-bottom: 22px;
    }

    .course-header-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
    }

    .course-title {
        margin: 0 0 6px;
        color: #17233c;
        font-size: 21px;
    }

    .course-subtitle {
        margin: 0;
        color: #6b7280;
        font-size: 13px;
    }

    .info-grid {
        margin-top: 22px;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .info-label {
        margin-bottom: 5px;
        color: #9ca3af;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .info-value {
        color: #374151;
        font-size: 13px;
        font-weight: 700;
    }

    .section-card {
        padding: 22px;
        margin-bottom: 22px;
    }

    .section-title {
        margin: 0 0 18px;
        color: #17233c;
        font-size: 17px;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .portal-course-table {
        width: 100%;
        border-collapse: collapse;
    }

    .portal-course-table th,
    .portal-course-table td {
        padding: 11px 12px;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: middle;
        text-align: left;
        font-size: 12px;
    }

    .portal-course-table th {
        background: #f9fafb;
        color: #4b5563;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .portal-course-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .participant-name {
        color: #1f2937;
        font-weight: 700;
    }

    .notice {
        padding: 14px 16px;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        background: #eff6ff;
        color: #1e40af;
        font-size: 12px;
        line-height: 1.5;
    }

    .notice-warning {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }

    .notice-success {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #065f46;
    }

    .notice-error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
        margin-bottom: 18px;
    }

    .grade-input,
    .observation-input {
        width: 100%;
        padding: 9px 10px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        background: #ffffff;
        color: #1f2937;
        font: inherit;
        box-sizing: border-box;
    }

    .grade-input {
        min-width: 85px;
        max-width: 115px;
    }

    .observation-input {
        min-width: 190px;
        resize: vertical;
    }

    .grade-input:focus,
    .observation-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
    }

    .grade-input:disabled,
    .observation-input:disabled {
        background: #f3f4f6;
        color: #9ca3af;
        cursor: not-allowed;
    }

    .grade-hint {
        margin-top: 5px;
        font-size: 10px;
        color: #6b7280;
    }

    .save-row {
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
    }

    .save-description {
        color: #6b7280;
        font-size: 12px;
        max-width: 580px;
        line-height: 1.5;
    }

    .save-button {
        padding: 12px 20px;
        border: 0;
        border-radius: 8px;
        background: #2563eb;
        color: white;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    .save-button:hover {
        background: #1d4ed8;
    }

    .result-pending {
        color: #92400e;
        font-weight: 700;
    }

    .result-pass {
        color: #047857;
        font-weight: 700;
    }

    .result-fail {
        color: #b91c1c;
        font-weight: 700;
    }

    @media (max-width: 900px) {
        .info-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 560px) {
        .course-header-top {
            flex-direction: column;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .save-row {
            align-items: stretch;
        }

        .save-button {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | Estado y permisos de captura
    |--------------------------------------------------------------------------
    |
    | La captura depende de la fecha de término y,
    | cuando es el último día, también de la hora
    | de finalización de las sesiones.
    |
    | El controlador vuelve a validar estas reglas.
    |
    */

    $ahora = now();
    $hoy = today();

    $fechaInicio = $cursoProgramado->fecha_inicio;
    $fechaFin = $cursoProgramado->fecha_fin;

    $fechaFinDia = $fechaFin
        ? \Illuminate\Support\Carbon::parse(
            $fechaFin
        )->startOfDay()
        : null;

    /*
    |--------------------------------------------------------------------------
    | Determinar estado de captura
    |--------------------------------------------------------------------------
    */

    $puedeCapturar = false;

    $mensajeBloqueo =
        'Las calificaciones solamente pueden registrarse cuando el curso haya finalizado.';

    $ultimaFinalizacion = null;

    if (!$fechaFinDia) {

        $mensajeBloqueo =
            'Este curso todavía no tiene una fecha de finalización definida.';

    } elseif ($fechaFinDia->isBefore($hoy)) {

        /*
         * La fecha de término ya pasó.
         */
        $puedeCapturar = true;

    } elseif ($fechaFinDia->isAfter($hoy)) {

        /*
         * El curso termina en una fecha futura.
         */
        $mensajeBloqueo =
            'El curso todavía no llega a su fecha de finalización.';

    } else {

        /*
        |--------------------------------------------------------------------------
        | Hoy es el último día del curso
        |--------------------------------------------------------------------------
        |
        | Se comprueban todas las sesiones que tienen
        | la misma fecha de finalización del curso.
        |
        */

        $fechaFinTexto = $fechaFinDia->toDateString();

        $sesionesUltimoDia = $cursoProgramado
            ->sesiones
            ->filter(function ($sesion) use ($fechaFinTexto) {

                if (!$sesion->fecha) {
                    return false;
                }

                return \Illuminate\Support\Carbon::parse(
                    $sesion->fecha
                )->toDateString() === $fechaFinTexto;

            });

        if ($sesionesUltimoDia->isEmpty()) {

            $mensajeBloqueo =
                'No se encontró el horario de finalización del último día. '
                . 'La captura estará disponible al día siguiente.';

        } else {

            $horarioCompleto = true;

            foreach ($sesionesUltimoDia as $sesion) {

                if (!$sesion->hora_fin) {
                    $horarioCompleto = false;
                    break;
                }

                $horaFin = substr(
                    (string) $sesion->hora_fin,
                    0,
                    8
                );

                $fechaHoraFin =
                    \Illuminate\Support\Carbon::parse(
                        $fechaFinTexto . ' ' . $horaFin,
                        config('app.timezone')
                    );

                if (
                    $ultimaFinalizacion === null
                    || $fechaHoraFin->isAfter(
                        $ultimaFinalizacion
                    )
                ) {
                    $ultimaFinalizacion = $fechaHoraFin;
                }
            }

            if (!$horarioCompleto) {

                $mensajeBloqueo =
                    'Una sesión del último día no tiene hora de término definida.';

            } elseif (
                $ultimaFinalizacion !== null
                && !$ahora->isBefore($ultimaFinalizacion)
            ) {

                /*
                 * La última sesión ya terminó.
                 */
                $puedeCapturar = true;

            } elseif ($ultimaFinalizacion !== null) {

                $mensajeBloqueo =
                    'La captura estará disponible cuando '
                    . 'finalice la última sesión del curso, a las '
                    . $ultimaFinalizacion->format('H:i')
                    . '.';
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Estado del curso
    |--------------------------------------------------------------------------
    */

    $cursoFinalizado =
        (bool) $puedeCapturar;

    $cursoEnProgreso =
        $fechaInicio
        && $fechaFin
        && $hoy->betweenIncluded(
            $fechaInicio,
            $fechaFin
        );

    /*
    |--------------------------------------------------------------------------
    | Ordenar participantes
    |--------------------------------------------------------------------------
    */

    $inscripcionesOrdenadas = $cursoProgramado
        ->inscripciones
        ->sortBy(function ($inscripcion) {

            return $inscripcion
                    ->persona
                    ?->nombre_alfabetico
                ?? $inscripcion
                    ->persona
                    ?->nombre_completo
                ?? '';

        })
        ->values();

@endphp

{{-- REGRESAR --}}

<div class="back-row">

    <a
        href="{{ route('portal-instructor.index') }}"
        class="button button-secondary"
    >
        ← Volver a mis cursos
    </a>

</div>

{{-- ENCABEZADO --}}

<div class="card course-header-card">

    <div class="course-header-top">

        <div>

            <h1 class="course-title">
                {{
                    $cursoProgramado
                        ->curso
                        ?->nombre
                    ?? 'Curso no disponible'
                }}
            </h1>

            <p class="course-subtitle">
                Grupo:

                <strong>
                    {{
                        $cursoProgramado
                            ->grupo
                            ?->codigo
                        ?? '—'
                    }}
                </strong>
            </p>

        </div>

        @if ($cursoFinalizado)

            <span class="badge badge-gray">
                Finalizado
            </span>

        @elseif ($cursoEnProgreso)

            <span class="badge badge-success">
                En curso
            </span>

        @else

            <span class="badge badge-info">
                Programado
            </span>

        @endif

    </div>

    <div class="info-grid">

        <div>

            <div class="info-label">
                Instructor
            </div>

            <div class="info-value">
                {{ $instructor->nombre }}
            </div>

        </div>

        <div>

            <div class="info-label">
                Fecha de inicio
            </div>

            <div class="info-value">
                {{ $fechaInicio?->format('d/m/Y') ?? '—' }}
            </div>

        </div>

        <div>

            <div class="info-label">
                Fecha de término
            </div>

            <div class="info-value">
                {{ $fechaFin?->format('d/m/Y') ?? '—' }}
            </div>

        </div>

        <div>

            <div class="info-label">
                Participantes
            </div>

            <div class="info-value">
                {{ $inscripcionesOrdenadas->count() }}
            </div>

        </div>

    </div>

</div>

{{-- HORARIOS --}}

<div class="card section-card">

    <h2 class="section-title">
        Horario
    </h2>

    @if ($cursoProgramado->sesiones->isNotEmpty())

        <div class="table-wrapper">

            <table class="portal-course-table">

                <thead>

                    <tr>
                        <th>Fecha</th>
                        <th>Hora de inicio</th>
                        <th>Hora de término</th>
                        <th>Lugar</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach (
                        $cursoProgramado
                            ->sesiones
                            ->sortBy([
                                ['fecha', 'asc'],
                                ['hora_inicio', 'asc'],
                            ])
                        as $sesion
                    )

                        <tr>

                            <td>
                                {{
                                    $sesion
                                        ->fecha
                                        ?->format('d/m/Y')
                                    ?? '—'
                                }}
                            </td>

                            <td>
                                {{
                                    $sesion->hora_inicio
                                        ? substr(
                                            $sesion->hora_inicio,
                                            0,
                                            5
                                        )
                                        : '—'
                                }}
                            </td>

                            <td>
                                {{
                                    $sesion->hora_fin
                                        ? substr(
                                            $sesion->hora_fin,
                                            0,
                                            5
                                        )
                                        : '—'
                                }}
                            </td>

                            <td>
                                {{ $sesion->lugar ?? '—' }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @else

        <div class="empty-state">
            Este curso todavía no tiene sesiones registradas.
        </div>

    @endif

</div>

{{-- PARTICIPANTES Y CALIFICACIONES --}}

<div class="card section-card">

    <h2 class="section-title">
        Participantes y calificaciones
    </h2>

    {{-- ESTADO DE CAPTURA --}}

    @if ($puedeCapturar)

        <div class="notice notice-success">

            <strong>
                Captura habilitada.
            </strong>

            El curso ya finalizó y puedes registrar
            las calificaciones de los participantes elegibles.

            El sistema calculará automáticamente
            la acreditación y la vigencia aplicable.

        </div>

    @else

        <div class="notice notice-warning">

            <strong>
                Captura bloqueada.
            </strong>

            {{ $mensajeBloqueo }}

            @if ($fechaFin)

                Fecha de término:

                <strong>
                    {{ $fechaFin->format('d/m/Y') }}
                </strong>.

            @endif

            Por ahora puedes consultar los participantes
            y sus resultados existentes.

        </div>

    @endif

    {{-- ERRORES DE VALIDACIÓN --}}

    @if ($errors->any())

        <div
            class="notice notice-error"
            style="margin-top:18px;"
        >

            <strong>
                No se pudieron guardar las calificaciones:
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

    <div style="height:18px;"></div>

    @if ($inscripcionesOrdenadas->isNotEmpty())

        <form
            method="POST"
            action="{{ route(
                'portal-instructor.calificaciones.store',
                $cursoProgramado
            ) }}"
        >

            @csrf

            <div class="table-wrapper">

                <table class="portal-course-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Participante</th>
                            <th>Estado</th>
                            <th>Calificación</th>
                            <th>Resultado</th>

                            @if ($puedeCapturar)
                                <th>Observaciones</th>
                            @endif

                        </tr>

                    </thead>

                    <tbody>

                        @foreach (
                            $inscripcionesOrdenadas
                            as $indice => $inscripcion
                        )

                            @php

                                $resultado =
                                    $inscripcion->resultado;

                                $cancelada =
                                    $inscripcion->estado === 'cancelada';

                                $elegible =
                                    (bool) $inscripcion->elegible;

                                $filaEditable =
                                    $puedeCapturar
                                    && !$cancelada
                                    && $elegible;

                                $calificacionExistente =
                                    $resultado?->calificacion_final;

                                $observacionExistente =
                                    $resultado?->observaciones;

                                $nombreParticipante =
                                    $inscripcion
                                        ->persona
                                        ?->nombre_alfabetico
                                    ?? $inscripcion
                                        ->persona
                                        ?->nombre_completo
                                    ?? 'Persona no disponible';

                                $campoCalificacion =
                                    'calificaciones.'
                                    . $inscripcion->id
                                    . '.calificacion';

                                $campoObservaciones =
                                    'calificaciones.'
                                    . $inscripcion->id
                                    . '.observaciones';

                                $valorCalificacion = old(
                                    $campoCalificacion,
                                    $calificacionExistente
                                );

                                $valorObservaciones = old(
                                    $campoObservaciones,
                                    $observacionExistente
                                );

                            @endphp

                            <tr>

                                <td>
                                    {{ $indice + 1 }}
                                </td>

                                <td>

                                    <div class="participant-name">
                                        {{ $nombreParticipante }}
                                    </div>

                                    @if (!$elegible)

                                        <div class="grade-hint">
                                            No elegible
                                        </div>

                                    @endif

                                </td>

                                <td>

                                    @if ($cancelada)

                                        <span class="badge badge-gray">
                                            Cancelada
                                        </span>

                                    @else

                                        <span class="badge badge-info">
                                            {{
                                                ucfirst(
                                                    $inscripcion->estado
                                                    ?? 'activa'
                                                )
                                            }}
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    @if ($filaEditable)

                                        <input
                                            type="number"
                                            name="calificaciones[{{ $inscripcion->id }}][calificacion]"
                                            class="grade-input"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            value="{{ $valorCalificacion }}"
                                            placeholder="0 - 100"
                                            aria-label="Calificación de {{ $nombreParticipante }}"
                                        >

                                    @elseif ($calificacionExistente !== null)

                                        <strong>
                                            {{
                                                number_format(
                                                    (float) $calificacionExistente,
                                                    2
                                                )
                                            }}
                                        </strong>

                                    @else

                                        —

                                    @endif

                                </td>

                                <td>

                                    @if (!$resultado)

                                        <span class="badge badge-warning">
                                            Pendiente
                                        </span>

                                    @elseif ($resultado->acreditado)

                                        <span class="result-pass">
                                            Acreditado
                                        </span>

                                    @else

                                        <span class="result-fail">
                                            No acreditado
                                        </span>

                                    @endif

                                </td>

                                @if ($puedeCapturar)

                                    <td>

                                        @if ($filaEditable)

                                            <textarea
                                                name="calificaciones[{{ $inscripcion->id }}][observaciones]"
                                                class="observation-input"
                                                rows="2"
                                                maxlength="1000"
                                                placeholder="Observaciones opcionales"
                                                aria-label="Observaciones de {{ $nombreParticipante }}"
                                            >{{ $valorObservaciones }}</textarea>

                                        @else

                                            {{
                                                $observacionExistente
                                                ?? '—'
                                            }}

                                        @endif

                                    </td>

                                @endif

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- GUARDAR CALIFICACIONES --}}

            @if (
                $puedeCapturar
                && $inscripcionesOrdenadas->contains(
                    fn ($inscripcion) =>
                        $inscripcion->estado !== 'cancelada'
                        && (bool) $inscripcion->elegible
                )
            )

                <div class="save-row">

                    <div class="save-description">

                        Puedes capturar una o varias calificaciones.

                        Los campos vacíos no se guardarán.

                        Al guardar, el sistema actualizará
                        los resultados de las inscripciones
                        capturadas y calculará sus acreditaciones.

                    </div>

                    <button
                        type="submit"
                        class="save-button"
                        onclick="return confirm('¿Confirmas que deseas guardar las calificaciones capturadas?');"
                    >
                        Guardar calificaciones
                    </button>

                </div>

            @endif

        </form>

    @else

        <div class="empty-state">
            Este curso no tiene participantes inscritos.
        </div>

    @endif

</div>

@endsection
