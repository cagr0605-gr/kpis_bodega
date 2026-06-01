<?php
require_once $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php";

// 1. CONFIGURACIÓN INICIAL Y OBTENCIÓN DE DATOS
$usernameAprobacion = $_COOKIE['loginv2'] ?? null; // Username del Supervisor que aprueba (String)
$code = $_POST['code'] ?? null;
date_default_timezone_set('America/Bogota');
$fecha = date('Y-m-d H:i:s');

$tabla_cabecera = "inventariobodega";
$tabla_log      = "inventario_log_modificaciones"; 

if (!$usernameAprobacion || !$code) {
    echo "1-||-Datos incompletos para la aprobación (Usuario o Código de Entrada).";
    exit;
}

$pdo = $PDOconnection;

try {
    
    // --- 2. PREPARAR LOG: OBTENER VALORES ANTERIORES (P) ---
    $stmtOld = $pdo->prepare("SELECT status, status_aprobacion_anulacion FROM $tabla_cabecera WHERE Code = :CodeEntrada");
    $stmtOld->execute([':CodeEntrada' => $code]);
    $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

    // Verificación de estado (debe estar Pendiente)
    if (!$oldData || $oldData['status'] !== 'P') {
        echo "1-||-El documento no está en estado Pendiente (P) y no puede ser aprobado.";
        exit;
    }
    $oldStatus = $oldData['status']; // Será 'P'
    $oldStatusAprobacion = $oldData['status_aprobacion_anulacion']; // Será 'P'

    // --- 3. INICIO DE TRANSACCIÓN ---
    $pdo->beginTransaction(); 

    // --- 4. FUNCIÓN AUXILIAR PARA LOG (Usando $usernameAprobacion) ---
    // NOTA: Se asume que el campo 'usuario_id' en la tabla de log es VARCHAR
    $log = function ($campo, $anterior, $nuevo, $comentario = '') use ($pdo, $tabla_log, $usernameAprobacion, $tabla_cabecera, $code) {
        $stmtLog = $pdo->prepare("
            INSERT INTO $tabla_log (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_anterior, valor_nuevo) 
            VALUES (NOW(), :Username, :Tabla, :Code, 'UPDATE', :Campo, :Anterior, :Nuevo)
        ");
        $stmtLog->execute([
            ':Username'  => $usernameAprobacion, 
            ':Tabla'     => $tabla_cabecera, 
            ':Code'      => $code, 
            ':Campo'     => $campo, 
            ':Anterior'  => $anterior,
            ':Nuevo'     => $nuevo
        ]);
    };

    // --- 5. UPDATE A LA CABECERA (Transición P/P -> A/S) ---
    
    $sqlUpdate = "
        UPDATE $tabla_cabecera
        SET
            status_aprobacion_anulacion = 'S', -- S de Aprobado
            status = 'A', -- A de ANULADO (Estado final del documento)
            usuario_aprobacion_anulacion = :usuarioAprobacion,
            fecha_aprobacion_anulacion = :fechaAprobacion
        WHERE Code = :code AND status = 'P' -- Seguridad: solo si está Pendiente
    ";

    $stmtUpdate = $pdo->prepare($sqlUpdate);
    $ejecutado = $stmtUpdate->execute([
        ':usuarioAprobacion'     => $usernameAprobacion, 
        ':fechaAprobacion'       => $fecha,
        ':code'                  => $code
    ]);

    if ($ejecutado && $stmtUpdate->rowCount() > 0) {

        // --- 6. REGISTRO DE AUDITORÍA (LOGS) ---

        // LOG 1: Cambio de status principal (P -> A)
        $log('status', $oldStatus, 'A', 'Anulación final del documento.');

        // LOG 2: Cambio de status_aprobacion_anulacion (P -> S)
        $log('status_aprobacion_anulacion', $oldStatusAprobacion, 'S', 'Aprobación final por supervisor.');

        // FIN DE LA TRANSACCIÓN
        $pdo->commit();
        echo "0-||-Solicitud de anulación aprobada con éxito. Documento $code ANULADO.";

    } else {
        $pdo->rollBack();
        echo "1-||-No se pudo aprobar el registro. Posiblemente el estado ya cambió.";
    }

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "1-||-Error en el procesamiento: " . $e->getMessage();
}
exit;
?>