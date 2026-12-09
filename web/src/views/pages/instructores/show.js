// InstructorController@show + resources/views/instructores/show.blade.php
// En la versión web se agregan aquí el registro de certificaciones AVSEC (con su constancia)
// y de autorizaciones aeroportuarias, que en Laravel se cargaban directamente en la base de datos.
import { html } from '../../../lib/html.js';
import { from, run, toApiError } from '../../../lib/api.js';
import { supabase } from '../../../lib/supabase.js';
import { config } from '../../../config.js';
import { bindForm, bindAction, Errors, str } from '../../../lib/forms.js';
import { flash } from '../../../lib/flash.js';
import { reload } from '../../../lib/router.js';
import { fecha, nombreCompleto, estadoVigencia, upper } from '../../../lib/format.js';
import css from '../../../styles/instructores_show.css?inline';

const BADGE = {
    Vigente: 'badge-green',
    'Próxima a vencer': 'badge-yellow',
    'Próximo a vencer': 'badge-yellow',
    Vencida: 'badge-red',
    Vencido: 'badge-red',
};
const ORIGEN = { AIFA: 'AIFA', GN_AVSEC: 'Guardia Nacional', PRESTADOR: 'Prestador de servicios' };
const dato = (etiqueta, valor) => html`<div class="data-item"><div class="data-label">${etiqueta}</div><div class="data-value">${valor}</div></div>`;
const documento = (c) =>
    c.archivo_constancia
        ? html`<button type="button" class="btn-document" data-constancia="${c.archivo_constancia}">Ver constancia</button>`
        : null;

let estado = null;

