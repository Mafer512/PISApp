// DashboardController@index + resources/views/dashboard.blade.php
import { html } from '../../lib/html.js';
import { from, run } from '../../lib/api.js';
import * as auth from '../../lib/session.js';
import css from '../../styles/dashboard.css?inline';

const ICON = {
    importar: 'M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3',
    personal: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0',
    cursos: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Zm0 0v16M8 7h8M8 11h6',
    grupos: 'M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM3 20v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2m1-7h1a4 4 0 0 1 4 4v3',
    reportes: 'M5 20V10m7 10V4m7 16v-7M3 20h18',
    registrar: 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0m3-7v6m-3-3h6',
    crearGrupo: 'M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM3 20v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2m4-5v6m-3-3h6',
    instructores: 'M3 7 12 3l9 4-9 4Zm3 3v5c0 2 3 4 6 4s6-2 6-4v-5M21 8v6',
    vigencias: 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Zm4 9 2 2 4-4',
};
const svg = (d) => html`<svg viewBox="0 0 24 24"><path d="${d}" /></svg>`;

const count = (table, filter) => {
    let q = from(table).select('id', { count: 'exact', head: true });
    if (filter) q = filter(q);
    return run(q).then((r) => r.count ?? 0);
};

const metric = (href, icono, numero, etiqueta) => html`<a href="${href}" class="metric-link">
    <div class="metric-top">
        <span class="metric-icon" aria-hidden="true">${svg(ICON[icono])}</span>
        <span class="metric-arrow">→</span>
    </div>
    <span class="metric-number">${numero}</span>
    <span class="metric-label">${etiqueta}</span>
</a>`;

const quick = (href, icono, titulo, texto) => html`<a href="${href}" class="quick-action">
    <span class="quick-action-icon" aria-hidden="true">${svg(ICON[icono])}</span>
    <span class="quick-action-copy"><strong>${titulo}</strong><span>${texto}</span></span>
</a>`;

export default {
    name: 'dashboard',
    title: 'Inicio',
    pageTitle: 'Inicio',
    role: 'admin',
    css,
    async render() {
        const [totalPersonas, totalCursos, totalGrupos, totalAcreditaciones] = await Promise.all([
            count('personas', (q) => q.eq('activo', true)),
            count('cursos', (q) => q.eq('activo', true)),
            count('grupos'),
            count('resultados_capacitacion', (q) => q.eq('acreditado', true)),
        ]);
        const u = auth.user();

        return html`<div class="dashboard-page">
            <section class="dashboard-hero">
                <div class="dashboard-hero-copy">
                    <div class="dashboard-eyebrow">PISApp · AIFA</div>
                    <h2>Bienvenido, ${u.name}.</h2>
                    <p>
                        Administra personal, grupos, cursos, instructores y vigencias
                        desde un solo lugar. El flujo está organizado para llevarte
                        rápidamente desde la información del personal hasta el cierre
                        de la capacitación.
                    </p>
                    <div class="dashboard-session-detail">
                        Cuenta: ${u.email} · Rol: ${auth.esAdministrador() ? 'Administrador' : 'Usuario'}
                    </div>
                </div>

                <div class="dashboard-hero-panel">
                    <strong>Flujo principal</strong>
                    <p>
                        Comienza con el registro del personal y continúa con grupos,
                        instructores, documentación y resultados.
                    </p>
                    <a href="#/personas/crear" class="dashboard-hero-action">
                        ${svg(ICON.registrar)}
                        Registrar personal
                    </a>
                </div>
            </section>

            <section class="dashboard-metrics" aria-label="Resumen general">
                ${metric('#/personas', 'personal', totalPersonas, 'Personal activo registrado')}
                ${metric('#/cursos', 'cursos', totalCursos, 'Cursos activos del catálogo')}
                ${metric('#/grupos', 'grupos', totalGrupos, 'Grupos registrados')}
                ${metric('#/reportes', 'reportes', totalAcreditaciones, 'Acreditaciones registradas')}
            </section>

            <section class="dashboard-section">
                <div class="dashboard-section-header">
                    <div>
                        <h3>Acciones rápidas</h3>
                        <p>Accede directamente a las tareas más frecuentes.</p>
                    </div>
                </div>

                <div class="quick-actions">
                    ${quick('#/personas/crear', 'registrar', 'Registrar personal', 'Agregar una persona de forma manual.')}
                    ${quick('#/grupos/crear', 'crearGrupo', 'Crear grupo', 'Iniciar un nuevo grupo de capacitación.')}
                    ${quick('#/instructores', 'instructores', 'Instructores', 'Consultar instructores y certificaciones.')}
                    ${quick('#/vigencias', 'vigencias', 'Revisar vigencias', 'Detectar acreditaciones próximas a vencer.')}
                    ${quick('#/reportes', 'reportes', 'Consultar reportes', 'Ver indicadores y resultados de capacitación.')}
                    ${quick('#/configuracion', 'cursos', 'Configuración', 'Usuarios, numeración oficial y niveles AVSEC.')}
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
                        <div class="workflow-step"><span class="workflow-number">1</span><strong>Personal</strong><span>Concentrado, perfiles y situación vigente.</span></div>
                        <div class="workflow-step"><span class="workflow-number">2</span><strong>Grupos</strong><span>Participantes, plan y calendario.</span></div>
                        <div class="workflow-step"><span class="workflow-number">3</span><strong>Instructores</strong><span>Asignación conforme a autorizaciones.</span></div>
                        <div class="workflow-step"><span class="workflow-number">4</span><strong>Documentación</strong><span>Listas, comunicados y folios.</span></div>
                        <div class="workflow-step"><span class="workflow-number">5</span><strong>Resultados</strong><span>Calificaciones, acreditaciones y cierre.</span></div>
                    </div>
                </div>
            </section>
        </div>`;
    },
};
