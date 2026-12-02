@extends('layouts.app')

@section('title', 'PISApp - Asignación de instructores')
@section('page-title', 'Asignación de instructores')

@push('styles')
<style>
.instructores-modulo {
    max-width: 1400px;
    margin: 0 auto;
}

.instructores-modulo .page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 24px;
}

.instructores-modulo .page-header h2 {
    margin: 0 0 6px;
    color: #17233c;
}

.instructores-modulo .page-header p {
    margin: 0;
    color: #6b7280;
}

.instructores-modulo .card {
    padding: 22px;
    margin-bottom: 22px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    background: #ffffff;
}

.instructores-modulo .info-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.instructores-modulo .info-item {
    padding: 14px;
    border-radius: 8px;
    background: #f8fafc;
}

.instructores-modulo .info-label {
    display: block;
    margin-bottom: 5px;
    color: #6b7280;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.instructores-modulo .info-value {
    color: #17233c;
    font-size: 14px;
    font-weight: 700;
}

.instructores-modulo .progress-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-top: 20px;
}

.instructores-modulo .progress-wrap {
    padding: 14px;
    border-radius: 8px;
    background: #f8fafc;
}

.instructores-modulo .progress-text {
    margin-bottom: 8px;
    color: #374151;
    font-size: 14px;
    font-weight: 700;
}

.instructores-modulo .progress {
    width: 100%;
    height: 12px;
    overflow: hidden;
    border-radius: 999px;
    background: #e5e7eb;
}

.instructores-modulo .progress-bar {
    height: 100%;
    background: #17233c;
}

.instructores-modulo .progress-bar.success {
    background: #166534;
}

.instructores-modulo .table-wrap {
    width: 100%;
    overflow-x: auto;
}

.instructores-modulo table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.instructores-modulo th {
    padding: 12px;
    border-bottom: 1px solid #d1d5db;
    color: #374151;
    font-size: 12px;
    text-align: left;
    text-transform: uppercase;
}

.instructores-modulo td {
    padding: 14px 12px;
    border-bottom: 1px solid #eef0f3;
    color: #374151;
    font-size: 14px;
    vertical-align: top;
}

.instructores-modulo .curso-nombre {
    min-width: 190px;
    color: #17233c;
    font-weight: 700;
}

.instructores-modulo .fecha-rango {
    min-width: 145px;
    white-space: nowrap;
}

.instructores-modulo .horario-cell {
    min-width: 330px;
}

.instructores-modulo .instructor-cell {
    min-width: 300px;
}

.instructores-modulo .duracion-curso {
    margin-top: 10px;
    padding: 9px;
    border-radius: 7px;
    background: #f0fdf4;
    color: #166534;
    font-size: 12px;
    font-weight: 600;
}

.instructores-modulo .duracion-pendiente {
    margin-top: 10px;
    color: #92400e;
    font-size: 12px;
}

.instructores-modulo .schedule-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.instructores-modulo .schedule-day {
    display: grid;
    grid-template-columns: 105px 1fr 1fr;
    align-items: center;
    gap: 8px;
    padding: 9px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f8fafc;
}

.instructores-modulo .schedule-date {
    color: #374151;
    font-size: 12px;
    font-weight: 700;
}

.instructores-modulo .time-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.instructores-modulo .time-group label {
    color: #6b7280;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
}

.instructores-modulo input[type="time"] {
    width: 100%;
    box-sizing: border-box;
    padding: 8px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
}

.instructores-modulo .schedule-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 2px;
}

.instructores-modulo .schedule-status {
    margin-bottom: 8px;
    color: #166534;
    font-size: 12px;
    font-weight: 700;
}

.instructores-modulo .schedule-warning {
    margin-top: 8px;
    padding: 10px;
    border-radius: 7px;
    background: #fffbeb;
    color: #92400e;
    font-size: 12px;
    line-height: 1.5;
}

.instructores-modulo .schedule-proposal {
    padding: 10px;
    border-radius: 7px;
    background: #eff6ff;
    color: #1e40af;
    font-size: 12px;
    line-height: 1.5;
}

.instructores-modulo .assigned {
    margin-bottom: 8px;
    color: #166534;
    font-size: 13px;
    font-weight: 700;
}

