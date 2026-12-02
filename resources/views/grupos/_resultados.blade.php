{{-- CALIFICACIONES Y RESULTADOS --}}

<style>
    .grupo-detalle .result-course {
        margin-bottom: 22px;
        padding: 18px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background: #fafafa;
    }

    .grupo-detalle .result-course:last-child {
        margin-bottom: 0;
    }

    .grupo-detalle .result-course-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 16px;
    }

    .grupo-detalle .result-course-name {
        color: #17233c;
        font-size: 16px;
        font-weight: 700;
    }

    .grupo-detalle .result-course-date {
        margin-top: 4px;
        color: #6b7280;
        font-size: 12px;
    }

    .grupo-detalle .result-row {
        display: grid;
        grid-template-columns:
            minmax(190px, 1.5fr)
            minmax(130px, .7fr)
            minmax(150px, .9fr)
            minmax(270px, 1.8fr);
        gap: 16px;
        align-items: start;
        padding: 16px 0;
        border-top: 1px solid #e5e7eb;
    }

    .grupo-detalle .result-person {
        color: #17233c;
        font-weight: 700;
    }

    .grupo-detalle .result-meta {
        margin-top: 4px;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.5;
    }

    .grupo-detalle .result-form {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .grupo-detalle .result-form input,
    .grupo-detalle .result-form textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 9px 10px;
        border: 1px solid #d1d5db;
        border-radius: 7px;
        font-size: 13px;
        background: #ffffff;
    }

    .grupo-detalle .result-form textarea {
        min-height: 60px;
        resize: vertical;
    }

    .grupo-detalle .result-form input:focus,
    .grupo-detalle .result-form textarea:focus {
        outline: none;
        border-color: #64748b;
        box-shadow:
            0 0 0 2px rgba(100, 116, 139, 0.12);
    }

    .grupo-detalle .btn-result {
        align-self: flex-start;
        padding: 9px 13px;
        border: 0;
        border-radius: 7px;
        background: #334155;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .grupo-detalle .btn-result:hover {
        background: #1e293b;
    }

    .grupo-detalle .result-disabled {
        padding: 10px 12px;
        border-radius: 7px;
        background: #f3f4f6;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.5;
    }

    @media (max-width: 1100px) {
        .grupo-detalle .result-row {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 700px) {
        .grupo-detalle .result-row {
            grid-template-columns: 1fr;
        }

        .grupo-detalle .result-course-header {
            flex-direction: column;
        }
    }
</style>


<div class="card detail-card">

    <div class="card-title">
        Calificaciones y resultados
    </div>

    <div class="section-help">
        Captura las calificaciones de los participantes
        cuando el curso haya finalizado.
    </div>


    @if ($grupo->cursosProgramados->count() > 0)

        @foreach (
            $grupo->cursosProgramados
            as $cursoProgramado
        )

            @php
                $cursoFinalizado =
                    $cursoProgramado->fecha_fin
                    && !$cursoProgramado
                        ->fecha_fin
                        ->isAfter(today());
            @endphp


            <div class="result-course">

                <div class="result-course-header">

                    <div>

                        <div class="result-course-name">
                            {{ $cursoProgramado->orden }}.
                            {{
                                $cursoProgramado
                                    ->curso
                                    ?->nombre
                                ?? 'Curso no disponible'
                            }}
                        </div>

                        <div class="result-course-date">

                            @if (
                                $cursoProgramado->fecha_inicio
                                && $cursoProgramado->fecha_fin
                            )

                                {{
                                    $cursoProgramado
                                        ->fecha_inicio
                                        ->format('d/m/Y')
                                }}

                                a

                                {{
                                    $cursoProgramado
                                        ->fecha_fin
                                        ->format('d/m/Y')
                                }}

                            @else

                                Sin fechas definidas

                            @endif

                        </div>

                    </div>


                    <div>

                        @if ($cursoFinalizado)

                            <span class="badge badge-green">
                                Disponible para evaluar
                            </span>

                        @else

                            <span class="badge badge-yellow">
                                Pendiente de finalizar
                            </span>

                        @endif

                    </div>

                </div>


                @if (
                    $cursoProgramado
                        ->inscripciones
                        ->count() > 0
                )

                    @foreach (
                        $cursoProgramado->inscripciones
                        as $inscripcion
                    )

                        @php
                            $resultado =
                                $inscripcion->resultado;

                            $puedeCapturar =
                                $cursoFinalizado
                                && $inscripcion->estado
                                    !== 'cancelada'
                                && $inscripcion->elegible;
                        @endphp


                        <div class="result-row">

                            {{-- PARTICIPANTE --}}
                            <div>

                                <div class="result-person">

                                    {{
                                        $inscripcion
                                            ->persona
                                            ?->nombre_completo
                                        ?? 'Persona no disponible'
                                    }}

                                </div>

                                <div class="result-meta">

                                    Inscripción:
                                    {{
                                        ucfirst(
                                            $inscripcion->estado
                                        )
                                    }}

                                    <br>

                                    @if ($inscripcion->elegible)

                                        Elegible

                                    @else

                                        No elegible

                                    @endif

                                </div>

                            </div>


                            {{-- RESULTADO --}}
                            <div>

                                @if ($resultado)

                                    @if ($resultado->acreditado)

                                        <span
                                            class="badge badge-green"
                                        >
                                            Acreditado
                                        </span>

                                    @else

                                        <span
                                            class="badge badge-red"
                                        >
                                            No acreditado
                                        </span>

                                    @endif


                                    <div class="result-meta">

                                        Calificación:

                                        <strong>
                                            {{
                                                number_format(
                                                    (float)
                                                    $resultado
                                                        ->calificacion_final,
                                                    2
                                                )
                                            }}
                                        </strong>

                                    </div>

                                @else

                                    <span
                                        class="badge badge-gray"
                                    >
                                        Pendiente
                                    </span>

                                @endif

                            </div>


                            {{-- VIGENCIA --}}
                            <div>

                                @if (
                                    $resultado
                                    && $resultado->acreditado
                                )

                                    <div class="result-meta">

                                        Acreditación:

                                        <br>

                                        <strong>
                                            {{
                                                $resultado
                                                    ->fecha_acreditacion
                                                    ?->format('d/m/Y')
                                                ?? '—'
                                            }}
                                        </strong>

                                        <br><br>

                                        Vencimiento:

                                        <br>

                                        <strong>
                                            {{
                                                $resultado
                                                    ->fecha_vencimiento
                                                    ?->format('d/m/Y')
                                                ?? 'Sin vencimiento'
                                            }}
                                        </strong>

                                    </div>

                                @elseif ($resultado)

                                    <div class="result-meta">
                                        No genera vigencia.
                                    </div>

                                @else

                                    <div class="result-meta">
                                        Sin resultado.
                                    </div>

                                @endif

                            </div>


                            {{-- CAPTURA --}}
                            <div>

                                @if (
                                    $inscripcion->estado
                                    === 'cancelada'
                                )

                                    <div class="result-disabled">
                                        Esta inscripción fue cancelada.
                                    </div>

                                @elseif (!$inscripcion->elegible)

                                    <div class="result-disabled">
                                        La persona no es elegible
                                        para acreditar este curso.
                                    </div>

                                @elseif (!$cursoFinalizado)

                                    <div class="result-disabled">

                                        La calificación estará
                                        disponible al finalizar
                                        el curso.

                                        @if (
                                            $cursoProgramado
                                                ->fecha_fin
                                        )

                                            <br>

                                            Fecha de finalización:

                                            <strong>
                                                {{
                                                    $cursoProgramado
                                                        ->fecha_fin
                                                        ->format('d/m/Y')
                                                }}
                                            </strong>

                                        @endif

                                    </div>

                                @elseif ($puedeCapturar)

                                    <form
                                        method="POST"
                                        action="{{
                                            route(
                                                'grupos.cursos.resultados.store',
                                                [
                                                    'grupo' =>
                                                        $grupo,

                                                    'cursoProgramado' =>
                                                        $cursoProgramado,

                                                    'inscripcion' =>
                                                        $inscripcion,
                                                ]
                                            )
                                        }}"
                                        class="result-form"
                                    >

                                        @csrf


                                        <input
                                            type="number"
                                            name="calificacion"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            value="{{
                                                old(
                                                    'calificacion',
                                                    $resultado
                                                        ?->calificacion_final
                                                )
                                            }}"
                                            placeholder="Calificación 0 - 100"
                                            required
                                        >


                                        <textarea
                                            name="observaciones"
                                            maxlength="1000"
                                            placeholder="Observaciones opcionales"
                                        >{{ old(
                                            'observaciones',
                                            $resultado
                                                ?->observaciones
                                        ) }}</textarea>


                                        <button
                                            type="submit"
                                            class="btn-result"
                                        >

                                            @if ($resultado)

                                                Actualizar resultado

                                            @else

                                                Guardar calificación

                                            @endif

                                        </button>

                                    </form>

                                @endif

                            </div>

                        </div>

                    @endforeach

                @else

                    <div class="empty-state">

                        Este curso todavía no tiene
                        participantes inscritos.

                    </div>

                @endif

            </div>

        @endforeach

    @else

        <div class="empty-state">
            No hay cursos programados.
        </div>

    @endif

</div>