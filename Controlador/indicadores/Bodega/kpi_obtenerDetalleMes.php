<?php
require_once __DIR__ . '/../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$pdo = $PDOconnection;
$id_indicador = (int)($_GET['id_indicador'] ?? 0);
$anio = (int)($_GET['anio'] ?? date('Y'));
$mes = (int)($_GET['mes'] ?? 0);

if (!$id_indicador || !$anio || !$mes) {
    echo json_encode(['status' => 'error', 'message' => 'Faltan parámetros (id_indicador, anio, mes)']);
    exit;
}

try {
    $resultado = [
        'id_indicador' => $id_indicador,
        'anio' => $anio,
        'mes' => $mes,
        'programados' => 0,
        'realizados' => 0,
        'ubicaciones' => [],
        'observacion' => null,
        'analizado_por' => null,
    ];

    // Obtener análisis guardado desde bodega_kpis_resultados
    $stmtObs = $pdo->prepare("SELECT observacion, analizado_por FROM bodega_kpis_resultados WHERE id_indicador = :id AND anio = :anio AND mes = :mes");
    $stmtObs->execute([':id' => $id_indicador, ':anio' => $anio, ':mes' => $mes]);
    $obsRow = $stmtObs->fetch(PDO::FETCH_ASSOC);
    if ($obsRow) {
        $resultado['observacion'] = $obsRow['observacion'];
        $resultado['analizado_por'] = $obsRow['analizado_por'];
    }

    if ($id_indicador == 1) {
        // Indicador 1: Cumplimiento del Conteo Cíclico - obtener ubicaciones
        $sql = "SELECT 
                    u.nombre AS nombre_ubicacion,
                    cu.estado,
                    cu.fecha_inicio
                FROM bodega_kpis_cronogramas_ubicaciones cu
                INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
                INNER JOIN bodega_kpis_ubicaciones u ON cu.id_ubicacion = u.id
                WHERE c.anio = :anio AND MONTH(cu.fecha_inicio) = :mes
                ORDER BY u.nombre ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':anio' => $anio, ':mes' => $mes]);
        $ubicaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $programados = 0;
        $realizados = 0;
        $ubicacionesList = [];

        foreach ($ubicaciones as $u) {
            $estado = $u['estado'];
            $programados++;
            if ($estado === 'I') $realizados++;

            $ubicacionesList[] = [
                'nombre' => $u['nombre_ubicacion'],
                'estado' => $estado,
                'estado_label' => $estado === 'I' ? 'Inventariado' : ($estado === 'A' ? 'Pendiente' : 'Inactivo'),
                'fecha_inicio' => $u['fecha_inicio'],
            ];
        }

        $resultado['programados'] = $programados;
        $resultado['realizados'] = $realizados;
        $resultado['ubicaciones'] = $ubicacionesList;

    } elseif ($id_indicador == 2) {
        // Indicador 2: Precisión de Inventario - items del detalle
        $sql = "SELECT 
                    det.item_code,
                    det.cantidad_sap,
                    det.fisico,
                    cu.fecha_inicio
                FROM bodega_kpis_inventario_detalle det
                INNER JOIN bodega_kpis_inventario_cabecera cab ON det.id_inventario = cab.id
                INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
                WHERE YEAR(cu.fecha_inicio) = :anio AND MONTH(cu.fecha_inicio) = :mes
                ORDER BY det.item_code ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':anio' => $anio, ':mes' => $mes]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $itemsList = [];
        $totalSap = 0;
        $totalFis = 0;
        $totalDiferencia = 0;

        foreach ($items as $it) {
            $sap = (float)$it['cantidad_sap'];
            $fis = (float)$it['fisico'];
            $diff = abs($fis - $sap);
            $totalSap += $sap;
            $totalFis += $fis;
            $totalDiferencia += $diff;

            $itemsList[] = [
                'item_code' => $it['item_code'],
                'cantidad_sap' => $sap,
                'fisico' => $fis,
                'diferencia' => $diff,
                'diferencia_signed' => round($fis - $sap, 2),
            ];
        }

        $precision = $totalSap > 0 ? round((1 - $totalDiferencia / $totalSap) * 100, 2) : null;

        $resultado['programados'] = count($itemsList);
        $resultado['realizados'] = count($itemsList);
        $resultado['total_sap'] = $totalSap;
        $resultado['total_fisico'] = $totalFis;
        $resultado['total_diferencia'] = $totalDiferencia;
        $resultado['precision'] = $precision;
        $resultado['ubicaciones'] = $itemsList; // Reusamos el campo ubicaciones para items
    }

    echo json_encode(['status' => 'ok', 'data' => $resultado]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
