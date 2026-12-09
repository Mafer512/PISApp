// Formularios: lectura de campos, envío con estado "ocupado" y errores por campo
// (equivalente a old(), @error y $errors->any() de Blade).
import { html, escape } from './html.js';
import { ApiError, toApiError } from './api.js';

// Lee un formulario como objeto. Soporta name="a[]" (arreglo) y name="a[1][b]" (anidado).
export function formData(form) {
    const out = {};
    for (const [key, value] of new FormData(form).entries()) {
        if (value instanceof File) continue;
        const isArray = key.endsWith('[]');
        const clean = isArray ? key.slice(0, -2) : key;
        const path = clean.replace(/\]/g, '').split('['); // "a[1][b]" → ["a", "1", "b"]
        let target = out;
        for (let i = 0; i < path.length - 1; i++) {
            if (typeof target[path[i]] !== 'object' || target[path[i]] === null) target[path[i]] = {};
            target = target[path[i]];
        }
        const last = path[path.length - 1];
        if (isArray) {
            if (!Array.isArray(target[last])) target[last] = [];
            target[last].push(value);
        } else {
            // Un checkbox después de su hidden "0" sobrescribe el valor, como en PHP
            target[last] = value;
        }
    }
    return out;
}

// Valor de texto recortado o null (equivalente a trim + nullable)
export const str = (v) => {
    const s = String(v ?? '').trim();
    return s === '' ? null : s;
};

export const int = (v) => {
    const s = String(v ?? '').trim();
    if (s === '' || !/^-?\d+$/.test(s)) return null;
    return Number.parseInt(s, 10);
};

export const num = (v) => {
    const s = String(v ?? '').trim().replace(',', '.');
    if (s === '' || Number.isNaN(Number(s))) return null;
    return Number(s);
};

export const bool = (v) => v === true || v === '1' || v === 'on' || v === 'true' || v === 1;

// Acumulador de errores de validación (equivalente a Validator)
export class Errors {
    constructor() {
        this.items = {};
    }

    add(field, message) {
        (this.items[field] ||= []).push(message);
        return this;
    }

    has(field) {
        return Boolean(this.items[field]?.length);
    }

    any() {
        return Object.keys(this.items).length > 0;
    }

    throwIfAny(message = 'Revisa la información capturada.') {
        if (this.any()) {
            throw new ApiError(message, 422, 'VALIDATION', this.items);
        }
    }
}

function allMessages(error) {
    if (error.errors) {
        return Object.values(error.errors).flat();
    }
    return [error.message];
}

// Muestra los errores en el contenedor [data-form-errors] del formulario y junto a cada campo
export function showErrors(form, error) {
    clearErrors(form);
    const err = toApiError(error);
    const box = form.querySelector('[data-form-errors]') || form.parentElement?.querySelector('[data-form-errors]');
    const messages = allMessages(err);
    if (box) {
        box.innerHTML = String(
            err.errors
                ? html`<div class="pisapp-form-errors" role="alert"><strong>${err.message}</strong><ul>${messages.map(
                      (m) => html`<li>${m}</li>`
                  )}</ul></div>`
                : html`<div class="pisapp-form-errors" role="alert"><strong>${err.message}</strong></div>`
        );
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
        window.alert(messages.join('\n'));
    }
    if (err.errors) {
        for (const [field, list] of Object.entries(err.errors)) {
            const slot = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
            if (slot) {
                slot.innerHTML = list.map((m) => `<span>${escape(m)}</span>`).join('<br>');
                slot.hidden = false;
            }
            const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
            input?.classList.add('is-invalid');
        }
    }
}

export function clearErrors(form) {
    const box = form.querySelector('[data-form-errors]') || form.parentElement?.querySelector('[data-form-errors]');
    if (box) box.innerHTML = '';
    form.querySelectorAll('[data-error-for]').forEach((el) => {
        el.innerHTML = '';
        el.hidden = true;
    });
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
}

// Envío de formulario: evita doble envío y muestra errores
export function bindForm(form, handler) {
    if (!form) return;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (form.dataset.busy === '1') return;
        const submitter = event.submitter || form.querySelector('[type="submit"]');
        if (submitter?.dataset.confirm && !window.confirm(submitter.dataset.confirm)) return;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
        form.dataset.busy = '1';
        if (submitter) {
            submitter.dataset.busy = '1';
            submitter.disabled = true;
        }
        clearErrors(form);
        try {
            await handler(formData(form), { form, submitter });
        } catch (error) {
            showErrors(form, error);
        } finally {
            form.dataset.busy = '0';
            if (submitter) {
                submitter.dataset.busy = '0';
                submitter.disabled = false;
            }
        }
    });
}

// Acción de un botón (eliminar, cambiar estado…) con confirmación opcional
export function bindAction(root, selector, handler) {
    root.querySelectorAll(selector).forEach((button) => {
        button.addEventListener('click', async (event) => {
            event.preventDefault();
            if (button.dataset.busy === '1') return;
            if (button.dataset.confirm && !window.confirm(button.dataset.confirm)) return;
            button.dataset.busy = '1';
            button.disabled = true;
            try {
                await handler(button, event);
            } catch (error) {
                window.alert(allMessages(toApiError(error)).join('\n'));
            } finally {
                button.dataset.busy = '0';
                button.disabled = false;
            }
        });
    });
}
