{{-- AUDITORIA HISTORICA: indicadores informativos, no acreditaciones oficiales --}}
<div class="card section-card">
    <div class="section-header">
        <div class="section-title">Auditoría de capacitación histórica</div>
        <div class="section-subtitle">
            Registros importados desde Excel. No equivalen a acreditaciones formales ni a constancias PDF verificadas.
            Incluye personal operativo, no operativo y bajas.
        </div>
    </div>
    <div style="padding: 20px 22px;">
        <div class="summary-grid" style="margin-bottom: 0;">
            <div class="card summary-card"><div class="summary-number">{{ number_format($historicas['total']) }}</div><div class="summary-label">Capacitaciones históricas</div></div>
            <div class="card summary-card"><div class="summary-number">{{ number_format($historicas['con_folio']) }}</div><div class="summary-label">Registros con folio (sin PDF verificado)</div></div>
            <div class="card summary-card"><div class="summary-number vigente">{{ number_format($historicas['vigentes']) }}</div><div class="summary-label">Vigentes (más de {{ $diasProximoVencer }} días)</div></div>
            <div class="card summary-card"><div class="summary-number proxima">{{ number_format($historicas['proximas']) }}</div><div class="summary-label">Próximas a vencer ({{ $diasProximoVencer }} días)</div></div>
            <div class="card summary-card"><div class="summary-number vencida">{{ number_format($historicas['vencidas']) }}</div><div class="summary-label">Vencidas</div></div>
            <div class="card summary-card"><div class="summary-number">{{ number_format($historicas['por_revisar']) }}</div><div class="summary-label">Por revisar (fechas ausentes o inconsistentes)</div></div>
        </div>
        <p class="secondary" style="margin-top: 14px;">
            Clasificación provisional a partir de las fechas almacenadas. Se excluyen de las categorías de vigencia las fechas del curso futuras,
            ausentes o anteriores a 2000, y los vencimientos ausentes, anteriores al curso o fuera de 2000–2100.
            No corrige registros y no certifica cumplimiento institucional.
        </p>
    </div>
</div>
