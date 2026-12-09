// PlanFormacionController@edit / update
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { bindForm } from '../../../lib/forms.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/planes-formacion_edit.css?inline';
import { catalogos, campos, montarFilas, guardar } from './form.js';

let planId = null;

export default {
    name: 'planes-formacion.edit',
    title: 'Editar plan de formación',
    pageTitle: 'Editar plan de formación',
    role: 'admin',
    css,

    async render({ params }) {
        const plan = await run(from('planes_formacion').select('*, cursos:plan_formacion_cursos(*)').eq('id', params.id).single());
        const cat = await catalogos(plan);
        planId = plan.id;
        return html`<div class="plan-form-page">
    <div class="page-header">
        <div><h2>Editar plan de formación</h2><p>Modifica la configuración y los cursos que integran el plan.</p></div>
        <a href="#/planes-formacion/${plan.id}" class="btn btn-secondary">Volver al plan</a>
    </div>
    <div class="card form-card">
        <div class="form-note">Estás editando el plan <span class="plan-code">${plan.codigo}</span>. Los campos marcados con <strong>*</strong> son obligatorios.</div>
        <form id="form_plan" novalidate>
            ${campos(cat, plan)}
            <div class="form-actions">
                <a href="#/planes-formacion/${plan.id}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>`;
    },

    mount(root) {
        const id = planId;
        montarFilas(root);
        bindForm(root.querySelector('#form_plan'), async (d) => {
            await guardar(d, id);
            flash('success', 'Plan de formación actualizado correctamente.');
            navigate(`/planes-formacion/${id}`);
        });
    },
};
