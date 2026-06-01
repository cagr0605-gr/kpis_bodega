<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
require_once __DIR__ . '/../../../Config/db_pruebas.php';
$anio_actual = (int)date('Y');
?>

<style>
    :root {
        --verde: #28a745;
        --amarillo: #ffc107;
        --rojo: #dc3545;
        --primary-dark: #0b2b4f;
        --primary-mid: #1a4a7a;
    }

    .bodega-section-title {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #6c757d;
        margin-bottom: 10px;
    }

    .bodega-sheet {
        border: none;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        background: #fff;
        height: 100%;
        overflow: hidden;
    }

    .bodega-sheet .sheet-header {
        background: linear-gradient(135deg, var(--primary-dark), var(--primary-mid));
        color: #fff;
        padding: 1rem 1.25rem;
        font-weight: 600;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .bodega-sheet .sheet-body {
        padding: 1rem 1.25rem;
    }

    .sheet-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sheet-list li {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        padding: 5px 0;
        border-bottom: 1px solid #f0f2f5;
        font-size: 0.82rem;
    }

    .sheet-list li:last-child { border-bottom: none; }

    .sheet-list .sl-label {
        color: #6c757d;
        font-weight: 600;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.2px;
        min-width: 80px;
        flex-shrink: 0;
    }

    .sheet-list .sl-value {
        color: #212529;
        font-weight: 500;
        text-align: right;
        font-size: 0.82rem;
    }

    .sheet-list .sl-formula {
        font-family: 'Courier New', monospace;
        font-size: 0.75rem;
        background: #f4f6f8;
        padding: 2px 8px;
        border-radius: 4px;
        color: var(--primary-dark);
    }

    .sheet-metas {
        display: flex;
        gap: 6px;
        margin-top: 10px;
        flex-wrap: wrap;
    }

    .sheet-meta-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.72rem;
        font-weight: 600;
    }

    .sheet-meta-badge.meta-verde { background: rgba(40,167,69,0.1); color: #1e7e34; }
    .sheet-meta-badge.meta-amarilla { background: rgba(255,193,7,0.12); color: #856404; }
    .sheet-meta-badge.meta-roja { background: rgba(220,53,69,0.1); color: #a71d2a; }

    /* Analysis Panel */
    .analysis-panel {
        border: none;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        background: #fff;
        height: 100%;
    }

    .analysis-panel .panel-header {
        background: linear-gradient(135deg, #1b5e20, #2e7d32);
        color: #fff;
        padding: 1rem 1.25rem;
        font-weight: 600;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .analysis-panel .panel-body { padding: 1rem 1.25rem; }

    .analysis-panel .form-label {
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.2px;
        color: #6c757d;
        margin-bottom: 4px;
    }

    .analysis-panel .form-control,
    .analysis-panel .form-select {
        font-size: 0.85rem;
        padding: 0.45rem 0.75rem;
        border-radius: 8px;
        border: 2px solid #e2e6ea;
    }

    .analysis-panel .form-control:focus {
        border-color: #2e7d32;
        box-shadow: 0 0 0 3px rgba(46,125,50,0.1);
    }

    .analysis-panel textarea { resize: vertical; min-height: 70px; }

    .analysis-result {
        background: #f6f9fc;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 10px;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .analysis-result .result-item {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 0.82rem;
    }

    .analysis-result .result-item .ri-label { color: #6c757d; font-weight: 500; }
    .analysis-result .result-item .ri-value { font-weight: 700; color: #212529; }

    /* Semáforo */
    .semaforo-circle {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 800;
        color: #fff;
        margin: 0 auto;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        position: relative;
    }

    .semaforo-circle .unidad { font-size: 0.75rem; font-weight: 400; opacity: 0.8; position: absolute; bottom: 16px; }
    .semaforo-circle.verde { background: linear-gradient(135deg, #28a745, #20c997); }
    .semaforo-circle.amarillo { background: linear-gradient(135deg, #ffc107, #fd7e14); }
    .semaforo-circle.rojo { background: linear-gradient(135deg, #dc3545, #e74c3c); }
    .semaforo-circle.sin-datos { background: linear-gradient(135deg, #adb5bd, #6c757d); }

    .stat-item { text-align: center; padding: 0.6rem 0.4rem; border-radius: 10px; background: #f8f9fa; border: 1px solid #eef0f2; }
    .stat-item .stat-value { font-size: 1.1rem; font-weight: 700; color: #212529; }
    .stat-item .stat-label { font-size: 0.68rem; color: #6c757d; font-weight: 600; text-transform: uppercase; letter-spacing: 0.2px; }

    .mini-meses {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 4px;
        margin-top: 0.75rem;
    }

    .mini-mes {
        text-align: center;
        padding: 4px 2px;
        border-radius: 8px;
        font-size: 0.7rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        border: 2px solid transparent;
    }

    .mini-mes:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.08); }
    .mini-mes .mes-label { font-size: 0.6rem; font-weight: 400; color: #6c757d; display: block; }
    .mini-mes .mes-valor { font-size: 0.85rem; font-weight: 700; }
    .mini-mes.mes-verde { background: rgba(40,167,69,0.12); color: #1e7e34; }
    .mini-mes.mes-amarillo { background: rgba(255,193,7,0.15); color: #856404; }
    .mini-mes.mes-rojo { background: rgba(220,53,69,0.12); color: #a71d2a; }
    .mini-mes.mes-sin-datos { background: #f8f9fa; color: #adb5bd; }
    .mini-mes.mes-actual { border-color: var(--primary-dark); border-width: 2px; }

    .chart-container { position: relative; height: 220px; width: 100%; }
    .chart-wrapper { background: #fff; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); padding: 1.25rem; }

    .indicator-selector {
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05);
        padding: 1rem 1.25rem;
    }

    .indicator-selector select {
        font-size: 0.92rem;
        padding: 0.55rem 0.9rem;
        border-radius: 10px;
        border: 2px solid #e2e6ea;
    }

    .indicator-selector select:focus {
        border-color: var(--primary-dark);
        box-shadow: 0 0 0 3px rgba(11,43,79,0.1);
    }

    /* Detail grid modal */
    .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .detail-grid .dg-item { background: #f8f9fa; padding: 10px 14px; border-radius: 8px; }
    .detail-grid .dg-item .dg-label { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.2px; color: #6c757d; font-weight: 600; }
    .detail-grid .dg-item .dg-value { font-size: 1rem; font-weight: 700; color: #212529; margin-top: 2px; }
    .detail-grid .dg-item.full-width { grid-column: 1 / -1; }

    .detalle-obs {
        background: #fefce8;
        border-left: 3px solid #f59e0b;
        padding: 10px 14px;
        border-radius: 8px;
        margin-top: 8px;
        font-size: 0.88rem;
        white-space: pre-line;
    }

    .detalle-obs .dol-label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.2px;
        color: #92400e;
        font-weight: 600;
        margin-bottom: 4px;
    }

    @media (max-width: 768px) {
        .semaforo-circle { width: 80px; height: 80px; font-size: 1.6rem; }
        .mini-meses { grid-template-columns: repeat(4, 1fr); }
        .detail-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">
            <i class="fa-solid fa-warehouse text-primary me-2"></i>
            Dashboard de Bodega
        </h5>
        <p class="text-muted mb-0 small">Seleccione un indicador para ver su ficha, tendencia y registrar análisis</p>
    </div>
</div>

<!-- Selector de indicador -->
<div class="indicator-selector mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-7">
            <label class="form-label small fw-bold text-uppercase text-muted" style="font-size:0.72rem;letter-spacing:0.3px;">
                <i class="fa-solid fa-chart-line me-1"></i> Indicador
            </label>
            <select class="form-select" id="selectIndicador" onchange="cambiarIndicador()">
                <option value="">— Seleccione un indicador —</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-uppercase text-muted" style="font-size:0.72rem;letter-spacing:0.3px;">
                <i class="fa-regular fa-calendar me-1"></i> Año
            </label>
            <select class="form-select" id="selectAnio" onchange="cambiarIndicador()">
                <?php for ($a = $anio_actual - 2; $a <= $anio_actual + 1; $a++): ?>
                    <option value="<?php echo $a; ?>" <?php echo $a === $anio_actual ? 'selected' : ''; ?>><?php echo $a; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex">
            <span class="badge bg-light text-dark d-flex align-items-center gap-1 px-3 py-2 w-100 justify-content-center" style="border-radius:10px;height:42px;">
                <i class="fa-regular fa-circle-check text-success"></i>
                <span id="mesesConDatosLabel" style="font-size:0.82rem;">0 meses</span>
            </span>
        </div>
    </div>
</div>

<!-- Loading -->
<div id="loadingOverlay" style="display:none;">
    <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div>
        <p class="text-muted mt-2 small">Cargando indicadores...</p>
    </div>
</div>

<div id="mainContent" style="display:none;">
    <!-- Fila: Ficha Técnica + Panel de Análisis -->
    <div class="row g-3 mb-4">
        <!-- Izquierda: Ficha Técnica -->
        <div class="col-lg-5">
            <div class="bodega-sheet">
                <div class="sheet-header">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span id="sheetTitle">Ficha Técnica</span>
                </div>
                <div class="sheet-body" id="fichaTecnicaBody">
                    <p class="text-muted small text-center py-3 mb-0">Cargando...</p>
                </div>
            </div>
        </div>

        <!-- Derecha: Análisis -->
        <div class="col-lg-7">
            <div class="analysis-panel">
                <div class="panel-header">
                    <i class="fa-regular fa-pen-to-square"></i>
                    Análisis del Indicador
                    <span class="badge bg-light text-success ms-auto" id="analysisMonthBadge" style="display:none;font-size:0.72rem;">
                        <span id="analysisMonthText"></span>
                    </span>
                </div>
                <div class="panel-body">
                    <div id="analysisNoData" class="text-center py-4">
                        <i class="fa-regular fa-circle-info text-muted" style="font-size:1.5rem;opacity:0.5;"></i>
                        <p class="text-muted small mb-0 mt-2">Seleccione un indicador para comenzar</p>
                    </div>

                    <div id="analysisForm" style="display:none;">
                        <div class="mb-3">
                            <label class="form-label"><i class="fa-regular fa-calendar me-1"></i> Mes con datos</label>
                            <select class="form-select" id="selectAnalysisMes" onchange="cambiarMesAnalisis()">
                                <option value="">— Seleccione un mes —</option>
                            </select>
                        </div>

                        <div class="analysis-result">
                            <span class="result-item"><span class="ri-label">Valor:</span> <span class="ri-value" id="analysisValor">—</span></span>
                            <span class="result-item"><span class="ri-label">Estado:</span> <span class="ri-value" id="analysisEstado"><span class="badge bg-secondary" style="font-size:0.7rem;">—</span></span></span>
                            <span class="result-item"><span class="ri-label">Programados:</span> <span class="ri-value" id="analysisProg">0</span></span>
                            <span class="result-item"><span class="ri-label">Realizados:</span> <span class="ri-value" id="analysisReal">0</span></span>
                        </div>

                        <form id="formObservacion">
                            <input type="hidden" name="id" id="obsId" value="0">
                            <input type="hidden" name="id_indicador" id="obsIdIndicador" value="">
                            <input type="hidden" name="anio" id="obsAnio" value="">
                            <input type="hidden" name="mes" id="obsMes" value="">

                            <div class="mb-2">
                                <label class="form-label"><i class="fa-regular fa-comment me-1"></i> Observación / Análisis</label>
                                <textarea class="form-control" name="observacion" id="obsTexto" rows="3" placeholder="Escriba aquí su análisis del resultado. ¿Se cumplió la meta? ¿Qué acciones se tomaron?"></textarea>
                            </div>

                            <div class="row g-2 align-items-end">
                                <div class="col-md-7">
                                    <label class="form-label"><i class="fa-regular fa-user me-1"></i> Analizado por</label>
                                    <input type="text" class="form-control" name="analizado_por" id="obsAnalista" placeholder="Nombre de quien realiza el análisis" maxlength="200">
                                </div>
                                <div class="col-md-5 text-end">
                                    <button type="button" class="btn btn-success px-4" onclick="guardarObservacion()" style="border-radius:10px;">
                                        <i class="fa-solid fa-save me-1"></i> Guardar Análisis
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfico de tendencia -->
    <div class="chart-wrapper">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">
                <i class="fa-solid fa-chart-bar text-primary me-2"></i>
                Tendencia Mensual
            </h6>
            <span class="badge bg-light text-dark px-3 py-2" style="border-radius:20px;font-size:0.72rem;" id="chartPeriodLabel">—</span>
        </div>
        <div id="chartNoData" class="text-center py-4" style="display:none;">
            <i class="fa-regular fa-chart-bar text-muted" style="font-size:2rem;opacity:0.4;"></i>
            <p class="text-muted small mb-0 mt-2">No hay datos para mostrar</p>
        </div>
        <div id="chartContainer" class="chart-container" style="display:none;">
            <canvas id="chartBodega"></canvas>
        </div>
    </div>
</div>

<!-- Modal detalle (click en barra) -->
<div class="modal fade" id="modalDetalleMes" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-dark), var(--primary-mid)); color: #fff;">
                <h5 class="modal-title"><i class="fa-regular fa-eye me-2"></i> <span id="modalDetalleTitulo">Detalle del Mes</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-2">
                    <span class="badge bg-secondary fs-6" id="detalleMesNombre">—</span>
                </div>
                <div class="detail-grid" id="detalleInfo"></div>
                <div id="detalleObsContainer" class="mt-3">
                    <div class="detalle-obs" id="detalleObsContent" style="display:none;">
                        <div class="dol-label"><i class="fa-regular fa-comment me-1"></i> Observación</div>
                        <span id="detalleObsText"></span>
                    </div>
                    <div id="detalleNoObs" class="text-muted small text-center py-2" style="display:none;">
                        <i class="fa-regular fa-circle me-1"></i> Sin observación registrada
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="analizarMesDesdeModal()">
                    <i class="fa-regular fa-pen-to-square me-1"></i> Analizar este mes
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
var anioBodega = <?php echo $anio_actual; ?>;
var indicadoresList = [];
var resultadosData = [];
var chartInstance = null;
var mesesNombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

$(document).ready(function() {
    cargarIndicadores();
});

function cargarIndicadores() {
    $.ajax({
        url: 'Controlador/indicadores/Bodega/kpi_obtenerIndicadores.php',
        method: 'GET',
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                indicadoresList = r.data.indicadores || [];
                var select = $('#selectIndicador');
                select.empty().append('<option value="">— Seleccione un indicador —</option>');
                $.each(indicadoresList, function(i, ind) {
                    select.append('<option value="' + ind.id + '">' + ind.nombre + '</option>');
                });
                if (indicadoresList.length > 0) {
                    select.val(indicadoresList[0].id);
                    cambiarIndicador();
                }
            }
        }
    });
}

function cambiarIndicador() {
    var idInd = $('#selectIndicador').val();
    anioBodega = parseInt($('#selectAnio').val());
    if (!idInd) {
        $('#mainContent').hide();
        return;
    }
    $('#loadingOverlay').show();
    $('#mainContent').hide();

    $.ajax({
        url: 'Controlador/indicadores/Bodega/kpi_obtenerIndicadores.php',
        method: 'GET',
        data: { id_indicador: idInd, anio: anioBodega },
        dataType: 'json',
        success: function(r) {
            $('#loadingOverlay').hide();
            if (r.status === 'ok') {
                resultadosData = r.data.resultados || [];
                renderizarFichaTecnica(r.data.indicador);
                renderizarSelectorMeses();
                renderizarGrafico();
                $('#mainContent').show();
                var count = resultadosData.filter(function(rr) { return rr.tiene_datos; }).length;
                $('#mesesConDatosLabel').text(count + ' mes' + (count !== 1 ? 'es' : '') + ' con datos');
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        },
        error: function() {
            $('#loadingOverlay').hide();
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error al cargar datos' });
        }
    });
}

function renderizarFichaTecnica(indicador) {
    if (!indicador) return;
    $('#sheetTitle').text(indicador.nombre);

    var desc = indicador.descripcion
        ? '<p class="text-muted small mb-2" style="font-size:0.78rem;line-height:1.4;">' + indicador.descripcion + '</p>'
        : '';

    var autorizadosHtml = '';
    if (indicador.autorizados) {
        autorizadosHtml = indicador.autorizados.split('\n').map(function(n) { return n.trim(); }).filter(function(n) { return n; }).join('<br>');
    }

    var metaVerde = parseFloat(indicador.meta_verde || 100).toFixed(0);
    var metaAmarilla = parseFloat(indicador.meta_amarilla_min || 70).toFixed(0);

    var html = desc +
        '<ul class="sheet-list">' +
            '<li><span class="sl-label">Fórmula</span><span class="sl-value"><span class="sl-formula">' + (indicador.formula || '—') + '</span></span></li>' +
            '<li><span class="sl-label">Unidad</span><span class="sl-value">' + (indicador.unidad_medida || '—') + '</span></li>' +
            '<li><span class="sl-label">Tipo</span><span class="sl-value">' + (indicador.tipo || '—') + '</span></li>' +
            '<li><span class="sl-label">Grupo</span><span class="sl-value">' + (indicador.grupo || '—') + '</span></li>' +
            '<li><span class="sl-label">Perspectiva</span><span class="sl-value">' + (indicador.perspectiva || '—') + '</span></li>' +
            '<li><span class="sl-label">Responsable</span><span class="sl-value">' + (indicador.responsable || '—') + '</span></li>' +
            '<li><span class="sl-label">Fuente</span><span class="sl-value">' + (indicador.fuente_informacion || '—') + '</span></li>' +
            '<li><span class="sl-label">Autorizados</span><span class="sl-value" style="font-size:0.75rem;">' + (autorizadosHtml || '—') + '</span></li>' +
        '</ul>' +
        '<div class="sheet-metas">' +
            '<span class="sheet-meta-badge meta-verde"><i class="fa-solid fa-circle" style="font-size:0.5rem;"></i> Meta ≥ ' + metaVerde + '%</span>' +
            '<span class="sheet-meta-badge meta-amarilla"><i class="fa-solid fa-circle" style="font-size:0.5rem;"></i> Aceptable ≥ ' + metaAmarilla + '%</span>' +
            '<span class="sheet-meta-badge meta-roja"><i class="fa-solid fa-circle" style="font-size:0.5rem;"></i> Malo &lt; ' + metaAmarilla + '%</span>' +
        '</div>';

    $('#fichaTecnicaBody').html(html);
}

function renderizarSelectorMeses() {
    var mesesConDatos = resultadosData.filter(function(r) { return r.tiene_datos; });
    var select = $('#selectAnalysisMes');
    select.empty().append('<option value="">— Seleccione un mes —</option>');

    if (mesesConDatos.length === 0) {
        $('#analysisNoData').show();
        $('#analysisForm').hide();
        return;
    }

    $.each(mesesConDatos, function(i, r) {
        select.append('<option value="' + r.mes + '">' + (mesesNombres[r.mes] || 'Mes ' + r.mes) + ' ' + anioBodega + '</option>');
    });

    $('#analysisNoData').hide();
    $('#analysisForm').show();
    select.val(mesesConDatos[0].mes);
    cambiarMesAnalisis();
}

function cambiarMesAnalisis() {
    var mes = parseInt($('#selectAnalysisMes').val());
    if (!mes) {
        $('#analysisMonthBadge').hide();
        return;
    }

    var r = null;
    $.each(resultadosData, function(i, rd) {
        if (rd.mes === mes) r = rd;
    });
    if (!r) return;

    $('#analysisMonthBadge').show();
    $('#analysisMonthText').text((mesesNombres[mes] || 'Mes ' + mes) + ' ' + anioBodega);

    var valorDisplay = r.valor !== null ? r.valor.toFixed(2) + '%' : '—';
    $('#analysisValor').text(valorDisplay);
    $('#analysisEstado').html(r.valor !== null ? getEstadoBadge(r.estado) : '<span class="badge bg-secondary" style="font-size:0.7rem;">Sin datos</span>');
    $('#analysisProg').text(r.conteos_programados || 0);
    $('#analysisReal').text(r.conteos_realizados || 0);

    $('#obsId').val(r.id || 0);
    $('#obsIdIndicador').val($('#selectIndicador').val());
    $('#obsAnio').val(anioBodega);
    $('#obsMes').val(r.mes);
    $('#obsTexto').val(r.observacion || '');
    $('#obsAnalista').val(r.analizado_por || '');
}

function renderizarGrafico() {
    var mesesConDatos = resultadosData.filter(function(r) { return r.tiene_datos; });

    if (mesesConDatos.length === 0) {
        $('#chartNoData').show();
        $('#chartContainer').hide();
        return;
    }

    $('#chartNoData').hide();
    $('#chartContainer').show();
    $('#chartPeriodLabel').text(anioBodega);

    var labels = [], valores = [], colors = [], borderColors = [];

    for (var m = 0; m < resultadosData.length; m++) {
        var r = resultadosData[m];
        labels.push(r.mes_nombre);
        if (r.tiene_datos && r.valor !== null) {
            valores.push(r.valor);
            if (r.estado === 'V') { colors.push('rgba(40,167,69,0.7)'); borderColors.push('#28a745'); }
            else if (r.estado === 'A') { colors.push('rgba(255,193,7,0.7)'); borderColors.push('#ffc107'); }
            else if (r.estado === 'R') { colors.push('rgba(220,53,69,0.7)'); borderColors.push('#dc3545'); }
            else { colors.push('rgba(108,117,125,0.5)'); borderColors.push('#6c757d'); }
        } else {
            valores.push(null);
            colors.push('rgba(200,200,200,0.2)');
            borderColors.push('#dee2e6');
        }
    }

    if (chartInstance) chartInstance.destroy();

    var ctx = document.getElementById('chartBodega').getContext('2d');
    chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Valor del indicador (%)',
                data: valores,
                backgroundColor: colors,
                borderColor: borderColors,
                borderWidth: 2,
                borderRadius: 4,
                barPercentage: 0.65,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: function(e) {
                var elements = this.getElementsAtEventForMode(e, 'index', { intersect: true }, false);
                if (elements.length > 0) {
                    var idx = elements[0].index;
                    var r = resultadosData[idx];
                    if (r && r.tiene_datos) {
                        abrirDetalleMes(r);
                    }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.parsed.y !== null ? ctx.parsed.y.toFixed(2) + '%' : 'Sin datos';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 110,
                    ticks: { callback: function(v) { return v + '%'; }, font: { size: 10 } },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                },
                x: {
                    ticks: { font: { size: 9 } },
                    grid: { display: false }
                }
            }
        }
    });
}

function abrirDetalleMes(data) {
    var valorDisplay = data.valor !== null ? data.valor.toFixed(2) + '%' : '—';
    $('#modalDetalleTitulo').text((mesesNombres[data.mes] || 'Mes ' + data.mes) + ' ' + anioBodega);
    $('#detalleMesNombre').text((mesesNombres[data.mes] || '').toUpperCase() + ' ' + anioBodega);

    var infoHtml =
        '<div class="dg-item"><div class="dg-label"><i class="fa-solid fa-bullseye me-1"></i> Valor</div><div class="dg-value">' + valorDisplay + '</div></div>' +
        '<div class="dg-item"><div class="dg-label"><i class="fa-solid fa-flag me-1"></i> Estado</div><div class="dg-value">' + getEstadoBadge(data.estado) + '</div></div>' +
        '<div class="dg-item"><div class="dg-label"><i class="fa-regular fa-list me-1"></i> Programados</div><div class="dg-value">' + (data.conteos_programados || 0) + '</div></div>' +
        '<div class="dg-item"><div class="dg-label"><i class="fa-regular fa-circle-check me-1"></i> Realizados</div><div class="dg-value">' + (data.conteos_realizados || 0) + '</div></div>' +
        '<div class="dg-item full-width"><div class="dg-label"><i class="fa-regular fa-user me-1"></i> Analizado por</div><div class="dg-value" style="font-weight:500;font-size:0.9rem;">' + (data.analizado_por || '—') + '</div></div>';

    $('#detalleInfo').html(infoHtml);

    if (data.observacion) {
        $('#detalleObsText').text(data.observacion);
        $('#detalleObsContent').show();
        $('#detalleNoObs').hide();
    } else {
        $('#detalleObsContent').hide();
        $('#detalleNoObs').show();
    }

    $('#modalDetalleMes').data('mes', data.mes).modal('show');
}

function analizarMesDesdeModal() {
    var mes = $('#modalDetalleMes').data('mes');
    $('#modalDetalleMes').modal('hide');
    $('#selectAnalysisMes').val(mes);
    cambiarMesAnalisis();
    $('html, body').animate({ scrollTop: $('.analysis-panel').offset().top - 80 }, 400);
}

function getEstadoBadge(estado) {
    if (estado === 'V') return '<span class="badge" style="background:#28a745;font-size:0.72rem;"><i class="fa-solid fa-check-circle me-1"></i>Meta</span>';
    if (estado === 'A') return '<span class="badge" style="background:#ffc107;color:#856404;font-size:0.72rem;"><i class="fa-solid fa-exclamation-triangle me-1"></i>Aceptable</span>';
    if (estado === 'R') return '<span class="badge" style="background:#dc3545;font-size:0.72rem;"><i class="fa-solid fa-times-circle me-1"></i>Malo</span>';
    return '<span class="badge bg-secondary" style="font-size:0.72rem;">Sin datos</span>';
}

function guardarObservacion() {
    var idInd = $('#selectIndicador').val();
    var mes = $('#obsMes').val();
    if (!idInd || !mes) {
        Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione un indicador y un mes para guardar el análisis.' });
        return;
    }

    var formData = $('#formObservacion').serialize();
    Swal.fire({
        title: 'Guardando...',
        text: 'Por favor espere',
        allowOutsideClick: false,
        didOpen: function() { Swal.showLoading(); }
    });

    $.ajax({
        url: 'Controlador/indicadores/Bodega/kpi_guardarResultado.php',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(r) {
            Swal.close();
            if (r.status === 'ok') {
                Swal.fire({ icon: 'success', title: '¡Guardado!', text: r.message, timer: 1500, showConfirmButton: false });
                cambiarIndicador();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        },
        error: function() {
            Swal.close();
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error al guardar' });
        }
    });
}
</script>
