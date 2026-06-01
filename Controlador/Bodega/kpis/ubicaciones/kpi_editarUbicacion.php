<?php

require_once __DIR__ . '/../../../../Config/db_pruebas.php';
header('Content-Type: application/json');
$response = [
    'success' => false,
    'message' => ''
];


try {

    $id             = $_POST['id'] ?? '';
    $nombre_ubicacion   = $_POST['nom_ubicacion'] ?? '';
    $status         = $_POST['status'] ?? '';

    // Validaciones
    if(empty($id)){
        throw new Exception('El ID es obligatorio');
    }

    if(empty($nombre_ubicacion)){
        throw new Exception('El nombre del ubicacion es obligatorio');
    }

    // Consulta UPDATE
    $sql = "UPDATE bodega_kpis_ubicaciones
            SET 
                nombre= :nombre_ubicacion,
                status = :status
            WHERE 
                id = :id";

    $stmt = $PDOconnection->prepare($sql);

    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':nombre_ubicacion', $nombre_ubicacion);
    $stmt->bindParam(':status', $status);

    if($stmt->execute()){

        $response['success'] = true;
        $response['message'] = 'Ubicación actualizada correctamente';

    }else{

        throw new Exception('No se pudo actualizarla ubucación');
    }

} catch (Exception $e) {

    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);