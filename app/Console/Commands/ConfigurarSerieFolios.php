<?php

namespace App\Console\Commands;

use App\Models\FolioListaAsistencia;
use App\Models\ModalidadCapacitacion;
use App\Models\SerieFolio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Da de alta las series de folios de listas de asistencia (Anexo E) de un año.
 *
 * Sin una serie activa por modalidad y año, la vista previa de la lista de
 * asistencia responde "No existe una serie de folios activa...". La entrega
 * no incluía ningún mecanismo para registrarlas.
 *
 * Igual que pisapp:grupos:configurar-consecutivo, NO inventa numeración
 * oficial: el responsable indica el próximo número de cada modalidad.
 * Nunca reinicia ni sobrescribe una serie que ya tenga folios emitidos.
 *
 * Ejemplo:  php artisan pisapp:folios:configurar-serie 2026 1 1
 * Folio resultante: AIFA/<número>/INI/<ddmmaaaa>/MEX
 */
class ConfigurarSerieFolios extends Command
{
    protected $signature = 'pisapp:folios:configurar-serie '
        . '{anio : Año de la serie (aaaa)} '
        . '{inicial : Próximo número de folio INI} '
        . '{recurrente : Próximo número de folio REC} '
        . '{--prefijo=AIFA} {--sufijo=MEX}';

    protected $description = 'Registra las series de folios INI/REC de listas de asistencia para un año';

    public function handle(): int
    {
        $anio = (string) $this->argument('anio');
        if (!preg_match('/^20[0-9]{2}$/D', $anio)) {
            $this->error('El año debe tener cuatro dígitos (20xx).');

            return self::FAILURE;
        }

        $siguientes = [
            'INICIAL' => (string) $this->argument('inicial'),
            'RECURRENTE' => (string) $this->argument('recurrente'),
        ];
        foreach ($siguientes as $modalidad => $numero) {
            if (!preg_match('/^[1-9][0-9]{0,8}$/D', $numero)) {
                $this->error("El próximo folio de {$modalidad} debe ser un entero positivo.");

                return self::FAILURE;
            }
        }

        $siglas = ['INICIAL' => 'INI', 'RECURRENTE' => 'REC'];

        try {
            DB::transaction(function () use ($anio, $siguientes, $siglas): void {
                foreach ($siguientes as $codigo => $siguiente) {
                    $modalidad = ModalidadCapacitacion::where('codigo', $codigo)->first();
                    if (!$modalidad) {
                        throw new RuntimeException("No existe la modalidad {$codigo}. Ejecuta primero los catálogos.");
                    }

                    $serie = SerieFolio::query()
                        ->where('modalidad_capacitacion_id', $modalidad->id)
                        ->where('anio', (int) $anio)
                        ->lockForUpdate()
                        ->first();

                    $ultimo = (int) $siguiente - 1;

                    if ($serie) {
                        $emitidos = FolioListaAsistencia::where('serie_folio_id', $serie->id)->exists();
                        if ($emitidos || (int) $serie->ultimo_numero !== $ultimo) {
                            throw new RuntimeException(
                                "{$siglas[$codigo]} {$anio}: la serie ya existe (último número "
                                . $serie->ultimo_numero . '). No se permite reiniciarla ni sobrescribirla.'
                            );
                        }

                        continue;
                    }

                    SerieFolio::create([
                        'modalidad_capacitacion_id' => $modalidad->id,
                        'anio' => (int) $anio,
                        'prefijo' => (string) $this->option('prefijo'),
                        'sigla' => $siglas[$codigo],
                        'sufijo' => (string) $this->option('sufijo'),
                        'ultimo_numero' => $ultimo,
                        'activo' => true,
                    ]);
                }
            }, 3);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("CORRECTO. Series {$anio}: próximo INI=" . $siguientes['INICIAL']
            . ', próximo REC=' . $siguientes['RECURRENTE'] . '.');

        return self::SUCCESS;
    }
}
