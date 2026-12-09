// resources/views/cursos/_form.blade.php + StoreCursoRequest / UpdateCursoRequest
import { html, sel, chk } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { Errors, str, int, num, bool } from '../../../lib/forms.js';

// Catálogos (CursoController@create / @edit: activos + el valor actual del curso)
export async function catalogos(curso = null) {
    const activosO = (tabla, actual) => {
        let q = from(tabla).select('id, nombre');
        q = actual ? q.or(`activo.eq.true,id.eq.${Number(actual)}`) : q.eq('activo', true);
        return q;
    };
    const [tiposCurso, formatosConstancia, escolaridades] = await Promise.all([
        run(activosO('tipos_curso', curso?.tipo_curso_id).order('nombre')),
        run(activosO('formatos_constancia', curso?.formato_constancia_id).order('nombre')),
        run(activosO('escolaridades', curso?.escolaridad_minima_id).order('nivel_orden').order('nombre')),
    ]);
    return { tiposCurso, formatosConstancia, escolaridades };
}

export function campos(cat, curso = null) {
    const v = curso ?? { calificacion_minima: '80.00' };
    const opciones = (items, actual, vacio) =>
        html`<option value="">${vacio}</option>${items.map((i) => html`<option value="${i.id}"${sel(String(i.id) === String(actual ?? ''))}>${i.nombre}</option>`)}`;
    const valor = (campo) => v[campo] ?? '';
    return html`
<div data-form-errors></div>
<div class="form-grid">
    <div class="form-group"><label for="codigo">Código *</label>
        <input type="text" id="codigo" name="codigo" maxlength="30" value="${valor('codigo')}" required></div>
    <div class="form-group"><label for="nombre">Nombre del curso *</label>
        <input type="text" id="nombre" name="nombre" maxlength="180" value="${valor('nombre')}" required></div>
    <div class="form-group"><label for="tipo_curso_id">Tipo de curso *</label>
        <select id="tipo_curso_id" name="tipo_curso_id" required>${opciones(cat.tiposCurso, v.tipo_curso_id, 'Selecciona una opción')}</select></div>
    <div class="form-group"><label for="formato_constancia_id">Formato de constancia</label>
        <select id="formato_constancia_id" name="formato_constancia_id">${opciones(cat.formatosConstancia, v.formato_constancia_id, 'Sin formato asignado')}</select></div>
    <div class="form-group"><label for="escolaridad_minima_id">Escolaridad mínima</label>
        <select id="escolaridad_minima_id" name="escolaridad_minima_id">${opciones(cat.escolaridades, v.escolaridad_minima_id, 'Sin requisito')}</select></div>
    <div class="form-group"><label for="vigencia_meses">Vigencia en meses</label>
        <input type="number" id="vigencia_meses" name="vigencia_meses" min="0" value="${valor('vigencia_meses')}"></div>
    <div class="form-group"><label for="calificacion_minima">Calificación mínima *</label>
        <input type="number" id="calificacion_minima" name="calificacion_minima" min="0" max="100" step="0.01" value="${valor('calificacion_minima')}" required></div>
    <div class="form-group"><label for="duracion_horas">Duración en horas</label>
        <input type="number" id="duracion_horas" name="duracion_horas" min="0" step="0.01" value="${valor('duracion_horas')}"></div>
    <div class="form-group"><label for="duracion_dias">Duración en días</label>
        <input type="number" id="duracion_dias" name="duracion_dias" min="0" value="${valor('duracion_dias')}"></div>
    <div class="form-group"><label for="tipo_contenido">Tipo de contenido</label>
        <input type="text" id="tipo_contenido" name="tipo_contenido" maxlength="30" placeholder="Ej. Teórico, práctico, mixto" value="${valor('tipo_contenido')}"></div>
    <div class="form-group"><label for="version_programa">Versión del programa</label>
        <input type="text" id="version_programa" name="version_programa" maxlength="50" placeholder="Ej. 2026.1" value="${valor('version_programa')}"></div>
</div>
<div class="form-group full-width"><label for="descripcion">Descripción</label>
    <textarea id="descripcion" name="descripcion" rows="4">${valor('descripcion')}</textarea></div>
<div class="form-group full-width"><label for="observaciones">Observaciones</label>
    <textarea id="observaciones" name="observaciones" rows="4">${valor('observaciones')}</textarea></div>
${curso
    ? html`<div class="form-group checkbox-group">
        <input type="checkbox" id="activo" name="activo" value="1"${chk(curso.activo)}>
        <label for="activo">Curso activo</label>
    </div>`
    : ''}`;
}

