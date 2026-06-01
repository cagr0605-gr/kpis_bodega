<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
header('Content-Type: application/json');

$pdo = $PDOconnection;
$id = (int)($_POST['id'] ?? 0);
$estado = $_POST['estado'] ?? '';

if ($id === 0 || !in_array($estado, ['A', 'C'])) {
    echo json_encode(['status' => 'error', 'message' => 'Datos inválidos']);
    exit;
}

try {
    $params = [':id' => $id, ':estado' => $estado];
    $sql = "UPDATE bodega_kpis_cronogramas SET estado = :estado";
    if ($estado === 'C') {
        $usuario = $_COOKIE['loginv2'] ?? 'sistema';
        $sql .= ", fecha_cierre = NOW(), usuario_cierra = :usuario";
        $params[':usuario'] = $usuario;
    }
    $sql .= " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['status' => 'ok', 'message' => 'Estado actualizado correctamente']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