.instructores-modulo .no-instructor {
    color: #92400e;
    font-size: 13px;
    font-weight: 600;
}

.instructores-modulo .waiting-schedule {
    display: inline-block;
    padding: 8px 10px;
    border-radius: 7px;
    background: #fef3c7;
    color: #92400e;
    font-size: 12px;
    font-weight: 700;
}

.instructores-modulo .instructor-form {
    display: flex;
    align-items: center;
    gap: 8px;
}

.instructores-modulo select {
    min-width: 220px;
    padding: 9px 10px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #ffffff;
    color: #1f2937;
}

.instructores-modulo .btn {
    display: inline-block;
    padding: 9px 14px;
    border: 0;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.instructores-modulo .btn-primary {
    background: #17233c;
    color: #ffffff;
}

.instructores-modulo .btn-secondary {
    background: #e5e7eb;
    color: #374151;
}

.instructores-modulo .btn-success {
    background: #166534;
    color: #ffffff;
}

.instructores-modulo .btn-warning {
    background: #d97706;
    color: #ffffff;
}

.instructores-modulo .actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 24px;
}

.instructores-modulo .success-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    background: #f0fdf4;
    color: #166534;
}

.instructores-modulo .warning-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #fde68a;
    border-radius: 8px;
    background: #fffbeb;
    color: #92400e;
}

.instructores-modulo .error-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fef2f2;
    color: #991b1b;
}

.instructores-modulo .error-box ul {
    margin: 8px 0 0 20px;
    padding: 0;
}

.instructores-modulo .help-box {
    margin-bottom: 20px;
    padding: 14px 16px;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    background: #eff6ff;
    color: #1e40af;
    font-size: 13px;
    line-height: 1.55;
}

/*
 * NUEVO:
 * Mostrar instructores registrados sin confundirlos
 * con aquellos habilitados para recibir asignaciones.
 */
.instructores-modulo .registered-instructors {
    margin-bottom: 14px;
    padding: 12px;
    border: 1px solid #dbeafe;
    border-radius: 8px;
    background: #f8fbff;
}

.instructores-modulo .registered-title {
    margin-bottom: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #17233c;
}

.instructores-modulo .registered-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    border-top: 1px solid #e5e7eb;
    font-size: 13px;
}

.instructores-modulo .registered-item:first-of-type {
    border-top: 0;
}

.instructores-modulo .registered-name {
    color: #17233c;
    font-weight: 600;
}

.instructores-modulo .registered-label {
    padding: 4px 7px;
    border-radius: 6px;
    background: #e0e7ff;
    color: #3730a3;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.instructores-modulo .registered-label.available {
    background: #dcfce7;
    color: #166534;
}

.instructores-modulo .registered-description {
    margin-top: 7px;
    color: #64748b;
    font-size: 11px;
    line-height: 1.5;
}

