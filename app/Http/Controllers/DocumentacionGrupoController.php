<?php

namespace App\Http\Controllers;

use App\Models\CursoProgramado;
use App\Models\Grupo;
use App\Services\Documentacion\GeneradorAnexoAService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentacionGrupoController extends Controller
{
    /**
     * Pantalla de documentación de un grupo.
     */
    public function index(Grupo $grupo): View
    {
        $cursos = $grupo->cursosProgramados()
            ->with('curso')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $totalParticipantes = DB::table('participantes_grupo')
            ->where('grupo_id', $grupo->id)
            ->distinct()
            ->count('persona_id');

        $inscripcionesPorCurso = DB::table('inscripciones')
            ->whereIn(
                'curso_programado_id',
                $cursos->pluck('id')->all()
            )
            ->select('curso_programado_id')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('curso_programado_id')
            ->pluck('total', 'curso_programado_id');

        return view('documentacion-grupo.index', [
            'grupo' => $grupo,
            'cursos' => $cursos,
            'totalParticipantes' => $totalParticipantes,
            'inscripcionesPorCurso' => $inscripcionesPorCurso,
        ]);
    }

    /**
     * Descargar el Anexo A en formato DOCX editable.
     */
    public function descargarAnexoA(
        Grupo $grupo,
        CursoProgramado $cursoProgramado,
        GeneradorAnexoAService $generador
    ): StreamedResponse {
        $this->verificarPertenencia(
            $grupo,
            $cursoProgramado
        );

        $participantes = $this->participantesInscritos(
            $grupo,
            $cursoProgramado
        );

        abort_if(
            $participantes->isEmpty(),
            422,
            'No hay participantes inscritos en este curso.'
        );

        $documento = $generador->generar(
            $grupo,
            $cursoProgramado,
            $participantes
        );

        $nombreArchivo = sprintf(
            'Anexo_A_Borrador_Grupo_%d_Curso_%d.docx',
            $grupo->id,
            $cursoProgramado->id
        );

        return response()->streamDownload(
            function () use ($documento) {
                echo $documento;
            },
            $nombreArchivo,
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Validar que el curso pertenezca al grupo abierto.
     */
    private function verificarPertenencia(
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): void {
        abort_unless(
            (int) $cursoProgramado->grupo_id === (int) $grupo->id,
            404,
            'El curso no pertenece al grupo seleccionado.'
        );
    }

    /**
     * Obtener únicamente personas inscritas en este
     * curso y que además pertenezcan al mismo grupo.
     *
     * No se filtra por elegible=true porque el Anexo A
     * preliminar representa inscripción y no acreditación.
     */
    private function participantesInscritos(
        Grupo $grupo,
        CursoProgramado $cursoProgramado
    ): Collection {
        return DB::table('inscripciones as i')
            ->join(
                'personas as p',
                'p.id',
                '=',
                'i.persona_id'
            )
            ->where(
                'i.curso_programado_id',
                $cursoProgramado->id
            )
            ->where('i.estado', 'inscrito')
            ->whereExists(function (Builder $consulta) use ($grupo) {
                $consulta->selectRaw('1')
                    ->from('participantes_grupo as pg')
                    ->whereColumn('pg.persona_id', 'p.id')
                    ->where('pg.grupo_id', $grupo->id)
                    ->where('pg.estado', 'activo');
            })
            ->select(
                'p.id',
                'p.nombres',
                'p.apellido_paterno',
                'p.apellido_materno',
                'p.matricula_gn',
                'p.curp'
            )
            ->distinct()
            ->orderBy('p.apellido_paterno')
            ->orderBy('p.apellido_materno')
            ->orderBy('p.nombres')
            ->get();
    }
}
