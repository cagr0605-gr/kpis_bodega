<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: text/html; charset=utf-8');

$anio = $_GET['anio'] ?? date('Y');
$grupo = $_GET['grupo'] ?? '';
$referencia = $_GET['referencia'] ?? '';

try {
    $pdo = $PDOconnection;

    $anioAnterior = $anio - 1;

    function getEntradasPorMes($pdo, $anio, $grupo, $referencia) {
        $sql = "SELECT MONTH(T1.Fecha) AS m, COUNT(*) AS c
            FROM bapus_entradas_cabecera T1
            WHERE YEAR(T1.Fecha) = :anio";
        $params = [':anio' => $anio];

        if ($grupo) {
            $sql .= " AND EXISTS (SELECT 1 FROM bapus_entradas_detalle T2 WHERE T2.id_entrada = T1.id AND T2.id_grupo = :grupo)";
            $params[':grupo'] = $grupo;
        }
        if ($referencia) {
            $sql .= " AND EXISTS (SELECT 1 FROM bapus_entradas_detalle T2 WHERE T2.id_entrada = T1.id AND T2.id_referencia = :ref)";
            $params[':ref'] = $referencia;
        }

        $sql .= " GROUP BY MONTH(T1.Fecha)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $datos = array_fill(1, 12, 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $datos[(int)$row['m']] = (int)$row['c'];
        }
        return $datos;
    }

    $datosActual = getEntradasPorMes($pdo, $anio, $grupo, $referencia);
    $datosAnterior = getEntradasPorMes($pdo, $anioAnterior, $grupo, $referencia);

    $totalActual = array_sum($datosActual);
    $totalAnterior = array_sum($datosAnterior);

    $html = '<div style="max-height:500px;overflow-y:auto;"><table class="table table-hover table-sm" style="font-size:13px;">
        <thead><tr>
            <th>Mes</th>
            <th class="text-end">' . $anio . '</th>
            <th class="text-end">' . $anioAnterior . '</th>
            <th class="text-end">Variación</th>
        </tr></thead><tbody>';

    $nombresMeses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

    for ($m = 1; $m <= 12; $m++) {
        $diff = $datosActual[$m] - $datosAnterior[$m];
        $diffClase = $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : '');
        $html .= '<tr>
            <td>' . $nombresMeses[$m - 1] . '</td>
            <td class="text-end">' . number_format($datosActual[$m], 0, ',', '.') . '</td>
            <td class="text-end">' . number_format($datosAnterior[$m], 0, ',', '.') . '</td>
            <td class="text-end fw-bold ' . $diffClase . '">' . ($diff > 0 ? '+' : '') . number_format($diff, 0, ',', '.') . '</td>
        </tr>';
    }

    $diffTotal = $totalActual - $totalAnterior;
    $diffClaseTotal = $diffTotal > 0 ? 'text-success' : ($diffTotal < 0 ? 'text-danger' : '');
    $html .= '<tr class="table-primary fw-bold">
        <td>Total</td>
        <td class="text-end">' . number_format($totalActual, 0, ',', '.') . '</td>
        <td class="text-end">' . number_format($totalAnterior, 0, ',', '.') . '</td>
        <td class="text-end ' . $diffClaseTotal . '">' . ($diffTotal > 0 ? '+' : '') . number_format($diffTotal, 0, ',', '.') . '</td>
    </tr>';

    $html .= '</tbody></table></div>';
    echo $html;

} catch (Exception $e) {
    echo '<p class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
