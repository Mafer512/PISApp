<?php
namespace App\Services;

use App\Models\AdscripcionPersonal;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\ParticipanteGrupo;
use App\Models\Persona;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Lista nominal institucional autorizada; NO exige historial previo. */
class InscribirListaAutorizadaGrupoService
{
    private function clave(?string $v): string { return strtoupper(preg_replace('/\s+/u', '', trim($v ?? '')) ?? ''); }
    private function normal(?string $v): string { return mb_strtoupper(Str::ascii(trim($v ?? '')), 'UTF-8'); }
    private function estudios(?string $v): ?string
    {
        $v = $this->normal($v);
        if (str_contains($v, 'LICENCIATURA') || str_contains($v, 'INGENIERIA') || str_contains($v, 'MAESTRIA') || str_contains($v, 'DOCTORADO')) return 'LICENCIATURA';
        if (str_contains($v, 'BACHILLERATO') || str_contains($v, 'PREPARATORIA')) return 'BACHILLERATO';
        if (str_contains($v, 'SIN SECUNDARIA') || str_contains($v, 'PRIMARIA')) return 'SIN_SECUNDARIA';
        if (str_contains($v, 'SECUNDARIA')) return 'SECUNDARIA';
        return null;
    }
    private function perfilCorrecto(string $perfil, string $grupo): bool
    {
        $a = $this->normal($perfil); $b = $this->normal($grupo);
        foreach (['COORDINADOR', 'SUPERVISOR', 'INSPECTOR', 'GUARDIA'] as $categoria) {
            if (str_contains($a, $categoria) && str_contains($b, $categoria)) return true;
        }
        return $a !== '' && $a === $b;
    }
    public function importar(Grupo $grupo, array $filas, string $archivo): array
    {
        return DB::transaction(function () use ($grupo, $filas, $archivo) {
            $grupo = Grupo::query()->with('perfilGrupo')->whereKey($grupo->id)->lockForUpdate()->firstOrFail();
            if ($grupo->estado !== 'programado') throw ValidationException::withMessages(['archivo' => 'El grupo ya no está programado.']);
            $cursos = $grupo->cursosProgramados()->lockForUpdate()->get();
            if ($cursos->isEmpty()) throw ValidationException::withMessages(['archivo' => 'El grupo no tiene cursos programados.']);
            $tipo = DB::table('tipos_personal')->where('codigo','GN_AVSEC')->value('id');
            $clasificacion = DB::table('clasificaciones_personal')->where('codigo','SEGURIDAD')->value('id');
            $organizacion = DB::table('organizaciones')->where('codigo','GN')->value('id');
            $estudios = DB::table('escolaridades')->pluck('id','codigo');
            $salida = ['inscritos'=>0,'personas_creadas'=>0,'ya_inscritos'=>0,'pendientes'=>0,'detalles'=>[]];
            $seenCurp=[]; $seenMat=[];
            $lugares = max(0,(int)$grupo->cupo_maximo - $grupo->participantes()->where('estado','activo')->count());
            foreach ($filas as $fila) {
                $curp=$this->clave($fila['curp'] ?? ''); $mat=$this->clave($fila['matricula'] ?? '');
                $numero=(int)($fila['fila'] ?? 0); $nombre=trim((string)($fila['nombre'] ?? ''));
                $error=null;
                if ((!$curp && !$mat) || ($curp && isset($seenCurp[$curp])) || ($mat && isset($seenMat[$mat]))) $error='Duplicado o sin identificación en la lista';
                if ($curp) $seenCurp[$curp]=true;
                if ($mat) $seenMat[$mat]=true;
                if (!$error && !$this->perfilCorrecto((string)($fila['perfil'] ?? ''),(string)($grupo->perfilGrupo?->nombre ?? ''))) $error='Perfil del Excel no corresponde al grupo';
                if (!$error && $lugares < 1) $error='Sin cupo máximo disponible';
                if ($error) { $salida['pendientes']++; $salida['detalles'][]=['fila'=>$numero,'motivo'=>$error]; continue; }
                $coincidencias = Persona::query()->where(function ($q) use ($curp,$mat) {
                    if ($curp) $q->where('curp',$curp);
                    if ($mat) $curp ? $q->orWhere('matricula_gn',$mat) : $q->where('matricula_gn',$mat);
                })->lockForUpdate()->get();
                $persona=$coincidencias->first();
                if ($coincidencias->count()>1) $error='CURP y matrícula identifican a personas distintas';
                if (!$error && $persona && !$persona->activo) $error='Persona existente inactiva: revisar';
                if (!$error && $persona && (($curp && $persona->curp && $this->clave($persona->curp)!==$curp)
                    || ($mat && $persona->matricula_gn && $this->clave($persona->matricula_gn)!==$mat))) $error='Identificación contradictoria con persona existente';
                if ($error) { $salida['pendientes']++; $salida['detalles'][]=['fila'=>$numero,'motivo'=>$error]; continue; }
                if ($persona && ParticipanteGrupo::where('grupo_id',$grupo->id)->where('persona_id',$persona->id)->exists()) {
                    // Reintento: si el participante ya esta en el grupo, no duplicarlo.
                    // Si falta alguna inscripcion al curso, completarla sin repetir el alta.
                    foreach ($cursos as $curso) {
                        Inscripcion::firstOrCreate(['persona_id'=>$persona->id,'curso_programado_id'=>$curso->id], [
                            'modalidad_capacitacion_id'=>$grupo->modalidad_capacitacion_id,
                            'elegible'=>true,
                            'motivo_elegibilidad'=>'Autorizado en lista nominal institucional; sin requisito de historial previo.',
                            'motivo_modalidad'=>'Modalidad del grupo programado segun lista institucional.',
                            'fecha_inscripcion'=>now(), 'estado'=>'inscrito',
                            'observaciones'=>'Origen: lista Excel institucional '.mb_substr($archivo,0,120).'. No acredita conclusion o aprobacion.',
                        ]);
                    }
                    $salida['ya_inscritos']++; continue;
                }
                if (!$persona) {
                    $codigoEstudio=$this->estudios((string)($fila['estudios'] ?? ''));
                    if (!$tipo || !$clasificacion || !$organizacion || !$codigoEstudio || !$estudios->get($codigoEstudio)
                        || !$nombre || mb_strlen($nombre)>150 || mb_strlen($curp)!==18 || !$mat) {
                        $salida['pendientes']++; $salida['detalles'][]=['fila'=>$numero,'motivo'=>'Falta nombre, CURP completa, matrícula, escolaridad o catálogo necesario para alta']; continue;
                    }
                    $persona=Persona::create([
                        'tipo_personal_id'=>$tipo,'clasificacion_personal_id'=>$clasificacion,
                        'escolaridad_id'=>$estudios->get($codigoEstudio),'nombres'=>$nombre,
                        'apellido_paterno'=>'','apellido_materno'=>null,'curp'=>$curp,
                        'matricula_gn'=>$mat,'numero_empleado'=>null,'activo'=>true,
                    ]);
                    AdscripcionPersonal::create([
                        'persona_id'=>$persona->id,'organizacion_id'=>$organizacion,'area_id'=>null,
                        'perfil_id'=>$grupo->perfil_grupo_id,'puesto'=>null,
                        'fecha_inicio'=>now()->toDateString(),'fecha_fin'=>null,'es_actual'=>true,
                    ]);
                    $salida['personas_creadas']++;
                }
                ParticipanteGrupo::create([
                    'grupo_id'=>$grupo->id,'persona_id'=>$persona->id,
                    'perfil_persona_id'=>$grupo->perfil_grupo_id,'fecha_ingreso'=>now()->toDateString(),
                    'estado'=>'activo','motivo_retiro'=>null,
                ]);
                foreach ($cursos as $curso) {
                    Inscripcion::firstOrCreate(['persona_id'=>$persona->id,'curso_programado_id'=>$curso->id], [
                        'modalidad_capacitacion_id'=>$grupo->modalidad_capacitacion_id,
                        'elegible'=>true,
                        'motivo_elegibilidad'=>'Autorizado en lista nominal institucional; sin requisito de historial previo.',
                        'motivo_modalidad'=>'Modalidad del grupo programado según lista institucional.',
                        'fecha_inscripcion'=>now(),'estado'=>'inscrito',
                        'observaciones'=>'Origen: lista Excel institucional '.mb_substr($archivo,0,120).'. No acredita conclusión o aprobación.',
                    ]);
                }
                $salida['inscritos']++; $lugares--;
            }
            return $salida;
        },3);
    }
}
