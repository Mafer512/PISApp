// InstructorController@edit / update
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { navigate } from '../../../lib/router.js';
import { flash } from '../../../lib/flash.js';
import css from '../../../styles/instructores_edit.css?inline';
import { catalogos, formulario, montar } from './form.js';

let estado = null;

export default {
    name: 'instructores.edit',
    title: 'Editar instructor',
    pageTitle: 'Editar instructor',
    role: 'admin',
    css,

    async render({ params }) {
        const [instructor, cat] = await Promise.all([
            run(
                from('instructores')
                    .select('*, persona:personas(id, nombres, apellido_paterno, apellido_materno, tipo:tipos_personal(nombre)), autorizaciones:instructor_curso(*)')
                    .eq('id', params.id)
                    .single()
            ),
            catalogos(),
        ]);
        const autorizaciones = [...(instructor.autorizaciones ?? [])].sort((a, b) => a.id - b.id);
        // Cursos inactivos ya autorizados se conservan en la lista
        const faltantes = autorizaciones.filter((a) => !cat.cursos.some((c) => c.id === a.curso_id)).map((a) => a.curso_id);
        if (faltantes.length) {
            const extra = await run(from('cursos').select('id, nombre').in('id', faltantes));
            cat.cursos = [...cat.cursos, ...extra].sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));
        }
        estado = { instructor, cat, total: autorizaciones.length };
        return html`
<div class="page-heading">
    <div><h2>Editar instructor</h2><p>Modifica los datos generales y los cursos autorizados del instructor.</p></div>
    <a href="#/instructores/${instructor.id}" class="btn btn-secondary">Volver al expediente</a>
</div>
${formulario({ modo: 'editar', cat, instructor, autorizaciones, cancelar: `#/instructores/${instructor.id}`, boton: 'Guardar cambios' })}`;
    },

    mount(root) {
        montar(root, {
            modo: 'editar',
            cat: estado.cat,
            instructorId: estado.instructor.id,
            inicial: estado.total,
            alGuardar: (id) => {
                flash('success', 'El instructor fue actualizado correctamente.');
                navigate(`/instructores/${id}`);
            },
        });
    },
};
