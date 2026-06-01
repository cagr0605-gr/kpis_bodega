<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = $PDOconnection;

    $html = '<div style="max-height:500px;overflow-y:auto;"><table class="table table-hover table-sm" style="font-size:13px;">
        <thead><tr>
            <th>#</th>
            <th>Factura</th>
            <th>Cliente</th>
            <th>Fecha</th>
            <th>Referencia</th>
            <th>Grupo</th>
            <th>Estado</th>
        </tr></thead><tbody>';

    $stmt = $pdo->query("
        SELECT T1.id, T1.U_SECUENCIA, T1.CardName, T1.Fecha, T1.status_autorizacion_ingreso,
               T2.referencia_bapu, T3.nombre AS grupo
        FROM bapus_solicitudes_cabecera T1
        INNER JOIN bapus_solocitudes_detalle T2 ON T1.id = T2.id_cabecera
        INNER JOIN bapus_grupos T3 ON T2.id_grupo = T3.id
        WHERE T1.status = 'O'
        ORDER BY T1.id DESC
        LIMIT 100
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            $estadoAutorizacion = $r['status_autorizacion_ingreso'] ?? 'Pendiente';
            $badge = $estadoAutorizacion == 'Aprobado' ? 'success' : ($estadoAutorizacion == 'Rechazado' ? 'danger' : 'warning text-dark');
            $html .= '<tr>
                <td>' . $r['id'] . '</td>
                <td>' . htmlspecialchars($r['U_SECUENCIA']) . '</td>
                <td>' . htmlspecialchars($r['CardName']) . '</td>
                <td>' . date('d/m/Y', strtotime($r['Fecha'])) . '</td>
                <td>' . htmlspecialchars($r['referencia_bapu']) . '</td>
                <td>' . htmlspecialchars($r['grupo']) . '</td>
                <td><span class="badge bg-' . $badge . '">' . htmlspecialchars($estadoAutorizacion) . '</span></td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="7" class="text-muted text-center">Sin solicitudes pendientes</td></tr>';
    }

    $html .= '</tbody></table></div>';
    echo $html;

} catch (Exception $e) {
    echo '<p class="text-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
