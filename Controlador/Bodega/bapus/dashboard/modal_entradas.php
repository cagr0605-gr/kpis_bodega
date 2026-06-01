<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: text/html; charset=utf-8');

$anio = $_GET['anio'] ?? date('Y');
$mes = $_GET['mes'] ?? '';
$grupo = $_GET['grupo'] ?? '';
$referencia = $_GET['referencia'] ?? '';

try {
    $pdo = $PDOconnection;

    $sql = "SELECT T1.id, T1.U_SECUENCIA, T1.CardName, T1.Fecha, T1.status,
            T2.referencia_bapu, T2.cantidadFactura, T3.nombre AS grupo
        FROM bapus_entradas_cabecera T1
        INNER JOIN bapus_entradas_detalle T2 ON T1.id = T2.id_cabecera
        INNER JOIN bapus_grupos T3 ON T2.id_grupo = T3.id
        WHERE YEAR(T1.Fecha) = :anio";
    $params = [':anio' => $anio];

    if ($mes) {
        $sql .= " AND MONTH(T1.Fecha) = :mes";
        $params[':mes'] = $mes;
    }
    if ($grupo) {
        $sql .= " AND T2.id_grupo = :grupo";
        $params[':grupo'] = $grupo;
    }
    if ($referencia) {
        $sql .= " AND T2.id_referencia = :ref";
        $params[':ref'] = $referencia;
    }

    $sql .= " ORDER BY T1.id DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = '<div style="max-height:500px;overflow-y:auto;"><table class="table table-hover table-sm" style="font-size:13px;">
        <thead><tr>
            <th>#</th>
            <th>Factura</th>
            <th>Cliente</th>
            <th>Fecha</th>
            <th>Referencia</th>
            <th>Grupo</th>
            <th class="text-end">Cant.</th>
            <th>Estado</th>
        </tr></thead><tbody>';

    if ($rows) {
        foreach ($rows as $r) {
            $estado = $r['status'] == 'O' ? 'En Bodega' : ($r['status'] == 'P' ? 'Pendiente Contab.' : 'Cerrado');
            $badge = $r['status'] == 'O' ? 'primary' : ($r['status'] == 'P' ? 'warning text-dark' : 'secondary');
            $html .= '<tr>
                <td>' . $r['id'] . '</td>
                <td>' . htmlspecialchars($r['U_SECUENCIA']) . '</td>
                <td>' . htmlspecialchars($r['CardName']) . '</td>
                <td>' . date('d/m/Y', strtotime($r['Fecha'])) . '</td>
                <td>' . htmlspecialchars($r['referencia_bapu']) . '</td>
                <td>' . htmlspecialchars($r['grupo']) . '</td>
                <td class="text-end">' . number_format($r['cantidadFactura'], 0, ',', '.') . '</td>
                <td><span class="badge bg-' . $badge . '">' . $estado . '</span></td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="8" class="text-muted text-center">Sin entradas en el período</td></tr>';
    }

    $html .= '</tbody></table></div>';
    echo $html;

} catch (Exception $e) {
    echo '<p class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
