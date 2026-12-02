<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>
        ANEXO E - {{ $folio }}
    </title>

    <style>

        @page {
            size: A4 landscape;
            margin: 7mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            color: #111111;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 8px;
        }

        /*
        |--------------------------------------------------------------------------
        | Tablas generales
        |--------------------------------------------------------------------------
        */

        table {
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

        .header-table {
            margin-bottom: 0;
        }

        .header-table td {
            padding: 6px;
            vertical-align: middle;
        }

        .institution {
            width: 22%;
            text-align: center;
            font-size: 8px;
            font-weight: bold;
            line-height: 1.35;
        }

        .document-title {
            width: 56%;
            text-align: center;
        }

        .document-title h1 {
            margin: 0;
            font-size: 13px;
            line-height: 1.2;
        }

        .document-title h2 {
            margin: 3px 0 0 0;
            font-size: 11px;
            font-weight: normal;
        }

        .folio-box {
            width: 22%;
            font-size: 7px;
            line-height: 1.4;
        }

        .folio-label {
            display: block;
            margin-bottom: 3px;
            font-weight: bold;
        }

        .folio-value {
            font-size: 8px;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Secciones
        |--------------------------------------------------------------------------
        */

        .section-title {
            margin-top: 7px;
            padding: 4px 6px;
            border: 1px solid #000000;
            border-bottom: 0;
            background: #eeeeee;
            text-align: center;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        /*
        |--------------------------------------------------------------------------
        | Datos de capacitación
        |--------------------------------------------------------------------------
        */

        .info-table td {
            padding: 4px 5px;
            vertical-align: top;
            line-height: 1.3;
        }

        .label {
            width: 17%;
            background: #f3f3f3;
            font-weight: bold;
        }

        .value {
            width: 33%;
        }

        /*
        |--------------------------------------------------------------------------
        | Participantes
        |--------------------------------------------------------------------------
        */

        .participants-table {
            width: 100%;
            table-layout: fixed;
        }

        .participants-table thead {
            display: table-header-group;
        }

        .participants-table tr {
            page-break-inside: avoid;
        }

        .participants-table th {
            padding: 3px 2px;
            background: #e9e9e9;
            text-align: center;
            vertical-align: middle;
            font-size: 6.5px;
            line-height: 1.15;
        }

        .participants-table td {
            padding: 3px 2px;
            height: 20px;
            vertical-align: middle;
            font-size: 6.5px;
            line-height: 1.15;
        }

        .col-number {
            width: 4%;
            text-align: center;
        }

        .col-name {
            width: 22%;
        }

        .col-profile {
            width: 13%;
        }

        .col-curp {
            width: 15%;
            text-align: center;
        }

        .date-column {
            text-align: center;
        }

        .grade-column {
            width: 5%;
            text-align: center;
        }

        .date-header-day {
            display: block;
            font-size: 5.5px;
            font-weight: normal;
            text-transform: uppercase;
        }

        .date-header-date {
            display: block;
            margin-top: 1px;
            font-size: 6.5px;
            font-weight: bold;
        }

        /*
        |--------------------------------------------------------------------------
        | Firmas
        |--------------------------------------------------------------------------
        */

        .signatures-table {
            margin-top: 10px;
        }

        .signatures-table td {
            width: 50%;
            height: 55px;
            padding: 6px;
            text-align: center;
            vertical-align: bottom;
            font-size: 7px;
        }

        .signature-line {
            width: 65%;
            margin: 0 auto 4px auto;
            border-top: 1px solid #000000;
        }

        /*
        |--------------------------------------------------------------------------
        | Pie
        |--------------------------------------------------------------------------
        */

        .footer-note {
            margin-top: 6px;
            font-size: 6px;
            text-align: justify;
            line-height: 1.3;
        }

    </style>

</head>

<body>

@php

    /*
    |--------------------------------------------------------------------------
    | Datos del snapshot
    |--------------------------------------------------------------------------
    */

    $grupo =
        $grupo
        ?? ($snapshot['grupo'] ?? []);

    $curso =
        $curso
        ?? ($snapshot['curso'] ?? []);

    $modalidad =
        $modalidad
        ?? ($snapshot['modalidad'] ?? []);

    $instructor =
        $instructor
        ?? ($snapshot['instructor'] ?? []);

    $participantes =
        collect(
            $participantes
            ?? ($snapshot['participantes'] ?? [])
        );


    /*
    |--------------------------------------------------------------------------
    | Fechas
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
    | Días hábiles de asistencia
    |--------------------------------------------------------------------------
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
    | Nombres de días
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
    | Número de columnas
    |--------------------------------------------------------------------------
    |
    | 4 fijas:
    | Nro. / Nombre / Perfil / CURP
    |
    | + fechas
    |
    | + Cal. 1 / Cal. 2
    |
    */

    $columnasTotales =
        6
        + $diasAsistencia->count();

@endphp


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

            <span class="folio-label">
                Folio
            </span>

            <span class="folio-value">
                {{ $folio }}
            </span>

            <br><br>

            Estado:

            <strong>
                CONFIRMADO
            </strong>

        </td>

    </tr>

</table>


{{-- DATOS DE CAPACITACIÓN --}}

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
            {{ $participantes->count() }}
        </td>


        <td class="label">
            Estado del folio
        </td>

        <td class="value">
            CONFIRMADO
        </td>

    </tr>

</table>


{{-- PARTICIPANTES --}}

<div class="section-title">
    Registro de participantes
</div>


<table class="participants-table">

    <thead>

        <tr>

            <th class="col-number">
                Nro.
            </th>


            <th class="col-name">
                Nombre
            </th>


            <th class="col-profile">
                Perfil
            </th>


            <th class="col-curp">
                CURP
            </th>


            @foreach (
                $diasAsistencia
                as $diaAsistencia
            )

                <th class="date-column">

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

                </th>

            @endforeach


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

                <td class="col-number">
                    {{ $indice + 1 }}
                </td>


                <td class="col-name">

                    {{
                        $participante['nombre']
                        ?? '—'
                    }}

                </td>


                <td class="col-profile">

                    {{
                        $participante['perfil']
                        ?? '—'
                    }}

                </td>


                <td class="col-curp">

                    {{
                        $participante['curp']
                        ?? '—'
                    }}

                </td>


                @foreach (
                    $diasAsistencia
                    as $diaAsistencia
                )

                    <td class="date-column">
                        &nbsp;
                    </td>

                @endforeach


                <td class="grade-column">
                    &nbsp;
                </td>


                <td class="grade-column">
                    &nbsp;
                </td>

            </tr>


        @empty

            <tr>

                <td
                    colspan="{{ $columnasTotales }}"
                    style="
                        text-align: center;
                        padding: 10px;
                    "
                >
                    No hay participantes inscritos
                    en este curso.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- FIRMAS --}}

<table class="signatures-table">

    <tr>

        <td>

            <div class="signature-line"></div>

            <strong>
                Instructor
            </strong>

            <br>

            {{ $instructor['nombre'] ?? '—' }}

        </td>


        <td>

            <div class="signature-line"></div>

            <strong>
                Responsable de capacitación
            </strong>

        </td>

    </tr>

</table>


{{-- PIE DEL DOCUMENTO --}}

<div class="footer-note">

    Documento asociado al folio confirmado

    <strong>
        {{ $folio }}
    </strong>.

    La información de este documento corresponde
    al snapshot almacenado al momento de confirmar
    el folio en PISApp.

</div>

</body>

</html>