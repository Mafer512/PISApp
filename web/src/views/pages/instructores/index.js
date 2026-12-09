// InstructorController@index + resources/views/instructores/index.blade.php
import { html } from '../../../lib/html.js';
import { from, paginate } from '../../../lib/api.js';
import { buildUrl } from '../../../lib/router.js';
import { fecha, normalizar, estadoVigencia } from '../../../lib/format.js';
import { pagination } from '../../components/ui.js';
import css from '../../../styles/instructores_index.css?inline';

const CLASE = { Vigente: 'status-vigente', 'Próxima a vencer': 'status-proximo', Vencida: 'status-vencido', Inactiva: 'status-vencido' };

export default {
    name: 'instructores.index',
    title: 'Instructores',
    pageTitle: 'Instructores',
    role: 'admin',
    css,

    async render({ query }) {
        const buscar = String(query.buscar ?? '').trim();
        let q = from('vista_instructores').select('*', { count: 'exact' });
        if (buscar) q = q.ilike('texto_busqueda', `%${normalizar(buscar).replace(/[%_*\\,()"]/g, ' ').trim()}%`);
        const instructores = await paginate(q.order('activo', { ascending: false }).order('id'), query.page, 15);

        const secundario = (i) => {
            if (!i.persona_id) return 'Instructor externo';
            if (i.numero_empleado) return `No. empleado: ${i.numero_empleado}`;
            if (i.matricula_gn) return `Matrícula GN: ${i.matricula_gn}`;
            return 'Personal registrado';
        };

        return html`
<div class="instructor-header">
    <div>
        <h2>Catálogo de instructores</h2>
        <p>Control de instructores, certificaciones, vigencias y cursos autorizados.</p>
    </div>
    <a href="#/instructores/crear" class="btn btn-primary">+ Registrar instructor</a>
</div>

<div class="search-card">
    <form class="search-form" data-buscar>
        <input type="text" name="buscar" value="${buscar}" placeholder="Buscar instructor, CURP, matrícula o certificación..." autocomplete="off">
        <button type="submit" class="btn btn-primary">Buscar</button>
        ${buscar ? html`<a href="#/instructores" class="btn btn-secondary">Limpiar</a>` : ''}
    </form>
</div>

<div class="table-card">
    ${instructores.data.length
        ? html`<div class="table-responsive"><table class="instructor-table">
        <thead><tr><th>Instructor</th><th>Origen</th><th>Certificación actual</th><th>Vencimiento</th><th>Cursos autorizados</th><th>Estado certificación</th></tr></thead>
        <tbody>${instructores.data.map((i) => {
            const estado = i.certificacion_id ? estadoVigencia(i.certificacion_vencimiento, i.certificacion_activa) : 'Sin certificación';
            return html`<tr>
                <td>
                    <div class="instructor-name"><a href="#/instructores/${i.id}">${i.nombre}</a></div>
                    <div class="secondary-text">${secundario(i)}</div>
                </td>
                <td>${i.origen}</td>
                <td>${i.certificacion_id ? i.certificacion_numero ?? '—' : html`<span class="secondary-text">Sin certificación</span>`}</td>
                <td>${i.certificacion_id ? fecha(i.certificacion_vencimiento) : '—'}</td>
                <td><span class="course-count">${i.cursos_autorizados}</span></td>
                <td><span class="status ${CLASE[estado] ?? 'status-neutral'}">${estado}</span></td>
            </tr>`;
        })}</tbody>
    </table></div>`
        : html`<div class="empty-state">
        <strong>${buscar ? 'No se encontraron instructores' : 'No hay instructores registrados'}</strong>
        ${buscar ? `No existen resultados para “${buscar}”.` : 'Registra un instructor para comenzar a administrar sus certificaciones, constancias y cursos autorizados.'}
    </div>`}
</div>
${pagination(instructores, '/instructores', { buscar: buscar || undefined })}`;
    },

    mount(root) {
        root.querySelector('[data-buscar]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            location.hash = buildUrl('/instructores', { buscar: String(new FormData(event.target).get('buscar') || '').trim() });
        });
    },
};