@media (max-width: 900px) {
    .instructores-modulo .info-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .instructores-modulo .progress-grid {
        grid-template-columns: 1fr;
    }

    .instructores-modulo .instructor-form {
        flex-direction: column;
        align-items: stretch;
    }

    .instructores-modulo select {
        min-width: 0;
        width: 100%;
    }

    .instructores-modulo .schedule-day {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .instructores-modulo .info-grid {
        grid-template-columns: 1fr;
    }

    .instructores-modulo .page-header {
        flex-direction: column;
    }

    .instructores-modulo .actions {
        flex-direction: column;
        align-items: stretch;
    }

    .instructores-modulo .actions .btn {
        text-align: center;
    }

    .instructores-modulo .registered-item {
        flex-wrap: wrap;
    }
}
</style>
@endpush

@section('content')

@php
    /*
     * NUEVO:
     * Consultar una sola vez las relaciones activas
     * entre instructores y los cursos del grupo.
     *
     * Este listado es informativo. No concede
     * autorizaciones ni modifica registros.
     */
    $idsCursosGrupo = $grupo->cursosProgramados
        ->pluck('curso_id')
        ->filter()
        ->unique()
        ->values()
        ->all();

    $relacionesInstructores = collect();

    if (!empty($idsCursosGrupo)) {
        $relacionesInstructores = \Illuminate\Support\Facades\DB::table(
            'instructor_curso'
        )
            ->whereIn('curso_id', $idsCursosGrupo)
            ->where('activo', 1)
            ->get([
                'curso_id',
                'instructor_id',
            ]);
    }

    $idsInstructoresRegistrados = $relacionesInstructores
        ->pluck('instructor_id')
        ->unique()
        ->values()
        ->all();

    $catalogoInstructores = collect();

    if (!empty($idsInstructoresRegistrados)) {
        $catalogoInstructores = \App\Models\Instructor::query()
            ->with('persona')
            ->where('activo', true)
            ->whereIn('id', $idsInstructoresRegistrados)
            ->get()
            ->keyBy('id');
    }

    $instructoresRegistradosPorCurso = $relacionesInstructores
        ->groupBy('curso_id')
        ->map(function ($relaciones) use ($catalogoInstructores) {
            return $relaciones
                ->map(function ($relacion) use ($catalogoInstructores) {
                    return $catalogoInstructores->get(
                        (int) $relacion->instructor_id
                    );
                })
                ->filter()
                ->unique('id')
                ->sortBy(function ($instructor) {
                    return mb_strtolower(
                        (string) $instructor->nombre
                    );
                })
                ->values();
        });
@endphp

<div class="instructores-modulo">

    {{-- MENSAJES DEL SISTEMA --}}

    @if (session('success'))
        <div class="success-box">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="error-box">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="error-box">
            <strong>Revisa la información capturada:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ENCABEZADO --}}

    <div class="page-header">
        <div>
            <h2>Asignación de instructores</h2>
            <p>
                Revisa los horarios de los cursos del grupo,
                identifica los instructores registrados
                y realiza las asignaciones correspondientes.
            </p>
        </div>

        <a
            href="{{ route('grupos.show', $grupo) }}"
            class="btn btn-secondary"
        >
            Ver detalle del grupo
        </a>
    </div>

    {{-- INFORMACIÓN DEL GRUPO --}}

    <div class="card">
        <div class="info-grid">

            <div class="info-item">
                <span class="info-label">Grupo</span>
                <span class="info-value">
                    {{ $grupo->codigo }}
                </span>
            </div>

            <div class="info-item">
                <span class="info-label">Perfil</span>
                <span class="info-value">
                    {{ $grupo->perfilGrupo?->nombre ?? 'Sin perfil' }}
                </span>
            </div>

            <div class="info-item">
                <span class="info-label">Plan</span>
                <span class="info-value">
                    {{ $grupo->planFormacion?->nombre ?? 'Sin plan' }}
                </span>
            </div>

            <div class="info-item">
                <span class="info-label">Participantes</span>
                <span class="info-value">
                    {{ $grupo->participantes->count() }}
                </span>
            </div>

        </div>

        @php
            $porcentajeHorarios = $totalCursos > 0
                ? round(($cursosConHorario / $totalCursos) * 100)
                : 0;

            $porcentajeInstructores = $totalCursos > 0
                ? round(($cursosConInstructor / $totalCursos) * 100)
                : 0;
        @endphp

        <div class="progress-grid">

            <div class="progress-wrap">
                <div class="progress-text">
                    {{ $cursosConHorario }} de {{ $totalCursos }}
                    cursos con horario registrado
                </div>

                <div class="progress">
                    <div
                        class="progress-bar"
                        style="width: {{ $porcentajeHorarios }}%;"
                    ></div>
                </div>
            </div>

            <div class="progress-wrap">
                <div class="progress-text">
                    {{ $cursosConInstructor }} de {{ $totalCursos }}
                    cursos con instructor
                </div>

                <div class="progress">
                    <div
                        class="progress-bar success"
                        style="width: {{ $porcentajeInstructores }}%;"
                    ></div>
                </div>
            </div>

        </div>
    </div>

    {{-- REGLAS Y ADVERTENCIAS --}}

    <div class="help-box">
        <strong>Planificación del grupo actual.</strong>

        <p>
            PISApp calcula propuestas para los cursos de este grupo
            utilizando las duraciones configuradas según su modalidad.
        </p>

        <p>
            Jornada provisional:
            <strong>
                {{ $jornadaPropuesta['inicio'] ?? '08:00' }}
                a
                {{ $jornadaPropuesta['fin'] ?? '16:00' }}
            </strong>.
        </p>

        <p>
            Los horarios propuestos no son definitivos.
            Los descansos aún no están definidos y podrían
            reducir el tiempo efectivo de capacitación.
            Revisa las horas antes de guardarlas.
        </p>

        <p>
            Un instructor no puede impartir dos cursos programados
            diferentes en una misma fecha, aunque sus horarios
            no se empalmen. La asignación debe cumplir
            las verificaciones de elegibilidad correspondientes.
        </p>
    </div>

    @if ($asignacionCompleta)
        <div class="success-box">
            Todos los cursos tienen sesiones registradas
            e instructor asignado.

            Esta condición no sustituye la revisión
            ni la aprobación institucional.
        </div>
    @elseif (!$horariosCompletos)
        <div class="warning-box">
            Existen cursos pendientes de horario.
            Las propuestas deben revisarse antes
            de registrar las sesiones.
        </div>
    @else
        <div class="warning-box">
            Las sesiones están registradas, pero todavía
            existen cursos sin instructor asignado.
        </div>
    @endif

    {{-- CURSOS DEL GRUPO SELECCIONADO --}}

    <div class="card">
        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>Orden</th>
                        <th>Curso</th>
                        <th>Fechas</th>
                        <th>Horario</th>
                        <th>Instructor</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($grupo->cursosProgramados as $cursoProgramado)

                        @php
                            /*
                             * Fechas y sesiones del curso.
                             */
                            $fechas = $fechasPorCurso->get(
                                $cursoProgramado->id,
                                collect()
                            );

                            $instructoresDisponibles =
                                $instructoresDisponiblesPorCurso->get(
                                    $cursoProgramado->id,
                                    collect()
                                );

                            /*
                             * NUEVO:
                             * Instructores registrados para impartir
                             * este curso, independientemente de que
                             * estén disponibles para asignación.
                             */
                            $instructoresRegistrados =
                                $instructoresRegistradosPorCurso->get(
                                    $cursoProgramado->curso_id,
                                    collect()
                                );

                            $idsDisponibles = $instructoresDisponibles
                                ->pluck('id')
                                ->map(fn ($id) => (int) $id)
                                ->all();

                            $sesionesPorFecha = $cursoProgramado
                                ->sesiones
                                ->keyBy(
                                    fn ($sesion) =>
                                        $sesion->fecha
                                            ? \Illuminate\Support\Carbon::parse(
                                                $sesion->fecha
                                            )->toDateString()
                                            : null
                                );

                            /*
                             * Propuesta automática.
                             */
                            $propuesta = ($propuestasPorCurso ?? collect())
                                ->get($cursoProgramado->id);

                            $duracionRequerida = (int) (
                                $propuesta['duracion_minutos'] ?? 0
                            );

                            $duracionTexto = $duracionRequerida > 0
                                ? sprintf(
                                    '%02d:%02d',
                                    intdiv($duracionRequerida, 60),
                                    $duracionRequerida % 60
                                )
                                : null;

                            $sesionesSugeridas = collect(
                                $propuesta['sesiones_propuestas'] ?? []
                            );

                            $problemasPropuesta = collect(
                                $propuesta['problemas'] ?? []
                            );

                            /*
                             * Validar propuesta contra duración
                             * y fechas esperadas.
                             */
                            $fechasEsperadas = $fechas
                                ->map(
                                    fn ($fecha) =>
                                        $fecha->toDateString()
                                )
                                ->sort()
                                ->values();

                            $fechasSugeridas = $sesionesSugeridas
                                ->pluck('fecha')
                                ->sort()
                                ->values();

                            $minutosSugeridos = (int)
                                $sesionesSugeridas->sum(
                                    'duracion_minutos'
                                );

                            $propuestaValida =
                                $propuesta !== null
                                && $problemasPropuesta->isEmpty()
                                && $duracionRequerida > 0
                                && $minutosSugeridos === $duracionRequerida
                                && $fechasSugeridas->all()
                                    === $fechasEsperadas->all();

                            $sesionesSugeridasPorFecha = $propuestaValida
                                ? $sesionesSugeridas->keyBy('fecha')
                                : collect();

                            /*
                             * Verificar horario registrado.
                             */
                            $horarioCompleto =
                                $fechasEsperadas->isNotEmpty()
                                && $cursoProgramado->sesiones->count()
                                    === $fechasEsperadas->count();

                            $minutosRegistrados = 0;

                            foreach (
                                $cursoProgramado->sesiones
                                as $sesionRegistrada
                            ) {
                                $fechaRegistrada =
                                    $sesionRegistrada->fecha
                                        ? \Illuminate\Support\Carbon::parse(
                                            $sesionRegistrada->fecha
                                        )->toDateString()
                                        : null;

                                $inicioRegistrado = substr(
                                    (string) $sesionRegistrada->hora_inicio,
                                    0,
                                    5
                                );

                                $finRegistrado = substr(
                                    (string) $sesionRegistrada->hora_fin,
                                    0,
                                    5
                                );

                                if (
                                    !in_array(
                                        $fechaRegistrada,
                                        $fechasEsperadas->all(),
                                        true
                                    )
                                    || !preg_match(
                                        '/^\d{2}:\d{2}$/',
                                        $inicioRegistrado
                                    )
                                    || !preg_match(
                                        '/^\d{2}:\d{2}$/',
                                        $finRegistrado
                                    )
                                ) {
                                    $horarioCompleto = false;
                                    continue;
                                }

                                [$horaI, $minutoI] = array_map(
                                    'intval',
                                    explode(':', $inicioRegistrado)
                                );

                                [$horaF, $minutoF] = array_map(
                                    'intval',
                                    explode(':', $finRegistrado)
                                );

                                $inicioEnMinutos =
                                    ($horaI * 60) + $minutoI;

                                $finEnMinutos =
                                    ($horaF * 60) + $minutoF;

                                if ($finEnMinutos <= $inicioEnMinutos) {
                                    $horarioCompleto = false;
                                    continue;
                                }

                                $minutosRegistrados +=
                                    $finEnMinutos - $inicioEnMinutos;
                            }

                            $fechasRegistradas = $cursoProgramado
                                ->sesiones
                                ->map(
                                    fn ($sesion) =>
                                        $sesion->fecha
                                            ? \Illuminate\Support\Carbon::parse(
                                                $sesion->fecha
                                            )->toDateString()
                                            : null
                                )
                                ->sort()
                                ->values();

                            $horarioCompleto =
                                $horarioCompleto
                                && $duracionRequerida > 0
                                && $fechasRegistradas->all()
                                    === $fechasEsperadas->all()
                                && $minutosRegistrados
                                    === $duracionRequerida;
                        @endphp

                        <tr>

                            {{-- ORDEN --}}

                            <td>
                                {{ $cursoProgramado->orden }}
                            </td>

                            {{-- CURSO Y DURACIÓN --}}

                            <td class="curso-nombre">
                                <div>
                                    {{
                                        $cursoProgramado->curso?->nombre
                                        ?? 'Curso no disponible'
                                    }}
                                </div>

                                @if ($duracionTexto)
                                    <div class="duracion-curso">
                                        Duración requerida:
                                        <strong>
                                            {{ $duracionTexto }} h
                                        </strong>
                                    </div>
                                @else
                                    <div class="duracion-pendiente">
                                        Duración pendiente de configurar.
                                    </div>
                                @endif
                            </td>

                            {{-- FECHAS --}}

                            <td class="fecha-rango">
                                @if (
                                    $cursoProgramado->fecha_inicio
                                    && $cursoProgramado->fecha_fin
                                )
                                    {{
                                        \Illuminate\Support\Carbon::parse(
                                            $cursoProgramado->fecha_inicio
                                        )->format('d/m/Y')
                                    }}

                                    <div>al</div>

                                    {{
                                        \Illuminate\Support\Carbon::parse(
                                            $cursoProgramado->fecha_fin
                                        )->format('d/m/Y')
                                    }}
                                @else
                                    Sin fechas
                                @endif
                            </td>

                            {{-- HORARIOS --}}

                            <td class="horario-cell">

                                @if ($fechas->isNotEmpty())

                                    @if ($horarioCompleto)
                                        <div class="schedule-status">
                                            Horario registrado.
                                            Duración coincidente.
                                        </div>
                                    @elseif (
                                        $cursoProgramado->sesiones->isNotEmpty()
                                    )
                                        <div class="schedule-warning">
                                            Las sesiones registradas no
                                            cumplen todavía todos los
                                            requisitos de duración y fechas.
                                        </div>
                                    @endif

                                    <form
                                        method="POST"
                                        action="{{
                                            route(
                                                'grupos.cursos.horario',
                                                [
                                                    'grupo' => $grupo,
                                                    'cursoProgramado' =>
                                                        $cursoProgramado,
                                                ]
                                            )
                                        }}"
                                        class="schedule-form"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        @foreach ($fechas as $indice => $fecha)

                                            @php
                                                $fechaClave =
                                                    $fecha->toDateString();

                                                $sesionActual =
                                                    $sesionesPorFecha->get(
                                                        $fechaClave
                                                    );

                                                $sesionSugerida =
                                                    $sesionesSugeridasPorFecha
                                                        ->get($fechaClave);

                                                $inicioBase = $sesionActual
                                                    ? substr(
                                                        (string) $sesionActual
                                                            ->hora_inicio,
                                                        0,
                                                        5
                                                    )
                                                    : (
                                                        $sesionSugerida[
                                                            'hora_inicio'
                                                        ] ?? ''
                                                    );

                                                $finBase = $sesionActual
                                                    ? substr(
                                                        (string) $sesionActual
                                                            ->hora_fin,
                                                        0,
                                                        5
                                                    )
                                                    : (
                                                        $sesionSugerida[
                                                            'hora_fin'
                                                        ] ?? ''
                                                    );

                                                $horaInicio = old(
                                                    "sesiones.$indice.hora_inicio",
                                                    $inicioBase
                                                );

                                                $horaFin = old(
                                                    "sesiones.$indice.hora_fin",
                                                    $finBase
                                                );
                                            @endphp

                                            <div class="schedule-day">

                                                <div class="schedule-date">
                                                    {{
                                                        $fecha->format('d/m/Y')
                                                    }}
                                                </div>

                                                <input
                                                    type="hidden"
                                                    name="sesiones[{{ $indice }}][fecha]"
                                                    value="{{ $fechaClave }}"
                                                >

                                                <div class="time-group">
                                                    <label>Entrada</label>

                                                    <input
                                                        type="time"
                                                        name="sesiones[{{ $indice }}][hora_inicio]"
                                                        value="{{ $horaInicio }}"
                                                        required
                                                    >
                                                </div>

                                                <div class="time-group">
                                                    <label>Salida</label>

                                                    <input
                                                        type="time"
                                                        name="sesiones[{{ $indice }}][hora_fin]"
                                                        value="{{ $horaFin }}"
                                                        required
                                                    >
                                                </div>

                                            </div>

                                        @endforeach

                                        @if (
                                            !$horarioCompleto
                                            && $propuestaValida
                                        )
                                            <div class="schedule-proposal">
                                                <strong>
                                                    Propuesta automática cargada.
                                                </strong>

                                                Comprueba las horas de entrada
                                                y salida antes de guardarlas.
                                                No incluye descuentos por
                                                descansos.
                                            </div>

                                        @elseif (
                                            !$horarioCompleto
                                            && $propuesta !== null
                                            && !$propuestaValida
                                        )
                                            <div class="schedule-warning">
                                                <strong>
                                                    Horario pendiente
                                                    de revisión.
                                                </strong>

                                                La propuesta no cubre
                                                completamente las condiciones
                                                del curso dentro de la
                                                jornada provisional.

                                                @foreach (
                                                    $problemasPropuesta
                                                    as $problema
                                                )
                                                    <div>
                                                        {{
                                                            is_scalar($problema)
                                                                ? $problema
                                                                : 'Revisa la propuesta.'
                                                        }}
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        <div class="schedule-actions">
                                            <button
                                                type="submit"
                                                class="{{
                                                    $cursoProgramado
                                                        ->sesiones
                                                        ->isNotEmpty()
                                                        ? 'btn btn-warning'
                                                        : 'btn btn-primary'
                                                }}"
                                            >
                                                @if (
                                                    $cursoProgramado
                                                        ->sesiones
                                                        ->isNotEmpty()
                                                )
                                                    Actualizar horario
                                                @else
                                                    Guardar horario
                                                @endif
                                            </button>
                                        </div>

                                        @if (
                                            $cursoProgramado->instructor_id
                                            !== null
                                        )
                                            <div class="schedule-warning">
                                                Si modificas el horario,
                                                se retirará la asignación
                                                del instructor y deberá
                                                validarse nuevamente.
                                            </div>
                                        @endif
                                    </form>

                                @else
                                    <span class="no-instructor">
                                        El curso no tiene fechas disponibles.
                                    </span>
                                @endif

                            </td>

                            {{-- INSTRUCTORES --}}

                            <td class="instructor-cell">

                                {{--
                                    NUEVO:
                                    Mostrar instructores registrados,
                                    incluso si no están actualmente
                                    disponibles para asignación.
                                --}}

                                
