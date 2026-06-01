<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
header('Content-Type: application/json');

$pdo = $PDOconnection;
$nombre = trim($_POST['nombre'] ?? '');
$anio = (int)($_POST['anio'] ?? 0);
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$usuario = $_COOKIE['loginv2'] ?? 'sistema';

if ($nombre === '' || $anio === 0 || $fecha_inicio === '' || $fecha_fin === '') {
    echo json_encode(['status' => 'error', 'message' => 'Todos los campos son obligatorios']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO bodega_kpis_cronogramas (anio, nombre, fecha_inicio, fecha_fin, estado, usuario_crea, fecha_creacion) VALUES (:anio, :nombre, :fecha_inicio, :fecha_fin, 'A', :usuario, NOW())");
    $stmt->execute([
        ':anio' => $anio,
        ':nombre' => $nombre,
        ':fecha_inicio' => $fecha_inicio,
        ':fecha_fin' => $fecha_fin,
        ':usuario' => $usuario,
    ]);
    echo json_encode(['status' => 'ok', 'message' => 'Cronograma creado correctamente']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
