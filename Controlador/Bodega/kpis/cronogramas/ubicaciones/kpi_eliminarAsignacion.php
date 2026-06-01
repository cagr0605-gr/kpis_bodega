<?php
require_once __DIR__ . '/../../../../../Config/db_pruebas.php';

$pdo = $PDOconnection;
$id = $_POST['id'] ?? 0;

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'ID no recibido']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM bodega_kpis_cronogramas_ubicaciones WHERE id = :id");
    $stmt->execute([':id' => $id]);
    echo json_encode(['status' => 'ok', 'message' => 'Asignación eliminada correctamente']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
