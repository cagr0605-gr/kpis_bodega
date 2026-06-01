<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
//obtener el username de la cookie
$usuarioAnulacion = $_COOKIE['loginv2'];
date_default_timezone_set('America/Bogota');
$fechaAnulacion = date('Y-m-d H:i:s');


// Obtener valores enviados por POST
$id          = $_POST['id'] ?? null;
$observaciones = $_POST['observaciones'] ?? null;


$tabla_cabecera = "bapus_solicitudes_cabecera";
$tabla_detalle = "bapus_solocitudes_detalle";

// Validación mínima
if (!$id || !$observaciones) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        "status"  => "error",
        "mensaje" => "Faltan datos para procesar la anulación."
    ]);
    exit;
}

$sql= "UPDATE 
            $tabla_cabecera 
        SET 
            fecha_anulacion=:fechaAnulacion, 
            usuario_anulacion=:usuarioAnulacion, 
            comentario_anulacion=:observaciones,
            status =:status
        WHERE 
            id =:id";

$pdo = $PDOconnection;

$stmt = $pdo->prepare($sql);

$actualizacionExitosa = $stmt->execute([
    ':fechaAnulacion'         => $fechaAnulacion,
    ':usuarioAnulacion'       => $usuarioAnulacion,
    ':observaciones'          => $observaciones,
    ':status'                 => "A",
    ':id'                     => $id
]);

if ($actualizacionExitosa) {
    // Respuesta esperada: "0-||-Se anuló correctamente"
    echo "0-||-Se anuló la solicitud de ingreso correctamente";
} else {
    // Respuesta esperada: "1-||-Error al actualizar el registro"
    echo "1-||-Error al anular la solicitud de ingreso comuniquese con el administrador el registro";
}
exit;
?>