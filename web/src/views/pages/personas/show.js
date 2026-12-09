// PersonaController@show + resources/views/personas/show.blade.php
import { html } from '../../../lib/html.js';
import { from, run, rpc } from '../../../lib/api.js';
import { fecha, nombreCompleto, calificacion } from '../../../lib/format.js';
import css from '../../../styles/personas_show.css?inline';

const CLASE_ESTADO = {
    Vigente: 'estado-vigente',
    'Próximo a vencer': 'estado-proximo',
    Vencido: 'estado-vencido',
    'No acreditado': 'estado-no-acreditado',
};

const dato = (etiqueta, valor) => html`<div><div class="info-label">${etiqueta}</div><div class="info-value">${valor ?? '—'}</div></div>`;

export default {
    name: 'personas.show',
    title: 'Expediente',
    pageTitle: 'Expediente',
    role: 'admin',
    css,

    async render({ params }) {
        const id = params.id;
        const [persona, adscripciones, historial, cursos] = await Promise.all([
            run(
                from('personas')
                    .select('*, tipo:tipos_personal(nombre), clasificacion:clasificaciones_personal(nombre), escolaridad:escolaridades(nombre)')
                    .eq('id', id)
                    .single()
            ),
            run(
                from('adscripciones_personal')
                    .select('*, organizacion:organizaciones(nombre), area:areas(nombre), perfil:perfiles(nombre)')
                    .eq('persona_id', id)
                    .order('fecha_inicio', { ascending: false, nullsFirst: false })
                    .order('id', { ascending: false })
            ),
            rpc('persona_historial', { p_persona_id: Number(id) }),
            rpc('persona_cursos_requeridos', { p_persona_id: Number(id) }),
        ]);

        const actual = adscripciones.filter((a) => a.es_actual).sort((a, b) => b.id - a.id)[0] ?? null;
        const nombre = nombreCompleto(persona);

        return html`
<div class="expediente-header">
    <div>
        <h2>${nombre}</h2>
        <p>Expediente individual de capacitación.</p>
    </div>
    <div class="header-actions">
        <a href="#/personas/${persona.id}/editar" class="btn-primary">Editar persona</a>
        <a href="#/personas" class="btn btn-secondary">Volver a Personal</a>
    </div>
</div>

<div class="expediente-card">
    <div class="expediente-card-header"><h3>Datos generales</h3></div>
    <div class="expediente-card-body"><div class="info-grid">
        ${dato('Tipo de personal', persona.tipo?.nombre)}
        ${dato('Clasificación', persona.clasificacion?.nombre)}
        ${dato('Escolaridad', persona.escolaridad?.nombre)}
        ${dato('CURP', persona.curp)}
        ${dato('Número de empleado', persona.numero_empleado)}
        ${dato('Matrícula GN', persona.matricula_gn)}
        ${dato('Estado', persona.activo
            ? html`<span class="badge estado-activo">Activo</span>`
            : html`<span class="badge estado-inactivo">Inactivo</span>`)}
    </div></div>
</div>

<div class="expediente-card">
    <div class="expediente-card-header"><h3>Adscripción actual</h3></div>
    <div class="expediente-card-body"><div class="info-grid">
        ${dato('Organización', actual?.organizacion?.nombre)}
        ${dato('Área', actual?.area?.nombre)}
        ${dato('Perfil', actual?.perfil?.nombre)}
        ${dato('Puesto', actual?.puesto)}
        ${dato('Fecha de inicio', fecha(actual?.fecha_inicio))}
    </div></div>
</div>

<div class="expediente-card">
    <div class="expediente-card-header"><h3>Historial de adscripciones</h3></div>
    ${adscripciones.length
        ? html`<div class="table-responsive"><table class="data-table">
        <thead><tr><th>Organización</th><th>Área</th><th>Perfil</th><th>Puesto</th><th>Inicio</th><th>Fin</th><th>Estado</th></tr></thead>
        <tbody>${adscripciones.map((a) => html`<tr>
            <td>${a.organizacion?.nombre ?? '—'}</td>
            <td>${a.area?.nombre ?? '—'}</td>
            <td>${a.perfil?.nombre ?? '—'}</td>
            <td>${a.puesto ?? '—'}</td>
            <td>${fecha(a.fecha_inicio)}</td>
            <td>${fecha(a.fecha_fin)}</td>
            <td>${a.es_actual
                ? html`<span class="badge estado-activo">Actual</span>`
                : html`<span class="badge estado-historico">Histórica</span>`}</td>
        </tr>`)}</tbody>
    </table></div>`
        : html`<div class="empty-state">No existen adscripciones registradas.</div>`}
</div>

<div class="expediente-card" id="historial-capacitacion">
    <div class="expediente-card-header"><h3>Historial de capacitación registrado</h3></div>
    ${historial.length
        ? html`<div class="table-responsive"><table class="data-table">
        <thead><tr><th>Curso</th><th>Modalidad</th><th>Fecha</th><th>Vencimiento registrado</th><th>Folio histórico</th>
            <th>Estado / revisión</th><th>Origen y trazabilidad</th><th>Grupo</th></tr></thead>
        <tbody>${historial.map((r) => html`<tr>
            <td>${r.curso}</td>
            <td><span class="badge modalidad">${r.modalidad}</span></td>
            <td>${fecha(r.fecha)}</td>
            <td>${fecha(r.vencimiento)}</td>
            <td>${r.folio
                ? html`<strong>${r.folio}</strong><div class="info-label">Referencia; PDF no vinculado</div>`
                : html`<span class="info-label">Sin folio registrado</span>`}</td>
            <td>${r.resultado}${r.alerta ? html`<div style="margin-top:8px; color:#92400e; font-weight:600;">Por revisar: ${r.alerta}</div>` : ''}</td>
            <td>${r.origen}${r.origen_detalle ? html`<div class="info-label" style="margin-top:5px;">${r.origen_detalle}</div>` : ''}</td>
            <td>${r.grupo ?? '—'}</td>
        </tr>`)}</tbody>
    </table></div>`
        : html`<div class="empty-state">No hay registros de capacitación disponibles en PISApp para esta persona.</div>`}
    <div class="expediente-card-body" style="padding-top:0; color:var(--muted); font-size:13px;">
        Una inscripción sin resultado registrado no acredita por sí sola la conclusión del curso.
        Los registros importados no equivalen a constancias documentales verificadas.
    </div>
</div>

<div class="expediente-card" id="documentos-capacitacion">
    <div class="expediente-card-header"><h3>Constancias de esta persona</h3></div>
    <div class="expediente-card-body">
        <p style="color:#6b7280; line-height:1.55;">
            Aquí se consultarán <strong>todas las constancias disponibles</strong> de ${nombre} cuando la empresa habilite
            la conexión con su repositorio documental autorizado. La consulta corresponderá exclusivamente a este expediente.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:18px;margin-bottom:18px;">
            <div style="padding:12px 16px;border:1px solid #e5e7eb;border-radius:10px;min-width:190px;">
                <div style="font-size:12px;color:#64748b;">Capacitaciones en PISApp</div>
                <strong style="font-size:23px;color:#17233c;">${historial.length}</strong>
            </div>
            <div style="padding:12px 16px;border:1px solid #e5e7eb;border-radius:10px;min-width:190px;">
                <div style="font-size:12px;color:#64748b;">Conexión documental</div>
                <strong style="color:#92400e;font-size:14px;">Pendiente de la empresa</strong>
            </div>
        </div>
        <div style="padding:18px;border:1px solid #e5e7eb;background:#f8fafc;border-radius:10px;line-height:1.55;">
            <strong>Consulta de constancias pendiente de conexión institucional.</strong>
            <p style="margin-top:7px;color:#6b7280;">
                El apartado ya está preparado. No necesitas escribir enlaces ni subir documentos a PISApp.
                La empresa habilitará el acceso autorizado. Que aún no se muestren PDFs aquí <strong>no significa que no existan</strong>.
            </p>
        </div>
        <p style="color:#6b7280;font-size:12px;margin-top:14px;">
            Los cursos que aparecen en el historial son registros de capacitación; no equivalen por sí solos a constancias PDF
            verificadas. EC1099 / EC1102: integración documental pendiente.
        </p>
    </div>
</div>

<div class="expediente-card">
    <div class="expediente-card-header"><h3>Capacitación requerida</h3></div>
    ${cursos.length
        ? html`<div class="table-responsive"><table class="capacitacion-table">
        <thead><tr><th>Curso</th><th>Estado</th><th>Modalidad</th><th>Calificación</th><th>Acreditación</th><th>Vencimiento</th><th>Escolaridad</th></tr></thead>
        <tbody>${cursos.map((c) => html`<tr>
            <td><strong>${c.curso}</strong></td>
            <td><span class="badge ${CLASE_ESTADO[c.estado] ?? 'estado-no-cursado'}">${c.estado}</span></td>
            <td><span class="badge modalidad">${c.modalidad_sugerida}</span></td>
            <td>${c.calificacion === null || c.calificacion === undefined ? '—' : calificacion(c.calificacion)}</td>
            <td>${fecha(c.fecha_acreditacion)}</td>
            <td>${fecha(c.fecha_vencimiento)}</td>
            <td>${c.elegible_escolaridad
                ? html`<span class="escolaridad-cumple">Cumple</span>`
                : html`<span class="escolaridad-no-cumple">No cumple</span>`}</td>
        </tr>`)}</tbody>
    </table></div>`
        : html`<div class="empty-state">No se encontraron cursos requeridos para el perfil actual de esta persona.</div>`}
</div>`;
    },
};
