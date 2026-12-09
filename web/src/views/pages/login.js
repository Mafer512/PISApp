// resources/views/auth/login.blade.php
import { html } from '../../lib/html.js';
import { takeFlash } from '../../lib/flash.js';
import { navigate } from '../../lib/router.js';
import { isAuthenticated, homePath } from '../../lib/session.js';
import { login } from '../../services/authService.js';
import { toApiError } from '../../lib/api.js';

export default {
    name: 'login',
    title: 'Iniciar sesión',
    guest: true,
    async render() {
        if (isAuthenticated()) {
            navigate(homePath());
            return html``;
        }
        const error = takeFlash().login_error ?? null;

        return html`<div class="login-wrapper">
            <div class="login-card">
                <div class="brand">
                    <h1>PISApp</h1>
                    <p>Sistema de Gestión de Capacitación</p>
                </div>

                <div id="login-errors">${error ? html`<div class="error-box"><ul><li>${error}</li></ul></div>` : ''}</div>

                <form id="login-form" novalidate>
                    <div class="form-group">
                        <label for="email">Correo electrónico</label>
                        <input type="email" id="email" name="email" class="form-control" autocomplete="email" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                    </div>

                    <label class="remember-row">
                        <input type="checkbox" name="remember" value="1">
                        Mantener sesión iniciada
                    </label>

                    <button type="submit" class="btn-login">Iniciar sesión</button>
                </form>
            </div>

            <div class="footer-text">Acceso exclusivo para usuarios autorizados.</div>
        </div>`;
    },
    mount(root) {
        const form = root.querySelector('#login-form');
        const errors = root.querySelector('#login-errors');
        const button = form.querySelector('button[type="submit"]');
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (button.disabled) return;
            button.disabled = true;
            button.textContent = 'Verificando…';
            errors.innerHTML = '';
            try {
                await login(form.email.value, form.password.value, form.remember.checked);
                navigate(homePath());
            } catch (e) {
                errors.innerHTML = String(html`<div class="error-box"><ul><li>${toApiError(e).message}</li></ul></div>`);
                form.password.value = '';
                form.password.focus();
            } finally {
                button.disabled = false;
                button.textContent = 'Iniciar sesión';
            }
        });
    },
};
