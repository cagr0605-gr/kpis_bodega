<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
header('Content-Type: application/json');

$pdo = $PDOconnection;
$id = (int)($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$anio = (int)($_POST['anio'] ?? 0);
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';

if ($id === 0 || $nombre === '') {
    echo json_encode(['status' => 'error', 'message' => 'Datos inválidos']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE bodega_kpis_cronogramas SET anio = :anio, nombre = :nombre, fecha_inicio = :fecha_inicio, fecha_fin = :fecha_fin WHERE id = :id");
    $stmt->execute([
        ':id' => $id,
        ':anio' => $anio,
        ':nombre' => $nombre,
        ':fecha_inicio' => $fecha_inicio,
        ':fecha_fin' => $fecha_fin,
    ]);
    echo json_encode(['status' => 'ok', 'message' => 'Cronograma actualizado correctamente']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
