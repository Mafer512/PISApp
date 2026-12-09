// Pruebas de formatos de fechas, duraciones y nombres
import test from 'node:test';
import assert from 'node:assert/strict';
import {
    addDays, addMonthsNoOverflow, diffDays, diasHabiles, duracion, calificacion, horaAMinutos,
    nombreCompleto, nombreAlfabetico, normalizar, idPersonal, fecha,
} from '../src/lib/format.js';

test('aritmética de fechas sin desfases de zona horaria', () => {
    assert.equal(addDays('2026-12-31', 1), '2027-01-01');
    assert.equal(addMonthsNoOverflow('2026-01-31', 1), '2026-02-28');
    assert.equal(addMonthsNoOverflow('2028-01-31', 1), '2028-02-29');
    assert.equal(addMonthsNoOverflow('2026-03-15', 12), '2027-03-15');
    assert.equal(diffDays('2026-12-01', '2026-12-09'), 8);
    assert.deepEqual(diasHabiles('2026-12-04', '2026-12-08'), ['2026-12-04', '2026-12-07', '2026-12-08']);
});

test('duraciones, horas y calificaciones', () => {
    assert.equal(duracion(985), '16:25');
    assert.equal(duracion(null), '—');
    assert.equal(horaAMinutos('16:25:00'), 985);
    assert.equal(horaAMinutos('7:00'), null);
    assert.equal(calificacion(80), '80.00');
    assert.equal(calificacion(''), '—');
    assert.equal(fecha(null), '—');
});

test('nombres de personas', () => {
    const p = { nombres: 'Juan Carlos', apellido_paterno: 'Pérez', apellido_materno: 'López' };
    assert.equal(nombreCompleto(p), 'Juan Carlos Pérez López');
    assert.equal(nombreAlfabetico(p), 'Pérez López Juan Carlos');
    // Registros históricos con el nombre completo en "nombres"
    assert.equal(nombreAlfabetico({ nombres: 'Juan Carlos Pérez López' }), 'Pérez López Juan Carlos');
    assert.equal(nombreAlfabetico({ nombres: 'María Pérez de la Cruz' }), 'Pérez de la Cruz María');
    assert.equal(normalizar('Ángel MUÑOZ'), 'angel munoz');
    assert.equal(idPersonal(42), '000042');
});
