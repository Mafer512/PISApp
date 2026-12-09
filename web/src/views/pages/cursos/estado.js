// CursoController@cambiarEstado
import { from, run } from '../../../lib/api.js';
import { bindAction } from '../../../lib/forms.js';
import { flash } from '../../../lib/flash.js';
import { navigate, reload, current } from '../../../lib/router.js';

export function bindCambiarEstado(root) {
    bindAction(root, '[data-cambiar-estado]', async (boton) => {
        const id = Number(boton.dataset.cambiarEstado);
        const activo = boton.dataset.activo !== '1';
        await run(from('cursos').update({ activo }).eq('id', id));
        flash('success', activo ? 'Curso activado correctamente.' : 'Curso desactivado correctamente.');
        if (current().path === '/cursos') reload();
        else navigate('/cursos');
    });
}
