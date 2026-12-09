// ListaAsistenciaController@preview + resources/views/listas-asistencia/preview.blade.php
import { html } from '../../../lib/html.js';
import { rpc } from '../../../lib/api.js';
import { bindAction } from '../../../lib/forms.js';
import { flash } from '../../../lib/flash.js';
import { reload } from '../../../lib/router.js';
import { cargarLista, diaSemana, textoDuracion, textoDias, fecha } from './documento.js';
import css from '../../../styles/listas_preview.css?inline';

export function tablaParticipantes(d, vacio = ' ') {
    const columnas = 4 + d.dias.length + 2;
    return html`<table class="participants-table">
    <thead><tr>
        <th class="col-number">Nro.</th><th class="col-name">Nombre</th><th class="col-profile">Perfil</th><th class="col-curp">CURP</th>
        ${d.dias.map((f) => html`<th class="date-column"><div class="date-header"><span class="date-header-day">${diaSemana(f)}</span> <span class="date-header-date">${fecha(f).slice(0, 5)}</span></div></th>`)}
        <th class="grade-column">Cal. 1</th><th class="grade-column">Cal. 2</th>
    </tr></thead>
    <tbody>${d.participantes.length
        ? d.participantes.map((p, i) => html`<tr>
            <td class="col-number">${i + 1}</td>
            <td class="col-name">${p.nombre ?? '—'}</td>
            <td class="col-profile">${p.perfil ?? '—'}</td>
            <td class="col-curp">${p.curp ?? '—'}</td>
            ${d.dias.map(() => html`<td class="date-column">${vacio}</td>`)}
            <td class="grade-column">${vacio}</td><td class="grade-column">${vacio}</td>
        </tr>`)
        : html`<tr><td colspan="${columnas}" style="text-align: center; padding: 15px;">No hay participantes inscritos en este curso.</td></tr>`}</tbody>
</table>`;
}

export function tablaDatos(d, estado) {
    return html`<table class="info-table">
    <tr><td class="label">Curso</td><td class="value">${d.curso.nombre ?? '—'}</td>
        <td class="label">Modalidad</td><td class="value">${d.modalidad.nombre ?? '—'}${d.modalidad.sigla_folio ? ` (${d.modalidad.sigla_folio})` : ''}</td></tr>
    <tr><td class="label">Grupo</td><td class="value">${d.grupo.codigo ?? '—'}</td>
        <td class="label">Perfil</td><td class="value">${d.grupo.perfil ?? '—'}</td></tr>
    <tr><td class="label">Instructor</td><td class="value">${d.instructor.nombre ?? '—'}</td>
        <td class="label">Lugar</td><td class="value">${d.grupo.lugar ?? '—'}</td></tr>
    <tr><td class="label">Fecha de inicio</td><td class="value">${fecha(d.curso.fecha_inicio)}</td>
        <td class="label">Fecha de término</td><td class="value">${fecha(d.curso.fecha_fin)}</td></tr>
    <tr><td class="label">Duración</td><td class="value">${textoDuracion(d.curso)}</td>
        <td class="label">Días</td><td class="value">${textoDias(d)}</td></tr>
    <tr><td class="label">Participantes</td><td class="value">${d.participantes.length}</td>
        <td class="label">Estado del folio</td><td class="value">${estado}</td></tr>
</table>`;
}

export default {
    name: 'listas-asistencia.preview',
    title: 'Vista previa ANEXO E',
    role: 'admin',
    bare: true,
    css,

    async render({ params }, mensajes = {}) {
        const d = await cargarLista(params.id);
        document.title = `Vista previa ANEXO E - ${d.folio}`;
        const grupoId = d.grupo_id ?? d.grupo.id;
        return html`
<div class="toolbar no-print">
    <div class="toolbar-left">
        <a href="#/grupos/${grupoId}/cursos" class="btn">← Volver al grupo</a>
        <button type="button" class="btn" data-imprimir>Imprimir vista previa</button>
    </div>
    <div class="toolbar-right">
        ${d.ya_confirmado
            ? html`<span class="confirmed-badge">✓ Folio confirmado</span>
                <a href="#/cursos-programados/${params.id}/lista-asistencia/pdf" class="btn btn-confirm">Generar PDF definitivo</a>`
            : html`<span class="preview-badge">Vista previa — folio NO confirmado</span>
                <button type="button" class="btn btn-confirm" data-confirmar
                    data-confirm="¿Confirmar definitivamente el folio ${d.folio}? Una vez confirmado, este número quedará reservado para este curso.">Confirmar folio</button>`}
    </div>
</div>
${mensajes.success ? html`<div class="success-message no-print">${mensajes.success}</div>` : ''}
<div class="sheet">
    ${d.ya_confirmado ? '' : html`<div class="warning no-print"><strong>Importante:</strong> el folio <strong>${d.folio}</strong> es solamente una propuesta de vista previa. Todavía no se ha reservado ni consumido.</div>`}
    <table class="header-table"><tr>
        <td class="institution">PISApp<br>Sistema de Capacitación</td>
        <td class="document-title"><h1>LISTA DE ASISTENCIA</h1><h2>ANEXO E</h2></td>
        <td class="folio-box"><strong>Folio</strong><div class="folio-value">${d.folio}</div></td>
    </tr></table>
    <div class="section-title">Datos de la capacitación</div>
    ${tablaDatos(d, d.ya_confirmado ? 'CONFIRMADO' : 'VISTA PREVIA')}
    <div class="section-title">Registro de participantes</div>
    <div class="participants-wrapper">${tablaParticipantes(d)}</div>
    <table class="signatures-table"><tr>
        <td><div class="signature-line"></div><strong>Instructor</strong><br>${d.instructor.nombre ?? '—'}</td>
        <td><div class="signature-line"></div><strong>Responsable de capacitación</strong></td>
    </tr></table>
    <div class="footer-note">${d.ya_confirmado
        ? html`Documento asociado al folio confirmado <strong>${d.folio}</strong>.`
        : html`Documento generado únicamente como <strong>vista previa</strong>. El folio mostrado todavía puede cambiar hasta que la lista sea confirmada definitivamente en el sistema.`}</div>
</div>`;
    },

    mount(root, { params }) {
        root.querySelector('[data-imprimir]')?.addEventListener('click', () => window.print());
        bindAction(root, '[data-confirmar]', async () => {
            const r = await rpc('confirmar_folio_lista', { p_cp_id: Number(params.id) });
            flash('success', `El folio ${r.folio} fue confirmado correctamente.`);
            reload();
        });
    },
};
