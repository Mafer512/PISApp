@extends('layouts.app')
@section('title', 'PISApp - Cursos programados')
@section('page-title', 'Cursos programados')
@section('content')
<div class="card" style="padding:24px;max-width:1400px;margin:0 auto;">
    <h2 style="margin-top:0;">Cursos programados y resultados</h2>
    <p style="color:#64748b">Gestiona las ediciones reales de los cursos, sus fechas, instructores, participantes y calificaciones. El catálogo general de cursos se mantiene independiente.</p>
    <form method="GET" action="{{ route('cursos.operacion.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;margin:16px 0;">
        <input type="search" name="buscar" value="{{ $busqueda }}" placeholder="Curso o código de grupo" style="min-width:260px;max-width:500px;flex:1;padding:10px;border:1px solid #d1d5db;border-radius:7px;">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <a class="btn btn-secondary" href="{{ route('cursos.index') }}">Volver al catálogo</a>
    </form>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;min-width:740px">
            <thead><tr style="text-align:left;background:#f8fafc">
                <th style="padding:12px">Curso</th><th style="padding:12px">Grupo</th><th style="padding:12px">Modalidad</th><th style="padding:12px">Fechas</th><th style="padding:12px">Instructor</th><th style="padding:12px">Acceso</th>
            </tr></thead>
            <tbody>
            @forelse ($cursosProgramados as $programado)
                <tr style="border-top:1px solid #e5e7eb">
                    <td style="padding:12px">{{ $programado->curso?->nombre ?? 'Sin curso' }}</td>
                    <td style="padding:12px">{{ $programado->grupo?->codigo ?? 'Sin grupo' }}</td>
                    <td style="padding:12px">{{ $programado->grupo?->modalidadCapacitacion?->nombre ?? '—' }}</td>
                    <td style="padding:12px">{{ $programado->fecha_inicio?->format('d/m/Y') ?? 'Pendiente' }} – {{ $programado->fecha_fin?->format('d/m/Y') ?? 'Pendiente' }}</td>
                    <td style="padding:12px">{{ $programado->instructor?->nombre ?? 'Pendiente' }}</td>
                    <td style="padding:12px">
                        @if($programado->grupo)
                            <a class="btn btn-secondary" href="{{ route('cursos.operacion.grupo', $programado->grupo) }}">Ver cursos y resultados</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="padding:24px;text-align:center;color:#64748b">No se encontraron cursos programados.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:20px">{{ $cursosProgramados->links() }}</div>
</div>
@endsection
