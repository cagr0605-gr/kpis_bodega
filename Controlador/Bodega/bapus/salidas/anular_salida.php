<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

header('Content-Type: application/json');

try {
    $permisosid = "'1','275'";
    include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
    if (!($permisos > 0)) {
        throw new Exception('No tiene permisos para anular salidas.');
    }

    $id = $_POST['id'] ?? null;
    if (empty($id) || !is_numeric($id)) {
        throw new Exception('ID de salida inválido.');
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
        throw new Exception('Solo se pueden anular salidas pendientes de contabilidad.');
    }

    $stmtDetalles = $pdo->prepare("
        SELECT id, id_entrada_detalle, cantidad
        FROM bapus_salidas_detalle
        WHERE id_salida = :id
    ");
    $stmtDetalles->execute([':id' => $id]);
    $detalles = $stmtDetalles->fetchAll(PDO::FETCH_ASSOC);

    if (empty($detalles)) {
        throw new Exception('La salida no tiene detalles.');
    }

    $stmtRevertEntrada = $pdo->prepare("
        UPDATE bapus_entradas_detalle
        SET cant_salida = GREATEST(cant_salida - :cantidad, 0)
        WHERE id = :id_entrada_detalle
    ");

    $stmtRevertStatusDet = $pdo->prepare("
        UPDATE bapus_entradas_detalle
        SET status = 'O'
        WHERE id = :id_entrada_detalle
          AND status = 'S'
          AND (cantidadFactura - cant_salida) > 0
    ");

    $cabecerasEntradaAfectadas = [];

    foreach ($detalles as $d) {
        $stmtRevertEntrada->execute([
            ':cantidad' => $d['cantidad'],
            ':id_entrada_detalle' => $d['id_entrada_detalle'],
        ]);

        $stmtRevertStatusDet->execute([
            ':id_entrada_detalle' => $d['id_entrada_detalle'],
        ]);

        $stmtGetCab = $pdo->prepare("SELECT id_cabecera FROM bapus_entradas_detalle WHERE id = :id");
        $stmtGetCab->execute([':id' => $d['id_entrada_detalle']]);
        $cab = $stmtGetCab->fetch(PDO::FETCH_ASSOC);
        if ($cab) {
            $cabecerasEntradaAfectadas[$cab['id_cabecera']] = true;
        }
    }

    $stmtRevivirCabecera = $pdo->prepare("
        UPDATE bapus_entradas_cabecera
        SET status = 'O'
        WHERE id = :id_cabecera
          AND status IN ('P', 'S')
          AND EXISTS (
              SELECT 1 FROM bapus_entradas_detalle
              WHERE id_cabecera = :id_cabecera2 AND status = 'O'
          )
    ");

    foreach (array_keys($cabecerasEntradaAfectadas) as $idCab) {
        $stmtRevivirCabecera->execute([
            ':id_cabecera' => $idCab,
            ':id_cabecera2' => $idCab,
        ]);
    }

    $username = $_COOKIE['loginv2'] ?? 'sistema';
    $comentario_anulacion = $_POST['comentario_anulacion'] ?? '';

    $stmtAnular = $pdo->prepare("
        UPDATE bapus_salidas_cabecera
        SET status = 'A',
            usuario_anulacion = :usuario_anulacion,
            comentario_anulacion = :comentario_anulacion,
            Fecha_anulacion = NOW()
        WHERE id = :id
    ");
    $stmtAnular->execute([
        ':usuario_anulacion' => $username,
        ':comentario_anulacion' => $comentario_anulacion,
        ':id' => $id,
    ]);

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'mensaje' => 'Salida anulada correctamente. El stock ha sido restaurado.',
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
