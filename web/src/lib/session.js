// Usuario autenticado (equivalente a auth()->user() + App\Models\User)

const state = {
    user: null,
    esAdministrador: false,
    esInstructor: false,
    instructor: null,
    puedeAcceder: false,
};

export function setSession(boot) {
    state.user = boot?.user ?? null;
    state.esAdministrador = Boolean(boot?.es_administrador);
    state.esInstructor = Boolean(boot?.es_instructor);
    state.instructor = boot?.instructor ?? null;
    state.puedeAcceder = Boolean(boot?.puede_acceder);
}

export const clearSession = () => setSession(null);

export const user = () => state.user;
export const isAuthenticated = () => Boolean(state.user?.id) && state.puedeAcceder;
export const esAdministrador = () => state.esAdministrador;
export const esInstructor = () => state.esInstructor;
export const instructor = () => state.instructor;

export function rolEtiqueta() {
    if (state.esAdministrador) return 'Administrador';
    if (state.esInstructor) return 'Instructor';
    return 'Usuario';
}

export function inicial(name = state.user?.name ?? '') {
    const limpio = String(name || 'Usuario PISApp').trim();
    return limpio.charAt(0).toUpperCase();
}

// Ruta de inicio según el rol (AuthController@showLogin)
export const homePath = () => (state.esInstructor ? '/portal-instructor' : '/dashboard');
