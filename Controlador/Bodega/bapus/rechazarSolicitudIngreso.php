<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


// obtener el username de la cookie
$usuarioAutoriza = $_COOKIE['loginv2'];
date_default_timezone_set('America/Bogota');
$fechaRechazo = date('Y-m-d H:i:s');

// Obtener valores enviados por POST
$id          = $_POST['id'] ?? null;
$observaciones = $_POST['observaciones'] ?? null;

$tabla_cabecera = "bapus_solicitudes_cabecera";

// Validación mínima
if (!$id || !$observaciones) {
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
        WHERE id = :id";

$stmt = $pdo->prepare($sql);

$actualizacionExitosa = $stmt->execute([
    ':statusAutorizacion' => "R",
    ':fechaAutorizacion'   => $fechaRechazo,
    ':usuarioAutorizacion' => $usuarioAutoriza,
    ':comentario'          => $observaciones,
    ':status'              => "C", // Se cierra porque ya no se puede procesar
    ':id'                => $id
]);

if ($actualizacionExitosa) {
    echo "0-||-Se ha rechazado la solicitud de ingreso correctamente";
} else {
    echo "1-||-Error al rechazar la solicitud de ingreso, comuníquese con el administrador";
}
exit;
?>

?>