// ListaAsistenciaController@listaVertical + resources/views/listas-asistencia/lista-vertical.blade.php
import { html } from '../../../lib/html.js';
import { cargarLista, barraDocumento, montarBarra, fecha } from './documento.js';
import css from '../../../styles/listas_lista-vertical.css?inline';

export default {
    name: 'listas-asistencia.lista-vertical',
    title: 'Lista de participantes',
    role: 'admin',
    bare: true,
    css,

    async render({ params }) {
        const d = await cargarLista(params.id);
        const cursoNombre = d.actual.curso_nombre ?? d.curso.nombre ?? 'Curso no disponible';
        const grupoCodigo = d.grupo.codigo ?? '—';
        const modalidadNombre = d.modalidad.nombre ?? d.actual.modalidad_nombre ?? '—';
        const lugar = d.actual.lugar ?? d.grupo.lugar ?? '—';
        const fechaInicio = fecha(d.actual.fecha_inicio ?? d.curso.fecha_inicio);
        const fechaFin = fecha(d.actual.fecha_fin ?? d.curso.fecha_fin);
        const instructor = d.instructor.nombre ?? d.actual.instructor_nombre ?? '—';
        document.title = `Lista de participantes - ${cursoNombre}`;
        return html`
${barraDocumento()}
<main class="sheet">
    ${d.ya_confirmado ? '' : html`<div class="preview-warning">Vista previa. Este documento todavía no confirma ni consume el folio.</div>`}
    <header class="header">
        <div><div class="brand">Defensa</div><div class="brand-subtitle">Secretaría de la Defensa Nacional</div></div>
        <div class="institution">Aeropuerto Internacional<br>Felipe Ángeles, S.A. de C.V.</div>
    </header>
    <div class="folio">Folio: ${d.folio}</div>
    <section class="document-title">
        <div class="annex">ANEXO A</div>
        <h1>Lista de participantes</h1>
        <div class="course-name">${cursoNombre}</div>
        <div class="course-info">
            <strong>Grupo:</strong> ${grupoCodigo} &nbsp;&nbsp; | &nbsp;&nbsp; <strong>Capacitación:</strong> ${modalidadNombre}<br>
            <strong>Fecha:</strong> ${fechaInicio}${fechaInicio !== fechaFin ? ` al ${fechaFin}` : ''} &nbsp;&nbsp; | &nbsp;&nbsp; <strong>Lugar:</strong> ${lugar}
        </div>
    </section>
    <table>
        <thead><tr><th class="col-number">Núm.</th><th class="col-name">Nombre</th><th class="col-position">Puesto</th><th class="col-curp">CURP</th><th class="col-address">Dirección</th></tr></thead>
        <tbody>${d.participantes.length
            ? d.participantes.map((p, i) => html`<tr>
                <td class="col-number center">${i + 1}</td>
                <td class="col-name">${p.nombre ?? '—'}</td>
                <td class="col-position">${p.perfil ?? '—'}</td>
                <td class="col-curp center">${p.curp ?? '—'}</td>
                <td class="col-address">${p.organizacion ?? '—'}</td>
            </tr>`)
            : html`<tr><td colspan="5" class="center">No hay participantes registrados.</td></tr>`}</tbody>
    </table>
    <section class="footer-signature">Instructor<div class="signature-space"></div><div class="signature-name">${instructor}</div></section>
    <footer class="footer">Aeropuerto Internacional Felipe Ángeles · Seguridad de la Aviación Civil</footer>
</main>`;
    },

    mount(root) {
        montarBarra(root);
    },
};
