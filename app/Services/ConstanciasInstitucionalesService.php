<?php

namespace App\Services;

use App\Models\Persona;

/**
 * Punto de integracion que utilizara la empresa cuando autorice el acceso.
 *
 * No consulta carpetas, no almacena PDFs y no accede a servicios externos.
 * En la futura integracion, el proveedor DEBE filtrar en el servidor usando
 * la identidad de $persona y comprobar permisos en el repositorio.
 */
class ConstanciasInstitucionalesService
{
    public function conexionDisponible(): bool
    {
        return false;
    }

    /**
     * @return array<int, array{
     *   curso: string,
     *   modalidad: string|null,
     *   fecha_curso: string|null,
     *   fecha_emision: string|null,
     *   folio: string|null,
     *   documento: string,
     *   url: string|null
     * }>
     */
    public function listarParaPersona(Persona $persona): array
    {
        // Integracion institucional pendiente de autorizacion.
        // Devolver [] no afirma que la persona carezca de constancias.
        return [];
    }
}
