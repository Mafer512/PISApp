// Horarios de los cursos programados: días hábiles, duración y propuesta automática
// (puerto de GeneradorHorariosPropuestosService). La propuesta solo se calcula en el
// navegador; el servidor (guardar_horario) vuelve a validar todo antes de guardar.

export const JORNADA = { inicio: '08:00', fin: '16:00' };

export function aMinutos(hora) {
    const m = /^(\d{1,2}):(\d{2})/.exec(String(hora ?? ''));
    if (!m) return null;
    const h = Number(m[1]);
    const min = Number(m[2]);
    if (h > 23 || min > 59) return null;
    return h * 60 + min;
}

export function aHora(minutos) {
    return `${String(Math.floor(minutos / 60)).padStart(2, '0')}:${String(minutos % 60).padStart(2, '0')}`;
}

// 00:00 horas (formato de _formatear_duracion)
export function formatearDuracion(minutos) {
    return `${aHora(minutos)} horas`;
}

// Días hábiles (lunes a viernes) entre dos fechas 'aaaa-mm-dd'
export function fechasHabiles(inicio, fin) {
    if (!inicio || !fin) return [];
    const out = [];
    const d = new Date(`${inicio}T00:00:00Z`);
    const end = new Date(`${fin}T00:00:00Z`);
    if (d > end || (end - d) / 86400000 > 365) return [];
    while (d <= end) {
        const dow = d.getUTCDay();
        if (dow !== 0 && dow !== 6) out.push(d.toISOString().slice(0, 10));
        d.setUTCDate(d.getUTCDate() + 1);
    }
    return out;
}

// Minutos de las sesiones válidas
export function minutosSesiones(sesiones) {
    return (sesiones ?? []).reduce((total, s) => {
        const a = aMinutos(s.hora_inicio);
        const b = aMinutos(s.hora_fin);
        return a !== null && b !== null && b > a ? total + (b - a) : total;
    }, 0);
}

// ¿El horario registrado cubre cada día hábil y suma la duración requerida?
export function horarioCompleto(cp, duracion) {
    const esperadas = fechasHabiles(cp.fecha_inicio, cp.fecha_fin);
    const sesiones = cp.sesiones ?? [];
    if (!duracion || !esperadas.length || sesiones.length !== esperadas.length) return false;
    const registradas = sesiones.map((s) => String(s.fecha).slice(0, 10)).sort();
    if (registradas.join() !== esperadas.join()) return false;
    for (const s of sesiones) {
        const a = aMinutos(s.hora_inicio);
        const b = aMinutos(s.hora_fin);
        if (a === null || b === null || b <= a) return false;
    }
    return minutosSesiones(sesiones) === duracion;
}

function espaciosLibres(inicio, fin, ocupados) {
    const orden = [...ocupados].sort((a, b) => a[0] - b[0]);
    const libres = [];
    let cursor = inicio;
    for (const [desde, hasta] of orden) {
        if (hasta <= cursor || desde >= fin) continue;
        if (desde > cursor) libres.push([cursor, Math.min(desde, fin)]);
        cursor = Math.max(cursor, Math.min(hasta, fin));
        if (cursor >= fin) break;
    }
    if (cursor < fin) libres.push([cursor, fin]);
    return libres;
}

/**
 * Propuesta de sesiones para los cursos de un grupo.
 * cursos: [{ id, orden, fecha_inicio, fecha_fin, sesiones: [{fecha, hora_inicio, hora_fin}] }]
 * duraciones: Map curso_programado_id → minutos
 * Devuelve Map id → { duracion_minutos, sesiones_propuestas, problemas }
 */
