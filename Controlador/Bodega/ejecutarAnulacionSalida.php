<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
date_default_timezone_set('America/Bogota');
ob_start();

// Variables recibidas por POST
$code_entrada   = $_POST['centrada'] ?? NULL;
$code_salida    = $_POST['code'] ?? NULL;
$comentario     = $_POST['observaciones'] ?? 'Anulación de salida de mercancía';
$fecha          = date('Y-m-d H:i:s');
$username       = $_COOKIE['loginv2'];

try {
    // Validaciones iniciales
    if (!$code_entrada || !$code_salida) {
        throw new Exception("Faltan parámetros obligatorios (Code Entrada/Salida).");
    }

    if (!isset($PDOconnection) || !($PDOconnection instanceof PDO)) {
        throw new Exception("Conexión a base de datos no disponible.");
    }

    // 1. Obtener los detalles de la salida para saber cuánto devolver al stock
    $sql_cantidades = $PDOconnection->prepare("
        SELECT 
            T2.LineNum_entrada, 
            T2.Quantity
        FROM 
            inventariobodegasalidas AS T1
        INNER JOIN 
            inventariobodegasalidasdetalle AS T2 
                ON T1.Code = T2.Code_salida
        WHERE 
            T1.Code_entrada = :codeEntrada 
            AND T2.Code_salida = :codeSalida
    ");

    $sql_cantidades->execute([
        ':codeEntrada' => $code_entrada,
        ':codeSalida'  => $code_salida
    ]);

    $resultado = $sql_cantidades->fetchAll(PDO::FETCH_ASSOC);

    if (empty($resultado)) {
        throw new Exception("No se encontraron registros de detalle para esta salida.");
    }

    // INICIO DE LA TRANSACCIÓN
    $PDOconnection->beginTransaction();

    // 2. Preparar consulta para revertir stock en el detalle de la entrada
    $sql_update_cantidades = $PDOconnection->prepare("
        UPDATE 
            inventariobodegadetalle
        SET 
            cant_salida = cant_salida - :cantidadDescontar
        WHERE Code = :codeEntrada AND LineNum = :lineNum
    ");

    foreach ($resultado as $detalle) {
        $sql_update_cantidades->execute([
            ':cantidadDescontar'    => $detalle['Quantity'],
            ':codeEntrada'          => $code_entrada,
            ':lineNum'              => $detalle['LineNum_entrada']
        ]);
    }

    // 3. Cambiar el estado de la salida a Anulado ('A')
    $sql_cambiar_estado_salida = $PDOconnection->prepare("
        UPDATE 
            inventariobodegasalidas
        SET 
            status = :status,
            usuario_anulacion = :usuario_anulacion,
            comentario_anulacion = :comentario,
            Fecha_anulacion = :fecha
        WHERE 
            Code = :codeSalida
    ");

    $sql_cambiar_estado_salida->execute([
        ':status'            => 'A',
        ':usuario_anulacion' => $username,
        ':comentario'        => $comentario,
        ':fecha'             => $fecha,
        ':codeSalida'        => $code_salida  
    ]);

    
    $sqlLogS = $PDOconnection->prepare("INSERT INTO 
                                            inventario_log_modificaciones 
                                            (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_anterior, valor_nuevo, comentario) 
                                            VALUES
                                            (NOW(), :u, 'inventariobodegasalidas', :cs, 'UPDATE', 'status', 'O', 'A', :txt)");
    $sqlLogS->execute([':u' => $username, ':cs' => $code_salida, ':txt' => "Salida anulada. Motivo: $comentario"]);

    // D. VALIDAR SI SE DEBE REABRIR LA ENTRADA (EL EFECTO)
    $stmtStatus = $PDOconnection->prepare("SELECT status FROM inventariobodega WHERE Code = :ce");
    $stmtStatus->execute([':ce' => $code_entrada]);
    $estadoActual = $stmtStatus->fetchColumn();

    if ($estadoActual === 'C') {
        $PDOconnection->prepare("UPDATE inventariobodega SET status = 'O' WHERE Code = :ce")->execute([':ce' => $code_entrada]);
        $sqlLogE = $PDOconnection->prepare("INSERT INTO inventario_log_modificaciones (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_anterior, valor_nuevo, comentario) VALUES (NOW(), :u, 'inventariobodega', :ce, 'UPDATE', 'status', 'C', 'O', :txt)");
        $sqlLogE->execute([':u' => $username, ':ce' => $code_entrada, ':txt' => "Entrada reabierta automáticamente por anulación de salida #$code_salida"]);
    }
    
    $PDOconnection->commit();
    echo "0-||-La salida se anuló correctamente y la entrada #$code_entrada vuelve a estar ABIERTA.";

} catch (Throwable $e) {
    // Si algo falla, deshacemos todos los cambios
    if (isset($PDOconnection) && $PDOconnection->inTransaction()) {
        $PDOconnection->rollBack();
    }
    echo "1-||-Error al procesar la anulación: " . $e->getMessage();
}
?>