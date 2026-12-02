<?php

namespace App\Services;

use App\Models\Grupo;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * INFORMACION, no autorizacion: calcula una lectura provisional de
 * antecedentes para los cursos del grupo actualmente abierto.
 * No escribe datos, no decide inscripciones y no expide constancias.
 */
class VigenciaCandidatosGrupoService
{
    public function evaluar(Grupo $grupo, Collection $candidatos, ?string $fechaCorteProgramada = null): array
    {
        $idsPersonas = $candidatos->pluck('id')->map(fn ($id) => (int) $id)
            ->filter()->unique()->values()->all();
        $cursos = $grupo->cursosProgramados->filter(fn ($programado) => $programado->curso_id)
            ->unique('curso_id')->values();
        $idsCursos = $cursos->pluck('curso_id')->map(fn ($id) => (int) $id)
            ->unique()->values()->all();

        if (!$idsPersonas || !$idsCursos) {
            return [];
        }

        // Dos consultas para TODOS los candidatos, sin consulta por persona.
        $historicos = DB::table('capacitaciones_historicas')
            ->whereIn('persona_id', $idsPersonas)
            ->whereIn('curso_id', $idsCursos)
            ->get([
                'id', 'persona_id', 'curso_id', 'fecha_curso', 'fecha_vencimiento',
                'no_aprobado_1', 'no_aprobado_2', 'no_aprobado_3',
            ]);

        $formales = DB::table('resultados_capacitacion as r')
            ->join('inscripciones as i', 'i.id', '=', 'r.inscripcion_id')
            ->join('cursos_programados as cp', 'cp.id', '=', 'i.curso_programado_id')
            ->where('r.acreditado', true)
            ->whereIn('i.persona_id', $idsPersonas)
            ->whereIn('cp.curso_id', $idsCursos)
            ->get([
                'r.id', 'i.persona_id', 'cp.curso_id',
                'r.fecha_acreditacion as fecha_curso', 'r.fecha_vencimiento',
            ]);

        $antecedentes = [];
        foreach ($historicos as $fila) {
            $antecedentes[(int) $fila->persona_id][(int) $fila->curso_id][] = [
                'id' => (int) $fila->id,
                'fecha' => self::fechaTexto($fila->fecha_curso),
                'vence' => self::fechaTexto($fila->fecha_vencimiento),
                'origen' => 'Histórico Excel (sin PDF verificado)',
                'formal' => false,
                'no_aprobado' => self::tieneMarcaNoAprobado($fila),
            ];
        }
        foreach ($formales as $fila) {
            $antecedentes[(int) $fila->persona_id][(int) $fila->curso_id][] = [
                'id' => (int) $fila->id,
                'fecha' => self::fechaTexto($fila->fecha_curso),
                'vence' => self::fechaTexto($fila->fecha_vencimiento),
                'origen' => 'Resultado acreditado en PISApp',
                'formal' => true,
                'no_aprobado' => false,
            ];
        }

        $diasAlerta = max(0, (int) config('pisapp.dias_proximo_vencer', 30));
        // Para RECURRENTE, la elegibilidad se calcula con la fecha real
        // de inicio del grupo. El resto de usos conserva el corte actual.
        $fechaCorte = $fechaCorteProgramada ?: (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))
            ->format('Y-m-d');
        $salida = [];
        $prioridades = [
            'revisar' => 0,
            'vencido' => 1,
            'proximo' => 2,
            'sin_vencimiento' => 3,
            'sin_historial' => 4,
            'vigente' => 5,
        ];

        foreach ($idsPersonas as $personaId) {
            $detalles = [];
            foreach ($cursos as $programado) {
                $cursoId = (int) $programado->curso_id;
                $filas = $antecedentes[$personaId][$cursoId] ?? [];
                // Se usa el antecedente con fecha más reciente; a igual fecha,
                // prevalece el resultado acreditado dentro de PISApp.
                usort($filas, static function (array $a, array $b): int {
                    return strcmp($b['fecha'] ?? '', $a['fecha'] ?? '')
                        ?: ((int) $b['formal'] <=> (int) $a['formal'])
                        ?: ($b['id'] <=> $a['id']);
                });
                $ultima = $filas[0] ?? null;
                if ($ultima === null) {
                    $estado = self::clasificarFechas(null, null, $fechaCorte, $diasAlerta, false);
                } else {
                    $estado = self::clasificarFechas(
                        $ultima['fecha'], $ultima['vence'], $fechaCorte, $diasAlerta,
                        (bool) $ultima['no_aprobado'], true
                    );
                }
                $estado['curso'] = $programado->curso?->nombre ?? 'Curso del grupo';
                $estado['origen'] = $ultima['origen'] ?? 'Sin antecedente para este curso';
                $detalles[] = $estado;
            }
            usort($detalles, static function (array $a, array $b) use ($prioridades): int {
                return ($prioridades[$a['clave']] ?? 99) <=> ($prioridades[$b['clave']] ?? 99);
            });
            $principal = $detalles[0];
            $salida[$personaId] = [
                'clave' => $principal['clave'],
                'resumen' => count($detalles) === 1
                    ? $principal['etiqueta']
                    : $principal['etiqueta'].' · '.count($detalles).' cursos revisados',
                'detalles' => $detalles,
                'estados' => implode(',', array_unique(array_column($detalles, 'clave'))),
                'cumple_para_recurrente' => self::cumpleProgramaRecurrente($detalles),
                'cumple_para_inicial' => self::cumpleProgramaInicial($detalles),
            ];
        }

