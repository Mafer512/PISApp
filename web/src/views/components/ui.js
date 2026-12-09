// Componentes comunes de las vistas
import { html, raw } from '../../lib/html.js';
import { buildUrl } from '../../lib/router.js';

export const loadingBlock = () => html`<div class="pisapp-cargando">Cargando información…</div>`;

// Paginación (equivalente a $coleccion->links()) conservando los filtros de la consulta
export function pagination(result, path, query = {}) {
    if (!result || result.lastPage <= 1) {
        return result && result.total > 0
            ? html`<div class="pagination-wrapper"><div class="pagination-info">Mostrando ${result.from} a ${result.to} de ${result.total} registros</div></div>`
            : '';
    }
    const link = (page, label, disabled = false, active = false) =>
        disabled
            ? html`<span class="page-button" aria-disabled="true" style="opacity:.45;cursor:default">${label}</span>`
            : html`<a class="page-button" href="${buildUrl(path, { ...query, page })}"${active ? raw(' aria-current="page" style="background:#4b1830;color:#fff;border-color:#4b1830"') : ''}>${label}</a>`;

    const pages = [];
    const start = Math.max(1, result.page - 2);
    const end = Math.min(result.lastPage, result.page + 2);
    if (start > 1) {
        pages.push(link(1, '1'));
        if (start > 2) pages.push(html`<span class="page-button" style="border:0">…</span>`);
    }
    for (let p = start; p <= end; p++) pages.push(link(p, String(p), false, p === result.page));
    if (end < result.lastPage) {
        if (end < result.lastPage - 1) pages.push(html`<span class="page-button" style="border:0">…</span>`);
        pages.push(link(result.lastPage, String(result.lastPage)));
    }

    return html`<div class="pagination-wrapper">
        <div class="pagination-info">Mostrando ${result.from} a ${result.to} de ${result.total} registros</div>
        <div class="pagination-simple">
            ${link(result.page - 1, '‹ Anterior', result.page <= 1)}
            ${pages}
            ${link(result.page + 1, 'Siguiente ›', result.page >= result.lastPage)}
        </div>
    </div>`;
}

// <option> de un catálogo
export function options(items, selected, { value = 'id', label = 'nombre', placeholder = null } = {}) {
    const sel = selected === null || selected === undefined ? '' : String(selected);
    return html`${placeholder !== null ? html`<option value="">${placeholder}</option>` : ''}${items.map(
        (item) =>
            html`<option value="${item[value]}"${String(item[value]) === sel ? raw(' selected') : ''}>${typeof label === 'function' ? label(item) : item[label]}</option>`
    )}`;
}

export const errorSlot = (field) => html`<div class="field-error" data-error-for="${field}" hidden style="margin-top:5px;color:#b91c1c;font-size:12px;font-weight:600"></div>`;

export const formErrors = () => html`<div data-form-errors></div>`;
