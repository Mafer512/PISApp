// GrupoController@show + resources/views/grupos/show.blade.php
// (incluye _propuesta_confirmacion y _gestion_instructores). La misma vista atiende
// "Cursos y resultados" del grupo (cursos.operacion.grupo) en /grupos/:id/cursos.
import { html, cls } from '../../../lib/html.js';
import { from, run, rpc, fetchAll } from '../../../lib/api.js';
import { bindForm, bindAction } from '../../../lib/forms.js';
import { flash } from '../../../lib/flash.js';
import { navigate } from '../../../lib/router.js';
import { fecha, numero, nombreAlfabetico, normalizar, today } from '../../../lib/format.js';
import {
    JORNADA, fechasHabiles, horarioCompleto, proponerHorarios, minutosSesiones, aHora, aMinutos,
} from '../../../lib/horarios.js';
import { formErrors } from '../../components/ui.js';
import cssShow from '../../../styles/grupos_show.css?inline';
import cssInstructores from '../../../styles/grupos_estilos_instructores.css?inline';

const ESTADOS_INSTRUCTOR = {
    ELEGIBLE: 'Elegible',
    PARAMETROS_INVALIDOS: 'Falta definir el aeropuerto o el periodo',
    CURSO_SIN_FECHAS: 'El curso no tiene fechas',
    FECHAS_INVALIDAS: 'Las fechas del curso no son válidas',
    INSTRUCTOR_INACTIVO: 'Instructor inactivo',
    CURSO_NO_HABILITADO: 'Sin autorización para impartir el curso',
    AUTORIZACION_CURSO_NO_VIGENTE: 'La autorización del curso no cubre el periodo',
    AUTORIZACION_CURSO_VENCIDA: 'La autorización del curso está vencida',
    CURSO_SIN_CLASIFICACION_AVSEC: 'El curso no tiene nivel AVSEC asignado',
    SIN_CERTIFICACION_AVSEC_VIGENTE: 'Sin certificación AVSEC vigente para el periodo',
    SIN_HABILITACION_VIGENTE: 'Sin autorización aeroportuaria ni habilitación interna vigente',
};

const MOTIVOS_ASIGNACION = {
    CURSO_YA_TIENE_INSTRUCTOR: 'El curso ya tiene un instructor asignado.',
    CURSO_NO_PROGRAMADO: 'El curso no está en estado programado.',
    CURSO_SIN_SESIONES: 'Primero debes guardar el horario del curso.',
    PARAMETROS_INVALIDOS: 'No está definido el aeropuerto del grupo.',
    SIN_INSTRUCTOR_ELEGIBLE: 'No se encontró un instructor con todos los permisos y disponibilidad requeridos.',
};

const ucfirst = (s) => (s ? String(s).charAt(0).toUpperCase() + String(s).slice(1).replace(/_/g, ' ') : '');
const claveOrden = (p) => normalizar(nombreAlfabetico(p));
const uno = (x) => (Array.isArray(x) ? x[0] ?? null : x ?? null);

function identificador(p) {
    if (p?.curp) return `CURP: ${p.curp}`;
    if (p?.numero_empleado) return `Empleado: ${p.numero_empleado}`;
    if (p?.matricula_gn) return `Matrícula: ${p.matricula_gn}`;
    return 'Sin identificador adicional';
}

function badgeEstadoGrupo(estado) {
    if (estado === 'programado') return html`<span class="badge badge-yellow">Programado</span>`;
    if (estado === 'en_curso') return html`<span class="badge badge-green">En curso</span>`;
    if (estado === 'finalizado') return html`<span class="badge badge-gray">Finalizado</span>`;
    return html`<span class="badge badge-blue">${ucfirst(estado)}</span>`;
}

async function cargar(id, modoCursos) {
    const grupo = await run(from('vista_grupos').select('*').eq('id', id).single());
    const cursos = await run(
        from('vista_cursos_programados')
            .select('id,grupo_id,curso_id,instructor_id,modalidad_imparticion_id,orden,fecha_inicio,fecha_fin,lugar,estado,curso_nombre,instructor_nombre')
            .eq('grupo_id', grupo.id)
            .order('orden')
            .order('id')
    );
    const cpIds = cursos.map((c) => c.id);
    const cursoIds = [...new Set(cursos.map((c) => c.curso_id))];

    const [sesiones, participantes, inscripciones, catCursos, imparticion, duraciones] = await Promise.all([
        cpIds.length
            ? fetchAll(() => from('sesiones_curso').select('id,curso_programado_id,fecha,hora_inicio,hora_fin,estado')
                .in('curso_programado_id', cpIds).order('fecha').order('id'))
            : [],
        run(from('participantes_grupo').select('*, perfiles(nombre)').eq('grupo_id', grupo.id).order('id')),
        cpIds.length
            ? fetchAll(() => from('inscripciones')
                .select('id,persona_id,curso_programado_id,elegible,estado,resultados_capacitacion(id,calificacion_final,acreditado,fecha_acreditacion,fecha_vencimiento,calificacion_minima_aplicada,observaciones)')
                .in('curso_programado_id', cpIds).order('id'))
            : [],
        cursoIds.length ? run(from('cursos').select('id,calificacion_minima').in('id', cursoIds)) : [],
        run(from('modalidades_imparticion').select('id,nombre')),
        run(from('duraciones_capacitacion').select('curso_id,minutos').eq('modalidad_capacitacion_id', grupo.modalidad_capacitacion_id)),
    ]);

    const personaIds = [...new Set([...participantes.map((p) => p.persona_id), ...inscripciones.map((i) => i.persona_id)])];
    const personas = personaIds.length
        ? await fetchAll(() => from('vista_personas')
            .select('id,nombres,apellido_paterno,apellido_materno,curp,numero_empleado,matricula_gn,tipo_nombre,organizacion_nombre')
            .in('id', personaIds).order('id'))
        : [];
    const personaPorId = new Map(personas.map((p) => [p.id, p]));
    const minimaPorCurso = new Map(catCursos.map((c) => [c.id, c.calificacion_minima]));
    const imparticionPorId = new Map(imparticion.map((m) => [m.id, m.nombre]));
    const minutosPorCurso = new Map(duraciones.map((d) => [d.curso_id, d.minutos]));

    for (const cp of cursos) {
        cp.sesiones = sesiones.filter((s) => s.curso_programado_id === cp.id);
        cp.calificacion_minima = minimaPorCurso.get(cp.curso_id) ?? null;
        cp.imparticion_nombre = imparticionPorId.get(cp.modalidad_imparticion_id) ?? null;
        cp.duracion = minutosPorCurso.get(cp.curso_id) ?? null;
        cp.horario_completo = horarioCompleto(cp, cp.duracion);
        cp.inscripciones = inscripciones
            .filter((i) => i.curso_programado_id === cp.id)
            .map((i) => ({ ...i, resultado: uno(i.resultados_capacitacion), persona: personaPorId.get(i.persona_id) ?? null }))
            .sort((a, b) => claveOrden(a.persona).localeCompare(claveOrden(b.persona)));
    }
    for (const p of participantes) {
        p.persona = personaPorId.get(p.persona_id) ?? null;
    }
    participantes.sort((a, b) => claveOrden(a.persona).localeCompare(claveOrden(b.persona)));

    const activos = participantes.filter((p) => p.estado === 'activo').length;
    const lugares = Math.max(0, grupo.cupo_maximo - activos);
    const modalidad = String(grupo.modalidad_nombre ?? '').trim().toUpperCase();
    const datos = {
        grupo, cursos, participantes, activos, lugares,
        esRecurrente: modalidad === 'RECURRENTE',
        esInicial: modalidad === 'INICIAL',
        candidatos: [],
        opciones: new Map(),
    };

    if (!modoCursos) {
        const [candidatos, ...opciones] = await Promise.all([
            grupo.estado === 'programado' && lugares > 0 ? rpc('grupo_candidatos', { p_grupo_id: grupo.id }) : [],
            ...cursos.map((cp) => rpc('instructores_para_curso', { p_cp_id: cp.id })),
        ]);
        datos.candidatos = (candidatos ?? []).sort((a, b) => claveOrden(a).localeCompare(claveOrden(b)));
        cursos.forEach((cp, i) => datos.opciones.set(cp.id, opciones[i] ?? []));
    }
    return datos;
}

