// PlanFormacionController@create / store
import { html } from '../../../lib/html.js';
import { bindForm } from '../../../lib/forms.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/planes-formacion_create.css?inline';
import { catalogos, campos, montarFilas, guardar } from './form.js';

export default {
    name: 'planes-formacion.create',
    title: 'Nuevo plan de formación',
    pageTitle: 'Nuevo plan de formación',
    role: 'admin',
    css,

    async render() {
        const cat = await catalogos();
        return html`<div class="plan-form-page">
    <div class="page-header">
        <div><h2>Registrar plan de formación</h2><p>Define el perfil, modalidad, cupos y cursos que integrarán el plan.</p></div>
        <a href="#/planes-formacion" class="btn btn-secondary">Volver a planes</a>
    </div>
    <div class="card form-card">
        <div class="form-note">Los campos marcados con <strong>*</strong> son obligatorios. El plan debe contener al menos un curso y el cupo máximo no puede exceder 25 participantes.</div>
        <form id="form_plan" novalidate>
            ${campos(cat)}
            <div class="form-actions">
                <a href="#/planes-formacion" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar plan</button>
            </div>
        </form>
    </div>
</div>`;
    },

    mount(root) {
        montarFilas(root);
        bindForm(root.querySelector('#form_plan'), async (d) => {
            const id = await guardar(d);
            flash('success', 'Plan de formación registrado correctamente.');
            navigate(`/planes-formacion/${id}`);
        });
    },
};
