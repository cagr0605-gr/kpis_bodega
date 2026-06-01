<?php

require_once $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php";


$filtro_salidas = $_POST['filtro_salidas'] ?? 'monthly'; 
$fecha_inicio_salidas = '';
$periodo_display_salidas = '';



$sql_salidas = $PDOconnection->prepare("
    SELECT 
        COUNT(DISTINCT T1.Code) AS TotalSalidas 
    FROM inventariobodega T1 
    JOIN inventariobodegadetalle T2 ON T1.Code = T2.Code 
    WHERE 
        T2.cant_salida > 0 
        AND T1.Fecha >= ?
        AND T1.status<>'A'");

$sql_salidas->execute([$fecha_inicio_salidas]); 
$data_salidas = $sql_salidas->fetch(PDO::FETCH_ASSOC); 
$valor_salidas = number_format($data_salidas['TotalSalidas'] ?? 0) . ' Docs';

// --- Top Productos Despachados ---
$sql_productos_despachados = $PDOconnection->prepare("
    SELECT
        T2.Dscription,
        T2.ItemCode,
        SUM(T2.cant_salida) AS CantidadRetirada
    FROM inventariobodega T1 
    JOIN inventariobodegadetalle T2 ON T1.Code = T2.Code 
    WHERE 
        T2.cant_salida > 0 
        AND T1.Fecha >= ?
        AND T1.status<>'A' 
    GROUP BY T2.Dscription, T2.ItemCode
    ORDER BY CantidadRetirada DESC LIMIT 5");
$sql_productos_despachados->execute([$fecha_inicio_salidas]); 
$productos_despachados = $sql_productos_despachados->fetchAll(PDO::FETCH_ASSOC);



$response_data = [];

ob_start();
?>
    <h1 class="mt-4 mb-0 fw-bold" style="position: absolute; bottom: 35px; left: 15px; z-index: 10;">
        <?= $valor_salidas ?>
    </h1>
    
    <div class="small fw-bold text-white" style="position: absolute; bottom: 10px; left: 15px; z-index: 10;">
        <span class="me-1"><i class="bi bi-arrow-up-right"></i></span> 
        Periodo: <?= $periodo_display_salidas ?>
    </div>
<?php
$response_data['kpi_salidas_html'] = ob_get_clean();

ob_start();
?>
    <div class="card-header bg-white border-bottom">
        <i class="bi bi-list-ol me-1"></i> **Top 5 Productos Despachados** (<?= $periodo_display_salidas ?>)
    </div>
    <div class="card-body p-0">
        <div class="table-responsive dashboard-table">
            <table class="table table-sm table-striped table-hover-custom mb-0">
                <thead class="thead-primary">
                    <tr>
                        <th style="width: 15%;">Código</th>
                        <th>Descripción</th>
                        <th class="text-center" style="width: 25%;">Cant. Retirada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (empty($productos_despachados)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">No hay productos despachados en el periodo: <?= $periodo_display_salidas ?>.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($productos_despachados as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['ItemCode'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($p['Dscription'] ?? 'N/A') ?></td>
                            <td class="text-center">
                                <span class="badge bg-success"><?= number_format($p['CantidadRetirada'] ?? 0, 0, ',', '.') ?> u.</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php
$response_data['productos_table_html'] = ob_get_clean();

// Devolvemos la respuesta como JSON
header('Content-Type: application/json');
echo json_encode($response_data);
exit; 
?>