// PersonaController@edit / update + resources/views/personas/edit.blade.php
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import { nombreCompleto } from '../../../lib/format.js';
import css from '../../../styles/personas_edit.css?inline';
import { catalogos, formulario, montar } from './form.js';

let estado = null;

export default {
    name: 'personas.edit',
    title: 'Editar persona',
    pageTitle: 'Editar persona',
    role: 'admin',
    css,

    async render({ params }) {
        const [persona, adscripcion, cat] = await Promise.all([
            run(from('personas').select('*').eq('id', params.id).single()),
            run(from('vista_adscripcion_actual').select('*').eq('persona_id', params.id).maybeSingle()),
            catalogos(),
        ]);
        estado = { persona, cat };
        return html`
<div class="page-header">
    <div>
        <h2>${nombreCompleto(persona)}</h2>
        <p>Actualiza los datos personales, académicos y de adscripción.</p>
    </div>
    <a href="#/personas/${persona.id}" class="btn btn-secondary">Volver al expediente</a>
</div>
${formulario({ modo: 'editar', persona, adscripcion: adscripcion ?? {}, cat, cancelar: `#/personas/${persona.id}`, boton: 'Guardar cambios' })}`;
    },

    mount(root) {
        montar(root, {
            personaId: estado.persona.id,
            areas: estado.cat.areas,
            alGuardar: (id) => {
                flash('success', 'La información de la persona fue actualizada correctamente.');
                navigate(`/personas/${id}`);
            },
        });
    },
};
