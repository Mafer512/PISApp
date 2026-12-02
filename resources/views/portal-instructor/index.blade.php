@extends('portal-instructor.layout')

@section(
    'title',
    'PISApp - Mis cursos'
)


@push('styles')

<style>
    .welcome-card {
        padding: 22px;
        margin-bottom: 24px;
    }

    .welcome-title {
        margin: 0 0 6px;
        color: #17233c;
        font-size: 18px;
        font-weight: 800;
    }

    .welcome-text {
        margin: 0;
        color: #6b7280;
        font-size: 13px;
        line-height: 1.5;
    }

    .summary-grid {
        margin-bottom: 28px;
        display: grid;
        grid-template-columns:
            repeat(
                4,
                minmax(0, 1fr)
            );
        gap: 14px;
    }

    .summary-card {
        padding: 18px;
    }

    .summary-number {
        color: #17233c;
        font-size: 25px;
        font-weight: 800;
    }

    .summary-label {
        margin-top: 5px;
        color: #6b7280;
        font-size: 12px;
    }

    .course-section {
        margin-bottom: 30px;
    }

    .section-title {
        margin: 0 0 14px;
        color: #17233c;
        font-size: 17px;
    }

    .courses-grid {
        display: grid;
        grid-template-columns:
            repeat(
                2,
                minmax(0, 1fr)
            );
        gap: 16px;
    }

    .course-card {
        padding: 20px;
    }

    .course-card-header {
        margin-bottom: 16px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
    }

    .course-name {
        margin-bottom: 5px;
        color: #17233c;
        font-size: 16px;
        font-weight: 800;
    }

    .course-group {
        color: #6b7280;
        font-size: 12px;
    }

    .course-data {
        display: grid;
        grid-template-columns:
            repeat(
                2,
                minmax(0, 1fr)
            );
        gap: 12px;
        margin-bottom: 18px;
    }

    .data-label {
        margin-bottom: 4px;
        color: #9ca3af;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .data-value {
        color: #374151;
        font-size: 13px;
        font-weight: 600;
    }

    .course-footer {
        padding-top: 15px;
        border-top: 1px solid #e5e7eb;
        display: flex;
        justify-content: flex-end;
    }

    @media (max-width: 900px) {
        .summary-grid {
            grid-template-columns:
                repeat(
                    2,
                    minmax(0, 1fr)
                );
        }

        .courses-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 520px) {
        .summary-grid {
            grid-template-columns: 1fr;
        }

        .course-data {
            grid-template-columns: 1fr;
        }
    }
</style>

@endpush


