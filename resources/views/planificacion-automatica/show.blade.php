
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Planificación automática | PISApp</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 20px;
            background: #f3f5f9;
            color: #243247;
            font-family: Arial, sans-serif;
            line-height: 1.5;
        }

        .contenedor {
            max-width: 1200px;
            margin: 0 auto;
        }

        .volver {
            display: inline-block;
            margin-bottom: 18px;
            color: #215c9b;
            text-decoration: none;
            font-weight: bold;
        }

        .panel {
            background: #ffffff;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        }

        h1 {
            margin: 0 0 10px;
            color: #183153;
        }

        h2 {
            margin-top: 0;
            color: #183153;
        }

        h3 {
            margin-top: 0;
            color: #203d61;
        }

        .subtitulo {
            color: #64748b;
            margin-top: 0;
        }

        .encabezado {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .etiqueta-borrador {
            display: inline-block;
            padding: 8px 12px;
            background: #fff2d6;
            color: #8a5700;
            border-radius: 20px;
            font-weight: bold;
            font-size: 13px;
        }

        .resumen {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .indicador {
            padding: 20px;
            background: #eef3fa;
            border-radius: 10px;
        }

        .numero {
            font-size: 30px;
            font-weight: bold;
            color: #183153;
        }

        .etiqueta {
            color: #64748b;
            margin-top: 4px;
        }

        .curso {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-top: 18px;
        }

        .curso-cabecera {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .curso-cabecera h3 {
            margin: 0;
        }

        .estado {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            background: #fff2d6;
            color: #8a5700;
            font-size: 12px;
            font-weight: bold;
        }

        .estado.generado {
            background: #e6f5ec;
            color: #20633d;
        }

        .datos-curso {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }

        .dato {
            min-width: 150px;
        }

        .dato strong {
            display: block;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .seccion {
            margin-top: 20px;
        }

        .seccion h4 {
            margin: 0 0 10px;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 450px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #f5f7fb;
            color: #475569;
        }

        .mensaje {
            background: #f1f5f9;
            border-radius: 8px;
            padding: 12px;
            color: #64748b;
        }

        .problema {
            background: #fff4e5;
            border-left: 4px solid #df9e32;
            border-radius: 5px;
            padding: 10px 14px;
            margin-bottom: 8px;
            color: #805300;
        }

        .instructor {
            background: #f1f6fd;
            border: 1px solid #dbe7f5;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 8px;
        }

        .instructor small {
            display: block;
            margin-top: 4px;
            color: #64748b;
        }

        .advertencia {
            background: #fff6e5;
            border-left: 4px solid #dfa633;
            padding: 16px 18px;
            border-radius: 8px;
        }

        .advertencia ul {
            margin-bottom: 0;
            padding-left: 20px;
        }

        .nota {
            color: #64748b;
            font-size: 13px;
        }

        @media (max-width: 640px) {
            .panel {
                padding: 16px;
            }

            .curso {
                padding: 14px;
            }
        }
    </style>
</head>

<body>
<div class="contenedor">

    <a
        class="volver"
        href="{{ route('grupos.show', $grupo->id) }}"
    >
        ← Volver al grupo
    </a>

    <!-- ENCABEZADO -->

    <section class="panel">
        <div class="encabezado">
            <div>
                <h1>Planificación automática</h1>

                <p class="subtitulo">
                    Grupo:
                    <strong>
                        {{ $grupo->codigo ?? $grupo->id }}
                    </strong>
                </p>
            </div>

            <span class="etiqueta-borrador">
                BORRADOR SIN APROBAR
            </span>
        </div>

        <p>
            Propuesta preliminar de horarios
            e instructores para los cursos
            del grupo.
        </p>

        <p class="nota">
            Los resultados se calculan para consulta.
            No se guardan sesiones ni se asignan
            instructores desde esta pantalla.
        </p>
    </section>

    <!-- RESUMEN -->

    <section class="panel">
        <h2>Resumen de planificación</h2>

        <div class="resumen">
            <div class="indicador">
                <div class="numero">
                    {{ $borrador['total_cursos'] ?? 0 }}
                </div>

                <div class="etiqueta">
                    Cursos analizados
                </div>
            </div>

            <div class="indicador">
                <div class="numero">
                    {{ $borrador['cursos_pendientes'] ?? 0 }}
                </div>

                <div class="etiqueta">
                    Cursos pendientes
                </div>
            </div>

            <div class="indicador">
                <div class="numero">
                    {{ data_get(
                        $borrador,
                        'auditoria.sesiones_propuestas',
                        0
                    ) }}
                </div>

                <div class="etiqueta">
                    Sesiones propuestas
                </div>
            </div>

            <div class="indicador">
                <div class="numero">
                    {{ data_get(
                        $borrador,
                        'auditoria.empalmes_detectados',
                        0
                    ) }}
                </div>

                <div class="etiqueta">
                    Empalmes detectados
                </div>
            </div>
        </div>
    </section>

    <!-- CURSOS -->

    <section class="panel">
        <h2>Planificación por curso</h2>

        @forelse (($borrador['cursos'] ?? []) as $curso)

            <article class="curso">

                <div class="curso-cabecera">
                    <h3>
                        {{ $curso['curso'] ?? 'Curso sin nombre' }}
                    </h3>

                    <span class="estado
                        {{ ($curso['estado'] ?? '') ===
                           'PROPUESTA_GENERADA'
                           ? 'generado' : '' }}">
                        {{ $curso['estado'] ?? 'SIN ESTADO' }}
                    </span>
                </div>

                <div class="datos-curso">
                    <div class="dato">
                        <strong>ID programado</strong>

                        {{ $curso['curso_programado_id'] ?? 'N/D' }}
                    </div>

                    <div class="dato">
                        <strong>Duración</strong>

                        @if (
                            ($curso['duracion_horas'] ?? null)
                            !== null
                        )
                            {{ $curso['duracion_horas'] }} horas
                        @else
                            Sin definir
                        @endif
                    </div>

                    <div class="dato">
                        <strong>Sesiones propuestas</strong>

                        {{ count(
                            $curso['sesiones_propuestas'] ?? []
                        ) }}
                    </div>

                    <div class="dato">
                        <strong>Evaluación de instructores</strong>

                        {{
                            $curso['estado_instructores']
                            ?? 'NO_EVALUADOS'
                        }}
                    </div>
                </div>

                <!-- SESIONES PROPUESTAS -->

                <div class="seccion">
                    <h4>
                        Calendario de sesiones propuestas
                    </h4>

                    @if (
                        !empty(
                            $curso['sesiones_propuestas'] ?? []
                        )
                    )
                        <div class="tabla-contenedor">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Inicio</th>
                                        <th>Fin</th>
                                        <th>Duración</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach (
                                        $curso['sesiones_propuestas']
                                        as $sesion
                                    )
                                        <tr>
                                            <td>
                                                {{ data_get(
                                                    $sesion,
                                                    'fecha',
                                                    'N/D'
                                                ) }}
                                            </td>

                                            <td>
                                                {{ data_get(
                                                    $sesion,
                                                    'hora_inicio',
                                                    'N/D'
                                                ) }}
                                            </td>

                                            <td>
                                                {{ data_get(
                                                    $sesion,
                                                    'hora_fin',
                                                    'N/D'
                                                ) }}
                                            </td>

                                            <td>
                                                {{
                                                    data_get(
                                                        $sesion,
                                                        'duracion_minutos',
                                                        0
                                                    )
                                                }}
                                                min
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="mensaje">
                            Todavía no hay sesiones propuestas
                            para este curso.
                        </div>
                    @endif
                </div>

                <!-- INSTRUCTORES CANDIDATOS -->

                <div class="seccion">
                    <h4>Instructores candidatos</h4>

                    @if (
                        !empty(
                            $curso['instructores'] ?? []
                        )
                    )
                        @foreach (
                            $curso['instructores']
                            as $instructor
                        )
                            <div class="instructor">

                                <strong>
                                    {{
                                        data_get(
                                            $instructor,
                                            'nombre',
                                            data_get(
                                                $instructor,
                                                'instructor.nombre',
                                                data_get(
                                                    $instructor,
                                                    'nombre_externo',
                                                    'Instructor candidato'
                                                )
                                            )
                                        )
                                    }}
                                </strong>

                                <small>
                                    ID:
                                    {{
                                        data_get(
                                            $instructor,
                                            'instructor_id',
                                            data_get(
                                                $instructor,
                                                'id',
                                                'N/D'
                                            )
                                        )
                                    }}
                                </small>

                                <small>
                                    Estado de evaluación:
                                    {{
                                        data_get(
                                            $instructor,
                                            'estado',
                                            data_get(
                                                $instructor,
                                                'disponibilidad',
                                                'Consultar evaluación'
                                            )
                                        )
                                    }}
                                </small>

                            </div>
                        @endforeach

                        <p class="nota">
                            Estos instructores son candidatos.
                            Ninguno ha sido asignado todavía.
                        </p>
                    @else
                        <div class="mensaje">
                            No hay instructores candidatos
                            disponibles para mostrar.

                            @if (
                                ($curso['estado_instructores']
                                ?? 'NO_EVALUADOS')
                                === 'NO_EVALUADOS'
                            )
                                Primero se necesitan
                                sesiones propuestas válidas.
                            @endif
                        </div>
                    @endif
                </div>

                <!-- OBSERVACIONES -->

                <div class="seccion">
                    <h4>Observaciones y conflictos</h4>

                    @forelse (
                        ($curso['problemas'] ?? [])
                        as $problema
                    )
                        <div class="problema">
                            {{ $problema }}
                        </div>
                    @empty
                        <div class="mensaje">
                            El generador no reportó problemas
                            para este curso.

                            Esto no equivale a una aprobación
                            definitiva.
                        </div>
                    @endforelse
                </div>

            </article>

        @empty

            <div class="mensaje">
                No se encontraron cursos para analizar.
            </div>

        @endforelse
    </section>

    <!-- ADVERTENCIAS GENERALES -->

    <section class="panel">
        <h2>Validaciones pendientes</h2>

        <div class="advertencia">
            <strong>
                La planificación aún no está aprobada.
            </strong>

            <ul>
                @foreach (
                    ($borrador['advertencias'] ?? [])
                    as $advertencia
                )
                    <li>{{ $advertencia }}</li>
                @endforeach
            </ul>
        </div>

        <p class="nota">
            No se han guardado horarios,
            asignaciones de instructores
            ni cambios a los cursos
            desde esta vista.
        </p>
    </section>

</div>
</body>
</html>
