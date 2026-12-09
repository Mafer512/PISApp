// Cliente de datos: funciones RPC de PostgreSQL y consultas a tablas expuestas por Supabase
import { supabase } from './supabase.js';

export class ApiError extends Error {
    constructor(message, status = 422, code = null, errors = null) {
        super(message);
        this.status = status;
        this.code = code;
        // Errores por campo (equivalente a $errors de Laravel)
        this.errors = errors;
    }
}

// Mensajes para llaves únicas (equivalente a las reglas unique de los FormRequest)
const UNIQUE_MESSAGES = {
    personas_curp_key: 'La CURP ya está registrada.',
    personas_numero_empleado_key: 'El número de empleado ya está registrado.',
    personas_matricula_gn_key: 'La matrícula GN ya está registrada.',
    cursos_codigo_key: 'El código del curso ya está registrado.',
    planes_formacion_codigo_key: 'El código del plan de formación ya está registrado.',
    plan_curso_unique: 'Un curso no puede repetirse dentro del mismo plan.',
    plan_orden_unique: 'El orden de los cursos no puede repetirse dentro del plan.',
    instructor_curso_unique: 'El instructor ya tiene autorizado ese curso.',
    users_email_key: 'El correo electrónico ya pertenece a otra cuenta.',
    niveles_avsec_codigo_key: 'El código del nivel AVSEC ya está registrado.',
    curso_nivel_avsec_unique: 'El curso ya tiene asignado ese nivel AVSEC.',
    dias_inhabiles_fecha_key: 'La fecha ya está registrada como día inhábil.',
};

export function toApiError(error) {
    if (!error) {
        return new ApiError('Ocurrió un error inesperado.', 500);
    }
    if (error instanceof ApiError) {
        return error;
    }
    const message = String(error.message || 'Ocurrió un error inesperado.');
    if (/Failed to fetch|NetworkError|Load failed/i.test(message)) {
        return new ApiError('No fue posible comunicarse con el servidor. Revisa tu conexión e intenta nuevamente.', 0);
    }
    if (/JWT expired|invalid JWT/i.test(message)) {
        return new ApiError('Tu sesión expiró. Inicia sesión nuevamente.', 401, error.code);
    }
    if (error.code === '23505') {
        const match = /constraint "([^"]+)"/.exec(message) || /Key \(([^)]+)\)/.exec(error.details || '');
        const friendly = match && UNIQUE_MESSAGES[match[1]];
        return new ApiError(friendly || 'El registro ya existe (dato duplicado).', 422, error.code);
    }
    if (error.code === '23503') {
        return new ApiError(
            'No se puede completar la operación porque el registro está relacionado con otra información.',
            422,
            error.code
        );
    }
    if (error.code === '42501' || /permission denied|row-level security/i.test(message)) {
        return new ApiError(
            error.code === '42501' && !/permission denied|row-level security/i.test(message)
                ? message
                : 'No tienes autorización para realizar esta acción.',
            403,
            error.code
        );
    }
    if (error.code === 'PGRST116') {
        return new ApiError('El registro solicitado no existe.', 404, error.code);
    }
    // Validación de las funciones SQL (_validar): detail = {"campo": ["mensaje", …]}
    if (error.code === 'P0001' && typeof error.details === 'string' && error.details.startsWith('{')) {
        try {
            const errors = JSON.parse(error.details);
            if (errors && typeof errors === 'object' && Object.keys(errors).length) {
                return new ApiError(message, 422, 'VALIDATION', errors);
            }
        } catch {
            // detalle no estructurado: se usa el mensaje
        }
    }
    const status = error.code === 'P0002' ? 404 : 422;
    return new ApiError(message, status, error.code);
}

export async function rpc(name, args = {}) {
    const { data, error } = await supabase.rpc(name, args);
    if (error) {
        throw toApiError(error);
    }
    return data;
}

// Ejecuta una consulta del constructor de Supabase y devuelve data (o lanza ApiError)
export async function run(query) {
    const { data, error, count } = await query;
    if (error) {
        throw toApiError(error);
    }
    return count === undefined || count === null ? data : { data, count };
}

export const from = (table) => supabase.from(table);

// Paginación (equivalente a ->paginate(15)): devuelve { data, total, page, perPage, lastPage }
export async function paginate(query, page = 1, perPage = 15) {
    const current = Math.max(1, Number.parseInt(page, 10) || 1);
    const start = (current - 1) * perPage;
    const { data, error, count } = await query.range(start, start + perPage - 1);
    if (error) {
        throw toApiError(error);
    }
    const total = count ?? 0;
    return {
        data: data ?? [],
        total,
        page: current,
        perPage,
        lastPage: Math.max(1, Math.ceil(total / perPage)),
        from: total === 0 ? 0 : start + 1,
        to: Math.min(start + perPage, total),
    };
}

// Escapa comodines para filtros ilike de PostgREST
export function likeTerm(value) {
    return `%${String(value ?? '').trim().replace(/[\%_]/g, (c) => `\${c}`).replace(/[,()]/g, ' ')}%`;
}

// Trae todos los registros de una consulta en bloques (Supabase limita cada respuesta a 1000 filas).
// makeQuery() debe devolver una consulta nueva con un orden estable.
export async function fetchAll(makeQuery, pageSize = 1000) {
    const rows = [];
    for (let start = 0; ; start += pageSize) {
        const { data, error } = await makeQuery().range(start, start + pageSize - 1);
        if (error) {
            throw toApiError(error);
        }
        rows.push(...(data ?? []));
        if (!data || data.length < pageSize) {
            return rows;
        }
    }
}