@section('content')

    <div class="page-header">

        <h1>
            Mis cursos
        </h1>

        <p>
            Consulta los cursos que tienes asignados,
            sus horarios y participantes.
        </p>

    </div>


    <div class="card welcome-card">

        <div class="welcome-title">
            Bienvenido,
            {{ $instructor->nombre }}
        </div>

        <p class="welcome-text">
            En este portal solamente se muestran
            los cursos que tienes asignados como instructor.
        </p>

    </div>


    <div class="summary-grid">

        <div class="card summary-card">

            <div class="summary-number">
                {{ $cursosProgramados->count() }}
            </div>

            <div class="summary-label">
                Cursos asignados
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $cursosActuales->count() }}
            </div>

            <div class="summary-label">
                En curso
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $cursosProximos->count() }}
            </div>

            <div class="summary-label">
                Próximos
            </div>

        </div>


        <div class="card summary-card">

            <div class="summary-number">
                {{ $cursosFinalizados->count() }}
            </div>

            <div class="summary-label">
                Finalizados
            </div>

        </div>

    </div>


    {{-- CURSOS ACTUALES --}}

    <section class="course-section">

        <h2 class="section-title">
            Cursos en curso
        </h2>


        @if ($cursosActuales->isNotEmpty())

            <div class="courses-grid">

                @foreach (
                    $cursosActuales
                    as $cursoProgramado
                )

                    <div class="card course-card">

                        <div class="course-card-header">

                            <div>

                                <div class="course-name">
                                    {{
                                        $cursoProgramado
                                            ->curso
                                            ?->nombre
                                        ?? 'Curso no disponible'
                                    }}
                                </div>

                                <div class="course-group">
                                    Grupo:
                                    {{
                                        $cursoProgramado
                                            ->grupo
                                            ?->codigo
                                        ?? '—'
                                    }}
                                </div>

                            </div>

                            <span class="badge badge-success">
                                En curso
                            </span>

                        </div>


                        <div class="course-data">

                            <div>

                                <div class="data-label">
                                    Inicio
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Término
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->fecha_fin
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Participantes
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->inscripciones_count
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Sesiones
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->sesiones
                                            ->count()
                                    }}
                                </div>

                            </div>

                        </div>


                        <div class="course-footer">

                            <a
                                href="{{
                                    route(
                                        'portal-instructor.show',
                                        $cursoProgramado
                                    )
                                }}"
                                class="button"
                            >
                                Ver curso
                            </a>

                        </div>

                    </div>

                @endforeach

            </div>

        @else

            <div class="card empty-state">
                No tienes cursos en desarrollo actualmente.
            </div>

        @endif

    </section>


    {{-- PRÓXIMOS CURSOS --}}

    <section class="course-section">

        <h2 class="section-title">
            Próximos cursos
        </h2>


        @if ($cursosProximos->isNotEmpty())

            <div class="courses-grid">

                @foreach (
                    $cursosProximos
                    as $cursoProgramado
                )

                    <div class="card course-card">

                        <div class="course-card-header">

                            <div>

                                <div class="course-name">
                                    {{
                                        $cursoProgramado
                                            ->curso
                                            ?->nombre
                                        ?? 'Curso no disponible'
                                    }}
                                </div>

                                <div class="course-group">
                                    Grupo:
                                    {{
                                        $cursoProgramado
                                            ->grupo
                                            ?->codigo
                                        ?? '—'
                                    }}
                                </div>

                            </div>

                            <span class="badge badge-info">
                                Próximo
                            </span>

                        </div>


                        <div class="course-data">

                            <div>

                                <div class="data-label">
                                    Inicio
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Término
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->fecha_fin
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Participantes
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->inscripciones_count
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Sesiones
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->sesiones
                                            ->count()
                                    }}
                                </div>

                            </div>

                        </div>


                        <div class="course-footer">

                            <a
                                href="{{
                                    route(
                                        'portal-instructor.show',
                                        $cursoProgramado
                                    )
                                }}"
                                class="button"
                            >
                                Ver curso
                            </a>

                        </div>

                    </div>

                @endforeach

            </div>

        @else

            <div class="card empty-state">
                No tienes próximos cursos asignados.
            </div>

        @endif

    </section>


    {{-- CURSOS FINALIZADOS --}}

    <section class="course-section">

        <h2 class="section-title">
            Cursos finalizados
        </h2>


        @if ($cursosFinalizados->isNotEmpty())

            <div class="courses-grid">

                @foreach (
                    $cursosFinalizados
                    as $cursoProgramado
                )

                    <div class="card course-card">

                        <div class="course-card-header">

                            <div>

                                <div class="course-name">
                                    {{
                                        $cursoProgramado
                                            ->curso
                                            ?->nombre
                                        ?? 'Curso no disponible'
                                    }}
                                </div>

                                <div class="course-group">
                                    Grupo:
                                    {{
                                        $cursoProgramado
                                            ->grupo
                                            ?->codigo
                                        ?? '—'
                                    }}
                                </div>

                            </div>

                            <span class="badge badge-gray">
                                Finalizado
                            </span>

                        </div>


                        <div class="course-data">

                            <div>

                                <div class="data-label">
                                    Inicio
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->fecha_inicio
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Término
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->fecha_fin
                                            ?->format('d/m/Y')
                                        ?? '—'
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Participantes
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->inscripciones_count
                                    }}
                                </div>

                            </div>


                            <div>

                                <div class="data-label">
                                    Sesiones
                                </div>

                                <div class="data-value">
                                    {{
                                        $cursoProgramado
                                            ->sesiones
                                            ->count()
                                    }}
                                </div>

                            </div>

                        </div>


                        <div class="course-footer">

                            <a
                                href="{{
                                    route(
                                        'portal-instructor.show',
                                        $cursoProgramado
                                    )
                                }}"
                                class="button"
                            >
                                Ver curso
                            </a>

                        </div>

                    </div>

                @endforeach

            </div>

        @else

            <div class="card empty-state">
                Todavía no tienes cursos finalizados.
            </div>

        @endif

    </section>

@endsection