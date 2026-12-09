// Pruebas de la propuesta automática de horarios (puerto de GeneradorHorariosPropuestosService)
import test from 'node:test';
import assert from 'node:assert/strict';
import {
    aMinutos, aHora, formatearDuracion, fechasHabiles, minutosSesiones, horarioCompleto, proponerHorarios,
} from '../src/lib/horarios.js';

// 2026-12-07 es lunes
const LUNES = '2026-12-07';
const MARTES = '2026-12-08';

test('convierte horas y minutos', () => {
    assert.equal(aMinutos('08:30'), 510);
    assert.equal(aMinutos('16:00:00'), 960);
    assert.equal(aMinutos('24:00'), null);
    assert.equal(aMinutos('abc'), null);
    assert.equal(aHora(985), '16:25');
    assert.equal(formatearDuracion(480), '08:00 horas');
});

test('días hábiles omiten sábado y domingo', () => {
    assert.deepEqual(fechasHabiles('2026-12-04', MARTES), ['2026-12-04', LUNES, MARTES]);
    assert.deepEqual(fechasHabiles('2026-12-05', '2026-12-06'), []);
    assert.deepEqual(fechasHabiles(MARTES, LUNES), []);
    assert.deepEqual(fechasHabiles(null, LUNES), []);
});

test('suma solo sesiones válidas', () => {
    assert.equal(minutosSesiones([
        { hora_inicio: '08:00', hora_fin: '10:00' },
        { hora_inicio: '12:00', hora_fin: '11:00' },
        { hora_inicio: null, hora_fin: '11:00' },
    ]), 120);
});

test('horario completo: un día hábil por sesión y duración exacta', () => {
    const cp = {
        fecha_inicio: LUNES,
        fecha_fin: MARTES,
        sesiones: [
            { fecha: LUNES, hora_inicio: '08:00', hora_fin: '13:10' },
            { fecha: MARTES, hora_inicio: '08:00', hora_fin: '13:10' },
        ],
    };
    assert.equal(horarioCompleto(cp, 620), true);
    assert.equal(horarioCompleto(cp, 600), false);
    assert.equal(horarioCompleto({ ...cp, sesiones: cp.sesiones.slice(0, 1) }, 310), false);
});

test('propone sesiones repartidas en la jornada 08:00–16:00', () => {
    const r = proponerHorarios(
        [{ id: 1, orden: 1, fecha_inicio: LUNES, fecha_fin: MARTES, sesiones: [] }],
        new Map([[1, 620]]),
    ).get(1);
    assert.deepEqual(r.problemas, []);
    assert.deepEqual(r.sesiones_propuestas, [
        { fecha: LUNES, hora_inicio: '08:00', hora_fin: '13:10', duracion_minutos: 310 },
        { fecha: MARTES, hora_inicio: '08:00', hora_fin: '13:10', duracion_minutos: 310 },
    ]);
});

test('los cursos del mismo día no se traslapan', () => {
    const r = proponerHorarios(
        [
            { id: 2, orden: 2, fecha_inicio: LUNES, fecha_fin: LUNES, sesiones: [] },
            { id: 1, orden: 1, fecha_inicio: LUNES, fecha_fin: LUNES, sesiones: [] },
        ],
        new Map([[1, 300], [2, 120]]),
    );
    assert.equal(r.get(1).sesiones_propuestas[0].hora_inicio, '08:00');
    assert.equal(r.get(1).sesiones_propuestas[0].hora_fin, '13:00');
    assert.equal(r.get(2).sesiones_propuestas[0].hora_inicio, '13:00');
    assert.equal(r.get(2).sesiones_propuestas[0].hora_fin, '15:00');
});

test('respeta las sesiones ya registradas de otros cursos', () => {
    const r = proponerHorarios(
        [
            { id: 1, orden: 1, fecha_inicio: LUNES, fecha_fin: LUNES, sesiones: [{ fecha: LUNES, hora_inicio: '08:00', hora_fin: '12:00' }] },
            { id: 2, orden: 2, fecha_inicio: LUNES, fecha_fin: LUNES, sesiones: [] },
        ],
        new Map([[1, 240], [2, 240]]),
    );
    assert.deepEqual(r.get(1).problemas, ['El curso ya tiene sesiones; no se reemplazarán.']);
    assert.equal(r.get(2).sesiones_propuestas[0].hora_inicio, '12:00');
    assert.equal(r.get(2).sesiones_propuestas[0].hora_fin, '16:00');
});

test('informa cuando la duración no cabe o no es múltiplo de 5', () => {
    const cursos = [{ id: 1, orden: 1, fecha_inicio: LUNES, fecha_fin: MARTES, sesiones: [] }];
    const excede = proponerHorarios(cursos, new Map([[1, 985]])).get(1);
    assert.deepEqual(excede.sesiones_propuestas, []);
    assert.match(excede.problemas.join(' '), /capacidad suficiente/);

    const impreciso = proponerHorarios(cursos, new Map([[1, 482]])).get(1);
    assert.match(impreciso.problemas.join(' '), /5 minutos/);

    const sinDuracion = proponerHorarios(cursos, new Map()).get(1);
    assert.match(sinDuracion.problemas.join(' '), /duración válida/);
});