export function proponerHorarios(cursos, duraciones, jornada = JORNADA) {
    const inicioJornada = aMinutos(jornada.inicio);
    const finJornada = aMinutos(jornada.fin);
    const ocupacion = {};
    for (const cp of cursos) {
        for (const s of cp.sesiones ?? []) {
            const a = aMinutos(s.hora_inicio);
            const b = aMinutos(s.hora_fin);
            if (s.fecha && a !== null && b !== null && b > a) {
                (ocupacion[String(s.fecha).slice(0, 10)] ||= []).push([a, b]);
            }
        }
    }

    const resultados = new Map();
    for (const cp of [...cursos].sort((a, b) => (a.orden ?? 0) - (b.orden ?? 0))) {
        const problemas = [];
        let sesiones = [];
        const total = Number(duraciones.get(cp.id) ?? 0);
        let fechas = [];

        if (!cp.fecha_inicio || !cp.fecha_fin) {
            problemas.push('Faltan fechas del curso.');
        } else if (cp.fecha_inicio > cp.fecha_fin) {
            problemas.push('La fecha de término es anterior al inicio.');
        } else {
            fechas = fechasHabiles(cp.fecha_inicio, cp.fecha_fin);
            if (!fechas.length && (new Date(cp.fecha_fin) - new Date(cp.fecha_inicio)) / 86400000 > 365) {
                problemas.push('El rango de fechas supera un año.');
            }
        }
        if (total <= 0) problemas.push('Falta una duración válida del curso.');
        if (inicioJornada === null || finJornada === null || finJornada <= inicioJornada) {
            problemas.push('Falta una jornada válida de capacitación.');
        }
        if (!fechas.length) problemas.push('No hay días hábiles disponibles.');
        if ((cp.sesiones ?? []).length) problemas.push('El curso ya tiene sesiones; no se reemplazarán.');
        if (total > 0 && total % 5 !== 0) problemas.push('La duración requiere una precisión menor a 5 minutos.');

        if (!problemas.length) {
            const capacidades = {};
            const espacios = {};
            for (const fecha of fechas) {
                const libres = espaciosLibres(inicioJornada, finJornada, ocupacion[fecha] ?? []);
                espacios[fecha] = libres;
                capacidades[fecha] = libres.length
                    ? Math.max(...libres.map((e) => Math.floor((e[1] - e[0]) / 5) * 5))
                    : 0;
            }
            const suma = fechas.reduce((t, f) => t + capacidades[f], 0);
            if (total < fechas.length * 5) {
                problemas.push('No alcanza para una sesión de 5 minutos por día.');
            } else if (suma < total || fechas.some((f) => capacidades[f] === 0)) {
                problemas.push('No hay capacidad suficiente en los días del curso dentro de la jornada.');
            } else {
                let restantes = total;
                const n = fechas.length;
                for (let i = 0; i < n; i++) {
                    const fecha = fechas[i];
                    const diasPendientes = n - i - 1;
                    let futuras = 0;
                    for (let j = i + 1; j < n; j++) futuras += capacidades[fechas[j]];
                    const minimoHoy = Math.max(5, restantes - futuras);
                    const maximoHoy = Math.min(capacidades[fecha], restantes - diasPendientes * 5);
                    if (minimoHoy > maximoHoy) {
                        problemas.push(`No hay distribución válida para el ${fecha} dentro de la jornada.`);
                        sesiones = [];
                        break;
                    }
                    const objetivo = Math.floor((Math.floor((restantes + 4) / 5) + (n - i) - 1) / (n - i)) * 5;
                    const duracionDia = Math.min(maximoHoy, Math.max(minimoHoy, objetivo));
                    const espacio = espacios[fecha].find(([a, b]) => b - a >= duracionDia);
                    if (!espacio) {
                        problemas.push(`No cabe la sesión del ${fecha} en la jornada.`);
                        sesiones = [];
                        break;
                    }
                    sesiones.push({
                        fecha,
                        hora_inicio: aHora(espacio[0]),
                        hora_fin: aHora(espacio[0] + duracionDia),
                        duracion_minutos: duracionDia,
                    });
                    restantes -= duracionDia;
                }
                if (!problemas.length && restantes !== 0) {
                    problemas.push('No fue posible completar la duración del curso.');
                    sesiones = [];
                }
                if (!problemas.length) {
                    for (const s of sesiones) {
                        (ocupacion[s.fecha] ||= []).push([aMinutos(s.hora_inicio), aMinutos(s.hora_fin)]);
                    }
                }
            }
        }

        resultados.set(cp.id, { duracion_minutos: total, sesiones_propuestas: problemas.length ? [] : sesiones, problemas });
    }
    return resultados;
}