        return $salida;
    }

    /**
     * Recurrente: EXISTE un antecedente con vigencia coherente para CADA
     * curso del programa, vigente a la fecha prevista de inicio.
     * No equivale a comprobacion documental de las constancias.
     * No se permite 'revisar', 'sin_historial', 'vencido' ni fechas ausentes.
     */
    public static function cumpleProgramaRecurrente(array $detalles): bool
    {
        if ($detalles === []) {
            return false;
        }
        foreach ($detalles as $detalle) {
            if (!in_array(($detalle['clave'] ?? ''), ['vigente', 'proximo'], true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * INICIAL: ningun curso del PLAN tiene antecedente vigente al INICIO.
     * Acepta solamente 'vencido' o 'sin_historial' en TODOS los cursos.
     * Bloquea fechas dudosas, sin fecha de vencimiento o no aprobadas.
     * 'Sin historial' significa ausencia de registro, no certeza documental.
     */
    public static function cumpleProgramaInicial(array $detalles): bool
    {
        if ($detalles === []) {
            return false;
        }
        foreach ($detalles as $detalle) {
            if (!in_array(($detalle['clave'] ?? ''), ['vencido', 'sin_historial'], true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Clasificacion deliberadamente provisional. No supone que un histórico
     * sea un documento acreditado ni que ausencia de fecha implique vigencia.
     */
    public static function clasificarFechas(
        ?string $fechaCurso,
        ?string $fechaVencimiento,
        string $hoy,
        int $diasAlerta = 30,
        bool $noAprobado = false,
        bool $tieneAntecedente = false
    ): array {
        if (!$tieneAntecedente) {
            return self::estado('sin_historial', 'Sin antecedente para el curso', null, null);
        }
        if ($noAprobado) {
            return self::estado('revisar', 'Por revisar: marca de no aprobación', $fechaCurso, $fechaVencimiento);
        }
        if (!self::fechaValida($fechaCurso) || $fechaCurso < '2000-01-01' || $fechaCurso > $hoy) {
            return self::estado('revisar', 'Por revisar: fecha del curso', $fechaCurso, $fechaVencimiento);
        }
        if ($fechaVencimiento === null || trim($fechaVencimiento) === '') {
            return self::estado('sin_vencimiento', 'Sin vencimiento registrado', $fechaCurso, null);
        }
        if (!self::fechaValida($fechaVencimiento)
            || $fechaVencimiento < '2000-01-01'
            || $fechaVencimiento > '2100-12-31'
            || $fechaVencimiento < $fechaCurso
        ) {
            return self::estado('revisar', 'Por revisar: fecha de vencimiento', $fechaCurso, $fechaVencimiento);
        }
        if ($fechaVencimiento < $hoy) {
            return self::estado('vencido', 'Vencido según fechas', $fechaCurso, $fechaVencimiento);
        }
        $desde = new DateTimeImmutable($hoy);
        $hasta = new DateTimeImmutable($fechaVencimiento);
        $dias = (int) $desde->diff($hasta)->format('%r%a');
        if ($dias <= max(0, $diasAlerta)) {
            return self::estado('proximo', 'Próximo a vencer ('.$dias.' días)', $fechaCurso, $fechaVencimiento);
        }
        return self::estado('vigente', 'Vigente según fechas ('.$dias.' días)', $fechaCurso, $fechaVencimiento);
    }

    private static function estado(string $clave, string $etiqueta, ?string $fecha, ?string $vence): array
    {
        return [
            'clave' => $clave,
            'etiqueta' => $etiqueta,
            'fecha' => self::legible($fecha),
            'vence' => self::legible($vence),
        ];
    }

    private static function legible(?string $fecha): ?string
    {
        if (!self::fechaValida($fecha)) {
            return $fecha ?: null;
        }
        return substr($fecha, 8, 2).'/'.substr($fecha, 5, 2).'/'.substr($fecha, 0, 4);
    }

    private static function fechaValida(?string $fecha): bool
    {
        if ($fecha === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        return $date !== false && $date->format('Y-m-d') === $fecha;
    }

    private static function fechaTexto($fecha): ?string
    {
        if ($fecha === null) {
            return null;
        }
        $texto = trim((string) $fecha);
        return $texto === '' ? null : substr($texto, 0, 10);
    }

    private static function tieneMarcaNoAprobado($fila): bool
    {
        foreach (['no_aprobado_1', 'no_aprobado_2', 'no_aprobado_3'] as $campo) {
            $valor = trim((string) ($fila->{$campo} ?? ''));
            if ($valor !== '' && $valor !== '0') {
                return true;
            }
        }
        return false;
    }
}
