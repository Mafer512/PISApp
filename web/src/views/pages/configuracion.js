// Configuración (pantalla nueva de la versión web). En Laravel estos datos se cargaban
// con seeders y artisan; aquí el administrador los mantiene desde el navegador:
// cuentas de acceso, duraciones por modalidad, niveles AVSEC, series de folios y consecutivos.
import { html, cls } from '../../lib/html.js';
import { from, run, rpc, fetchAll } from '../../lib/api.js';
import { bindForm, bindAction, Errors } from '../../lib/forms.js';
import { flash } from '../../lib/flash.js';
import { buildUrl, navigate } from '../../lib/router.js';
import { user } from '../../lib/session.js';
import { fecha, duracion } from '../../lib/format.js';
import { formErrors } from '../components/ui.js';
import css from '../../styles/configuracion.css?inline';

const SECCIONES = [
    ['usuarios', 'Usuarios'],
    ['duraciones', 'Duraciones de cursos'],
    ['avsec', 'Niveles AVSEC'],
    ['folios', 'Series de folios'],
    ['consecutivos', 'Consecutivos de grupo'],
];

const volver = (seccion, mensaje) => {
    flash('success', mensaje);
    navigate('/configuracion', { seccion });
};

// ---------------------------------------------------------------------
// Usuarios
// ---------------------------------------------------------------------
async function usuarios() {
    const [cuentas, instructores] = await Promise.all([
        run(from('users').select('id,name,email,rol,activo,created_at').order('name')),
        fetchAll(() => from('vista_instructores').select('id,nombre,user_id,activo').order('id')),
    ]);
    const porUsuario = new Map(instructores.filter((i) => i.user_id).map((i) => [i.user_id, i]));
    const libres = instructores.filter((i) => !i.user_id && i.activo).sort((a, b) => a.nombre.localeCompare(b.nombre));
    const yo = user()?.id;

    return html`
<div class="card">
    <h3 class="card-title">Registrar cuenta</h3>
    <p class="card-help">Las cuentas no se registran solas: el administrador las crea aquí con una contraseña inicial y la comunica a la persona, que después puede cambiarla en «Cambiar contraseña». Una cuenta de instructor solo ve sus cursos asignados en el Portal del Instructor.</p>
    <form data-crear-usuario autocomplete="off">
        ${formErrors()}
        <div class="grid">
            <div class="field"><label>Nombre</label><input type="text" name="name" maxlength="255" required></div>
            <div class="field"><label>Correo electrónico</label><input type="email" name="email" maxlength="255" required></div>
            <div class="field"><label>Contraseña inicial</label><input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"></div>
            <div class="field"><label>Rol</label>
                <select name="rol" data-rol><option value="administrador">Administrador</option><option value="instructor">Instructor</option></select></div>
            <div class="field" data-campo-instructor hidden><label>Instructor</label>
                <select name="instructor_id">
                    <option value="">Selecciona instructor</option>
                    ${libres.map((i) => html`<option value="${i.id}">${i.nombre}</option>`)}
                </select>
                ${libres.length ? '' : html`<div class="secondary" style="margin-top:6px">Todos los instructores activos ya tienen cuenta. Registra primero al instructor en el catálogo.</div>`}
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Crear cuenta</button></div>
    </form>
</div>
<div class="card">
    <h3 class="card-title">Cuentas registradas</h3>
    ${cuentas.length
        ? html`<div class="table-responsive"><table>
        <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Instructor vinculado</th><th>Estado</th><th>Alta</th><th>Acciones</th></tr></thead>
        <tbody>${cuentas.map((u) => {
            const inst = porUsuario.get(u.id);
            return html`<tr>
            <td><strong>${u.name}</strong>${u.id === yo ? html` <span class="secondary">(tú)</span>` : ''}</td>
            <td>${u.email}</td>
            <td><span class="badge badge-blue">${u.rol === 'instructor' ? 'Instructor' : 'Administrador'}</span></td>
            <td>${inst ? html`<a href="#/instructores/${inst.id}">${inst.nombre}</a>` : '—'}</td>
            <td>${u.activo ? html`<span class="badge badge-green">Activa</span>` : html`<span class="badge badge-gray">Inactiva</span>`}</td>
            <td>${fecha(u.created_at)}</td>
            <td><div class="inline-form">
                ${u.id === yo ? '' : html`<button type="button" class="btn btn-small ${u.activo ? 'btn-danger' : 'btn-secondary'}" data-estado-usuario="${u.id}" data-activo="${u.activo ? '0' : '1'}"
                    data-confirm="${u.activo ? `¿Desactivar la cuenta de ${u.name}? Ya no podrá iniciar sesión.` : `¿Activar la cuenta de ${u.name}?`}">${u.activo ? 'Desactivar' : 'Activar'}</button>`}
                <details><summary>Restablecer contraseña</summary>
                    <form class="inline-form" data-restablecer="${u.id}" style="margin-top:8px" autocomplete="off">
                        ${formErrors()}
                        <input type="password" name="password" minlength="8" maxlength="72" placeholder="Nueva contraseña" required autocomplete="new-password">
                        <button type="submit" class="btn btn-small btn-primary">Guardar</button>
                    </form>
                </details>
            </div></td>
        </tr>`;
        })}</tbody></table></div>`
        : html`<div class="empty-state">No hay cuentas registradas.</div>`}
</div>`;
}

