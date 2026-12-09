// resources/views/layouts/app.blade.php + resources/views/partials/sidebar.blade.php
import { html, raw, cls } from '../../lib/html.js';
import { routeIs } from '../../lib/router.js';
import * as auth from '../../lib/session.js';

const ICONOS = {
    resumen: 'M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z',
    importar: 'M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3',
    grupos: 'M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM3 20v-2a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v2m1-7h1a4 4 0 0 1 4 4v3',
    vigencias: 'M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Zm4 9 2 2 4-4',
    personal: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0',
    cursos: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Zm0 0v16M8 7h8M8 11h6',
    planes: 'M4 6h16M4 12h10M4 18h7m6-3v6m-3-3h6',
    instructores: 'M3 7 12 3l9 4-9 4-9-4Zm3 3v5c0 2 3 4 6 4s6-2 6-4v-5M21 8v6',
    reportes: 'M5 20V10m7 10V4m7 16v-7M3 20h18',
    configuracion: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7.5 7.5 0 0 0-2-1.2L14.5 3h-5l-.4 2.6a7.5 7.5 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 0 0 0 2.4l-2 1.6 2 3.4 2.4-1a7.5 7.5 0 0 0 2 1.2l.4 2.6h5l.4-2.6a7.5 7.5 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2Z',
};

const icon = (name) =>
    html`<span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="${ICONOS[name]}" /></svg></span>`;

const navLink = (href, label, iconName, active) =>
    html`<a href="${href}" class="${cls('nav-link', active && 'active')}">${icon(iconName)}<span>${label}</span></a>`;

const subLink = (href, label, active) =>
    html`<a href="${href}"${active ? raw(' aria-current="page"') : ''}
        style="display:block; padding:9px 10px; color:#f6e7ee; text-decoration:none; font-size:13px; line-height:1.35; border-radius:7px;${active ? ' background:rgba(255,255,255,.12);' : ''}">${label}</a>`;

function sidebar() {
    const esInstructor = auth.esInstructor();
    const esAdministrador = auth.esAdministrador();

    let menu;
    if (esInstructor) {
        menu = html`<div class="nav-section">
            <div class="nav-section-label">Mi capacitación</div>
            ${navLink('#/portal-instructor', 'Mis cursos', 'cursos', routeIs('portal-instructor.*'))}
        </div>`;
    } else if (esAdministrador) {
        menu = html`<div class="nav-section">
                <div class="nav-section-label">Inicio</div>
                ${navLink('#/dashboard', 'Resumen', 'resumen', routeIs('dashboard'))}
            </div>

            <div class="nav-section">
                <div class="nav-section-label">Operación</div>
                ${navLink('#/grupos', 'Grupos', 'grupos', routeIs('grupos.*'))}
                ${navLink('#/vigencias', 'Vigencias', 'vigencias', routeIs('vigencias.*'))}
            </div>

            <div class="nav-section">
                <div class="nav-section-label">Gestión</div>
                ${navLink('#/personas', 'Personal', 'personal', routeIs('personas.*'))}
                ${navLink('#/cursos', 'Cursos', 'cursos', routeIs('cursos.*'))}
                <div class="pisapp-submenu-cursos" aria-label="Opciones de cursos"
                    style="margin:3px 8px 11px 26px; padding-left:11px; border-left:2px solid rgba(255,255,255,.23);">
                    ${subLink('#/cursos', 'Catálogo de cursos', routeIs('cursos.index', 'cursos.create', 'cursos.show', 'cursos.edit'))}
                    ${subLink('#/cursos/operacion', 'Cursos programados y resultados', routeIs('cursos.operacion.*'))}
                </div>
                ${navLink('#/planes-formacion', 'Planes de formación', 'planes', routeIs('planes-formacion.*'))}
                ${navLink('#/instructores', 'Instructores', 'instructores', routeIs('instructores.*'))}
            </div>

            <div class="nav-section">
                <div class="nav-section-label">Consulta</div>
                ${navLink('#/reportes', 'Reportes', 'reportes', routeIs('reportes.*'))}
            </div>

            <div class="nav-section">
                <div class="nav-section-label">Configuración</div>
                ${navLink('#/configuracion', 'Configuración', 'configuracion', routeIs('configuracion.*'))}
            </div>`;
    } else {
        menu = html`<div class="nav-section">
            <div class="nav-section-label">Cuenta</div>
            <a href="#/login" class="nav-link">Iniciar sesión</a>
        </div>`;
    }

    return html`<aside class="sidebar" id="appSidebar" aria-label="Navegación principal">
        <a href="${esInstructor ? '#/portal-instructor' : '#/dashboard'}" class="sidebar-brand" aria-label="Ir al inicio de PISApp">
            <span class="brand-mark" aria-hidden="true">
                <span class="brand-mark-line"></span>
                <span class="brand-mark-text">PIS</span>
            </span>
            <span class="brand-copy">
                <strong>PISApp</strong>
                <small>Plataforma Integral de Seguridad</small>
            </span>
        </a>

        <div class="sidebar-context">
            <span class="sidebar-context-label">${esInstructor ? 'INSTRUCTOR' : 'AIFA'}</span>
            <span>${esInstructor ? 'Portal de capacitación' : 'Capacitación y seguridad aeroportuaria'}</span>
        </div>

        <nav class="menu">${menu}</nav>

        <div class="sidebar-footer">
            <span class="sidebar-footer-dot"></span>
            <span>Sistema interno PISApp</span>
        </div>
    </aside>`;
}

