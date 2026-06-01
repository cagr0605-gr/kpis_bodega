<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php
require_once __DIR__ . '/../../../Config/db_pruebas.php';
$anio_actual = (int)date('Y');
?>

<style>
    /* Layout general */
    .gen-section-title {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #6c757d;
        margin-bottom: 10px;
    }

    /* Tarjeta de selector principal */
    .gen-selector-card {
        border: none;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05);
        background: #fff;
        padding: 1.25rem;
    }

    .gen-selector-card select {
        font-size: 0.92rem;
        padding: 0.55rem 0.9rem;
        border-radius: 10px;
        border: 2px solid #e2e6ea;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .gen-selector-card select:focus {
        border-color: #0b2b4f;
        box-shadow: 0 0 0 3px rgba(11,43,79,0.1);
    }

    /* ===== SEMÁFORO CIRCLE ===== */
    .semaforo-circle {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        font-weight: 800;
        color: #fff;
        margin: 0 auto;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        position: relative;
    }

    .semaforo-circle .unidad {
        font-size: 0.65rem;
        font-weight: 400;
        opacity: 0.8;
        position: absolute;
        bottom: 12px;
    }

    .semaforo-circle.verde { background: linear-gradient(135deg, #28a745, #20c997); }
    .semaforo-circle.amarillo { background: linear-gradient(135deg, #ffc107, #fd7e14); }
    .semaforo-circle.rojo { background: linear-gradient(135deg, #dc3545, #e74c3c); }
    .semaforo-circle.sin-datos { background: linear-gradient(135deg, #adb5bd, #6c757d); }

    /* ===== CARD VIEW (Todos los indicadores) ===== */
    .card-indicator {
        border: none;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        overflow: hidden;
    }

    .card-indicator:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.10);
    }

    .card-indicator .card-header {
        border-bottom: none;
        padding: 1rem 1.25rem;
        font-weight: 600;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #fff;
    }

    .card-indicator .card-body {
        padding: 1.25rem;
    }

    .card-indicator .mini-meses {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 4px;
        margin-top: 0.75rem;
    }

    .card-indicator .mini-mes {
        text-align: center;
        padding: 4px 2px;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        border: 1px solid transparent;
    }

    .card-indicator .mini-mes:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    }

    .card-indicator .mini-mes .mes-label {
        font-size: 0.6rem;
        font-weight: 400;
        color: #6c757d;
        display: block;
    }

    .card-indicator .mini-mes .mes-valor { font-size: 0.85rem; font-weight: 700; }

    .card-indicator .mini-mes.mes-verde { background: rgba(40,167,69,0.12); color: #1e7e34; }
    .card-indicator .mini-mes.mes-amarillo { background: rgba(255,193,7,0.15); color: #856404; }
    .card-indicator .mini-mes.mes-rojo { background: rgba(220,53,69,0.12); color: #a71d2a; }
    .card-indicator .mini-mes.mes-sin-datos { background: #f8f9fa; color: #adb5bd; }
    .card-indicator .mini-mes.mes-actual { border-color: #0b2b4f; border-width: 2px; }

    /* Modal Detalle de Ubicaciones */
    .detalle-resumen {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        background: #f6f9fc;
        border-radius: 10px;
        padding: 10px 14px;
    }

    .detalle-resumen .dr-item {
        display: flex;
        flex-direction: column;
    }

    .detalle-resumen .dr-item .dr-label {
        font-size: 0.65rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.2px;
        color: #6c757d;
    }

    .detalle-resumen .dr-item .dr-value {
        font-size: 0.9rem;
        font-weight: 700;
        color: #212529;
    }

    .detalle-analisis {
        border: 1px solid #e8e8e8;
        border-radius: 10px;
        overflow: hidden;
    }

    .detalle-analisis .da-header {
        background: #fefce8;
        border-bottom: 1px solid #e8e8e8;
        padding: 8px 14px;
        font-size: 0.78rem;
        font-weight: 700;
        color: #92400e;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .detalle-analisis .da-row {
        display: flex;
        padding: 6px 14px;
        border-bottom: 1px solid #f0f2f5;
        font-size: 0.82rem;
    }

    .detalle-analisis .da-row:last-child { border-bottom: none; }

    .detalle-analisis .da-row .da-label {
        font-weight: 600;
        color: #6c757d;
        min-width: 110px;
        flex-shrink: 0;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }

    .detalle-analisis .da-row .da-text {
        margin: 0;
        white-space: pre-line;
        color: #212529;
    }

    .table-detalle-ubicaciones tbody tr td {
        padding: 5px 8px;
        font-size: 0.8rem;
        vertical-align: middle;
    }

    .table-detalle-ubicaciones thead th {
        padding: 6px 8px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #6c757d;
        background: #f0f2f5;
        position: sticky;
        top: 0;
        z-index: 1;
    }

    /* Barra de filtro tabla modal */
    .detalle-filtro {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #f8f9fa;
        border-radius: 8px;
        padding: 8px 12px;
        margin-bottom: 10px;
    }
    .detalle-filtro .form-control {
        font-size: 0.78rem;
        padding: 0.35rem 0.6rem;
        border-radius: 6px;
        border: 1.5px solid #dee2e6;
        flex: 1;
        min-width: 0;
    }
    .detalle-filtro .form-control:focus {
        border-color: #0b2b4f;
        box-shadow: 0 0 0 2px rgba(11,43,79,0.08);
    }
    .detalle-filtro .form-check-input:checked {
        background-color: #dc3545;
        border-color: #dc3545;
    }
    .detalle-filtro .form-check-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #6c757d;
        cursor: pointer;
    }
    .detalle-filtro .badge-filtro-count {
        font-size: 0.65rem;
        background: #6c757d;
        color: #fff;
        padding: 1px 7px;
        border-radius: 10px;
        font-weight: 600;
    }

    /* Resaltado de filas con diferencia en el modal */
    .tr-diferencia {
        background: #fff0f0 !important;
        transition: background 0.2s;
    }
    .tr-diferencia:hover {
        background: #ffe0e0 !important;
    }
    .tr-diferencia .badge-diff {
        background: #dc3545;
        color: #fff;
        font-size: 0.7rem;
        padding: 2px 6px;
        border-radius: 10px;
        font-weight: 600;
    }
    .tr-correcto {
        background: #f6fff6 !important;
    }
    .tr-correcto .badge-ok {
        background: #28a745;
        color: #fff;
        font-size: 0.65rem;
        padding: 1px 6px;
        border-radius: 10px;
        font-weight: 600;
    }


    /* ===== SPARKLINE (minigráfico con ejes X e Y) ===== */
    .sparkline-wrap {
        margin-top: 4px;
        padding-top: 4px;
        border-top: 1px solid #f0f2f5;
    }

    .sparkline-label {
        font-size: 0.65rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #adb5bd;
        margin-bottom: 4px;
    }

    .sparkline-chart {
        display: flex;
        gap: 3px;
        height: 150px;
    }

    .spark-yaxis {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 0 5px 20px 0;
        flex-shrink: 0;
        width: 38px;
        text-align: right;
    }

    .spark-yaxis span {
        font-size: 0.6rem;
        font-weight: 500;
        color: #adb5bd;
        line-height: 0;
    }

    .spark-bars-container {
        flex: 1;
        position: relative;
    }

    .spark-grid {
        position: absolute;
        inset: 0 0 20px 0;
    }

    .spark-grid-line {
        position: absolute;
        left: 0;
        right: 0;
        border-top: 1px dashed rgba(0,0,0,0.07);
    }

    .spark-bars {
        display: flex;
        align-items: flex-end;
        height: calc(100% - 20px);
        position: relative;
        z-index: 1;
        gap: 1px;
    }

    .spark-bar-col {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
        justify-content: flex-end;
        min-width: 0;
    }

    .spark-bar {
        width: 75%;
        min-height: 3px;
        border-radius: 3px 3px 0 0;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .spark-bar:hover {
        opacity: 0.7;
        transform: scaleY(1.06);
        transform-origin: bottom;
    }

    .spark-verde { background: linear-gradient(to top, #28a745, #5dd879); }
    .spark-amarillo { background: linear-gradient(to top, #ffc107, #ffdb5c); }
    .spark-rojo { background: linear-gradient(to top, #dc3545, #e97885); }
    .spark-sin-datos { background: #e9ecef; height: 3px !important; }

    .spark-xlabel {
        font-size: 0.55rem;
        color: #6c757d;
        text-align: center;
        margin-top: 2px;
        line-height: 1;
        height: 16px;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
        white-space: nowrap;
        display: block;
    }

    @media (max-width: 768px) {
        .card-indicator .mini-meses { grid-template-columns: repeat(4, 1fr); }
        .detalle-resumen { grid-template-columns: repeat(2, 1fr); }
    }
</style>

<!-- ==================== CONTENIDO ==================== -->

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h5 class="fw-bold mb-1">
            <i class="fa-solid fa-chart-pie text-success me-2"></i>
            Indicadores — Vista General
        </h5>
        <p class="text-muted mb-0 small">Análisis, observaciones y tendencia de indicadores</p>
    </div>
</div>

<!-- Selector de área, indicador y año -->
<div class="gen-selector-card mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-bold text-uppercase text-muted" style="font-size:0.72rem;letter-spacing:0.3px;">
                <i class="fa-solid fa-building me-1"></i> Área (Proceso)
            </label>
            <select class="form-select" id="selectProceso" onchange="cambiarProceso()">
                <option value="">— Todas las áreas —</option>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-bold text-uppercase text-muted" style="font-size:0.72rem;letter-spacing:0.3px;">
                <i class="fa-solid fa-chart-line me-1"></i> Indicador
            </label>
            <select class="form-select" id="selectIndicador" onchange="cargarDatos()">
                <option value="">— Todos los indicadores del área —</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-uppercase text-muted" style="font-size:0.72rem;letter-spacing:0.3px;">
                <i class="fa-regular fa-calendar me-1"></i> Año
            </label>
            <select class="form-select" id="selectAnio" onchange="cargarDatos()">
                <?php for ($a = $anio_actual - 2; $a <= $anio_actual + 1; $a++): ?>
                    <option value="<?php echo $a; ?>" <?php echo $a === $anio_actual ? 'selected' : ''; ?>><?php echo $a; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-1 d-flex">
            <span class="badge bg-light text-dark d-flex align-items-center gap-1 px-3 py-2 w-100 justify-content-center" style="border-radius:10px;height:42px;">
                <i class="fa-regular fa-circle-check text-success"></i>
                <span id="mesesConDatosLabel" style="font-size:0.82rem;">0</span>
            </span>
        </div>
    </div>
</div>

<div id="loadingOverlay" style="display:none;">
    <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="text-muted mt-2 small">Cargando...</p>
    </div>
</div>

<!-- Vista Tarjetas (por área, todos o indicador específico) -->
<div id="cardsView">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">
            <i class="fa-solid fa-chart-simple text-primary me-2"></i>
            <span id="cardsViewTitle">Indicadores</span>
        </h6>
        <span class="badge bg-light text-dark px-3 py-2" id="cardsYearBadge" style="border-radius:20px;font-size:0.78rem;"><?php echo $anio_actual; ?></span>
    </div>
    <div id="indicadoresCardsContainer" class="row g-4"></div>
</div>

<!-- Modal detalle de ubicaciones (click en mini-mes de la tarjeta) -->
<div class="modal fade" id="modalDetalleUbicaciones" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #0b2b4f, #1a4a7a); color: #fff;">
                <h5 class="modal-title"><i class="fa-regular fa-eye me-2"></i> <span id="detalleModTitulo">Detalle del Mes</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Resumen -->
                <div class="detalle-resumen" id="detalleResumen">
                    <div class="dr-item">
                        <span class="dr-label">Indicador</span>
                        <span class="dr-value" id="detalleIndicadorNombre">—</span>
                    </div>
                    <div class="dr-item">
                        <span class="dr-label">Mes</span>
                        <span class="dr-value" id="detalleMesNombre">—</span>
                    </div>
                    <div class="dr-item">
                        <span class="dr-label">Valor</span>
                        <span class="dr-value" id="detalleValor">—</span>
                    </div>
                    <div class="dr-item">
                        <span class="dr-label">Estado</span>
                        <span class="dr-value" id="detalleEstado"><span class="badge bg-secondary">—</span></span>
                    </div>
                    <div class="dr-item">
                        <span class="dr-label" id="detalleProgLabel">Programados</span>
                        <span class="dr-value" id="detalleProg">0</span>
                    </div>
                    <div class="dr-item">
                        <span class="dr-label" id="detalleRealLabel">Realizados</span>
                        <span class="dr-value" id="detalleReal">0</span>
                    </div>
                    <div class="dr-item" id="detalleFisicoItem" style="display:none;">
                        <span class="dr-label" id="detalleFisicoLabel">Total Físico</span>
                        <span class="dr-value" id="detalleFisico">0</span>
                    </div>
                </div>

                <!-- Tabla de ubicaciones (Indicador 1) o Items (Indicador 2) -->
                <div id="detalleTablaContainer" class="mt-3" style="display:none;">
                    <h6 class="fw-bold mb-2" style="font-size:0.82rem;" id="detalleTablaTitulo">Ubicaciones Programadas</h6>
                    <!-- Barra de filtro (solo visible para Indicador 2) -->
                    <div id="detalleFiltro" class="detalle-filtro" style="display:none;">
                        <i class="fa-solid fa-search text-muted" style="font-size:0.75rem;"></i>
                        <input type="text" class="form-control" id="filtroItemSearch" placeholder="Buscar por código de item..." oninput="filtrarTablaItems()">
                        <div class="form-check mb-0 d-flex align-items-center gap-1">
                            <input class="form-check-input" type="checkbox" id="filtroSoloDiferencias" checked onchange="filtrarTablaItems()">
                            <label class="form-check-label" for="filtroSoloDiferencias">
                                <i class="fa-solid fa-triangle-exclamation me-1" style="color:#dc3545;font-size:0.65rem;"></i>Solo diferencias
                            </label>
                        </div>
                        <span class="badge-filtro-count" id="filtroItemsCount">0</span>
                    </div>
                    <div class="table-responsive" style="max-height:260px;overflow-y:auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead style="position:sticky;top:0;z-index:1;background:#f0f2f5;">
                                <tr>
                                    <th style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:#6c757d;padding:6px 8px;">#</th>
                                    <th style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:#6c757d;padding:6px 8px;" id="detalleTablaCol1">Ubicación</th>
                                    <th style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:#6c757d;padding:6px 8px;" id="detalleTablaCol2">Estado</th>
                                    <th style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:#6c757d;padding:6px 8px;" id="detalleTablaCol3">Fecha</th>
                                    <th style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:#6c757d;padding:6px 8px;" id="detalleTablaCol4">Diferencia</th>
                                </tr>
                            </thead>
                            <tbody id="detalleTablaBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Análisis (solo lectura) -->
                <div class="detalle-analisis mt-3" id="detalleAnalisisContainer">
                    <div class="da-header">
                        <i class="fa-regular fa-comment me-1"></i> Análisis del Indicador
                    </div>
                    <div id="detalleAnalisisContent">
                        <div id="detalleAnalisisDatos">
                            <div class="da-row">
                                <span class="da-label">Analizado por</span>
                                <span class="da-value" id="detalleAnalista">—</span>
                            </div>
                            <div class="da-row">
                                <span class="da-label">Observación</span>
                                <p class="da-text" id="detalleObservacion">—</p>
                            </div>
                        </div>
                        <div id="detalleNoAnalisis" class="text-center py-3">
                            <i class="fa-regular fa-circle-info text-muted" style="font-size:1.2rem;opacity:0.5;"></i>
                            <p class="text-muted small mb-0 mt-1">Este mes aún no tiene análisis registrado</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
var anioGeneral = <?php echo $anio_actual; ?>;
var indicadoresList = [];
var procesosList = [];
var mesesNombres = [
    '','Enero','Febrero','Marzo','Abril','Mayo','Junio',
    'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'
];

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
                procesosList = r.data.procesos || [];

                // Poblar selector de proceso
                var selPro = $('#selectProceso');
                selPro.empty().append('<option value="">— Todas las áreas —</option>');
                $.each(procesosList, function(i, p) {
                    selPro.append('<option value="' + p + '">' + p + '</option>');
                });

                // Poblar selector de indicador
                var selInd = $('#selectIndicador');
                selInd.empty()
                    .append('<option value="">— Seleccione un indicador —</option>');
                $.each(indicadoresList, function(i, ind) {
                    selInd.append('<option value="' + ind.id + '">' + ind.nombre + '</option>');
                });
            }
        }
    });
}

function cambiarProceso() {
    var proc = $('#selectProceso').val();
    var selInd = $('#selectIndicador');

    // Filtrar las opciones del selector de indicador según el área
    selInd.find('option').each(function() {
        var val = $(this).val();
        // Siempre mostrar las opciones vacía y 'all'
        if (val === '' || val === 'all') return;
        
        if (proc) {
            // Buscar el indicador en la lista
            var ind = null;
            for (var i = 0; i < indicadoresList.length; i++) {
                if (indicadoresList[i].id == val) {
                    ind = indicadoresList[i];
                    break;
                }
            }
            $(this).toggle(ind && ind.proceso === proc);
        } else {
            $(this).show();
        }
    });

    cargarDatos();
}

function cargarDatos() {
    var idInd = $('#selectIndicador').val();
    var proc = $('#selectProceso').val();
    anioGeneral = parseInt($('#selectAnio').val());


    if (!idInd) {
        $('#cardsView').hide();
        $('#mesesConDatosLabel').text('0');
        return;
    }

    $('#loadingOverlay').show();
    $('#cardsView').hide();
    $('#mesesConDatosLabel').text('...');

    // Ambos casos (all e indicador específico) usan el mismo endpoint
    $.ajax({
        url: 'Controlador/indicadores/Bodega/kpi_obtenerDatosBodega.php',
        method: 'GET',
        data: { anio: anioGeneral },
        dataType: 'json',
        success: function(r) {
            $('#loadingOverlay').hide();
            if (r.status === 'ok') {
                var indicadores = r.indicadores || [];

                // Filtrar por proceso si está seleccionado
                if (proc) {
                    indicadores = indicadores.filter(function(ind) {
                        return ind.proceso === proc;
                    });
                }

                // Si es un indicador específico, filtrar a solo ese
                if (idInd !== 'all') {
                    indicadores = indicadores.filter(function(ind) {
                        return ind.id == idInd;
                    });
                }

                // Título según el caso
                if (idInd === 'all') {
                    $('#cardsViewTitle').text(proc ? 'Indicadores — ' + proc : 'Todos los Indicadores');
                } else if (indicadores.length > 0) {
                    $('#cardsViewTitle').text(indicadores[0].nombre);
                }

                renderizarCardsIndicadores(indicadores);
                $('#cardsView').show();
                $('#cardsYearBadge').text(anioGeneral);

                // Contar total de meses con datos
                var totalMeses = 0;
                $.each(indicadores, function(i, ind) {
                    $.each(ind.meses || [], function(m, md) {
                        if (md.valor !== null) totalMeses++;
                    });
                });
                $('#mesesConDatosLabel').text(totalMeses);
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

    var autorizadosHtml = '';
    if (indicador.autorizados) {
        autorizadosHtml = indicador.autorizados.split('\n').map(function(n) {
            return n.trim();
        }).filter(function(n) {
            return n;
        }).join('<br>');
    }

    var desc = indicador.descripcion ? `<p class="text-muted small mb-2" style="font-size:0.78rem;line-height:1.4;">${indicador.descripcion}</p>` : '';

    var metaVerde = parseFloat(indicador.meta_verde || 100).toFixed(0);
    var metaAmarilla = parseFloat(indicador.meta_amarilla_min || 70).toFixed(0);

    var html = `
        ${desc}
        <ul class="sheet-list">
            <li>
                <span class="sl-label">Fórmula</span>
                <span class="sl-value"><span class="sl-formula">${indicador.formula || '—'}</span></span>
            </li>
            <li>
                <span class="sl-label">Unidad</span>
                <span class="sl-value">${indicador.unidad_medida || '—'}</span>
            </li>
            <li>
                <span class="sl-label">Tipo</span>
                <span class="sl-value">${indicador.tipo || '—'}</span>
            </li>
            <li>
                <span class="sl-label">Grupo</span>
                <span class="sl-value">${indicador.grupo || '—'}</span>
            </li>
            <li>
                <span class="sl-label">Perspectiva</span>
                <span class="sl-value">${indicador.perspectiva || '—'}</span>
            </li>
            <li>
                <span class="sl-label">Responsable</span>
                <span class="sl-value">${indicador.responsable || '—'}</span>
            </li>
            <li>
                <span class="sl-label">Fuente</span>
                <span class="sl-value">${indicador.fuente_informacion || '—'}</span>
            </li>
            <li>
                <span class="sl-label">Autorizados</span>
                <span class="sl-value" style="text-align:right;font-size:0.75rem;">${autorizadosHtml || '—'}</span>
            </li>
        </ul>
        <div class="sheet-metas">
            <span class="sheet-meta-badge meta-verde">
                <i class="fa-solid fa-circle" style="font-size:0.5rem;"></i>
                Meta ≥ ${metaVerde}%
            </span>
            <span class="sheet-meta-badge meta-amarilla">
                <i class="fa-solid fa-circle" style="font-size:0.5rem;"></i>
                Aceptable ≥ ${metaAmarilla}%
            </span>
            <span class="sheet-meta-badge meta-roja">
                <i class="fa-solid fa-circle" style="font-size:0.5rem;"></i>
                Malo &lt; ${metaAmarilla}%
            </span>
        </div>
    `;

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
        select.append(`<option value="${r.mes}">${r.mes_completo} ${anioGeneral}</option>`);
    });

    $('#analysisNoData').hide();
    $('#analysisForm').show();

    // Seleccionar el primer mes automáticamente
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

    // Mostrar badge del mes
    $('#analysisMonthBadge').show();
    $('#analysisMonthText').text(mesesNombres[mes] + ' ' + anioGeneral);

    // Mostrar resultado
    var valorDisplay = r.valor !== null ? r.valor.toFixed(2) + '%' : '—';
    $('#analysisValor').text(valorDisplay);
    $('#analysisEstado').html(r.valor !== null ? getEstadoBadge(r.estado) : '<span class="badge bg-secondary" style="font-size:0.7rem;">Sin datos</span>');
    $('#analysisProg').text(r.conteos_programados || 0);
    $('#analysisReal').text(r.conteos_realizados || 0);

    // Llenar el formulario
    $('#obsId').val(r.id || 0);
    $('#obsIdIndicador').val($('#selectIndicador').val());
    $('#obsAnio').val(anioGeneral);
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
    $('#chartPeriodLabel').text(anioGeneral);

    // Preparar datos: mostrar todos los meses del año, con valor null si no hay datos
    var labels = [];
    var valores = [];
    var colors = [];
    var borderColors = [];

    for (var m = 0; m < resultadosData.length; m++) {
        var r = resultadosData[m];
        labels.push(r.mes_nombre);
        if (r.tiene_datos && r.valor !== null) {
            valores.push(r.valor);
            // Color según estado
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

    if (chartInstance) {
        chartInstance.destroy();
    }

    var ctx = document.getElementById('chartTendencia').getContext('2d');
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
                        abrirDetalleBarra(r);
                    }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            var val = ctx.raw;
                            return val !== null ? val.toFixed(2) + '%' : 'Sin datos';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 110,
                    ticks: {
                        callback: function(v) { return v + '%'; },
                        font: { size: 10 }
                    },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10 } }
                }
            }
        }
    });
}

function abrirDetalleBarra(data) {
    var valorDisplay = data.valor !== null ? data.valor.toFixed(2) + '%' : '—';
    $('#modalDetalleTitulo').text(mesesNombres[data.mes] + ' ' + anioGeneral);
    $('#modalDetValor').text(valorDisplay);
    $('#modalDetEstado').html(data.valor !== null ? getEstadoBadge(data.estado) : '<span class="badge bg-secondary">Sin datos</span>');
    $('#modalDetProg').text(data.conteos_programados || 0);
    $('#modalDetReal').text(data.conteos_realizados || 0);
    $('#modalDetAnalista').text(data.analizado_por || '—');

    if (data.observacion) {
        $('#modalDetObsText').text(data.observacion);
        $('#modalDetObsContent').show();
        $('#modalDetNoObs').hide();
    } else {
        $('#modalDetObsContent').hide();
        $('#modalDetNoObs').show();
    }

    // Guardar datos para el botón "Analizar este mes"
    $('#modalDetalleBarra').data('mes', data.mes);

    $('#modalDetalleBarra').modal('show');
}

function seleccionarMesDesdeModal() {
    var mes = $('#modalDetalleBarra').data('mes');
    $('#modalDetalleBarra').modal('hide');

    // Seleccionar el mes en el panel de análisis
    $('#selectAnalysisMes').val(mes);
    cambiarMesAnalisis();

    // Hacer scroll al panel de análisis
    $('html, body').animate({
        scrollTop: $('.gen-analysis-panel').offset().top - 80
    }, 400);
}

function clickMiniMesCard(indId, mes) {
    // Llamar al endpoint de detalle y abrir modal
    abrirDetalleUbicaciones(indId, mes);
}

function filtrarTablaItems() {
    var items = $('#detalleTablaContainer').data('itemsData') || [];
    var searchTerm = $('#filtroItemSearch').val().toLowerCase().trim();
    var soloDiferencias = $('#filtroSoloDiferencias').is(':checked');

    var filtrados = items.filter(function(u) {
        var nombre = (u.item_code || u.nombre || '').toLowerCase();
        // Filtro por texto
        if (searchTerm && nombre.indexOf(searchTerm) === -1) return false;
        // Filtro solo diferencias
        if (soloDiferencias) {
            var diff = Math.abs(u.diferencia_signed || 0);
            if (diff <= 0.001) return false;
        }
        return true;
    });

    // Actualizar contador
    $('#filtroItemsCount').text(filtrados.length + '/' + items.length);

    // Renderizar tabla filtrada
    var tbody = '';
    $.each(filtrados, function(i, u) {
        var diffSigned = u.diferencia_signed || 0;
        var diffDisplay = diffSigned > 0 ? '+ ' + diffSigned.toFixed(2) : (diffSigned < 0 ? diffSigned.toFixed(2) : '0.00');
        var isDiff = Math.abs(diffSigned) > 0.001;
        var trClass = isDiff ? 'tr-diferencia' : 'tr-correcto';
        var nombre = u.item_code || u.nombre || '—';
        var sapVal = u.cantidad_sap !== undefined ? u.cantidad_sap : '';
        var fisVal = u.fisico !== undefined ? u.fisico : '';

        tbody += '<tr class="' + trClass + '">' +
            '<td style="padding:5px 8px;font-size:0.8rem;">' + (i + 1) + '</td>' +
            '<td style="padding:5px 8px;font-size:0.8rem;font-weight:' + (isDiff ? '700' : '400') + ';">' + nombre + '</td>' +
            '<td style="padding:5px 8px;font-size:0.8rem;">' + (sapVal !== '' ? parseFloat(sapVal).toFixed(2) : '—') + '</td>' +
            '<td style="padding:5px 8px;font-size:0.8rem;">' + (fisVal !== '' ? parseFloat(fisVal).toFixed(2) : '—') + '</td>' +
            '<td style="padding:5px 8px;font-size:0.8rem;">' +
                (isDiff
                    ? '<span class="badge-diff"><i class="fa-solid fa-triangle-exclamation me-1"></i>' + diffDisplay + '</span>'
                    : '<span class="badge-ok"><i class="fa-solid fa-check me-1"></i>0.00</span>') +
            '</td>' +
        '</tr>';
    });

    if (tbody === '') {
        tbody = '<tr><td colspan="5" class="text-center text-muted py-3" style="font-size:0.8rem;"><i class="fa-regular fa-face-frown me-1"></i>No se encontraron items</td></tr>';
    }

    $('#detalleTablaBody').html(tbody);
}

function abrirDetalleUbicaciones(indId, mes) {
    // Buscar el nombre del indicador
    var indNombre = 'Indicador';
    for (var i = 0; i < indicadoresList.length; i++) {
        if (indicadoresList[i].id == indId) {
            indNombre = indicadoresList[i].nombre;
            break;
        }
    }

    // Mostrar el modal con loading
    $('#detalleModTitulo').text(mesesNombres[mes] + ' ' + anioGeneral);
    $('#detalleIndicadorNombre').text(indNombre);
    $('#detalleMesNombre').text(mesesNombres[mes] + ' ' + anioGeneral);
    $('#detalleValor').text('Cargando...');
    $('#detalleEstado').html('<span class="badge bg-secondary">...</span>');
    $('#detalleProg').text('...');
    $('#detalleReal').text('...');
    $('#detalleTablaContainer').hide();
    $('#detalleAnalisisContent').hide();
    $('#detalleNoAnalisis').show();
    $('#modalDetalleUbicaciones').modal('show');

    // Llamar al endpoint
    $.ajax({
        url: 'Controlador/indicadores/Bodega/kpi_obtenerDetalleMes.php',
        method: 'GET',
        data: { id_indicador: indId, anio: anioGeneral, mes: mes },
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                var d = r.data;

                // Resumen — distinto según el indicador
                if (indId == 1) {
                    // Indicador 1: Conteo Cíclico — mostrar programados/realizados
                    var prog = d.programados || 0;
                    var real = d.realizados || 0;
                    var pct = prog > 0 ? ((real / prog) * 100).toFixed(2) + '%' : '—';

                    $('#detalleProgLabel').text('Programados');
                    $('#detalleRealLabel').text('Realizados');
                    $('#detalleProg').text(prog);
                    $('#detalleReal').text(real);
                    $('#detalleFisicoItem').hide();
                    $('#detalleValor').text(pct);

                    var pctNum = parseFloat(pct);
                    if (pctNum >= 100) {
                        $('#detalleEstado').html('<span class="badge" style="background:#28a745;">' + pctNum.toFixed(2) + '% - Meta</span>');
                    } else if (pctNum >= 70) {
                        $('#detalleEstado').html('<span class="badge" style="background:#ffc107;color:#856404;">' + pctNum.toFixed(2) + '% - Aceptable</span>');
                    } else if (!isNaN(pctNum)) {
                        $('#detalleEstado').html('<span class="badge" style="background:#dc3545;">' + pctNum.toFixed(2) + '% - Malo</span>');
                    } else {
                        $('#detalleEstado').html('<span class="badge bg-secondary">—</span>');
                    }

                } else {
                    // Indicador 2: Precisión de Inventario — mostrar SAP, físico, diferencia y precisión
                    var totalSap = d.total_sap || 0;
                    var totalFis = d.total_fisico || 0;
                    var totalDif = d.total_diferencia || 0;
                    var precision = d.precision;

                    var pctDisplay = precision !== null ? precision.toFixed(2) + '%' : '—';

                    $('#detalleProgLabel').text('Total SAP');
                    $('#detalleRealLabel').text('Diferencia');
                    $('#detalleFisicoLabel').text('Total Físico');
                    $('#detalleProg').text(totalSap.toFixed(2));
                    $('#detalleReal').text(totalDif.toFixed(2));
                    $('#detalleFisico').text(totalFis.toFixed(2));
                    $('#detalleFisicoItem').show();
                    $('#detalleValor').text(pctDisplay);

                    // Estado según thresholds de precisión: >=90 verde, >=70 amarillo, <70 rojo
                    if (precision !== null && precision >= 90) {
                        $('#detalleEstado').html('<span class="badge" style="background:#28a745;">' + precision.toFixed(2) + '% - Meta</span>');
                    } else if (precision !== null && precision >= 70) {
                        $('#detalleEstado').html('<span class="badge" style="background:#ffc107;color:#856404;">' + precision.toFixed(2) + '% - Aceptable</span>');
                    } else if (precision !== null) {
                        $('#detalleEstado').html('<span class="badge" style="background:#dc3545;">' + precision.toFixed(2) + '% - Malo</span>');
                    } else {
                        $('#detalleEstado').html('<span class="badge bg-secondary">—</span>');
                    }
                }

                // Tabla de ubicaciones / items
                var ubicaciones = d.ubicaciones || [];
                if (ubicaciones.length > 0) {
                    var tablaTitulo = indId == 1 ? 'Ubicaciones Programadas' : 'Items del Inventario';
                    var col1 = indId == 1 ? 'Ubicación' : 'Código Item';
                    var col2 = indId == 1 ? 'Estado' : 'SAP';
                    var col3 = indId == 1 ? 'Fecha Inicio' : 'Físico';
                    var col4 = indId == 1 ? '' : 'Diferencia';

                    $('#detalleTablaTitulo').text(tablaTitulo);
                    $('#detalleTablaCol1').text(col1);
                    $('#detalleTablaCol2').text(col2);
                    $('#detalleTablaCol3').text(col3);

                    // Mostrar/ocultar columna Diferencia (solo para Indicador 2)
                    if (indId == 2) {
                        $('#detalleTablaCol4').show();
                        $('#detalleTablaCol4').text(col4);
                    } else {
                        $('#detalleTablaCol4').hide();
                    }

                    // Guardar items para filtros dinámicos
                    $('#detalleTablaContainer').data('itemsData', ubicaciones);
                    $('#detalleTablaContainer').data('indId', indId);

                    if (indId == 1) {
                        // Ind 1: renderizar tabla de ubicaciones directamente
                        var tbody = '';
                        $.each(ubicaciones, function(i, u) {
                            var estadoLabel = u.estado_label || (u.estado === 'I' ? 'Inventariado' : u.estado === 'A' ? 'Pendiente' : '—');
                            var estadoClass = u.estado === 'I' ? 'text-success' : 'text-warning';
                            var fecha = u.fecha_inicio || '';
                            var nombre = u.nombre || '—';

                            tbody += '<tr>' +
                                '<td style="padding:5px 8px;font-size:0.8rem;">' + (i + 1) + '</td>' +
                                '<td style="padding:5px 8px;font-size:0.8rem;">' + nombre + '</td>' +
                                '<td style="padding:5px 8px;font-size:0.8rem;"><span class="' + estadoClass + ' fw-bold">' + estadoLabel + '</span></td>' +
                                '<td style="padding:5px 8px;font-size:0.8rem;">' + (fecha ? fecha.substring(0, 10) : '—') + '</td>' +
                            '</tr>';
                        });
                        $('#detalleFiltro').hide();
                        $('#detalleTablaBody').html(tbody);
                    } else {
                        // Ind 2: mostrar barra de filtro con items dinámicos
                        $('#detalleFiltro').show();
                        $('#filtroItemSearch').val('');
                        $('#filtroSoloDiferencias').prop('checked', true);
                        filtrarTablaItems();
                    }

                    $('#detalleTablaContainer').show();
                } else {
                    $('#detalleTablaContainer').hide();
                }

                // Análisis (solo lectura)
                if (d.observacion || d.analizado_por) {
                    $('#detalleAnalista').text(d.analizado_por || '—');
                    $('#detalleObservacion').text(d.observacion || '—');
                    $('#detalleAnalisisDatos').show();
                    $('#detalleNoAnalisis').hide();
                } else {
                    $('#detalleAnalisisDatos').hide();
                    $('#detalleNoAnalisis').show();
                }
                $('#detalleAnalisisContent').show();

            } else {
                $('#detalleValor').text('Error');
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        },
        error: function() {
            $('#detalleValor').text('Error');
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error al cargar detalle' });
        }
    });
}

function getEstadoBadge(estado) {
    if (estado === 'V') return '<span class="badge" style="background:#28a745;font-size:0.72rem;"><i class="fa-solid fa-check-circle me-1"></i>Meta</span>';
    if (estado === 'A') return '<span class="badge" style="background:#ffc107;color:#856404;font-size:0.72rem;"><i class="fa-solid fa-exclamation-triangle me-1"></i>Aceptable</span>';
    if (estado === 'R') return '<span class="badge" style="background:#dc3545;font-size:0.72rem;"><i class="fa-solid fa-times-circle me-1"></i>Malo</span>';
    return '<span class="badge bg-secondary" style="font-size:0.72rem;">Sin datos</span>';
}

function renderizarCardsIndicadores(indicadores) {
    var html = '';
    var icons = ['list-check', 'bullseye'];
    var gradients = [
        'linear-gradient(135deg, #0b2b4f, #1a4a7a)',
        'linear-gradient(135deg, #1a4a7a, #2c6faa)'
    ];

    $.each(indicadores, function(i, ind) {
        var mc = ind.mes_actual;
        var valorActual = mc && mc.valor !== null ? mc.valor : null;
        var estadoActual = mc && mc.estado ? mc.estado : null;
        var ec = getEstadoClass(estadoActual);
        var valorDisplay = valorActual !== null ? valorActual.toFixed(2) + '%' : '—';
        var promedioYTD = ind.promedio_ytd !== null ? ind.promedio_ytd.toFixed(2) + '%' : '—';

        // Mini meses
        var miniHtml = '';
        $.each(ind.meses, function(m, mesData) {
            var mClass = getEstadoClass(mesData.estado);
            var mValor = mesData.valor !== null ? mesData.valor.toFixed(2) : '—';
            var mActual = (m + 1) === new Date().getMonth() + 1 && anioGeneral === new Date().getFullYear() ? ' mes-actual' : '';
            miniHtml += '<div class="mini-mes mes-' + mClass + mActual + '" onclick="clickMiniMesCard(' + ind.id + ', ' + mesData.mes + ')" title="Ver detalle de ' + mesData.mes_nombre + '">' +
                '<span class="mes-label">' + mesData.mes_nombre + '</span>' +
                '<span class="mes-valor">' + mValor + '</span>' +
            '</div>';
        });

        var totalMesesConDatos = 0;
        $.each(ind.meses, function(m, md) { if (md.valor !== null) totalMesesConDatos++; });

        var mesAntValor = (ind.mes_anterior && ind.mes_anterior.valor !== null) ? ind.mes_anterior.valor.toFixed(2) + '%' : '—';

        // Sparkline con ejes X (meses) e Y (%) y grid
        var maxVal = 0;
        $.each(ind.meses, function(m, md) {
            if (md.valor !== null && md.valor > maxVal) maxVal = md.valor;
        });
        if (maxVal < 1) maxVal = 100;
        // Redondear hacia arriba al múltiplo de 25 más cercano para tener ejes limpios
        var niceMax = Math.ceil(maxVal / 25) * 25;
        if (niceMax < 25) niceMax = 25;
        if (niceMax > 100) niceMax = 100;

        var sparkHtml = '<div class="sparkline-wrap">' +
            '<div class="sparkline-label"><i class="fa-solid fa-chart-bar me-1"></i>Tendencia Mensual</div>' +
            '<div class="sparkline-chart">' +
                '<div class="spark-yaxis">' +
                    '<span>' + niceMax + '%</span>' +
                    '<span>' + Math.round(niceMax * 0.75) + '%</span>' +
                    '<span>' + Math.round(niceMax * 0.5) + '%</span>' +
                    '<span>' + Math.round(niceMax * 0.25) + '%</span>' +
                    '<span>0%</span>' +
                '</div>' +
                '<div class="spark-bars-container">' +
                    '<div class="spark-grid">' +
                        '<div class="spark-grid-line" style="top:0%"></div>' +
                        '<div class="spark-grid-line" style="top:25%"></div>' +
                        '<div class="spark-grid-line" style="top:50%"></div>' +
                        '<div class="spark-grid-line" style="top:75%"></div>' +
                    '</div>' +
                    '<div class="spark-bars">';

        $.each(ind.meses, function(m, md) {
            var sClass = getEstadoClass(md.estado);
            var sHeight = md.valor !== null ? Math.max((md.valor / niceMax) * 100, 2) : 2;
            var title = md.mes_nombre + ': ' + (md.valor !== null ? md.valor.toFixed(2) + '%' : 'Sin datos');
            sparkHtml += '<div class="spark-bar-col">' +
                '<div class="spark-bar spark-' + sClass + '" style="height:' + sHeight.toFixed(1) + '%;" title="' + title + '"></div>' +
                '<span class="spark-xlabel">' + md.mes_nombre + '</span>' +
            '</div>';
        });

        sparkHtml += '</div></div></div></div>';

        html += '<div class="col-lg-6">' +
            '<div class="card card-indicator">' +
                '<div class="card-header" style="background: ' + gradients[i % gradients.length] + '; color: #fff;">' +
                    '<span><i class="fa-solid fa-' + (icons[i] || 'chart-simple') + ' me-2"></i> ' + ind.nombre + '</span>' +
                '</div>' +
                '<div class="card-body">' +
                    '<div class="row align-items-start g-3">' +
                        '<div class="col-md-4 text-center">' +
                            '<div class="semaforo-circle ' + ec + '" style="width:80px;height:80px;font-size:1.6rem;">' +
                                (valorActual !== null ? valorActual.toFixed(2) + '<span class="unidad" style="bottom:12px;font-size:0.65rem;">%</span>' : '<span>—</span>') +
                            '</div>' +
                            '<div class="mt-2">' + getEstadoBadge(estadoActual) + '</div>' +
                            '<small class="text-muted d-block mt-1">Mes actual</small>' +
                        '</div>' +
                        '<div class="col-md-8">' +
                            '<div class="row g-2">' +
                                '<div class="col-4"><div class="stat-item" style="padding:0.5rem 0.3rem;"><div class="stat-value" style="font-size:1rem;">' + promedioYTD + '</div><div class="stat-label">Prom. YTD</div></div></div>' +
                                '<div class="col-4"><div class="stat-item" style="padding:0.5rem 0.3rem;"><div class="stat-value" style="font-size:1rem;">' + mesAntValor + '</div><div class="stat-label">Mes ant.</div></div></div>' +
                                '<div class="col-4"><div class="stat-item" style="padding:0.5rem 0.3rem;"><div class="stat-value" style="font-size:1rem;">' + totalMesesConDatos + '/12</div><div class="stat-label">c/datos</div></div></div>' +
                            '</div>' +
                            sparkHtml +
                        '</div>' +
                    '</div>' +
                    '<div class="mini-meses">' + miniHtml + '</div>' +
                '</div>' +
            '</div>' +
        '</div>';
    });

    if (html === '') {
        html = '<div class="col-12 text-center py-5"><p class="text-muted">No hay indicadores disponibles</p></div>';
    }

    $('#indicadoresCardsContainer').html(html);
}

function getEstadoClass(estado) {
    if (estado === 'V') return 'verde';
    if (estado === 'A') return 'amarillo';
    if (estado === 'R') return 'rojo';
    return 'sin-datos';
}
</script>
