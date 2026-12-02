{{-- PISAPP_GUIA_AUDITORIA_V1: glosario operativo y exportacion de antecedentes --}}
<div class="card section-card">
    <div class="section-header">
        <div class="section-title">Cómo interpretar este reporte</div>
        <div class="section-subtitle">
            Fecha de consulta: {{ now()->format('d/m/Y') }}.
            Los conteos son registros según su propia fuente, no todos representan personas únicas.
        </div>
    </div>
    <div style="padding: 18px 22px;">
        <div class="table-responsive">
            <table>
                <thead><tr><th>Indicador de la pantalla</th><th>Definición exacta</th><th>Alcance / advertencia</th></tr></thead>
                <tbody>
                    <tr><td>Personal activo</td><td>Personas registradas cuyo campo activo está habilitado.</td><td>No implica tener cursos acreditados. No incluye inactivos.</td></tr>
                    <tr><td>Cursos activos</td><td>Cursos habilitados en el catálogo de cursos.</td><td>No significa que se estén impartiendo ahora.</td></tr>
                    <tr><td>Planes de formación activos</td><td>Planes habilitados para organizar capacitación.</td><td>No es el número de grupos ni de cursos impartidos.</td></tr>
                    <tr><td>Grupos registrados</td><td>Total de grupos guardados, sin distinguir estado.</td><td>No equivale a grupos finalizados o acreditados.</td></tr>
                    <tr><td>Instructores activos</td><td>Instructores habilitados en el catálogo.</td><td>No demuestra asignación o disponibilidad actual.</td></tr>
                    <tr><td>Acreditaciones</td><td>Resultados formales de PISApp con acreditado = verdadero.</td><td>No incluye automáticamente antecedentes importados desde Excel.</td></tr>
                    <tr><td>Vigencias activas</td><td>Resultados acreditados que vencen después del límite de {{ $diasProximoVencer }} días.</td><td>Se calculan sobre acreditaciones formales, no sobre toda la base histórica.</td></tr>
                    <tr><td>Próximas a vencer</td><td>Resultados acreditados con vencimiento entre hoy y los próximos {{ $diasProximoVencer }} días, inclusive.</td><td>Un valor 0 no demuestra ausencia de capacitaciones históricas.</td></tr>
                    <tr><td>Vigencias vencidas</td><td>Resultados acreditados cuya fecha de vencimiento es anterior a hoy.</td><td>Se excluyen antecedentes sin acreditación formal en PISApp.</td></tr>
                    <tr><td>Capacitación histórica</td><td>Registros de cursos importados del concentrado.</td><td>Una persona puede tener muchos registros. La clasificación por fecha es provisional.</td></tr>
                    <tr><td>Registros con folio</td><td>Antecedentes históricos con un valor de folio.</td><td>Un folio no acredita la existencia o autenticidad de un PDF.</td></tr>
                    <tr><td>Por revisar</td><td>Antecedentes con fechas ausentes, futuras o inconsistentes.</td><td>No se corrigen automáticamente ni se cuentan como vigentes o vencidos.</td></tr>
                </tbody>
            </table>
        </div>
        <p class="secondary" style="margin-top: 12px;">
            <strong>Interpretación de los ceros:</strong> pueden indicar que aún no se registraron resultados de acreditación formales.
            No deben leerse como «cero personas capacitadas» cuando existe historial importado.
        </p>
    </div>
</div>

<div class="card section-card">
    <div class="section-header">
        <div class="section-title">Descargar antecedentes de capacitación histórica</div>
        <div class="section-subtitle">
            Exportación de solo lectura de cursos, personas, fechas, folios y origen.
            Abre el archivo CSV en Excel; no contiene ni verifica documentos PDF.
        </div>
    </div>
    <form method="GET" action="{{ route('reportes.auditoria.exportar') }}" class="filters"
          style="grid-template-columns: repeat(3, minmax(150px,1fr)) auto;">
        <div class="form-group">
            <label for="aud_buscar">Nombre, CURP o matrícula</label>
            <input type="text" name="buscar" id="aud_buscar" maxlength="120" placeholder="Opcional">
        </div>
        <div class="form-group">
            <label for="aud_curso">Código de curso Excel</label>
            <input type="text" name="curso" id="aud_curso" maxlength="30" placeholder="Ej. RTC">
        </div>
        <div class="form-group">
            <label for="aud_estado">Clasificación histórica</label>
            <select name="estado" id="aud_estado">
                <option value="todos">Todos los antecedentes</option>
                <option value="vigentes">Vigentes (provisional)</option>
                <option value="proximas">Próximas a vencer</option>
                <option value="vencidas">Vencidas</option>
                <option value="por_revisar">Por revisar</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Descargar CSV para Excel</button>
        </div>
    </form>
    <div style="padding: 12px 22px;">
        <p class="secondary" style="margin:0;">
            Archivo con datos personales: conservar en ubicación autorizada y no compartir fuera de la institución.
            Los archivos CSV son compatibles con Excel, pero no son libros XLSX.
        </p>
    </div>
</div>