function montarUsuarios(root) {
    const rol = root.querySelector('[data-rol]');
    const campo = root.querySelector('[data-campo-instructor]');
    rol?.addEventListener('change', () => { campo.hidden = rol.value !== 'instructor'; });
    bindForm(root.querySelector('[data-crear-usuario]'), async (d) => {
        await rpc('crear_usuario', {
            p_name: d.name ?? '',
            p_email: d.email ?? '',
            p_password: d.password ?? '',
            p_rol: d.rol,
            p_instructor_id: d.rol === 'instructor' && d.instructor_id ? Number(d.instructor_id) : null,
        });
        volver('usuarios', 'La cuenta fue creada correctamente.');
    });
    bindAction(root, '[data-estado-usuario]', async (b) => {
        await rpc('cambiar_estado_usuario', { p_id: Number(b.dataset.estadoUsuario), p_activo: b.dataset.activo === '1' });
        volver('usuarios', b.dataset.activo === '1' ? 'La cuenta fue activada correctamente.' : 'La cuenta fue desactivada correctamente.');
    });
    root.querySelectorAll('[data-restablecer]').forEach((form) => bindForm(form, async (d) => {
        await rpc('restablecer_contrasena', { p_id: Number(form.dataset.restablecer), p_password: d.password ?? '' });
        volver('usuarios', 'La contraseña fue restablecida correctamente.');
    }));
}

// ---------------------------------------------------------------------
// Duraciones (config/duraciones_capacitacion.php)
// ---------------------------------------------------------------------
async function duraciones() {
    const [cursos, modalidades, filas] = await Promise.all([
        run(from('cursos').select('id,codigo,nombre').eq('activo', true).order('nombre')),
        run(from('modalidades_capacitacion').select('id,nombre').eq('activo', true).order('id')),
        run(from('duraciones_capacitacion').select('id,curso_id,modalidad_capacitacion_id,minutos')),
    ]);
    const valor = (c, m) => filas.find((f) => f.curso_id === c && f.modalidad_capacitacion_id === m)?.minutos ?? '';
    return html`
<div class="card">
    <h3 class="card-title">Duración de cada curso por modalidad</h3>
    <p class="card-help">Minutos totales que deben sumar las sesiones de un curso programado. Sin duración no se puede guardar el horario ni asignar instructor. Usa múltiplos de 5 para que la propuesta automática de horarios funcione. Deja la casilla vacía para quitar la duración.</p>
    <form data-duraciones>
        ${formErrors()}
        <div class="table-responsive matrix"><table>
            <thead><tr><th>Curso</th>${modalidades.map((m) => html`<th>${m.nombre} (min)</th>`)}</tr></thead>
            <tbody>${cursos.map((c) => html`<tr>
                <td><strong>${c.nombre}</strong><div class="secondary">${c.codigo}</div></td>
                ${modalidades.map((m) => {
                    const v = valor(c.id, m.id);
                    return html`<td><input type="number" min="1" step="1" name="d[${c.id}][${m.id}]" value="${v}">
                        <span class="secondary" data-hhmm>${v ? `${duracion(Number(v))} h` : ''}</span></td>`;
                })}
            </tr>`)}</tbody>
        </table></div>
        <div class="actions"><button type="submit" class="btn btn-primary">Guardar duraciones</button></div>
    </form>
</div>`;
}

