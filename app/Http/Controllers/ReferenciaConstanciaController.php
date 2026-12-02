<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Models\ReferenciaConstancia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReferenciaConstanciaController extends Controller
{
    private function permitirEdicion(Request $request): void
    {
        // Política conservadora: solo usuarios administradores activos.
        abort_unless(
            $request->user()
                && $request->user()->activo
                && $request->user()->rol === 'administrador',
            403,
            'Solo un administrador activo puede modificar referencias documentales.'
        );
    }

    public function guardar(Request $request, Persona $persona): RedirectResponse
    {
        $this->permitirEdicion($request);

        $datos = $request->validate([
            'origen' => ['required', 'in:historica,inscripcion'],
            'registro_id' => ['required', 'integer', 'min:1'],
            'titulo' => ['required', 'string', 'max:180'],
            'ubicacion' => ['required', 'string', 'max:2048'],
            'anio_documento' => ['nullable', 'integer', 'between:2000,2100'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $ubicacion = trim($datos['ubicacion']);
        $enlaceHttps = preg_match('~^https://[^\s]+$~i', $ubicacion)
            && filter_var($ubicacion, FILTER_VALIDATE_URL)
            && !parse_url($ubicacion, PHP_URL_USER)
            && !parse_url($ubicacion, PHP_URL_PASS);
        $rutaRed = preg_match('~^\\\\[^\\/\r\n]+\\[^\r\n]+$~', $ubicacion);

        if (!$enlaceHttps && !$rutaRed) {
            throw ValidationException::withMessages([
                'ubicacion' => 'Introduce un enlace HTTPS o una ruta UNC de red (\\servidor\carpeta\archivo.pdf).',
            ]);
        }

        $esHistorica = $datos['origen'] === 'historica';
        $tabla = $esHistorica ? 'capacitaciones_historicas' : 'inscripciones';
        abort_unless(
            DB::table($tabla)->where('id', $datos['registro_id'])
                ->where('persona_id', $persona->id)->exists(),
            404,
            'No existe esa capacitación para la persona indicada.'
        );

        $clave = $esHistorica
            ? ['capacitacion_historica_id' => (int) $datos['registro_id']]
            : ['inscripcion_id' => (int) $datos['registro_id']];

        $actual = ReferenciaConstancia::query()->where($clave)->first();
        if ($actual && (int) $actual->persona_id !== (int) $persona->id) {
            abort(409, 'La referencia pertenece a otro expediente.');
        }

        ReferenciaConstancia::query()->updateOrCreate($clave, [
            'persona_id' => $persona->id,
            'capacitacion_historica_id' => $esHistorica ? (int) $datos['registro_id'] : null,
            'inscripcion_id' => $esHistorica ? null : (int) $datos['registro_id'],
            'titulo' => trim($datos['titulo']),
            'ubicacion' => $ubicacion,
            'anio_documento' => $datos['anio_documento'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
            'creado_por_user_id' => $actual?->creado_por_user_id ?? $request->user()->id,
            'actualizado_por_user_id' => $request->user()->id,
        ]);

        return redirect()->route('personas.show', $persona)
            ->with('success', 'Referencia documental guardada. El contenido del PDF no se ha verificado.');
    }

    public function eliminar(Request $request, Persona $persona, ReferenciaConstancia $referencia): RedirectResponse
    {
        $this->permitirEdicion($request);
        abort_unless((int) $referencia->persona_id === (int) $persona->id, 404);
        $referencia->delete();

        return redirect()->route('personas.show', $persona)
            ->with('success', 'Referencia desvinculada. No se ha eliminado ningún PDF.');
    }


    /** Guardar exclusivamente la ruta de la carpeta individual de la persona. */
    public function guardarCarpeta(Request $request, Persona $persona): RedirectResponse
    {
        $this->permitirEdicion($request);
        $datos = $request->validate([
            'ubicacion' => ['required', 'string', 'max:2048'],
        ]);
        $ubicacion = trim($datos['ubicacion']);
        $https = preg_match('~^https://[^\s]+$~i', $ubicacion)
            && filter_var($ubicacion, FILTER_VALIDATE_URL)
            && !parse_url($ubicacion, PHP_URL_USER)
            && !parse_url($ubicacion, PHP_URL_PASS);
        // Dos barras iniciales, nombre de servidor y recurso compartido.
        $unc = str_starts_with($ubicacion, '\\\\') && count(array_filter(explode('\\', substr($ubicacion, 2)))) >= 2 && !preg_match('/[\r\n]/', $ubicacion);
        if (!$https && !$unc) {
            throw ValidationException::withMessages([
                'ubicacion' => 'Usa un enlace HTTPS institucional o una ruta UNC de Windows que comience con dos barras invertidas.',
            ]);
        }
        $ahora = now();
        DB::table('carpetas_constancias_persona')->updateOrInsert(
            ['persona_id' => $persona->id],
            [
                'ubicacion' => $ubicacion,
                'actualizado_por_user_id' => $request->user()->id,
                'updated_at' => $ahora,
            ]
        );
        return redirect()->route('personas.show', $persona)
            ->with('success', 'Carpeta individual vinculada. No se han copiado ni verificado documentos.');
    }

    public function eliminarCarpeta(Request $request, Persona $persona): RedirectResponse
    {
        $this->permitirEdicion($request);
        DB::table('carpetas_constancias_persona')->where('persona_id', $persona->id)->delete();
        return redirect()->route('personas.show', $persona)
            ->with('success', 'Referencia de carpeta eliminada. Los archivos institucionales permanecen intactos.');
    }
}
