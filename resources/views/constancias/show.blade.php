
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Constancia -
        {{ $inscripcion->persona?->nombre_alfabetico ?? 'Participante' }}
    </title>

    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #edf0f5;
            font-family: Arial, Helvetica, sans-serif;
            color: #263245;
        }

        .toolbar {
            padding: 15px;
            text-align: center;
        }

        .toolbar button {
            padding: 12px 22px;
            border: none;
            border-radius: 7px;
            background: #17233c;
            color: #fff;
            font-size: 14px;
            cursor: pointer;
        }

        .toolbar p {
            font-size: 12px;
            color: #64748b;
        }

        .constancia {
            width: 277mm;
            min-height: 190mm;
            margin: 10px auto 25px;
            padding: 14mm;
            background: white;
            border: 3px double #48566c;
            position: relative;
        }

        .encabezado {
            text-align: center;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 12px;
        }

        .organizacion {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .sistema {
            margin-top: 6px;
            color: #64748b;
            font-size: 11px;
        }

        .titulo {
            margin: 25px 0 12px;
            font-family: Georgia, serif;
            text-align: center;
            font-size: 38px;
            font-weight: normal;
            letter-spacing: 5px;
        }

        .otorga {
            text-align: center;
            font-size: 16px;
            margin: 12px 0;
        }

        .persona {
            text-align: center;
            font-size: 26px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 17px 0;
        }

        .descripcion {
            text-align: center;
            font-size: 16px;
            line-height: 1.6;
        }

        .curso {
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 14px 0;
        }

        .datos {
            display: flex;
            justify-content: space-around;
            gap: 20px;
            margin-top: 26px;
            text-align: center;
        }

        .dato {
            min-width: 130px;
        }

        .etiqueta {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
        }

        .valor {
            margin-top: 6px;
            font-size: 15px;
            font-weight: 700;
        }

        .pie {
            margin-top: 28px;
            display: flex;
            justify-content: space-between;
            gap: 25px;
            border-top: 1px solid #cbd5e1;
            padding-top: 12px;
        }

        .pie div {
            font-size: 11px;
            line-height: 1.6;
        }

        .nota {
            text-align: center;
            font-size: 10px;
            margin-top: 15px;
            color: #64748b;
        }

        @media print {
            html,
            body {
                width: auto;
                background: white;
            }

            .toolbar {
                display: none;
            }

            .constancia {
                width: 100%;
                min-height: 0;
                margin: 0;
                box-shadow: none;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <button onclick="window.print()">
            Imprimir / Guardar como PDF
        </button>

        <p>
            Constancia interna de acreditación.
            Verifica los datos antes de emitirla.
        </p>
    </div>

    <main class="constancia">

        <header class="encabezado">
            <div class="organizacion">
                PISApp
            </div>

            <div class="sistema">
                Sistema Integral de Capacitación
            </div>
        </header>

        <h1 class="titulo">
            CONSTANCIA
        </h1>

        <p class="otorga">
            Se hace constar que
        </p>

        <div class="persona">
            {{
                $inscripcion->persona?->nombre_alfabetico
                ?? $inscripcion->persona?->nombre_completo
                ?? 'Participante'
            }}
        </div>

        <p class="descripcion">
            ha acreditado satisfactoriamente el curso:
        </p>

        <div class="curso">
            {{
                $cursoProgramado->curso?->nombre
                ?? 'Curso no disponible'
            }}
        </div>

        <p class="descripcion">
            Impartido del
            <strong>
                {{ $cursoProgramado->fecha_inicio?->format('d/m/Y') ?? '—' }}
            </strong>
            al
            <strong>
                {{ $cursoProgramado->fecha_fin?->format('d/m/Y') ?? '—' }}
            </strong>
        </p>

        <section class="datos">

            <div class="dato">
                <div class="etiqueta">Calificación</div>
                <div class="valor">
                    {{
                        number_format(
                            (float) $resultado->calificacion_final,
                            2
                        )
                    }}
                </div>
            </div>

            <div class="dato">
                <div class="etiqueta">Resultado</div>
                <div class="valor">
                    Acreditado
                </div>
            </div>

            <div class="dato">
                <div class="etiqueta">Duración</div>
                <div class="valor">
                    {{ $duracion ?? 'No registrada' }}
                </div>
            </div>

            <div class="dato">
                <div class="etiqueta">Fecha de acreditación</div>
                <div class="valor">
                    {{
                        $resultado->fecha_acreditacion
                            ? \Illuminate\Support\Carbon::parse(
                                $resultado->fecha_acreditacion
                            )->format('d/m/Y')
                            : '—'
                    }}
                </div>
            </div>

        </section>

        <footer class="pie">
            <div>
                <strong>Grupo:</strong>
                {{ $grupo->codigo }}
                <br>

                <strong>Instructor:</strong>
                {{ $cursoProgramado->instructor?->nombre ?? 'No registrado' }}
            </div>

            <div>
                <strong>Referencia interna:</strong>
                CP-{{ $cursoProgramado->id }}-{{ $inscripcion->id }}
                <br>

                <strong>Sistema:</strong> PISApp
            </div>
        </footer>

        <p class="nota">
            Documento interno generado a partir de los resultados
            registrados en PISApp. No constituye una certificación
            oficial expedida por una autoridad.
        </p>

    </main>
</body>
</html>
