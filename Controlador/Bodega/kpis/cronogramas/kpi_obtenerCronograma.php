<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
header('Content-Type: application/json');

$pdo = $PDOconnection;
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM bodega_kpis_cronogramas WHERE id = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    echo json_encode(['status' => 'ok', 'data' => $row]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Cronograma no encontrado']);
}
