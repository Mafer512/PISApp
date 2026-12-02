<?php

namespace App\Http\Controllers;

use App\Models\CertificacionInstructor;
use Illuminate\Support\Facades\Storage;

class CertificacionInstructorController extends Controller
{
    /**
     * Visualizar la constancia de certificación
     * asociada al instructor.
     */
    public function constancia(
        CertificacionInstructor $certificacion
    ) {
        if (!$certificacion->archivo_constancia) {
            abort(
                404,
                'Esta certificación no tiene una constancia registrada.'
            );
        }

        if (
            !Storage::disk('local')->exists(
                $certificacion->archivo_constancia
            )
        ) {
            abort(
                404,
                'El archivo de la constancia no fue encontrado.'
            );
        }

        $ruta = Storage::disk('local')->path(
            $certificacion->archivo_constancia
        );

        return response()->file($ruta);
    }
}