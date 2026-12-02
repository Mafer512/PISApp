<?php

namespace App\Services;

use App\Models\ModalidadCapacitacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nomenclatura institucional AIFA/NUMERO/REC|INI/DDMMAAAA/NLU.
 * REC e INI utilizan contadores INDEPENDIENTES:
 *   consecutivos_grupo.id = 2  => REC
 *   consecutivos_grupo.id = 3  => INI
 * La fila id=1 se mantiene intacta por compatibilidad con la versión anterior.
 * IMPORTANTE: generar() debe invocarse dentro de DB::transaction().
 */
class CodigoGrupoService
{
    public function generar(ModalidadCapacitacion $modalidad): string
    {
        $codigoModalidad = strtoupper(trim((string) $modalidad->codigo));

        [$abreviatura, $idContador] = match ($codigoModalidad) {
            'RECURRENTE' => ['REC', 2],
            'INICIAL' => ['INI', 3],
            default => [null, null],
        };

        if ($abreviatura === null) {
            throw ValidationException::withMessages([
                'grupo' => 'La modalidad debe ser INICIAL o RECURRENTE.',
            ]);
        }

        // Cada modalidad bloquea exclusivamente su propio contador.
        $contador = DB::table('consecutivos_grupo')
            ->where('id', $idContador)
            ->lockForUpdate()
            ->first();

        if (!$contador || $contador->ultimo_numero === null) {
            throw ValidationException::withMessages([
                'grupo' => 'Los consecutivos institucionales por modalidad no están configurados. '
                    . 'Solicita a un administrador ejecutar el instalador de corrección REC/INI.',
            ]);
        }

        $numero = (int) $contador->ultimo_numero + 1;
        $fechaCreacion = Carbon::now('America/Mexico_City')->format('dmY');
        $codigo = self::formatear($numero, $abreviatura, $fechaCreacion);

        // Protección adicional: un número nunca debe repetirse en la misma modalidad,
        // aunque la fecha de un grupo anterior fuera diferente.
        $mismoNumeroYModalidad = DB::table('grupos')
            ->where('codigo', 'like', 'AIFA/' . $numero . '/' . $abreviatura . '/%/NLU')
            ->exists();

        if ($mismoNumeroYModalidad) {
            throw ValidationException::withMessages([
                'grupo' => 'El consecutivo ' . $numero . ' ya se utilizó en ' . $abreviatura
                    . '. Revisa la numeración institucional antes de continuar.',
            ]);
        }

        DB::table('consecutivos_grupo')
            ->where('id', $idContador)
            ->update([
                'ultimo_numero' => $numero,
                'updated_at' => now(),
            ]);

        return $codigo;
    }

    public static function formatear(int $numero, string $abreviatura, string $fechaCreacion): string
    {
        if ($numero < 1 || !in_array($abreviatura, ['REC', 'INI'], true)
            || !preg_match('/^\d{8}$/D', $fechaCreacion)) {
            throw new \InvalidArgumentException('Datos inválidos para el código de grupo.');
        }

        return 'AIFA/' . $numero . '/' . $abreviatura . '/' . $fechaCreacion . '/NLU';
    }
}
