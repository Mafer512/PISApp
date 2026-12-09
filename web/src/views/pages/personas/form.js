// Formulario compartido de personas/create.blade.php y personas/edit.blade.php
import { html, raw, sel, chk } from '../../../lib/html.js';
import { from, run, rpc, toApiError } from '../../../lib/api.js';
import { formData, clearErrors } from '../../../lib/forms.js';
import { buildUrl } from '../../../lib/router.js';

// Catálogos del formulario (PersonaController::catalogosFormulario)
export async function catalogos() {
    const activos = (tabla, columnas, orden) => run(from(tabla).select(columnas).eq('activo', true).order(orden).order('id'));
    const [tiposPersonal, clasificaciones, escolaridades, organizaciones, areas, perfiles] = await Promise.all([
        activos('tipos_personal', 'id, codigo, nombre, requiere_curp, requiere_numero_empleado, requiere_matricula', 'nombre'),
        activos('clasificaciones_personal', 'id, nombre', 'nombre'),
        activos('escolaridades', 'id, nombre', 'nivel_orden'),
        activos('organizaciones', 'id, nombre', 'nombre'),
        activos('areas', 'id, organizacion_id, nombre', 'nombre'),
        activos('perfiles', 'id, nombre', 'nivel_jerarquia'),
    ]);
    return { tiposPersonal, clasificaciones, escolaridades, organizaciones, areas, perfiles };
}

// Las dos vistas Blade usan nombres de clase distintos; se conservan para reutilizar su CSS
const CLASES = {
    crear: { grid: 'form-grid', grid3: 'form-grid-three', error: 'field-error', help: 'help-text', actions: 'form-actions', full: 'field field-full' },
    editar: { grid: 'grid', grid3: 'grid-three', error: 'error', help: 'help', actions: 'actions', full: 'field full' },
};