// ---------------------------------------------------------------------
// Secciones del detalle
// ---------------------------------------------------------------------
function informacionGeneral(g) {
    const dato = (label, value) => html`<div><div class="data-label">${label}</div><div class="data-value">${value}</div></div>`;
    return html`
<div class="card detail-card">
    <div class="card-title">Información general</div>
    <div class="data-grid">
        ${dato('Perfil del grupo', g.perfil_nombre ?? 'Sin dato')}
        ${dato('Modalidad', g.modalidad_nombre ?? 'Sin dato')}
        ${dato('Plan de formación', g.plan_nombre ?? 'Sin dato')}
        ${dato('Modalidad de impartición', g.imparticion_nombre ?? 'Sin especificar')}
        ${dato('Fecha de inicio', fecha(g.fecha_inicio))}
        ${dato('Lugar', g.lugar || 'Sin especificar')}
        ${dato('Cupo permitido', `${g.cupo_minimo} a ${g.cupo_maximo} participantes`)}
        ${dato('Estado', badgeEstadoGrupo(g.estado))}
    </div>
</div>`;
}

function controlCupo({ grupo: g, activos, lugares }) {
    const faltan = Math.max(0, g.cupo_minimo - activos);
    const porcentaje = g.cupo_maximo > 0 ? Math.min(100, Math.round((activos / g.cupo_maximo) * 100)) : 0;
    const item = (n, label) => html`<div class="capacity-item"><div class="capacity-number">${n}</div><div class="capacity-label">${label}</div></div>`;
    return html`
<div class="card detail-card">
    <div class="card-title">Control de cupo</div>
    <div class="capacity-grid">
        ${item(activos, 'Participantes activos')}
        ${item(g.cupo_minimo, 'Cupo mínimo')}
        ${item(g.cupo_maximo, 'Cupo máximo')}
        ${item(lugares, 'Lugares disponibles')}
    </div>
    <div class="progress"><div class="progress-bar" style="width: ${porcentaje}%;"></div></div>
    <div class="capacity-help">Ocupación: ${porcentaje}%</div>
    ${g.estado === 'programado' && faltan > 0
        ? html`<div class="capacity-warning">El grupo todavía está por debajo del cupo mínimo. Faltan <strong>${faltan}</strong> participante(s).</div>`
        : ''}
</div>`;
}

function revisionOperativa({ grupo: g, cursos, activos }) {
    const total = cursos.length;
    const conInstructor = cursos.filter((c) => c.instructor_id !== null).length;
    const conFechas = cursos.filter((c) => c.fecha_inicio && c.fecha_fin).length;
    const vigentes = cursos.flatMap((c) => c.inscripciones.filter((i) => i.estado !== 'cancelada'));
    const conResultado = vigentes.filter((i) => i.resultado).length;
    const item = (n, label) => html`<div class="capacity-item"><div class="capacity-number">${n}</div><div class="capacity-label">${label}</div></div>`;
    return html`
<div class="card detail-card" aria-label="Revisión operativa del grupo actual">
    <div class="card-title">Revisión operativa del grupo actual</div>
    <p class="section-help" style="margin-top:0">Solo datos del grupo <strong>${g.codigo}</strong>. Este resumen facilita la revisión, pero NO representa una auditoría documental ni una acreditación institucional.</p>
    <div class="capacity-grid">
        ${item(activos, `Participantes activos / ${g.cupo_maximo} lugares`)}
        ${item(`${conFechas} / ${total}`, 'Cursos con fechas programadas')}
        ${item(`${conInstructor} / ${total}`, 'Cursos con instructor asignado')}
        ${item(`${conResultado} / ${vigentes.length}`, 'Inscripciones con resultado registrado')}
    </div>
    <p style="font-size:12px;color:#64748b;margin:0">Los antecedentes del Excel son provisionales. Para auditoría formal se requerirán la revisión de fechas, acreditaciones y constancias autorizadas por la empresa. Si el curso aún no finaliza, es normal que no tenga resultados.</p>
</div>`;
}

function tarjetaCandidato(persona, grupo) {
    const ev = persona.evaluacion;
    const coincide = Number(persona.perfil_id ?? 0) === Number(grupo.perfil_grupo_id);
    const perfil = persona.perfil ?? 'Sin perfil';
    const organizacion = persona.organizacion ?? 'Sin organización';
    const tipo = persona.tipo ?? 'Sin tipo';
    const ident = persona.curp ?? persona.numero_empleado ?? persona.matricula_gn ?? 'Sin identificador';
    const nombre = nombreAlfabetico(persona);
    const busqueda = normalizar([nombre, ident, organizacion, perfil, tipo, persona.curp, persona.numero_empleado, persona.matricula_gn].filter(Boolean).join(' '));
    const detalles = ev?.detalles ?? [];
    return html`
<label class="candidate-item" data-perfil-grupo="${coincide ? 'coincidente' : 'otro'}" data-estados-vigencia="${ev?.estados ?? ''}" data-search="${busqueda}">
    <input type="checkbox" name="personas[]" value="${persona.id}" class="candidate-checkbox"${coincide ? '' : ' disabled'}
        title="${coincide ? 'Coincide con el grupo' : 'Solo consulta: el perfil no coincide con el grupo'}">
    <span>
        <span class="candidate-name">${nombre}</span>
        <span class="candidate-meta">${tipo}<br>${organizacion} · ${perfil}<br>${ident}</span>
        ${coincide
            ? html`<span class="candidate-match">Coincide con el perfil del grupo</span>`
            : html`<span class="candidate-review">Perfil diferente: revisar antes de inscribir</span>`}
        ${ev
            ? html`<span class="candidate-vigencia candidate-vigencia--${ev.clave}">${ev.resumen}</span>
                ${detalles.slice(0, 4).map((d) => html`<span class="candidate-curso-vigencia">${d.curso}: ${d.etiqueta}${d.vence ? ` · vence ${d.vence}` : ''} <span>(${d.origen})</span></span>`)}
                ${detalles.length > 4 ? html`<span class="candidate-curso-vigencia">Y ${detalles.length - 4} curso(s) más.</span>` : ''}`
            : html`<span class="candidate-curso-vigencia">Sin cursos programados para revisar.</span>`}
    </span>
</label>`;
}

