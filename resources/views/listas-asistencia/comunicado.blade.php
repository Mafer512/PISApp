<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Comunicado - {{ $cursoProgramado->curso?->nombre ?? 'Curso' }}
    </title>

    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 18mm 18mm 18mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f4f6;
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
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #ffffff;
            color: #17233c;
            font-size: 14px;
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
            padding: 16mm 18mm 16mm 18mm;
            background: #ffffff;
            box-shadow:
                0 1px 8px rgba(15, 23, 42, 0.12);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 22px;
        }

        .header-left {
            width: 48%;
        }

        .header-right {
            width: 48%;
            text-align: right;
        }

        .brand {
            margin-bottom: 5px;
            font-size: 32px;
            font-weight: 700;
            color: #374151;
        }

        .brand-subtitle {
            font-size: 12px;
            color: #4b5563;
        }

        .airport-title {
            font-size: 17px;
            font-weight: 700;
            line-height: 1.25;
        }

        .folio {
            margin-top: 8px;
            font-size: 15px;
            font-weight: 700;
        }

        .date-line {
            margin: 42px 0 32px;
            text-align: right;
            font-size: 15px;
        }

        .recipient {
            margin-bottom: 44px;
            font-size: 15px;
            line-height: 1.45;
        }

        .recipient strong {
            display: block;
        }

        .body-text {
            font-size: 15px;
            line-height: 1.85;
            text-align: justify;
        }

        .body-text p {
            margin: 0;
        }

        .signature {
            margin-top: 72px;
            text-align: center;
            font-size: 15px;
            line-height: 1.45;
        }

        .signature-space {
            height: 58px;
        }

        .signature-name {
            font-weight: 700;
        }

        .signature-position {
            font-size: 13px;
        }

        .copies {
            margin-top: 76px;
            font-size: 11px;
            line-height: 1.45;
        }

        .footer {
            margin-top: 38px;
            padding-top: 10px;
            border-top: 2px solid #6b7280;
            font-size: 10px;
            color: #4b5563;
        }

        .preview-warning {
            margin-bottom: 18px;
            padding: 10px 12px;
            border: 1px solid #fde68a;
            border-radius: 7px;
            background: #fffbeb;
            color: #92400e;
            font-size: 12px;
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

        $grupoNombre =
            is_array($grupo)
                ? ($grupo['codigo'] ?? null)
                : null;

        $cursoNombre =
            $cursoProgramado
                ->curso
                ?->nombre
            ?? (
                is_array($curso)
                    ? ($curso['nombre'] ?? null)
                    : null
            )
            ?? 'Curso no disponible';

        $modalidadNombre =
            $cursoProgramado
                ->grupo
                ?->modalidadCapacitacion
                ?->nombre
            ?? (
                is_array($modalidad)
                    ? ($modalidad['nombre'] ?? null)
                    : null
            )
            ?? 'Sin modalidad';

        $lugar =
            $cursoProgramado
                ->grupo
                ?->lugar
            ?? 'Aeropuerto Internacional Felipe Ángeles';

        $fechaCurso =
            $cursoProgramado
                ->fecha_inicio
                ?->format('d/m/Y')
            ?? 'Sin fecha';

        $cantidadParticipantes =
            $participantes->count();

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
                Vista previa. Este documento todavía no confirma ni consume el folio.
            </div>

        @endif


        <header class="header">

            <div class="header-left">

                <div class="brand">
                    Defensa
                </div>

                <div class="brand-subtitle">
                    Secretaría de la Defensa Nacional
                </div>

            </div>


            <div class="header-right">

                <div class="airport-title">
                    Aeropuerto Internacional
                    <br>
                    Felipe Ángeles, S.A. de C.V.
                </div>

                <div class="folio">
                    Oficio No.:
                    {{ $folio }}
                </div>

            </div>

        </header>


        <div class="date-line">

            Zumpango, Edo. Méx., a
            {{ now()->translatedFormat('d \d\e F \d\e\l Y') }}

        </div>


        <section class="recipient">

            <strong>
                C. Maestro
            </strong>

            Sergio Valentín García Martínez.
            <br>

            Comandante del AIFA
            <br>

            P r e s e n t e.

        </section>


        <section class="body-text">

            <p>

                Por medio de la presente me dirijo a usted con la finalidad
                de informarle, que de acuerdo con el Programa de Instrucción
                de Seguridad de la Aviación Civil, el

                <strong>
                    {{ $fechaCurso }}
                </strong>

                se llevará a cabo el curso

                <strong>
                    {{ strtolower($modalidadNombre) }}
                    de “{{ $cursoNombre }}”
                </strong>

                (

                <strong>
                    {{ $cantidadParticipantes }}
                </strong>

                elemento(s), se anexa relación del personal participante),

                dirigido a personal asignado a las instalaciones del AIFA;
                mencionado curso se impartirá en

                <strong>
                    {{ $lugar }}
                </strong>.

            </p>

        </section>


        <section class="signature">

            Respetuosamente.
            <br>

            Sufragio Efectivo. No reelección.

            <div class="signature-space"></div>

            <div class="signature-name">
                C. José Manuel Niño Sotelo
            </div>

            <div class="signature-position">
                4.1.2.4. SEG-0470-VUS-2026
            </div>

        </section>


        <section class="copies">

            C.c.p. el C. Coordr. 1/a. Coord. Btn. Instls. Arptrias.,
            para su Superior conocimiento.
            <br>

            C.c.p. el C. Subdir. Sgd. Avn. del AIFA,
            para su Superior conocimiento y efectos.

        </section>


        <footer class="footer">

            Circuito Exterior Mexiquense Km 33 Santa Lucía,
            55640 Zumpango de Ocampo, Méx.

        </footer>

    </main>

</body>

</html>