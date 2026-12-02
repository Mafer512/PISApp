@extends('layouts.app')

@section('title', 'PISApp - Inicio')

@section('page-title', 'Inicio')

@push('styles')
.dashboard-page {
    display: grid;
    gap: 24px;
}

.dashboard-hero {
    position: relative;
    overflow: hidden;
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(280px, 0.55fr);
    gap: 28px;
    align-items: center;
    padding: 34px;
    border-radius: 24px;
    background:
        linear-gradient(135deg, #4b1830 0%, #64213e 62%, #7a2b4c 100%);
    color: #ffffff;
    box-shadow: 0 20px 50px rgba(58, 15, 36, 0.18);
}

.dashboard-hero::after {
    content: '';
    position: absolute;
    right: -90px;
    top: -110px;
    width: 310px;
    height: 310px;
    border: 1px solid rgba(255,255,255,0.13);
    border-radius: 50%;
    box-shadow:
        0 0 0 45px rgba(255,255,255,0.025),
        0 0 0 90px rgba(255,255,255,0.02);
}

.dashboard-hero-copy,
.dashboard-hero-panel {
    position: relative;
    z-index: 1;
}

.dashboard-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 13px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .09em;
    text-transform: uppercase;
    color: #ead8c2;
}

.dashboard-eyebrow::before {
    content: '';
    width: 22px;
    height: 2px;
    border-radius: 99px;
    background: #d2b47b;
}

.dashboard-hero h2 {
    margin: 0 0 12px;
    max-width: 700px;
    font-size: clamp(30px, 4vw, 44px);
    line-height: 1.08;
    letter-spacing: -.025em;
}

.dashboard-hero p {
    max-width: 720px;
    margin: 0;
    color: rgba(255,255,255,.82);
    font-size: 15px;
    line-height: 1.7;
}

/* Información de la cuenta autenticada */

.dashboard-session-detail {
    margin-top: 14px;
    color: rgba(255, 255, 255, 0.9);
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.dashboard-hero-panel {
    padding: 22px;
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 18px;
    background: rgba(255,255,255,.08);
    backdrop-filter: blur(4px);
}

.dashboard-hero-panel strong {
    display: block;
    margin-bottom: 10px;
    font-size: 15px;
}

.dashboard-hero-panel p {
    font-size: 13px;
    line-height: 1.55;
}

.dashboard-hero-action {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-top: 18px;
    min-height: 44px;
    padding: 10px 15px;
    border-radius: 11px;
    background: #ffffff;
    color: #4b1830;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
}

.dashboard-hero-action svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dashboard-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.metric-link {
    min-width: 0;
    padding: 20px;
    border: 1px solid var(--border);
    border-radius: 17px;
    background: #ffffff;
    color: inherit;
    text-decoration: none;
    box-shadow: var(--shadow-sm);
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}

.metric-link:hover {
    transform: translateY(-2px);
    border-color: var(--accent-soft-border);
    box-shadow: var(--shadow-md);
}

.metric-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 22px;
}

.metric-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: var(--accent-soft);
    color: var(--accent);
}

.metric-icon svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.metric-arrow {
    color: #9ca3af;
    font-size: 18px;
}

.metric-number {
    display: block;
    margin-bottom: 5px;
    color: var(--heading);
    font-size: 32px;
    font-weight: 800;
    letter-spacing: -.025em;
}

.metric-label {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.45;
}

.dashboard-section {
    display: grid;
    gap: 14px;
}

.dashboard-section-header {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 20px;
}

.dashboard-section-header h3 {
    margin: 0 0 4px;
    color: var(--heading);
    font-size: 19px;
}

.dashboard-section-header p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.quick-action {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    padding: 17px;
    border: 1px solid var(--border);
    border-radius: 15px;
    background: #ffffff;
    color: inherit;
    text-decoration: none;
    box-shadow: var(--shadow-xs);
    transition: border-color .18s ease, transform .18s ease, box-shadow .18s ease;
}

.quick-action:hover {
    transform: translateY(-1px);
    border-color: var(--accent-soft-border);
    box-shadow: var(--shadow-sm);
}

.quick-action-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 46px;
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background: #f7f3f1;
    color: var(--accent);
}

.quick-action-icon svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.quick-action-copy {
    min-width: 0;
}

