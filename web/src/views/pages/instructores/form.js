// instructores/create.blade.php + instructores/edit.blade.php (formulario compartido)
import { html, raw, sel, chk } from '../../../lib/html.js';
import { from, run, rpc, fetchAll } from '../../../lib/api.js';
import { bindForm, bool } from '../../../lib/forms.js';
import { nombreCompleto } from '../../../lib/format.js';

export async function catalogos() {
    const [personas, cursos] = await Promise.all([
        fetchAll(() =>
            from('vista_personas')
                .select('id, nombres, apellido_paterno, apellido_materno, tipo_nombre, organizacion_nombre')
                .eq('activo', true)
                .order('apellido_paterno')
                .order('apellido_materno', { nullsFirst: true })
                .order('nombres')
                .order('id')
        ),
        run(from('cursos').select('id, nombre').eq('activo', true).order('nombre')),
    ]);
    return { personas, cursos };
}

const opcionesCursos = (cursos, actual) =>
    html`<option value="">Selecciona un curso</option>${cursos.map((c) => html`<option value="${c.id}"${sel(String(actual ?? '') === String(c.id))}>${c.nombre}</option>`)}`;

function filaAutorizacion(cat, modo, indice, a = {}) {
    const n = `autorizaciones[${indice}]`;
    const editar = modo === 'editar';
    return html`<div class="authorization-row">
    <div class="field"><label>${editar ? 'Curso' : 'Curso autorizado'} <span class="required">*</span></label>
        <select name="${n}[curso_id]" required>${opcionesCursos(cat.cursos, a.curso_id)}</select></div>
    <div class="field"><label>Fecha de autorización${editar ? '' : raw(' <span class="required">*</span>')}</label>
        <input type="date" name="${n}[fecha_autorizacion]" value="${a.fecha_autorizacion ?? ''}" required></div>
    <div class="field"><label>${editar ? 'Vencimiento' : raw('Fecha de vencimiento <span class="required">*</span>')}</label>
        <input type="date" name="${n}[fecha_vencimiento]" value="${a.fecha_vencimiento ?? ''}" required></div>
    ${editar
        ? html`<div class="checkbox-field">
            <input type="hidden" name="${n}[activo]" value="0">
            <input id="autorizacion_activa_${indice}" type="checkbox" name="${n}[activo]" value="1"${chk(a.activo ?? true)}>
            <label for="autorizacion_activa_${indice}">Activa</label>
        </div>`
        : ''}
    <button type="button" class="remove-button">Quitar</button>
</div>`;
}

