// PortalInstructorController@show + PortalInstructorResultadoController@storeBulk
// (resources/views/portal-instructor/show.blade.php)
import { html } from '../../../lib/html.js';
import { from, run, rpc, fetchAll, ApiError } from '../../../lib/api.js';
import { bindForm } from '../../../lib/forms.js';
import { flash } from '../../../lib/flash.js';
import { reload } from '../../../lib/router.js';
import { instructor } from '../../../lib/session.js';
import { fecha, hora, numero, nombreAlfabetico, normalizar, today, nowTime } from '../../../lib/format.js';
import { formErrors } from '../../components/ui.js';
import cssLayout from '../../../styles/portal-instructor_layout.css?inline';
import cssShow from '../../../styles/portal-instructor_show.css?inline';

const uno = (x) => (Array.isArray(x) ? x[0] ?? null : x ?? null);
const ucfirst = (s) => (s ? String(s).charAt(0).toUpperCase() + String(s).slice(1) : '');

// ¿Ya puede capturar? Misma regla que _curso_finalizado_portal (el servidor la vuelve a validar)
function bloqueoCaptura(cp, sesiones) {
    const hoy = today();
    if (!cp.fecha_fin) return 'Este curso todavía no tiene una fecha de finalización definida.';
    if (cp.fecha_fin > hoy) return 'El curso todavía no llega a su fecha de finalización.';
    if (cp.fecha_fin < hoy) return null;
    const ultimoDia = sesiones.filter((s) => s.fecha === cp.fecha_fin);
    if (!ultimoDia.length) {
        return 'No se encontró el horario de finalización del último día. La captura estará disponible al día siguiente.';
    }
    if (ultimoDia.some((s) => !s.hora_fin)) return 'Una sesión del último día no tiene hora de término definida.';
    const ultima = ultimoDia.map((s) => hora(s.hora_fin)).sort().pop();
    if (nowTime() < ultima) {
        return `La captura estará disponible cuando finalice la última sesión del curso, a las ${ultima} horas.`;
    }
    return null;
}

