// Configuración de la aplicación (equivalente a config/app.php, config/pisapp.php y .env)
// (las comprobaciones permiten importar este módulo en las pruebas de Node)
const runtime = (typeof window !== 'undefined' && window.PISAPP_CONFIG) || {};
const env = import.meta.env ?? {};

export const config = {
    appName: 'PISApp',
    timezone: 'America/Mexico_City',
    locale: 'es-MX',
    supabaseUrl: env.VITE_SUPABASE_URL || runtime.supabaseUrl || '',
    supabaseAnonKey: env.VITE_SUPABASE_ANON_KEY || runtime.supabaseAnonKey || '',
    // config('pisapp.dias_proximo_vencer')
    diasProximoVencer: 30,
    bucketArchivos: 'archivos',
};

export const isConfigured = () => Boolean(config.supabaseUrl && config.supabaseAnonKey);
