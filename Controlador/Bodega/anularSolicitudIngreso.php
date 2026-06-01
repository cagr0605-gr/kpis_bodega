<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
//obtener el username de la cookie
$usuarioAnulacion = $_COOKIE['loginv2'];
date_default_timezone_set('America/Bogota');
$fechaAnulacion = date('Y-m-d H:i:s');


// Obtener valores enviados por POST
$code          = $_POST['code'] ?? null;
$observaciones = $_POST['observaciones'] ?? null;


$tabla_cabecera = "inventariobodegasol";
$tabla_detalle = "inventariobodegadetallesol";

// Validación mínima
if (!$code || !$observaciones) {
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
            Code =:code";

$pdo = $PDOconnection;

$stmt = $pdo->prepare($sql);

$actualizacionExitosa = $stmt->execute([
    ':fechaAnulacion'         => $fechaAnulacion,
    ':usuarioAnulacion'       => $usuarioAnulacion,
    ':observaciones'          => $observaciones,
    ':status'                 => "A",
    ':code'                   => $code
]);


if ($actualizacionExitosa) {
    // --------------------------------------------------------------------------
    // 2. INSERTAR EN LA TABLA DE LOG (Trazabilidad Maestra)
    // --------------------------------------------------------------------------
    $sqlLog = "INSERT INTO inventario_log_modificaciones 
               (
                fecha_modificacion, 
                usuario_id, 
                tabla_nombre, 
                registro_id, 
                tipo_operacion, 
                nombre_campo, 
                valor_anterior, 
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
                'status', 
                'O', 
                'A', 
                :obs)";
    
    $stmtLog = $pdo->prepare($sqlLog);
    $stmtLog->execute([
        ':fecha'  => $fechaAnulacion,
        ':user'   => $usuarioAnulacion,
        ':tabla'  => $tabla_cabecera,
        ':reg_id' => $code,
        ':obs'    => "Anulación de solicitud. Motivo: " . $observaciones
    ]);
    // Respuesta esperada: "0-||-Se anuló correctamente"
    echo "0-||-Se anuló la solicitud de ingreso correctamente";
} else {
    // Respuesta esperada: "1-||-Error al actualizar el registro"
    echo "1-||-Error al anular la solicitud de ingreso comuniquese con el administrador el registro";
}
exit;
?>