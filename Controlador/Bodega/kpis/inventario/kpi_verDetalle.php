<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$pdo = $PDOconnection;
$id = (int)($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'ID no recibido']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM bodega_kpis_inventario_detalle WHERE id_inventario = :id ORDER BY item_code ASC");
    $stmt->execute([':id' => $id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_items = count($items);
    $total_cantidad_sap = array_sum(array_column($items, 'cantidad_sap'));
    $total_fisico_total = array_sum(array_filter(array_column($items, 'fisico'), fn($v) => $v !== null));
    $items_con_fisico = count(array_filter($items, fn($i) => $i['fisico'] !== null));
    $items_con_diferencia = count(array_filter($items, fn($i) => $i['diferencia'] !== null && $i['diferencia'] != 0));
    $total_diferencia = array_sum(array_filter(array_column($items, 'diferencia'), fn($v) => $v !== null));
    $total_dif_dinero = array_sum(array_filter(array_column($items, 'dif_dinero'), fn($v) => $v !== null));

    echo json_encode([
        'status' => 'ok',
        'items' => $items,
        'resumen' => [
            'total_items' => $total_items,
            'total_cantidad_sap' => $total_cantidad_sap,
            'total_fisico' => $total_fisico_total,
            'items_con_fisico' => $items_con_fisico,
            'items_con_diferencia' => $items_con_diferencia,
            'total_diferencia' => $total_diferencia,
            'total_dif_dinero' => $total_dif_dinero,
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