function agregarParticipantes(d) {
    const { grupo: g, lugares, candidatos, esInicial, esRecurrente } = d;
    if (g.estado !== 'programado') {
        return html`<div class="card detail-card"><div class="empty-state">El grupo ya no se encuentra en estado programado, por lo que no admite nuevos participantes.</div></div>`;
    }
    if (lugares <= 0) {
        return html`<div class="card detail-card"><div class="empty-state">El grupo alcanzó su cupo máximo de ${g.cupo_maximo} participantes.</div></div>`;
    }
    const perfilGrupo = g.perfil_nombre ?? 'del grupo';
    const coincidentes = candidatos.filter((c) => Number(c.perfil_id ?? 0) === Number(g.perfil_grupo_id)).length;
    const otros = candidatos.length - coincidentes;
    const corte = fecha(g.fecha_inicio, 'sin fecha definida');

    let ayuda;
    if (esInicial) {
        ayuda = html`Solo se muestran personas del perfil <strong>${perfilGrupo}</strong> cuyos antecedentes para <strong>todos los cursos del plan</strong> están vencidos o no aparecen registrados al inicio del grupo. La falta de antecedentes NO demuestra que nunca se capacitaron. Las fechas dudosas quedan fuera de la propuesta automática para revisión institucional.`;
    } else if (esRecurrente) {
        ayuda = html`Solo se muestran personas del perfil <strong>${perfilGrupo}</strong> con antecedentes vigentes para <strong>todos los cursos del programa</strong> a la fecha de inicio del grupo. Los historiales dudosos o incompletos se reservan para revisión, sin modificar sus datos ni inscripciones previas.`;
    } else {
        ayuda = 'Se muestran primero personas con el perfil del grupo. Las otras se distinguen para revisión, pero no pueden inscribirse desde aquí.';
    }

    let vacio;
    if (esInicial) {
        vacio = 'No se encontraron candidatos iniciales del mismo perfil con todos los cursos del plan vencidos o sin antecedente. Consulta los expedientes pendientes de revisión antes de concluir que no hay personal.';
    } else if (esRecurrente) {
        vacio = 'No se encontraron candidatos con perfil coincidente y vigencia registrada para todos los cursos recurrentes del plan a la fecha de inicio. Esto no demuestra ausencia de capacitación: revisa expedientes con antecedentes faltantes o dudosos.';
    } else {
        vacio = 'No hay personas disponibles para agregar a este grupo.';
    }

    const etiquetaCoincidentes = esInicial
        ? `Iniciales del plan (${coincidentes})`
        : esRecurrente ? `Recurrentes del plan (${coincidentes})` : `Perfil del grupo (${coincidentes})`;

    return html`
<div class="card detail-card">
    <div class="card-title">Agregar participantes</div>
    <div class="section-help">Puedes seleccionar una o varias personas. Hay <strong>${lugares}</strong> lugar(es) disponible(s).<br>${ayuda}</div>
    ${candidatos.length
        ? html`<form id="form-participantes" data-lugares="${lugares}" data-modalidad="${esInicial ? 'INI' : esRecurrente ? 'REC' : 'OTRA'}">
        ${formErrors()}
        <div class="candidate-header">
            <div class="candidate-controls">
                <input type="search" id="buscar-candidato" class="candidate-search" placeholder="Buscar por nombre, CURP, matrícula o perfil..." autocomplete="off">
                <select id="filtro-perfil-candidatos" class="candidate-profile-filter" aria-label="Filtrar candidatos por perfil del grupo">
                    <option value="coincidentes">${etiquetaCoincidentes}</option>
                    ${esInicial || esRecurrente ? '' : html`<option value="otros">Otros perfiles: revisar (${otros})</option>
                    <option value="todos">Todos los perfiles (${candidatos.length})</option>`}
                </select>
                <select id="filtro-vigencia-candidatos" class="candidate-profile-filter" aria-label="Filtrar por antecedentes de vigencia">
                    <option value="todos">${esRecurrente ? 'Todos los recurrentes del plan' : esInicial ? 'Todos los iniciales del plan' : 'Todas las situaciones'}</option>
                    ${esInicial ? '' : html`<option value="proximo">Próximos a vencer</option><option value="vigente">Vigentes según fechas</option>`}
                    ${esRecurrente ? '' : html`<option value="vencido">Vencidos</option>`}
                    ${esInicial ? html`<option value="sin_historial">Sin antecedentes del curso</option>` : ''}
                    ${esInicial || esRecurrente ? '' : html`<option value="sin_vencimiento">Sin vencimiento registrado</option>
                    <option value="sin_historial">Sin antecedentes del curso</option>
                    <option value="revisar">Por revisar</option>`}
                </select>
            </div>
            <div id="contador-seleccionados" class="selected-counter" aria-live="polite">0 seleccionados</div>
        </div>
        <p class="candidate-context">La lista solo contiene personas registradas y no inscritas en <strong>este grupo: ${g.codigo}</strong>. Al cambiar de filtro, las selecciones realizadas se conservan.</p>
        <p class="candidate-vigencia-help">${esInicial
            ? html`Evaluación provisional al inicio del grupo: <strong>${corte}</strong>. Solo se muestran historiales vencidos o ausentes para TODO el plan. Los cursos sin fecha coherente se reservan para revisión; el servidor comprobará el mismo criterio al guardar. El documento PDF no se verifica aquí.`
            : esRecurrente
                ? html`Vigencia evaluada al inicio del grupo: <strong>${corte}</strong>. Solo se admiten historiales con vigencia válida en todos los cursos. El servidor vuelve a comprobarlo al guardar. Las fechas históricas siguen siendo provisionales y no acreditan constancias PDF.`
                : html`La situación de vigencia es <strong>informativa y provisional</strong>. El guardado comprueba perfil, cupo y modalidad del grupo.`}</p>
        <div id="lista-candidatos" class="candidate-list">${candidatos.map((c) => tarjetaCandidato(c, g))}</div>
        <div id="sin-candidatos-filtro" class="candidate-empty-filter" aria-live="polite">No hay personas que coincidan con estos filtros. Puedes modificar la búsqueda o el filtro de situación.</div>
        <div class="pisapp-auto-selection" style="margin:14px 0;padding:14px;border:1px solid #d1d5db;border-radius:9px;background:#f8fafc;">
            <strong>Preselección automática — grupo actual</strong>
            <p id="aviso-preseleccion" role="status" aria-live="polite" style="margin:7px 0;color:#475569;font-size:13px;">PISApp propone hasta ${lugares} personas del perfil y programa. Revisa las marcadas antes de confirmar.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <button type="button" class="btn btn-secondary" id="auto-seleccionar-candidatos">Volver a preseleccionar</button>
                <button type="button" class="btn btn-secondary" id="limpiar-candidatos">Quitar todas las marcas</button>
                <label style="font-size:13px;display:inline-flex;gap:5px;align-items:center;"><input type="checkbox" id="solo-candidatos-marcados"> Mostrar solo seleccionados</label>
            </div>
            <p style="font-size:12px;color:#64748b;margin:9px 0 0;">La selección es preliminar, nunca una inscripción automática. El servidor vuelve a validar los requisitos al guardar. Antecedentes del Excel: provisionales, pendientes de comprobación documental.</p>
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Agregar seleccionados</button></div>
    </form>`
        : html`<div class="empty-state">${vacio}</div>`}
</div>`;
}

function tablaParticipantes({ grupo: g, participantes }) {
    return html`
<div class="card detail-card">
    <div class="card-title">Participantes</div>
    ${participantes.length
        ? html`<div class="table-responsive"><table>
        <thead><tr><th>Persona</th><th>Tipo</th><th>Organización</th><th>Perfil al ingresar</th><th>Fecha de ingreso</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>${participantes.map((p) => html`<tr>
            <td><div class="person-name">${p.persona ? nombreAlfabetico(p.persona) : 'Persona no disponible'}</div>
                <div class="secondary">${identificador(p.persona)}</div></td>
            <td>${p.persona?.tipo_nombre ?? '—'}</td>
            <td>${p.persona?.organizacion_nombre ?? '—'}</td>
            <td>${uno(p.perfiles)?.nombre ?? 'Sin perfil'}</td>
            <td>${fecha(p.fecha_ingreso)}</td>
            <td>${p.estado === 'activo'
                ? html`<span class="badge badge-green">Activo</span>`
                : p.estado === 'retirado'
                    ? html`<span class="badge badge-red">Retirado</span>${p.motivo_retiro ? html`<div class="secondary">${p.motivo_retiro}</div>` : ''}`
                    : html`<span class="badge badge-gray">${ucfirst(p.estado)}</span>`}</td>
            <td>${g.estado === 'programado' && p.estado === 'activo'
                ? html`<details class="retire-details"><summary>Retirar</summary>
                    <form class="retire-form" data-retirar="${p.id}">
                        ${formErrors()}
                        <input type="text" name="motivo_retiro" maxlength="255" minlength="5" placeholder="Motivo del retiro" required>
                        <button type="submit" class="btn-danger-small">Confirmar</button>
                    </form></details>`
                : '—'}</td>
        </tr>`)}</tbody></table></div>`
        : html`<div class="empty-state">Todavía no se han agregado participantes.</div>`}
</div>`;
}

function resumenCursos({ grupo: g, cursos }) {
    return html`
<div class="card detail-card" id="cursos-del-grupo">
    <div class="card-title">Cursos del grupo</div>
    <p class="section-help" style="margin-top:0">Este grupo tiene ${cursos.length} curso(s) programado(s). La documentación, las calificaciones y los resultados se administran en Cursos.</p>
    ${cursos.map((c) => html`<div style="margin-bottom:8px;color:#334155">${c.curso_nombre ?? 'Curso del grupo'}</div>`)}
    <a class="btn btn-primary" href="#/grupos/${g.id}/cursos">Ver cursos, documentación y resultados</a>
</div>`;
}

