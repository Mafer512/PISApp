// CursoController@edit / update
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { bindForm } from '../../../lib/forms.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/cursos_edit.css?inline';
import { catalogos, campos, validar } from './form.js';

let cursoActual = null;

export default {
    name: 'cursos.edit',
    title: 'Editar curso',
    pageTitle: 'Editar curso',
    role: 'admin',
    css,

    async render({ params }) {
        const curso = await run(from('cursos').select('*').eq('id', params.id).single());
        const cat = await catalogos(curso);
        cursoActual = curso;
        return html`<div class="curso-form-page">
    <div class="page-header">
        <div><h2>Editar curso</h2><p>Modifica la información académica y administrativa del curso.</p></div>
        <a href="#/cursos/${curso.id}" class="btn btn-secondary">Volver al curso</a>
    </div>
    <div class="card form-card">
        <div class="form-note">Estás editando el curso <span class="course-code">${curso.codigo}</span>. Los campos marcados con <strong>*</strong> son obligatorios.</div>
        <form id="form_curso" novalidate>
            ${campos(cat, curso)}
            <div class="form-actions">
                <a href="#/cursos/${curso.id}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>`;
    },

    mount(root) {
        const id = cursoActual.id;
        bindForm(root.querySelector('#form_curso'), async (d) => {
            const datos = await validar(d, id);
            await run(from('cursos').update(datos).eq('id', id));
            flash('success', 'Curso actualizado correctamente.');
            navigate(`/cursos/${id}`);
        });
    },
};
