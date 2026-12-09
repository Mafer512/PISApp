// ReporteController@index + resources/views/reportes/index.blade.php (con sus parciales)
// y ReporteAuditoriaExportacionController (el CSV se genera en el navegador).
import { html } from '../../lib/html.js';
import { from, run, rpc, paginate, fetchAll } from '../../lib/api.js';
import { bindForm } from '../../lib/forms.js';
import { buildUrl } from '../../lib/router.js';
import { fecha, numero, today, normalizar } from '../../lib/format.js';
import { pagination, formErrors } from '../components/ui.js';
import css from '../../styles/reportes_index.css?inline';

const DIAS = 30;
const fmt = (n) => Number(n ?? 0).toLocaleString('es-MX');

function estadoFila(vencimiento) {
    if (!vencimiento) return html`<span class="badge badge-gray">Sin vencimiento</span>`;
    const hoy = today();
    const limite = new Date(`${hoy}T00:00:00Z`);
    limite.setUTCDate(limite.getUTCDate() + DIAS);
    if (vencimiento < hoy) return html`<span class="badge badge-red">Vencida</span>`;
    if (vencimiento <= limite.toISOString().slice(0, 10)) return html`<span class="badge badge-yellow">Próxima a vencer</span>`;
    return html`<span class="badge badge-green">Vigente</span>`;
}

const GUIA = [
    ['Personal activo', 'Personas registradas cuyo campo activo está habilitado.', 'No implica tener cursos acreditados. No incluye inactivos.'],
    ['Cursos activos', 'Cursos habilitados en el catálogo de cursos.', 'No significa que se estén impartiendo ahora.'],
    ['Planes de formación activos', 'Planes habilitados para organizar capacitación.', 'No es el número de grupos ni de cursos impartidos.'],
    ['Grupos registrados', 'Total de grupos guardados, sin distinguir estado.', 'No equivale a grupos finalizados o acreditados.'],
    ['Instructores activos', 'Instructores habilitados en el catálogo.', 'No demuestra asignación o disponibilidad actual.'],
    ['Acreditaciones', 'Resultados formales de PISApp con acreditado = verdadero.', 'No incluye automáticamente antecedentes importados desde Excel.'],
    ['Vigencias activas', `Resultados acreditados que vencen después del límite de ${DIAS} días.`, 'Se calculan sobre acreditaciones formales, no sobre toda la base histórica.'],
    ['Próximas a vencer', `Resultados acreditados con vencimiento entre hoy y los próximos ${DIAS} días, inclusive.`, 'Un valor 0 no demuestra ausencia de capacitaciones históricas.'],
    ['Vigencias vencidas', 'Resultados acreditados cuya fecha de vencimiento es anterior a hoy.', 'Se excluyen antecedentes sin acreditación formal en PISApp.'],
    ['Capacitación histórica', 'Registros de cursos importados del concentrado.', 'Una persona puede tener muchos registros. La clasificación por fecha es provisional.'],
    ['Registros con folio', 'Antecedentes históricos con un valor de folio.', 'Un folio no acredita la existencia o autenticidad de un PDF.'],
    ['Por revisar', 'Antecedentes con fechas ausentes, futuras o inconsistentes.', 'No se corrigen automáticamente ni se cuentan como vigentes o vencidos.'],
];

const TEXTO_CLASIFICACION = {
    por_revisar: 'Por revisar',
    vencidas: 'Vencida (provisional)',
    proximas: 'Proxima a vencer (provisional)',
    vigentes: 'Vigente (provisional)',
};

