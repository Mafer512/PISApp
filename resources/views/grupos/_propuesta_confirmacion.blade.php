{{-- Complemento aislado del flujo; no aprueba ni cambia habilitaciones. --}}
@php
    $modalidadVisible = strtoupper(trim((string) ($grupo->modalidadCapacitacion?->nombre ?? 'SIN DEFINIR')));
@endphp
<div class="card" style="border:1px solid #dbe5f0; padding:20px; margin-bottom:20px; border-radius:10px; background:#f8fafc;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <strong style="display:block; font-size:18px; color:#17233c;">Programación del grupo</strong>
            <span style="color:#475569;">Modalidad de capacitación del grupo actual</span>
        </div>
        <strong style="padding:9px 18px; border-radius:22px; background:#17233c; color:#fff; letter-spacing:.04em;">
            {{ $modalidadVisible }}
        </strong>
    </div>
</div>

@foreach ($grupo->cursosProgramados as $cursoParaPropuesta)
    @php
        $candidatosConfirmables = collect($instructoresDisponiblesPorCurso->get($cursoParaPropuesta->id, collect()))
            ->sortBy('id')
            ->values();
        $sugerido = $candidatosConfirmables->first();
    @endphp
    @if ($cursoParaPropuesta->instructor_id === null && $cursoParaPropuesta->sesiones->isNotEmpty() && $grupo->estado === 'programado' && $cursoParaPropuesta->estado === 'programado')
        <div class="card" style="border:1px solid #dbe5f0; padding:18px; border-radius:10px; margin-bottom:16px;">
            <strong style="font-size:17px;">{{ $cursoParaPropuesta->curso?->nombre ?? 'Curso' }}</strong>
            <div style="color:#64748b; margin:6px 0 14px;">Propuesta de instructor · {{ $modalidadVisible }}</div>
            @if ($sugerido)
                <div style="font-size:16px; font-weight:700; margin-bottom:10px;">
                    {{ $sugerido->nombre }}
                </div>
                <div style="color:#166534; margin-bottom:12px;">
                    Instructor elegible y sin conflictos detectados en la programación actual.
                </div>
                <form method="POST" action="{{ route('grupos.cursos.instructor', ['grupo' => $grupo, 'cursoProgramado' => $cursoParaPropuesta]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="instructor_id" value="{{ $sugerido->id }}">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('¿Confirmas a este instructor para el curso?');">
                        Confirmar instructor propuesto
                    </button>
                </form>
                @if ($candidatosConfirmables->count() > 1)
                    <div style="color:#64748b; font-size:12px; margin-top:9px;">
                        Hay {{ $candidatosConfirmables->count() }} instructores disponibles; se muestra automáticamente el primero.
                    </div>
                @endif
            @else
                <div style="color:#92400e;">
                    Todavía no existe una propuesta confirmable para este curso. Revisa el horario y la lista de candidatos del módulo inferior.
                </div>
            @endif
        </div>
    @endif
@endforeach