function montarDuraciones(root) {
    const form = root.querySelector('[data-duraciones]');
    if (!form) return;
    form.addEventListener('input', (e) => {
        const span = e.target.parentElement?.querySelector('[data-hhmm]');
        const n = Number.parseInt(e.target.value, 10);
        if (span) span.textContent = n > 0 ? `${duracion(n)} h` : '';
    });
    bindForm(form, async (d) => {
        const errores = new Errors();
        const existentes = await run(from('duraciones_capacitacion').select('id,curso_id,modalidad_capacitacion_id'));
        const guardar = [];
        const quitar = [];
        for (const [curso, porModalidad] of Object.entries(d.d ?? {})) {
            for (const [modalidad, texto] of Object.entries(porModalidad)) {
                const t = String(texto ?? '').trim();
                const actual = existentes.find((x) => x.curso_id === Number(curso) && x.modalidad_capacitacion_id === Number(modalidad));
                if (t === '') {
                    if (actual) quitar.push(actual.id);
                    continue;
                }
                if (!/^\d+$/.test(t) || Number(t) <= 0) {
                    errores.add(`d[${curso}][${modalidad}]`, 'Las duraciones deben ser minutos enteros mayores a 0.');
                    continue;
                }
                guardar.push({ curso_id: Number(curso), modalidad_capacitacion_id: Number(modalidad), minutos: Number(t) });
            }
        }
        errores.throwIfAny('No fue posible guardar las duraciones.');
        if (guardar.length) {
            await run(from('duraciones_capacitacion').upsert(guardar, { onConflict: 'modalidad_capacitacion_id,curso_id' }));
        }
        if (quitar.length) {
            await run(from('duraciones_capacitacion').delete().in('id', quitar));
        }
        volver('duraciones', 'Las duraciones fueron guardadas correctamente.');
    });
}

