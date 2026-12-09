// PlanFormacionController@show + resources/views/planes-formacion/show.blade.php
import { html } from '../../../lib/html.js';
import { from, run } from '../../../lib/api.js';
import { numero } from '../../../lib/format.js';
import css from '../../../styles/planes-formacion_show.css?inline';
import { bindCambiarEstado } from './estado.js';

const dato = (etiqueta, valor) => html`<div class="data-item"><div class="data-label">${etiqueta}</div><div class="data-value">${valor}</div></div>`;

export default {
    name: 'planes-formacion.show',
    title: 'Plan de formación',
    pageTitle: 'Detalle del plan de formación',
    role: 'admin',
    css,

    async render({ params }) {
        const plan = await run(
            from('planes_formacion')
                .select('*, perfil:perfiles(nombre), modalidad:modalidades_capacitacion(nombre), cursos:plan_formacion_cursos(*, curso:cursos(codigo, nombre, tipo:tipos_curso(nombre)))')
                .eq('id', params.id)
                .single()
        );
        const cursos = [...(plan.cursos ?? [])].sort((a, b) => a.orden - b.orden);

        return html`<div class="plan-detail-page">
    <div class="page-header">
        <div><h2>${plan.nombre}</h2><p>Código: <strong>${plan.codigo}</strong></p></div>
        <div class="header-actions">
            <a href="#/planes-formacion" class="btn btn-secondary">Volver a planes</a>
            <a href="#/planes-formacion/${plan.id}/editar" class="btn btn-primary">Editar plan</a>
            <div class="status-form">
                <button type="button" class="status-button ${plan.activo ? 'deactivate' : 'activate'}"
                    data-cambiar-estado="${plan.id}" data-activo="${plan.activo ? 1 : 0}">${plan.activo ? 'Desactivar plan' : 'Activar plan'}</button>
            </div>
        </div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Información general</div>
        <div class="data-grid">
            ${dato('Código', plan.codigo)}
            ${dato('Nombre', plan.nombre)}
            ${dato('Perfil', plan.perfil?.nombre ?? 'Sin perfil')}
            ${dato('Modalidad de capacitación', plan.modalidad?.nombre ?? 'Sin modalidad')}
            ${dato('Versión', plan.version || 'Sin versión')}
            ${dato('Estado', plan.activo ? html`<span class="badge badge-green">Activo</span>` : html`<span class="badge badge-gray">Inactivo</span>`)}
        </div>
        <div class="description-box">${plan.descripcion || 'Este plan no tiene descripción registrada.'}</div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Resumen del plan</div>
        <div class="summary-grid">
            <div class="summary-item"><div class="summary-number">${cursos.length}</div><div class="summary-label">Cursos en el plan</div></div>
            <div class="summary-item"><div class="summary-number">${plan.cupo_minimo}</div><div class="summary-label">Cupo mínimo</div></div>
            <div class="summary-item"><div class="summary-number">${plan.cupo_maximo}</div><div class="summary-label">Cupo máximo</div></div>
        </div>
    </div>

    <div class="card detail-card">
        <div class="card-title">Secuencia de cursos</div>
        ${cursos.length
            ? html`<div class="table-responsive"><table>
            <thead><tr><th>Orden</th><th>Curso</th><th>Tipo</th><th>Día hábil inicio</th><th>Días hábiles</th><th>Horas</th><th>Obligatorio</th><th>Observaciones</th></tr></thead>
            <tbody>${cursos.map((d) => html`<tr>
                <td>${d.orden}</td>
                <td><div class="course-name">${d.curso?.nombre ?? 'Curso no disponible'}</div><div class="secondary">${d.curso?.codigo ?? 'Sin código'}</div></td>
                <td>${d.curso?.tipo?.nombre ?? 'Sin tipo'}</td>
                <td>${d.dia_habil_inicio ?? '—'}</td>
                <td>${d.duracion_dias_habiles !== null ? numero(d.duracion_dias_habiles, 2) : '—'}</td>
                <td>${d.duracion_horas !== null ? numero(d.duracion_horas, 2) : '—'}</td>
                <td>${d.obligatorio ? html`<span class="badge badge-blue">Sí</span>` : html`<span class="badge badge-yellow">No</span>`}</td>
                <td>${d.observaciones || '—'}</td>
            </tr>`)}</tbody>
        </table></div>`
            : html`<div class="empty-state">Este plan todavía no tiene cursos configurados.</div>`}
    </div>
</div>`;
    },

    mount(root) {
        bindCambiarEstado(root);
    },
};