export function formulario({ modo, persona = {}, adscripcion = {}, cat, cancelar, boton }) {
    const c = CLASES[modo];
    const v = { ...persona, ...adscripcion };
    const slot = (campo) => html`<div class="${c.error}" data-error-for="${campo}" hidden></div>`;
    const opciones = (items, actual, placeholder) =>
        html`<option value="">${placeholder}</option>${items.map(
            (i) => html`<option value="${i.id}"${sel(String(i.id) === String(actual ?? ''))}>${i.nombre}</option>`
        )}`;
    const texto = (id, etiqueta, max, { requerido = false, opcional = false, extra = '' } = {}) => html`<div class="field">
        <label for="${id}">${etiqueta} ${requerido ? html`<span class="required">*</span>` : ''}${opcional ? html`<span class="optional">(opcional)</span>` : ''}</label>
        <input id="${id}" type="text" name="${id}" value="${v[id] ?? ''}" maxlength="${max}" autocomplete="off"${requerido ? raw(' required') : ''}${raw(extra)}>
        ${slot(id)}
    </div>`;

    return html`
<div data-form-errors></div>
<div data-duplicado></div>

<form class="form-card" id="form_persona" novalidate>
    <input type="hidden" name="continuar_duplicado" id="continuar_duplicado" value="0">

    <div class="form-section">
        <div class="section-title">Identificación</div>
        <div class="${c.grid3}">
            ${texto('nombres', 'Nombre(s)', 150, { requerido: true })}
            ${texto('apellido_paterno', 'Apellido paterno', 100, { requerido: true })}
            ${texto('apellido_materno', 'Apellido materno', 100, { opcional: true })}
        </div>
    </div>

    <div class="form-section">
        <div class="section-title">Tipo de personal</div>
        <div class="${c.grid}">
            <div class="field">
                <label for="tipo_personal_id">Tipo de personal <span class="required">*</span></label>
                <select id="tipo_personal_id" name="tipo_personal_id" required>
                    <option value="">Selecciona una opción</option>
                    ${cat.tiposPersonal.map((t) => html`<option value="${t.id}" data-requiere-curp="${t.requiere_curp ? 1 : 0}"
                        data-requiere-empleado="${t.requiere_numero_empleado ? 1 : 0}" data-requiere-matricula="${t.requiere_matricula ? 1 : 0}"
                        ${sel(String(t.id) === String(v.tipo_personal_id ?? ''))}>${t.nombre}</option>`)}
                </select>
                ${slot('tipo_personal_id')}
            </div>
            <div class="field">
                <label for="clasificacion_personal_id">Clasificación <span class="required">*</span></label>
                <select id="clasificacion_personal_id" name="clasificacion_personal_id" required>
                    ${opciones(cat.clasificaciones, v.clasificacion_personal_id, 'Selecciona una opción')}
                </select>
                ${slot('clasificacion_personal_id')}
            </div>
        </div>
        <div class="${c.grid3}" style="margin-top: 20px;">
            <div class="field">
                <label for="curp">CURP <span id="curp_estado" class="optional">(opcional)</span></label>
                <input id="curp" type="text" name="curp" value="${v.curp ?? ''}" maxlength="18" autocomplete="off" style="text-transform: uppercase;">
                <div class="${c.help}">Cuando aplique, debe contener exactamente 18 caracteres.</div>
                ${slot('curp')}
            </div>
            <div class="field hidden" id="campo_numero_empleado">
                <label for="numero_empleado">Número de empleado AIFA <span class="required">*</span></label>
                <input id="numero_empleado" type="text" name="numero_empleado" value="${v.numero_empleado ?? ''}" maxlength="50" autocomplete="off">
                ${slot('numero_empleado')}
            </div>
            <div class="field hidden" id="campo_matricula">
                <label for="matricula_gn">Matrícula GN <span class="required">*</span></label>
                <input id="matricula_gn" type="text" name="matricula_gn" value="${v.matricula_gn ?? ''}" maxlength="50" autocomplete="off">
                ${slot('matricula_gn')}
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="section-title">Escolaridad y perfil</div>
        <div class="${c.grid}">
            <div class="field">
                <label for="escolaridad_id">Escolaridad <span class="required">*</span></label>
                <select id="escolaridad_id" name="escolaridad_id" required>${opciones(cat.escolaridades, v.escolaridad_id, 'Selecciona una opción')}</select>
                ${slot('escolaridad_id')}
            </div>
            <div class="field">
                <label for="perfil_id">Perfil <span class="required">*</span></label>
                <select id="perfil_id" name="perfil_id" required>${opciones(cat.perfiles, v.perfil_id, 'Selecciona una opción')}</select>
                ${slot('perfil_id')}
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="section-title">Adscripción</div>
        ${modo === 'editar'
            ? html`<div class="info-box">Si cambias la organización, área, perfil o puesto, PISApp conservará la adscripción anterior en el historial y creará una nueva.</div>`
            : ''}
        <div class="${c.grid}">
            <div class="field">
                <label for="organizacion_id">Organización <span class="required">*</span></label>
                <select id="organizacion_id" name="organizacion_id" required>${opciones(cat.organizaciones, v.organizacion_id, 'Selecciona una organización')}</select>
                ${slot('organizacion_id')}
            </div>
            <div class="field">
                <label for="area_id">Área <span class="optional">(cuando corresponda)</span></label>
                <select id="area_id" name="area_id" data-actual="${v.area_id ?? ''}"><option value="">Selecciona primero una organización</option></select>
                ${slot('area_id')}
            </div>
            <div class="${c.full}">
                <label for="puesto">Puesto <span class="optional">(opcional)</span></label>
                <input id="puesto" type="text" name="puesto" value="${v.puesto ?? ''}" maxlength="150" autocomplete="off">
                ${slot('puesto')}
            </div>
        </div>
    </div>

    ${modo === 'editar'
        ? html`<div class="form-section">
        <div class="section-title">Estado</div>
        <input type="hidden" name="activo" value="0">
        <div class="checkbox-row">
            <input id="activo" type="checkbox" name="activo" value="1"${chk(persona.activo)}>
            <label for="activo">Persona activa</label>
        </div>
        <div class="help" style="margin-top: 8px;">Si se desactiva, la persona se conserva en el sistema y mantiene su historial.</div>
    </div>`
        : ''}

    <div class="${c.actions}">
        <a href="${cancelar}" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">${boton}</button>
    </div>
</form>`;
}

