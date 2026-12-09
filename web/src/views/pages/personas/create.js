// PersonaController@create / store + resources/views/personas/create.blade.php
import { html } from '../../../lib/html.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/personas_create.css?inline';
import { catalogos, formulario, montar } from './form.js';

let cat = null;

export default {
    name: 'personas.create',
    title: 'Registrar persona',
    pageTitle: 'Registrar persona',
    role: 'admin',
    css,

    async render() {
        cat = await catalogos();
        return html`
<div class="page-header">
    <div>
        <h2>Nueva persona</h2>
        <p>Registra los datos personales, académicos y de adscripción.</p>
    </div>
    <a href="#/personas" class="btn btn-secondary">Volver</a>
</div>
${formulario({ modo: 'crear', cat, cancelar: '#/personas', boton: 'Guardar persona' })}`;
    },

    mount(root) {
        montar(root, {
            areas: cat.areas,
            alGuardar: (id) => {
                flash('success', 'La persona fue registrada correctamente.');
                navigate(`/personas/${id}`);
            },
        });
    },
};
