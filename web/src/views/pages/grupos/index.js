// GrupoController@index + resources/views/grupos/index.blade.php
// (Las sugerencias automáticas del motor de grupos quedan pendientes para la versión web.)
import { html } from '../../../lib/html.js';
import { from, paginate } from '../../../lib/api.js';
import { fecha } from '../../../lib/format.js';
import { pagination } from '../../components/ui.js';
import css from '../../../styles/grupos_index.css?inline';

const CLASE = { programado: 'badge-blue', 'en curso': 'badge-green', finalizado: 'badge-gray' };
const ucfirst = (s) => s.charAt(0).toUpperCase() + s.slice(1);

export default {
    name: 'grupos.index',
    title: 'Grupos',
    pageTitle: 'Grupos',
    role: 'admin',
    css,

    async render({ query }) {
        const grupos = await paginate(
            from('vista_grupos').select('*', { count: 'exact' }).order('fecha_inicio', { ascending: false }).order('id', { ascending: false }),
            query.page,
            15
        );

        return html`<div class="groups-page">
    <div class="page-header">
        <div>
            <h2>Grupos de capacitación</h2>
            <p>Prepara los grupos de capacitación y consulta los grupos ya registrados.</p>
        </div>
        <div class="page-actions">
            <a href="#/grupos/crear" class="btn btn-primary">Nuevo grupo</a>
        </div>
    </div>

    <div class="card groups-card">
        <div class="section-header">
            <div><h3>Grupos registrados</h3><p>Estos grupos sí existen actualmente en la base de datos.</p></div>
        </div>
        ${grupos.data.length
            ? html`<div class="table-responsive"><table class="groups-table">
            <thead><tr><th>Grupo</th><th>Perfil</th><th>Modalidad</th><th>Plan</th><th>Inicio</th><th>Participantes</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>${grupos.data.map((g) => {
                const estado = String(g.estado ?? '').replace(/_/g, ' ').toLowerCase();
                return html`<tr class="group-row">
                    <td><div class="group-code">${g.codigo ?? 'Sin código'}</div><div class="secondary">${g.lugar || 'Lugar pendiente'}</div></td>
                    <td>${g.perfil_nombre ?? 'Sin perfil'}</td>
                    <td>${g.modalidad_nombre ?? 'Sin modalidad'}</td>
                    <td>${g.plan_nombre ?? 'Sin plan'}</td>
                    <td>${fecha(g.fecha_inicio)}</td>
                    <td class="capacity">${g.participantes_activos_count ?? 0} / ${g.cupo_maximo ?? 0}</td>
                    <td><span class="badge ${CLASE[estado] ?? 'badge-gray'}">${ucfirst(estado || 'sin estado')}</span></td>
                    <td><a href="#/grupos/${g.id}" class="action-link">Ver grupo</a></td>
                </tr>`;
            })}</tbody>
        </table></div>
        ${pagination(grupos, '/grupos')}`
            : html`<div class="empty-state"><strong>No hay grupos registrados todavía.</strong> Crea un grupo para comenzar.</div>`}
    </div>
</div>`;
    },
};
