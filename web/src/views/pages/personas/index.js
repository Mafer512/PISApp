// PersonaController@index + resources/views/personas/index.blade.php
import { html, cls } from '../../../lib/html.js';
import { from, paginate } from '../../../lib/api.js';
import { buildUrl } from '../../../lib/router.js';
import { normalizar, idPersonal } from '../../../lib/format.js';
import { pagination } from '../../components/ui.js';
import css from '../../../styles/personas_index.css?inline';

const TIPOS = [
    ['', 'Todo el personal'],
    ['AIFA', 'Personal AIFA'],
    ['GN_AVSEC', 'Guardia Nacional'],
    ['PRESTADOR', 'Prestador de servicios'],
    ['OTRO', 'Otro'],
];

const VACIO = {
    AIFA: 'No hay personal AIFA registrado todavía.',
    GN_AVSEC: 'No hay personal de Guardia Nacional registrado todavía.',
    PRESTADOR: 'No hay prestadores de servicios registrados todavía.',
    OTRO: 'No hay personal del tipo Otro registrado todavía.',
};

function identificador(p) {
    if (p.tipo_codigo === 'GN_AVSEC' && p.matricula_gn) return `Matrícula GN: ${p.matricula_gn}`;
    if (p.tipo_codigo === 'AIFA' && p.numero_empleado) return `No. empleado: ${p.numero_empleado}`;
    if (p.curp) return `CURP: ${p.curp}`;
    if (p.numero_empleado) return `No. empleado: ${p.numero_empleado}`;
    if (p.matricula_gn) return `Matrícula GN: ${p.matricula_gn}`;
    return 'Sin identificador adicional';
}

const nombre = (p) => [p.nombres, p.apellido_paterno, p.apellido_materno].filter(Boolean).join(' ');

export default {
    name: 'personas.index',
    title: 'Personal',
    pageTitle: 'Personal',
    role: 'admin',
    css,

    async render({ query }) {
        const buscar = String(query.buscar ?? '').trim();
        const tipoSolicitado = String(query.tipo ?? '').trim().toUpperCase();

        const { data: tipos } = await from('tipos_personal').select('codigo').eq('activo', true);
        const tipo = (tipos ?? []).some((t) => t.codigo === tipoSolicitado) ? tipoSolicitado : '';

        let q = from('vista_personas').select('*', { count: 'exact' });
        if (tipo) q = q.eq('tipo_codigo', tipo);
        if (buscar) {
            // Búsqueda sin acentos por nombre completo, CURP, empleado o matrícula; también por ID interno
            const termino = normalizar(buscar).replace(/[%_*\\,()"]/g, ' ').trim();
            const filtros = [`texto_busqueda.ilike."%${termino}%"`];
            const idTexto = buscar.replace(/^0+/, '');
            if (/^\d+$/.test(buscar) && idTexto !== '' && idTexto.length <= 15) filtros.push(`id.eq.${idTexto}`);
            q = q.or(filtros.join(','));
        }
        q = q
            .order('activo', { ascending: false })
            .order('apellido_paterno')
            .order('apellido_materno', { nullsFirst: true })
            .order('nombres');

        const personas = await paginate(q, query.page, 15);
        const filtroUrl = (codigo) => buildUrl('/personas', { tipo: codigo || undefined, buscar: buscar || undefined });

        return html`
<div class="personal-header">
    <div>
        <h2>Catálogo de personal</h2>
        <p>Consulta y administración del personal registrado.</p>
    </div>
    <div class="personal-header-actions">
        <a href="#/personas/crear" class="btn btn-primary">+ Registrar persona</a>
    </div>
</div>

<div class="personal-filters">
    ${TIPOS.map(([codigo, etiqueta]) => html`<a href="${filtroUrl(codigo)}" class="${cls('filter-button', tipo === codigo && 'active')}">${etiqueta}</a>`)}
</div>

<div class="search-card">
    <form class="search-form" data-buscar>
        <input type="text" name="buscar" value="${buscar}" placeholder="Buscar por ID personal, nombre, CURP, empleado o matrícula...">
        <button type="submit">Buscar</button>
        ${buscar ? html`<a href="${buildUrl('/personas', { tipo: tipo || undefined })}" class="btn btn-secondary">Limpiar</a>` : ''}
    </form>
</div>

<div class="personal-table-card">
    ${personas.data.length
        ? html`<div class="table-responsive">
        <table class="personal-table">
            <thead><tr>
                <th>ID personal</th><th>Persona</th><th>Tipo</th><th>Organización</th><th>Área</th>
                <th>Perfil</th><th>Escolaridad</th><th>Estado</th><th>Acciones</th>
            </tr></thead>
            <tbody>
            ${personas.data.map((p) => html`<tr>
                <td><span class="id-badge">${idPersonal(p.id)}</span></td>
                <td>
                    <div class="person-name">${nombre(p)}</div>
                    <div class="person-secondary">${identificador(p)}</div>
                </td>
                <td>${p.tipo_nombre ?? '—'}</td>
                <td>${p.organizacion_nombre ?? '—'}</td>
                <td>${p.area_nombre ?? '—'}</td>
                <td>${p.perfil_nombre ? html`<span class="badge">${p.perfil_nombre}</span>` : '—'}</td>
                <td>${p.escolaridad_nombre ?? '—'}</td>
                <td>${p.activo
                    ? html`<span class="badge status-active">Activo</span>`
                    : html`<span class="badge status-inactive">Inactivo</span>`}</td>
                <td><div class="actions-cell">
                    <a href="#/personas/${p.id}" class="action-button">Ver expediente</a>
                    <a href="#/personas/${p.id}/editar" class="action-button-secondary">Editar</a>
                </div></td>
            </tr>`)}
            </tbody>
        </table>
    </div>
    ${pagination(personas, '/personas', { tipo: tipo || undefined, buscar: buscar || undefined })}`
        : html`<div class="empty-state">${buscar
            ? html`No se encontraron personas que coincidan con "<strong>${buscar}</strong>".`
            : VACIO[tipo] ?? 'No hay personal registrado todavía.'}</div>`}
</div>`;
    },

    mount(root, { query }) {
        root.querySelector('[data-buscar]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const buscar = new FormData(event.target).get('buscar')?.toString().trim();
            location.hash = buildUrl('/personas', { tipo: query.tipo || undefined, buscar: buscar || undefined });
        });
    },
};
