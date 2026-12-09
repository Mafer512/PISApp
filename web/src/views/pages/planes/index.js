// PlanFormacionController@index + resources/views/planes-formacion/index.blade.php
import { html, sel } from '../../../lib/html.js';
import { from, paginate } from '../../../lib/api.js';
import { buildUrl } from '../../../lib/router.js';
import { pagination } from '../../components/ui.js';
import css from '../../../styles/planes-formacion_index.css?inline';
import { bindCambiarEstado } from './estado.js';

export default {
    name: 'planes-formacion.index',
    title: 'Planes de formación',
    pageTitle: 'Planes de formación',
    role: 'admin',
    css,

    async render({ query }) {
        const buscar = String(query.buscar ?? '').trim();
        const estado = ['activos', 'inactivos'].includes(query.estado) ? query.estado : 'todos';
        let q = from('vista_planes_formacion').select('*', { count: 'exact' });
        if (buscar) {
            const t = buscar.replace(/[%_*\\,()"]/g, ' ').trim();
            q = q.or(`codigo.ilike."%${t}%",nombre.ilike."%${t}%",descripcion.ilike."%${t}%"`);
        }
        if (estado === 'activos') q = q.eq('activo', true);
        if (estado === 'inactivos') q = q.eq('activo', false);
        const planes = await paginate(q.order('nombre').order('id'), query.page, 15);

        return html`<div class="planes-page">
    <div class="page-header">
        <div>
            <h2>Planes de formación</h2>
            <p>Administra los planes que determinan qué cursos corresponden a cada perfil y modalidad de capacitación.</p>
        </div>
        <a href="#/planes-formacion/crear" class="btn btn-primary">Nuevo plan</a>
    </div>

    <div class="card filter-card">
        <form class="filters" data-filtros>
            <div class="form-group"><label for="buscar">Buscar</label>
                <input type="search" id="buscar" name="buscar" value="${buscar}" placeholder="Código, nombre o descripción..." autocomplete="off"></div>
            <div class="form-group"><label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="todos"${sel(estado === 'todos')}>Todos</option>
                    <option value="activos"${sel(estado === 'activos')}>Activos</option>
                    <option value="inactivos"${sel(estado === 'inactivos')}>Inactivos</option>
                </select></div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <a href="#/planes-formacion" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card list-card">
        <div class="list-header">
            <div class="list-title">Planes registrados</div>
            <div class="list-count">Total: <strong>${planes.total}</strong></div>
        </div>
        ${planes.data.length
            ? html`<div class="table-responsive"><table>
            <thead><tr><th>Código</th><th>Plan</th><th>Perfil</th><th>Modalidad</th><th>Cursos</th><th>Cupo</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>${planes.data.map((p) => html`<tr>
                <td><span class="plan-code">${p.codigo}</span></td>
                <td>
                    <div class="plan-name">${p.nombre}</div>
                    ${p.version ? html`<div class="secondary">Versión: ${p.version}</div>` : ''}
                    ${p.descripcion ? html`<div class="secondary">${p.descripcion}</div>` : ''}
                </td>
                <td>${p.perfil_nombre ?? 'Sin perfil'}</td>
                <td>${p.modalidad_nombre ?? 'Sin modalidad'}</td>
                <td><span class="badge badge-blue">${p.cursos_count} curso(s)</span></td>
                <td><div class="capacity">${p.cupo_minimo} a ${p.cupo_maximo}</div></td>
                <td>${p.activo ? html`<span class="badge badge-green">Activo</span>` : html`<span class="badge badge-gray">Inactivo</span>`}</td>
                <td><div class="actions">
                    <a href="#/planes-formacion/${p.id}" class="action-link">Ver</a>
                    <a href="#/planes-formacion/${p.id}/editar" class="action-link">Editar</a>
                    <button type="button" class="action-button ${p.activo ? 'deactivate' : 'activate'}"
                        data-cambiar-estado="${p.id}" data-activo="${p.activo ? 1 : 0}">${p.activo ? 'Desactivar' : 'Activar'}</button>
                </div></td>
            </tr>`)}</tbody>
        </table></div>
        ${pagination(planes, '/planes-formacion', { buscar: buscar || undefined, estado: estado !== 'todos' ? estado : undefined })}`
            : html`<div class="empty-state">No se encontraron planes de formación con los filtros seleccionados.</div>`}
    </div>
</div>`;
    },

    mount(root) {
        root.querySelector('[data-filtros]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const f = new FormData(event.target);
            location.hash = buildUrl('/planes-formacion', { buscar: String(f.get('buscar') || '').trim(), estado: f.get('estado') });
        });
        bindCambiarEstado(root);
    },
};
