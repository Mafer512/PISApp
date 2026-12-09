// ListaAsistenciaController@comunicado + resources/views/listas-asistencia/comunicado.blade.php
import { html } from '../../../lib/html.js';
import { cargarLista, barraDocumento, montarBarra, fechaOficio, fecha } from './documento.js';
import css from '../../../styles/listas_comunicado.css?inline';

export default {
    name: 'listas-asistencia.comunicado',
    title: 'Comunicado',
    role: 'admin',
    bare: true,
    css,

    async render({ params }) {
        const d = await cargarLista(params.id);
        const cursoNombre = d.actual.curso_nombre ?? d.curso.nombre ?? 'Curso no disponible';
        const modalidadNombre = d.actual.modalidad_nombre ?? d.modalidad.nombre ?? 'Sin modalidad';
        const lugar = d.grupo.lugar || 'Aeropuerto Internacional Felipe Ángeles';
        const fechaCurso = fecha(d.actual.fecha_inicio ?? d.curso.fecha_inicio, 'Sin fecha');
        document.title = `Comunicado - ${cursoNombre}`;
        return html`
${barraDocumento()}
<main class="sheet">
    ${d.ya_confirmado ? '' : html`<div class="preview-warning">Vista previa. Este documento todavía no confirma ni consume el folio.</div>`}
    <header class="header">
        <div class="header-left"><div class="brand">Defensa</div><div class="brand-subtitle">Secretaría de la Defensa Nacional</div></div>
        <div class="header-right">
            <div class="airport-title">Aeropuerto Internacional<br>Felipe Ángeles, S.A. de C.V.</div>
            <div class="folio">Oficio No.: ${d.folio}</div>
        </div>
    </header>
    <div class="date-line">Zumpango, Edo. Méx., a ${fechaOficio()}</div>
    <section class="recipient"><strong>C. Maestro</strong> Sergio Valentín García Martínez.<br>Comandante del AIFA<br>P r e s e n t e.</section>
    <section class="body-text">
        <p>Por medio de la presente me dirijo a usted con la finalidad de informarle, que de acuerdo con el Programa de Instrucción de Seguridad de la Aviación Civil, el <strong>${fechaCurso}</strong> se llevará a cabo el curso <strong>${String(modalidadNombre).toLocaleLowerCase('es-MX')} de “${cursoNombre}”</strong> (<strong>${d.participantes.length}</strong> elemento(s), se anexa relación del personal participante), dirigido a personal asignado a las instalaciones del AIFA; mencionado curso se impartirá en <strong>${lugar}</strong>.</p>
    </section>
    <section class="signature">Respetuosamente.<br>Sufragio Efectivo. No reelección.
        <div class="signature-space"></div>
        <div class="signature-name">C. José Manuel Niño Sotelo</div>
        <div class="signature-position">4.1.2.4. SEG-0470-VUS-2026</div>
    </section>
    <section class="copies">C.c.p. el C. Coordr. 1/a. Coord. Btn. Instls. Arptrias., para su Superior conocimiento.<br>C.c.p. el C. Subdir. Sgd. Avn. del AIFA, para su Superior conocimiento y efectos.</section>
    <footer class="footer">Circuito Exterior Mexiquense Km 33 Santa Lucía, 55640 Zumpango de Ocampo, Méx.</footer>
</main>`;
    },

    mount(root) {
        montarBarra(root);
    },
};
