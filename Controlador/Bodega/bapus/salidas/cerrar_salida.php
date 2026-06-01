<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? null;
    $nota_credito = trim($_POST['nota_credito'] ?? '');
    $observacion_contable = trim($_POST['observacion_contable'] ?? '');

    if (empty($id) || !is_numeric($id)) {
        throw new Exception('ID de salida inválido.');
    }

    if (empty($nota_credito)) {
        throw new Exception('Debe ingresar el número de nota crédito.');
    }

    $pdo = $PDOconnection;
    $pdo->beginTransaction();

    $stmtCab = $pdo->prepare("SELECT id, status FROM bapus_salidas_cabecera WHERE id = :id FOR UPDATE");
    $stmtCab->execute([':id' => $id]);
    $cabecera = $stmtCab->fetch(PDO::FETCH_ASSOC);

    if (!$cabecera) {
        throw new Exception('Salida no encontrada.');
    }
    if ($cabecera['status'] !== 'P') {
        throw new Exception('La salida no está pendiente de contabilidad.');
    }

    $stmtUpdate = $pdo->prepare("
        UPDATE bapus_salidas_cabecera
        SET status = 'C',
            nota_credito = :nota_credito,
            observacion_contable = :observacion_contable
        WHERE id = :id
    ");
    $stmtUpdate->execute([
        ':nota_credito' => $nota_credito,
        ':observacion_contable' => $observacion_contable,
        ':id' => $id,
    ]);

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'mensaje' => 'Salida cerrada correctamente con nota crédito #' . $nota_credito,
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'status' => 'error',
        'mensaje' => $e->getMessage(),
    ]);
}
