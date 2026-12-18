// Punto de entrada — equivalente a routes/web.php + middleware auth / rol:administrador
// Estilos base (antes public/css): pasan por Vite para llevar hash en el nombre y no quedar en caché
import './styles/pisapp-ui.css';
import './app.css';
import { isConfigured } from './config.js';
import { supabase } from './lib/supabase.js';
import * as router from './lib/router.js';
import { isAuthenticated, clearSession, esAdministrador, esInstructor, homePath } from './lib/session.js';
import { toApiError } from './lib/api.js';
import { flash, takeFlash } from './lib/flash.js';
import { html } from './lib/html.js';
import { bootstrap, logout } from './services/authService.js';
import { appLayout, guestLayout, errorPage, bindShell, closeSidebar } from './views/layout/appLayout.js';
import { loadingBlock } from './views/components/ui.js';
import setupPage from './views/pages/setup.js';

const app = document.getElementById('app');
let renderToken = 0;

// Estilos propios de cada vista (equivalente a @push('styles')): solo viven mientras la vista está abierta
function setPageStyle(css = '') {
    let style = document.getElementById('page-style');
    if (!style) {
        style = document.createElement('style');
        style.id = 'page-style';
        document.head.appendChild(style);
    }
    style.textContent = css;
}

function mount(content) {
    app.innerHTML = String(content);
    const main = document.getElementById('main');
    if (main) main.scrollTop = 0;
    window.scrollTo(0, 0);
}

async function onLogout() {
    await logout();
    router.navigate('/login');
}

async function show(page, ctx) {
    const token = ++renderToken;
    router.setActive(page.name);
    closeSidebar();
    document.title = page.title ? `${page.title} · PISApp` : 'PISApp';

    if (page.guest) {
        setPageStyle(page.css || '');
        mount(guestLayout(await page.render(ctx)));
        page.mount?.(app, ctx);
        return;
    }

    if (!isAuthenticated()) {
        router.navigate('/login');
        return;
    }

    // middleware rol:administrador / Portal del Instructor
    if (page.role === 'admin' && !esAdministrador()) {
        if (esInstructor()) {
            router.navigate('/portal-instructor');
            return;
        }
        mount(appLayout(errorPage(403, 'No tienes autorización para acceder a esta sección.')));
        bindShell(onLogout);
        return;
    }
    if (page.role === 'instructor' && !esInstructor()) {
        mount(appLayout(errorPage(403, 'Esta sección corresponde al Portal del Instructor.')));
        bindShell(onLogout);
        return;
    }

    const messages = takeFlash();
    if (!page.bare) {
        mount(appLayout(loadingBlock(), { pageTitle: page.pageTitle || page.title || 'PISApp' }));
        bindShell(onLogout);
    } else {
        mount(loadingBlock());
    }

    let content;
    let failed = false;
    try {
        content = await page.render(ctx, messages);
    } catch (e) {
        const err = toApiError(e);
        if (err.status === 401) {
            clearSession();
            await supabase.auth.signOut();
            flash('login_error', err.message);
            router.navigate('/login');
            return;
        }
        failed = true;
        content = errorPage(err.status === 422 ? 500 : err.status, err.message);
    }

    if (token !== renderToken) return;
    if (content === null) return; // la vista ya redirigió

    setPageStyle(failed ? '' : page.css || '');
    if (page.bare && !failed) {
        mount(content);
    } else {
        mount(appLayout(content, { pageTitle: page.pageTitle || page.title || 'PISApp', flash: messages }));
        bindShell(onLogout);
    }
    if (!failed) {
        try {
            page.mount?.(document.getElementById('page') || app, ctx);
        } catch (e) {
            console.error(e);
        }
    }
}

// Carga diferida de cada vista (un archivo JS por pantalla)
const lazy = (loader) => async (ctx) => {
    const module = await loader();
    return show(module.default, ctx);
};