// ---------------------------------------------------------------------
// Niveles AVSEC y su relación con los cursos
// ---------------------------------------------------------------------
async function avsec() {
    const [niveles, cursos, relaciones] = await Promise.all([
        run(from('niveles_avsec').select('*').order('codigo')),
        run(from('cursos').select('id,codigo,nombre').eq('activo', true).order('nombre')),
        run(from('curso_nivel_avsec').select('id,curso_id,nivel_avsec_id,activo')),
    ]);
    const activos = niveles.filter((n) => n.activo);
    const marcado = (c, n) => relaciones.some((r) => r.curso_id === c && r.nivel_avsec_id === n && r.activo);
    return html`
<div class="notice">Un instructor solo es elegible para un curso si el curso tiene al menos un nivel AVSEC activo y el instructor tiene una certificación vigente de ese nivel (el código de la certificación debe coincidir con el código del nivel). Captura los niveles conforme al catálogo institucional; PISApp no los inventa.</div>
<div class="card">
    <h3 class="card-title">Niveles AVSEC</h3>
    <form data-nivel autocomplete="off">
        ${formErrors()}
        <div class="grid">
            <div class="field"><label>Código</label><input type="text" name="codigo" maxlength="50" required></div>
            <div class="field"><label>Nombre</label><input type="text" name="nombre" maxlength="180" required></div>
            <div class="field"><label>Numeral (opcional)</label><input type="text" name="numeral" maxlength="50"></div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Agregar nivel</button></div>
    </form>
    ${niveles.length
        ? html`<div class="table-responsive" style="margin-top:14px"><table>
        <thead><tr><th>Código</th><th>Nombre</th><th>Numeral</th><th>Estado</th><th></th></tr></thead>
        <tbody>${niveles.map((n) => html`<tr>
            <td><strong>${n.codigo}</strong></td><td>${n.nombre}</td><td>${n.numeral ?? '—'}</td>
            <td>${n.activo ? html`<span class="badge badge-green">Activo</span>` : html`<span class="badge badge-gray">Inactivo</span>`}</td>
            <td><button type="button" class="btn btn-small btn-secondary" data-nivel-estado="${n.id}" data-activo="${n.activo ? '0' : '1'}">${n.activo ? 'Desactivar' : 'Activar'}</button></td>
        </tr>`)}</tbody></table></div>`
        : html`<div class="empty-state">Todavía no hay niveles AVSEC registrados.</div>`}
</div>
<div class="card">
    <h3 class="card-title">Niveles AVSEC de cada curso</h3>
    ${activos.length && cursos.length
        ? html`<form data-curso-nivel>
        ${formErrors()}
        <div class="table-responsive"><table>
            <thead><tr><th>Curso</th>${activos.map((n) => html`<th style="text-align:center">${n.codigo}</th>`)}</tr></thead>
            <tbody>${cursos.map((c) => html`<tr>
                <td><strong>${c.nombre}</strong><div class="secondary">${c.codigo}</div></td>
                ${activos.map((n) => html`<td style="text-align:center"><input type="checkbox" name="r[]" value="${c.id}:${n.id}"${marcado(c.id, n.id) ? ' checked' : ''}></td>`)}
            </tr>`)}</tbody>
        </table></div>
        <div class="actions"><button type="submit" class="btn btn-primary">Guardar relación</button></div>
    </form>`
        : html`<div class="empty-state">Registra al menos un nivel AVSEC activo para asignarlo a los cursos.</div>`}
</div>`;
}

function montarAvsec(root) {
    bindForm(root.querySelector('[data-nivel]'), async (d) => {
        const errores = new Errors();
        const codigo = String(d.codigo ?? '').trim().toUpperCase();
        const nombre = String(d.nombre ?? '').trim();
        if (!codigo) errores.add('codigo', 'El código es obligatorio.');
        if (!nombre) errores.add('nombre', 'El nombre es obligatorio.');
        errores.throwIfAny('No fue posible guardar el nivel AVSEC.');
        await run(from('niveles_avsec').insert({ codigo, nombre, numeral: String(d.numeral ?? '').trim() || null, activo: true }));
        volver('avsec', 'El nivel AVSEC fue registrado correctamente.');
    });
    bindAction(root, '[data-nivel-estado]', async (b) => {
        await run(from('niveles_avsec').update({ activo: b.dataset.activo === '1' }).eq('id', Number(b.dataset.nivelEstado)));
        volver('avsec', 'El nivel AVSEC fue actualizado correctamente.');
    });
    bindForm(root.querySelector('[data-curso-nivel]'), async (d, { form }) => {
        const marcados = new Set(d.r ?? []);
        const todos = [...form.querySelectorAll('input[name="r[]"]')].map((i) => i.value);
        const filas = todos.map((par) => {
            const [curso, nivel] = par.split(':').map(Number);
            return { curso_id: curso, nivel_avsec_id: nivel, activo: marcados.has(par) };
        });
        const existentes = await run(from('curso_nivel_avsec').select('curso_id,nivel_avsec_id'));
        // Solo se escriben las marcas nuevas y las relaciones existentes (no se crean filas inactivas)
        const escribir = filas.filter((f) => f.activo || existentes.some((e) => e.curso_id === f.curso_id && e.nivel_avsec_id === f.nivel_avsec_id));
        if (escribir.length) {
            await run(from('curso_nivel_avsec').upsert(escribir, { onConflict: 'curso_id,nivel_avsec_id' }));
        }
        volver('avsec', 'Los niveles AVSEC de los cursos fueron actualizados correctamente.');
    });
}

