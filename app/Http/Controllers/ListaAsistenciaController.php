<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Services\FolioListaAsistenciaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ListaAsistenciaController extends Controller
{
    /**
     * Muestra la vista previa del ANEXO E.
     *
     * Esta acción NO confirma ni consume un folio.
     */
    public function preview(
        CursoProgramado $cursoProgramado,
        FolioListaAsistenciaService $folioService
    ): View {
        $preview =
            $folioService->vistaPrevia(
                $cursoProgramado
            );

        return view(
            'listas-asistencia.preview',
            [
                'preview' =>
                    $preview,

                'cursoProgramado' =>
                    $preview['curso_programado'],

                'snapshot' =>
                    $preview['snapshot'],

                'folio' =>
                    $preview['folio'],

                'numero' =>
                    $preview['numero'],

                'yaConfirmado' =>
                    $preview['ya_confirmado'],
            ]
        );
    }


    /**
     * Muestra la vista previa del comunicado/oficio.
     *
     * Esta acción NO confirma ni consume un folio.
     */
    public function comunicado(
        CursoProgramado $cursoProgramado,
        FolioListaAsistenciaService $folioService
    ): View {
        $preview =
            $folioService->vistaPrevia(
                $cursoProgramado
            );

        $snapshot =
            $preview['snapshot'];

        return view(
            'listas-asistencia.comunicado',
            [
                'preview' =>
                    $preview,

                'cursoProgramado' =>
                    $preview['curso_programado'],

                'snapshot' =>
                    $snapshot,

                'folio' =>
                    $preview['folio'],

                'numero' =>
                    $preview['numero'],

                'yaConfirmado' =>
                    $preview['ya_confirmado'],

                'grupo' =>
                    $snapshot['grupo'] ?? null,

                'curso' =>
                    $snapshot['curso'] ?? null,

                'modalidad' =>
                    $snapshot['modalidad'] ?? null,

                'instructor' =>
                    $snapshot['instructor'] ?? null,

                'participantes' =>
                    collect(
                        $snapshot['participantes'] ?? []
                    ),
            ]
        );
    }


    /**
     * Muestra la vista previa de la lista vertical.
     *
     * Esta acción NO confirma ni consume un folio.
     */
    public function listaVertical(
        CursoProgramado $cursoProgramado,
        FolioListaAsistenciaService $folioService
    ): View {
        $preview =
            $folioService->vistaPrevia(
                $cursoProgramado
            );

        $snapshot =
            $preview['snapshot'];

        return view(
            'listas-asistencia.lista-vertical',
            [
                'preview' =>
                    $preview,

                'cursoProgramado' =>
                    $preview['curso_programado'],

                'snapshot' =>
                    $snapshot,

                'folio' =>
                    $preview['folio'],

                'numero' =>
                    $preview['numero'],

                'yaConfirmado' =>
                    $preview['ya_confirmado'],

                'grupo' =>
                    $snapshot['grupo'] ?? null,

                'curso' =>
                    $snapshot['curso'] ?? null,

                'modalidad' =>
                    $snapshot['modalidad'] ?? null,

                'instructor' =>
                    $snapshot['instructor'] ?? null,

                'participantes' =>
                    collect(
                        $snapshot['participantes'] ?? []
                    ),
            ]
        );
    }


    /**
     * Confirma definitivamente el folio.
     *
     * - Reserva el número.
     * - Guarda el snapshot.
     * - Incrementa la serie.
     *
     * Si ya existe un folio para el curso,
     * el servicio devuelve el mismo y
     * NO consume otro número.
     */
    public function confirmar(
        CursoProgramado $cursoProgramado,
        FolioListaAsistenciaService $folioService
    ): RedirectResponse {
        $registro =
            $folioService->confirmar(
                $cursoProgramado
            );

        return redirect()
            ->route(
                'listas-asistencia.preview',
                $cursoProgramado
            )
            ->with(
                'success',
                'El folio '
                . $registro->folio
                . ' fue confirmado correctamente.'
            );
    }


    /**
     * Genera el PDF definitivo del ANEXO E.
     *
     * IMPORTANTE:
     * solamente se permite generar el PDF
     * cuando el curso ya tiene un folio confirmado.
     *
     * El PDF utiliza el snapshot guardado
     * al momento de la confirmación.
     */
    public function pdf(
        CursoProgramado $cursoProgramado,
        FolioListaAsistenciaService $folioService
    ) {
        $preview =
            $folioService->vistaPrevia(
                $cursoProgramado
            );


        /*
        |--------------------------------------------------------------------------
        | Exigir folio confirmado
        |--------------------------------------------------------------------------
        */

        if (!$preview['ya_confirmado']) {

            return redirect()
                ->route(
                    'listas-asistencia.preview',
                    $cursoProgramado
                )
                ->withErrors([
                    'folio' =>
                        'Debes confirmar el folio antes '
                        . 'de generar el PDF definitivo.',
                ]);

        }


        /*
        |--------------------------------------------------------------------------
        | Snapshot definitivo
        |--------------------------------------------------------------------------
        */

        $snapshot =
            $preview['snapshot'];


        /*
        |--------------------------------------------------------------------------
        | Preparar información para la vista PDF
        |--------------------------------------------------------------------------
        */

        $datos = [

            'preview' =>
                $preview,

            'cursoProgramado' =>
                $preview['curso_programado'],

            'snapshot' =>
                $snapshot,

            'folio' =>
                $preview['folio'],

            'numero' =>
                $preview['numero'],

            'yaConfirmado' =>
                true,

            'grupo' =>
                $snapshot['grupo'] ?? [],

            'curso' =>
                $snapshot['curso'] ?? [],

            'modalidad' =>
                $snapshot['modalidad'] ?? [],

            'instructor' =>
                $snapshot['instructor'] ?? [],

            'participantes' =>
                collect(
                    $snapshot['participantes'] ?? []
                ),

        ];


        /*
        |--------------------------------------------------------------------------
        | Generar PDF
        |--------------------------------------------------------------------------
        */

        $pdf =
            Pdf::loadView(
                'listas-asistencia.pdf',
                $datos
            )
            ->setPaper(
                'a4',
                'landscape'
            );


        /*
        |--------------------------------------------------------------------------
        | Nombre seguro del archivo
        |--------------------------------------------------------------------------
        */

        $folioArchivo =
            str_replace(
                [
                    '/',
                    '\\',
                    ':',
                    '*',
                    '?',
                    '"',
                    '<',
                    '>',
                    '|',
                ],
                '-',
                $preview['folio']
            );


        $nombreArchivo =
            'ANEXO-E-'
            . $folioArchivo
            . '.pdf';


        /*
        |--------------------------------------------------------------------------
        | Descargar PDF
        |--------------------------------------------------------------------------
        */

        return $pdf->download(
            $nombreArchivo
        );
    }
}