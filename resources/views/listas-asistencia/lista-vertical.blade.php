<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Lista de participantes -
        {{ $cursoProgramado->curso?->nombre ?? 'Curso' }}
    </title>

    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef1f5;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
        }

        .toolbar {
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 14px;
            background: #ffffff;
            border-bottom: 1px solid #d1d5db;
        }

        .toolbar button,
        .toolbar a {
            display: inline-block;
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            color: #17233c;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar button {
            border-color: #17233c;
            background: #17233c;
            color: #ffffff;
        }

        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            padding: 11mm 10mm 12mm;
            background: #ffffff;
            box-shadow:
                0 2px 10px rgba(15, 23, 42, 0.14);
        }

        .preview-warning {
            margin-bottom: 12px;
            padding: 9px 11px;
            border: 1px solid #fde68a;
            border-radius: 6px;
            background: #fffbeb;
            color: #92400e;
            font-size: 11px;
        }

        .header {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
            margin-bottom: 15px;
        }

        .brand {
            font-size: 27px;
            font-weight: 700;
            color: #374151;
        }

        .brand-subtitle {
            margin-top: 2px;
            font-size: 10px;
            color: #4b5563;
        }

        .institution {
            text-align: right;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.4;
        }

        .document-title {
            margin-top: 20px;
            text-align: center;
        }

        .document-title h1 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .document-title .annex {
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: 700;
        }

        .course-name {
            margin-top: 8px;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .course-info {
            margin-top: 9px;
            font-size: 11px;
            line-height: 1.5;
        }

        .course-info strong {
            font-weight: 700;
        }

        .folio {
            margin-top: 8px;
            text-align: right;
            font-size: 10px;
            font-weight: 700;
        }

        table {
            width: 100%;
            margin-top: 17px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 1px solid #111827;
            padding: 5px 4px;
            font-size: 9px;
            vertical-align: middle;
        }

        th {
            background: #f3f4f6;
            text-align: center;
            font-weight: 700;
            text-transform: uppercase;
        }

        td {
            height: 28px;
        }

        .col-number {
            width: 6%;
            text-align: center;
        }

        .col-name {
            width: 31%;
        }

        .col-position {
            width: 18%;
        }

        .col-curp {
            width: 22%;
        }

        .col-address {
            width: 23%;
        }

        .center {
            text-align: center;
        }

        .footer-signature {
            margin-top: 38px;
            text-align: center;
            font-size: 10px;
            line-height: 1.5;
        }

        .signature-space {
            height: 45px;
        }

        .signature-name {
            font-weight: 700;
        }

        .footer {
            margin-top: 35px;
            padding-top: 7px;
            border-top: 1px solid #9ca3af;
            font-size: 8px;
            color: #4b5563;
            text-align: center;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .toolbar {
                display: none;
            }

            .sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .preview-warning {
                display: none;
            }
        }
    </style>
</head>

<body>

    @php

        /*
        |--------------------------------------------------------------------------
        | Información del snapshot
        |--------------------------------------------------------------------------
        */

        $grupoDatos =
            is_array($grupo)
                ? $grupo
                : [];

        $cursoDatos =
            is_array($curso)
                ? $curso
                : [];

        $modalidadDatos =
            is_array($modalidad)
                ? $modalidad
                : [];

        $instructorDatos =
            is_array($instructor)
                ? $instructor
                : [];

        /*
        |--------------------------------------------------------------------------
        | Curso
        |--------------------------------------------------------------------------
        */

        $cursoNombre =
            $cursoProgramado
                ->curso
                ?->nombre
            ?? ($cursoDatos['nombre'] ?? 'Curso no disponible');

        /*
        |--------------------------------------------------------------------------
        | Grupo
        |--------------------------------------------------------------------------
        */

        $grupoCodigo =
            $grupoDatos['codigo']
            ?? $cursoProgramado
                ->grupo
                ?->codigo
            ?? '—';

        /*
        |--------------------------------------------------------------------------
        | Modalidad
        |--------------------------------------------------------------------------
        */

        $modalidadNombre =
            $modalidadDatos['nombre']
            ?? $cursoProgramado
                ->grupo
                ?->modalidadCapacitacion
                ?->nombre
            ?? '—';

        /*
        |--------------------------------------------------------------------------
        | Lugar
        |--------------------------------------------------------------------------
        */

        $lugar =
            $cursoProgramado->lugar
            ?? $cursoProgramado
                ->grupo
                ?->lugar
            ?? '—';

        /*
        |--------------------------------------------------------------------------
        | Fechas
        |--------------------------------------------------------------------------
        */

        $fechaInicio =
            $cursoProgramado
                ->fecha_inicio
                ?->format('d/m/Y')
            ?? '—';

        $fechaFin =
            $cursoProgramado
                ->fecha_fin
                ?->format('d/m/Y')
            ?? '—';

        /*
        |--------------------------------------------------------------------------
        | Instructor
        |--------------------------------------------------------------------------
        */

        $instructorNombre =
            $instructorDatos['nombre']
            ?? $cursoProgramado
                ->instructor
                ?->nombre
            ?? '—';

    @endphp


    <div class="toolbar">

        <button
            type="button"
            onclick="window.print()"
        >
            Imprimir
        </button>

        <a
            href="javascript:window.close();"
        >
            Cerrar
        </a>

    </div>


    <main class="sheet">

        @if (!$yaConfirmado)

            <div class="preview-warning">

                Vista previa.

                Este documento todavía no confirma
                ni consume el folio.

            </div>

        @endif


        <header class="header">

            <div>

                <div class="brand">
                    Defensa
                </div>

                <div class="brand-subtitle">
                    Secretaría de la Defensa Nacional
                </div>

            </div>


            <div class="institution">

                Aeropuerto Internacional
                <br>

                Felipe Ángeles, S.A. de C.V.

            </div>

        </header>


        <div class="folio">

            Folio:
            {{ $folio }}

        </div>


        <section class="document-title">

            <div class="annex">
                ANEXO A
            </div>

            <h1>
                Lista de participantes
            </h1>

            <div class="course-name">
                {{ $cursoNombre }}
            </div>


            <div class="course-info">

                <strong>
                    Grupo:
                </strong>

                {{ $grupoCodigo }}

                &nbsp;&nbsp; | &nbsp;&nbsp;

                <strong>
                    Capacitación:
                </strong>

                {{ $modalidadNombre }}

                <br>


                <strong>
                    Fecha:
                </strong>

                {{ $fechaInicio }}

                @if ($fechaInicio !== $fechaFin)

                    al
                    {{ $fechaFin }}

                @endif

                &nbsp;&nbsp; | &nbsp;&nbsp;

                <strong>
                    Lugar:
                </strong>

                {{ $lugar }}

            </div>

        </section>


        <table>

            <thead>

                <tr>

                    <th class="col-number">
                        Núm.
                    </th>

                    <th class="col-name">
                        Nombre
                    </th>

                    <th class="col-position">
                        Puesto
                    </th>

                    <th class="col-curp">
                        CURP
                    </th>

                    <th class="col-address">
                        Dirección
                    </th>

                </tr>

            </thead>


            <tbody>

                @forelse (
                    $participantes
                    as $indice => $participante
                )

                    @php

                        $nombre =
                            $participante['nombre']
                            ?? $participante['nombre_completo']
                            ?? '—';

                        $puesto =
                            $participante['puesto']
                            ?? $participante['perfil']
                            ?? $participante['perfil_nombre']
                            ?? '—';

                        $curp =
                            $participante['curp']
                            ?? '—';

                        $direccion =
                            $participante['direccion']
                            ?? $participante['organizacion']
                            ?? $participante['organizacion_nombre']
                            ?? '—';

                    @endphp


                    <tr>

                        <td class="col-number center">
                            {{ $indice + 1 }}
                        </td>

                        <td class="col-name">
                            {{ $nombre }}
                        </td>

                        <td class="col-position">
                            {{ $puesto }}
                        </td>

                        <td class="col-curp center">
                            {{ $curp }}
                        </td>

                        <td class="col-address">
                            {{ $direccion }}
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="5"
                            class="center"
                        >
                            No hay participantes registrados.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>


        <section class="footer-signature">

            Instructor

            <div class="signature-space"></div>

            <div class="signature-name">
                {{ $instructorNombre }}
            </div>

        </section>


        <footer class="footer">

            Aeropuerto Internacional Felipe Ángeles
            · Seguridad de la Aviación Civil

        </footer>

    </main>

</body>

</html>