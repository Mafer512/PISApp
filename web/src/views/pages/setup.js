// Pantalla mostrada cuando la app se publicó sin configurar Supabase
import { html } from '../../lib/html.js';

export default {
    name: 'setup',
    guest: true,
    async render() {
        return html`<div class="login-wrapper" style="max-width:560px">
            <div class="login-card pisapp-setup">
                <div class="brand">
                    <h1>PISApp</h1>
                    <p>Falta configurar la conexión a Supabase</p>
                </div>
                <p style="font-size:13px;color:#4b5563;line-height:1.6">
                    La aplicación se publicó sin la URL ni la clave pública (<code>anon key</code>) del proyecto de Supabase.
                </p>
                <ol>
                    <li>En GitHub, abre <strong>Settings → Secrets and variables → Actions → Variables</strong>.</li>
                    <li>Crea <code>SUPABASE_URL</code> y <code>SUPABASE_ANON_KEY</code> con los datos de <strong>Project Settings → API</strong> de Supabase.</li>
                    <li>Vuelve a ejecutar el flujo <strong>Publicar PISApp en GitHub Pages</strong> desde la pestaña <strong>Actions</strong>.</li>
                </ol>
                <p style="font-size:12px;color:#6b7280">Alternativa: edita <code>config.js</code> en la raíz del sitio publicado.</p>
            </div>
        </div>`;
    },
};