export default {
    name: 'instructores.show',
    title: 'Instructor',
    pageTitle: 'Expediente del instructor',
    role: 'admin',
    css,

    async render({ params }) {
        const [instructor, certificaciones, autorizacionesCurso, aeroportuarias, niveles, actual] = await Promise.all([
            run(
                from('instructores')
                    .select('*, persona:personas(*, tipo:tipos_personal(codigo, nombre), escolaridad:escolaridades(nombre))')
                    .eq('id', params.id)
                    .single()
            ),
            run(from('certificaciones_instructor').select('*').eq('instructor_id', params.id)
                .order('fecha_vencimiento', { ascending: false }).order('id', { ascending: false })),
            run(from('instructor_curso').select('*, curso:cursos(nombre)').eq('instructor_id', params.id).order('id')),
            run(from('autorizaciones_aeroportuarias_instructor').select('*, nivel:niveles_avsec(codigo, nombre)').eq('instructor_id', params.id)
                .order('fecha_vencimiento', { ascending: false, nullsFirst: false }).order('id', { ascending: false })),
            run(from('niveles_avsec').select('id, codigo, nombre').eq('activo', true).order('codigo')),
            run(from('vista_instructores').select('certificacion_id').eq('id', params.id).single()),
        ]);
        let adscripcion = null;
        if (instructor.persona_id) {
            adscripcion = await run(
                from('adscripciones_personal')
                    .select('organizacion:organizaciones(nombre), area:areas(nombre), perfil:perfiles(nombre)')
                    .eq('persona_id', instructor.persona_id).eq('es_actual', true)
                    .order('id', { ascending: false }).limit(1).maybeSingle()
            );
        }
        estado = { instructor };

        const p = instructor.persona;
        const nombre = p ? nombreCompleto(p) : instructor.nombre_externo || 'Instructor sin nombre';
        const origen = p ? ORIGEN[p.tipo?.codigo] ?? 'Otro' : 'Externo';
        const cert = certificaciones.find((c) => c.id === actual.certificacion_id) ?? null;
        const estadoCert = cert ? estadoVigencia(cert.fecha_vencimiento, cert.activo) : null;

        return html`
<div class="page-heading">
    <div><h2>${nombre}</h2><p>Consulta la información, certificación y cursos autorizados del instructor.</p></div>
    <div class="actions">
        <a href="#/instructores/${instructor.id}/editar" class="btn btn-primary">Editar instructor</a>
        <a href="#/instructores" class="btn btn-secondary">Volver a instructores</a>
    </div>
</div>

<div class="card">
    <div class="card-title">Datos del instructor</div>
    <div class="data-grid">
        ${dato('Nombre', nombre)}
        ${dato('Origen', origen)}
        ${dato('Estado', instructor.activo ? html`<span class="badge badge-green">Activo</span>` : html`<span class="badge badge-red">Inactivo</span>`)}
        ${p
            ? html`${dato('Tipo de personal', p.tipo?.nombre ?? 'Sin dato')}
            ${dato('CURP', p.curp ?? 'No registrado')}
            ${dato('Escolaridad', p.escolaridad?.nombre ?? 'Sin dato')}
            ${dato('Organización', adscripcion?.organizacion?.nombre ?? 'Sin dato')}
            ${dato('Área', adscripcion?.area?.nombre ?? 'No aplica')}
            ${dato('Perfil', adscripcion?.perfil?.nombre ?? 'Sin dato')}`
            : ''}
    </div>
</div>

<div class="card">
    <div class="card-title">Certificación actual</div>
    ${cert
        ? html`<div class="certification-box">
        <div class="certification-header">
            <div><div class="data-label">Número de certificación</div>
                <div class="certification-number">${cert.numero_certificacion ?? 'Sin número registrado'}</div></div>
            <span class="badge ${BADGE[estadoCert] ?? 'badge-gray'}">${estadoCert}</span>
        </div>
        <div class="data-grid">
            ${dato('Nivel AVSEC', cert.nivel_avsec ?? 'No registrado')}
            ${dato('Fecha de emisión', fecha(cert.fecha_emision, 'No registrada'))}
            ${dato('Inicio de vigencia', fecha(cert.fecha_inicio_vigencia, 'No registrada'))}
            ${dato('Fecha de vencimiento', fecha(cert.fecha_vencimiento, 'No registrada'))}
            ${dato('Constancia', documento(cert) ?? 'Sin archivo registrado')}
        </div>
        ${cert.observaciones ? html`<div class="data-item" style="margin-top: 20px;"><div class="data-label">Observaciones</div><div class="data-value">${cert.observaciones}</div></div>` : ''}
    </div>`
        : html`<div class="empty-state">
        <strong>Sin certificación registrada</strong>
        No existe actualmente una certificación asociada a este instructor.
        <div class="notice">Registra la certificación AVSEC del instructor en el apartado «Registrar certificación».</div>
    </div>`}
</div>

<div class="card">
    <div class="card-title">Historial de certificaciones</div>
    ${certificaciones.length
        ? html`<div class="table-wrapper"><table>
        <thead><tr><th>Certificación</th><th>Nivel AVSEC</th><th>Emisión</th><th>Vencimiento</th><th>Estado</th><th>Documento</th><th></th></tr></thead>
        <tbody>${certificaciones.map((c) => {
            const e = estadoVigencia(c.fecha_vencimiento, c.activo);
            return html`<tr>
                <td>${c.numero_certificacion ?? 'Sin número'}</td>
                <td>${c.nivel_avsec ?? '—'}</td>
                <td>${fecha(c.fecha_emision)}</td>
                <td>${fecha(c.fecha_vencimiento)}</td>
                <td><span class="badge ${BADGE[e] ?? 'badge-gray'}">${e}</span></td>
                <td>${documento(c) ?? 'Sin archivo'}</td>
                <td><button type="button" class="btn btn-secondary" data-cert-estado="${c.id}" data-activo="${c.activo ? 1 : 0}"
                    data-confirm="${c.activo ? '¿Desactivar esta certificación?' : '¿Reactivar esta certificación?'}">${c.activo ? 'Desactivar' : 'Activar'}</button></td>
            </tr>`;
        })}</tbody>
    </table></div>`
        : html`<div class="empty-state">No existen certificaciones históricas registradas.</div>`}

    <details style="margin-top:18px;">
        <summary class="btn btn-secondary" style="display:inline-flex;cursor:pointer;">Registrar certificación</summary>
        <form id="form_certificacion" class="data-grid" style="margin-top:16px;" novalidate>
            <div data-form-errors style="grid-column:1/-1"></div>
            <label class="data-item"><span class="data-label">Número de certificación</span><input name="numero_certificacion" maxlength="100"></label>
            <label class="data-item"><span class="data-label">Nivel AVSEC *</span>
                <select name="nivel_avsec" required><option value="">Selecciona un nivel</option>${niveles.map((n) => html`<option value="${n.codigo}">${n.codigo} — ${n.nombre}</option>`)}</select></label>
            <label class="data-item"><span class="data-label">Fecha de emisión</span><input type="date" name="fecha_emision"></label>
            <label class="data-item"><span class="data-label">Inicio de vigencia *</span><input type="date" name="fecha_inicio_vigencia" required></label>
            <label class="data-item"><span class="data-label">Fecha de vencimiento *</span><input type="date" name="fecha_vencimiento" required></label>
            <label class="data-item"><span class="data-label">Constancia (PDF o imagen, máx. 10 MB)</span><input type="file" name="archivo" accept="application/pdf,image/jpeg,image/png,image/webp"></label>
            <label class="data-item" style="grid-column:1/-1"><span class="data-label">Observaciones</span><textarea name="observaciones" rows="2"></textarea></label>
            <div style="grid-column:1/-1"><button type="submit" class="btn btn-primary">Guardar certificación</button></div>
        </form>
    </details>
</div>

<div class="card">
    <div class="card-title">Cursos autorizados</div>
    ${autorizacionesCurso.length
        ? html`<div class="table-wrapper"><table>
        <thead><tr><th>Curso</th><th>Autorización</th><th>Vencimiento</th><th>Estado</th></tr></thead>
        <tbody>${autorizacionesCurso.map((a) => {
            const e = estadoVigencia(a.fecha_vencimiento, a.activo, true);
            return html`<tr>
                <td>${a.curso?.nombre ?? 'Curso no disponible'}</td>
                <td>${fecha(a.fecha_autorizacion)}</td>
                <td>${fecha(a.fecha_vencimiento)}</td>
                <td><span class="badge ${BADGE[e] ?? 'badge-gray'}">${e}</span></td>
            </tr>`;
        })}</tbody>
    </table></div>`
        : html`<div class="empty-state">Este instructor todavía no tiene cursos autorizados.</div>`}
</div>

<div class="card">
    <div class="card-title">Autorizaciones aeroportuarias</div>
    <p style="color:#64748b;margin-top:0;">Solo las autorizaciones <strong>VERIFICADAS</strong> de tipo AUTORIZACION_AFAC_COMPARTIDA, vigentes durante todo el curso y del mismo aeropuerto que el lugar del grupo, habilitan al instructor.</p>
    ${aeroportuarias.length
        ? html`<div class="table-wrapper"><table>
        <thead><tr><th>Nivel AVSEC</th><th>Aeropuerto</th><th>Documento</th><th>Número</th><th>Inicio</th><th>Vencimiento</th><th>Estado</th><th></th></tr></thead>
        <tbody>${aeroportuarias.map((a) => html`<tr>
            <td>${a.nivel?.codigo ?? '—'}</td>
            <td>${a.aeropuerto}</td>
            <td>${a.tipo_documento}</td>
            <td>${a.numero_documento ?? '—'}</td>
            <td>${fecha(a.fecha_inicio)}</td>
            <td>${fecha(a.fecha_vencimiento)}</td>
            <td><span class="badge ${a.estado === 'VERIFICADA' ? 'badge-green' : a.estado === 'RECHAZADA' ? 'badge-red' : 'badge-yellow'}">${a.estado}</span></td>
            <td>${a.estado !== 'VERIFICADA'
                ? html`<button type="button" class="btn btn-secondary" data-aero-estado="${a.id}" data-estado="VERIFICADA" data-confirm="¿Marcar la autorización como verificada?">Verificar</button>`
                : html`<button type="button" class="btn btn-secondary" data-aero-estado="${a.id}" data-estado="PENDIENTE" data-confirm="¿Regresar la autorización a pendiente?">Marcar pendiente</button>`}</td>
        </tr>`)}</tbody>
    </table></div>`
        : html`<div class="empty-state">Este instructor no tiene autorizaciones aeroportuarias registradas.</div>`}

    <details style="margin-top:18px;">
        <summary class="btn btn-secondary" style="display:inline-flex;cursor:pointer;">Registrar autorización aeroportuaria</summary>
        <form id="form_aeroportuaria" class="data-grid" style="margin-top:16px;" novalidate>
            <div data-form-errors style="grid-column:1/-1"></div>
            <label class="data-item"><span class="data-label">Nivel AVSEC *</span>
                <select name="nivel_avsec_id" required><option value="">Selecciona un nivel</option>${niveles.map((n) => html`<option value="${n.id}">${n.codigo} — ${n.nombre}</option>`)}</select></label>
            <label class="data-item"><span class="data-label">Aeropuerto * (igual al lugar del grupo, p. ej. AIFA)</span><input name="aeropuerto" maxlength="180" value="AIFA" required></label>
            <label class="data-item"><span class="data-label">Tipo de documento *</span>
                <select name="tipo_documento"><option value="AUTORIZACION_AFAC_COMPARTIDA">AUTORIZACION_AFAC_COMPARTIDA</option><option value="OTRO">OTRO</option></select></label>
            <label class="data-item"><span class="data-label">Número de documento</span><input name="numero_documento" maxlength="120"></label>
            <label class="data-item"><span class="data-label">Inicio *</span><input type="date" name="fecha_inicio" required></label>
            <label class="data-item"><span class="data-label">Vencimiento *</span><input type="date" name="fecha_vencimiento" required></label>
            <label class="data-item"><span class="data-label">Estado</span>
                <select name="estado"><option value="PENDIENTE">PENDIENTE</option><option value="VERIFICADA">VERIFICADA</option><option value="RECHAZADA">RECHAZADA</option></select></label>
            <label class="data-item" style="grid-column:1/-1"><span class="data-label">Observaciones</span><textarea name="observaciones" rows="2"></textarea></label>
            <div style="grid-column:1/-1"><button type="submit" class="btn btn-primary">Guardar autorización</button></div>
        </form>
    </details>
</div>`;
    },

    mount(root) {
        const id = estado.instructor.id;

        // CertificacionInstructorController@constancia: enlace temporal al archivo privado
        root.querySelectorAll('[data-constancia]').forEach((boton) => {
            boton.addEventListener('click', async () => {
                const ventana = window.open('', '_blank');
                const { data, error } = await supabase.storage.from(config.bucketArchivos).createSignedUrl(boton.dataset.constancia, 120);
                if (error || !data?.signedUrl) {
                    ventana?.close();
                    window.alert('El archivo de la constancia no fue encontrado.');
                    return;
                }
                if (ventana) ventana.location.href = data.signedUrl;
                else window.location.href = data.signedUrl;
            });
        });

        bindForm(root.querySelector('#form_certificacion'), async (d, { form }) => {
            const e = new Errors();
            if (!d.nivel_avsec) e.add('nivel_avsec', 'Selecciona el nivel AVSEC.');
            if (!d.fecha_inicio_vigencia) e.add('fecha_inicio_vigencia', 'La fecha de inicio de vigencia es obligatoria.');
            if (!d.fecha_vencimiento) e.add('fecha_vencimiento', 'La fecha de vencimiento es obligatoria.');
            else if (d.fecha_inicio_vigencia && d.fecha_vencimiento < d.fecha_inicio_vigencia)
                e.add('fecha_vencimiento', 'La fecha de vencimiento no puede ser anterior al inicio de vigencia.');
            const archivo = form.querySelector('[name="archivo"]').files[0] ?? null;
            if (archivo && archivo.size > 10 * 1024 * 1024) e.add('archivo', 'La constancia no puede superar 10 MB.');
            e.throwIfAny();

            let ruta = null;
            if (archivo) {
                const extension = (archivo.name.split('.').pop() || 'pdf').toLowerCase().replace(/[^a-z0-9]/g, '');
                ruta = `certificaciones/${id}/${crypto.randomUUID()}.${extension}`;
                const { error } = await supabase.storage.from(config.bucketArchivos).upload(ruta, archivo, { contentType: archivo.type });
                if (error) throw toApiError(error);
            }
            await run(from('certificaciones_instructor').insert({
                instructor_id: id,
                numero_certificacion: str(d.numero_certificacion),
                nivel_avsec: d.nivel_avsec,
                fecha_emision: d.fecha_emision || null,
                fecha_inicio_vigencia: d.fecha_inicio_vigencia,
                fecha_vencimiento: d.fecha_vencimiento,
                archivo_constancia: ruta,
                nombre_archivo_original: archivo?.name ?? null,
                mime_type: archivo?.type || null,
                observaciones: str(d.observaciones),
                activo: true,
            }));
            flash('success', 'La certificación fue registrada correctamente.');
            reload();
        });

        bindForm(root.querySelector('#form_aeroportuaria'), async (d) => {
            const e = new Errors();
            if (!d.nivel_avsec_id) e.add('nivel_avsec_id', 'Selecciona el nivel AVSEC.');
            if (!str(d.aeropuerto)) e.add('aeropuerto', 'Indica el aeropuerto.');
            if (!d.fecha_inicio) e.add('fecha_inicio', 'La fecha de inicio es obligatoria.');
            if (!d.fecha_vencimiento) e.add('fecha_vencimiento', 'La fecha de vencimiento es obligatoria.');
            else if (d.fecha_inicio && d.fecha_vencimiento < d.fecha_inicio)
                e.add('fecha_vencimiento', 'La fecha de vencimiento no puede ser anterior a la fecha de inicio.');
            e.throwIfAny();
            await run(from('autorizaciones_aeroportuarias_instructor').insert({
                instructor_id: id,
                nivel_avsec_id: Number(d.nivel_avsec_id),
                aeropuerto: upper(str(d.aeropuerto)),
                tipo_documento: d.tipo_documento,
                numero_documento: str(d.numero_documento),
                estado: d.estado,
                fecha_inicio: d.fecha_inicio,
                fecha_vencimiento: d.fecha_vencimiento,
                observaciones: str(d.observaciones),
            }));
            flash('success', 'La autorización aeroportuaria fue registrada correctamente.');
            reload();
        });

        bindAction(root, '[data-cert-estado]', async (boton) => {
            await run(from('certificaciones_instructor').update({ activo: boton.dataset.activo !== '1' }).eq('id', Number(boton.dataset.certEstado)));
            flash('success', 'La certificación fue actualizada correctamente.');
            reload();
        });

        bindAction(root, '[data-aero-estado]', async (boton) => {
            await run(from('autorizaciones_aeroportuarias_instructor').update({ estado: boton.dataset.estado }).eq('id', Number(boton.dataset.aeroEstado)));
            flash('success', 'La autorización aeroportuaria fue actualizada correctamente.');
            reload();
        });
    },
};