// prepareForValidation + rules + messages
export async function validar(d, cursoId = null) {
    const e = new Errors();
    const datos = {
        codigo: String(d.codigo ?? '').trim().toUpperCase(),
        nombre: String(d.nombre ?? '').trim(),
        tipo_curso_id: int(d.tipo_curso_id),
        formato_constancia_id: int(d.formato_constancia_id),
        escolaridad_minima_id: int(d.escolaridad_minima_id),
        descripcion: str(d.descripcion),
        tipo_contenido: str(d.tipo_contenido),
        version_programa: str(d.version_programa),
        observaciones: str(d.observaciones),
        vigencia_meses: int(d.vigencia_meses),
        calificacion_minima: num(d.calificacion_minima),
        duracion_horas: num(d.duracion_horas),
        duracion_dias: int(d.duracion_dias),
        activo: cursoId ? bool(d.activo) : true,
    };

    if (!datos.tipo_curso_id) e.add('tipo_curso_id', 'Selecciona el tipo de curso.');
    if (!datos.codigo) e.add('codigo', 'El código del curso es obligatorio.');
    else if (datos.codigo.length > 30) e.add('codigo', 'El código no puede exceder 30 caracteres.');
    if (!datos.nombre) e.add('nombre', 'El nombre del curso es obligatorio.');
    else if (datos.nombre.length > 180) e.add('nombre', 'El nombre no puede exceder 180 caracteres.');
    if (String(d.vigencia_meses ?? '').trim() !== '' && (datos.vigencia_meses === null || datos.vigencia_meses < 0 || datos.vigencia_meses > 32767))
        e.add('vigencia_meses', 'La vigencia debe expresarse en meses enteros.');
    if (String(d.calificacion_minima ?? '').trim() === '') e.add('calificacion_minima', 'La calificación mínima es obligatoria.');
    else if (datos.calificacion_minima === null) e.add('calificacion_minima', 'La calificación mínima debe ser numérica.');
    else if (datos.calificacion_minima < 0) e.add('calificacion_minima', 'La calificación mínima no puede ser menor que 0.');
    else if (datos.calificacion_minima > 100) e.add('calificacion_minima', 'La calificación mínima no puede ser mayor que 100.');
    if (String(d.duracion_horas ?? '').trim() !== '' && (datos.duracion_horas === null || datos.duracion_horas < 0 || datos.duracion_horas > 9999.99))
        e.add('duracion_horas', 'La duración en horas debe ser numérica.');
    if (String(d.duracion_dias ?? '').trim() !== '' && (datos.duracion_dias === null || datos.duracion_dias < 0 || datos.duracion_dias > 32767))
        e.add('duracion_dias', 'La duración en días debe ser un número entero.');
    if (datos.tipo_contenido && datos.tipo_contenido.length > 30) e.add('tipo_contenido', 'El tipo de contenido no puede exceder 30 caracteres.');
    if (datos.version_programa && datos.version_programa.length > 50) e.add('version_programa', 'La versión no puede exceder 50 caracteres.');

    if (datos.codigo && !e.has('codigo')) {
        let q = from('cursos').select('id').eq('codigo', datos.codigo).limit(1);
        if (cursoId) q = q.neq('id', cursoId);
        const existe = await run(q);
        if (existe.length) e.add('codigo', cursoId ? 'Ya existe otro curso con ese código.' : 'Ya existe un curso con ese código.');
    }
    e.throwIfAny('No fue posible guardar el curso.');
    return datos;
}
