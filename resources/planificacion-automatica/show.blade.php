<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Planificación automática - PISApp</title>

    <style>
        body {
            margin: 0;
            padding: 30px;
            background: #f3f5f9;
            color: #243247;
            font-family: Arial, sans-serif;
        }

        .contenedor {
            max-width: 1150px;
            margin: 0 auto;
        }

        .panel {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px #0000000a;
        }

        h1 {
            margin-top: 0;
            color: #183153;
        }

        .resumen {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .indicador {
            flex: 1;
            min-width: 150px;
            padding: 18px;
            background: #eef3fa;
            border-radius: 10px;
        }

        .numero {
            font-size: 30px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .etiqueta {
            color: #63748a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 14px;
            border-bottom: 1px solid #e5e9f0;
            vertical-align: top;
        }

        th {
            background: #f6f8fb;
        }

        .pendiente {
            color: #9a6000;
            font-weight: bold;
        }

        .observacion {
            color: #a33a30;
        }

        .advertencia {
            background: #fff6e5;
            border-left: 4px solid #e0a32f;
            padding: 16px;
            border-radius: 6px;
        }

        .volver {
            display: inline-block;
            margin-bottom: 20px;
            color: #1e5b9e;
            text-decoration: none;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }
    </style>
</head>

<body>
<div class="contenedor">

    <a class="volver"
       href="{{ route('grupos.show', $grupo->id) }}">
        ← Volver al grupo
    </a>

    <div class="panel">
        <h1>Planificación automática</h1>

        <p>
            Grupo:
            <strong>{{ $grupo->codigo }}</strong>
        </p>

        <p>
            Borrador preliminar de capacitación.
            Esta pantalla es únicamente de consulta.
        </p>
    </div>

    <div class="panel">
        <h2>Resumen de planificación</h2>

        <div class="resumen">
            <div class="indicador">
                <div class="numero">
                    {{ $borrador['total_cursos'] }}
                </div>
                <div class="etiqueta">
                    Cursos analizados
                </div>
            </div>

            <div class="indicador">
                <div class="numero">
                    {{ $borrador['cursos_pendientes'] }}
                </div>
                <div class="etiqueta">
                    Cursos pendientes
                </div>
            </div>

            <div class="indicador">
                <div class="numero">
                    {{ $borrador['auditoria']['sesiones_propuestas'] ?? 0 }}
                </div>
                <div class="etiqueta">
                    Sesiones propuestas
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Cursos del grupo</h2>

        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Curso</th>
                        <th>Estado</th>
                        <th>Duración</th>
                        <th>Instructores</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($borrador['cursos'] as $curso)
                        <tr>
                            <td>
                                {{ $curso['curso'] }}
                            </td>

                            <td class="pendiente">
                                {{ $curso['estado'] }}
                            </td>

                            <td>
                                @if ($curso['duracion_horas'] !== null)
                                    {{ $curso['duracion_horas'] }} h
                                @else
                                    Sin definir
                                @endif
                            </td>

                            <td>
                                @forelse ($curso['instructores'] as $instructor)
                                    <div>
                                        {{ $instructor['nombre_externo']
                                            ?? 'Instructor registrado' }}
                                        —
                                        {{ $instructor['disponibilidad']
                                            ?? 'NO_EVALUADA' }}
                                    </div>
                                @empty
                                    No evaluados
                                @endforelse
                            </td>

                            <td>
                                @forelse ($curso['problemas'] as $problema)
                                    <div class="observacion">
                                        {{ $problema }}
                                    </div>
                                @empty
                                    Sin observaciones registradas
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="advertencia">
            <strong>Borrador no aprobado.</strong>

            <p>
                La planificación automática sigue en desarrollo.
                Las propuestas no se guardan ni se asignan
                automáticamente.
            </p>

            <p>
                Faltan duraciones oficiales y validaciones
                institucionales antes de habilitar la aprobación.
            </p>
        </div>
    </div>

</div>
</body>
</html>
