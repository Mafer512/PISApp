// Configuración en tiempo de ejecución (alternativa a las variables de GitHub Actions).
// Las variables VITE_SUPABASE_URL / VITE_SUPABASE_ANON_KEY tienen prioridad si existen.
// La clave publicable (anon) de Supabase es pública por diseño: la seguridad la aplican las reglas RLS.
// Nunca coloque aquí la clave secreta (sb_secret_...) ni la service_role.
window.PISAPP_CONFIG = window.PISAPP_CONFIG || {
    supabaseUrl: 'https://wpzxyvqezipikfxkamzx.supabase.co',
    supabaseAnonKey: 'sb_publishable_YeAr53WBPeCWrNgOSt-BqA_EFc92iDh',
};