function userMenu() {
    const u = auth.user();
    if (!u) {
        return html`<a href="#/login" class="pisapp-login-link">Iniciar sesión</a>`;
    }
    const nombre = u.name || 'Usuario PISApp';
    return html`<details class="pisapp-user-menu">
        <summary class="pisapp-user-avatar" aria-label="Abrir menú de usuario: ${nombre}" title="${nombre}">${auth.inicial(nombre)}</summary>
        <div class="pisapp-user-dropdown">
            <div class="pisapp-user-name">${nombre}</div>
            <div class="pisapp-user-email">${u.email}</div>
            <div class="pisapp-user-role">${auth.rolEtiqueta()}</div>
            <div class="pisapp-user-divider"></div>
            <a href="#/mi-cuenta" class="pisapp-user-logout" style="color:#1f2937;text-decoration:none;margin-bottom:8px;">Cambiar contraseña</a>
            <button type="button" class="pisapp-user-logout" data-action="logout">Cerrar sesión</button>
        </div>
    </details>`;
}

const flashIcon = html`<div class="flash-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" /></svg></div>`;

export function flashBlock(messages = {}) {
    return html`${messages.success
        ? html`<div class="flash-message flash-success" role="status">${flashIcon}<div>${messages.success}</div></div>`
        : ''}${messages.error ? html`<div class="flash-message flash-error" role="alert"><div>${messages.error}</div></div>` : ''}`;
}

export function appLayout(content, { pageTitle = 'PISApp', flash = {} } = {}) {
    return html`<div class="app-shell">
        ${sidebar()}
        <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
        <section class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-button" id="sidebarToggle" aria-label="Abrir menú principal"
                        aria-controls="appSidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                    </button>
                    <div class="topbar-heading">
                        <div class="topbar-kicker">Sistema integral de capacitación</div>
                        <h1>${pageTitle}</h1>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="system-status" title="Plataforma operativa">
                        <span class="system-status-dot"></span>
                        Operación interna
                    </div>
                    ${userMenu()}
                </div>
            </header>
            <main class="page-content" id="main">
                <div class="content-shell">
                    <div id="flash-zone">${flashBlock(flash)}</div>
                    <div id="page">${content}</div>
                </div>
            </main>
        </section>
    </div>`;
}

export function guestLayout(content) {
    return html`<div class="login-page">${content}</div>`;
}

export function errorPage(status, message) {
    const titulos = {
        0: 'Sin conexión',
        401: 'Sesión expirada',
        403: 'Acceso no autorizado',
        404: 'No encontrado',
        500: 'Ocurrió un error',
    };
    return html`<div class="pisapp-error-page">
        <h2>${titulos[status] ?? 'Ocurrió un error'}</h2>
        <p>${message}</p>
        <a href="${auth.esInstructor() ? '#/portal-instructor' : '#/dashboard'}" class="btn btn-primary">Volver al inicio</a>
    </div>`;
}

// Comportamiento del menú lateral en móvil (public/js/pisapp-ui.js)
export function bindShell(onLogout) {
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');
    const sidebarEl = document.getElementById('appSidebar');
    if (!toggle || !backdrop || !sidebarEl) return;

    const setOpen = (open) => {
        document.body.classList.toggle('sidebar-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        backdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
    };

    toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('sidebar-open')));
    backdrop.addEventListener('click', () => setOpen(false));
    sidebarEl.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 980px)').matches) setOpen(false);
        });
    });

    document.querySelector('[data-action="logout"]')?.addEventListener('click', onLogout);
}

export function closeSidebar() {
    document.body.classList.remove('sidebar-open');
}
