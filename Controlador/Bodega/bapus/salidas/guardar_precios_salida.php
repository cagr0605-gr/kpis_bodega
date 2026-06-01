<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

header('Content-Type: application/json');

function parseDecimal(?string $valor): ?float {
    if ($valor === null || trim($valor) === '') {
        return null;
    }
    $normalizado = str_replace(['.', ','], ['', '.'], trim($valor));
    return is_numeric($normalizado) ? (float)$normalizado : null;
}

try {
    $idSalida = $_POST['id_salida'] ?? null;
    $preciosRaw = $_POST['precios'] ?? '';

    if (empty($idSalida) || !is_numeric($idSalida)) {
        throw new Exception('ID de salida inválido.');
    }

    $precios = json_decode($preciosRaw, true);
    if (!is_array($precios) || empty($precios)) {
        throw new Exception('No se recibieron precios para guardar.');
    }

    $pdo = $PDOconnection;
    $pdo->beginTransaction();

    $stmtCab = $pdo->prepare("SELECT id, status FROM bapus_salidas_cabecera WHERE id = :id FOR UPDATE");
    $stmtCab->execute([':id' => $idSalida]);
    $cabecera = $stmtCab->fetch(PDO::FETCH_ASSOC);

    if (!$cabecera) {
        throw new Exception('Salida no encontrada.');
    }
    if ($cabecera['status'] !== 'P') {
        throw new Exception('Solo se pueden editar precios en salidas pendientes de contabilidad.');
    }

    $stmtUpdate = $pdo->prepare("
        UPDATE bapus_salidas_detalle
        SET precio = :precio
        WHERE id = :id AND id_salida = :id_salida
    ");

    $actualizados = 0;
    foreach ($precios as $p) {
        $idDet = $p['id'] ?? null;
        $precio = parseDecimal($p['precio'] ?? '');

        if (empty($idDet) || !is_numeric($idDet)) {
            continue;
        }

        $stmtUpdate->execute([
            ':precio' => $precio,
            ':id' => $idDet,
            ':id_salida' => $idSalida,
        ]);
        $actualizados++;
    }

    if ($actualizados === 0) {
        $pdo->rollBack();
        throw new Exception('No se actualizó ningún precio.');
    }

    $nota_credito = trim($_POST['nota_credito'] ?? '');
    $observacion_contable = trim($_POST['observacion_contable'] ?? '');

    if (!empty($nota_credito)) {
        $stmtCerrar = $pdo->prepare("
            UPDATE bapus_salidas_cabecera
            SET status = 'C',
                nota_credito = :nota_credito,
                observacion_contable = :observacion_contable
            WHERE id = :id
        ");
        $stmtCerrar->execute([
            ':nota_credito' => $nota_credito,
            ':observacion_contable' => $observacion_contable,
            ':id' => $idSalida,
        ]);

        $stmtEntradas = $pdo->prepare("
            SELECT DISTINCT T2.id_cabecera
            FROM bapus_salidas_detalle T1
            INNER JOIN bapus_entradas_detalle T2 ON T1.id_entrada_detalle = T2.id
            WHERE T1.id_salida = :id_salida
        ");
        $stmtEntradas->execute([':id_salida' => $idSalida]);
        $cabecerasEntrada = $stmtEntradas->fetchAll(PDO::FETCH_COLUMN);

        $stmtPendientes = $pdo->prepare("
            SELECT COUNT(*) FROM bapus_entradas_detalle
            WHERE id_cabecera = :id_cabecera AND status != 'S'
        ");
        $stmtCerrarEntrada = $pdo->prepare("
            UPDATE bapus_entradas_cabecera
            SET status = 'C'
            WHERE id = :id AND status = 'P'
        ");

        foreach ($cabecerasEntrada as $idCabecera) {
            $stmtPendientes->execute([':id_cabecera' => $idCabecera]);
            if ($stmtPendientes->fetchColumn() == 0) {
                $stmtCerrarEntrada->execute([':id' => $idCabecera]);
            }
        }
    } elseif (!empty($observacion_contable)) {
        $stmtObs = $pdo->prepare("
            UPDATE bapus_salidas_cabecera
            SET observacion_contable = :observacion_contable
            WHERE id = :id
        ");
        $stmtObs->execute([
            ':observacion_contable' => $observacion_contable,
            ':id' => $idSalida,
        ]);
    }

    $pdo->commit();

    $mensaje = "$actualizados precio(s) guardados correctamente.";
    if (!empty($nota_credito)) {
        $mensaje .= " Salida cerrada con nota crédito #$nota_credito.";
    }

    echo json_encode([
        'status' => 'ok',
        'mensaje' => $mensaje,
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
