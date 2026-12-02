<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Vista previa ANEXO E - {{ $folio }}
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #eeeeee;
            color: #111111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
        }

        /*
        |--------------------------------------------------------------------------
        | Barra superior
        |--------------------------------------------------------------------------
        */

        .toolbar {
            width: 100%;
            max-width: 1500px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .toolbar-left,
        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 9px 14px;
            border: 1px solid #555555;
            border-radius: 4px;
            background: #ffffff;
            color: #111111;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }

        .btn:hover {
            background: #f4f4f4;
        }

        .btn-confirm {
            border-color: #166534;
            background: #166534;
            color: #ffffff;
            font-weight: bold;
        }

        .btn-confirm:hover {
            background: #14532d;
            color: #ffffff;
        }

        .confirm-form {
            margin: 0;
        }

        .success-message {
            width: 100%;
            max-width: 1500px;
            margin: 0 auto 15px auto;
            padding: 10px 12px;
            border: 1px solid #3d7a4c;
            border-radius: 4px;
            background: #e8f5eb;
            color: #245b31;
            font-size: 12px;
            font-weight: bold;
        }

        .preview-badge {
            display: inline-block;
            padding: 7px 12px;
            border: 1px solid #c99700;
            border-radius: 4px;
            background: #fff8d6;
            color: #6b5100;
            font-weight: bold;
        }

        .confirmed-badge {
            display: inline-block;
            padding: 7px 12px;
            border: 1px solid #3d7a4c;
            border-radius: 4px;
            background: #e8f5eb;
            color: #245b31;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Hoja
        |--------------------------------------------------------------------------
        */

        .sheet {
            width: 100%;
            max-width: 1500px;
            margin: 0 auto;
            background: #ffffff;
            padding: 18px;
            border: 1px solid #bdbdbd;
            box-shadow:
                0 2px 8px rgba(0, 0, 0, 0.08);
        }

        /*
        |--------------------------------------------------------------------------
        | Tablas generales
        |--------------------------------------------------------------------------
        */

        .header-table,
        .info-table,
        .participants-table,
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td,
        .info-table td,
        .participants-table th,
        .participants-table td,
        .signatures-table td {
            border: 1px solid #000000;
        }

        /*
        |--------------------------------------------------------------------------
        | Encabezado
        |--------------------------------------------------------------------------
        */

        .header-table td {
            padding: 7px;
            vertical-align: middle;
        }

        .institution {
            width: 22%;
            text-align: center;
            font-weight: bold;
            font-size: 11px;
        }

        .document-title {
            width: 56%;
            text-align: center;
        }

        .document-title h1 {
            margin: 0;
            font-size: 17px;
            line-height: 1.25;
        }

        .document-title h2 {
            margin: 4px 0 0 0;
            font-size: 14px;
            font-weight: normal;
        }

        .folio-box {
            width: 22%;
            font-size: 10px;
        }

        .folio-box strong {
            display: block;
            margin-bottom: 3px;
        }

        .folio-value {
            font-size: 12px;
            font-weight: bold;
            word-break: break-word;
        }

        /*
        |--------------------------------------------------------------------------
        | Secciones
        |--------------------------------------------------------------------------
        */

        .section-title {
            margin-top: 12px;
            margin-bottom: 0;
            padding: 6px 8px;
            border: 1px solid #000000;
            border-bottom: 0;
            background: #eeeeee;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
        }

        /*
        |--------------------------------------------------------------------------
        | Datos de capacitación
        |--------------------------------------------------------------------------
        */

        .info-table td {
            padding: 6px 7px;
            vertical-align: top;
        }

        .label {
            width: 18%;
            background: #f3f3f3;
            font-weight: bold;
        }

        .value {
            width: 32%;
        }

        /*
        |--------------------------------------------------------------------------
        | Tabla ANEXO E
        |--------------------------------------------------------------------------
        */

        .participants-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .participants-table {
            margin-top: 0;
            table-layout: fixed;
            min-width: 100%;
        }

        .participants-table th {
            padding: 5px 3px;
            background: #e9e9e9;
            text-align: center;
            vertical-align: middle;
            font-size: 9px;
            font-weight: bold;
        }

        .participants-table td {
            padding: 5px 3px;
            vertical-align: middle;
            font-size: 9px;
            height: 34px;
        }

        .col-number {
            width: 42px;
            min-width: 42px;
            text-align: center;
        }

        .col-name {
            width: 260px;
            min-width: 260px;
        }

        .col-profile {
            width: 145px;
            min-width: 145px;
        }

        .col-curp {
            width: 155px;
            min-width: 155px;
            text-align: center;
        }

        .date-column {
            width: 60px;
            min-width: 60px;
            text-align: center;
        }

        .grade-column {
            width: 60px;
            min-width: 60px;
            text-align: center;
        }

        .date-header {
            line-height: 1.25;
        }

        .date-header-day {
            display: block;
            font-size: 8px;
            font-weight: normal;
            text-transform: uppercase;
        }

        .date-header-date {
            display: block;
            margin-top: 2px;
            font-size: 9px;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Firmas
        |--------------------------------------------------------------------------
        */

        .signatures-table {
            margin-top: 18px;
        }

        .signatures-table td {
            width: 50%;
            height: 100px;
            padding: 10px;
            text-align: center;
            vertical-align: bottom;
        }

        .signature-line {
            width: 70%;
            margin: 0 auto 6px auto;
            border-top: 1px solid #000000;
        }

        /*
        |--------------------------------------------------------------------------
        | Avisos
        |--------------------------------------------------------------------------
        */

        .footer-note {
            margin-top: 12px;
            font-size: 9px;
            text-align: justify;
        }

        .warning {
            margin-bottom: 12px;
            padding: 10px 12px;
            border: 1px solid #c99700;
            background: #fff8d6;
            color: #5d4800;
            font-size: 12px;
        }

        /*
        |--------------------------------------------------------------------------
        | Impresión
        |--------------------------------------------------------------------------
        */

        @media print {

            @page {
                size: A4 landscape;
                margin: 7mm;
            }

            body {
                margin: 0;
                padding: 0;
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }

            .participants-wrapper {
                overflow: visible;
            }

            .participants-table {
                page-break-inside: auto;
            }

            .participants-table tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            .participants-table thead {
                display: table-header-group;
            }

            .participants-table th,
            .participants-table td {
                font-size: 8px;
            }

            .col-name {
                width: 24%;
                min-width: 0;
            }

            .col-profile {
                width: 13%;
                min-width: 0;
            }

            .col-curp {
                width: 15%;
                min-width: 0;
            }

            .date-column,
            .grade-column {
                min-width: 0;
            }

        }

    </style>

</head>

<body>

@php

    /*
    |--------------------------------------------------------------------------
    | Snapshot
    |--------------------------------------------------------------------------
    */

    $grupo =
        $snapshot['grupo']
        ?? [];

    $curso =
        $snapshot['curso']
        ?? [];

    $modalidad =
        $snapshot['modalidad']
        ?? [];

    $instructor =
        $snapshot['instructor']
        ?? [];

    $participantes =
        $snapshot['participantes']
        ?? [];

    /*
    |--------------------------------------------------------------------------
    | Fechas de inicio y término
    |--------------------------------------------------------------------------
    */

    $fechaInicioCarbon =
        !empty($curso['fecha_inicio'])
            ? \Illuminate\Support\Carbon::parse(
                $curso['fecha_inicio']
            )
            : null;

    $fechaFinCarbon =
        !empty($curso['fecha_fin'])
            ? \Illuminate\Support\Carbon::parse(
                $curso['fecha_fin']
            )
            : null;

    $fechaInicio =
        $fechaInicioCarbon
            ? $fechaInicioCarbon->format('d/m/Y')
            : '—';

    $fechaFin =
        $fechaFinCarbon
            ? $fechaFinCarbon->format('d/m/Y')
            : '—';

    /*
    |--------------------------------------------------------------------------
    | Días de asistencia
    |--------------------------------------------------------------------------
    |
    | Se generan únicamente días hábiles.
    |
    | Ejemplo:
    |
    | viernes 23/10
    | sábado 24/10  -> NO
    | domingo 25/10 -> NO
    | lunes 26/10
    |
    */

    $diasAsistencia =
        collect();

    if (
        $fechaInicioCarbon
        && $fechaFinCarbon
        && $fechaInicioCarbon->lte(
            $fechaFinCarbon
        )
    ) {

        $diaActual =
            $fechaInicioCarbon->copy();

        while (
            $diaActual->lte(
                $fechaFinCarbon
            )
        ) {

            if ($diaActual->isWeekday()) {

                $diasAsistencia->push(
                    $diaActual->copy()
                );

            }

            $diaActual->addDay();

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Nombres cortos de los días
    |--------------------------------------------------------------------------
    */

    $diasSemana = [
        1 => 'Lun',
        2 => 'Mar',
        3 => 'Mié',
        4 => 'Jue',
        5 => 'Vie',
        6 => 'Sáb',
        7 => 'Dom',
    ];

    /*
    |--------------------------------------------------------------------------
    | Número total de columnas
    |--------------------------------------------------------------------------
    |
    | 4 columnas fijas:
    | Nro. / Nombre / Perfil / CURP
    |
    | + días
    |
    | + Cal. 1 / Cal. 2
    |
    */

    $columnasTotales =
        6
        + $diasAsistencia->count();

@endphp


{{-- BARRA DE HERRAMIENTAS --}}

<div class="toolbar no-print">

    <div class="toolbar-left">

        <a
            href="{{
                route(
                    'grupos.show',
                    $cursoProgramado->grupo_id
                )
            }}"
            class="btn"
        >
            ← Volver al grupo
        </a>

        <button
            type="button"
            class="btn"
            onclick="window.print()"
        >
            Imprimir vista previa
        </button>

    </div>


    <div class="toolbar-right">

        @if ($yaConfirmado)

            <span class="confirmed-badge">
                ✓ Folio confirmado
            </span>

        @else

            <span class="preview-badge">
                Vista previa — folio NO confirmado
            </span>

            <form
                method="POST"
                action="{{
                    route(
                        'listas-asistencia.confirmar',
                        $cursoProgramado
                    )
                }}"
                class="confirm-form"
                onsubmit="return confirm(
                    '¿Confirmar definitivamente el folio {{ $folio }}? '
                    + 'Una vez confirmado, este número quedará reservado para este curso.'
                );"
            >

                @csrf

                <button
                    type="submit"
                    class="btn btn-confirm"
                >
                    Confirmar folio
                </button>

            </form>

        @endif

    </div>

