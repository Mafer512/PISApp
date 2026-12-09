// ConstanciaController@show + resources/views/constancias/show.blade.php
// Constancia interna imprimible ("Imprimir / Guardar como PDF").
import { html } from '../../../lib/html.js';
import { from, run, ApiError } from '../../../lib/api.js';
import { fecha, numero, nombreAlfabetico, today } from '../../../lib/format.js';
import { aMinutos } from '../../../lib/horarios.js';
import css from '../../../styles/constancias_show.css?inline';

const uno = (x) => (Array.isArray(x) ? x[0] ?? null : x ?? null);

export default {
    name: 'constancias.show',
    title: 'Constancia',
    role: 'admin',
    bare: true,
    css,

    async render({ params }) {
        const inscripcion = await run(
            from('inscripciones')
                .select('id,persona_id,curso_programado_id,estado,elegible,resultados_capacitacion(calificacion_final,acreditado,fecha_acreditacion)')
                .eq('id', Number(params.id))
                .single()
        );
        const [persona, cp, sesiones] = await Promise.all([
            run(from('vista_personas').select('id,nombres,apellido_paterno,apellido_materno').eq('id', inscripcion.persona_id).maybeSingle()),
            run(from('vista_cursos_programados').select('id,curso_nombre,fecha_inicio,fecha_fin,grupo_codigo,instructor_nombre')
                .eq('id', inscripcion.curso_programado_id).single()),
            run(from('sesiones_curso').select('fecha,hora_inicio,hora_fin').eq('curso_programado_id', inscripcion.curso_programado_id)),
        ]);
        const resultado = uno(inscripcion.resultados_capacitacion);

        if (!resultado || !resultado.acreditado || resultado.calificacion_final === null
            || inscripcion.estado === 'cancelada' || !inscripcion.elegible) {
            throw new ApiError('Este participante no tiene una acreditación válida.', 403);
        }
        if (!cp.fecha_fin || cp.fecha_fin > today()) {
            throw new ApiError('La constancia estará disponible cuando finalice el curso.', 403);
        }

        // Duración a partir de las sesiones registradas
        let minutos = 0;
        let completos = sesiones.length > 0;
        for (const s of sesiones) {
            const a = aMinutos(s.hora_inicio);
            const b = aMinutos(s.hora_fin);
            if (!s.fecha || a === null || b === null || b <= a) {
                completos = false;
                break;
            }
            minutos += b - a;
        }
        const duracion = completos ? `${(minutos / 60).toFixed(2)} horas` : null;
        const nombre = persona ? nombreAlfabetico(persona) : 'Participante';
        document.title = `Constancia - ${nombre}`;

        return html`
<div class="toolbar">
    <button type="button" data-imprimir>Imprimir / Guardar como PDF</button>
    <p>Constancia interna de acreditación. Verifica los datos antes de emitirla.</p>
</div>
<main class="constancia">
    <header class="encabezado"><div class="organizacion">PISApp</div><div class="sistema">Sistema Integral de Capacitación</div></header>
    <h1 class="titulo">CONSTANCIA</h1>
    <p class="otorga">Se hace constar que</p>
    <div class="persona">${nombre}</div>
    <p class="descripcion">ha acreditado satisfactoriamente el curso:</p>
    <div class="curso">${cp.curso_nombre ?? 'Curso no disponible'}</div>
    <p class="descripcion">Impartido del <strong>${fecha(cp.fecha_inicio)}</strong> al <strong>${fecha(cp.fecha_fin)}</strong></p>
    <section class="datos">
        <div class="dato"><div class="etiqueta">Calificación</div><div class="valor">${numero(resultado.calificacion_final, 2)}</div></div>
        <div class="dato"><div class="etiqueta">Resultado</div><div class="valor">Acreditado</div></div>
        <div class="dato"><div class="etiqueta">Duración</div><div class="valor">${duracion ?? 'No registrada'}</div></div>
        <div class="dato"><div class="etiqueta">Fecha de acreditación</div><div class="valor">${fecha(resultado.fecha_acreditacion)}</div></div>
    </section>
    <footer class="pie">
        <div><strong>Grupo:</strong> ${cp.grupo_codigo}<br><strong>Instructor:</strong> ${cp.instructor_nombre ?? 'No registrado'}</div>
        <div><strong>Referencia interna:</strong> CP-${cp.id}-${inscripcion.id}<br><strong>Sistema:</strong> PISApp</div>
    </footer>
    <p class="nota">Documento interno generado a partir de los resultados registrados en PISApp. No constituye una certificación oficial expedida por una autoridad.</p>
</main>`;
    },

    mount(root) {
        root.querySelector('[data-imprimir]')?.addEventListener('click', () => window.print());
    },
};