function registerRoutes() {
    router.route('/login', lazy(() => import('./views/pages/login.js')), 'login');
    router.route('/mi-cuenta', lazy(() => import('./views/pages/miCuenta.js')), 'mi-cuenta');

    // Administración
    router.route('/dashboard', lazy(() => import('./views/pages/dashboard.js')), 'dashboard');

    router.route('/personas', lazy(() => import('./views/pages/personas/index.js')), 'personas.index');
    router.route('/personas/crear', lazy(() => import('./views/pages/personas/create.js')), 'personas.create');
    router.route('/personas/:id/editar', lazy(() => import('./views/pages/personas/edit.js')), 'personas.edit');
    router.route('/personas/:id', lazy(() => import('./views/pages/personas/show.js')), 'personas.show');

    router.route('/cursos', lazy(() => import('./views/pages/cursos/index.js')), 'cursos.index');
    router.route('/cursos/crear', lazy(() => import('./views/pages/cursos/create.js')), 'cursos.create');
    router.route('/cursos/operacion', lazy(() => import('./views/pages/cursos/operacion.js')), 'cursos.operacion.index');
    router.route('/cursos/:id/editar', lazy(() => import('./views/pages/cursos/edit.js')), 'cursos.edit');
    router.route('/cursos/:id', lazy(() => import('./views/pages/cursos/show.js')), 'cursos.show');

    router.route('/planes-formacion', lazy(() => import('./views/pages/planes/index.js')), 'planes-formacion.index');
    router.route('/planes-formacion/crear', lazy(() => import('./views/pages/planes/create.js')), 'planes-formacion.create');
    router.route('/planes-formacion/:id/editar', lazy(() => import('./views/pages/planes/edit.js')), 'planes-formacion.edit');
    router.route('/planes-formacion/:id', lazy(() => import('./views/pages/planes/show.js')), 'planes-formacion.show');

    router.route('/instructores', lazy(() => import('./views/pages/instructores/index.js')), 'instructores.index');
    router.route('/instructores/crear', lazy(() => import('./views/pages/instructores/create.js')), 'instructores.create');
    router.route('/instructores/:id/editar', lazy(() => import('./views/pages/instructores/edit.js')), 'instructores.edit');
    router.route('/instructores/:id', lazy(() => import('./views/pages/instructores/show.js')), 'instructores.show');

    router.route('/grupos', lazy(() => import('./views/pages/grupos/index.js')), 'grupos.index');
    router.route('/grupos/crear', lazy(() => import('./views/pages/grupos/create.js')), 'grupos.create');
    router.route('/grupos/:id/cursos', lazy(() => import('./views/pages/grupos/cursos.js')), 'cursos.operacion.grupo');
    router.route('/grupos/:id', lazy(() => import('./views/pages/grupos/show.js')), 'grupos.show');

    router.route('/cursos-programados/:id/lista-asistencia', lazy(() => import('./views/pages/listas/preview.js')), 'listas-asistencia.preview');
    router.route('/cursos-programados/:id/lista-asistencia/pdf', lazy(() => import('./views/pages/listas/pdf.js')), 'listas-asistencia.pdf');
    router.route('/cursos-programados/:id/comunicado', lazy(() => import('./views/pages/listas/comunicado.js')), 'listas-asistencia.comunicado');
    router.route('/cursos-programados/:id/lista-vertical', lazy(() => import('./views/pages/listas/vertical.js')), 'listas-asistencia.lista-vertical');
    router.route('/constancias/:id', lazy(() => import('./views/pages/constancias/show.js')), 'constancias.show');

    router.route('/vigencias', lazy(() => import('./views/pages/vigencias.js')), 'vigencias.index');
    router.route('/reportes', lazy(() => import('./views/pages/reportes.js')), 'reportes.index');
    router.route('/configuracion', lazy(() => import('./views/pages/configuracion.js')), 'configuracion.index');

    // Portal del Instructor
    router.route('/portal-instructor', lazy(() => import('./views/pages/portal/index.js')), 'portal-instructor.index');
    router.route('/portal-instructor/cursos/:id', lazy(() => import('./views/pages/portal/show.js')), 'portal-instructor.show');

    router.route('/', () => router.navigate(isAuthenticated() ? homePath() : '/login'));
    router.fallback(() =>
        show({ name: 'error', title: 'No encontrado', render: async () => errorPage(404, 'La página solicitada no existe.') }, {})
    );
}

async function boot() {
    if (!isConfigured()) {
        mount(guestLayout(await setupPage.render()));
        return;
    }

    try {
        await bootstrap();
    } catch (e) {
        flash('login_error', toApiError(e).message);
    }

    supabase.auth.onAuthStateChange((event) => {
        if (event === 'SIGNED_OUT') {
            clearSession();
            if (router.current().path !== '/login') {
                router.navigate('/login');
            }
        }
    });

    registerRoutes();
    await router.start();
}

boot().catch((e) => {
    app.innerHTML = String(html`<div class="pisapp-error-page"><h2>No fue posible iniciar PISApp</h2><p>${e.message}</p></div>`);
});
