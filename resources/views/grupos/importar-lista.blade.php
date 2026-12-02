<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Importar lista de grupo - PISApp</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f6fa;
            color: #243247;
            font-family: Arial, sans-serif;
        }

        .contenedor {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .tarjeta {
            background: white;
            border: 1px solid #e1e7ef;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 22px;
        }

        h1, h2 { margin-top: 0; }

        .subtitulo {
            color: #64748b;
            line-height: 1.6;
        }

        input[type=file] {
            display: block;
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin: 18px 0;
        }

        button {
            padding: 12px 22px;
            background: #164a84;
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }

        .resumen {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin: 18px 0;
        }

        .dato {
            background: #eef4fb;
            padding: 18px;
            border-radius: 8px;
        }

        .dato strong {
            display: block;
            font-size: 22px;
            margin-bottom: 8px;
        }

        .dato span { color: #52657d; }

        .tabla-contenedor {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e5eaf1;
        }

        th {
            background: #eef4fb;
            white-space: nowrap;
        }

        .alerta {
            background: #fff4dc;
            padding: 15px;
            border-radius: 8px;
            margin: 18px 0;
        }

        .error {
            background: #fee2e2;
            padding: 15px;
            border-radius: 8px;
            margin: 18px 0;
        }

        .enlace {
            display: inline-block;
            margin-bottom: 18px;
            color: #164a84;
            text-decoration: none;
        }

        .nota {
            color: #64748b;
            font-size: 13px;
        }
    </style>
</head>

<body>
<div class="contenedor">

    <a class="enlace" href="{{ url('/dashboard') }}">
        ← Volver al administrador
    </a>

    <div class="tarjeta">
        <h1>Importar lista de capacitación</h1>

        <p class="subtitulo">
            Selecciona el Excel del personal que ya fue
            designado para una capacitación.
            PISApp analizará únicamente la primera hoja.
        </p>

        <form method="POST"
              action="{{ route('grupos.lista.previsualizar') }}"
              enctype="multipart/form-data">

            @csrf

            <label for="archivo">
                <strong>Archivo Excel (.xlsx)</strong>
            </label>

            <input type="file"
                   id="archivo"
                   name="archivo"
                   accept=".xlsx"
                   required>

            <button type="submit">
                Analizar participantes
            </button>
        </form>

        @if ($errors->any())
            <div class="error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
    </div>

    @isset($datos)
        <div class="tarjeta">
            <h2>Resultado del análisis</h2>

            <p class="subtitulo">
                Archivo: {{ $nombreArchivo }}
            </p>

            <div class="resumen">
                <div class="dato">
                    <strong>
                        {{ $datos['total_participantes'] }}
                    </strong>
                    <span>Participantes detectados</span>
                </div>

                <div class="dato">
                    <strong>{{ $datos['hoja'] }}</strong>
                    <span>Primera hoja analizada</span>
                </div>

                <div class="dato">
                    <strong>
                        {{ count($datos['errores']) }}
                    </strong>
                    <span>Advertencias</span>
                </div>
            </div>

            <p>
                <strong>Capacitación detectada:</strong>
                {{ $datos['curso_detectado'] ?: 'Sin identificar' }}
            </p>

            @if (count($datos['errores']) > 0)
                <div class="alerta">
                    <strong>Registros por revisar:</strong>

                    <ul>
                        @foreach ($datos['errores'] as $error)
                            <li>
                                Fila {{ $error['fila'] }}:
                                {{ $error['mensaje'] }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <h2>Personal seleccionado</h2>

            <div class="tabla-contenedor">
                <table>
                    <thead>
                    <tr>
                        <th>No.</th>
                        <th>Empleo</th>
                        <th>Nombre</th>
                        <th>Matrícula</th>
                        <th>CURP</th>
                        <th>Compañía</th>
                        <th>Perfil</th>
                    </tr>
                    </thead>

                    <tbody>
                    @foreach ($datos['participantes'] as $persona)
                        <tr>
                            <td>{{ $persona['numero'] }}</td>
                            <td>{{ $persona['empleo'] }}</td>
                            <td>{{ $persona['nombre'] }}</td>
                            <td>{{ $persona['matricula'] }}</td>
                            <td>
                                {{ substr($persona['curp'], 0, 4) }}
                                ****
                                {{ substr($persona['curp'], -4) }}
                            </td>
                            <td>{{ $persona['compania'] }}</td>
                            <td>{{ $persona['perfil'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="alerta">
                <strong>Vista previa únicamente.</strong>
                Todavía no se ha creado el grupo
                ni se ha guardado información en PISApp.
            </div>
        </div>
        
<div class="tarjeta">

    <h2>Preparar creación del grupo</h2>

    <p class="subtitulo">
        Plan seleccionado: Guardia Recurrente.
        Incluye Tronco Común y Guardia de Seguridad.
    </p>

    <p>
        <strong>Personas encontradas en PISApp:</strong>
        {{ $revision['coincidencias'] ?? 0 }}
        de {{ $datos['total_participantes'] }}
    </p>

    @if (!empty($revision['problemas']))
        <div class="alerta">
            <strong>
                Hay registros que requieren revisión:
            </strong>

            <ul>
                @foreach ($revision['problemas'] as $problema)
                    <li>{{ $problema }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ route('grupos.lista.crear') }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf

        <p>
            <label for="archivo_creacion">
                <strong>
                    Vuelve a seleccionar el mismo Excel
                    para confirmar
                </strong>
            </label>
        </p>

        <input
            type="file"
            id="archivo_creacion"
            name="archivo"
            accept=".xlsx"
            required
        >

        <p>
            <label for="fecha_inicio">
                <strong>Fecha de inicio del grupo</strong>
            </label>
        </p>

        <input
            type="date"
            id="fecha_inicio"
            name="fecha_inicio"
            value="{{ old('fecha_inicio') }}"
            required
        >

        <p>
            <label for="lugar">
                <strong>Lugar de capacitación</strong>
            </label>
        </p>

        <input
            type="text"
            id="lugar"
            name="lugar"
            value="{{ old('lugar') }}"
            maxlength="180"
            placeholder="Por ejemplo: Aula de capacitación"
            style="width:100%; padding:12px;"
        >

        <p class="nota">
            Se crearán dos cursos programados.
            Los horarios exactos y los instructores
            quedarán pendientes de aprobación.
        </p>

        <button
            type="submit"
            @if (
                !empty($revision['problemas']) ||
                !empty($datos['errores'])
            )
                disabled
                style="opacity:.5; cursor:not-allowed;"
            @endif
        >
            Crear grupo de Guardia Recurrente
        </button>
    </form>

</div>

    @endisset

</div>
</body>
</html>
