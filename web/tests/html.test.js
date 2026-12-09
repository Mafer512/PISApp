// El escape automático de las plantillas evita inyección de HTML (equivalente a {{ }} de Blade)
import test from 'node:test';
import assert from 'node:assert/strict';
import { html, raw, escape } from '../src/lib/html.js';

test('escapa valores interpolados', () => {
    const nombre = '<img src=x onerror="alert(1)">';
    assert.equal(String(html`<td>${nombre}</td>`), '<td>&lt;img src=x onerror=&quot;alert(1)&quot;&gt;</td>');
    assert.equal(escape("O'Brien & `x`"), 'O&#39;Brien &amp; &#96;x&#96;');
});

test('omite nulos y une listas; raw inserta HTML confiable', () => {
    assert.equal(String(html`<p>${null}${undefined}${false}</p>`), '<p></p>');
    assert.equal(String(html`<ul>${['a', '<b>'].map((x) => html`<li>${x}</li>`)}</ul>`), '<ul><li>a</li><li>&lt;b&gt;</li></ul>');
    assert.equal(String(html`${raw('<br>')}`), '<br>');
    assert.equal(String(html`${0}`), '0');
});