// ---------------------------------------------------------------------
// Cursos y resultados (modo cursos)
// ---------------------------------------------------------------------
function tablaCursosProgramados({ grupo: g, cursos }) {
    return html`
<div class="card detail-card">
    <div class="card-title card-title-flex"><span>Cursos programados</span></div>
    ${cursos.length
        ? html`<div class="table-responsive"><table>
        <thead><tr><th>Orden</th><th>Curso</th><th>Instructor</th><th>Fecha inicio</th><th>Fecha fin</th><th>Modalidad</th><th>Estado</th><th>Documentos</th></tr></thead>
        <tbody>${cursos.map((cp) => {
            const papeleria = cp.fecha_inicio && cp.fecha_fin && cp.instructor_id;
            return html`<tr>
            <td>${cp.orden}</td>
            <td>${cp.curso_nombre ?? 'Curso no disponible'}</td>
            <td>${cp.instructor_nombre
                ? html`<div class="assigned-instructor">Asignado: ${cp.instructor_nombre}</div>`
                : html`<span class="no-instructor">Pendiente de asignación</span>`}
                ${g.estado === 'programado'
                    ? html`<a href="#/grupos/${g.id}?seccion=instructores" class="btn btn-secondary" style="display:inline-block;margin-top:8px;font-size:12px;">${cp.instructor_nombre ? 'Cambiar instructor' : 'Asignar instructor'}</a>`
                    : ''}</td>
            <td>${fecha(cp.fecha_inicio, 'Pendiente')}</td>
            <td>${fecha(cp.fecha_fin, 'Pendiente')}</td>
            <td>${cp.imparticion_nombre ?? 'Sin especificar'}</td>
            <td><span class="badge badge-blue">${ucfirst(cp.estado)}</span></td>
            <td>${papeleria
                ? html`<div class="document-menu">
                    <a href="#/cursos-programados/${cp.id}/lista-asistencia" class="btn btn-secondary" target="_blank" rel="opener">ANEXO E</a>
                    <details class="document-dropdown"><summary class="btn btn-secondary">Documentación</summary>
                        <div class="document-dropdown-menu">
                            <a href="#/cursos-programados/${cp.id}/comunicado" target="_blank" rel="opener">Comunicado</a>
                            <a href="#/cursos-programados/${cp.id}/lista-vertical" target="_blank" rel="opener">Lista vertical</a>
                        </div></details></div>`
                : html`<div class="secondary">Documentos pendientes.<br>${!cp.fecha_inicio || !cp.fecha_fin
                    ? 'Falta generar calendario.'
                    : !cp.instructor_id ? 'Falta asignar instructor.' : ''}</div>`}</td>
        </tr>`;
        })}</tbody></table></div>`
        : html`<div class="empty-state">Este grupo todavía no tiene cursos programados.</div>`}
</div>`;
}

function calificaciones({ cursos }) {
    const hoy = today();
    return html`
<div class="card detail-card">
    <div class="card-title">Calificaciones y resultados</div>
    <div class="section-help">Captura las calificaciones asentadas por el instructor en el ANEXO E una vez que el curso haya finalizado. PISApp determinará automáticamente si cada participante acredita y calculará su vigencia cuando corresponda.</div>
    ${cursos.length
        ? cursos.map((cp) => {
            const finalizado = cp.fecha_fin && cp.fecha_fin <= hoy;
            const capturables = cp.inscripciones.filter((i) => i.estado !== 'cancelada' && i.elegible);
            return html`
<div class="results-course">
    <div class="results-course-header">
        <div>
            <div class="results-course-name">${cp.orden}. ${cp.curso_nombre ?? 'Curso no disponible'}</div>
            <div class="results-meta">
                ${cp.fecha_inicio && cp.fecha_fin ? `${fecha(cp.fecha_inicio)} a ${fecha(cp.fecha_fin)}` : 'Sin fechas definidas'}
                ${cp.instructor_nombre ? html`<br>Instructor: <strong>${cp.instructor_nombre}</strong>` : ''}
                ${cp.calificacion_minima !== null ? html`<br>Calificación mínima: <strong>${numero(cp.calificacion_minima, 2)}</strong>` : ''}
            </div>
        </div>
        <div>${finalizado
            ? html`<span class="badge badge-green">Disponible para captura</span>`
            : html`<span class="badge badge-yellow">Pendiente de finalizar</span>`}</div>
    </div>
    ${!cp.inscripciones.length
        ? html`<div class="empty-state">Este curso todavía no tiene participantes inscritos.</div>`
        : !finalizado
            ? html`<div class="results-disabled">La captura de calificaciones estará disponible cuando finalice el curso.${cp.fecha_fin ? html`<br>Fecha de finalización: <strong>${fecha(cp.fecha_fin)}</strong>` : ''}</div>`
            : !capturables.length
                ? html`<div class="results-disabled">Este curso no tiene participantes disponibles para captura de calificaciones.</div>`
                : formularioCalificaciones(cp)}
</div>`;
        })
        : html`<div class="empty-state">No hay cursos programados.</div>`}
</div>`;
}

function formularioCalificaciones(cp) {
    return html`
<form class="results-bulk-form" data-calificaciones="${cp.id}">
    ${formErrors()}
    <div class="table-responsive"><table class="results-bulk-table">
        <thead><tr><th>Participante</th><th>Calificación</th><th>Resultado</th><th>Vigencia</th><th>Observaciones</th></tr></thead>
        <tbody>${cp.inscripciones.map((i) => {
            const r = i.resultado;
            const puede = i.estado !== 'cancelada' && i.elegible;
            const constancia = r && r.acreditado && r.calificacion_final !== null && puede;
            return html`<tr>
            <td class="results-bulk-person">
                <div class="results-person">${i.persona ? nombreAlfabetico(i.persona) : 'Persona no disponible'}</div>
                ${constancia ? html`<div style="margin-top: 9px;"><a href="#/constancias/${i.id}" target="_blank" rel="opener" class="btn btn-secondary" style="display: inline-block; font-size: 11px; padding: 7px 10px;">Ver constancia</a></div>` : ''}
                <div class="results-meta">Inscripción: <strong>${ucfirst(i.estado)}</strong><br>${i.elegible ? 'Elegible' : 'No elegible'}</div>
            </td>
            <td class="results-bulk-grade">${puede
                ? html`<input type="number" name="calificaciones[${i.id}][calificacion]" min="0" max="100" step="0.01" value="${r?.calificacion_final ?? ''}" class="results-grade-input" placeholder="0 - 100" inputmode="decimal">`
                : html`<span class="results-blocked-text">${i.estado === 'cancelada' ? 'Baja' : 'No elegible'}</span>`}</td>
            <td class="results-bulk-status">${r
                ? html`${r.acreditado ? html`<span class="badge badge-green">Acreditado</span>` : html`<span class="badge badge-red">No acreditado</span>`}
                    ${r.calificacion_minima_aplicada !== null ? html`<div class="results-rule">Mínima: ${numero(r.calificacion_minima_aplicada, 2)}</div>` : ''}`
                : html`<span class="badge badge-gray">Pendiente</span>`}</td>
            <td class="results-bulk-validity">${r && r.acreditado
                ? html`<div class="results-meta">Acreditación:<br><strong>${fecha(r.fecha_acreditacion)}</strong><br><br>Vencimiento:<br><strong>${fecha(r.fecha_vencimiento, 'Sin vencimiento')}</strong></div>`
                : r ? html`<span class="results-pending-text">No genera vigencia.</span>` : html`<span class="results-pending-text">Sin resultado.</span>`}</td>
            <td class="results-bulk-observation">${puede
                ? html`<input type="text" name="calificaciones[${i.id}][observaciones]" maxlength="1000" value="${r?.observaciones ?? ''}" class="results-observation-input" placeholder="Opcional">`
                : html`<span class="results-pending-text">${i.estado === 'cancelada' ? 'Participante dado de baja.' : 'No disponible para acreditación.'}</span>`}</td>
        </tr>`;
        })}</tbody>
    </table></div>
    <div class="results-bulk-actions">
        <div class="results-bulk-help">Captura únicamente las calificaciones disponibles en el ANEXO E.<br>Una casilla vacía permanece pendiente y no se registra como calificación 0.</div>
        <button type="submit" class="results-bulk-button">Guardar calificaciones</button>
    </div>
</form>`;
}

