// ListaAsistenciaController@pdf + resources/views/listas-asistencia/pdf.blade.php
// El PDF definitivo se obtiene con "Guardar como PDF" del diálogo de impresión (A4 horizontal).
import { html } from '../../../lib/html.js';
import { ApiError } from '../../../lib/api.js';
import { cargarLista } from './documento.js';
import { tablaDatos, tablaParticipantes } from './preview.js';
import css from '../../../styles/listas_pdf.css?inline';

const extra = `
.pdf-toolbar { display: flex; gap: 8px; justify-content: flex-end; margin-bottom: 12px; font-family: Arial, sans-serif; }
.pdf-toolbar a, .pdf-toolbar button { padding: 8px 14px; border: 1px solid #111; background: #fff; color: #111; border-radius: 4px; font-size: 12px; cursor: pointer; text-decoration: none; }
.pdf-toolbar button { background: #111; color: #fff; }
@media print { .no-print { display: none !important; } }
`;

export default {
    name: 'listas-asistencia.pdf',
    title: 'ANEXO E',
    role: 'admin',
    bare: true,
    css: css + extra,

    async render({ params }) {
        const d = await cargarLista(params.id);
        if (!d.ya_confirmado) {
            throw new ApiError('Debes confirmar el folio antes de generar el PDF definitivo.', 422);
        }
        // Nombre sugerido del archivo al guardar como PDF
        document.title = `ANEXO-E-${String(d.folio).replace(/[/\\:*?"<>|]/g, '-')}`;
        return html`
<div class="pdf-toolbar no-print">
    <a href="#/cursos-programados/${params.id}/lista-asistencia">← Vista previa</a>
    <button type="button" data-imprimir>Imprimir / Guardar como PDF</button>
</div>
<table class="header-table"><tr>
    <td class="institution">PISApp<br>Sistema de Capacitación</td>
    <td class="document-title"><h1>LISTA DE ASISTENCIA</h1><h2>ANEXO E</h2></td>
    <td class="folio-box"><span class="folio-label">Folio</span> <span class="folio-value">${d.folio}</span><br><br>Estado: <strong>CONFIRMADO</strong></td>
</tr></table>
<div class="section-title">Datos de la capacitación</div>
${tablaDatos(d, 'CONFIRMADO')}
<div class="section-title">Registro de participantes</div>
${tablaParticipantes(d, ' ')}
<table class="signatures-table"><tr>
    <td><div class="signature-line"></div><strong>Instructor</strong><br>${d.instructor.nombre ?? '—'}</td>
    <td><div class="signature-line"></div><strong>Responsable de capacitación</strong></td>
</tr></table>
<div class="footer-note">Documento asociado al folio confirmado <strong>${d.folio}</strong>. La información de este documento corresponde al snapshot almacenado al momento de confirmar el folio en PISApp.</div>`;
    },

    mount(root) {
        root.querySelector('[data-imprimir]')?.addEventListener('click', () => window.print());
        setTimeout(() => window.print(), 300);
    },
};