<div class="registered-instructors">

    <div class="registered-title">
        Instructores registrados para este curso
    </div>

    @forelse ($instructoresRegistrados as $instructor)

        @php
            /*
             * Los instructores disponibles provienen del
             * servicio central de elegibilidad.
             */
            $estaDisponible = in_array(
                (int) $instructor->id,
                $idsDisponibles,
                true
            ) && $horarioCompleto;

            /*
             * La interfaz solo ofrece el formulario
             * de habilitación a administradores activos.
             *
             * El controlador vuelve a validar permisos,
             * estado del instructor y elegibilidad.
             */
            $puedeRegistrarHabilitacion =
                auth()->check()
                && auth()->user()->rol === 'administrador'
                && (bool) auth()->user()->activo
                && $grupo->estado === 'programado'
                && $cursoProgramado->estado === 'programado'
                && $cursoProgramado->fecha_inicio !== null
                && $cursoProgramado->fecha_fin !== null
                && !$estaDisponible;
        @endphp

        <div class="registered-item">

            <span class="registered-name">
                {{ $instructor->nombre }}
            </span>

            @if ($estaDisponible)

                <span class="registered-label available">
                    Disponible
                </span>

            @else

                <span class="registered-label">
                    Registrado
                </span>

            @endif

        </div>

        {{--
            REGISTRO DE HABILITACIÓN INTERNA

            Este formulario no modifica los documentos
            oficiales ni asigna automáticamente al instructor.

            El controlador verifica que los demás requisitos
            de elegibilidad se hayan cumplido.

            La confirmación debe realizarla una persona
            con facultades institucionales para aprobar.
        --}}

        @if ($puedeRegistrarHabilitacion)

            <form
                method="POST"
                action="{{ route(
                    'grupos.cursos.habilitacion-interna',
                    [
                        'grupo' => $grupo,
                        'cursoProgramado' => $cursoProgramado,
                    ]
                ) }}"
                style="
                    margin: 8px 0 14px;
                    padding: 12px;
                    border: 1px solid #e5e7eb;
                    border-radius: 8px;
                    background: #ffffff;
                "
            >

                @csrf

                <input
                    type="hidden"
                    name="instructor_id"
                    value="{{ $instructor->id }}"
                >

                <label
                    style="
                        display: flex;
                        align-items: flex-start;
                        gap: 8px;
                        margin-bottom: 10px;
                        font-size: 12px;
                        line-height: 1.5;
                        color: #374151;
                        cursor: pointer;
                    "
                >

                    <input
                        type="checkbox"
                        name="confirmacion"
                        value="1"
                        required
                        style="
                            margin-top: 3px;
                            flex-shrink: 0;
                        "
                    >

                    <span>
                        Confirmo que tengo facultades
                        institucionales para registrar
                        la habilitación interna de
                        <strong>
                            {{ $instructor->nombre }}
                        </strong>
                        para este curso y su periodo
                        programado.
                    </span>

                </label>

                <button
                    type="submit"
                    class="btn btn-primary"
                    style="width: 100%;"
                    onclick="return confirm('¿Confirmas que cuentas con la aprobación institucional necesaria para registrar esta habilitación interna?');"
                >
                    Registrar habilitación interna
                </button>

            </form>

        @endif

    @empty

        <span class="no-instructor">
            No hay instructores activos
            vinculados a este curso.
        </span>

    @endforelse

    <div class="registered-description">
        Los instructores registrados pueden aparecer
        en esta lista aunque todavía no estén disponibles
        para asignación.

        Una habilitación interna confirmada será
        verificada nuevamente por PISApp antes
        de permitir la asignación.
    </div>

