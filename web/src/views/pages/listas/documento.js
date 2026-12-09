// Datos compartidos por los documentos del curso programado (ListaAsistenciaController):
// ANEXO E (vista previa y definitivo), comunicado y lista vertical.
import { html } from '../../../lib/html.js';
import { rpc, run, from } from '../../../lib/api.js';
import { fecha, diasHabiles, dayOfWeek, duracion as formatoDuracion, today, fechaLarga } from '../../../lib/format.js';

const DIAS_SEMANA = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

export async function cargarLista(cpId) {
    const lista = await rpc('lista_asistencia', { p_cp_id: Number(cpId) });
    const snap = lista.snapshot ?? {};
    const curso = snap.curso ?? {};
    const dias = diasHabiles(curso.fecha_inicio, curso.fecha_fin);
    // Datos actuales del curso programado (el comunicado y la lista vertical los prefieren al snapshot)
    const actual = await run(
        from('vista_cursos_programados')
            .select('id,grupo_id,curso_nombre,fecha_inicio,fecha_fin,lugar,modalidad_nombre,instructor_nombre')
            .eq('id', Number(cpId))
            .maybeSingle()
    );
    return {
        ...lista,
        grupo: snap.grupo ?? {},
        curso,
        modalidad: snap.modalidad ?? {},
        instructor: snap.instructor ?? {},
        participantes: snap.participantes ?? [],
        dias,
        actual: actual ?? {},
    };
}

export const diaSemana = (f) => DIAS_SEMANA[dayOfWeek(f)] ?? '';

export function textoDuracion(curso) {
    if (curso.duracion_horas) return `${curso.duracion_horas} horas`;
    if (curso.duracion_minutos) return `${formatoDuracion(curso.duracion_minutos)} horas`;
    return '—';
}

export function textoDias(d) {
    if (d.dias.length) return d.dias.length;
    return d.curso.duracion_dias || '—';
}

// "09 de diciembre del 2026" (translatedFormat('d \d\e F \d\e\l Y'))
export const fechaOficio = () => fechaLarga(today()).replace(/ de (\d{4})$/, ' del $1');

export { fecha };

// Barra de herramientas de los documentos para imprimir
export const barraDocumento = () => html`<div class="toolbar no-print">
    <button type="button" data-imprimir>Imprimir</button>
    <a href="#" data-cerrar>Cerrar</a>
</div>`;

export function montarBarra(root) {
    root.querySelector('[data-imprimir]')?.addEventListener('click', () => window.print());
    root.querySelector('[data-cerrar]')?.addEventListener('click', (e) => {
        e.preventDefault();
        window.close();
        // Si la pestaña no se abrió desde PISApp, window.close() no tiene efecto
        if (!window.closed) history.back();
    });
}
