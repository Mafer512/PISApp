// resources/views/planes-formacion/_form.blade.php + Store/UpdatePlanFormacionRequest
import { html, sel, chk } from '../../../lib/html.js';
import { from, run, rpc } from '../../../lib/api.js';
import { Errors, str, int, num, bool } from '../../../lib/forms.js';

export async function catalogos(plan = null) {
    const actual = (q, id) => (id ? q.or(`activo.eq.true,id.eq.${Number(id)}`) : q.eq('activo', true));
    const idsCursos = (plan?.cursos ?? []).map((c) => Number(c.curso_id)).filter(Boolean);
    let qCursos = from('cursos').select('id, codigo, nombre, duracion_horas, duracion_dias, activo, tipo:tipos_curso(nombre)');
    qCursos = idsCursos.length ? qCursos.or(`activo.eq.true,id.in.(${idsCursos.join(',')})`) : qCursos.eq('activo', true);
    const [perfiles, modalidades, cursos] = await Promise.all([
        run(actual(from('perfiles').select('id, nombre'), plan?.perfil_id).order('nivel_jerarquia').order('nombre')),
        run(actual(from('modalidades_capacitacion').select('id, nombre'), plan?.modalidad_capacitacion_id).order('nombre')),
        run(qCursos.order('nombre')),
    ]);
    return { perfiles, modalidades, cursos };
}

const FILA_NUEVA = { curso_id: '', orden: 1, dia_habil_inicio: 1, duracion_dias_habiles: '', duracion_horas: '', obligatorio: true, observaciones: '' };

function filaCurso(cat, fila, indice) {
    const n = `cursos[${indice}]`;
    return html`<div class="course-row" data-index="${indice}">
    <div class="course-row-header">
        <strong>Curso <span class="course-number">${indice + 1}</span></strong>
        <button type="button" class="remove-course">Quitar</button>
    </div>
    <div class="course-grid">
        <div class="form-group course-select-group">
            <label>Curso *</label>
            <select name="${n}[curso_id]" class="curso-select" required>
                <option value="">Selecciona un curso</option>
                ${cat.cursos.map((c) => html`<option value="${c.id}" data-horas="${c.duracion_horas ?? ''}" data-dias="${c.duracion_dias ?? ''}"
                    ${sel(String(fila.curso_id ?? '') === String(c.id))}>${c.codigo} - ${c.nombre}${c.tipo ? ` (${c.tipo.nombre})` : ''}</option>`)}
            </select>
        </div>
        <div class="form-group"><label>Orden *</label>
            <input type="number" name="${n}[orden]" class="curso-orden" min="1" value="${fila.orden ?? indice + 1}" required></div>
        <div class="form-group"><label>Día hábil de inicio</label>
            <input type="number" name="${n}[dia_habil_inicio]" class="curso-dia" min="1" value="${fila.dia_habil_inicio ?? ''}"></div>
        <div class="form-group"><label>Duración días hábiles</label>
            <input type="number" name="${n}[duracion_dias_habiles]" class="curso-dias" min="0.5" step="0.5" value="${fila.duracion_dias_habiles ?? ''}"></div>
        <div class="form-group"><label>Duración horas</label>
            <input type="number" name="${n}[duracion_horas]" class="curso-horas" min="0.01" step="0.01" value="${fila.duracion_horas ?? ''}"></div>
        <div class="form-group checkbox-group course-required">
            <input type="hidden" name="${n}[obligatorio]" value="0">
            <input type="checkbox" name="${n}[obligatorio]" value="1"${chk(fila.obligatorio ?? true)}>
            <label>Curso obligatorio</label>
        </div>
    </div>
    <div class="form-group full-width"><label>Observaciones del curso</label>
        <input type="text" name="${n}[observaciones]" maxlength="255" value="${fila.observaciones ?? ''}" placeholder="Observaciones opcionales"></div>
</div>`;
}

