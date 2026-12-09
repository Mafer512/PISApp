// GrupoController@create / store + resources/views/grupos/create.blade.php
import { html } from '../../../lib/html.js';
import { from, run, rpc } from '../../../lib/api.js';
import { bindForm } from '../../../lib/forms.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import { options } from '../../components/ui.js';
import css from '../../../styles/grupos_create.css?inline';

let estado = null;
const slot = (campo) => html`<div class="error" data-error-for="${campo}" hidden></div>`;

export default {
    name: 'grupos.create',
    title: 'Nuevo grupo',
    pageTitle: 'Nuevo grupo',
    role: 'admin',
    css,

    async render() {
        const [perfiles, modalidades, imparticion, planes, codigos] = await Promise.all([
            run(from('perfiles').select('id, nombre').order('nombre')),
            run(from('modalidades_capacitacion').select('id, codigo, nombre').eq('activo', true).order('nombre')),
            run(from('modalidades_imparticion').select('id, nombre').eq('activo', true).order('nombre')),
            run(from('planes_formacion').select('id, codigo, nombre, perfil_id, modalidad_capacitacion_id').eq('activo', true).order('nombre')),
            rpc('codigos_grupo_siguientes'),
        ]);
        estado = { planes, codigos };

        return html`
<div class="page-header">
    <div><h2>Crear grupo de capacitación</h2><p>Define el perfil, modalidad, plan y fecha de inicio del grupo.</p></div>
    <a href="#/grupos" class="btn btn-secondary">Volver</a>
</div>
<div data-form-errors></div>
<div class="info-box">El cupo mínimo y máximo se tomarán automáticamente del plan de formación seleccionado. Los cursos configurados en el plan también se agregarán automáticamente al grupo.</div>

<form class="card form-card" id="form_grupo" novalidate>
    <div class="form-section">
        <div class="section-title">Configuración académica</div>
        <div class="form-grid">
            <div class="field">
                <label for="perfil_grupo_id">Perfil <span class="required">*</span></label>
                <select id="perfil_grupo_id" name="perfil_grupo_id" required>${options(perfiles, null, { placeholder: 'Selecciona un perfil' })}</select>
                ${slot('perfil_grupo_id')}
            </div>
            <div class="field">
                <label for="modalidad_capacitacion_id">Modalidad de capacitación <span class="required">*</span></label>
                <select id="modalidad_capacitacion_id" name="modalidad_capacitacion_id" required>
                    <option value="">Selecciona una modalidad</option>
                    ${modalidades.map((m) => html`<option value="${m.id}" data-modalidad-codigo="${String(m.codigo ?? '').trim().toUpperCase()}">${m.nombre}</option>`)}
                </select>
                ${slot('modalidad_capacitacion_id')}
            </div>
            <div class="field full">
                <label for="plan_formacion_id">Plan de formación <span class="required">*</span></label>
                <select id="plan_formacion_id" name="plan_formacion_id" required><option value="">Selecciona primero perfil y modalidad</option></select>
                <div class="help">Solo se mostrarán planes activos que correspondan al perfil y modalidad seleccionados.</div>
                ${slot('plan_formacion_id')}
            </div>
            <div class="field">
                <label for="modalidad_imparticion_id">Modalidad de impartición</label>
                <select id="modalidad_imparticion_id" name="modalidad_imparticion_id">${options(imparticion, null, { placeholder: 'Sin especificar' })}</select>
                ${slot('modalidad_imparticion_id')}
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="section-title">Datos de programación</div>
        <div class="form-grid">
            <div class="field">
                <label>Código del grupo</label>
                <div id="codigo-grupo-vista-previa" role="status" aria-live="polite"
                    style="border: 1px solid #cbd5e1; border-radius: 9px; padding: 14px 16px; background: #f8fafc; color: #17233c; font-size: 16px; font-weight: 700; overflow-wrap: anywhere;">
                    Selecciona una modalidad para ver el próximo código.</div>
                <div class="help" style="line-height: 1.6;">Vista previa sin reservar folio. REC e INI tienen numeración independiente. El código definitivo se asigna al guardar y puede cambiar si otro usuario crea un grupo antes. La fecha corresponde a la creación del grupo, no al inicio del curso.</div>
                ${slot('grupo')}
            </div>
            <div class="field">
                <label for="fecha_inicio">Fecha de inicio <span class="required">*</span></label>
                <input id="fecha_inicio" type="date" name="fecha_inicio" required>
                ${slot('fecha_inicio')}
            </div>
            <div class="field full">
                <label for="lugar">Lugar</label>
                <input id="lugar" type="text" name="lugar" maxlength="180" autocomplete="off">
                ${slot('lugar')}
            </div>
            <div class="field full">
                <label for="observaciones">Observaciones</label>
                <textarea id="observaciones" name="observaciones"></textarea>
            </div>
        </div>
    </div>

    <div class="actions">
        <a href="#/grupos" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">Crear grupo</button>
    </div>
</form>`;
    },

    mount(root) {
        const { planes, codigos } = estado;
        const form = root.querySelector('#form_grupo');
        const perfil = form.querySelector('#perfil_grupo_id');
        const modalidad = form.querySelector('#modalidad_capacitacion_id');
        const plan = form.querySelector('#plan_formacion_id');
        const salida = form.querySelector('#codigo-grupo-vista-previa');

        function actualizarPlanes() {
            const perfilId = Number(perfil.value);
            const modalidadId = Number(modalidad.value);
            plan.innerHTML = '';
            if (!perfilId || !modalidadId) {
                plan.add(new Option('Selecciona primero perfil y modalidad', ''));
                return;
            }
            const compatibles = planes.filter((p) => Number(p.perfil_id) === perfilId && Number(p.modalidad_capacitacion_id) === modalidadId);
            if (!compatibles.length) {
                plan.add(new Option('No existen planes compatibles', ''));
                return;
            }
            plan.add(new Option('Selecciona un plan', ''));
            compatibles.forEach((p) => plan.add(new Option(p.codigo ? `${p.codigo} - ${p.nombre}` : p.nombre, p.id)));
        }

        function actualizarCodigo() {
            const codigo = modalidad.selectedOptions[0]?.dataset.modalidadCodigo || '';
            if (!codigo) salida.textContent = 'Selecciona una modalidad para ver el próximo código.';
            else salida.textContent = codigos?.[codigo] || 'Consecutivo no disponible: revisa la configuración institucional.';
        }

        perfil.addEventListener('change', actualizarPlanes);
        modalidad.addEventListener('change', () => {
            actualizarPlanes();
            actualizarCodigo();
        });
        actualizarPlanes();
        actualizarCodigo();

        bindForm(form, async (d) => {
            const id = await rpc('crear_grupo', { p_datos: d });
            flash('success', 'El grupo fue creado correctamente. Ahora asigna los instructores a los cursos programados.');
            navigate(`/grupos/${id}`, { seccion: 'instructores' });
        });
    },
};