// ---------------------------------------------------------------------
// Series de folios del ANEXO E
// ---------------------------------------------------------------------
function formularioSerie(serie, modalidades) {
    const anio = serie?.anio ?? new Date().getFullYear();
    return html`<form data-serie="${serie?.id ?? ''}" autocomplete="off">
    ${formErrors()}
    <div class="grid">
        <div class="field"><label>Modalidad</label><select name="modalidad_capacitacion_id" required>
            <option value="">Selecciona</option>
            ${modalidades.map((m) => html`<option value="${m.id}"${serie?.modalidad_capacitacion_id === m.id ? ' selected' : ''}>${m.nombre}</option>`)}
        </select></div>
        <div class="field"><label>Año</label><input type="number" name="anio" min="2000" max="2100" value="${anio}" required></div>
        <div class="field"><label>Prefijo</label><input type="text" name="prefijo" maxlength="20" value="${serie?.prefijo ?? 'AIFA'}" required></div>
        <div class="field"><label>Sigla</label><input type="text" name="sigla" maxlength="10" value="${serie?.sigla ?? ''}" placeholder="INI / REC" required></div>
        <div class="field"><label>Sufijo</label><input type="text" name="sufijo" maxlength="20" value="${serie?.sufijo ?? 'MEX'}" required></div>
        <div class="field"><label>Último número usado</label><input type="number" name="ultimo_numero" min="0" value="${serie?.ultimo_numero ?? 0}" required></div>
        <div class="field"><label>Estado</label><select name="activo">
            <option value="1"${serie?.activo === false ? '' : ' selected'}>Activa</option>
            <option value="0"${serie?.activo === false ? ' selected' : ''}>Inactiva</option>
        </select></div>
    </div>
    <div class="actions"><button type="submit" class="btn btn-primary">${serie ? 'Guardar cambios' : 'Agregar serie'}</button></div>
</form>`;
}

async function folios() {
    const [series, modalidades] = await Promise.all([
        run(from('serie_folios').select('*').order('anio', { ascending: false }).order('modalidad_capacitacion_id')),
        run(from('modalidades_capacitacion').select('id,nombre').order('id')),
    ]);
    const nombreModalidad = (id) => modalidades.find((m) => m.id === id)?.nombre ?? '—';
    const ejemplo = (s) => `${s.prefijo}/${s.ultimo_numero + 1}/${s.sigla}/ddmmaaaa/${s.sufijo}`;
    return html`
<div class="card">
    <h3 class="card-title">Nueva serie</h3>
    <p class="card-help">Cada modalidad necesita una serie activa por año para confirmar folios del ANEXO E. El folio se forma como PREFIJO/número/SIGLA/fecha de inicio (ddmmaaaa)/SUFIJO.</p>
    ${formularioSerie(null, modalidades)}
</div>
<div class="card">
    <h3 class="card-title">Series registradas</h3>
    ${series.length
        ? html`<div class="table-responsive"><table>
        <thead><tr><th>Año</th><th>Modalidad</th><th>Siguiente folio</th><th>Último número</th><th>Estado</th><th></th></tr></thead>
        <tbody>${series.map((s) => html`<tr>
            <td><strong>${s.anio}</strong></td>
            <td>${nombreModalidad(s.modalidad_capacitacion_id)}</td>
            <td><code>${ejemplo(s)}</code></td>
            <td>${s.ultimo_numero}</td>
            <td>${s.activo ? html`<span class="badge badge-green">Activa</span>` : html`<span class="badge badge-gray">Inactiva</span>`}</td>
            <td><details><summary>Editar</summary><div style="margin-top:10px;min-width:520px">${formularioSerie(s, modalidades)}</div></details></td>
        </tr>`)}</tbody></table></div>`
        : html`<div class="empty-state">No hay series de folios registradas.</div>`}
</div>`;
}

