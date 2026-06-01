<?php
require_once __DIR__ . '/Config/db_pruebas.php';

$pdo = $PDOconnection;
$anio = 2026;
$mes = 3;

echo "=== ANÁLISIS DE MARZO $anio ===\n\n";

// 1. Cronogramas ubicaciones para marzo
echo "--- CRONOGRAMAS UBICACIONES PARA MARZO ---\n";
$sql = "SELECT cu.*, c.nombre as cronograma, u.nombre as ubicacion
        FROM bodega_kpis_cronogramas_ubicaciones cu
        INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
        INNER JOIN bodega_kpis_ubicaciones u ON cu.id_ubicacion = u.id
        WHERE c.anio = $anio AND MONTH(cu.fecha_inicio) = $mes";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Total ubicaciones programadas: " . count($rows) . "\n";
foreach ($rows as $r) {
    echo "  - {$r['ubicacion']} | estado: {$r['estado']} | fecha_inicio: {$r['fecha_inicio']} | id_cronograma: {$r['id_cronograma']} | id_ubicacion: {$r['id_ubicacion']}\n";
}

echo "\n";

// 2. Inventarios subidos en marzo (cabeceras)
echo "--- INVENTARIOS SUBIDOS (cabeceras) ---\n";
$sql2 = "SELECT cab.*, cu.fecha_inicio as prog_fecha
         FROM bodega_kpis_inventario_cabecera cab
         INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
         WHERE YEAR(cu.fecha_inicio) = $anio AND MONTH(cu.fecha_inicio) = $mes";
$stmt2 = $pdo->query($sql2);
$rows2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);
echo "Total inventarios: " . count($rows2) . "\n";
foreach ($rows2 as $r) {
    echo "  - ID: {$r['id']} | ubicacion: {$r['nombre_ubicacion']} | cronograma_id: {$r['id_cronograma']} | subido: {$r['fecha_subida']} | prog_fecha: {$r['prog_fecha']}\n";
}

echo "\n";

// 3. Items del detalle para marzo
echo "--- ITEMS DEL DETALLE (acumulado) ---\n";
$sql3 = "SELECT 
            COUNT(*) as total_items,
            SUM(det.cantidad_sap) as total_sap,
            SUM(det.fisico) as total_fisico,
            SUM(ABS(det.fisico - det.cantidad_sap)) as total_diferencia
         FROM bodega_kpis_inventario_detalle det
         INNER JOIN bodega_kpis_inventario_cabecera cab ON det.id_inventario = cab.id
         INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
         WHERE YEAR(cu.fecha_inicio) = $anio AND MONTH(cu.fecha_inicio) = $mes";
$stmt3 = $pdo->query($sql3);
$row3 = $stmt3->fetch(PDO::FETCH_ASSOC);
echo "Items: {$row3['total_items']}\n";
echo "Total SAP: {$row3['total_sap']}\n";
echo "Total Físico: {$row3['total_fisico']}\n";
echo "Total Diferencia (SUM|fis-sap|): {$row3['total_diferencia']}\n";

$sap = (float)$row3['total_sap'];
$diferencia = (float)$row3['total_diferencia'];
$precision = $sap > 0 ? round((1 - $diferencia / $sap) * 100, 2) : null;
echo "Precisión calculada: " . ($precision !== null ? $precision . '%' : 'N/A') . "\n";

echo "\n";

// 4. Items con diferencias en marzo
echo "--- ITEMS CON DIFERENCIA (|fis-sap| > 0) ---\n";
$sql4 = "SELECT det.item_code, det.cantidad_sap, det.fisico, 
                ABS(det.fisico - det.cantidad_sap) as diff_abs,
                (det.fisico - det.cantidad_sap) as diff_signed
         FROM bodega_kpis_inventario_detalle det
         INNER JOIN bodega_kpis_inventario_cabecera cab ON det.id_inventario = cab.id
         INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
         WHERE YEAR(cu.fecha_inicio) = $anio AND MONTH(cu.fecha_inicio) = $mes
         AND ABS(det.fisico - det.cantidad_sap) > 0.001
         ORDER BY det.item_code ASC";
$stmt4 = $pdo->query($sql4);
$rows4 = $stmt4->fetchAll(PDO::FETCH_ASSOC);
echo "Total items con diferencia: " . count($rows4) . "\n";
foreach ($rows4 as $r) {
    echo "  - {$r['item_code']}: SAP={$r['cantidad_sap']}, Físico={$r['fisico']}, |diff|={$r['diff_abs']}, signed={$r['diff_signed']}\n";
}

echo "\n=== FIN ANÁLISIS ===\n";