</div>


                                {{-- ASIGNACIÓN EXISTENTE --}}

                                @if ($cursoProgramado->instructor)
                                    <div class="assigned">
                                        Asignado:
                                        {{
                                            $cursoProgramado
                                                ->instructor
                                                ->nombre
                                        }}
                                    </div>
                                @endif

                                {{-- ASIGNACIÓN MANUAL --}}

                                @if (!$horarioCompleto)

                                    <span class="waiting-schedule">
                                        Primero registra un horario
                                        que cumpla la duración del curso.
                                    </span>

                                @else

                                    @if (
                                        $instructoresDisponibles->isNotEmpty()
                                    )
                                        <form
                                            method="POST"
                                            action="{{
                                                route(
                                                    'grupos.cursos.instructor',
                                                    [
                                                        'grupo' => $grupo,
                                                        'cursoProgramado' =>
                                                            $cursoProgramado,
                                                    ]
                                                )
                                            }}"
                                            class="instructor-form"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <select
                                                name="instructor_id"
                                                required
                                            >
                                                <option value="">
                                                    Selecciona instructor
                                                </option>

                                                @foreach (
                                                    $instructoresDisponibles
                                                    as $instructor
                                                )
                                                    <option
                                                        value="{{ $instructor->id }}"
                                                        @selected(
                                                            (int) $cursoProgramado
                                                                ->instructor_id
                                                            ===
                                                            (int) $instructor->id
                                                        )
                                                    >
                                                        {{ $instructor->nombre }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <button
                                                type="submit"
                                                class="btn btn-primary"
                                            >
                                                @if (
                                                    $cursoProgramado
                                                        ->instructor_id
                                                )
                                                    Cambiar
                                                @else
                                                    Asignar
                                                @endif
                                            </button>
                                        </form>

                                    @elseif (
                                        !$cursoProgramado->instructor
                                    )
                                        <span class="no-instructor">
                                            Sin instructor autorizado
                                            y disponible para este horario.
                                        </span>
                                    @endif

                                    {{-- ASIGNACIÓN AUTOMÁTICA --}}

                                    @if (
                                        $cursoProgramado->instructor_id === null
                                        && $cursoProgramado->estado === 'programado'
                                        && $grupo->estado === 'programado'
                                        && $horarioCompleto
                                    )
                                        <form
                                            method="POST"
                                            action="{{
                                                route(
                                                    'grupos.cursos.instructor.automatico',
                                                    [
                                                        'grupo' => $grupo,
                                                        'cursoProgramado' =>
                                                            $cursoProgramado,
                                                    ]
                                                )
                                            }}"
                                            style="margin-top: 12px;"
                                        >
                                            @csrf

                                            <button
                                                type="submit"
                                                class="btn btn-success"
                                                style="width: 100%;"
                                                onclick="return confirm('¿Deseas buscar y asignar automáticamente un instructor autorizado para este curso?');"
                                            >
                                                Buscar y asignar automáticamente
                                            </button>
                                        </form>
                                    @endif

                                @endif

                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="5">
                                No hay cursos programados para este grupo.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>

        </div>

        {{-- ACCIONES FINALES --}}

        <div class="actions">
            <a
                href="{{ route('grupos.index') }}"
                class="btn btn-secondary"
            >
                Volver a grupos
            </a>

            @if ($asignacionCompleta)
                <a
                    href="{{ route('grupos.show', $grupo) }}"
                    class="btn btn-success"
                >
                    Continuar
                </a>
            @else
                <button
                    type="button"
                    class="btn btn-secondary"
                    disabled
                >
                    Continuar
                </button>
            @endif
        </div>

    </div>

</div>

@endsection
