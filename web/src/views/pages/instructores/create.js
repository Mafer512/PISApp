// InstructorController@create / store
import { html } from '../../../lib/html.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/instructores_create.css?inline';
import { catalogos, formulario, montar } from './form.js';

let cat = null;

export default {
    name: 'instructores.create',
    title: 'Registrar instructor',
    pageTitle: 'Registrar instructor',
    role: 'admin',
    css,

    async render() {
        cat = await catalogos();
        return html`
<div class="page-heading">
    <div><h2>Nuevo instructor</h2><p>Registra únicamente a personas que realmente desempeñan funciones como instructor.</p></div>
    <a href="#/instructores" class="btn btn-secondary">Volver</a>
</div>
${formulario({ modo: 'crear', cat, cancelar: '#/instructores', boton: 'Guardar instructor' })}`;
    },

    mount(root) {
        montar(root, {
            modo: 'crear',
            cat,
            alGuardar: (id) => {
                flash('success', 'El instructor fue registrado correctamente.');
                navigate(`/instructores/${id}`);
            },
        });
    },
};
