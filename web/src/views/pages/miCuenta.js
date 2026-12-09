// Mi cuenta: cambio de la contraseña propia (administradores e instructores)
import { html } from '../../lib/html.js';
import { rpc } from '../../lib/api.js';
import { bindForm, Errors } from '../../lib/forms.js';
import { flash } from '../../lib/flash.js';
import { navigate } from '../../lib/router.js';
import { user, homePath } from '../../lib/session.js';
import { formErrors, errorSlot } from '../components/ui.js';
import css from '../../styles/configuracion.css?inline';

export default {
    name: 'mi-cuenta',
    title: 'Mi cuenta',
    pageTitle: 'Mi cuenta',
    css,

    async render() {
        const u = user();
        return html`
<div class="config-page">
    <div class="page-header">
        <h2>Mi cuenta</h2>
        <p>${u?.name ?? ''} · ${u?.email ?? ''}</p>
    </div>
    <div class="card narrow">
        <h3 class="card-title">Cambiar contraseña</h3>
        <p class="card-help">Usa al menos 8 caracteres. Al guardar, la nueva contraseña se usará en tu siguiente inicio de sesión.</p>
        <form data-contrasena autocomplete="off">
            ${formErrors()}
            <div class="field" style="margin-bottom:12px"><label>Contraseña actual</label>
                <input type="password" name="password_actual" required autocomplete="current-password">${errorSlot('password_actual')}</div>
            <div class="field" style="margin-bottom:12px"><label>Nueva contraseña</label>
                <input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">${errorSlot('password')}</div>
            <div class="field"><label>Confirmar nueva contraseña</label>
                <input type="password" name="password_confirmation" minlength="8" maxlength="72" required autocomplete="new-password">${errorSlot('password_confirmation')}</div>
            <div class="actions">
                <a href="#${homePath()}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar contraseña</button>
            </div>
        </form>
    </div>
</div>`;
    },

    mount(root) {
        bindForm(root.querySelector('[data-contrasena]'), async (d) => {
            const errores = new Errors();
            if ((d.password ?? '') !== (d.password_confirmation ?? '')) {
                errores.add('password_confirmation', 'La confirmación no coincide con la nueva contraseña.');
            }
            errores.throwIfAny('No fue posible cambiar la contraseña.');
            await rpc('cambiar_mi_contrasena', { p_actual: d.password_actual ?? '', p_nueva: d.password ?? '' });
            flash('success', 'Tu contraseña fue actualizada correctamente.');
            navigate(homePath());
        });
    },
};
