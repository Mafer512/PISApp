// CursoOperacionController@index + resources/views/cursos/operacion_index.blade.php
import { html } from '../../../lib/html.js';
import { from, paginate } from '../../../lib/api.js';
import { buildUrl } from '../../../lib/router.js';
import { fecha, normalizar } from '../../../lib/format.js';
import { pagination } from '../../components/ui.js';

const td = 'padding:12px';

export default {
    name: 'cursos.operacion.index',
    title: 'Cursos programados',
    pageTitle: 'Cursos programados',
    role: 'admin',

    async render({ query }) {
        const busqueda = String(query.buscar ?? '').trim().slice(0, 120);
        let q = from('vista_cursos_programados').select('*', { count: 'exact' });
        if (busqueda) {
            const t = normalizar(busqueda).replace(/[%_*\\,()"]/g, ' ').trim();
            q = q.ilike('texto_busqueda', `%${t}%`);
        }
        const programados = await paginate(q.order('id', { ascending: false }), query.page, 20);

        return html`<div class="card" style="padding:24px;max-width:1400px;margin:0 auto;">
    <h2 style="margin-top:0;">Cursos programados y resultados</h2>
    <p style="color:#64748b">Gestiona las ediciones reales de los cursos, sus fechas, instructores, participantes y calificaciones. El catálogo general de cursos se mantiene independiente.</p>
    <form data-buscar style="display:flex;gap:10px;flex-wrap:wrap;margin:16px 0;">
        <input type="search" name="buscar" value="${busqueda}" placeholder="Curso o código de grupo"
            style="min-width:260px;max-width:500px;flex:1;padding:10px;border:1px solid #d1d5db;border-radius:7px;">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <a class="btn btn-secondary" href="#/cursos">Volver al catálogo</a>
    </form>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;min-width:740px">
            <thead><tr style="text-align:left;background:#f8fafc">
                <th style="${td}">Curso</th><th style="${td}">Grupo</th><th style="${td}">Modalidad</th>
                <th style="${td}">Fechas</th><th style="${td}">Instructor</th><th style="${td}">Acceso</th>
            </tr></thead>
            <tbody>
            ${programados.data.length
                ? programados.data.map((p) => html`<tr style="border-top:1px solid #e5e7eb">
                    <td style="${td}">${p.curso_nombre ?? 'Sin curso'}</td>
                    <td style="${td}">${p.grupo_codigo ?? 'Sin grupo'}</td>
                    <td style="${td}">${p.modalidad_nombre ?? '—'}</td>
                    <td style="${td}">${fecha(p.fecha_inicio, 'Pendiente')} – ${fecha(p.fecha_fin, 'Pendiente')}</td>
                    <td style="${td}">${p.instructor_nombre ?? 'Pendiente'}</td>
                    <td style="${td}">${p.grupo_id ? html`<a class="btn btn-secondary" href="#/grupos/${p.grupo_id}/cursos">Ver cursos y resultados</a>` : '—'}</td>
                </tr>`)
                : html`<tr><td colspan="6" style="padding:24px;text-align:center;color:#64748b">No se encontraron cursos programados.</td></tr>`}
            </tbody>
        </table>
    </div>
    <div style="margin-top:20px">${pagination(programados, '/cursos/operacion', { buscar: busqueda || undefined })}</div>
</div>`;
    },

    mount(root) {
        root.querySelector('[data-buscar]')?.addEventListener('submit', (event) => {
            event.preventDefault();
            location.hash = buildUrl('/cursos/operacion', { buscar: String(new FormData(event.target).get('buscar') || '').trim() });
        });
    },
};