export default {
    name: 'portal-instructor.show',
    title: 'Curso',
    pageTitle: 'Portal del Instructor',
    role: 'instructor',
    css: cssLayout + cssShow,

    async render({ params }) {
        const yo = instructor();
        const cp = await run(
            from('vista_cursos_programados')
                .select('id,curso_nombre,grupo_codigo,fecha_inicio,fecha_fin,instructor_id')
                .eq('id', Number(params.id))
                .maybeSingle()
        );
        if (!cp || Number(cp.instructor_id) !== Number(yo.id)) {
            throw new ApiError('No tienes autorización para consultar este curso.', 403);
        }
        const [sesiones, inscripciones] = await Promise.all([
            run(from('sesiones_curso').select('fecha,hora_inicio,hora_fin,lugar').eq('curso_programado_id', cp.id)
                .order('fecha').order('hora_inicio')),
            fetchAll(() => from('inscripciones')
                .select('id,persona_id,estado,elegible,resultados_capacitacion(calificacion_final,acreditado,observaciones)')
                .eq('curso_programado_id', cp.id).order('id')),
        ]);
        const personaIds = [...new Set(inscripciones.map((i) => i.persona_id))];
        const personas = personaIds.length
            ? await fetchAll(() => from('personas').select('id,nombres,apellido_paterno,apellido_materno').in('id', personaIds).order('id'))
            : [];
        const porId = new Map(personas.map((p) => [p.id, p]));
        const filas = inscripciones
            .map((i) => ({ ...i, persona: porId.get(i.persona_id) ?? null, resultado: uno(i.resultados_capacitacion) }))
            .sort((a, b) => normalizar(nombreAlfabetico(a.persona)).localeCompare(normalizar(nombreAlfabetico(b.persona))));

        const hoy = today();
        const finalizado = cp.fecha_fin && cp.fecha_fin < hoy;
        const enProgreso = cp.fecha_inicio && cp.fecha_inicio <= hoy && (!cp.fecha_fin || hoy <= cp.fecha_fin);
        const bloqueo = bloqueoCaptura(cp, sesiones);
        const puedeCapturar = bloqueo === null;
        const hayEditables = filas.some((i) => i.estado !== 'cancelada' && i.elegible);
        document.title = `PISApp - ${cp.curso_nombre ?? 'Curso'}`;

        return html`
<div class="portal-instructor-page">
    <div class="back-row"><a href="#/portal-instructor" class="button button-secondary">← Volver a mis cursos</a></div>
    <div class="card course-header-card">
        <div class="course-header-top">
            <div>
                <h1 class="course-title">${cp.curso_nombre ?? 'Curso no disponible'}</h1>
                <p class="course-subtitle">Grupo: <strong>${cp.grupo_codigo ?? '—'}</strong></p>
            </div>
            ${finalizado
                ? html`<span class="badge badge-gray">Finalizado</span>`
                : enProgreso ? html`<span class="badge badge-success">En curso</span>` : html`<span class="badge badge-info">Programado</span>`}
        </div>
        <div class="info-grid">
            <div><div class="info-label">Instructor</div><div class="info-value">${yo.nombre}</div></div>
            <div><div class="info-label">Fecha de inicio</div><div class="info-value">${fecha(cp.fecha_inicio)}</div></div>
            <div><div class="info-label">Fecha de término</div><div class="info-value">${fecha(cp.fecha_fin)}</div></div>
            <div><div class="info-label">Participantes</div><div class="info-value">${filas.length}</div></div>
        </div>
    </div>

    <div class="card section-card">
        <h2 class="section-title">Horario</h2>
        ${sesiones.length
            ? html`<div class="table-wrapper"><table class="portal-course-table">
                <thead><tr><th>Fecha</th><th>Hora de inicio</th><th>Hora de término</th><th>Lugar</th></tr></thead>
                <tbody>${sesiones.map((s) => html`<tr><td>${fecha(s.fecha)}</td><td>${hora(s.hora_inicio)}</td><td>${hora(s.hora_fin)}</td><td>${s.lugar ?? '—'}</td></tr>`)}</tbody>
            </table></div>`
            : html`<div class="empty-state">Este curso todavía no tiene sesiones registradas.</div>`}
    </div>

    <div class="card section-card">
        <h2 class="section-title">Participantes y calificaciones</h2>
        ${puedeCapturar
            ? html`<div class="notice notice-success"><strong>Captura habilitada.</strong> El curso ya finalizó y puedes registrar las calificaciones de los participantes elegibles. El sistema calculará automáticamente la acreditación y la vigencia aplicable.</div>`
            : html`<div class="notice notice-warning"><strong>Captura bloqueada.</strong> ${bloqueo} ${cp.fecha_fin ? html`Fecha de término: <strong>${fecha(cp.fecha_fin)}</strong>.` : ''} Por ahora puedes consultar los participantes y sus resultados existentes.</div>`}
        <div style="height:18px;"></div>
        ${filas.length
            ? html`<form data-calificaciones data-confirm="¿Confirmas que deseas guardar las calificaciones capturadas?">
            ${formErrors()}
            <div class="table-wrapper"><table class="portal-course-table">
                <thead><tr><th>#</th><th>Participante</th><th>Estado</th><th>Calificación</th><th>Resultado</th>${puedeCapturar ? html`<th>Observaciones</th>` : ''}</tr></thead>
                <tbody>${filas.map((i, n) => {
                    const r = i.resultado;
                    const editable = puedeCapturar && i.estado !== 'cancelada' && i.elegible;
                    const nombre = i.persona ? nombreAlfabetico(i.persona) : 'Persona no disponible';
                    return html`<tr>
                    <td>${n + 1}</td>
                    <td><div class="participant-name">${nombre}</div>${i.elegible ? '' : html`<div class="grade-hint">No elegible</div>`}</td>
                    <td>${i.estado === 'cancelada'
                        ? html`<span class="badge badge-gray">Cancelada</span>`
                        : html`<span class="badge badge-info">${ucfirst(i.estado ?? 'activa')}</span>`}</td>
                    <td>${editable
                        ? html`<input type="number" name="calificaciones[${i.id}][calificacion]" class="grade-input" min="0" max="100" step="0.01" value="${r?.calificacion_final ?? ''}" placeholder="0 - 100" aria-label="Calificación de ${nombre}">`
                        : r?.calificacion_final !== null && r?.calificacion_final !== undefined ? html`<strong>${numero(r.calificacion_final, 2)}</strong>` : '—'}</td>
                    <td>${!r
                        ? html`<span class="badge badge-warning">Pendiente</span>`
                        : r.acreditado ? html`<span class="result-pass">Acreditado</span>` : html`<span class="result-fail">No acreditado</span>`}</td>
                    ${puedeCapturar
                        ? html`<td>${editable
                            ? html`<textarea name="calificaciones[${i.id}][observaciones]" class="observation-input" rows="2" maxlength="1000" placeholder="Observaciones opcionales" aria-label="Observaciones de ${nombre}">${r?.observaciones ?? ''}</textarea>`
                            : r?.observaciones ?? '—'}</td>`
                        : ''}
                </tr>`;
                })}</tbody>
            </table></div>
            ${puedeCapturar && hayEditables
                ? html`<div class="save-row">
                    <div class="save-description">Puedes capturar una o varias calificaciones. Los campos vacíos no se guardarán. Al guardar, el sistema actualizará los resultados de las inscripciones capturadas y calculará sus acreditaciones.</div>
                    <button type="submit" class="save-button">Guardar calificaciones</button>
                </div>`
                : ''}
        </form>`
            : html`<div class="empty-state">Este curso no tiene participantes inscritos.</div>`}
    </div>
</div>`;
    },

    mount(root, { params }) {
        bindForm(root.querySelector('[data-calificaciones]'), async (d) => {
            const r = await rpc('registrar_resultados_instructor', {
                p_cp_id: Number(params.id),
                p_calificaciones: d.calificaciones ?? {},
            });
            flash('success', `Calificaciones guardadas correctamente. ${r.registradas} registrada(s), ${r.acreditadas} acreditada(s) y ${r.no_acreditadas} no acreditada(s).`);
            reload();
        });
    },
};
