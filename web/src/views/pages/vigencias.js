// VigenciaController@index + resources/views/vigencias/index.blade.php
import { html } from '../../lib/html.js';
import { from, run, paginate } from '../../lib/api.js';
import { buildUrl } from '../../lib/router.js';
import { fecha, normalizar } from '../../lib/format.js';
import { pagination } from '../components/ui.js';
import css from '../../styles/vigencias_index.css?inline';

const DIAS_PROXIMO_VENCER = 30;

const ESTADOS = {
    vigentes: 'Vigente',
    proximas: 'Próxima a vencer',
    vencidas: 'Vencida',
    sin_vencimiento: 'Sin vencimiento',
    inactivas: 'Inactiva',
};

const plural = (n) => (n === 1 ? 'día' : 'días');

function badgeEstado(estado) {
    const clase = {
        Vigente: 'badge-green',
        'Próxima a vencer': 'badge-yellow',
        Vencida: 'badge-red',
        'Sin vencimiento': 'badge-blue',
    }[estado] ?? 'badge-gray';
    return html`<span class="badge ${clase}">${estado}</span>`;
}

function dias(v) {
    const d = v.dias_restantes;
    if (d === null || d === undefined) return 'No aplica';
    if (d < 0) return html`<span class="days-negative">Venció hace ${Math.abs(d)} ${plural(Math.abs(d))}</span>`;
    if (d <= DIAS_PROXIMO_VENCER) return html`<span class="days-warning">${d} ${plural(d)}</span>`;
    return html`<span class="days-positive">${d} ${plural(d)}</span>`;
}

