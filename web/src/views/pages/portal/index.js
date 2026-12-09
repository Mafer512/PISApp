// PortalInstructorController@index + resources/views/portal-instructor/index.blade.php
import { html } from '../../../lib/html.js';
import { from, run, fetchAll } from '../../../lib/api.js';
import { instructor } from '../../../lib/session.js';
import { fecha, today } from '../../../lib/format.js';
import cssLayout from '../../../styles/portal-instructor_layout.css?inline';
import cssIndex from '../../../styles/portal-instructor_index.css?inline';

function tarjeta(cp, badge) {
    return html`<div class="card course-card">
    <div class="course-card-header">
        <div>
            <div class="course-name">${cp.curso_nombre ?? 'Curso no disponible'}</div>
            <div class="course-group">Grupo: ${cp.grupo_codigo ?? '—'}</div>
        </div>
        ${badge}
    </div>
    <div class="course-data">
        <div><div class="data-label">Inicio</div><div class="data-value">${fecha(cp.fecha_inicio)}</div></div>
        <div><div class="data-label">Término</div><div class="data-value">${fecha(cp.fecha_fin)}</div></div>
        <div><div class="data-label">Participantes</div><div class="data-value">${cp.inscripciones}</div></div>
        <div><div class="data-label">Sesiones</div><div class="data-value">${cp.sesiones}</div></div>
    </div>
    <div class="course-footer"><a href="#/portal-instructor/cursos/${cp.id}" class="button">Ver curso</a></div>
</div>`;
}

function seccion(titulo, cursos, badge, vacio) {
    return html`<section class="course-section">
    <h2 class="section-title">${titulo}</h2>
    ${cursos.length
        ? html`<div class="courses-grid">${cursos.map((cp) => tarjeta(cp, badge))}</div>`
        : html`<div class="card empty-state">${vacio}</div>`}
</section>`;
}

export default {
    name: 'portal-instructor.index',
    title: 'Mis cursos',
    pageTitle: 'Portal del Instructor',
    role: 'instructor',
    css: cssLayout + cssIndex,

    async render() {
        const yo = instructor();
        // RLS: el instructor solo ve los cursos programados que tiene asignados
        const cursos = await run(
            from('vista_cursos_programados')
                .select('id,curso_nombre,grupo_codigo,fecha_inicio,fecha_fin,orden,instructor_id')
                .eq('instructor_id', yo.id)
                .order('fecha_inicio', { nullsFirst: false })
                .order('orden')
        );
        const ids = cursos.map((c) => c.id);
        const [inscripciones, sesiones] = ids.length
            ? await Promise.all([
                fetchAll(() => from('inscripciones').select('id,curso_programado_id').in('curso_programado_id', ids).order('id')),
                fetchAll(() => from('sesiones_curso').select('id,curso_programado_id').in('curso_programado_id', ids).order('id')),
            ])
            : [[], []];
        for (const cp of cursos) {
            cp.inscripciones = inscripciones.filter((i) => i.curso_programado_id === cp.id).length;
            cp.sesiones = sesiones.filter((s) => s.curso_programado_id === cp.id).length;
        }

        const hoy = today();
        const actuales = cursos.filter((c) => c.fecha_inicio && c.fecha_inicio <= hoy && (!c.fecha_fin || hoy <= c.fecha_fin));
        const proximos = cursos.filter((c) => c.fecha_inicio && c.fecha_inicio > hoy);
        const finalizados = cursos.filter((c) => c.fecha_fin && c.fecha_fin < hoy)
            .sort((a, b) => String(b.fecha_fin).localeCompare(String(a.fecha_fin)));
        const resumen = (n, label) => html`<div class="card summary-card"><div class="summary-number">${n}</div><div class="summary-label">${label}</div></div>`;

        return html`
<div class="portal-instructor-page">
    <div class="page-header">
        <h1>Mis cursos</h1>
        <p>Consulta los cursos que tienes asignados, sus horarios y participantes.</p>
    </div>
    <div class="card welcome-card">
        <div class="welcome-title">Bienvenido, ${yo.nombre}</div>
        <p class="welcome-text">En este portal solamente se muestran los cursos que tienes asignados como instructor.</p>
    </div>
    <div class="summary-grid">
        ${resumen(cursos.length, 'Cursos asignados')}
        ${resumen(actuales.length, 'En curso')}
        ${resumen(proximos.length, 'Próximos')}
        ${resumen(finalizados.length, 'Finalizados')}
    </div>
    ${seccion('Cursos en curso', actuales, html`<span class="badge badge-success">En curso</span>`, 'No tienes cursos en desarrollo actualmente.')}
    ${seccion('Próximos cursos', proximos, html`<span class="badge badge-info">Próximo</span>`, 'No tienes próximos cursos asignados.')}
    ${seccion('Cursos finalizados', finalizados, html`<span class="badge badge-gray">Finalizado</span>`, 'Todavía no tienes cursos finalizados.')}
</div>`;
    },
};
