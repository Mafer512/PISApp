<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportacion DE SOLO LECTURA de antecedentes historicos.
 * No se trata de acreditaciones oficiales ni de constancias verificadas.
 */
class ReporteAuditoriaExportacionController extends Controller
{
    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'curso' => ['nullable', 'string', 'max:30'],
            'estado' => ['nullable', 'in:todos,vigentes,proximas,vencidas,por_revisar'],
        ]);

        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $curso = trim((string) ($filtros['curso'] ?? ''));
        $estado = (string) ($filtros['estado'] ?? 'todos');

        $hoy = Carbon::today()->toDateString();
        $dias = max(0, (int) config('pisapp.dias_proximo_vencer', 30));
        $limite = Carbon::today()->addDays($dias)->toDateString();

        $consulta = DB::table('capacitaciones_historicas as ch')
            ->leftJoin('personas as p', 'p.id', '=', 'ch.persona_id')
            ->leftJoin('cursos as c', 'c.id', '=', 'ch.curso_id')
            ->leftJoin('modalidades_capacitacion as mc', 'mc.id', '=', 'ch.modalidad_capacitacion_id')
            ->select([
                'ch.id as registro_id',
                'p.nombres', 'p.apellido_paterno', 'p.apellido_materno',
                'p.matricula_gn', 'p.curp', 'p.activo as persona_activa',
                'c.nombre as curso_nombre', 'ch.codigo_excel', 'mc.nombre as modalidad',
                'ch.fecha_curso', 'ch.fecha_vencimiento', 'ch.folio',
                'ch.archivo_origen', 'ch.hoja_origen', 'ch.fila_excel',
            ]);

        if ($buscar !== '') {
            $patron = '%' . $buscar . '%';
            $consulta->where(function ($q) use ($patron) {
                $q->where('p.nombres', 'like', $patron)
                    ->orWhere('p.apellido_paterno', 'like', $patron)
                    ->orWhere('p.apellido_materno', 'like', $patron)
                    ->orWhere('p.matricula_gn', 'like', $patron)
                    ->orWhere('p.curp', 'like', $patron)
                    ->orWhereRaw("CONCAT_WS(' ', p.nombres, p.apellido_paterno, p.apellido_materno) LIKE ?", [$patron]);
            });
        }

        if ($curso !== '') {
            $consulta->where('ch.codigo_excel', 'like', '%' . $curso . '%');
        }

        $nombre = 'PISApp_historial_auditoria_' . Carbon::now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($consulta, $estado, $hoy, $limite, $dias) {
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                throw new \RuntimeException('No fue posible iniciar la exportacion.');
            }

            // BOM UTF-8 para caracteres acentuados en Excel Windows.
            fwrite($salida, "\xEF\xBB\xBF");
            $this->filaCsv($salida, [
                'ID historico', 'Nombre', 'Matricula GN', 'CURP', 'Estado de persona',
                'Curso', 'Codigo Excel', 'Modalidad', 'Fecha curso', 'Vencimiento',
                'Folio registrado', 'Estado provisional de fecha',
                'PDF verificado', 'Archivo de origen', 'Hoja', 'Fila',
            ]);

            foreach ($consulta->orderBy('ch.id')->cursor() as $registro) {
                $clasificacion = $this->clasificar(
                    $registro->fecha_curso,
                    $registro->fecha_vencimiento,
                    $hoy,
                    $limite
                );

                if ($estado !== 'todos' && $estado !== $clasificacion['clave']) {
                    continue;
                }

                $nombrePersona = trim(implode(' ', array_filter([
                    $registro->nombres,
                    $registro->apellido_paterno,
                    $registro->apellido_materno,
                ], fn ($parte) => $parte !== null && trim((string) $parte) !== '')));

                $this->filaCsv($salida, [
                    $registro->registro_id,
                    $nombrePersona,
                    $registro->matricula_gn,
                    $registro->curp,
                    $registro->persona_activa === null ? 'Sin dato' : ((int) $registro->persona_activa === 1 ? 'Activo' : 'Inactivo'),
                    $registro->curso_nombre,
                    $registro->codigo_excel,
                    $registro->modalidad,
                    $registro->fecha_curso,
                    $registro->fecha_vencimiento,
                    $registro->folio,
                    $clasificacion['texto'],
                    'No comprobado en esta exportacion',
                    $registro->archivo_origen,
                    $registro->hoja_origen,
                    $registro->fila_excel,
                ]);
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function clasificar(mixed $fechaCurso, mixed $fechaVencimiento, string $hoy, string $limite): array
    {
        $curso = $this->fechaValida($fechaCurso);
        $vencimiento = $this->fechaValida($fechaVencimiento);

        if (
            $curso === null || $vencimiento === null
            || $curso < '2000-01-01' || $curso > $hoy
            || $vencimiento < '2000-01-01' || $vencimiento > '2100-12-31'
            || $vencimiento < $curso
        ) {
            return ['clave' => 'por_revisar', 'texto' => 'Por revisar'];
        }
        if ($vencimiento < $hoy) {
            return ['clave' => 'vencidas', 'texto' => 'Vencida (provisional)'];
        }
        if ($vencimiento <= $limite) {
            return ['clave' => 'proximas', 'texto' => 'Proxima a vencer (provisional)'];
        }
        return ['clave' => 'vigentes', 'texto' => 'Vigente (provisional)'];
    }

    private function fechaValida(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $texto = substr(trim((string) $valor), 0, 10);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m)) {
            return null;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $texto : null;
    }

    /** Protege contra formulas de Excel inyectadas por valores del archivo original. */
    private function celdaSegura(mixed $valor): string
    {
        $texto = (string) ($valor ?? '');
        if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $texto) === 1) {
            return "'" . $texto;
        }
        return $texto;
    }

    private function filaCsv($salida, array $campos): void
    {
        fputcsv($salida, array_map(fn ($valor) => $this->celdaSegura($valor), $campos), ',', '"', '');
    }
}
