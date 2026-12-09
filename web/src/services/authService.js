// Autenticación (AuthController) sobre Supabase Auth
import { supabase, setRemember } from '../lib/supabase.js';
import { rpc, ApiError } from '../lib/api.js';
import { setSession, clearSession } from '../lib/session.js';

export const CUENTA_DESACTIVADA = 'Esta cuenta se encuentra desactivada.';

// Carga el perfil del usuario autenticado (auth()->user())
export async function bootstrap() {
    const { data } = await supabase.auth.getSession();
    if (!data.session) {
        clearSession();
        return null;
    }

    const boot = await rpc('app_bootstrap');
    if (!boot) {
        await supabase.auth.signOut();
        clearSession();
        throw new ApiError('La cuenta no tiene un perfil asignado en PISApp. Contacta al administrador.', 403);
    }
    if (!boot.user?.activo) {
        await supabase.auth.signOut();
        clearSession();
        throw new ApiError(CUENTA_DESACTIVADA, 403);
    }
    if (boot.es_instructor && !boot.puede_acceder) {
        await supabase.auth.signOut();
        clearSession();
        throw new ApiError('La cuenta no tiene un instructor activo asociado.', 403);
    }
    if (!boot.puede_acceder) {
        await supabase.auth.signOut();
        clearSession();
        throw new ApiError('La cuenta no tiene un rol válido para acceder a PISApp.', 403);
    }

    setSession(boot);
    return boot;
}

export async function login(email, password, remember) {
    const correo = String(email || '').trim();
    if (!correo) {
        throw new ApiError('Captura tu correo electrónico.');
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
        throw new ApiError('Captura un correo electrónico válido.');
    }
    if (!password) {
        throw new ApiError('Captura tu contraseña.');
    }

    setRemember(Boolean(remember));
    const { error } = await supabase.auth.signInWithPassword({ email: correo.toLowerCase(), password });

    if (error) {
        const msg = String(error.message || '');
        if (/banned/i.test(msg) || error.code === 'user_banned') {
            throw new ApiError(CUENTA_DESACTIVADA, 403);
        }
        if (error.status === 429 || /rate limit|too many/i.test(msg)) {
            throw new ApiError('Demasiados intentos de acceso. Intenta de nuevo en unos minutos.', 429);
        }
        if (/Failed to fetch|NetworkError|Load failed/i.test(msg)) {
            throw new ApiError('No fue posible comunicarse con el servidor. Revisa tu conexión.', 0);
        }
        throw new ApiError('El correo electrónico o la contraseña no son correctos.', 422);
    }

    return bootstrap();
}

export async function logout() {
    await supabase.auth.signOut();
    clearSession();
}

// Cambio de contraseña del propio usuario (verifica la contraseña actual)
export async function cambiarContrasena(actual, nueva) {
    return rpc('cambiar_mi_contrasena', { p_actual: actual, p_nueva: nueva });
}
