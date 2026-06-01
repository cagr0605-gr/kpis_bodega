<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

// 1. OBTENER DATOS Y CONFIGURACIÓN
$usuarioAnulacion = $_COOKIE['loginv2']; // Usuario que ejecuta la acción (Solicitante)
date_default_timezone_set('America/Bogota');
$fechaAnulacion = date('Y-m-d H:i:s');

$code           = $_POST['code'] ?? null;
$observaciones  = $_POST['observaciones'] ?? null; // Usaremos esto como motivo

$tabla_cabecera = "inventariobodega";
$tabla_detalle  = "inventariobodegadetalle";
$tabla_log      = "inventario_log_modificaciones"; // Tu nueva tabla de log

// Validación mínima
if (!$code || !$observaciones) {
    echo "1-||-Faltan datos para procesar la anulación (Código o Motivo).";
    exit;
}

$pdo = $PDOconnection;

try {
    $pdo->beginTransaction(); // INICIO DE LA TRANSACCIÓN

    // ==========================================================
    // FASE A: VALIDACIÓN CRÍTICA (Bloqueo si hay consumo)
    // ==========================================================
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM $tabla_detalle WHERE Code = :CodeEntrada AND cant_salida > 0");
    $stmtCheck->execute([':CodeEntrada' => $code]);
    $consumidas = (int)$stmtCheck->fetchColumn();

    if ($consumidas > 0) {
        $pdo->rollBack();
        echo "1-||-No se puede solicitar la anulación. La Entrada (Código $code) ya ha sido consumida parcialmente.";
        exit;
    }


    $stmtOldStatus = $pdo->prepare("SELECT status, status_aprobacion_anulacion FROM $tabla_cabecera WHERE Code = :CodeEntrada");
    $stmtOldStatus->execute([':CodeEntrada' => $code]);
    $oldData = $stmtOldStatus->fetch(PDO::FETCH_ASSOC);

    $oldStatus = $oldData['status'] ?? 'O'; // Asumimos 'O' si existe
    $oldStatusAprobacion = $oldData['status_aprobacion_anulacion'] ?? 'N'; // Asumimos 'N' si existe
    
    // El UPDATE de la cabecera
    $sqlUpdate = "
        UPDATE $tabla_cabecera 
        SET 
            fecha_solicitud_anulacion =:fechaAnulacion, 
            usuario_solicitud_anulacion =:usuarioAnulacion, 
            comentario_solicitud_anulacion =:observaciones,
            status_aprobacion_anulacion = 'P',
            status = 'P'
        WHERE 
            Code =:code AND status = 'O' -- Solo si está ABIERTA
    ";

    $stmtUpdate = $pdo->prepare($sqlUpdate);
    $actualizacionExitosa = $stmtUpdate->execute([
        ':fechaAnulacion'   => $fechaAnulacion,
        ':usuarioAnulacion' => $usuarioAnulacion,
        ':observaciones'    => $observaciones,
        ':code'             => $code
    ]);

    if ($actualizacionExitosa && $stmtUpdate->rowCount() > 0) {
        
        $log = function ($campo, $anterior, $nuevo, $comentario = '') use ($pdo, $tabla_log, $usuarioAnulacion, $tabla_cabecera, $code) {
            $stmtLog = $pdo->prepare("
                INSERT INTO $tabla_log (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_anterior, valor_nuevo, comentario) 
                VALUES (NOW(),:UsuarioID,:Tabla,:Code,'UPDATE',:Campo,:Anterior,:Nuevo,:Comentario)
            ");
            $stmtLog->execute([
                ':UsuarioID' => $usuarioAnulacion, 
                ':Tabla'     => $tabla_cabecera, 
                ':Code'      => $code, 
                ':Campo'     => $campo, 
                ':Anterior'  => $anterior,
                ':Nuevo'     => $nuevo,
                ':Comentario'=> $comentario
            ]);
        };
        
        // LOG 1: Cambio de status principal (O -> P)
        $log('status', $oldStatus, 'P');

        // LOG 2: Cambio de status_aprobacion_anulacion (N -> P)
        $log('status_aprobacion_anulacion', $oldStatusAprobacion, 'P');

        // LOG 3: Registro del Comentario/Motivo de Solicitud
        $log('comentario_solicitud_anulacion', '', $observaciones, '');

        // FIN DE LA TRANSACCIÓN
        $pdo->commit();
        echo "0-||-Se envió la solicitud de anulación, pendiente por aprobación. Entrada $code";

    } else {
        // La actualización falló o no se encontró el registro en estado 'O'
        $pdo->rollBack();
        echo "1-||-Error al actualizar el registro. Posiblemente la entrada ya no está en estado Abierto (O).";
    }

} catch(Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Usamos el mensaje de la excepción para depuración
    echo '1-||-Error crítico al procesar la solicitud: ' . $e->getMessage();
}
exit;
?>