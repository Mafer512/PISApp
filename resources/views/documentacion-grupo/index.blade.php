<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Documentación de capacitación</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f5f8;
            color: #172b4d;
        }

        .contenedor {
            max-width: 1100px;
            margin: 45px auto;
            padding: 25px;
        }

        .encabezado,
        .tarjeta {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }

        h1 {
            margin-top: 0;
        }

        .datos {
            color: #64748b;
            margin-top: 12px;
        }

        .curso {
            border: 1px solid #e2e8f0;
            padding: 20px;
            border-radius: 10px;
            margin-top: 18px;
        }

        .acciones {
            display: flex;
            gap: 12px;
            margin-top: 18px;
            flex-wrap: wrap;
        }

        .boton {
            background: #45192f;
            color: white;
            padding: 11px 16px;
            border-radius: 7px;
            text-decoration: none;
        }

        .pendiente {
            background: #fff2d8;
            color: #8a5700;
            padding: 9px 12px;
            border-radius: 7px;
            display: inline-block;
            margin-top: 10px;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="contenedor">

    <section class="encabezado">
        <h1>Documentación de capacitación</h1>

        <p>
            <strong>Grupo:</strong>
            {{ $grupo->codigo }}
        </p>

        <p class="datos">
            Participantes registrados:
            <strong>{{ $totalParticipantes }}</strong>
        </p>

        <p class="datos">
            Lugar:
            {{ $grupo->lugar ?: 'Pendiente de confirmar' }}
        </p>

        <span class="pendiente">
            Documentación en preparación
        </span>
    </section>

    <section class="tarjeta">
        <h2>Cursos del grupo</h2>

        @forelse ($cursos as $cursoProgramado)

            <div class="curso">

                <h3>
                    {{ $cursoProgramado->curso?->nombre ?? 'Curso sin nombre' }}
                </h3>

                <p>
                    <strong>Inicio:</strong>
                    {{ \Illuminate\Support\Carbon::parse($cursoProgramado->fecha_inicio)->format('d/m/Y') }}
                </p>

                <p>
                    <strong>Término:</strong>
                    {{ \Illuminate\Support\Carbon::parse($cursoProgramado->fecha_fin)->format('d/m/Y') }}
                </p>

                
<div class="acciones">
    <a
        class="boton"
        href="{{ route('grupos.documentacion.anexo-a.word', [
            'grupo' => $grupo->id,
            'cursoProgramado' => $cursoProgramado->id,
        ]) }}"
    >
        Generar Anexo A en Word
    </a>
</div>

        @empty
            <p>Este grupo todavía no tiene cursos programados.</p>
        @endforelse

    </section>

</div>

</body>
</html>
