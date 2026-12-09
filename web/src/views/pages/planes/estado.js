// PlanFormacionController@cambiarEstado
import { from, run } from '../../../lib/api.js';
import { bindAction } from '../../../lib/forms.js';
import { flash } from '../../../lib/flash.js';
import { navigate, reload, current } from '../../../lib/router.js';

export function bindCambiarEstado(root) {
    bindAction(root, '[data-cambiar-estado]', async (boton) => {
        const activo = boton.dataset.activo !== '1';
        await run(from('planes_formacion').update({ activo }).eq('id', Number(boton.dataset.cambiarEstado)));
        flash('success', activo ? 'Plan de formación activado correctamente.' : 'Plan de formación desactivado correctamente.');
        if (current().path === '/planes-formacion') reload();
        else navigate('/planes-formacion');
    });
}
