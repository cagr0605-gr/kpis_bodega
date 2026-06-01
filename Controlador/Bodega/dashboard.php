<?php

require_once $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php";

$anio_actual = (int)date('Y');

$sql_valor = $PDOconnection->prepare("
    SELECT SUM(T1.Price * (T1.Quantity - T1.cant_salida)) AS ValorPendiente
    FROM inventariobodegadetalle T1 
    INNER JOIN inventariobodega AS T2 ON T1.Code = T2.Code
    WHERE T1.Quantity > T1.cant_salida AND T2.status='O'");
$sql_valor->execute();
$data_valor = $sql_valor->fetch(PDO::FETCH_ASSOC);

$sql_unidades = $PDOconnection->prepare("
    SELECT SUM(T1.Quantity-T1.cant_salida) AS UnidadesPendientes
    FROM inventariobodegadetalle AS T1 
    INNER JOIN inventariobodega AS T2 ON T1.Code = T2.Code
    WHERE T1.Quantity > T1.cant_salida AND T2.status<>'A'");
$sql_unidades->execute();
$unidades = $sql_unidades->fetch(PDO::FETCH_ASSOC);

$sql_vencer = $PDOconnection->prepare("
    SELECT COUNT(T2.Code) AS DocsVencer
    FROM inventariobodega AS T1
    INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
    WHERE DATEDIFF(NOW(), T1.DocDate)>180 AND T1.status='O'");
$sql_vencer->execute();
$data_vencer = $sql_vencer->fetch(PDO::FETCH_ASSOC);

$sql_vencer_unidades = $PDOconnection->prepare("
    SELECT SUM(T2.Quantity - T2.cant_salida) AS unidadesVencer
    FROM inventariobodega AS T1
    INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
    WHERE DATEDIFF(NOW(), T1.DocDate) > 180 AND T1.status = 'O' AND (T2.Quantity - T2.cant_salida) > 0");
$sql_vencer_unidades->execute();
$data_vencer_unidades = $sql_vencer_unidades->fetch(PDO::FETCH_ASSOC);

$sql_salidas_total = $PDOconnection->prepare("
    SELECT SUM(T2.Price * T2.Quantity) AS TotalSalidas   
    FROM inventariobodegasalidas T1 
    JOIN inventariobodegasalidasdetalle T2 ON T1.Code = T2.Code_salida 
    WHERE T1.status<>'A'");
$sql_salidas_total->execute(); 
$data_salidas = $sql_salidas_total->fetch(PDO::FETCH_ASSOC);

$meses_labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$dataset_valor = array_fill(0, 12, 0);
$dataset_valor_salidas = array_fill(0, 12, 0);
$dataset_entradas = array_fill(0, 12, 0);
$dataset_salidas = array_fill(0, 12, 0);

$sql_entradas = $PDOconnection->prepare("
    SELECT MONTH(T1.Fecha) AS Mes, SUM(T2.Price * T2.Quantity) AS ValorActual, COUNT(DISTINCT T1.Code) AS CantEntradas
    FROM inventariobodega T1
    INNER JOIN inventariobodegadetalle T2 ON T1.Code = T2.Code
    WHERE YEAR(T1.Fecha) = ? AND T1.status IN ('O','C')
    GROUP BY MONTH(T1.Fecha)
");
$sql_entradas->execute([$anio_actual]);
$res_entradas = $sql_entradas->fetchAll(PDO::FETCH_ASSOC);

$sql_salidas_mensual = $PDOconnection->prepare("
    SELECT MONTH(S1.Fecha) AS Mes, COUNT(DISTINCT S1.Code) AS CantSalidas, SUM(S2.Price * S2.Quantity) AS valor_total_salidas
    FROM inventariobodegasalidas S1
    INNER JOIN inventariobodegasalidasdetalle S2 ON S1.Code = S2.Code_salida
    WHERE YEAR(S1.Fecha) = ? AND S1.status = 'O'
    GROUP BY MONTH(S1.Fecha)
");
$sql_salidas_mensual->execute([$anio_actual]);
$res_salidas = $sql_salidas_mensual->fetchAll(PDO::FETCH_ASSOC);

$sql_total_custodiado = $PDOconnection->prepare("
    SELECT SUM(T2.Quantity * T2.Price) as total_historico
    FROM inventariobodega AS T1
    INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
    WHERE T1.status <> 'A'
");
$sql_total_custodiado->execute();
$res_total_custodiado = $sql_total_custodiado->fetch(PDO::FETCH_ASSOC);

foreach($res_entradas as $r) {
    $idx = (int)$r['Mes'] - 1;
    $dataset_valor[$idx] = (float)$r['ValorActual'];
    $dataset_entradas[$idx] = (int)$r['CantEntradas'];
}

foreach($res_salidas as $r) {
    $idx = (int)$r['Mes'] - 1;
    $dataset_valor_salidas[$idx] = (float)$r['valor_total_salidas'];
    $dataset_salidas[$idx] = (int)$r['CantSalidas'];  
}

$kpis_custodia = [
    [
        'title' => 'Valor Histórico', 
        'value' => number_format($res_total_custodiado['total_historico'] ?? 0, 0,',','.'), 
        'prefix' => '$',
        'icon' => 'bi-archive-fill', 
        'color' => 'gradient-purple'
    ],
    [
        'title' => 'Valor Custodiado', 
        'value' => number_format($data_valor['ValorPendiente'] ?? 0, 0,',','.'), 
        'prefix' => '$',
        'icon' => 'bi-box2-fill', 
        'color' => 'gradient-blue'
    ],
    [
        'title' => 'Unidades en Custodia', 
        'value' => number_format($unidades['UnidadesPendientes'] ?? 0, 0,',','.'),
        'prefix' => '',
        'icon' => 'bi-boxes', 
        'color' => 'gradient-teal'
    ],
    [
        'title' => 'Entradas Vencidas', 
        'value' => number_format($data_vencer['DocsVencer'] ?? 0, 0,',','.'), 
        'prefix' => '',
        'icon' => 'bi-hourglass-split', 
        'color' => 'gradient-orange'
    ],
    [
        'title' => 'Unid. Vencidas', 
        'value' => number_format($data_vencer_unidades['unidadesVencer'] ?? 0, 0,',','.'), 
        'prefix' => '',
        'icon' => 'bi-exclamation-diamond-fill', 
        'color' => 'gradient-red'
    ],
    [
        'title' => 'Salidas', 
        'value' => number_format($data_salidas['TotalSalidas'] ?? 0, 0,',','.'), 
        'prefix' => '$',
        'icon' => 'bi-truck', 
        'color' => 'gradient-green'
    ],
];

?>

<style>
.gradient-blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.gradient-purple { background: linear-gradient(135deg, #764ba2 0%, #f093fb 100%); }
.gradient-teal { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.gradient-orange { background: linear-gradient(135deg, #f12711 0%, #f5af19 100%); }
.gradient-red { background: linear-gradient(135deg, #cb2d3e 0%, #ef473a 100%); }
.gradient-green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }

.metric-card {
    border-radius: 16px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
}

.metric-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.15) !important;
}

.metric-card .card-body {
    border-radius: 16px;
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    min-height: 120px;
}

.kpi-title {
    font-size: 0.6rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    opacity: 0.75;
    margin-bottom: 0.5rem;
}

.kpi-value {
    font-size: 1.5rem;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.02em;
}

.kpi-subtitle {
    font-size: 0.65rem;
    opacity: 0.65;
    margin-top: 0.25rem;
}

.metric-icon {
    position: absolute;
    bottom: 10px;
    right: 12px;
    font-size: 1.6rem;
    opacity: 0.15;
}

.chart-card {
    border-radius: 16px;
    border: none;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: box-shadow 0.3s ease;
}

.chart-card:hover {
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}

.chart-card .card-header {
    border-radius: 16px 16px 0 0 !important;
    background: #fff;
    padding: 1rem 1.25rem;
}

.card-title-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-right: 10px;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-in {
    animation: fadeInUp 0.5s ease forwards;
}

.animate-delay-1 { animation-delay: 0.1s; opacity: 0; }
.animate-delay-2 { animation-delay: 0.2s; opacity: 0; }
.animate-delay-3 { animation-delay: 0.3s; opacity: 0; }
.animate-delay-4 { animation-delay: 0.4s; opacity: 0; }
</style>

<div class="container-fluid mt-3 px-4" id="dashboard-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <small class="text-muted"><?= date('d M Y') ?></small>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
        <?php foreach ($kpis_custodia as $index => $kpi): ?>
        <div class="col animate-in animate-delay-<?= $index + 1 ?>">
            <div class="card metric-card h-100 border-0">
                <div class="card-body p-3 <?= $kpi['color'] ?> text-white">
                    <div class="kpi-title"><?= $kpi['title'] ?></div>
                    <div class="kpi-value">
                        <span class="opacity-75"><?= $kpi['prefix'] ?></span><?= $kpi['value'] ?>
                    </div>
                    <i class="bi <?= $kpi['icon'] ?> metric-icon text-white"></i>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-6 animate-in animate-delay-3">
            <div class="card chart-card h-100">
                <div class="card-header d-flex align-items-center">
                    <div class="card-title-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <span class="fw-semibold text-dark">Entradas</span>
                    <span class="badge bg-primary ms-auto"><?= $anio_actual ?></span>
                </div>
                <div class="card-body" style="height: 340px;">
                    <canvas id="graficaEntradas"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6 animate-in animate-delay-4">
            <div class="card chart-card h-100">
                <div class="card-header d-flex align-items-center">
                    <div class="card-title-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-graph-down"></i>
                    </div>
                    <span class="fw-semibold text-dark">Salidas</span>
                    <span class="badge bg-danger ms-auto"><?= $anio_actual ?></span>
                </div>
                <div class="card-body" style="height: 340px;">
                    <canvas id="graficaSalidas"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const mesesLabels = <?= json_encode($meses_labels) ?>;
const datasetValor = <?= json_encode($dataset_valor) ?>;
const datasetEntradas = <?= json_encode($dataset_entradas) ?>;
const datasetValorSalidas = <?= json_encode($dataset_valor_salidas) ?>;
const datasetSalidas = <?= json_encode($dataset_salidas) ?>;

const chartDefaults = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { 
            position: 'top',
            labels: { usePointStyle: true, padding: 20, font: { size: 11 } }
        },
        tooltip: { 
            mode: 'index', 
            intersect: false,
            backgroundColor: 'rgba(0,0,0,0.8)',
            cornerRadius: 8,
            padding: 12
        }
    },
    elements: {
        line: { tension: 0.4 },
        point: { radius: 4, hoverRadius: 6 }
    }
};

function initCharts() {
    chartEntradas = new Chart(document.getElementById('graficaEntradas'), {
        type: 'bar',
        data: {
            labels: mesesLabels,
            datasets: [
                {
                    label: 'Valor ($)',
                    data: datasetValor,
                    type: 'line',
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.15)',
                    fill: true,
                    yAxisID: 'yValor',
                    order: 1
                },
                {
                    label: 'Docs',
                    data: datasetEntradas,
                    backgroundColor: 'rgba(102, 126, 234, 0.7)',
                    yAxisID: 'yCant',
                    borderRadius: 6,
                    order: 2
                }
            ]
        },
        options: {
            ...chartDefaults,
            scales: {
                yValor: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    ticks: { callback: v => '$' + v.toLocaleString() },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                yCant: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false }
                },
                x: { grid: { display: false } }
            }
        }
    });

    chartSalidas = new Chart(document.getElementById('graficaSalidas'), {
        type: 'bar',
        data: {
            labels: mesesLabels,
            datasets: [
                {
                    label: 'Valor ($)',
                    data: datasetValorSalidas,
                    type: 'line',
                    borderColor: '#ef473a',
                    backgroundColor: 'rgba(239, 71, 58, 0.15)',
                    fill: true,
                    yAxisID: 'yValor',
                    order: 1
                },
                {
                    label: 'Docs',
                    data: datasetSalidas,
                    backgroundColor: 'rgba(239, 71, 58, 0.7)',
                    yAxisID: 'yCant',
                    borderRadius: 6,
                    order: 2
                }
            ]
        },
        options: {
            ...chartDefaults,
            scales: {
                yValor: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    ticks: { callback: v => '$' + v.toLocaleString() },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                yCant: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false }
                },
                x: { grid: { display: false } }
            }
        }
    });
}

$(document).ready(function() {
    initCharts();
});
</script>