export default {
    name: 'vigencias.index',
    title: 'Vigencias',
    pageTitle: 'Vigencias',
    role: 'admin',
    css,

    async render({ query }) {
        const buscar = String(query.buscar ?? '').trim();
        const tipo = ['capacitacion', 'instructor'].includes(query.tipo) ? query.tipo : 'todos';
        const estado = ESTADOS[query.estado] ? query.estado : 'todas';

        // Filtros de tipo y búsqueda (el resumen se calcula antes de filtrar por estado)
        const base = (opciones) => {
            let q = from('vista_vigencias').select(opciones?.columnas ?? 'id', opciones?.conteo);
            if (tipo !== 'todos') q = q.eq('tipo', tipo);
            if (buscar) q = q.ilike('texto_busqueda', `%${normalizar(buscar).replace(/[%_*\\,()"]/g, ' ').trim()}%`);
            return q;
        };
        const contar = async (est) => {
            let q = base({ conteo: { count: 'exact', head: true } });
            if (est) q = q.eq('estado', est);
            const r = await run(q);
            return r?.count ?? 0;
        };

        let lista = base({ columnas: '*', conteo: { count: 'exact' } });
        if (ESTADOS[estado]) lista = lista.eq('estado', ESTADOS[estado]);
        lista = lista.order('fecha_vencimiento', { ascending: true, nullsFirst: false }).order('id');

        const [vigencias, total, vigentes, proximas, vencidas, sinVencimiento, inactivas] = await Promise.all([
            paginate(lista, query.page, 15),
            contar(null),
            contar('Vigente'),
            contar('Próxima a vencer'),
            contar('Vencida'),
            contar('Sin vencimiento'),
            contar('Inactiva'),
        ]);
        const filtros = { buscar: buscar || undefined, tipo: tipo !== 'todos' ? tipo : undefined, estado: estado !== 'todas' ? estado : undefined };
        const opcion = (valor, etiqueta, actual) => html`<option value="${valor}"${valor === actual ? ' selected' : ''}>${etiqueta}</option>`;
        const resumen = (n, label) => html`<div class="card summary-card"><div class="summary-number">${n}</div><div class="summary-label">${label}</div></div>`;

        return html`
<div class="vigencias-page">
    <div class="page-header">
        <h2>Control de vigencias</h2>
        <p>Consulta vencimientos de capacitación y certificaciones de instructores.</p>
    </div>
    <div class="notice">Una vigencia se considera <strong>próxima a vencer</strong> cuando faltan ${DIAS_PROXIMO_VENCER} días o menos para su vencimiento. Los registros que no tienen fecha de vencimiento se muestran como <strong>sin vencimiento</strong>.</div>
    <div class="summary-grid">
        ${resumen(total, 'Total')}
        ${resumen(vigentes, 'Vigentes')}
        ${resumen(proximas, 'Próximas a vencer')}
        ${resumen(vencidas, 'Vencidas')}
        ${resumen(sinVencimiento, 'Sin vencimiento')}
        ${resumen(inactivas, 'Inactivas')}
    </div>
    <div class="card filter-card">
        <form class="filters" data-filtros>
            <div class="form-group"><label for="buscar">Buscar</label>
                <input type="search" id="buscar" name="buscar" value="${buscar}" placeholder="Persona, curso, grupo, folio..."></div>
            <div class="form-group"><label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">${opcion('todos', 'Todos', tipo)}${opcion('capacitacion', 'Capacitación', tipo)}${opcion('instructor', 'Instructor', tipo)}</select></div>
            <div class="form-group"><label for="estado">Estado</label>
                <select id="estado" name="estado">
                    ${opcion('todas', 'Todas', estado)}${opcion('vigentes', 'Vigentes', estado)}${opcion('proximas', 'Próximas a vencer', estado)}
                    ${opcion('vencidas', 'Vencidas', estado)}${opcion('sin_vencimiento', 'Sin vencimiento', estado)}${opcion('inactivas', 'Inactivas', estado)}
                </select></div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="#/vigencias" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>
    <div class="card list-card">
        <div class="list-header">
            <div class="list-title">Vigencias registradas</div>
            <div class="list-count">Resultados: <strong>${vigencias.total}</strong></div>
        </div>
        ${vigencias.data.length
            ? html`<div class="table-responsive"><table>
            <thead><tr><th>Tipo</th><th>Persona / Instructor</th><th>Curso / Certificación</th><th>Grupo</th><th>Emisión / Acreditación</th><th>Vencimiento</th><th>Días</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody>${vigencias.data.map((v) => html`<tr>
                <td><span class="badge badge-blue">${v.tipo_label}</span></td>
                <td><div class="principal">${v.nombre}</div></td>
                <td><div class="principal">${v.concepto}</div>
                    ${v.codigo ? html`<div class="secondary">${v.codigo}</div>` : ''}
                    ${v.numero_certificacion ? html`<div class="secondary">No.: ${v.numero_certificacion}</div>` : ''}
                    ${v.folio ? html`<div class="secondary">Folio: ${v.folio}</div>` : ''}</td>
                <td>${v.grupo_codigo || '—'}</td>
                <td>${fecha(v.fecha_acreditacion ?? v.fecha_emision)}</td>
                <td>${fecha(v.fecha_vencimiento, 'Sin vencimiento')}</td>
                <td>${dias(v)}</td>
                <td>${badgeEstado(v.estado)}</td>
                <td>${v.tipo === 'capacitacion' && v.persona_id
                    ? html`<a href="#/personas/${v.persona_id}" class="action-link">Expediente</a>`
                    : v.tipo === 'instructor' && v.instructor_id
                        ? html`<a href="#/instructores/${v.instructor_id}" class="action-link">Instructor</a>`
                        : '—'}</td>
            </tr>`)}</tbody></table></div>
            ${pagination(vigencias, '/vigencias', filtros)}`
            : html`<div class="empty-state">No se encontraron vigencias con los filtros seleccionados.</div>`}
    </div>
</div>`;
    },

    mount(root) {
        root.querySelector('[data-filtros]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const d = new FormData(event.target);
            const valor = (k) => String(d.get(k) ?? '').trim();
            location.hash = buildUrl('/vigencias', {
                buscar: valor('buscar') || undefined,
                tipo: valor('tipo') !== 'todos' ? valor('tipo') : undefined,
                estado: valor('estado') !== 'todas' ? valor('estado') : undefined,
            });
        });
    },
};
