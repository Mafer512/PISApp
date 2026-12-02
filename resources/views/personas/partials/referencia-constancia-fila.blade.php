@php
    $claveReferencia = $registro['referencia_tipo'].':'.$registro['referencia_registro_id'];
    $referencia = $referenciasConstancias->get($claveReferencia);
    $puedeEditarReferencia = auth()->check()
        && auth()->user()->activo
        && auth()->user()->rol === 'administrador';
    $ubicacionReferencia = $referencia?->ubicacion ?? '';
    $esEnlaceHttps = str_starts_with(strtolower($ubicacionReferencia), 'https://');
@endphp

@if ($referencia)
    <strong style="font-size:12px;">Enlace registrado</strong>
    <div class="info-label">{{ $referencia->titulo }} · {{ $referencia->anio_documento ?: 'Sin año' }}</div>
    @if ($esEnlaceHttps)
        <a href="{{ $ubicacionReferencia }}" target="_blank" rel="noopener noreferrer">Abrir referencia</a>
    @else
        <div class="info-label">Ruta institucional registrada (requiere acceso de red)</div>
    @endif
    <div class="info-label">PDF no verificado por PISApp</div>
@else
    <span class="info-label">Pendiente de vincular</span>
@endif

@if ($puedeEditarReferencia)
    <details style="margin-top:8px; min-width:230px;">
        <summary style="cursor:pointer; color:#263754; font-weight:600;">
            {{ $referencia ? 'Editar referencia' : 'Vincular constancia' }}
        </summary>
        <form method="POST" action="{{ route('personas.referencias-constancias.guardar', $persona) }}" style="margin-top:10px; display:grid; gap:7px;">
            @csrf
            <input type="hidden" name="origen" value="{{ $registro['referencia_tipo'] }}">
            <input type="hidden" name="registro_id" value="{{ $registro['referencia_registro_id'] }}">
            <label>Título
                <input name="titulo" maxlength="180" required value="{{ $referencia?->titulo ?? 'Constancia de capacitación' }}" style="width:100%;">
            </label>
            <label>Año
                <input name="anio_documento" type="number" min="2000" max="2100" value="{{ $referencia?->anio_documento ?? (is_string($registro['fecha']) ? substr($registro['fecha'], 0, 4) : '') }}" style="width:100%;">
            </label>
            <label>Enlace HTTPS o ruta de red
                <input name="ubicacion" type="text" required maxlength="2048" value="{{ $ubicacionReferencia }}" placeholder="https://intranet... o \servidor\carpeta" style="width:100%;">
            </label>
            <label>Observaciones
                <textarea name="observaciones" rows="2" maxlength="1000" style="width:100%;">{{ $referencia?->observaciones }}</textarea>
            </label>
            <button type="submit" class="btn btn-primary">Guardar referencia</button>
        </form>
        @if ($referencia)
            <form method="POST" action="{{ route('personas.referencias-constancias.eliminar', [$persona, $referencia]) }}" onsubmit="return confirm('¿Desvincular la referencia? No se borrará el PDF.');" style="margin-top:7px;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secondary">Desvincular</button>
            </form>
        @endif
    </details>
@endif