// Protege contra fórmulas de Excel inyectadas por valores del archivo original
function celda(valor) {
    let texto = String(valor ?? '');
    if (/^[\s\x00-\x1F]*[=+\-@]/u.test(texto)) texto = `'${texto}`;
    return /[",\r\n]/.test(texto) ? `"${texto.replace(/"/g, '""')}"` : texto;
}

async function exportarAuditoria({ buscar, curso, estado }) {
    const filas = await fetchAll(() => {
        let q = from('vista_auditoria_historica').select('*');
        if (buscar) q = q.ilike('texto_busqueda', `%${normalizar(buscar).replace(/[%_*\\,()"]/g, ' ').trim()}%`);
        if (curso) q = q.ilike('codigo_excel', `%${curso.replace(/[%_\\]/g, ' ')}%`);
        if (estado && estado !== 'todos') q = q.eq('clasificacion', estado);
        return q.order('id');
    });
    const encabezado = [
        'ID historico', 'Nombre', 'Matricula GN', 'CURP', 'Estado de persona',
        'Curso', 'Codigo Excel', 'Modalidad', 'Fecha curso', 'Vencimiento',
        'Folio registrado', 'Estado provisional de fecha',
        'PDF verificado', 'Archivo de origen', 'Hoja', 'Fila',
    ];
    const lineas = [encabezado.map(celda).join(',')];
    for (const r of filas) {
        lineas.push([
            r.id, r.persona_nombre, r.matricula_gn, r.curp,
            r.persona_activa === null ? 'Sin dato' : r.persona_activa ? 'Activo' : 'Inactivo',
            r.curso_nombre, r.codigo_excel, r.modalidad, r.fecha_curso, r.fecha_vencimiento,
            r.folio, TEXTO_CLASIFICACION[r.clasificacion] ?? r.clasificacion,
            'No comprobado en esta exportacion', r.archivo_origen, r.hoja_origen, r.fila_excel,
        ].map(celda).join(','));
    }
    // BOM UTF-8 para que Excel en Windows muestre los acentos
    const blob = new Blob(['﻿', lineas.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const ahora = new Date();
    const p = (n) => String(n).padStart(2, '0');
    const nombre = `PISApp_historial_auditoria_${ahora.getFullYear()}${p(ahora.getMonth() + 1)}${p(ahora.getDate())}_${p(ahora.getHours())}${p(ahora.getMinutes())}${p(ahora.getSeconds())}.csv`;
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = nombre;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
    return filas.length;
}

export default {
    name: 'reportes.index',
    title: 'Reportes',
    pageTitle: 'Reportes',
    role: 'admin',
    css,

    async render({ query }) {
        const desde = /^\d{4}-\d{2}-\d{2}$/.test(query.fecha_desde ?? '') ? query.fecha_desde : '';
        const hasta = /^\d{4}-\d{2}-\d{2}$/.test(query.fecha_hasta ?? '') ? query.fecha_hasta : '';
        const estado = ['vigentes', 'proximas', 'vencidas', 'sin_vencimiento'].includes(query.estado_vigencia) ? query.estado_vigencia : 'todos';
        const hoy = today();
        const limite = new Date(`${hoy}T00:00:00Z`);
        limite.setUTCDate(limite.getUTCDate() + DIAS);
        const limiteTexto = limite.toISOString().slice(0, 10);

        let q = from('vista_reporte_acreditaciones').select('*', { count: 'exact' });
        if (desde) q = q.gte('fecha_acreditacion', desde);
        if (hasta) q = q.lte('fecha_acreditacion', hasta);
        if (estado === 'vigentes') q = q.gt('fecha_vencimiento', limiteTexto);
        if (estado === 'proximas') q = q.gte('fecha_vencimiento', hoy).lte('fecha_vencimiento', limiteTexto);
        if (estado === 'vencidas') q = q.lt('fecha_vencimiento', hoy);
        if (estado === 'sin_vencimiento') q = q.is('fecha_vencimiento', null);
        q = q.order('fecha_acreditacion', { ascending: false, nullsFirst: false }).order('id', { ascending: false });

        const [resumen, resultados, grupos] = await Promise.all([
            rpc('reporte_resumen'),
            paginate(q, query.page, 15),
            run(from('vista_grupos').select('id,codigo,perfil_nombre,modalidad_nombre,plan_nombre,fecha_inicio,estado')
                .order('fecha_inicio', { ascending: false }).order('id', { ascending: false }).limit(8)),
        ]);
        const { indicadores: ind, vigencias: vig, historicas: his } = resumen;
        const tarjeta = (n, label, extra = '') => html`<div class="card summary-card"><div class="summary-number ${extra}">${n}</div><div class="summary-label">${label}</div></div>`;
        const opcion = (v, t) => html`<option value="${v}"${v === estado ? ' selected' : ''}>${t}</option>`;

        return html`
<div class="reportes-page">
    <div class="page-header">
        <h2>Reportes generales</h2>
        <p>Consulta indicadores operativos, acreditaciones, vigencias y actividad de capacitación registrada en PISApp.</p>
    </div>
    <div class="summary-grid">
        ${tarjeta(ind.personal_activo, 'Personal activo')}
        ${tarjeta(ind.cursos_activos, 'Cursos activos')}
        ${tarjeta(ind.planes_activos, 'Planes de formación activos')}
        ${tarjeta(ind.grupos, 'Grupos registrados')}
        ${tarjeta(ind.instructores_activos, 'Instructores activos')}
        ${tarjeta(ind.acreditaciones, 'Acreditaciones')}
    </div>
    <div class="vigencias-grid">
        <div class="card vigencia-card"><div class="vigencia-number vigente">${vig.vigentes}</div><div class="summary-label">Vigencias activas</div></div>
        <div class="card vigencia-card"><div class="vigencia-number proxima">${vig.proximas}</div><div class="summary-label">Próximas a vencer (${DIAS} días)</div></div>
        <div class="card vigencia-card"><div class="vigencia-number vencida">${vig.vencidas}</div><div class="summary-label">Vigencias vencidas</div></div>
    </div>

    <div class="card section-card">
        <div class="section-header">
            <div class="section-title">Cómo interpretar este reporte</div>
            <div class="section-subtitle">Fecha de consulta: ${fecha(hoy)}. Los conteos son registros según su propia fuente, no todos representan personas únicas.</div>
        </div>
        <div style="padding: 18px 22px;">
            <div class="table-responsive"><table>
                <thead><tr><th>Indicador de la pantalla</th><th>Definición exacta</th><th>Alcance / advertencia</th></tr></thead>
                <tbody>${GUIA.map(([a, b, c]) => html`<tr><td>${a}</td><td>${b}</td><td>${c}</td></tr>`)}</tbody>
            </table></div>
            <p class="secondary" style="margin-top: 12px;"><strong>Interpretación de los ceros:</strong> pueden indicar que aún no se registraron resultados de acreditación formales. No deben leerse como «cero personas capacitadas» cuando existe historial importado.</p>
        </div>
    </div>

    <div class="card section-card">
        <div class="section-header">
            <div class="section-title">Descargar antecedentes de capacitación histórica</div>
            <div class="section-subtitle">Exportación de solo lectura de cursos, personas, fechas, folios y origen. Abre el archivo CSV en Excel; no contiene ni verifica documentos PDF.</div>
        </div>
        <form class="filters" data-exportar style="grid-template-columns: repeat(3, minmax(150px,1fr)) auto;">
            ${formErrors()}
            <div class="form-group"><label for="aud_buscar">Nombre, CURP o matrícula</label>
                <input type="text" name="buscar" id="aud_buscar" maxlength="120" placeholder="Opcional"></div>
            <div class="form-group"><label for="aud_curso">Código de curso Excel</label>
                <input type="text" name="curso" id="aud_curso" maxlength="30" placeholder="Ej. RTC"></div>
            <div class="form-group"><label for="aud_estado">Clasificación histórica</label>
                <select name="estado" id="aud_estado">
                    <option value="todos">Todos los antecedentes</option>
                    <option value="vigentes">Vigentes (provisional)</option>
                    <option value="proximas">Próximas a vencer</option>
                    <option value="vencidas">Vencidas</option>
                    <option value="por_revisar">Por revisar</option>
                </select></div>
            <div class="filter-actions"><button type="submit" class="btn btn-primary">Descargar CSV para Excel</button></div>
        </form>
        <div style="padding: 12px 22px;">
            <p class="secondary" style="margin:0;" data-exportar-estado>Archivo con datos personales: conservar en ubicación autorizada y no compartir fuera de la institución. Los archivos CSV son compatibles con Excel, pero no son libros XLSX.</p>
        </div>
    </div>

    <div class="card section-card">
        <div class="section-header">
            <div class="section-title">Reporte de acreditaciones</div>
            <div class="section-subtitle">Filtra las acreditaciones por fecha y estado actual de vigencia.</div>
        </div>
        <form class="filters" data-filtros>
            <div class="form-group"><label for="fecha_desde">Desde</label><input type="date" id="fecha_desde" name="fecha_desde" value="${desde}"></div>
            <div class="form-group"><label for="fecha_hasta">Hasta</label><input type="date" id="fecha_hasta" name="fecha_hasta" value="${hasta}"></div>
            <div class="form-group"><label for="estado_vigencia">Estado de vigencia</label>
                <select id="estado_vigencia" name="estado_vigencia">
                    ${opcion('todos', 'Todos')}${opcion('vigentes', 'Vigentes')}${opcion('proximas', 'Próximas a vencer')}${opcion('vencidas', 'Vencidas')}${opcion('sin_vencimiento', 'Sin vencimiento')}
                </select></div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Aplicar</button>
                <a href="#/reportes" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
        ${resultados.data.length
            ? html`<div class="table-responsive"><table>
            <thead><tr><th>Persona</th><th>Curso</th><th>Grupo</th><th>Modalidad</th><th>Calificación</th><th>Acreditación</th><th>Vencimiento</th><th>Estado</th></tr></thead>
            <tbody>${resultados.data.map((r) => html`<tr>
                <td><div class="principal">${r.persona_nombre || 'Persona no disponible'}</div>
                    ${r.numero_empleado ? html`<div class="secondary">Empleado: ${r.numero_empleado}</div>` : ''}</td>
                <td><div class="principal">${r.curso_nombre ?? 'Curso no disponible'}</div>
                    ${r.curso_codigo ? html`<div class="secondary">${r.curso_codigo}</div>` : ''}</td>
                <td>${r.grupo_codigo ?? '—'}</td>
                <td>${r.modalidad_nombre ?? '—'}</td>
                <td>${r.calificacion_final !== null ? numero(r.calificacion_final, 2) : '—'}</td>
                <td>${fecha(r.fecha_acreditacion)}</td>
                <td>${fecha(r.fecha_vencimiento)}</td>
                <td>${estadoFila(r.fecha_vencimiento)}</td>
            </tr>`)}</tbody></table></div>
            ${pagination(resultados, '/reportes', { fecha_desde: desde || undefined, fecha_hasta: hasta || undefined, estado_vigencia: estado !== 'todos' ? estado : undefined })}`
            : html`<div class="empty-state">No hay acreditaciones que coincidan con los filtros seleccionados.</div>`}
    </div>

    <div class="card section-card">
        <div class="section-header">
            <div class="section-title">Auditoría de capacitación histórica</div>
            <div class="section-subtitle">Registros importados desde Excel. No equivalen a acreditaciones formales ni a constancias PDF verificadas. Incluye personal operativo, no operativo y bajas.</div>
        </div>
        <div style="padding: 20px 22px;">
            <div class="summary-grid" style="margin-bottom: 0;">
                ${tarjeta(fmt(his.total), 'Capacitaciones históricas')}
                ${tarjeta(fmt(his.con_folio), 'Registros con folio (sin PDF verificado)')}
                ${tarjeta(fmt(his.vigentes), `Vigentes (más de ${DIAS} días)`, 'vigente')}
                ${tarjeta(fmt(his.proximas), `Próximas a vencer (${DIAS} días)`, 'proxima')}
                ${tarjeta(fmt(his.vencidas), 'Vencidas', 'vencida')}
                ${tarjeta(fmt(his.por_revisar), 'Por revisar (fechas ausentes o inconsistentes)')}
            </div>
            <p class="secondary" style="margin-top: 14px;">Clasificación provisional a partir de las fechas almacenadas. Se excluyen de las categorías de vigencia las fechas del curso futuras, ausentes o anteriores a 2000, y los vencimientos ausentes, anteriores al curso o fuera de 2000–2100. No corrige registros y no certifica cumplimiento institucional.</p>
        </div>
    </div>

    <div class="card section-card">
        <div class="section-header">
            <div class="section-title">Grupos recientes</div>
            <div class="section-subtitle">Últimos grupos registrados en PISApp.</div>
        </div>
        ${grupos.length
            ? html`<div class="table-responsive"><table>
            <thead><tr><th>Grupo</th><th>Perfil</th><th>Modalidad</th><th>Plan</th><th>Inicio</th><th>Estado</th></tr></thead>
            <tbody>${grupos.map((g) => html`<tr>
                <td><a href="#/grupos/${g.id}" class="principal">${g.codigo}</a></td>
                <td>${g.perfil_nombre ?? '—'}</td>
                <td>${g.modalidad_nombre ?? '—'}</td>
                <td>${g.plan_nombre ?? '—'}</td>
                <td>${fecha(g.fecha_inicio)}</td>
                <td><span class="badge badge-blue">${String(g.estado ?? '').replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase())}</span></td>
            </tr>`)}</tbody></table></div>`
            : html`<div class="empty-state">No hay grupos registrados.</div>`}
    </div>
</div>`;
    },

    mount(root) {
        root.querySelector('[data-filtros]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            const d = new FormData(event.target);
            const v = (k) => String(d.get(k) ?? '').trim();
            location.hash = buildUrl('/reportes', {
                fecha_desde: v('fecha_desde') || undefined,
                fecha_hasta: v('fecha_hasta') || undefined,
                estado_vigencia: v('estado_vigencia') !== 'todos' ? v('estado_vigencia') : undefined,
            });
        });
        const aviso = root.querySelector('[data-exportar-estado]');
        bindForm(root.querySelector('[data-exportar]'), async (d) => {
            const total = await exportarAuditoria({
                buscar: String(d.buscar ?? '').trim().slice(0, 120),
                curso: String(d.curso ?? '').trim().slice(0, 30),
                estado: d.estado,
            });
            if (aviso) aviso.textContent = `Se descargaron ${total} registro(s). Archivo con datos personales: conservar en ubicación autorizada y no compartir fuera de la institución.`;
        });
    },
};