export function formulario({ modo, cat, instructor = null, autorizaciones = [], cancelar, boton }) {
    const editar = modo === 'editar';
    const personaSel = instructor?.persona_id ?? '';
    const origen = editar && !personaSel ? 'externo' : 'persona';
    // Si la persona actual está inactiva, se agrega para no perder la selección
    const personas = [...cat.personas];
    if (instructor?.persona && !personas.some((p) => p.id === instructor.persona_id)) {
        personas.unshift({ ...instructor.persona, tipo_nombre: instructor.persona.tipo?.nombre ?? null });
    }

    return html`
<div data-form-errors></div>
<form class="form-card" id="form_instructor" novalidate>
    <div class="form-section">
        <div class="section-title">Datos del instructor</div>
        <div class="grid">
            ${editar ? '' : html`<div class="info-box">El catálogo de Personal y el catálogo de Instructores son independientes. Seleccionar una persona aquí significa que esa persona también desempeña formalmente funciones como instructor.</div>`}
            <div class="field">
                <label for="origen">${editar ? 'Tipo de instructor' : 'Origen del instructor'} <span class="required">*</span></label>
                <select id="origen">
                    <option value="persona"${sel(origen === 'persona')}>${editar ? 'Persona registrada' : 'Personal registrado que también funge como instructor'}</option>
                    <option value="externo"${sel(origen === 'externo')}>Instructor externo</option>
                </select>
                ${editar ? '' : html`<div class="help-text">Elige si el instructor ya existe en el catálogo de Personal o si es una persona externa.</div>`}
            </div>
            <div class="field" id="campo_persona">
                <label for="persona_id">${editar ? 'Persona' : 'Persona que funge como instructor'} <span class="required">*</span></label>
                <select id="persona_id" name="persona_id">
                    <option value="">${editar ? 'Selecciona una persona' : 'Selecciona a la persona'}</option>
                    ${personas.map((p) => html`<option value="${p.id}"${sel(String(personaSel) === String(p.id))}>${nombreCompleto(p)}${editar
                        ? p.tipo_nombre ? ` - ${p.tipo_nombre}` : ''
                        : ` — ${p.tipo_nombre ?? 'Sin tipo'}${p.organizacion_nombre ? ` — ${p.organizacion_nombre}` : ''}`}</option>`)}
                </select>
                ${editar ? '' : html`<div class="help-text">Selecciona solamente a una persona que efectivamente tenga funciones como instructor.</div>`}
            </div>
            <div class="field hidden" id="campo_externo">
                <label for="nombre_externo">Nombre del instructor externo <span class="required">*</span></label>
                <input id="nombre_externo" type="text" name="nombre_externo" value="${instructor?.nombre_externo ?? ''}" maxlength="200"${editar ? '' : raw(' placeholder="Nombre completo del instructor"')}>
                ${editar ? '' : html`<div class="help-text">Utiliza esta opción cuando el instructor no forme parte del catálogo de Personal.</div>`}
            </div>
            ${editar
                ? html`<div class="field">
                    <label>Estado del instructor</label>
                    <input type="hidden" name="activo" value="0">
                    <div class="checkbox-field">
                        <input id="activo" type="checkbox" name="activo" value="1"${chk(instructor.activo)}>
                        <label for="activo">Instructor activo</label>
                    </div>
                </div>`
                : ''}
        </div>
    </div>

    <div class="form-section">
        <div class="section-title">Cursos autorizados</div>
        <div class="authorization-header">
            <p>${editar ? 'Modifica los cursos que el instructor tiene autorizado impartir.' : 'Registra los cursos que el instructor tiene autorización para impartir y la vigencia de cada permiso.'}</p>
            <button type="button" id="agregar_autorizacion" class="btn btn-secondary">+ Agregar autorización</button>
        </div>
        <div id="autorizaciones">
            <div class="empty-authorizations" id="mensaje_sin_autorizaciones">${editar ? 'Este instructor no tiene cursos autorizados.' : 'Todavía no se han agregado cursos autorizados.'}</div>
            ${autorizaciones.map((a, i) => filaAutorizacion(cat, modo, i, a))}
        </div>
    </div>

    <div class="form-actions">
        <a href="${cancelar}" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">${boton}</button>
    </div>
</form>`;
}

export function montar(root, { modo, cat, instructorId = null, inicial = 0, alGuardar }) {
    const form = root.querySelector('#form_instructor');
    const origen = form.querySelector('#origen');
    const campoPersona = form.querySelector('#campo_persona');
    const campoExterno = form.querySelector('#campo_externo');
    const persona = form.querySelector('#persona_id');
    const externo = form.querySelector('#nombre_externo');

    function actualizarOrigen() {
        const esExterno = origen.value === 'externo';
        campoPersona.classList.toggle('hidden', esExterno);
        campoExterno.classList.toggle('hidden', !esExterno);
        persona.required = !esExterno;
        externo.required = esExterno;
        if (esExterno) persona.value = '';
        else externo.value = '';
    }
    origen.addEventListener('change', actualizarOrigen);
    actualizarOrigen();

    const contenedor = form.querySelector('#autorizaciones');
    const vacio = form.querySelector('#mensaje_sin_autorizaciones');
    let indice = inicial;
    const actualizarVacio = () => {
        vacio.style.display = contenedor.querySelectorAll('.authorization-row').length === 0 ? 'block' : 'none';
    };
    form.querySelector('#agregar_autorizacion').addEventListener('click', () => {
        contenedor.insertAdjacentHTML('beforeend', String(filaAutorizacion(cat, modo, indice)));
        indice++;
        actualizarVacio();
    });
    contenedor.addEventListener('click', (event) => {
        if (event.target.classList.contains('remove-button')) {
            event.target.closest('.authorization-row').remove();
            actualizarVacio();
        }
    });
    actualizarVacio();

    bindForm(form, async (d) => {
        const autorizaciones = Object.keys(d.autorizaciones ?? {})
            .sort((a, b) => Number(a) - Number(b))
            .map((k) => {
                const a = d.autorizaciones[k];
                const fila = { curso_id: a.curso_id, fecha_autorizacion: a.fecha_autorizacion, fecha_vencimiento: a.fecha_vencimiento };
                if (modo === 'editar') fila.activo = bool(a.activo);
                return fila;
            });
        const datos = { persona_id: d.persona_id || null, nombre_externo: d.nombre_externo || null };
        if (modo === 'editar') datos.activo = bool(d.activo);
        const id = await rpc('guardar_instructor', { p_id: instructorId, p_datos: datos, p_autorizaciones: autorizaciones });
        await alGuardar(id);
    });
}