export function campos(cat, plan = null) {
    const v = plan ?? { cupo_minimo: 1, cupo_maximo: 25 };
    const filas = plan?.cursos?.length ? [...plan.cursos].sort((a, b) => a.orden - b.orden) : [FILA_NUEVA];
    const opciones = (items, actual, vacio) =>
        html`<option value="">${vacio}</option>${items.map((i) => html`<option value="${i.id}"${sel(String(i.id) === String(actual ?? ''))}>${i.nombre}</option>`)}`;
    return html`
<div data-form-errors></div>
<div class="form-grid">
    <div class="form-group"><label for="codigo">Código *</label>
        <input type="text" id="codigo" name="codigo" maxlength="50" value="${v.codigo ?? ''}" required></div>
    <div class="form-group"><label for="nombre">Nombre del plan *</label>
        <input type="text" id="nombre" name="nombre" maxlength="150" value="${v.nombre ?? ''}" required></div>
    <div class="form-group"><label for="perfil_id">Perfil *</label>
        <select id="perfil_id" name="perfil_id" required>${opciones(cat.perfiles, v.perfil_id, 'Selecciona un perfil')}</select></div>
    <div class="form-group"><label for="modalidad_capacitacion_id">Modalidad de capacitación *</label>
        <select id="modalidad_capacitacion_id" name="modalidad_capacitacion_id" required>${opciones(cat.modalidades, v.modalidad_capacitacion_id, 'Selecciona una modalidad')}</select></div>
    <div class="form-group"><label for="version">Versión</label>
        <input type="text" id="version" name="version" maxlength="30" placeholder="Ej. 2026.1" value="${v.version ?? ''}"></div>
    <div class="form-group"><label for="cupo_minimo">Cupo mínimo *</label>
        <input type="number" id="cupo_minimo" name="cupo_minimo" min="1" max="25" value="${v.cupo_minimo ?? 1}" required></div>
    <div class="form-group"><label for="cupo_maximo">Cupo máximo *</label>
        <input type="number" id="cupo_maximo" name="cupo_maximo" min="1" max="25" value="${v.cupo_maximo ?? 25}" required></div>
</div>
<div class="form-group full-width"><label for="descripcion">Descripción</label>
    <textarea id="descripcion" name="descripcion" rows="3" maxlength="255">${v.descripcion ?? ''}</textarea></div>
${plan
    ? html`<div class="form-group checkbox-group">
        <input type="checkbox" id="activo" name="activo" value="1"${chk(plan.activo)}>
        <label for="activo">Plan activo</label>
    </div>`
    : ''}
<div class="courses-section">
    <div class="courses-header">
        <div><h3>Cursos del plan</h3><p>Define el orden y la programación académica de los cursos que forman parte del plan.</p></div>
        <button type="button" id="agregar-curso" class="btn btn-secondary">Agregar curso</button>
    </div>
    <div id="lista-cursos" class="courses-list">${filas.map((f, i) => filaCurso(cat, f, i))}</div>
</div>`;
}

// Script de _form.blade.php: agregar, quitar y renumerar cursos
export function montarFilas(root) {
    const lista = root.querySelector('#lista-cursos');
    const agregar = root.querySelector('#agregar-curso');

    function renumerar() {
        lista.querySelectorAll('.course-row').forEach((fila, indice) => {
            fila.dataset.index = indice;
            fila.querySelector('.course-number').textContent = indice + 1;
            fila.querySelectorAll('input, select').forEach((campo) => {
                if (campo.name) campo.name = campo.name.replace(/cursos\[\d+\]/, `cursos[${indice}]`);
            });
            fila.querySelector('.curso-orden').value = indice + 1;
        });
    }

    function vincular(fila) {
        fila.querySelector('.remove-course').addEventListener('click', () => {
            if (lista.querySelectorAll('.course-row').length <= 1) {
                window.alert('El plan debe contener al menos un curso.');
                return;
            }
            fila.remove();
            renumerar();
        });
        const select = fila.querySelector('.curso-select');
        select.addEventListener('change', () => {
            const opcion = select.options[select.selectedIndex];
            const horas = fila.querySelector('.curso-horas');
            const dias = fila.querySelector('.curso-dias');
            if (!horas.value && opcion?.dataset.horas) horas.value = opcion.dataset.horas;
            if (!dias.value && opcion?.dataset.dias) dias.value = opcion.dataset.dias;
        });
    }

    lista.querySelectorAll('.course-row').forEach(vincular);
    agregar.addEventListener('click', () => {
        const nueva = lista.querySelector('.course-row').cloneNode(true);
        nueva.querySelectorAll('input, select').forEach((campo) => {
            if (campo.type === 'hidden') return;
            if (campo.type === 'checkbox') campo.checked = true;
            else campo.value = '';
        });
        lista.appendChild(nueva);
        vincular(nueva);
        renumerar();
        nueva.querySelector('.curso-dia').value = 1;
    });
    renumerar();
}

