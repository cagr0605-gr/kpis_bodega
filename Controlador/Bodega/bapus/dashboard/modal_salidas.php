<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: text/html; charset=utf-8');

$anio = $_GET['anio'] ?? date('Y');
$mes = $_GET['mes'] ?? '';
$grupo = $_GET['grupo'] ?? '';
$referencia = $_GET['referencia'] ?? '';

try {
    $pdo = $PDOconnection;

    $sql = "SELECT T1.id, T1.Fecha, T1.Nombre_proveedor, T1.status
        FROM bapus_salidas_cabecera T1
        WHERE YEAR(T1.Fecha) = :anio";
    $params = [':anio' => $anio];

    if ($mes) {
        $sql .= " AND MONTH(T1.Fecha) = :mes";
        $params[':mes'] = $mes;
    }
    if ($grupo) {
        $sql .= " AND EXISTS (SELECT 1 FROM bapus_salidas_detalle T2 INNER JOIN bapus_entradas_detalle T3 ON T2.id_entrada_detalle = T3.id WHERE T2.id_salida = T1.id AND T3.id_grupo = :grupo)";
        $params[':grupo'] = $grupo;
    }
    if ($referencia) {
        $sql .= " AND EXISTS (SELECT 1 FROM bapus_salidas_detalle T2 INNER JOIN bapus_entradas_detalle T3 ON T2.id_entrada_detalle = T3.id WHERE T2.id_salida = T1.id AND T3.id_referencia = :ref)";
        $params[':ref'] = $referencia;
    }

    $sql .= " ORDER BY T1.id DESC LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = '<div style="max-height:500px;overflow-y:auto;"><table class="table table-hover table-sm" style="font-size:13px;">
        <thead><tr>
            <th>#</th>
            <th>Fecha</th>
            <th>Proveedor</th>
            <th>Estado</th>
        </tr></thead><tbody>';

    if ($rows) {
        foreach ($rows as $r) {
            $estado = $r['status'] == 'P' ? 'Pendiente' : ($r['status'] == 'C' ? 'Cerrado' : 'Anulado');
            $badge = $r['status'] == 'P' ? 'warning text-dark' : ($r['status'] == 'C' ? 'success' : 'danger');
            $html .= '<tr>
                <td>' . $r['id'] . '</td>
                <td>' . date('d/m/Y', strtotime($r['Fecha'])) . '</td>
                <td>' . htmlspecialchars($r['Nombre_proveedor']) . '</td>
                <td><span class="badge bg-' . $badge . '">' . $estado . '</span></td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="4" class="text-muted text-center">Sin salidas en el período</td></tr>';
    }

    $html .= '</tbody></table></div>';
    echo $html;

} catch (Exception $e) {
    echo '<p class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