// Comportamiento del formulario (scripts de las vistas Blade) y envío a guardar_persona
export function montar(root, { personaId = null, areas, alGuardar }) {
    const form = root.querySelector('#form_persona');
    const $ = (id) => form.querySelector(`#${id}`);
    const tipo = $('tipo_personal_id');
    const curp = $('curp');
    const org = $('organizacion_id');
    const area = $('area_id');
    let areaAnterior = area.dataset.actual;

    function actualizarTipo() {
        const opcion = tipo.options[tipo.selectedIndex];
        const valor = Boolean(opcion?.value);
        const requiereCurp = valor && opcion.dataset.requiereCurp === '1';
        const requiereEmpleado = valor && opcion.dataset.requiereEmpleado === '1';
        const requiereMatricula = valor && opcion.dataset.requiereMatricula === '1';
        curp.required = requiereCurp;
        $('curp_estado').textContent = requiereCurp ? '(obligatoria)' : '(opcional)';
        $('campo_numero_empleado').classList.toggle('hidden', !requiereEmpleado);
        $('numero_empleado').required = requiereEmpleado;
        $('campo_matricula').classList.toggle('hidden', !requiereMatricula);
        $('matricula_gn').required = requiereMatricula;
    }

    function actualizarAreas() {
        const organizacionId = org.value;
        area.innerHTML = '';
        area.add(new Option(organizacionId ? 'Sin área / Selecciona un área' : 'Selecciona primero una organización', ''));
        if (!organizacionId) return;
        areas
            .filter((a) => String(a.organizacion_id) === String(organizacionId))
            .forEach((a) => area.add(new Option(a.nombre, a.id, false, String(a.id) === String(areaAnterior))));
    }

    tipo.addEventListener('change', actualizarTipo);
    org.addEventListener('change', () => {
        areaAnterior = '';
        actualizarAreas();
    });
    curp.addEventListener('input', () => {
        curp.value = curp.value.toUpperCase();
    });
    actualizarTipo();
    actualizarAreas();

    const cajaErrores = root.querySelector('[data-form-errors]');
    const cajaDuplicado = root.querySelector('[data-duplicado]');
    const boton = form.querySelector('[type="submit"]');

    function mostrarErrores(error) {
        const err = toApiError(error);
        const campos = err.errors ? { ...err.errors } : null;
        const duplicado = campos?.posible_duplicado;
        if (campos) delete campos.posible_duplicado;
        const generales = campos ? Object.values(campos).flat() : duplicado ? [] : [err.message];

        cajaErrores.innerHTML = generales.length
            ? String(html`<div class="error-box"><strong>Revisa la información del formulario.</strong><ul>${generales.map((m) => html`<li>${m}</li>`)}</ul></div>`)
            : '';
        cajaDuplicado.innerHTML = duplicado
            ? String(html`<div class="warning-box">
                <strong>Posible registro duplicado</strong>
                <p>${duplicado[0]}</p>
                <div class="warning-actions">
                    <a href="${buildUrl('/personas', { buscar: $('nombres').value.trim() })}" class="btn btn-secondary" target="_blank" rel="opener">Revisar personal registrado</a>
                    <button type="button" class="btn btn-primary" id="confirmar_duplicado">Confirmar que es otra persona</button>
                </div>
            </div>`)
            : '';
        cajaDuplicado.querySelector('#confirmar_duplicado')?.addEventListener('click', () => {
            $('continuar_duplicado').value = '1';
            form.requestSubmit();
        });
        for (const [campo, mensajes] of Object.entries(campos ?? {})) {
            const ranura = form.querySelector(`[data-error-for="${campo}"]`);
            if (ranura) {
                ranura.textContent = mensajes[0];
                ranura.hidden = false;
            }
        }
        (cajaDuplicado.firstElementChild || cajaErrores.firstElementChild)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (form.dataset.busy === '1') return;
        form.dataset.busy = '1';
        boton.disabled = true;
        clearErrors(form);
        cajaErrores.innerHTML = '';
        try {
            const id = await rpc('guardar_persona', { p_id: personaId, p_datos: formData(form) });
            await alGuardar(id);
        } catch (error) {
            mostrarErrores(error);
        } finally {
            form.dataset.busy = '0';
            boton.disabled = false;
        }
    });
}