// ---------------------------------------------------------------------
// Horarios e instructores (_propuesta_confirmacion + _gestion_instructores)
// ---------------------------------------------------------------------
function gestionInstructores(d, abierto) {
    const { grupo: g, cursos, opciones, participantes } = d;
    const total = cursos.length;
    const conHorario = cursos.filter((c) => c.horario_completo).length;
    const conInstructor = cursos.filter((c) => c.instructor_id !== null).length;
    const completa = total > 0 && conHorario === total && conInstructor === total;
    const pctHorarios = total ? Math.round((conHorario / total) * 100) : 0;
    const pctInstructores = total ? Math.round((conInstructor / total) * 100) : 0;
    const pendientesHorario = cursos.some((c) => !c.sesiones.length);
    const propuestas = proponerHorarios(cursos, new Map(cursos.map((c) => [c.id, c.duracion ?? 0])));
    const modalidadVisible = String(g.modalidad_nombre ?? 'SIN DEFINIR').trim().toUpperCase();
    const disponibles = (cp) => (opciones.get(cp.id) ?? []).filter((o) => o.disponible && cp.horario_completo);

    const resumen = html`
<div class="card detail-card">
    <div class="card-title">Instructores del grupo actual</div>
    <p class="section-help" style="margin-top:0">Grupo <strong>${g.codigo}</strong>. Consulta el instructor asignado o la primera opción disponible. Las opciones administrativas permanecen ocultas hasta que decidas cambiarlas.</p>
    ${cursos.map((cp) => {
        const primero = disponibles(cp)[0];
        return html`<div style="padding:12px 0;border-top:1px solid #e5e7eb;"><strong>${cp.curso_nombre ?? 'Curso programado'}</strong>
            <div style="font-size:13px;margin-top:5px;">${cp.instructor_nombre
                ? html`<span style="color:#166534;font-weight:700">Asignado: ${cp.instructor_nombre}</span>`
                : primero
                    ? html`<span>Opción disponible: <strong>${primero.nombre}</strong></span> <span style="color:#92400e">(pendiente de confirmar)</span>`
                    : html`<span style="color:#92400e">Aún no hay instructor elegible y disponible confirmado</span>`}</div></div>`;
    })}
    <button type="button" class="btn btn-secondary" id="pisapp-toggle-instructores" aria-expanded="${abierto ? 'true' : 'false'}" aria-controls="pisapp-instructores-avanzado" style="margin-top:12px">${abierto ? 'Ocultar opciones avanzadas' : 'Cambiar instructor / revisar horarios'}</button>
</div>`;

    const propuesta = html`
<div class="card" style="border:1px solid #dbe5f0; padding:20px; margin-bottom:20px; border-radius:10px; background:#f8fafc;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div><strong style="display:block; font-size:18px; color:#17233c;">Programación del grupo</strong><span style="color:#475569;">Modalidad de capacitación del grupo actual</span></div>
        <strong style="padding:9px 18px; border-radius:22px; background:#17233c; color:#fff; letter-spacing:.04em;">${modalidadVisible}</strong>
    </div>
</div>
${cursos
    .filter((cp) => cp.instructor_id === null && cp.sesiones.length && g.estado === 'programado' && cp.estado === 'programado')
    .map((cp) => {
        const confirmables = [...disponibles(cp)].sort((a, b) => a.id - b.id);
        const sugerido = confirmables[0];
        return html`<div class="card" style="border:1px solid #dbe5f0; padding:18px; border-radius:10px; margin-bottom:16px;">
            <strong style="font-size:17px;">${cp.curso_nombre ?? 'Curso'}</strong>
            <div style="color:#64748b; margin:6px 0 14px;">Propuesta de instructor · ${modalidadVisible}</div>
            ${sugerido
                ? html`<div style="font-size:16px; font-weight:700; margin-bottom:10px;">${sugerido.nombre}</div>
                    <div style="color:#166534; margin-bottom:12px;">Instructor elegible y sin conflictos detectados en la programación actual.</div>
                    <button type="button" class="btn btn-primary" data-asignar="${cp.id}" data-instructor="${sugerido.id}" data-confirm="¿Confirmas a este instructor para el curso?">Confirmar instructor propuesto</button>
                    ${confirmables.length > 1 ? html`<div style="color:#64748b; font-size:12px; margin-top:9px;">Hay ${confirmables.length} instructores disponibles; se muestra automáticamente el primero.</div>` : ''}`
                : html`<div style="color:#92400e;">Todavía no existe una propuesta confirmable para este curso. Revisa el horario y la lista de candidatos del módulo inferior.</div>`}
        </div>`;
    })}`;

    const filas = cursos.map((cp) => {
        const fechas = fechasHabiles(cp.fecha_inicio, cp.fecha_fin);
        const registradas = new Map(cp.sesiones.map((s) => [String(s.fecha).slice(0, 10), s]));
        const prop = propuestas.get(cp.id);
        const propuestaValida = prop && !prop.problemas.length && cp.duracion > 0
            && prop.sesiones_propuestas.reduce((t, s) => t + s.duracion_minutos, 0) === cp.duracion
            && prop.sesiones_propuestas.map((s) => s.fecha).join() === fechas.join();
        const sugeridas = new Map(propuestaValida ? prop.sesiones_propuestas.map((s) => [s.fecha, s]) : []);
        const lista = opciones.get(cp.id) ?? [];
        const disp = disponibles(cp);
        const puedeHabilitar = g.estado === 'programado' && cp.estado === 'programado' && cp.fecha_inicio && cp.fecha_fin;
        const conflictoHorario = cp.sesiones.length && !cp.horario_completo;

        return html`<tr>
    <td>${cp.orden}</td>
    <td class="curso-nombre"><div>${cp.curso_nombre ?? 'Curso no disponible'}</div>
        ${cp.duracion
            ? html`<div class="duracion-curso">Duración requerida: <strong>${aHora(cp.duracion)} h</strong></div>`
            : html`<div class="duracion-pendiente">Duración pendiente de configurar.</div>`}</td>
    <td class="fecha-rango">${cp.fecha_inicio && cp.fecha_fin ? html`${fecha(cp.fecha_inicio)}<div>al</div>${fecha(cp.fecha_fin)}` : 'Sin fechas'}</td>
    <td class="horario-cell">${fechas.length
        ? html`${cp.horario_completo
                ? html`<div class="schedule-status">Horario registrado. Duración coincidente.</div>`
                : conflictoHorario ? html`<div class="schedule-warning">Las sesiones registradas no cumplen todavía todos los requisitos de duración y fechas.</div>` : ''}
            <form class="schedule-form" data-horario="${cp.id}">
                ${formErrors()}
                ${fechas.map((f, i) => {
                    const actual = registradas.get(f);
                    const sug = sugeridas.get(f);
                    const ini = actual ? String(actual.hora_inicio).slice(0, 5) : sug?.hora_inicio ?? '';
                    const fin = actual ? String(actual.hora_fin).slice(0, 5) : sug?.hora_fin ?? '';
                    return html`<div class="schedule-day">
                        <div class="schedule-date">${fecha(f)}</div>
                        <input type="hidden" name="sesiones[${i}][fecha]" value="${f}">
                        <div class="time-group"><label>Entrada</label><input type="time" name="sesiones[${i}][hora_inicio]" value="${ini}" required></div>
                        <div class="time-group"><label>Salida</label><input type="time" name="sesiones[${i}][hora_fin]" value="${fin}" required></div>
                    </div>`;
                })}
                <div class="schedule-total" data-total style="font-size:12px;color:#475569;margin:6px 0;"></div>
                ${!cp.horario_completo && !cp.sesiones.length && propuestaValida
                    ? html`<div class="schedule-proposal"><strong>Propuesta automática cargada.</strong> Comprueba las horas de entrada y salida antes de guardarlas. No incluye descuentos por descansos.</div>`
                    : !cp.horario_completo && prop && !propuestaValida && !cp.sesiones.length
                        ? html`<div class="schedule-warning"><strong>Horario pendiente de revisión.</strong> La propuesta no cubre completamente las condiciones del curso dentro de la jornada provisional.${prop.problemas.map((p) => html`<div>${p}</div>`)}</div>`
                        : ''}
                <div class="schedule-actions"><button type="submit" class="${cp.sesiones.length ? 'btn btn-warning' : 'btn btn-primary'}">${cp.sesiones.length ? 'Actualizar horario' : 'Guardar horario'}</button></div>
                ${cp.instructor_id !== null ? html`<div class="schedule-warning">Si modificas el horario, se retirará la asignación del instructor y deberá validarse nuevamente.</div>` : ''}
            </form>`
        : html`<span class="no-instructor">El curso no tiene fechas disponibles.</span>`}</td>
    <td class="instructor-cell">
        <details class="pisapp-opciones-instructor" style="margin:8px 0">
            <summary style="cursor:pointer;font-weight:700;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;">Administración avanzada: instructores y habilitaciones</summary>
            <div class="registered-instructors">
                <div class="registered-title">Instructores registrados para este curso</div>
                ${lista.length
                    ? lista.map((o) => {
                        const estaDisponible = o.disponible && cp.horario_completo;
                        const estado = o.evaluacion?.estado;
                        return html`<div class="registered-item"><span class="registered-name">${o.nombre}</span>
                            ${estaDisponible
                                ? html`<span class="registered-label available">Disponible</span>`
                                : html`<span class="registered-label" title="${ESTADOS_INSTRUCTOR[estado] ?? estado ?? ''}">${o.conflicto ? 'Con otro curso en esas fechas' : ESTADOS_INSTRUCTOR[estado] ?? 'Registrado'}</span>`}</div>
                        ${puedeHabilitar && !estaDisponible && estado === 'SIN_HABILITACION_VIGENTE'
                            ? html`<form data-habilitar="${cp.id}" style="margin: 8px 0 14px; padding: 12px; border: 1px solid #e5e7eb; border-radius: 8px; background: #ffffff;">
                                ${formErrors()}
                                <input type="hidden" name="instructor_id" value="${o.id}">
                                <label style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 10px; font-size: 12px; line-height: 1.5; color: #374151; cursor: pointer;">
                                    <input type="checkbox" name="confirmacion" value="1" required style="margin-top: 3px; flex-shrink: 0;">
                                    <span>Confirmo que tengo facultades institucionales para registrar la habilitación interna de <strong>${o.nombre}</strong> para este curso y su periodo programado.</span>
                                </label>
                                <button type="submit" class="btn btn-primary" style="width: 100%;" data-confirm="¿Confirmas que cuentas con la aprobación institucional necesaria para registrar esta habilitación interna?">Registrar habilitación interna</button>
                            </form>`
                            : ''}`;
                    })
                    : html`<span class="no-instructor">No hay instructores activos vinculados a este curso.</span>`}
                <div class="registered-description">Los instructores registrados pueden aparecer en esta lista aunque todavía no estén disponibles para asignación. Una habilitación interna confirmada será verificada nuevamente por PISApp antes de permitir la asignación.</div>
            </div>
        </details>
        ${cp.instructor_nombre ? html`<div class="assigned">Asignado: ${cp.instructor_nombre}</div>` : ''}
        ${!cp.horario_completo
            ? html`<span class="waiting-schedule">Primero registra un horario que cumpla la duración del curso.</span>`
            : html`${disp.length
                    ? html`<details class="pisapp-opciones-instructor" style="margin:8px 0">
                        <summary style="cursor:pointer;font-weight:700;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;">${cp.instructor_id ? 'Cambiar instructor' : 'Elegir instructor manualmente'}</summary>
                        <form class="instructor-form" data-instructor-form="${cp.id}">
                            ${formErrors()}
                            <select name="instructor_id" required>
                                <option value="">Selecciona instructor</option>
                                ${disp.map((o) => html`<option value="${o.id}"${Number(cp.instructor_id) === Number(o.id) ? ' selected' : ''}>${o.nombre}</option>`)}
                            </select>
                            <button type="submit" class="btn btn-primary">${cp.instructor_id ? 'Cambiar' : 'Asignar'}</button>
                        </form></details>`
                    : !cp.instructor_id ? html`<span class="no-instructor">Sin instructor autorizado y disponible para este horario.</span>` : ''}
                ${cp.instructor_id === null && cp.estado === 'programado' && g.estado === 'programado'
                    ? html`<button type="button" class="btn btn-success" style="width: 100%; margin-top: 12px;" data-automatico="${cp.id}" data-confirm="¿Deseas buscar y asignar automáticamente un instructor autorizado para este curso?">Buscar y asignar automáticamente</button>`
                    : ''}`}
    </td>
</tr>`;
    });

    const modulo = html`
<div class="instructores-modulo">
    <div class="page-header">
        <div><h2>Asignación de instructores</h2><p>Revisa los horarios de los cursos del grupo, identifica los instructores registrados y realiza las asignaciones correspondientes.</p></div>
        <button type="button" class="btn btn-secondary" data-scroll="detalle-grupo">Ver detalle del grupo</button>
    </div>
    ${g.estado === 'programado' && pendientesHorario
        ? html`<div class="card" style="border: 1px solid #cbd5e1;">
            <h3 style="margin-top: 0;">Generación automática de horarios</h3>
            <p>PISApp distribuirá las horas dentro de la jornada provisional de ${JORNADA.inicio} a ${JORNADA.fin}, sin empalmes entre cursos del grupo. Los horarios ya guardados y los ajustes manuales se conservarán. Si algún curso no tiene una propuesta válida, no se guardará ninguno.</p>
            <div data-form-errors></div>
            <button type="button" class="btn btn-primary" data-horarios-automaticos data-confirm="¿Generar y guardar automáticamente los horarios pendientes del grupo? No se reemplazarán horarios ya registrados.">Generar y guardar horarios pendientes</button>
        </div>`
        : ''}
    <div class="card">
        <div class="info-grid">
            <div class="info-item"><span class="info-label">Grupo</span><span class="info-value">${g.codigo}</span></div>
            <div class="info-item"><span class="info-label">Perfil</span><span class="info-value">${g.perfil_nombre ?? 'Sin perfil'}</span></div>
            <div class="info-item"><span class="info-label">Plan</span><span class="info-value">${g.plan_nombre ?? 'Sin plan'}</span></div>
            <div class="info-item"><span class="info-label">Participantes</span><span class="info-value">${participantes.length}</span></div>
        </div>
        <div class="progress-grid">
            <div class="progress-wrap"><div class="progress-text">${conHorario} de ${total} cursos con horario registrado</div>
                <div class="progress"><div class="progress-bar" style="width: ${pctHorarios}%;"></div></div></div>
            <div class="progress-wrap"><div class="progress-text">${conInstructor} de ${total} cursos con instructor</div>
                <div class="progress"><div class="progress-bar success" style="width: ${pctInstructores}%;"></div></div></div>
        </div>
    </div>
    <div class="help-box"><strong>Planificación del grupo actual.</strong>
        <p>PISApp calcula propuestas para los cursos de este grupo utilizando las duraciones configuradas según su modalidad.</p>
        <p>Jornada provisional: <strong>${JORNADA.inicio} a ${JORNADA.fin}</strong>.</p>
        <p>Los horarios propuestos no son definitivos. Los descansos aún no están definidos y podrían reducir el tiempo efectivo de capacitación. Revisa las horas antes de guardarlas.</p>
        <p>Un instructor no puede impartir dos cursos programados diferentes en una misma fecha, aunque sus horarios no se empalmen. La asignación debe cumplir las verificaciones de elegibilidad correspondientes.</p>
    </div>
    ${!total ? '' : completa
        ? html`<div class="success-box">Todos los cursos tienen sesiones registradas e instructor asignado. Esta condición no sustituye la revisión ni la aprobación institucional.</div>`
        : conHorario < total
            ? html`<div class="warning-box">Existen cursos pendientes de horario. Las propuestas deben revisarse antes de registrar las sesiones.</div>`
            : html`<div class="warning-box">Las sesiones están registradas, pero todavía existen cursos sin instructor asignado.</div>`}
    <div class="card">
        <div class="table-wrap"><table>
            <thead><tr><th>Orden</th><th>Curso</th><th>Fechas</th><th>Horario</th><th>Instructor</th></tr></thead>
            <tbody>${filas.length ? filas : html`<tr><td colspan="5">No hay cursos programados para este grupo.</td></tr>`}</tbody>
        </table></div>
        <div class="actions">
            <a href="#/grupos" class="btn btn-secondary">Volver a grupos</a>
            ${completa
                ? html`<a href="#/grupos/${g.id}?finalizado=1" class="btn btn-success">Continuar</a>`
                : html`<button type="button" class="btn btn-secondary" disabled>Continuar</button>`}
        </div>
    </div>
</div>`;

    return html`
<section id="gestion-instructores" style="scroll-margin-top: 24px; margin-top: 32px;">
    ${resumen}
    <div id="pisapp-instructores-avanzado"${abierto ? '' : ' hidden'}>${propuesta}${modulo}</div>
</section>`;
}

