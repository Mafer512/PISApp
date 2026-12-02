<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Configura ambos consecutivos de forma ATÓMICA. No reasigna números emitidos.
 * Ejemplo autorizado: php artisan pisapp:grupos:configurar-consecutivo 314 95
 */
class ConfigurarConsecutivoGrupo extends Command
{
    protected $signature = 'pisapp:grupos:configurar-consecutivo '
        . '{recurrente : Próximo número REC} '
        . '{inicial : Próximo número INI}';

    protected $description = 'Configura numeraciones independientes de grupos REC e INI';

    public function handle(): int
    {
        $datos = [
            'REC' => (string) $this->argument('recurrente'),
            'INI' => (string) $this->argument('inicial'),
        ];

        foreach ($datos as $modalidad => $numero) {
            if (!preg_match('/^[1-9][0-9]*$/D', $numero) || strlen($numero) > 12) {
                $this->error("El siguiente consecutivo de $modalidad debe ser entero positivo.");
                return self::FAILURE;
            }
            $datos[$modalidad] = (int) $numero;
        }

        try {
            DB::transaction(function () use ($datos): void {
                // Serializar configuraciones concurrentes sin alterar el contador legado.
                $legacy = DB::table('consecutivos_grupo')
                    ->where('id', 1)->lockForUpdate()->first();
                if (!$legacy) {
                    throw new RuntimeException('Falta la tabla o el registro legado de consecutivos.');
                }

                $mayores = ['REC' => 0, 'INI' => 0];
                foreach (DB::table('grupos')->select('codigo')->cursor() as $grupo) {
                    $codigo = strtoupper(trim((string) $grupo->codigo));
                    if (preg_match('~^AIFA/([1-9][0-9]*)/(REC|INI)/[0-9]{8}/NLU$~D', $codigo, $m)) {
                        $mayores[$m[2]] = max($mayores[$m[2]], (int) $m[1]);
                    }
                }

                $ids = ['REC' => 2, 'INI' => 3];
                foreach ($ids as $modalidad => $id) {
                    $siguiente = $datos[$modalidad];
                    if ($siguiente <= $mayores[$modalidad]) {
                        throw new RuntimeException(
                            "$modalidad: el número $siguiente ya se utilizó o es menor que "
                            . $mayores[$modalidad] . '. No se modificó ningún contador.'
                        );
                    }

                    $fila = DB::table('consecutivos_grupo')
                        ->where('id', $id)->lockForUpdate()->first();
                    if ($fila && $fila->ultimo_numero !== null
                        && (int) $fila->ultimo_numero !== $siguiente - 1) {
                        throw new RuntimeException(
                            "$modalidad: el contador ya tiene un valor distinto. "
                            . 'No se permite reiniciarlo ni sobrescribirlo.'
                        );
                    }
                }

                // Se llega aquí solo si las DOS modalidades pasan las verificaciones.
                foreach ($ids as $modalidad => $id) {
                    $fila = DB::table('consecutivos_grupo')->where('id', $id)->first();
                    if (!$fila) {
                        DB::table('consecutivos_grupo')->insert([
                            'id' => $id,
                            'ultimo_numero' => $datos[$modalidad] - 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } elseif ($fila->ultimo_numero === null) {
                        DB::table('consecutivos_grupo')->where('id', $id)->update([
                            'ultimo_numero' => $datos[$modalidad] - 1,
                            'updated_at' => now(),
                        ]);
                    }
                }
            }, 3);
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info('CORRECTO. Siguientes grupos: REC=' . $datos['REC']
            . ' e INI=' . $datos['INI'] . '. Contadores independientes.');
        return self::SUCCESS;
    }
}
