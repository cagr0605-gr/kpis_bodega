<?php
require_once $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php";

// 1. CONFIGURACIÓN INICIAL Y OBTENCIÓN DE DATOS
$usernameAprobacion = $_COOKIE['loginv2'] ?? null; // Username del Supervisor que rechaza
$code = $_POST['code1'] ?? null;
date_default_timezone_set('America/Bogota');
$fecha = date('Y-m-d H:i:s');

$tabla_cabecera = "inventariobodega";
$tabla_log      = "inventario_log_modificaciones"; 

if (!$usernameAprobacion || !$code) {
    echo "1-||-Datos incompletos para el rechazo (Usuario o Código de Entrada).";
    exit;
}

$pdo = $PDOconnection;


try {
    
    // --- 2. PREPARAR LOG: OBTENER VALORES ANTERIORES (P) ---
    $stmtOld = $pdo->prepare("SELECT status, status_aprobacion_anulacion FROM $tabla_cabecera WHERE Code = :CodeEntrada");
    $stmtOld->execute([':CodeEntrada' => $code]);
    $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

    // Si no está en P/P, no se puede rechazar (aunque el WHERE lo manejaría)
    if (!$oldData || $oldData['status'] !== 'P') {
        echo "1-||-El documento no está en estado Pendiente (P) y no puede ser rechazado.";
        exit;
    }
    $oldStatus = $oldData['status']; // Será 'P'
    $oldStatusAprobacion = $oldData['status_aprobacion_anulacion']; // Será 'P'

    // --- 3. INICIO DE TRANSACCIÓN ---
    $pdo->beginTransaction(); 

    // --- 4. FUNCIÓN AUXILIAR PARA LOG ---
    $log = function ($campo, $anterior, $nuevo, $comentario = '') use ($pdo, $tabla_log, $usernameAprobacion, $tabla_cabecera, $code) {
        $stmtLog = $pdo->prepare("
            INSERT INTO $tabla_log (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_anterior, valor_nuevo) 
            VALUES (NOW(), :UsuarioID, :Tabla, :Code, 'UPDATE', :Campo, :Anterior, :Nuevo)
        ");
        $stmtLog->execute([
            ':UsuarioID' => $usernameAprobacion, 
            ':Tabla'     => $tabla_cabecera, 
            ':Code'      => $code, 
            ':Campo'     => $campo, 
            ':Anterior'  => $anterior,
            ':Nuevo'     => $nuevo,
        ]);
    };

    // --- 5. UPDATE A LA CABECERA (Transición P/P -> O/N) ---
    
    // Nota: El UPDATE debe usar NULL para limpiar los campos de SOLICITUD. 
    // Los campos de APROBACIÓN deben registrar el supervisor que RECHAZÓ.
    $sqlUpdate = "
        UPDATE $tabla_cabecera
        SET
            status_aprobacion_anulacion = 'N', -- N de Rechazado
            status = 'O', -- O de Abierto (Vuelve a ser operativo)
            usuario_aprobacion_anulacion = :usuarioAprobacion,
            fecha_aprobacion_anulacion = :fechaAprobacion,
            -- Limpiamos los campos de solicitud, estableciéndolos a NULL (NO a 'NULL' string)
            fecha_solicitud_anulacion = NULL,
            usuario_solicitud_anulacion = NULL,
            comentario_solicitud_anulacion = NULL
        WHERE Code = :code AND status = 'P'
    ";

    $stmtUpdate = $pdo->prepare($sqlUpdate);
    $ejecutado = $stmtUpdate->execute([
        ':usuarioAprobacion'     => $usernameAprobacion, // Usar username si el campo es VARCHAR
        ':fechaAprobacion'       => $fecha,
        ':code'                  => $code
    ]);

    if ($ejecutado && $stmtUpdate->rowCount() > 0) {

        // --- 6. REGISTRO DE AUDITORÍA (LOGS) ---

        // LOG 1: Cambio de status principal (P -> O)
        $log('status', $oldStatus, 'O');

        // LOG 2: Cambio de status_aprobacion_anulacion (P -> N)
        $log('status_aprobacion_anulacion', $oldStatusAprobacion, 'N');

        // FIN DE LA TRANSACCIÓN
        $pdo->commit();
        echo "0-||-Solicitud de anulación rechazada con éxito. Documento $code vuelve a estado Abierto.";

    } else {
        $pdo->rollBack();
        echo "1-||-No se pudo rechazar el registro. Posiblemente el estado ya cambió.";
    }

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "1-||-Error en el procesamiento: " . $e->getMessage();
}
exit;
?>