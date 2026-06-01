<?php
require_once __DIR__ . '/../../../../../Config/db_pruebas.php';

$pdo = $PDOconnection;
$id_cronograma = $_POST['id_cronograma'] ?? 0;
$id_ubicacion = $_POST['id_ubicacion'] ?? 0;
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$estado = $_POST['estado'] ?? 'A';

if (!$id_cronograma || !$id_ubicacion || !$fecha_inicio || !$fecha_fin) {
    echo json_encode(['status' => 'error', 'message' => 'Todos los campos son obligatorios']);
    exit;
}

try {
    $sql = "INSERT INTO bodega_kpis_cronogramas_ubicaciones (id_cronograma, id_ubicacion, fecha_inicio, fecha_fin, estado)
            VALUES (:id_cronograma, :id_ubicacion, :fecha_inicio, :fecha_fin, :estado)
            ON DUPLICATE KEY UPDATE fecha_inicio = VALUES(fecha_inicio), fecha_fin = VALUES(fecha_fin), estado = VALUES(estado)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id_cronograma' => $id_cronograma,
        ':id_ubicacion' => $id_ubicacion,
        ':fecha_inicio' => $fecha_inicio,
        ':fecha_fin' => $fecha_fin,
        ':estado' => $estado
    ]);
    echo json_encode(['status' => 'ok', 'message' => 'Asignación guardada correctamente']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
