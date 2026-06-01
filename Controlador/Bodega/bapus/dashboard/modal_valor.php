<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: text/html; charset=utf-8');

$anio = $_GET['anio'] ?? date('Y');
$mes = $_GET['mes'] ?? '';
$grupo = $_GET['grupo'] ?? '';
$referencia = $_GET['referencia'] ?? '';

try {
    $pdo = $PDOconnection;

    $sql = "SELECT T1.id_salida, T3.Fecha, T3.Nombre_recibe,
            T4.referencia_bapu, T1.cantidad, T1.precio,
            (T1.cantidad * T1.precio) AS total,
            T2.nombre AS grupo
        FROM bapus_salidas_detalle T1
        INNER JOIN bapus_entradas_detalle T4 ON T1.id_entrada_detalle = T4.id
        INNER JOIN bapus_grupos T2 ON T4.id_grupo = T2.id
        INNER JOIN bapus_salidas_cabecera T3 ON T1.id_salida = T3.id
        WHERE T3.status = 'C' AND YEAR(T3.Fecha) = :anio";
    $params = [':anio' => $anio];

    if ($mes) {
        $sql .= " AND MONTH(T3.Fecha) = :mes";
        $params[':mes'] = $mes;
    }
    if ($grupo) {
        $sql .= " AND T4.id_grupo = :grupo";
        $params[':grupo'] = $grupo;
    }
    if ($referencia) {
        $sql .= " AND T4.id_referencia = :ref";
        $params[':ref'] = $referencia;
    }

    $sql .= " ORDER BY T3.Fecha DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = '<div style="max-height:500px;overflow-y:auto;"><table class="table table-hover table-sm" style="font-size:13px;">
        <thead><tr>
            <th>#Salida</th>
            <th>Fecha</th>
            <th>Recibe</th>
            <th>Grupo</th>
            <th>Referencia</th>
            <th class="text-end">Cant.</th>
            <th class="text-end">Precio</th>
            <th class="text-end">Total</th>
        </tr></thead><tbody>';

    $totalGeneral = 0;
    if ($rows) {
        foreach ($rows as $r) {
            $totalGeneral += $r['total'];
            $html .= '<tr>
                <td>' . $r['id_salida'] . '</td>
                <td>' . date('d/m/Y', strtotime($r['Fecha'])) . '</td>
                <td>' . htmlspecialchars($r['Nombre_recibe']) . '</td>
                <td>' . htmlspecialchars($r['grupo']) . '</td>
                <td>' . htmlspecialchars($r['referencia_bapu']) . '</td>
                <td class="text-end">' . number_format($r['cantidad'], 0, ',', '.') . '</td>
                <td class="text-end">' . number_format($r['precio'], 3, ',', '.') . '</td>
                <td class="text-end fw-bold">' . number_format($r['total'], 0, ',', '.') . '</td>
            </tr>';
        }
        $html .= '<tr class="table-primary fw-bold">
            <td colspan="7" class="text-end">Total General</td>
            <td class="text-end">' . number_format($totalGeneral, 0, ',', '.') . '</td>
        </tr>';
    } else {
        $html .= '<tr><td colspan="8" class="text-muted text-center">Sin salidas cerradas en el período</td></tr>';
    }

    $html .= '</tbody></table></div>';
    echo $html;

} catch (Exception $e) {
    echo '<p class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
