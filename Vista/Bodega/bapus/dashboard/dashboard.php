<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
$permisosid = "'1','283'";
include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
?>
<?php if ($permisos > 0): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
:root {
    --primary: #0d6efd;
    --primary-dark: #0a58ca;
    --gray-bg: #f0f2f5;
    --card-shadow: 0 2px 8px rgba(13,110,253,0.08);
    --card-hover-shadow: 0 4px 16px rgba(13,110,253,0.15);
}
body { background: var(--gray-bg); font-family: 'Segoe UI', Arial, sans-serif; }
.dashboard-header {
    background: white; 
    border-bottom: 3px solid var(--primary);
    padding: 16px 0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    margin-top: 10px;
    margin-bottom: 20px;
}
.dashboard-header h4 { 
    color: var(--primary-dark); 
    font-weight: 600; 
    margin: 0; 
}
.filter-card {
    background: white; border-radius: 12px; box-shadow: var(--card-shadow);
    padding: 16px 20px; margin-bottom: 20px; border: 1px solid #e9ecef;
}
.filter-card label { font-size: 12px; font-weight: 600; color: #495057; margin-bottom: 4px; }
.kpi-card {
    background: white; border-radius: 12px; box-shadow: var(--card-shadow);
    padding: 20px; cursor: pointer; transition: all 0.2s ease;
    border: 1px solid #e9ecef; position: relative; overflow: hidden;
}
.kpi-card:hover { box-shadow: var(--card-hover-shadow); transform: translateY(-2px); }
.kpi-card:active { transform: translateY(0); }
.kpi-icon {
    width: 48px; height: 48px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; margin-bottom: 12px;
}
.kpi-icon.blue { background: rgba(13, 110, 253, 0.1); color: var(--primary); }
.kpi-icon.green { background: #e6f7e6; color: #198754; }
.kpi-icon.orange { background: #fff3e0; color: #fd7e14; }
.kpi-icon.purple { background: #f0e6ff; color: #6f42c1; }
.kpi-icon.teal { background: #e0f5f4; color: #0dcaf0; }
.kpi-icon.red { background: #fde8e8; color: #dc3545; }
.kpi-number { font-size: 28px; font-weight: 700; color: #212529; line-height: 1.2; }
.kpi-label { font-size: 13px; color: #6c757d; font-weight: 500; }
.kpi-badge { font-size: 11px; padding: 2px 8px; border-radius: 20px; }
.chart-card {
    background: white; border-radius: 12px; box-shadow: var(--card-shadow);
    padding: 20px; border: 1px solid #e9ecef; margin-bottom: 20px;
}
.chart-card h6 { font-size: 14px; font-weight: 600; color: var(--primary-dark); margin-bottom: 16px; }
.chart-card h6 i { margin-right: 8px; }
.chart-container { position: relative; height: 250px; }
.table-card {
    background: white; border-radius: 12px; box-shadow: var(--card-shadow);
    border: 1px solid #e9ecef; overflow: hidden;
}
.table-card .card-header {
    background: white; border-bottom: 2px solid var(--primary); padding: 12px 20px;
}
.table-card .card-header .nav-link {
    font-size: 13px; font-weight: 500; color: #6c757d; padding: 6px 16px;
    border: none; border-radius: 8px;
}
.table-card .card-header .nav-link.active { background: var(--primary); color: white; }
.table-card table { font-size: 12px; margin: 0; }
.table-card table th { font-size: 11px; text-transform: uppercase; color: #6c757d; font-weight: 600; border-top: none; }
.table-card table td { vertical-align: middle; }
.modal-content { border-radius: 12px; border: none; }
.modal-header { background: var(--primary); color: white; border-radius: 12px 12px 0 0; }
.modal-header .btn-close { filter: brightness(0) invert(1); }
.swal2-html-container table td,
.swal2-html-container table th { text-transform: uppercase; }
</style>

<div class="dashboard-header">
    <div class="container-fluid px-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard BAPU</h4>
                <small class="text-muted" style="margin-top: 2px; display: block;">Gestión de Bapus</small>
            </div>
            <div>
                <span class="badge bg-light text-dark p-2 px-3">
                    <i class="bi bi-calendar3 me-1"></i> <?php echo strtoupper(date('F Y')); ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-4">

    <div class="filter-card">
        <form class="row g-2 align-items-end" id="formFiltros">
            <div class="col-md-2">
                <label>Año</label>
                <select class="form-select form-select-sm" id="filtroAnio" name="anio">
                    <option value="2026" <?php echo date('Y') == '2026' ? 'selected' : '' ?>>2026</option>
                    <option value="2025" <?php echo date('Y') == '2025' ? 'selected' : '' ?>>2025</option>
                    <option value="2024" <?php echo date('Y') == '2024' ? 'selected' : '' ?>>2024</option>
                </select>
            </div>
            <div class="col-md-2">
                <label>Mes</label>
                <select class="form-select form-select-sm" id="filtroMes" name="mes">
                    <option value="">Todos</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m ?>" <?php echo $m == date('n') ? 'selected' : '' ?>><?php echo date('F', mktime(0,0,0,$m,1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label>Grupo</label>
                <select class="form-select form-select-sm" id="filtroGrupo" name="grupo">
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="col-md-3">
                <label>Referencia</label>
                <select class="form-select form-select-sm" id="filtroReferencia" name="referencia">
                    <option value="">Todas</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm w-100" onclick="cargarDashboard()"><i class="bi bi-funnel-fill"></i> Aplicar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="limpiarFiltros()"><i class="bi bi-arrow-counterclockwise"></i></button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4" id="kpiRow">
        <div class="col-md-4 col-lg-2">
            <div class="kpi-card" onclick="abrirModalStock()">
                <div class="kpi-icon blue"><i class="bi bi-box-seam"></i></div>
                <div class="kpi-number" id="kpiStock">0</div>
                <div class="kpi-label">Bapus en Bodega</div>
                <span class="badge bg-primary bg-opacity-10 text-primary kpi-badge mt-1">items</span>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="kpi-card" onclick="abrirModalEntradas()">
                <div class="kpi-icon green"><i class="bi bi-box-arrow-in-down"></i></div>
                <div class="kpi-number" id="kpiEntradas">0</div>
                <div class="kpi-label">Entradas</div>
                <span class="badge bg-success bg-opacity-10 text-success kpi-badge mt-1" id="kpiEntradasDiff">del período</span>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="kpi-card" onclick="abrirModalSalidas()">
                <div class="kpi-icon orange"><i class="bi bi-box-arrow-up"></i></div>
                <div class="kpi-number" id="kpiSalidas">0</div>
                <div class="kpi-label">Salidas</div>
                <span class="badge bg-warning bg-opacity-10 text-warning kpi-badge mt-1" id="kpiSalidasStatus">del período</span>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="kpi-card" onclick="abrirModalValor()">
                <div class="kpi-icon purple"><i class="bi bi-cash-coin"></i></div>
                <div class="kpi-number" id="kpiValor">$0</div>
                <div class="kpi-label">Valor Salidas Cerradas</div>
                <span class="badge bg-purple bg-opacity-10 text-purple kpi-badge mt-1" id="kpiValorPeriodo">del período</span>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="kpi-card" onclick="abrirModalSolicitudes()">
                <div class="kpi-icon teal"><i class="bi bi-file-earmark-text"></i></div>
                <div class="kpi-number" id="kpiSolicitudes">0</div>
                <div class="kpi-label">Solicitudes Pendientes</div>
                <span class="badge bg-info bg-opacity-10 text-info kpi-badge mt-1">Por aprobar</span>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="kpi-card" onclick="abrirModalAnual()">
                <div class="kpi-icon red"><i class="bi bi-graph-up-arrow"></i></div>
                <div class="kpi-number" id="kpiAnual">0</div>
                <div class="kpi-label" id="kpiAnualLabel">Total Entradas</div>
                <span class="badge bg-danger bg-opacity-10 text-danger kpi-badge mt-1" id="kpiAnualDiff">vs año anterior</span>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="chart-card">
                <h6><i class="bi bi-bar-chart-fill"></i> Entradas por Mes</h6>
                <div class="chart-container">
                    <canvas id="chartEntradas"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="chart-card">
                <h6><i class="bi bi-pie-chart-fill"></i> Stock por Grupo</h6>
                <div class="chart-container">
                    <canvas id="chartGrupos"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="table-card mb-4">
        <div class="card-header">
            <h6 class="mb-0"><i class="bi bi-file-earmark-text me-1"></i> Solicitudes Pendientes</h6>
        </div>
        <div class="card-body p-0">
            <div id="tablaSolicitudes"><p class="text-muted p-3">Cargando...</p></div>
        </div>
    </div>
</div>

<?php include $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Vista/Bodega/bapus/dashboard/modales.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
var charts = {};
var primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim();

function formatearNumero(n) {
    return Number(n).toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function formatearMoneda(n) {
    return '$ ' + Number(n).toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

function cargarDashboard() {
    var data = $('#formFiltros').serialize();

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/dashboard/datos_dashboard.php',
        data: data,
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                $('#kpiStock').text(formatearNumero(r.kpis.stock));
                $('#kpiEntradas').text(formatearNumero(r.kpis.entradas));
                $('#kpiSalidas').text(formatearNumero(r.kpis.salidas));
                $('#kpiValor').text(formatearMoneda(r.kpis.valor));
                $('#kpiSolicitudes').text(formatearNumero(r.kpis.solicitudes));
                $('#kpiAnual').text(formatearNumero(r.kpis.anual));
                $('#kpiAnualLabel').text(r.kpis.anualLabel);
                $('#kpiAnualDiff').text(r.kpis.anualDiff);
                $('#kpiEntradasDiff').text(r.kpis.entradasDiff);
                $('#kpiSalidasStatus').text(r.kpis.salidasStatus);
                $('#kpiValorPeriodo').text(r.kpis.valorPeriodo);
                actualizarGraficos(r.graficos);
                actualizarTablas(r.tablas);
            }
        }
    });
}

function actualizarGraficos(g) {
    if (charts.entradas) charts.entradas.destroy();
    if (charts.grupos) charts.grupos.destroy();

    charts.entradas = new Chart(document.getElementById('chartEntradas'), {
        type: 'bar',
        data: {
            labels: g.entradasMeses.labels,
            datasets: [{
                label: 'Entradas',
                data: g.entradasMeses.data,
                backgroundColor: primaryColor,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { color: '#f0f0f0' } }, x: { grid: { display: false } } }
        }
    });

    charts.grupos = new Chart(document.getElementById('chartGrupos'), {
        type: 'doughnut',
        data: {
            labels: g.stockGrupos.labels,
            datasets: [{
                data: g.stockGrupos.data,
                backgroundColor: [primaryColor,'#6f42c1','#198754','#fd7e14','#dc3545','#0dcaf0'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
            cutout: '65%'
        }
    });
}

function actualizarTablas(t) {
    $('#tablaSolicitudes').html(t.solicitudes);
}

function abrirModalStock() {
    $.get('Controlador/Bodega/bapus/dashboard/modal_stock.php', function(html) {
        Swal.fire({ title: 'Stock en Bodega', html: html, width: '900px', confirmButtonText: 'Cerrar', customClass: { container: 'modal-dialog-scrollable' } });
    });
}

function abrirModalEntradas() {
    $.get('Controlador/Bodega/bapus/dashboard/modal_entradas.php?' + $('#formFiltros').serialize(), function(html) {
        Swal.fire({ title: 'Entradas del Período', html: html, width: '900px', confirmButtonText: 'Cerrar' });
    });
}

function abrirModalSalidas() {
    $.get('Controlador/Bodega/bapus/dashboard/modal_salidas.php?' + $('#formFiltros').serialize(), function(html) {
        Swal.fire({ title: 'Salidas del Período', html: html, width: '900px', confirmButtonText: 'Cerrar' });
    });
}

function abrirModalValor() {
    $.get('Controlador/Bodega/bapus/dashboard/modal_valor.php?' + $('#formFiltros').serialize(), function(html) {
        Swal.fire({ title: 'Valor Salidas Cerradas', html: html, width: '900px', confirmButtonText: 'Cerrar' });
    });
}

function abrirModalSolicitudes() {
    $.get('Controlador/Bodega/bapus/dashboard/modal_solicitudes_pendientes.php', function(html) {
        Swal.fire({ title: 'Solicitudes Pendientes', html: html, width: '900px', confirmButtonText: 'Cerrar' });
    });
}

function abrirModalAnual() {
    $.get('Controlador/Bodega/bapus/dashboard/modal_anual.php?' + $('#formFiltros').serialize(), function(html) {
        Swal.fire({ title: 'Resumen Anual', html: html, width: '900px', confirmButtonText: 'Cerrar' });
    });
}

function limpiarFiltros() {
    $('#formFiltros')[0].reset();
    cargarDashboard();
}

$(document).ready(function() {
    $.get('Controlador/Bodega/bapus/ControladorBapus.php', { accion: 'obtener-grupos' }, function(r) {
        $('#filtroGrupo').html('<option value="">Todos</option>' + r);
    });
    $.get('Controlador/Bodega/bapus/ControladorBapus.php', { accion: 'obtener-referencias' }, function(r) {
        $('#filtroReferencia').html('<option value="">Todas</option>' + r);
    });
    cargarDashboard();
});
</script>

<?php else: include $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Vista/Bodega/noautorizado.php'; endif; ?>
