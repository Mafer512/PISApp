// CursoController@show + resources/views/cursos/show.blade.php
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { numero } from '../../../lib/format.js';
import css from '../../../styles/cursos_show.css?inline';
import { bindCambiarEstado } from './estado.js';

const dato = (etiqueta, valor) => html`<div class="data-item"><div class="data-label">${etiqueta}</div><div class="data-value">${valor}</div></div>`;
const contar = (tabla, cursoId) => run(from(tabla).select('id', { count: 'exact', head: true }).eq('curso_id', cursoId)).then((r) => r.count ?? 0);

export default {
    name: 'cursos.show',
    title: 'Detalle del curso',
    pageTitle: 'Detalle del curso',
    role: 'admin',
    css,

    async render({ params }) {
        const [curso, enPlanes, programados] = await Promise.all([
            run(
                from('cursos')
                    .select('*, tipo:tipos_curso(nombre), formato:formatos_constancia(nombre), escolaridad:escolaridades(nombre)')
                    .eq('id', params.id)
                    .single()
            ),
            contar('plan_formacion_cursos', params.id),
            contar('cursos_programados', params.id),
        ]);
        document.title = `Curso ${curso.codigo} · PISApp`;

        return html`<div class="curso-detail-page">
    <div class="page-header">
        <div><h2>${curso.nombre}</h2><p>Código: <strong>${curso.codigo}</strong></p></div>
        <div class="header-actions">
            <a href="#/cursos" class="btn btn-secondary">Volver a cursos</a>
            <a href="#/cursos/${curso.id}/editar" class="btn btn-primary">Editar curso</a>
            <div class="status-form">
                <button type="button" class="status-button ${curso.activo ? 'deactivate' : 'activate'}"
                    data-cambiar-estado="${curso.id}" data-activo="${curso.activo ? 1 : 0}">${curso.activo ? 'Desactivar curso' : 'Activar curso'}</button>
            </div>
        </div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Información general</div>
        <div class="data-grid">
            ${dato('Código', curso.codigo)}
            ${dato('Nombre', curso.nombre)}
            ${dato('Tipo de curso', curso.tipo?.nombre ?? 'Sin tipo')}
            ${dato('Estado', curso.activo ? html`<span class="badge badge-green">Activo</span>` : html`<span class="badge badge-gray">Inactivo</span>`)}
            ${dato('Formato de constancia', curso.formato?.nombre ?? 'Sin formato asignado')}
            ${dato('Escolaridad mínima', curso.escolaridad?.nombre ?? 'Sin requisito')}
        </div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Reglas académicas</div>
        <div class="data-grid">
            ${dato('Calificación mínima', numero(curso.calificacion_minima, 2))}
            ${dato('Vigencia', curso.vigencia_meses !== null ? `${curso.vigencia_meses} mes(es)` : 'Sin vigencia definida')}
            ${dato('Duración en horas', curso.duracion_horas !== null ? `${numero(curso.duracion_horas, 2)} hora(s)` : 'Sin definir')}
            ${dato('Duración en días', curso.duracion_dias !== null ? `${curso.duracion_dias} día(s)` : 'Sin definir')}
            ${dato('Tipo de contenido', curso.tipo_contenido || 'Sin especificar')}
            ${dato('Versión del programa', curso.version_programa || 'Sin especificar')}
        </div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Uso del curso</div>
        <div class="summary-grid">
            <div class="summary-item"><div class="summary-number">${enPlanes}</div><div class="summary-label">Registro(s) en planes de formación</div></div>
            <div class="summary-item"><div class="summary-number">${programados}</div><div class="summary-label">Grupo(s) / programación(es) del curso</div></div>
        </div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Información complementaria</div>
        <div class="text-section"><div class="text-title">Descripción</div>
            <div class="text-content">${curso.descripcion || 'Este curso no tiene descripción registrada.'}</div></div>
        <div class="text-section"><div class="text-title">Observaciones</div>
            <div class="text-content">${curso.observaciones || 'No hay observaciones registradas.'}</div></div>
    </div>
</div>`;
    },

    mount(root) {
        bindCambiarEstado(root);
    },
};
