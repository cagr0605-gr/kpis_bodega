<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = $PDOconnection;

    $html = '<div style="max-height:500px;overflow-y:auto;"><table class="table table-hover table-sm" style="font-size:13px;">
        <thead><tr>
            <th>Grupo</th>
            <th>Referencia</th>
            <th class="text-end">Stock</th>
        </tr></thead><tbody>';

    $stmt = $pdo->query("
        SELECT T3.nombre AS grupo, COALESCE(T2.referencia, '') AS referencia, SUM(T1.cantidadFactura - T1.cant_salida) AS stock
        FROM bapus_entradas_detalle T1
        LEFT JOIN bapus_referencias T2 ON T1.id_referencia = T2.id_referencia
        INNER JOIN bapus_grupos T3 ON T1.id_grupo = T3.id
        WHERE T1.status = 'O'
        GROUP BY T3.nombre, T2.referencia
        ORDER BY T3.nombre, T2.referencia
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            $html .= '<tr>
                <td>' . htmlspecialchars($r['grupo']) . '</td>
                <td>' . htmlspecialchars($r['referencia']) . '</td>
                <td class="text-end fw-bold">' . number_format($r['stock'], 0, ',', '.') . '</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="3" class="text-muted text-center">No hay stock en bodega</td></tr>';
    }

    $html .= '</tbody></table></div>';
    echo $html;

} catch (Exception $e) {
    echo '<p class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
