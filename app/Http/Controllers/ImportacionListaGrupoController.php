<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Models\ParticipanteGrupo;
use App\Models\Persona;
use App\Models\PlanFormacion;
use App\Services\LectorListaGrupoService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportacionListaGrupoController extends Controller
{
    public function index()
    {
        return view('grupos.importar-lista');
    }

    public function previsualizar(
        Request $request,
        LectorListaGrupoService $lector
    ) {
        $request->validate([
            'archivo' => 'required|file|mimes:xlsx|max:10240',
        ]);

        try {
            $datos = $lector->previsualizar(
                $request->file('archivo')->getRealPath()
            );

            $revision = $this->revisarPersonas(
                $datos['participantes']
            );

            return view('grupos.importar-lista', [
                'datos' => $datos,
                'revision' => $revision,
                'nombreArchivo' => $request
                    ->file('archivo')
                    ->getClientOriginalName(),
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'archivo' => 'No fue posible analizar el Excel.',
            ]);
        }
    }

    public function crear(
        Request $request,
        LectorListaGrupoService $lector
    ): RedirectResponse {
        $datosFormulario = $request->validate([
            'archivo' => 'required|file|mimes:xlsx|max:10240',
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'lugar' => 'nullable|string|max:180',
        ]);

        try {
            $datosExcel = $lector->previsualizar(
                $request->file('archivo')->getRealPath()
            );

            if (!empty($datosExcel['errores'])) {
                throw ValidationException::withMessages([
                    'archivo' => 'El Excel tiene advertencias. '
                        . 'Revísalas antes de crear el grupo.',
                ]);
            }

            if (
                count($datosExcel['participantes']) < 1
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'El Excel no contiene participantes.',
                ]);
            }

            $nombreCurso = Str::lower(
                Str::ascii($datosExcel['curso_detectado'] ?? '')
            );

            if (!str_contains($nombreCurso, 'guardias recurrentes')) {
                throw ValidationException::withMessages([
                    'archivo' => 'Este archivo no identifica '
                        . 'una capacitación de Guardias recurrentes.',
                ]);
            }

            $plan = PlanFormacion::with([
                'cursosDelPlan' => function ($query) {
                    $query->orderBy('orden');
                },
            ])->findOrFail(2);

            if (
                !$plan->activo ||
                (int) $plan->perfil_id !== 1 ||
                (int) $plan->modalidad_capacitacion_id !== 2
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'La configuración del plan '
                        . 'Guardia Recurrente ha cambiado.',
                ]);
            }

            $cursos = $plan->cursosDelPlan;

            if (
                $cursos->count() !== 2 ||
                $cursos->pluck('curso_id')->map(
                    fn ($id) => (int) $id
                )->values()->all() !== [1, 2]
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'El plan ya no contiene exactamente '
                        . 'Tronco Común y Guardia de Seguridad.',
                ]);
            }

            if (
                count($datosExcel['participantes']) >
                (int) ($plan->cupo_maximo ?? 25)
            ) {
                throw ValidationException::withMessages([
                    'archivo' => 'La lista supera el cupo del plan.',
                ]);
            }

            foreach ($datosExcel['participantes'] as $participante) {
                if (
                    Str::lower(trim($participante['perfil']))
                    !== 'guardia'
                ) {
                    throw ValidationException::withMessages([
                        'archivo' => 'La lista contiene un perfil '
                            . 'diferente de Guardia.',
                    ]);
                }
            }

            $revision = $this->revisarPersonas(
                $datosExcel['participantes']
            );

            if (!empty($revision['problemas'])) {
                throw ValidationException::withMessages([
                    'archivo' => 'No se creó el grupo: '
                        . 'hay personas faltantes o datos '
                        . 'que necesitan revisión. '
                        . implode(' | ', array_slice(
                            $revision['problemas'],
                            0,
                            5
                        )),
                ]);
            }

            $inicio = CarbonImmutable::parse(
                $datosFormulario['fecha_inicio']
            );

            if ($inicio->isWeekend()) {
                throw ValidationException::withMessages([
                    'fecha_inicio' => 'Selecciona un día hábil '
                        . 'como fecha de inicio.',
                ]);
            }

            $grupo = DB::transaction(function () use (
                $plan,
                $cursos,
                $revision,
                $datosFormulario,
                $inicio
            ) {
                $codigo = 'GR-REC-'
                    . $inicio->format('ymd')
                    . '-'
                    . Str::upper(Str::random(8));

                $grupo = Grupo::create([
                    'perfil_grupo_id' => $plan->perfil_id,
                    'modalidad_capacitacion_id' =>
                        $plan->modalidad_capacitacion_id,
                    'plan_formacion_id' => $plan->id,
                    'modalidad_imparticion_id' => null,
                    'codigo' => $codigo,
                    'fecha_inicio' => $inicio->toDateString(),
                    'lugar' => $datosFormulario['lugar'] ?? null,
                    'cupo_minimo' => $plan->cupo_minimo ?? 10,
                    'cupo_maximo' => $plan->cupo_maximo ?? 25,
                    'estado' => 'programado',
                    'observaciones' =>
                        'Grupo creado desde lista de '
                        . 'Guardias recurrentes. '
                        . 'Pendiente de planificación y aprobación.',
                ]);

                foreach ($revision['personas'] as $personaId) {
                    ParticipanteGrupo::create([
                        'grupo_id' => $grupo->id,
                        'persona_id' => $personaId,
                        'perfil_persona_id' => $plan->perfil_id,
                        'fecha_ingreso' => $inicio->toDateString(),
                        'estado' => 'activo',
                    ]);
                }

                foreach ($cursos as $cursoPlan) {
                    $diaInicio = max(
                        1,
                        (int) $cursoPlan->dia_habil_inicio
                    );

                    $duracion = max(
                        1,
                        (int) ceil(
                            (float) $cursoPlan->duracion_dias_habiles
                        )
                    );

                    $fechaCursoInicio = $this->sumarDiasHabiles(
                        $inicio,
                        $diaInicio - 1
                    );

                    $fechaCursoFin = $this->sumarDiasHabiles(
                        $fechaCursoInicio,
                        $duracion - 1
                    );

                    CursoProgramado::create([
                        'grupo_id' => $grupo->id,
                        'curso_id' => $cursoPlan->curso_id,
                        'instructor_id' => null,
                        'modalidad_imparticion_id' => null,
                        'orden' => $cursoPlan->orden,
                        'fecha_inicio' =>
                            $fechaCursoInicio->toDateString(),
                        'fecha_fin' =>
                            $fechaCursoFin->toDateString(),
                        'lugar' =>
                            $datosFormulario['lugar'] ?? null,
                        'estado' => 'programado',
                        'observaciones' =>
                            'Horario e instructor pendientes.',
                    ]);
                }

                return $grupo;
            });

            return redirect()
                ->route('grupos.planificacion-automatica', $grupo)
                ->with(
                    'success',
                    'Grupo creado con sus participantes y '
                    . 'dos cursos. Revisa la planificación.'
                );

        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'archivo' => 'No se pudo crear el grupo. '
                    . 'La operación fue cancelada.',
            ]);
        }
    }

    private function revisarPersonas(
        array $participantes
    ): array {
        $personas = [];
        $problemas = [];
        $usadas = [];

        foreach ($participantes as $participante) {
            $fila = $participante['fila_excel'];
            $curp = strtoupper(trim($participante['curp']));
            $matricula = strtoupper(trim(
                $participante['matricula']
            ));

            $porCurp = Persona::query()
                ->where('curp', $curp)
                ->get();

            $porMatricula = Persona::query()
                ->where('matricula_gn', $matricula)
                ->get();

            $coincidencias = $porCurp
                ->concat($porMatricula)
                ->unique('id')
                ->values();

            if ($coincidencias->count() === 0) {
                $problemas[] = "Fila {$fila}: persona no registrada.";
                continue;
            }

            if ($coincidencias->count() !== 1) {
                $problemas[] = "Fila {$fila}: "
                    . "CURP y matrícula coinciden con "
                    . "registros diferentes.";
                continue;
            }

            $persona = $coincidencias->first();

            if (
                $persona->curp &&
                strtoupper(trim($persona->curp)) !== $curp
            ) {
                $problemas[] = "Fila {$fila}: CURP diferente "
                    . "en el registro existente.";
                continue;
            }

            if (
                $persona->matricula_gn &&
                strtoupper(trim($persona->matricula_gn))
                    !== $matricula
            ) {
                $problemas[] = "Fila {$fila}: matrícula diferente "
                    . "en el registro existente.";
                continue;
            }

            if (!$persona->activo) {
                $problemas[] = "Fila {$fila}: "
                    . "persona inactiva en PISApp.";
                continue;
            }

            if (isset($usadas[$persona->id])) {
                $problemas[] = "Fila {$fila}: "
                    . "persona repetida en el Excel.";
                continue;
            }

            $usadas[$persona->id] = true;
            $personas[] = $persona->id;
        }

        return [
            'personas' => $personas,
            'coincidencias' => count($personas),
            'problemas' => $problemas,
        ];
    }

    private function sumarDiasHabiles(
        CarbonImmutable $fecha,
        int $cantidad
    ): CarbonImmutable {
        while ($cantidad > 0) {
            $fecha = $fecha->addDay();

            if (!$fecha->isWeekend()) {
                $cantidad--;
            }
        }

        return $fecha;
    }
}