// ---------------------------------------------------------------------
// Página
// ---------------------------------------------------------------------
export function paginaGrupo(modoCursos) {
    let datos = null;

    return {
        name: modoCursos ? 'cursos.operacion.grupo' : 'grupos.show',
        title: modoCursos ? 'Cursos del grupo' : 'Grupo',
        pageTitle: modoCursos ? 'Cursos y resultados' : 'Detalle del grupo',
        role: 'admin',
        css: cssShow + cssInstructores,

        async render({ params, query }) {
            datos = await cargar(params.id, modoCursos);
            const d = datos;
            const g = d.grupo;
            document.title = `PISApp - ${modoCursos ? 'Cursos del grupo ' : 'Grupo '}${g.codigo}`;

            if (modoCursos) {
                return html`
<div class="grupo-detalle" id="detalle-grupo">
    <div class="page-header">
        <div><h2>Cursos y resultados</h2>
            <p>Grupo: <strong>${g.codigo}</strong>. Los resultados se registran para esta edición y sus participantes, no para el catálogo general.</p></div>
        <div class="page-header-actions">
            <a class="btn btn-secondary" href="#/cursos/operacion">Cursos programados</a>
            <a class="btn btn-secondary" href="#/grupos/${g.id}">Regresar al grupo</a>
        </div>
    </div>
    ${tablaCursosProgramados(d)}
    ${calificaciones(d)}
</div>`;
            }

            const calendarioPendiente = d.cursos.some((c) => !c.fecha_inicio || !c.fecha_fin);
            const completa = d.cursos.length > 0 && d.cursos.every((c) => c.horario_completo && c.instructor_id !== null);
            const abierto = query.seccion === 'instructores';
            return html`
<div class="grupo-detalle" id="detalle-grupo">
    <div class="page-header">
        <div><h2>${g.codigo}</h2><p>Consulta la programación, controla el cupo, administra participantes, instructores y resultados.</p></div>
        <div class="page-header-actions">
            ${g.estado === 'programado' && d.cursos.length
                ? html`<button type="button" class="btn btn-primary btn-calendar" data-calendario
                    data-confirm="¿Deseas regenerar el calendario de este grupo? Se recalcularán únicamente las fechas de los cursos programados.">${calendarioPendiente ? 'Generar calendario' : 'Regenerar calendario'}</button>`
                : ''}
            <button type="button" class="btn btn-primary" data-scroll="gestion-instructores" data-abrir-instructores>Horarios y asignación de instructores</button>
            <a href="#/grupos" class="btn btn-secondary">Volver a grupos</a>
        </div>
    </div>
    ${query.finalizado && completa
        ? html`<div class="success-box" role="status" style="padding:22px; border:2px solid #16a34a; margin-bottom:22px;">
            <strong style="display:block; font-size:20px; margin-bottom:8px;">Grupo creado y programado exitosamente</strong>
            <div>${g.codigo} — ${String(g.modalidad_nombre ?? 'SIN MODALIDAD').toUpperCase()}. Todos los cursos cuentan con horario e instructor asignado.</div>
            <div style="margin-top:14px;"><a class="btn btn-primary" href="#/grupos">Ir a grupos</a> <a class="btn btn-secondary" href="#/grupos/${g.id}">Ver detalle</a></div>
        </div>`
        : ''}
    ${informacionGeneral(g)}
    ${controlCupo(d)}
    ${revisionOperativa(d)}
    ${agregarParticipantes(d)}
    ${tablaParticipantes(d)}
    ${resumenCursos(d)}
</div>
${gestionInstructores(d, abierto)}`;
        },

        mount(root, { params, query }) {
            const id = Number(params.id);
            const volver = (mensaje, seccion = null) => {
                flash('success', mensaje);
                navigate(modoCursos ? `/grupos/${id}/cursos` : `/grupos/${id}`, seccion ? { seccion } : {});
            };
            const desplazar = (destino) => root.querySelector(`#${destino}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });

            // Enlaces internos (el hash lo usa el enrutador, así que se desplaza con JS)
            root.querySelectorAll('[data-scroll]').forEach((b) => b.addEventListener('click', (e) => {
                e.preventDefault();
                if (b.hasAttribute('data-abrir-instructores')) abrirAvanzado(true);
                desplazar(b.dataset.scroll);
            }));

            const toggle = root.querySelector('#pisapp-toggle-instructores');
            const panel = root.querySelector('#pisapp-instructores-avanzado');
            function abrirAvanzado(mostrar) {
                if (!toggle || !panel) return;
                panel.hidden = !mostrar;
                toggle.setAttribute('aria-expanded', mostrar ? 'true' : 'false');
                toggle.textContent = mostrar ? 'Ocultar opciones avanzadas' : 'Cambiar instructor / revisar horarios';
            }
            toggle?.addEventListener('click', () => abrirAvanzado(panel.hidden));
            if (query.seccion === 'instructores') {
                requestAnimationFrame(() => desplazar('gestion-instructores'));
            }

            bindAction(root, '[data-calendario]', async () => {
                await rpc('generar_calendario_grupo', { p_grupo_id: id });
                volver('El calendario del grupo fue generado correctamente.');
            });

            montarCandidatos(root, id, volver);

            root.querySelectorAll('[data-retirar]').forEach((form) => bindForm(form, async (d) => {
                await rpc('retirar_participante', { p_participante_id: Number(form.dataset.retirar), p_motivo: d.motivo_retiro ?? '' });
                volver('Participante retirado correctamente. Sus inscripciones pendientes fueron canceladas y el historial se conserva.');
            }));

            root.querySelectorAll('[data-calificaciones]').forEach((form) => bindForm(form, async (d) => {
                const r = await rpc('registrar_resultados', {
                    p_cp_id: Number(form.dataset.calificaciones),
                    p_calificaciones: d.calificaciones ?? {},
                });
                volver(`Calificaciones guardadas correctamente. ${r.registradas} resultado(s) registrado(s): ${r.acreditadas} acreditado(s) y ${r.no_acreditadas} no acreditado(s).`);
            }));

            // Horario manual de cada curso
            root.querySelectorAll('[data-horario]').forEach((form) => {
                const total = form.querySelector('[data-total]');
                const cp = datos?.cursos.find((c) => c.id === Number(form.dataset.horario));
                const actualizarTotal = () => {
                    const sesiones = [...form.querySelectorAll('.schedule-day')].map((dia) => ({
                        hora_inicio: dia.querySelector('[name$="[hora_inicio]"]').value,
                        hora_fin: dia.querySelector('[name$="[hora_fin]"]').value,
                    }));
                    const min = minutosSesiones(sesiones);
                    if (total) {
                        total.textContent = cp?.duracion
                            ? `Capturado: ${aHora(min)} h de ${aHora(cp.duracion)} h requeridas.`
                            : `Capturado: ${aHora(min)} h.`;
                        total.style.color = cp?.duracion && min !== cp.duracion ? '#92400e' : '#166534';
                    }
                };
                form.addEventListener('input', actualizarTotal);
                actualizarTotal();
                bindForm(form, async (d) => {
                    const sesiones = Object.values(d.sesiones ?? {}).map((s) => ({
                        fecha: s.fecha, hora_inicio: s.hora_inicio, hora_fin: s.hora_fin,
                    }));
                    const r = await rpc('guardar_horario', { p_cp_id: Number(form.dataset.horario), p_sesiones: sesiones });
                    let mensaje = `Horario guardado correctamente. Duración: ${r.duracion}. `;
                    mensaje += r.asignado
                        ? `Instructor asignado automáticamente: ${r.instructor_nombre}.`
                        : `El horario quedó registrado, pero todavía no se asignó un instructor. Motivo: ${MOTIVOS_ASIGNACION[r.estado] ?? r.estado}`;
                    volver(mensaje, 'instructores');
                });
            });

            // Generar y guardar horarios pendientes (una sola transacción)
            bindAction(root, '[data-horarios-automaticos]', async (boton) => {
                const caja = boton.parentElement.querySelector('[data-form-errors]');
                const pendientes = datos.cursos.filter((c) => !c.sesiones.length);
                const propuestas = proponerHorarios(datos.cursos, new Map(datos.cursos.map((c) => [c.id, c.duracion ?? 0])));
                const horarios = {};
                const problemas = [];
                for (const cp of pendientes) {
                    const p = propuestas.get(cp.id);
                    if (!p || p.problemas.length) {
                        problemas.push(`${cp.curso_nombre}: ${(p?.problemas ?? ['Sin propuesta.']).join(' ')}`);
                        continue;
                    }
                    horarios[cp.id] = p.sesiones_propuestas.map(({ fecha: f, hora_inicio, hora_fin }) => ({ fecha: f, hora_inicio, hora_fin }));
                }
                if (problemas.length) {
                    caja.innerHTML = '';
                    const box = document.createElement('div');
                    box.className = 'pisapp-form-errors';
                    box.setAttribute('role', 'alert');
                    const titulo = document.createElement('strong');
                    titulo.textContent = 'No se guardó ningún horario porque hay cursos sin una propuesta válida:';
                    const ul = document.createElement('ul');
                    problemas.forEach((t) => {
                        const li = document.createElement('li');
                        li.textContent = t;
                        ul.append(li);
                    });
                    box.append(titulo, ul);
                    caja.append(box);
                    return;
                }
                const r = await rpc('guardar_horarios_grupo', { p_grupo_id: id, p_horarios: horarios });
                volver(`${r.guardados} curso(s) programados automáticamente; ${r.asignados} instructor(es) asignados. Revisa los cursos restantes si falta algún instructor.`, 'instructores');
            });

            // Confirmar instructor propuesto
            bindAction(root, '[data-asignar]', async (boton) => {
                await rpc('asignar_instructor', { p_cp_id: Number(boton.dataset.asignar), p_instructor_id: Number(boton.dataset.instructor) });
                volver('Instructor asignado correctamente.', 'instructores');
            });

            root.querySelectorAll('[data-instructor-form]').forEach((form) => bindForm(form, async (d) => {
                if (!d.instructor_id) throw new Error('Selecciona un instructor válido.');
                await rpc('asignar_instructor', { p_cp_id: Number(form.dataset.instructorForm), p_instructor_id: Number(d.instructor_id) });
                volver('Instructor asignado correctamente.', 'instructores');
            }));

            bindAction(root, '[data-automatico]', async (boton) => {
                const r = await rpc('asignar_instructor_automatico', { p_cp_id: Number(boton.dataset.automatico) });
                if (!r?.asignado) {
                    throw new Error(MOTIVOS_ASIGNACION[r?.estado] ?? 'No fue posible realizar la asignación.');
                }
                volver(`Instructor asignado automáticamente: ${r.instructor_nombre}.`, 'instructores');
            });

            root.querySelectorAll('[data-habilitar]').forEach((form) => bindForm(form, async (d) => {
                if (d.confirmacion !== '1') throw new Error('Debes confirmar que cuentas con facultades institucionales.');
                const mensaje = await rpc('aprobar_habilitacion_instructor', {
                    p_cp_id: Number(form.dataset.habilitar),
                    p_instructor_id: Number(d.instructor_id),
                });
                volver(mensaje, 'instructores');
            }));

            // Abre los <details> que contengan errores al enviar
            root.addEventListener('invalid', (e) => e.target.closest('details')?.setAttribute('open', ''), true);
        },
    };
}

// Lista de candidatos: búsqueda, filtros, preselección y envío
function montarCandidatos(root, grupoId, volver) {
    const form = root.querySelector('#form-participantes');
    if (!form) return;
    const lugares = Number(form.dataset.lugares);
    const modalidad = form.dataset.modalidad;
    const buscador = form.querySelector('#buscar-candidato');
    const filtroPerfil = form.querySelector('#filtro-perfil-candidatos');
    const filtroVigencia = form.querySelector('#filtro-vigencia-candidatos');
    const soloMarcados = form.querySelector('#solo-candidatos-marcados');
    const contador = form.querySelector('#contador-seleccionados');
    const aviso = form.querySelector('#aviso-preseleccion');
    const sinResultados = form.querySelector('#sin-candidatos-filtro');
    const tarjetas = [...form.querySelectorAll('.candidate-item')];
    const checks = [...form.querySelectorAll('.candidate-checkbox')];
    const marcados = () => checks.filter((c) => c.checked).length;

    function actualizarContador() {
        const n = marcados();
        contador.textContent = `${n} ${n === 1 ? 'seleccionado' : 'seleccionados'} de ${lugares} disponibles`;
    }

    function filtrar() {
        const texto = normalizar(buscador.value.trim());
        const perfil = filtroPerfil.value;
        const vigencia = filtroVigencia.value;
        let visibles = 0;
        for (const t of tarjetas) {
            const mismoPerfil = t.dataset.perfilGrupo === 'coincidente';
            const okPerfil = perfil === 'todos' || (perfil === 'coincidentes' && mismoPerfil) || (perfil === 'otros' && !mismoPerfil);
            const okVigencia = vigencia === 'todos' || (t.dataset.estadosVigencia || '').split(',').includes(vigencia);
            const okMarcado = !soloMarcados.checked || t.querySelector('.candidate-checkbox').checked;
            const mostrar = (t.dataset.search || '').includes(texto) && okPerfil && okVigencia && okMarcado;
            t.style.display = mostrar ? '' : 'none';
            if (mostrar) visibles++;
        }
        sinResultados.style.display = visibles === 0 ? 'block' : 'none';
    }

    const prelacion = (t) => {
        const estados = (t.dataset.estadosVigencia || '').split(',');
        if (modalidad === 'REC') return estados.includes('proximo') ? 0 : 1;
        if (modalidad === 'INI') return estados.includes('vencido') ? 0 : 1;
        return 2;
    };

    function preseleccionar() {
        checks.forEach((c) => { c.checked = false; });
        const elegibles = modalidad === 'INI' || modalidad === 'REC'
            ? tarjetas.filter((t) => t.dataset.perfilGrupo === 'coincidente' && !t.querySelector('.candidate-checkbox').disabled)
            : [];
        elegibles.sort((a, b) => prelacion(a) - prelacion(b));
        const cantidad = Math.min(lugares, elegibles.length);
        elegibles.slice(0, cantidad).forEach((t) => { t.querySelector('.candidate-checkbox').checked = true; });
        actualizarContador();
        filtrar();
        aviso.textContent = cantidad
            ? `Se marcaron ${cantidad} personas compatibles con el perfil y el plan. Es una propuesta provisional; puedes quitar o cambiar marcas. Nadie ha sido inscrito.`
            : 'No hay candidatos comprobados automáticamente para esta modalidad. No se seleccionó a nadie.';
    }

    checks.forEach((c) => c.addEventListener('change', () => {
        if (marcados() > lugares) {
            c.checked = false;
            window.alert(`Solo hay ${lugares} lugar(es) disponible(s) en el grupo.`);
        }
        actualizarContador();
        if (soloMarcados.checked) filtrar();
    }));
    buscador.addEventListener('input', filtrar);
    filtroPerfil.addEventListener('change', filtrar);
    filtroVigencia.addEventListener('change', filtrar);
    soloMarcados.addEventListener('change', filtrar);
    form.querySelector('#auto-seleccionar-candidatos').addEventListener('click', preseleccionar);
    form.querySelector('#limpiar-candidatos').addEventListener('click', () => {
        checks.forEach((c) => { c.checked = false; });
        actualizarContador();
        filtrar();
        aviso.textContent = 'Marcas retiradas. No se ha guardado ninguna inscripción.';
    });

    bindForm(form, async (d) => {
        const personas = (d.personas ?? []).map(Number);
        if (!personas.length) throw new Error('No hay participantes seleccionados.');
        if (!window.confirm(`¿Confirmar la inscripción de ${personas.length} persona(s) al grupo actual? El servidor validará nuevamente los requisitos.`)) return;
        const cantidad = await rpc('agregar_participantes', { p_grupo_id: grupoId, p_personas: personas });
        volver(cantidad === 1
            ? 'Participante agregado e inscrito correctamente. La modalidad fue calculada individualmente para cada curso.'
            : `${cantidad} participantes agregados e inscritos correctamente. La modalidad fue calculada individualmente para cada curso.`);
    });

    if (modalidad === 'INI' || modalidad === 'REC') {
        preseleccionar();
    } else {
        actualizarContador();
        filtrar();
        aviso.textContent = 'Esta modalidad no tiene validación automática del plan. Selecciona las personas manualmente y revisa sus requisitos.';
    }
}

export default paginaGrupo(false);
