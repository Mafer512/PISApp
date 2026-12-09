// Fechas y formatos (equivalente a Carbon y a los helpers de las vistas Blade).
// Las fechas se manejan como texto 'AAAA-MM-DD' para evitar desfases de zona horaria.
import { config } from '../config.js';

const pad = (n) => String(n).padStart(2, '0');

// Hoy en la zona horaria institucional (America/Mexico_City)
export function today() {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: config.timezone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());
    return parts; // en-CA → AAAA-MM-DD
}

// Hora actual 'HH:MM' en la zona institucional
export function nowTime() {
    return new Intl.DateTimeFormat('en-GB', {
        timeZone: config.timezone,
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(new Date());
}

export function isDate(value) {
    return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value);
}

// 'AAAA-MM-DD' (o timestamp) → Date UTC a medianoche (para aritmética de días)
export function toUtcDate(value) {
    if (!value) return null;
    const [y, m, d] = String(value).slice(0, 10).split('-').map(Number);
    if (!y || !m || !d) return null;
    return new Date(Date.UTC(y, m - 1, d));
}

export function fromUtcDate(date) {
    return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;
}

export function addDays(value, days) {
    const d = toUtcDate(value);
    d.setUTCDate(d.getUTCDate() + days);
    return fromUtcDate(d);
}

// Carbon::addMonthsNoOverflow
export function addMonthsNoOverflow(value, months) {
    const d = toUtcDate(value);
    const day = d.getUTCDate();
    const target = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + months, 1));
    const lastDay = new Date(Date.UTC(target.getUTCFullYear(), target.getUTCMonth() + 1, 0)).getUTCDate();
    target.setUTCDate(Math.min(day, lastDay));
    return fromUtcDate(target);
}

// Diferencia en días (b - a)
export function diffDays(a, b) {
    return Math.round((toUtcDate(b) - toUtcDate(a)) / 86400000);
}

export const dayOfWeek = (value) => toUtcDate(value).getUTCDay(); // 0 domingo … 6 sábado
export const isWeekend = (value) => [0, 6].includes(dayOfWeek(value));
export const isWeekday = (value) => !isWeekend(value);

const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const MESES_CORTOS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

export const nombreMes = (n) => MESES[n - 1] ?? '';

// d/m/Y
export function fecha(value, fallback = '—') {
    if (!value) return fallback;
    const s = String(value).slice(0, 10);
    const [y, m, d] = s.split('-');
    if (!y || !m || !d) return fallback;
    return `${d}/${m}/${y}`;
}

