<?php

namespace App\Http\Middleware;

use App\Models\Grupo;
use App\Models\Persona;
use App\Services\VigenciaCandidatosGrupoService;
use Illuminate\Support\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Capa preventiva para inscripciones MANUALES del grupo actual.
 * No deduce modalidad de fechas importadas: conserva las decisiones
 * de negocio del controlador original y comprueba el resultado.
 *
 * Importante: la empresa debe confirmar la regla institucional para
 * excepciones de perfil y para interpretar historiales incompletos.
 */
class VerificarAltasGrupo
{
    public function handle(Request $request, Closure $next)
    {
        $parametro = $request->route('grupo');
        $grupo = $parametro instanceof Grupo
            ? $parametro
            : Grupo::query()->findOrFail($parametro);

        $datos = $request->validate([
            'personas' => ['required', 'array', 'min:1', 'max:500'],
            'personas.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $ids = array_map('intval', $datos['personas']);

        return DB::transaction(function () use ($grupo, $ids, $next, $request) {
            // El controlador original hace sus propias comprobaciones y
            // bloquea el grupo. Esta guarda no lo reemplaza.
            $grupo = Grupo::query()->whereKey($grupo->getKey())
                ->lockForUpdate()->firstOrFail();

            if ($grupo->estado !== 'programado') {
                throw ValidationException::withMessages([
                    'personas' => 'Solo puedes inscribir participantes en un grupo programado.',
                ]);
            }

            $grupo->loadMissing([
                'planFormacion', 'modalidadCapacitacion', 'cursosProgramados.curso'
            ]);
            if (!$grupo->planFormacion ||
                (int) $grupo->planFormacion->modalidad_capacitacion_id !== (int) $grupo->modalidad_capacitacion_id ||
                (int) $grupo->planFormacion->perfil_id !== (int) $grupo->perfil_grupo_id) {
                throw ValidationException::withMessages([
                    'personas' => 'El perfil o la modalidad del grupo no coinciden con su plan de formación. Revisa la configuración.',
                ]);
            }

            $inscritos = (int) $grupo->participantes()->where('estado', 'activo')->count();
            if ($inscritos + count($ids) > (int) $grupo->cupo_maximo) {
                throw ValidationException::withMessages([
                    'personas' => 'No hay cupo suficiente para las personas seleccionadas.',
                ]);
            }

            $personas = Persona::query()
                ->with('adscripcionActual')
                ->whereIn('id', $ids)
                ->get()->keyBy('id');

            if ($personas->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'personas' => 'Alguna persona seleccionada no existe en PISApp.',
                ]);
            }
            foreach ($ids as $id) {
                $persona = $personas->get($id);
                if (!$persona->activo || !$persona->adscripcionActual ||
                    (int) $persona->adscripcionActual->perfil_id !== (int) $grupo->perfil_grupo_id) {
                    throw ValidationException::withMessages([
                        'personas' => 'Una persona está inactiva o no corresponde al perfil del grupo. Revisa los participantes seleccionados.',
                    ]);
                }
            }

            // Validacion del SERVIDOR: no basta ocultar candidatos en la vista.
            // Recurrente solo acepta coincidencia de perfil (validada arriba) y
            // antecedentes con vigencia valida PARA CADA CURSO del grupo a
            // la fecha de inicio. Las fechas dudosas NO autorizan inscripcion.
            $esRecurrente = mb_strtoupper(trim(
                (string) ($grupo->modalidadCapacitacion?->nombre ?? '')
            )) === 'RECURRENTE';
            if ($esRecurrente) {
                if (!$grupo->fecha_inicio || $grupo->cursosProgramados->isEmpty()) {
                    throw ValidationException::withMessages([
                        'personas' => 'Este grupo recurrente necesita fecha de inicio y cursos programados antes de inscribir.',
                    ]);
                }
                $fechaCorte = Carbon::parse($grupo->fecha_inicio)->format('Y-m-d');
                $evaluados = app(VigenciaCandidatosGrupoService::class)
                    ->evaluar($grupo, $personas->values(), $fechaCorte);
                foreach ($ids as $id) {
                    if (($evaluados[$id]['cumple_para_recurrente'] ?? false) !== true) {
                        throw ValidationException::withMessages([
                            'personas' => 'Hay personas sin vigencia valida para todos los cursos recurrentes de este grupo en la fecha prevista de inicio. Revisa su expediente antes de inscribirlas.',
                        ]);
                    }
                }
            }

            // INICIAL: sin cursos vigentes en el programa al inicio del grupo.
            // Se admiten exclusivamente cursos vencidos o sin antecedente.
            // Fechas dudosas/no aprobadas o sin vencimiento requieren revision,
            // no se consideran iniciales automaticamente.
            $esInicial = mb_strtoupper(trim(
                (string) ($grupo->modalidadCapacitacion?->nombre ?? '')
            )) === 'INICIAL';
            if ($esInicial) {
                if (!$grupo->fecha_inicio || $grupo->cursosProgramados->isEmpty()) {
                    throw ValidationException::withMessages([
                        'personas' => 'El grupo inicial requiere fecha de inicio y cursos programados antes de inscribir.',
                    ]);
                }
                $fechaCorte = Carbon::parse($grupo->fecha_inicio)->format('Y-m-d');
                $evaluados = app(VigenciaCandidatosGrupoService::class)
                    ->evaluar($grupo, $personas->values(), $fechaCorte);
                foreach ($ids as $id) {
                    if (($evaluados[$id]['cumple_para_inicial'] ?? false) !== true) {
                        throw ValidationException::withMessages([
                            'personas' => 'Hay personas con cursos vigentes, fechas dudosas o antecedentes sin vencimiento. No se consideran candidatas INICIALES para todo el plan. Revisa su expediente.',
                        ]);
                    }
                }
            }

            // Conserva el controlador existente y su transacción; si
            // genera inscripciones de otra modalidad, se revierte todo.
            $respuesta = $next($request);

            $filas = DB::table('inscripciones as i')
                ->join('cursos_programados as cp', 'cp.id', '=', 'i.curso_programado_id')
                ->where('cp.grupo_id', $grupo->id)
                ->whereIn('i.persona_id', $ids)
                ->where('i.estado', '<>', 'cancelada')
                ->get(['i.persona_id', 'i.modalidad_capacitacion_id']);

            if ($filas->isEmpty()) {
                // Si el controlador no guardó (por otra validación),
                // no declaramos que se hayan inscrito participantes.
                return $respuesta;
            }
            foreach ($filas as $fila) {
                if ($fila->modalidad_capacitacion_id === null ||
                    (int) $fila->modalidad_capacitacion_id !== (int) $grupo->modalidad_capacitacion_id) {
                    throw ValidationException::withMessages([
                        'personas' => 'La modalidad calculada de una inscripción no coincide con la modalidad única del grupo. No se guardaron esas inscripciones.',
                    ]);
                }
            }

            return $respuesta;
        }, 3);
    }
}
