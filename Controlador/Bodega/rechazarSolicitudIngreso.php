<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
// obtener el username de la cookie
$usuarioAutoriza = $_COOKIE['loginv2'];
date_default_timezone_set('America/Bogota');
$fechaRechazo = date('Y-m-d H:i:s');

// Obtener valores enviados por POST
$code          = $_POST['code'] ?? null;
$observaciones = $_POST['observaciones'] ?? null;

$tabla_cabecera = "inventariobodegasol";

// Validación mínima
if (!$code || !$observaciones) {
    echo "1-||-Faltan datos para procesar el rechazo.";
    exit;
}

$pdo = $PDOconnection;

// 1. ACTUALIZAR LA SOLICITUD A ESTADO RECHAZADO (R) Y CERRADO (C)
$sql = "UPDATE $tabla_cabecera 
        SET status_autorizacion_ingreso = :statusAutorizacion,
            fecha_autorizacion_ingreso = :fechaAutorizacion, 
            usuario_autorizacion_ingreso = :usuarioAutorizacion, 
            comentario_autorizacion_ingreso = :comentario,
            status = :status
        WHERE Code = :code";

$stmt = $pdo->prepare($sql);

$actualizacionExitosa = $stmt->execute([
    ':statusAutorizacion' => "R",
    ':fechaAutorizacion'   => $fechaRechazo,
    ':usuarioAutorizacion' => $usuarioAutoriza,
    ':comentario'          => $observaciones,
    ':status'              => "C", // Se cierra porque ya no se puede procesar
    ':code'                => $code
]);

if ($actualizacionExitosa) {
    // --------------------------------------------------------------------------
    // 2. INSERTAR EN LA TABLA DE LOG (Evento de Rechazo)
    // --------------------------------------------------------------------------
    // Registramos específicamente el rechazo en la columna de autorización
    $sqlLog = "INSERT INTO inventario_log_modificaciones 
               (
               fecha_modificacion, 
               usuario_id, 
               tabla_nombre, 
               registro_id, 
               tipo_operacion, 
               nombre_campo, 
               valor_nuevo, 
               comentario
               ) 
               VALUES 
               (
               :fecha, 
               :user, 
               :tabla, 
               :reg_id, 
               'UPDATE', 
               'status_autorizacion_ingreso', 
               'R', 
               :obs
               )";

    $stmtLog = $pdo->prepare($sqlLog);
    $stmtLog->execute([
        ':fecha'  => $fechaRechazo,
        ':user'   => $usuarioAutoriza,
        ':tabla'  => $tabla_cabecera,
        ':reg_id' => $code,
        ':obs'    => "SOLICITUD RECHAZADA. Motivo: " . $observaciones
    ]);

    echo "0-||-Se ha rechazado la solicitud de ingreso correctamente";
} else {
    echo "1-||-Error al rechazar la solicitud de ingreso, comuníquese con el administrador";
}
exit;
?>