</div>


@if (session('success'))

    <div class="success-message no-print">
        {{ session('success') }}
    </div>

@endif


{{-- HOJA --}}

<div class="sheet">


    {{-- ADVERTENCIA DE FOLIO --}}

    @if (!$yaConfirmado)

        <div class="warning no-print">

            <strong>
                Importante:
            </strong>

            el folio

            <strong>
                {{ $folio }}
            </strong>

            es solamente una propuesta de vista previa.

            Todavía no se ha reservado ni consumido.

        </div>

    @endif


    {{-- ENCABEZADO --}}

    <table class="header-table">

        <tr>

            <td class="institution">

                PISApp

                <br>

                Sistema de Capacitación

            </td>


            <td class="document-title">

                <h1>
                    LISTA DE ASISTENCIA
                </h1>

                <h2>
                    ANEXO E
                </h2>

            </td>


            <td class="folio-box">

                <strong>
                    Folio
                </strong>

                <div class="folio-value">
                    {{ $folio }}
                </div>

            </td>

        </tr>

    </table>


    {{-- DATOS DE LA CAPACITACIÓN --}}

    <div class="section-title">
        Datos de la capacitación
    </div>


    <table class="info-table">

        <tr>

            <td class="label">
                Curso
            </td>

            <td class="value">
                {{ $curso['nombre'] ?? '—' }}
            </td>


            <td class="label">
                Modalidad
            </td>

            <td class="value">

                {{ $modalidad['nombre'] ?? '—' }}

                @if (
                    !empty(
                        $modalidad['sigla_folio']
                    )
                )

                    ({{ $modalidad['sigla_folio'] }})

                @endif

            </td>

        </tr>


        <tr>

            <td class="label">
                Grupo
            </td>

            <td class="value">
                {{ $grupo['codigo'] ?? '—' }}
            </td>


            <td class="label">
                Perfil
            </td>

            <td class="value">
                {{ $grupo['perfil'] ?? '—' }}
            </td>

        </tr>


        <tr>

            <td class="label">
                Instructor
            </td>

            <td class="value">
                {{ $instructor['nombre'] ?? '—' }}
            </td>


            <td class="label">
                Lugar
            </td>

            <td class="value">
                {{ $grupo['lugar'] ?? '—' }}
            </td>

        </tr>


        <tr>

            <td class="label">
                Fecha de inicio
            </td>

            <td class="value">
                {{ $fechaInicio }}
            </td>


            <td class="label">
                Fecha de término
            </td>

            <td class="value">
                {{ $fechaFin }}
            </td>

        </tr>


        <tr>

            <td class="label">
                Duración
            </td>

            <td class="value">

                @if (
                    !empty(
                        $curso['duracion_horas']
                    )
                )

                    {{ $curso['duracion_horas'] }}
                    horas

                @else

                    —

                @endif

            </td>


            <td class="label">
                Días
            </td>

            <td class="value">

                @if (
                    $diasAsistencia->isNotEmpty()
                )

                    {{ $diasAsistencia->count() }}

                @elseif (
                    !empty(
                        $curso['duracion_dias']
                    )
                )

                    {{ $curso['duracion_dias'] }}

                @else

                    —

                @endif

            </td>

        </tr>


        <tr>

            <td class="label">
                Participantes
            </td>

            <td class="value">
                {{ count($participantes) }}
            </td>


            <td class="label">
                Estado del folio
            </td>

            <td class="value">

                @if ($yaConfirmado)

                    CONFIRMADO

                @else

                    VISTA PREVIA

                @endif

            </td>

        </tr>

    </table>


    {{-- REGISTRO DE PARTICIPANTES --}}

    <div class="section-title">
        Registro de participantes
    </div>


    <div class="participants-wrapper">

        <table class="participants-table">

            <thead>

                <tr>

                    {{-- NÚMERO --}}

                    <th class="col-number">
                        Nro.
                    </th>


                    {{-- NOMBRE --}}

                    <th class="col-name">
                        Nombre
                    </th>


                    {{-- PERFIL --}}

                    <th class="col-profile">
                        Perfil
                    </th>


                    {{-- CURP --}}

                    <th class="col-curp">
                        CURP
                    </th>


                    {{-- FECHAS DINÁMICAS --}}

                    @foreach (
                        $diasAsistencia
                        as $diaAsistencia
                    )

                        <th class="date-column">

                            <div class="date-header">

                                <span class="date-header-day">

                                    {{
                                        $diasSemana[
                                            $diaAsistencia
                                                ->dayOfWeekIso
                                        ]
                                        ?? ''
                                    }}

                                </span>

                                <span class="date-header-date">

                                    {{
                                        $diaAsistencia
                                            ->format('d/m')
                                    }}

                                </span>

                            </div>

                        </th>

                    @endforeach


                    {{-- CALIFICACIONES --}}

                    <th class="grade-column">
                        Cal. 1
                    </th>

                    <th class="grade-column">
                        Cal. 2
                    </th>

                </tr>

            </thead>


            <tbody>

                @forelse (
                    $participantes
                    as $indice => $participante
                )

                    <tr>

                        {{-- NÚMERO --}}

                        <td class="col-number">
                            {{ $indice + 1 }}
                        </td>


                        {{-- NOMBRE --}}

                        <td class="col-name">

                            {{
                                $participante['nombre']
                                ?? '—'
                            }}

                        </td>


                        {{-- PERFIL --}}

                        <td class="col-profile">

                            {{
                                $participante['perfil']
                                ?? '—'
                            }}

                        </td>


                        {{-- CURP --}}

                        <td class="col-curp">

                            {{
                                $participante['curp']
                                ?? '—'
                            }}

                        </td>


                        {{-- CELDAS DE ASISTENCIA --}}

                        @foreach (
                            $diasAsistencia
                            as $diaAsistencia
                        )

                            <td class="date-column">
                            </td>

                        @endforeach


                        {{-- CALIFICACIÓN 1 --}}

                        <td class="grade-column">
                        </td>


                        {{-- CALIFICACIÓN 2 --}}

                        <td class="grade-column">
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="{{ $columnasTotales }}"
                            style="
                                text-align: center;
                                padding: 15px;
                            "
                        >
                            No hay participantes inscritos
                            en este curso.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- FIRMAS --}}

    <table class="signatures-table">

        <tr>

            <td>

                <div class="signature-line">
                </div>

                <strong>
                    Instructor
                </strong>

                <br>

                {{ $instructor['nombre'] ?? '—' }}

            </td>


            <td>

                <div class="signature-line">
                </div>

                <strong>
                    Responsable de capacitación
                </strong>

            </td>

        </tr>

    </table>


    {{-- NOTA DEL FOLIO --}}

    <div class="footer-note">

        @if (!$yaConfirmado)

            Documento generado únicamente como

            <strong>
                vista previa
            </strong>.

            El folio mostrado todavía puede cambiar
            hasta que la lista sea confirmada
            definitivamente en el sistema.

        @else

            Documento asociado al folio confirmado

            <strong>
                {{ $folio }}
            </strong>.

        @endif

    </div>

</div>

</body>

</html>