.quick-action-copy strong {
    display: block;
    margin-bottom: 4px;
    color: var(--heading);
    font-size: 14px;
}

.quick-action-copy span {
    display: block;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.45;
}

.workflow-card {
    padding: 22px;
    border: 1px solid var(--border);
    border-radius: 17px;
    background: #ffffff;
    box-shadow: var(--shadow-xs);
}

.workflow-track {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0;
}

.workflow-step {
    position: relative;
    min-width: 0;
    padding: 4px 18px 4px 0;
}

.workflow-step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 20px;
    left: 42px;
    right: 10px;
    height: 1px;
    background: #e7ddd9;
}

.workflow-number {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    margin-bottom: 12px;
    border: 1px solid #e5d5cf;
    border-radius: 50%;
    background: #fffaf7;
    color: var(--accent);
    font-size: 13px;
    font-weight: 800;
}

.workflow-step strong {
    display: block;
    margin-bottom: 4px;
    color: var(--heading);
    font-size: 13px;
}

.workflow-step span {
    display: block;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.45;
}

@media (max-width: 1100px) {
    .dashboard-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 820px) {
    .dashboard-hero {
        grid-template-columns: 1fr;
        padding: 26px;
    }

    .workflow-track {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .workflow-step {
        display: grid;
        grid-template-columns: 44px minmax(0, 1fr);
        column-gap: 12px;
        padding: 0;
    }

    .workflow-step:not(:last-child)::after {
        display: none;
    }

    .workflow-number {
        grid-row: span 2;
        margin: 0;
    }
}

@media (max-width: 620px) {
    .dashboard-metrics,
    .quick-actions {
        grid-template-columns: 1fr;
    }

    .dashboard-hero {
        padding: 22px;
        border-radius: 18px;
    }
}
@endpush

@section('content')

<div class="dashboard-page">

    <section class="dashboard-hero">

        <div class="dashboard-hero-copy">

            <div class="dashboard-eyebrow">
                PISApp · AIFA
            </div>

            {{-- Bienvenida personalizada --}}

            <h2>
                @auth
                    Bienvenido, {{ auth()->user()->name }}.
                @else
                    Gestión de capacitación clara, ordenada y operativa.
                @endauth
            </h2>

            <p>
                Administra personal, grupos, cursos, instructores y vigencias
                desde un solo lugar. El flujo está organizado para llevarte
                rápidamente desde la información del personal hasta el cierre
                de la capacitación.
            </p>

            {{-- Identidad del administrador conectado --}}

            @auth
                <div class="dashboard-session-detail">
                    Cuenta: {{ auth()->user()->email }}
                    · Rol: {{ auth()->user()->esAdministrador() ? 'Administrador' : 'Usuario' }}
                </div>
            @endauth

        </div>

        <div class="dashboard-hero-panel">

            <strong>
                Flujo principal
            </strong>

            <p>
                Comienza con el concentrado de personal y continúa con grupos,
                instructores, documentación y resultados.
            </p>

            <a
                href="{{ route('importaciones.historica.index') }}"
                class="dashboard-hero-action"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" />
                </svg>
                Importar concentrado
            </a>

        </div>

    </section>

    <section class="dashboard-metrics" aria-label="Resumen general">

        <a
            href="{{ route('personas.index') }}"
            class="metric-link"
        >
            <div class="metric-top">
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0" />
                    </svg>
                </span>
                <span class="metric-arrow">→</span>
            </div>
            <span class="metric-number">{{ $totalPersonas }}</span>
            <span class="metric-label">Personal activo registrado</span>
        </a>

        <a
            href="{{ route('cursos.index') }}"
            class="metric-link"
        >
            <div class="metric-top">
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Zm0 0v16M8 7h8M8 11h6" />
                    </svg>
                </span>
                <span class="metric-arrow">→</span>
            </div>
            <span class="metric-number">{{ $totalCursos }}</span>
            <span class="metric-label">Cursos activos del catálogo</span>
        </a>

        <a
            href="{{ route('grupos.index') }}"
            class="metric-link"
        >
            <div class="metric-top">
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0-5ZM3 20v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2m1-7h1a4 4 0 0 1 4 4v3" />
                    </svg>
                </span>
                <span class="metric-arrow">→</span>
            </div>
            <span class="metric-number">{{ $totalGrupos }}</span>
            <span class="metric-label">Grupos registrados</span>
        </a>

        <a
            href="{{ route('reportes.index') }}"
            class="metric-link"
        >
            <div class="metric-top">
                <span class="metric-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 20V10m7 10V4m7 16v-7M3 20h18" />
                    </svg>
                </span>
                <span class="metric-arrow">→</span>
            </div>
            <span class="metric-number">{{ $totalAcreditaciones }}</span>
            <span class="metric-label">Acreditaciones registradas</span>
        </a>

    </section>

    <section class="dashboard-section">

        <div class="dashboard-section-header">
            <div>
                <h3>Acciones rápidas</h3>
                <p>Accede directamente a las tareas más frecuentes.</p>
            </div>
        </div>

        <div class="quick-actions">

            <a
                href="{{ route('importaciones.historica.index') }}"
                class="quick-action"
            >
                <span class="quick-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" />
                    </svg>
                </span>
                <span class="quick-action-copy">
                    <strong>Importar concentrado</strong>
                    <span>Actualizar personal e historial desde Excel.</span>
                </span>
            </a>

            <a
                href="{{ route('personas.create') }}"
                class="quick-action"
            >
                <span class="quick-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0m3-7v6m-3-3h6" />
                    </svg>
                </span>
                <span class="quick-action-copy">
                    <strong>Registrar personal</strong>
                    <span>Agregar una persona de forma manual.</span>
                </span>
            </a>

            <a
                href="{{ route('grupos.create') }}"
                class="quick-action"
            >
                <span class="quick-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM3 20v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2m4-5v6m-3-3h6" />
                    </svg>
                </span>
                <span class="quick-action-copy">
                    <strong>Crear grupo</strong>
                    <span>Iniciar un nuevo grupo de capacitación.</span>
                </span>
            </a>

            <a
                href="{{ route('instructores.index') }}"
                class="quick-action"
            >
                <span class="quick-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 7 12 3l9 4-9 4Zm3 3v5c0 2 3 4 6 4s6-2 6-4v-5M21 8v6" />
                    </svg>
                </span>
                <span class="quick-action-copy">
                    <strong>Instructores</strong>
                    <span>Consultar instructores y certificaciones.</span>
                </span>
            </a>

            <a
                href="{{ route('vigencias.index') }}"
                class="quick-action"
            >
                <span class="quick-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Zm4 9 2 2 4-4" />
                    </svg>
                </span>
                <span class="quick-action-copy">
                    <strong>Revisar vigencias</strong>
                    <span>Detectar acreditaciones próximas a vencer.</span>
                </span>
            </a>

            <a
                href="{{ route('reportes.index') }}"
                class="quick-action"
            >
                <span class="quick-action-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 20V10m7 10V4m7 16v-7M3 20h18" />
                    </svg>
                </span>
                <span class="quick-action-copy">
                    <strong>Consultar reportes</strong>
                    <span>Ver indicadores y resultados de capacitación.</span>
                </span>
            </a>

        </div>

    </section>

    <section class="dashboard-section">

        <div class="dashboard-section-header">
            <div>
                <h3>Flujo de capacitación</h3>
                <p>Una guía rápida para ubicar cada etapa dentro de PISApp.</p>
            </div>
        </div>

        <div class="workflow-card">

            <div class="workflow-track">

                <div class="workflow-step">
                    <span class="workflow-number">1</span>
                    <strong>Personal</strong>
                    <span>Concentrado, perfiles y situación vigente.</span>
                </div>

                <div class="workflow-step">
                    <span class="workflow-number">2</span>
                    <strong>Grupos</strong>
                    <span>Participantes, plan y calendario.</span>
                </div>

                <div class="workflow-step">
                    <span class="workflow-number">3</span>
                    <strong>Instructores</strong>
                    <span>Asignación conforme a autorizaciones.</span>
                </div>

                <div class="workflow-step">
                    <span class="workflow-number">4</span>
                    <strong>Documentación</strong>
                    <span>Listas, comunicados y folios.</span>
                </div>

                <div class="workflow-step">
                    <span class="workflow-number">5</span>
                    <strong>Resultados</strong>
                    <span>Calificaciones, acreditaciones y cierre.</span>
                </div>

            </div>

        </div>

    </section>

</div>

@endsection