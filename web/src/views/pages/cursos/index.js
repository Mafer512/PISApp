// CursoController@index + resources/views/cursos/index.blade.php
import { html, sel } from '../../../lib/html.js';
import { from, paginate } from '../../../lib/api.js';
import { buildUrl } from '../../../lib/router.js';
import { numero } from '../../../lib/format.js';
import { pagination } from '../../components/ui.js';
import css from '../../../styles/cursos_index.css?inline';
import { bindCambiarEstado } from './estado.js';

const limpiar = (t) => t.replace(/[%_*\\,()"]/g, ' ').trim();

export default {
    name: 'cursos.index',
    title: 'Cursos',
    pageTitle: 'Cursos',
    role: 'admin',
    css,

    async render({ query }) {
        const buscar = String(query.buscar ?? '').trim();
        const estado = ['activos', 'inactivos'].includes(query.estado) ? query.estado : 'todos';

        let q = from('cursos').select('*, tipo:tipos_curso(nombre)', { count: 'exact' });
        if (buscar) {
            const t = limpiar(buscar);
            q = q.or(`codigo.ilike."%${t}%",nombre.ilike."%${t}%",descripcion.ilike."%${t}%"`);
        }
        if (estado === 'activos') q = q.eq('activo', true);
        if (estado === 'inactivos') q = q.eq('activo', false);
        const cursos = await paginate(q.order('nombre').order('id'), query.page, 15);

        const duracion = (c) => {
            const partes = [];
            if (Number(c.duracion_horas)) partes.push(`${numero(c.duracion_horas, 2)} h`);
            if (Number(c.duracion_dias)) partes.push(`${c.duracion_dias} día(s)`);
            return partes.length ? partes.map((p, i) => html`${i ? html`<br>` : ''}${p}`) : '—';
        };

        return html`<div class="cursos-page">
    <div class="page-header">
        <div>
            <h2>Catálogo de cursos</h2>
            <p>Administra los cursos disponibles para los planes de formación y grupos de capacitación.</p>
        </div>
        <a href="#/cursos/crear" class="btn btn-primary">Nuevo curso</a>
    </div>

    <div class="card filter-card">
        <form class="filters" data-filtros>
            <div class="form-group">
                <label for="buscar">Buscar</label>
                <input type="search" id="buscar" name="buscar" value="${buscar}" placeholder="Código, nombre o descripción..." autocomplete="off">
            </div>
            <div class="form-group">
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="todos"${sel(estado === 'todos')}>Todos</option>
                    <option value="activos"${sel(estado === 'activos')}>Activos</option>
                    <option value="inactivos"${sel(estado === 'inactivos')}>Inactivos</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <a href="#/cursos" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card list-card">
        <div class="list-header">
            <div class="list-title">Cursos registrados</div>
            <div class="list-count">Total: <strong>${cursos.total}</strong></div>
        </div>
        ${cursos.data.length
            ? html`<div class="table-responsive"><table>
            <thead><tr><th>Código</th><th>Curso</th><th>Tipo</th><th>Duración</th><th>Vigencia</th><th>Calificación mínima</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>${cursos.data.map((c) => html`<tr>
                <td><span class="course-code">${c.codigo}</span></td>
                <td>
                    <div class="course-name">${c.nombre}</div>
                    ${c.version_programa ? html`<div class="secondary">Versión: ${c.version_programa}</div>` : ''}
                    ${c.tipo_contenido ? html`<div class="secondary">Contenido: ${c.tipo_contenido}</div>` : ''}
                </td>
                <td>${c.tipo?.nombre ?? 'Sin tipo'}</td>
                <td>${duracion(c)}</td>
                <td>${c.vigencia_meses !== null ? `${c.vigencia_meses} mes(es)` : 'Sin vigencia definida'}</td>
                <td>${numero(c.calificacion_minima, 2)}</td>
                <td>${c.activo ? html`<span class="badge badge-green">Activo</span>` : html`<span class="badge badge-gray">Inactivo</span>`}</td>
                <td><div class="actions">
                    <a href="#/cursos/${c.id}" class="action-link">Ver</a>
                    <a href="#/cursos/${c.id}/editar" class="action-link">Editar</a>
                    <button type="button" class="action-button ${c.activo ? 'deactivate' : 'activate'}"
                        data-cambiar-estado="${c.id}" data-activo="${c.activo ? 1 : 0}">${c.activo ? 'Desactivar' : 'Activar'}</button>
                </div></td>
            </tr>`)}</tbody>
        </table></div>
        ${pagination(cursos, '/cursos', { buscar: buscar || undefined, estado: estado !== 'todos' ? estado : undefined })}`
            : html`<div class="empty-state">No se encontraron cursos con los filtros seleccionados.</div>`}
    </div>
</div>`;
    },

    mount(root) {
        root.querySelector('[data-filtros]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const f = new FormData(event.target);
            location.hash = buildUrl('/cursos', { buscar: String(f.get('buscar') || '').trim(), estado: f.get('estado') });
        });
        bindCambiarEstado(root);
    },
};