// Validación (prepareForValidation + rules + messages) y guardado transaccional
export async function guardar(d, planId = null) {
    const e = new Errors();
    const plan = {
        codigo: String(d.codigo ?? '').trim().toUpperCase(),
        nombre: String(d.nombre ?? '').trim(),
        perfil_id: int(d.perfil_id),
        modalidad_capacitacion_id: int(d.modalidad_capacitacion_id),
        descripcion: str(d.descripcion),
        version: str(d.version),
        cupo_minimo: int(d.cupo_minimo),
        cupo_maximo: int(d.cupo_maximo),
        activo: planId ? bool(d.activo) : true,
    };
    const filas = Object.keys(d.cursos ?? {})
        .sort((a, b) => Number(a) - Number(b))
        .map((k) => d.cursos[k]);
    const cursos = filas.map((c) => ({
        curso_id: int(c.curso_id),
        orden: int(c.orden),
        dia_habil_inicio: int(c.dia_habil_inicio),
        duracion_dias_habiles: num(c.duracion_dias_habiles),
        duracion_horas: num(c.duracion_horas),
        obligatorio: bool(c.obligatorio),
        observaciones: str(c.observaciones),
    }));

    if (!plan.perfil_id) e.add('perfil_id', 'Selecciona el perfil del plan.');
    if (!plan.modalidad_capacitacion_id) e.add('modalidad_capacitacion_id', 'Selecciona la modalidad de capacitación.');
    if (!plan.codigo) e.add('codigo', 'El código del plan es obligatorio.');
    else if (plan.codigo.length > 50) e.add('codigo', 'El código no puede exceder 50 caracteres.');
    if (!plan.nombre) e.add('nombre', 'El nombre del plan es obligatorio.');
    else if (plan.nombre.length > 150) e.add('nombre', 'El nombre no puede exceder 150 caracteres.');
    if (plan.descripcion && plan.descripcion.length > 255) e.add('descripcion', 'La descripción no puede exceder 255 caracteres.');
    if (plan.version && plan.version.length > 30) e.add('version', 'La versión no puede exceder 30 caracteres.');
    if (plan.cupo_minimo === null) e.add('cupo_minimo', 'El cupo mínimo es obligatorio.');
    else if (plan.cupo_minimo < 1 || plan.cupo_minimo > 25) e.add('cupo_minimo', 'El cupo mínimo no puede exceder 25 participantes.');
    if (plan.cupo_maximo === null) e.add('cupo_maximo', 'El cupo máximo es obligatorio.');
    else if (plan.cupo_maximo < 1 || plan.cupo_maximo > 25) e.add('cupo_maximo', 'El cupo máximo no puede exceder 25 participantes.');
    else if (plan.cupo_minimo !== null && plan.cupo_maximo < plan.cupo_minimo)
        e.add('cupo_maximo', 'El cupo máximo debe ser igual o mayor al cupo mínimo.');

    if (!cursos.length) e.add('cursos', 'El plan debe contener al menos un curso.');
    const vistos = new Set();
    const ordenes = new Set();
    cursos.forEach((c, i) => {
        if (!c.curso_id) e.add(`cursos.${i}.curso_id`, 'Selecciona el curso.');
        else if (vistos.has(c.curso_id)) e.add(`cursos.${i}.curso_id`, 'Un curso no puede repetirse dentro del mismo plan.');
        vistos.add(c.curso_id);
        if (c.orden === null) e.add(`cursos.${i}.orden`, 'Todos los cursos deben tener un orden.');
        else if (c.orden < 1) e.add(`cursos.${i}.orden`, 'El orden debe ser mayor que cero.');
        else if (ordenes.has(c.orden)) e.add(`cursos.${i}.orden`, 'No puede haber dos cursos con el mismo orden.');
        ordenes.add(c.orden);
        if (c.dia_habil_inicio !== null && c.dia_habil_inicio < 1) e.add(`cursos.${i}.dia_habil_inicio`, 'El día hábil de inicio debe comenzar en 1.');
        if (c.duracion_dias_habiles !== null && c.duracion_dias_habiles < 0.5) e.add(`cursos.${i}.duracion_dias_habiles`, 'La duración mínima es de 0.5 días hábiles.');
        if (c.duracion_horas !== null && c.duracion_horas < 0.01) e.add(`cursos.${i}.duracion_horas`, 'La duración en horas debe ser mayor que cero.');
        if (c.observaciones && c.observaciones.length > 255) e.add(`cursos.${i}.observaciones`, 'Las observaciones no pueden exceder 255 caracteres.');
    });
    e.throwIfAny('No fue posible guardar el plan de formación.');

    return rpc('guardar_plan_formacion', { p_id: planId, p_plan: plan, p_cursos: cursos });
}
