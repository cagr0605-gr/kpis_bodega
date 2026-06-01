<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

header('Content-Type: application/json');

date_default_timezone_set('America/Bogota');

function parseDecimal(?string $valor): float {
    if ($valor === null || $valor === '') {
        return 0.0;
    }
    $normalizado = str_replace(['.', ','], ['', '.'], $valor);
    return is_numeric($normalizado) ? (float)$normalizado : 0.0;
}

try {
    $pdo = $PDOconnection;
    $pdo->beginTransaction();

    $fecha_actual = date('Y-m-d H:i:s');
    $username = $_COOKIE['loginv2'] ?? 'sistema';

    $observaciones = $_POST['observaciones'] ?? '';
    $nombre_recibe = $_POST['nombre_recibe'] ?? '';
    $cedula_recibe = $_POST['cedula'] ?? '';
    $nombre_proveedor = $_POST['nombre_proveedor'] ?? '';
    $codigo_proveedor = $_POST['codigo_proveedor'] ?? '';

    if (empty($nombre_recibe) || empty($cedula_recibe)) {
        throw new Exception('Debe ingresar el nombre y la cédula de quien recibe.');
    }

    $stmtCabecera = $pdo->prepare("
        INSERT INTO bapus_salidas_cabecera
            (fecha, username, comentario_salida, Nombre_recibe, Cedula_recibe, Nombre_proveedor, Codigo_proveedor, status)
        VALUES
            (:fecha, :username, :comentario_salida, :Nombre_recibe, :Cedula_recibe, :Nombre_proveedor, :Codigo_proveedor, 'P')
    ");

    $stmtCabecera->execute([
        ':fecha' => $fecha_actual,
        ':username' => $username,
        ':comentario_salida' => $observaciones,
        ':Nombre_recibe' => $nombre_recibe,
        ':Cedula_recibe' => $cedula_recibe,
        ':Nombre_proveedor' => $nombre_proveedor,
        ':Codigo_proveedor' => $codigo_proveedor,
    ]);

    $idSalida = $pdo->lastInsertId();

    $stmtDetalle = $pdo->prepare("
        INSERT INTO bapus_salidas_detalle
            (id_salida, id_entrada_detalle, OcrCode, OcrName, cantidad)
        VALUES
            (:id_salida, :id_entrada_detalle, :OcrCode, :OcrName, :cantidad)
    ");

    $stmtUpdateEntrada = $pdo->prepare("
        UPDATE bapus_entradas_detalle
        SET cant_salida = cant_salida + :cantidad
        WHERE id = :id_entrada_detalle
    ");

    $stmtCerrarEntrada = $pdo->prepare("
        UPDATE bapus_entradas_detalle
        SET status = 'S'
        WHERE id = :id_entrada_detalle
        AND (cantidadFactura - cant_salida) <= 0
    ");

    $checks = $_POST['procesarCheck'] ?? [];
    $detallesInsertados = 0;
    $cabecerasAfectadas = [];

    foreach ($checks as $i => $valor) {
        if ($valor !== 'Y') {
            continue;
        }

        $idEntradaDetalle = $_POST['id_entrada_detalle'][$i] ?? null;
        $cantidad = parseDecimal($_POST['cantidadDisponible'][$i] ?? '');

        if (empty($idEntradaDetalle) || $cantidad <= 0) {
            continue;
        }

        if ($cantidad != floor($cantidad)) {
            $pdo->rollBack();
            echo json_encode([
                'status' => 'error',
                'mensaje' => 'La cantidad no puede tener decimales.'
            ]);
            exit;
        }

        $stmtDetalle->execute([
            ':id_salida' => $idSalida,
            ':id_entrada_detalle' => $idEntradaDetalle,
            ':OcrCode' => $_POST['OcrCode'][$i] ?? '',
            ':OcrName' => $_POST['OcrName'][$i] ?? '',
            ':cantidad' => $cantidad,
        ]);

        $stmtUpdateEntrada->execute([
            ':cantidad' => $cantidad,
            ':id_entrada_detalle' => $idEntradaDetalle,
        ]);

        $stmtCerrarEntrada->execute([
            ':id_entrada_detalle' => $idEntradaDetalle,
        ]);

        $idCabecera = $_POST['id_entrada_cabecera'][$i] ?? null;
        if ($idCabecera) {
            $cabecerasAfectadas[$idCabecera] = true;
        }

        $detallesInsertados++;
    }

    if ($detallesInsertados === 0) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode([
            'status' => 'error',
            'mensaje' => 'No se seleccionó ningún ítem válido para la salida.'
        ]);
        exit;
    }

    $stmtVerificarCabecera = $pdo->prepare("
        SELECT COUNT(*) AS pendientes
        FROM bapus_entradas_detalle
        WHERE id_cabecera = :id_cabecera AND status = 'O'
    ");

    $stmtCerrarCabecera = $pdo->prepare("
        UPDATE bapus_entradas_cabecera
        SET status = 'P'
        WHERE id = :id_cabecera
    ");

    foreach (array_keys($cabecerasAfectadas) as $idCabecera) {
        $stmtVerificarCabecera->execute([':id_cabecera' => $idCabecera]);
        $resultado = $stmtVerificarCabecera->fetch(PDO::FETCH_ASSOC);
        if ($resultado['pendientes'] == 0) {
            $stmtCerrarCabecera->execute([':id_cabecera' => $idCabecera]);
        }
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'mensaje' => 'Salida registrada correctamente.'
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'status' => 'error',
        'mensaje' => $e->getMessage()
    ]);
}