function montarFolios(root) {
    root.querySelectorAll('[data-serie]').forEach((form) => bindForm(form, async (d) => {
        const id = form.dataset.serie ? Number(form.dataset.serie) : null;
        await rpc('guardar_serie_folio', { p_id: id, p_datos: d });
        volver('folios', id ? 'La serie de folios fue actualizada correctamente.' : 'La serie de folios fue registrada correctamente.');
    }));
}

// ---------------------------------------------------------------------
// Consecutivos de código de grupo
// ---------------------------------------------------------------------
async function consecutivos() {
    const [filas, siguientes] = await Promise.all([
        run(from('consecutivos_grupo').select('*').in('id', [2, 3]).order('id')),
        rpc('codigos_grupo_siguientes'),
    ]);
    const etiqueta = { 2: 'Recurrente (REC)', 3: 'Inicial (INI)' };
    const siguiente = (id) => (id === 2 ? siguientes?.RECURRENTE : siguientes?.INICIAL);
    return html`
<div class="card narrow">
    <h3 class="card-title">Consecutivos de código de grupo</h3>
    <p class="card-help">El código de un grupo nuevo se forma como AIFA/número/REC o INI/fecha de creación/NLU. Ajusta el último número solo para continuar la numeración institucional; PISApp no reutiliza códigos existentes.</p>
    ${filas.length
        ? filas.map((c) => html`<form class="inline-form" data-consecutivo="${c.id}" style="margin-bottom:14px">
            ${formErrors()}
            <div style="flex:1 1 200px"><strong>${etiqueta[c.id] ?? `Contador ${c.id}`}</strong>
                ${siguiente(c.id) ? html`<div class="secondary">Siguiente: ${siguiente(c.id)}</div>` : ''}</div>
            <input type="number" name="ultimo_numero" min="0" value="${c.ultimo_numero ?? 0}" required>
            <button type="submit" class="btn btn-small btn-primary">Guardar</button>
        </form>`)
        : html`<div class="empty-state">No existen los contadores 2 (REC) y 3 (INI). Ejecuta supabase/seed.sql.</div>`}
</div>`;
}

function montarConsecutivos(root) {
    root.querySelectorAll('[data-consecutivo]').forEach((form) => bindForm(form, async (d) => {
        await rpc('guardar_consecutivo_grupo', { p_id: Number(form.dataset.consecutivo), p_ultimo: Number.parseInt(d.ultimo_numero, 10) });
        volver('consecutivos', 'El consecutivo fue actualizado correctamente.');
    }));
}

const VISTAS = {
    usuarios: [usuarios, montarUsuarios],
    duraciones: [duraciones, montarDuraciones],
    avsec: [avsec, montarAvsec],
    folios: [folios, montarFolios],
    consecutivos: [consecutivos, montarConsecutivos],
};

export default {
    name: 'configuracion.index',
    title: 'Configuración',
    pageTitle: 'Configuración',
    role: 'admin',
    css,

    async render({ query }) {
        const seccion = VISTAS[query.seccion] ? query.seccion : 'usuarios';
        const contenido = await VISTAS[seccion][0]();
        return html`
<div class="config-page">
    <div class="page-header">
        <h2>Configuración</h2>
        <p>Cuentas de acceso y catálogos que usa PISApp para programar grupos, asignar instructores y foliar documentos.</p>
    </div>
    <nav class="tabs" aria-label="Secciones de configuración">
        ${SECCIONES.map(([clave, etiqueta]) => html`<a href="${buildUrl('/configuracion', { seccion: clave })}" class="${cls('tab', clave === seccion && 'active')}">${etiqueta}</a>`)}
    </nav>
    ${contenido}
</div>`;
    },

    mount(root, { query }) {
        const seccion = VISTAS[query.seccion] ? query.seccion : 'usuarios';
        VISTAS[seccion][1](root);
    },
};
