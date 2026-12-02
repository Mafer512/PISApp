<?php

namespace App\Http\Controllers;

use App\Services\BorradorGruposService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GrupoSugeridoController extends Controller
{
    /**
     * Quitar una persona del borrador.
     */
    public function quitar(
        int $indice,
        int $persona,
        BorradorGruposService $borradorGruposService
    ): RedirectResponse {
        $simulacion =
            $borradorGruposService
                ->simulacionActual();

        if (!$simulacion) {
            return redirect()
                ->route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                    ]
                )
                ->with(
                    'error',
                    'La simulación expiró. Actualiza el análisis antes de editar los grupos.'
                );
        }

        $borradorGruposService
            ->quitar(
                $simulacion,
                $indice,
                $persona
            );

        return redirect()
            ->to(
                route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                        'abierto' => $indice,
                    ]
                )
                . '#sugerencia-'
                . $indice
            )
            ->with(
                'success',
                'La persona fue retirada del borrador y quedó disponible para reasignación.'
            );
    }

    /**
     * Agregar una persona que ya se encuentra
     * disponible para reasignación.
     */
    public function agregar(
        Request $request,
        int $indice,
        BorradorGruposService $borradorGruposService
    ): RedirectResponse {
        $datos =
            $request->validate([
                'persona_id' => [
                    'required',
                    'integer',
                    'min:1',
                ],
            ]);

        $simulacion =
            $borradorGruposService
                ->simulacionActual();

        if (!$simulacion) {
            return redirect()
                ->route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                    ]
                )
                ->with(
                    'error',
                    'La simulación expiró. Actualiza el análisis antes de editar los grupos.'
                );
        }

        $borradorGruposService
            ->agregar(
                $simulacion,
                $indice,
                (int) $datos[
                    'persona_id'
                ]
            );

        return redirect()
            ->to(
                route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                        'abierto' => $indice,
                    ]
                )
                . '#sugerencia-'
                . $indice
            )
            ->with(
                'success',
                'La persona fue agregada al borrador del grupo.'
            );
    }

    /**
     * Buscar participantes por matrícula
     * o nombre dentro del borrador.
     */
    public function buscarCandidatos(
        Request $request,
        int $indice,
        BorradorGruposService $borradorGruposService
    ): JsonResponse {
        $datos =
            $request->validate([
                'q' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                ],
            ]);

        $simulacion =
            $borradorGruposService
                ->simulacionActual();

        if (!$simulacion) {
            return response()
                ->json(
                    [
                        'message' =>
                            'La simulación expiró. Actualiza el análisis.',
                    ],
                    410
                );
        }

        $resultados =
            $borradorGruposService
                ->buscarCandidatos(
                    $simulacion,
                    $indice,
                    $datos[
                        'q'
                    ]
                )
                ->map(
                    fn (
                        array $persona
                    ) => [
                        'persona_id' =>
                            (int) data_get(
                                $persona,
                                'persona_id',
                                0
                            ),

                        'matricula_gn' =>
                            data_get(
                                $persona,
                                'matricula_gn'
                            ),

                        'nombre' =>
                            data_get(
                                $persona,
                                'nombre',
                                'Sin nombre'
                            ),

                        'perfil_codigo' =>
                            data_get(
                                $persona,
                                'perfil_codigo',
                                'Sin perfil'
                            ),

                        'estado_prioritario' =>
                            data_get(
                                $persona,
                                'estado_prioritario',
                                'Sin prioridad'
                            ),

                        'grupo_origen_indice' =>
                            data_get(
                                $persona,
                                'grupo_origen_indice'
                            ),

                        'grupo_origen_numero' =>
                            data_get(
                                $persona,
                                'grupo_origen_numero'
                            ),

                        'origen_tipo' =>
                            data_get(
                                $persona,
                                'origen_tipo'
                            ),
                    ]
                )
                ->values();

        return response()
            ->json([
                'data' =>
                    $resultados,
            ]);
    }

    /**
     * Mover una persona desde otro grupo
     * sugerido o desde disponibles.
     */
    public function reasignar(
        Request $request,
        int $indice,
        BorradorGruposService $borradorGruposService
    ): RedirectResponse {
        $datos =
            $request->validate([
                'persona_id' => [
                    'required',
                    'integer',
                    'min:1',
                ],
            ]);

        $simulacion =
            $borradorGruposService
                ->simulacionActual();

        if (!$simulacion) {
            return redirect()
                ->route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                    ]
                )
                ->with(
                    'error',
                    'La simulación expiró. Actualiza el análisis antes de reasignar participantes.'
                );
        }

        $borradorGruposService
            ->reasignar(
                $simulacion,
                $indice,
                (int) $datos[
                    'persona_id'
                ]
            );

        return redirect()
            ->to(
                route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                        'abierto' => $indice,
                    ]
                )
                . '#sugerencia-'
                . $indice
            )
            ->with(
                'success',
                'La persona fue reasignada correctamente al grupo sugerido.'
            );
    }

    /**
     * Restaurar la composición automática
     * original generada por el motor.
     */
    public function restaurar(
        BorradorGruposService $borradorGruposService
    ): RedirectResponse {
        $simulacion =
            $borradorGruposService
                ->simulacionActual();

        if (!$simulacion) {
            return redirect()
                ->route(
                    'grupos.index',
                    [
                        'sugerencias' => 1,
                    ]
                )
                ->with(
                    'error',
                    'La simulación expiró. Vuelve a ejecutar el análisis.'
                );
        }

        $borradorGruposService
            ->restaurar(
                $simulacion
            );

        return redirect()
            ->route(
                'grupos.index',
                [
                    'sugerencias' => 1,
                ]
            )
            ->with(
                'success',
                'El borrador fue restaurado a la sugerencia automática original.'
            );
    }
}