// d/m/Y H:i (en la zona institucional)
export function fechaHora(value, fallback = '—') {
    if (!value) return fallback;
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return fallback;
    const f = new Intl.DateTimeFormat('es-MX', {
        timeZone: config.timezone,
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).formatToParts(date);
    const get = (t) => f.find((p) => p.type === t)?.value ?? '';
    return `${get('day')}/${get('month')}/${get('year')} ${get('hour')}:${get('minute')}`;
}

// "15 de marzo de 2026" (translatedFormat('d \\d\\e F \\d\\e Y'))
export function fechaLarga(value, fallback = '—') {
    const d = toUtcDate(value);
    if (!d) return fallback;
    return `${pad(d.getUTCDate())} de ${MESES[d.getUTCMonth()]} de ${d.getUTCFullYear()}`;
}

// "lunes 15 mar"
export function fechaCorta(value, fallback = '—') {
    const d = toUtcDate(value);
    if (!d) return fallback;
    return `${DIAS[d.getUTCDay()]} ${pad(d.getUTCDate())} ${MESES_CORTOS[d.getUTCMonth()]}`;
}

export const nombreDia = (value) => DIAS[dayOfWeek(value)] ?? '';

// Días hábiles (lunes a viernes) entre dos fechas, inclusive
export function diasHabiles(inicio, fin) {
    const out = [];
    if (!inicio || !fin || inicio > fin || diffDays(inicio, fin) > 365) return out;
    let actual = String(inicio).slice(0, 10);
    const final = String(fin).slice(0, 10);
    while (actual <= final) {
        if (isWeekday(actual)) out.push(actual);
        actual = addDays(actual, 1);
    }
    return out;
}

// 'HH:MM[:SS]' → minutos
export function horaAMinutos(value) {
    const s = String(value ?? '').trim().slice(0, 5);
    if (!/^\d{2}:\d{2}$/.test(s)) return null;
    const [h, m] = s.split(':').map(Number);
    if (h < 0 || h > 23 || m < 0 || m > 59) return null;
    return h * 60 + m;
}

export const minutosAHora = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`;

// 985 → "16:25"
export function duracion(min) {
    if (min === null || min === undefined) return '—';
    return `${pad(Math.floor(min / 60))}:${pad(min % 60)}`;
}

export const hora = (value) => (value ? String(value).slice(0, 5) : '—');

export function numero(value, decimals = 0) {
    if (value === null || value === undefined || value === '') return '—';
    const n = Number(value);
    if (Number.isNaN(n)) return String(value);
    return n.toLocaleString('es-MX', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
}

// Calificación con dos decimales como el cast decimal:2
export function calificacion(value) {
    if (value === null || value === undefined || value === '') return '—';
    return Number(value).toFixed(2);
}

export const upper = (s) => String(s ?? '').toLocaleUpperCase('es-MX');

// Nombre completo de una persona (Persona::nombre_completo)
export function nombreCompleto(p) {
    if (!p) return '';
    return [p.nombres, p.apellido_paterno, p.apellido_materno].filter((x) => x && String(x).trim()).join(' ');
}

// Apellidos primero (listas de asistencia)
export function nombreApellidos(p) {
    if (!p) return '';
    const apellidos = [p.apellido_paterno, p.apellido_materno].filter((x) => x && String(x).trim()).join(' ');
    return [apellidos, p.nombres].filter(Boolean).join(' ');
}

// Nombre visible de un instructor (Instructor::nombre)
export function nombreInstructor(i) {
    if (!i) return '';
    if (i.persona) return nombreCompleto(i.persona);
    return i.nombre_externo || 'Instructor';
}

// Estado de vigencia (CertificacionInstructor::estadoVigencia)
export function estadoVigencia(fechaVencimiento, activo = true, masculino = false) {
    if (!activo) return masculino ? 'Inactivo' : 'Inactiva';
    if (!fechaVencimiento) return 'Sin vigencia registrada';
    const hoy = today();
    const venc = String(fechaVencimiento).slice(0, 10);
    if (venc < hoy) return masculino ? 'Vencido' : 'Vencida';
    if (venc <= addDays(hoy, config.diasProximoVencer)) return masculino ? 'Próximo a vencer' : 'Próxima a vencer';
    return 'Vigente';
}

// Texto sin acentos y en minúsculas (equivalente a public.normalizar en SQL)
export const normalizar = (s) =>
    String(s ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

export const idPersonal = (id) => String(id ?? '').padStart(6, '0');

// Persona::nombre_alfabetico: "Apellido paterno Apellido materno Nombres".
// Si la persona solo tiene el nombre completo en "nombres" (registro histórico), lo reordena.
const COMPUESTOS_FINALES = [
    ['de', 'la', 'cruz'], ['de', 'la', 'rosa'], ['de', 'los', 'santos'], ['del', 'angel'], ['de', 'leon'], ['de', 'paz'],
    ['de', 'olmos'], ['de', 'luna'], ['del', 'rio'], ['san', 'martin'], ['de', 'jesus'],
];
const COMPUESTOS_PATERNOS = COMPUESTOS_FINALES.slice(0, -1);
const unir = (...partes) => partes.filter((p) => p && String(p).trim() !== '').join(' ').trim();
const iguales = (a, b) => a.length === b.length && a.every((x, i) => x === b[i]);

function reordenarNombreHistorico(nombre) {
    const limpio = String(nombre ?? '').replace(/\s+/g, ' ').trim();
    const partes = limpio ? limpio.split(' ') : [];
    const n = partes.length;
    if (n < 3) return limpio;
    const norm = partes.map(normalizar);
    for (const patron of COMPUESTOS_FINALES) {
        const l = patron.length;
        if (n < l + 2 || !iguales(norm.slice(-l), patron)) continue;
        const ip = n - l - 1;
        return unir(partes[ip], partes.slice(-l).join(' '), partes.slice(0, ip).join(' '));
    }
    for (const patron of COMPUESTOS_PATERNOS) {
        const l = patron.length;
        if (n < l + 2) continue;
        const inicio = n - l - 1;
        if (!iguales(norm.slice(inicio, inicio + l), patron)) continue;
        return unir(partes.slice(inicio, inicio + l).join(' '), partes[n - 1], partes.slice(0, inicio).join(' '));
    }
    return unir(partes[n - 2], partes[n - 1], partes.slice(0, n - 2).join(' '));
}

export function nombreAlfabetico(p) {
    if (!p) return '';
    const paterno = String(p.apellido_paterno ?? '').trim();
    const materno = String(p.apellido_materno ?? '').trim();
    if (paterno || materno) return unir(paterno, materno, p.nombres);
    return reordenarNombreHistorico(p.nombres);
}
