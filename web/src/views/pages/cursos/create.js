// CursoController@create / store
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { bindForm } from '../../../lib/forms.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/cursos_create.css?inline';
import { catalogos, campos, validar } from './form.js';

export default {
    name: 'cursos.create',
    title: 'Nuevo curso',
    pageTitle: 'Nuevo curso',
    role: 'admin',
    css,

    async render() {
        const cat = await catalogos();
        return html`<div class="curso-form-page">
    <div class="page-header">
        <div><h2>Registrar nuevo curso</h2><p>Captura la información académica y administrativa del curso.</p></div>
        <a href="#/cursos" class="btn btn-secondary">Volver a cursos</a>
    </div>
    <div class="card form-card">
        <div class="form-note">Los campos marcados con <strong>*</strong> son obligatorios. El curso se registrará inicialmente como activo.</div>
        <form id="form_curso" novalidate>
            ${campos(cat)}
            <div class="form-actions">
                <a href="#/cursos" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar curso</button>
            </div>
        </form>
    </div>
</div>`;
    },

    mount(root) {
        bindForm(root.querySelector('#form_curso'), async (d) => {
            const datos = await validar(d);
            const curso = await run(from('cursos').insert(datos).select('id').single());
            flash('success', 'Curso registrado correctamente.');
            navigate(`/cursos/${curso.id}`);
        });
    },
};
