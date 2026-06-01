<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
header('Content-Type: application/json');

$anio = $_POST['anio'] ?? date('Y');
$mes = $_POST['mes'] ?? '';

try {
    $pdo = $PDOconnection;

    // === KPIs ===

    // Stock actual
    $stmt = $pdo->query("SELECT COALESCE(SUM(cantidadFactura - cant_salida), 0) AS total FROM bapus_entradas_detalle WHERE status = 'O'");
    $stock = (int)$stmt->fetchColumn();

    // Entradas del período
    $sqlEntradas = "SELECT COUNT(*) FROM bapus_entradas_cabecera WHERE YEAR(Fecha) = :anio";
    $paramsEnt = [':anio' => $anio];
    if ($mes) { $sqlEntradas .= " AND MONTH(Fecha) = :mes"; $paramsEnt[':mes'] = $mes; }
    $stmt = $pdo->prepare($sqlEntradas);
    $stmt->execute($paramsEnt);
    $entradas = (int)$stmt->fetchColumn();

    // Salidas del período
    $sqlSalidas = "SELECT COUNT(*) FROM bapus_salidas_cabecera WHERE YEAR(Fecha) = :anio";
    $paramsSal = [':anio' => $anio];
    if ($mes) { $sqlSalidas .= " AND MONTH(Fecha) = :mes"; $paramsSal[':mes'] = $mes; }
    $stmt = $pdo->prepare($sqlSalidas);
    $stmt->execute($paramsSal);
    $salidas = (int)$stmt->fetchColumn();

    // Valor salidas cerradas
    $sqlValor = "SELECT COALESCE(SUM(T1.cantidad * T1.precio), 0)
        FROM bapus_salidas_detalle T1
        INNER JOIN bapus_salidas_cabecera T2 ON T1.id_salida = T2.id
        WHERE T2.status = 'C' AND YEAR(T2.Fecha) = :anio";
    $paramsVal = [':anio' => $anio];
    if ($mes) { $sqlValor .= " AND MONTH(T2.Fecha) = :mes"; $paramsVal[':mes'] = $mes; }
    $stmt = $pdo->prepare($sqlValor);
    $stmt->execute($paramsVal);
    $valor = (float)$stmt->fetchColumn();

    // Solicitudes pendientes
    $stmt = $pdo->query("SELECT COUNT(*) FROM bapus_solicitudes_cabecera WHERE status = 'O'");
    $solicitudes = (int)$stmt->fetchColumn();

    // Total anual
    $anioAnterior = $anio - 1;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bapus_entradas_cabecera WHERE YEAR(Fecha) = :anio");
    $stmt->execute([':anio' => $anio]);
    $anualActual = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bapus_entradas_cabecera WHERE YEAR(Fecha) = :anio");
    $stmt->execute([':anio' => $anioAnterior]);
    $anualAnterior = (int)$stmt->fetchColumn();

    $diffAnual = $anualActual - $anualAnterior;
    $anualLabel = "Total Entradas $anio";
    $anualDiff = $diffAnual >= 0 ? "+$diffAnual vs $anioAnterior" : "$diffAnual vs $anioAnterior";
    $anualDiff = $anualAnterior == 0 ? "Solo $anio" : $anualDiff;

    $periodo = $mes ? date('F', mktime(0,0,0,$mes,1)) : "Año $anio";

    // Gráfico entradas por mes
    $datosMeses = array_fill(1, 12, 0);
    $stmt = $pdo->prepare("SELECT MONTH(Fecha) AS m, COUNT(*) AS c FROM bapus_entradas_cabecera WHERE YEAR(Fecha) = :anio GROUP BY MONTH(Fecha)");
    $stmt->execute([':anio' => $anio]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $datosMeses[(int)$row['m']] = (int)$row['c'];
    }
    $labelsMeses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    $datosMesesArr = array_values($datosMeses);

    // Stock por grupo
    $gruposStock = [];
    $stmt = $pdo->query("SELECT T2.nombre AS grupo, SUM(T1.cantidadFactura - T1.cant_salida) AS total
        FROM bapus_entradas_detalle T1
        INNER JOIN bapus_grupos T2 ON T1.id_grupo = T2.id
        WHERE T1.status = 'O'
        GROUP BY T2.nombre ORDER BY total DESC");
    $stockGruposLabels = [];
    $stockGruposData = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $stockGruposLabels[] = $row['grupo'];
        $stockGruposData[] = (int)$row['total'];
    }
    if (empty($stockGruposLabels)) {
        $stockGruposLabels[] = 'Sin datos';
        $stockGruposData[] = 1;
    }

    // Tablas
    // Solicitudes pendientes
    $htmlSolicitudes = '<table class="table table-hover mb-0"><thead><tr><th>#</th><th>Factura</th><th>Cliente</th><th>Fecha</th><th>Referencia</th><th>Grupo</th><th>Estado</th></tr></thead><tbody>';
    $stmt = $pdo->query("
        SELECT T1.id, T1.U_SECUENCIA, T1.CardName, T1.Fecha, T2.referencia_bapu, T3.nombre AS grupo
        FROM (SELECT id, U_SECUENCIA, CardName, Fecha FROM bapus_solicitudes_cabecera WHERE status = 'O' ORDER BY id DESC LIMIT 10) T1
        INNER JOIN bapus_solocitudes_detalle T2 ON T1.id = T2.id_cabecera
        INNER JOIN bapus_grupos T3 ON T2.id_grupo = T3.id
        ORDER BY T1.id DESC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            $htmlSolicitudes .= '<tr><td>'.$r['id'].'</td><td>'.htmlspecialchars($r['U_SECUENCIA']).'</td><td>'.htmlspecialchars($r['CardName']).'</td><td>'.date('d/m/Y', strtotime($r['Fecha'])).'</td><td>'.htmlspecialchars($r['referencia_bapu']).'</td><td>'.htmlspecialchars($r['grupo']).'</td><td><span class="badge bg-warning text-dark">Pendiente</span></td></tr>';
        }
    } else {
        $htmlSolicitudes .= '<tr><td colspan="7" class="text-muted text-center">Sin solicitudes pendientes</td></tr>';
    }
    $htmlSolicitudes .= '</tbody></table>';

    // Últimas entradas
    $htmlEntradas = '<table class="table table-hover mb-0"><thead><tr><th>#</th><th>Factura</th><th>Proveedor</th><th>Fecha</th><th>Estado</th></tr></thead><tbody>';
    $stmt = $pdo->query("SELECT T1.id, T1.U_SECUENCIA, T1.CardName, T1.Fecha, T1.status FROM bapus_entradas_cabecera T1 ORDER BY T1.id DESC LIMIT 10");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            $estado = $r['status'] == 'O' ? 'En Bodega' : ($r['status'] == 'P' ? 'Pendiente Contab.' : ($r['status'] == 'C' ? 'Cerrado' : $r['status']));
            $badge = $r['status'] == 'O' ? 'primary' : ($r['status'] == 'P' ? 'warning text-dark' : 'secondary');
            $htmlEntradas .= '<tr><td>'.$r['id'].'</td><td>'.htmlspecialchars($r['U_SECUENCIA']).'</td><td>'.htmlspecialchars($r['CardName']).'</td><td>'.date('d/m/Y', strtotime($r['Fecha'])).'</td><td><span class="badge bg-'.$badge.'">'.$estado.'</span></td></tr>';
        }
    } else {
        $htmlEntradas .= '<tr><td colspan="5" class="text-muted text-center">Sin entradas</td></tr>';
    }
    $htmlEntradas .= '</tbody></table>';

    // Últimas salidas
    $htmlSalidas = '<table class="table table-hover mb-0"><thead><tr><th>#</th><th>Fecha</th><th>Proveedor</th><th>Estado</th></tr></thead><tbody>';
    $stmt = $pdo->query("SELECT id, Fecha, Nombre_proveedor, status FROM bapus_salidas_cabecera ORDER BY id DESC LIMIT 10");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        foreach ($rows as $r) {
            $estado = $r['status'] == 'P' ? 'Pendiente' : ($r['status'] == 'C' ? 'Cerrado' : ($r['status'] == 'A' ? 'Anulado' : $r['status']));
            $badge = $r['status'] == 'P' ? 'warning text-dark' : ($r['status'] == 'C' ? 'success' : 'danger');
            $htmlSalidas .= '<tr><td>'.$r['id'].'</td><td>'.date('d/m/Y', strtotime($r['Fecha'])).'</td><td>'.htmlspecialchars($r['Nombre_proveedor']).'</td><td><span class="badge bg-'.$badge.'">'.$estado.'</span></td></tr>';
        }
    } else {
        $htmlSalidas .= '<tr><td colspan="4" class="text-muted text-center">Sin salidas</td></tr>';
    }
    $htmlSalidas .= '</tbody></table>';

    echo json_encode([
        'status' => 'ok',
        'kpis' => [
            'stock' => $stock,
            'entradas' => $entradas,
            'entradasDiff' => "del $periodo",
            'salidas' => $salidas,
            'salidasStatus' => "del $periodo",
            'valor' => $valor,
            'valorPeriodo' => "del $periodo",
            'solicitudes' => $solicitudes,
            'anual' => $anualActual,
            'anualLabel' => $anualLabel,
            'anualDiff' => $anualDiff,
        ],
        'graficos' => [
            'entradasMeses' => ['labels' => $labelsMeses, 'data' => $datosMesesArr],
            'stockGrupos' => ['labels' => $stockGruposLabels, 'data' => $stockGruposData],
        ],
        'tablas' => [
            'solicitudes' => $htmlSolicitudes,
            'entradas' => $htmlEntradas,
            'salidas' => $htmlSalidas,
        ],
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
