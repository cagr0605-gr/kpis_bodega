<?php

require_once __DIR__ . '/../../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$NombreUbicacion = trim($_POST['NombreUbicacion'] ?? '');

if(empty($NombreUbicacion)){

    echo json_encode([
        'success' => false,
        'message' => 'Recuerda seleccionar una ubicación para guardar'
    ]);

    exit();
}

try {

    // VALIDAR SI YA EXISTE
    $queryValidar = '
        SELECT COUNT(*) AS total
        FROM bodega_kpis_ubicaciones
        WHERE nombre = :nom
    ';

    $stmtValidar = $PDOconnection->prepare($queryValidar);

    $stmtValidar->execute([
        ':nom' => $NombreUbicacion
    ]);

    $existe = $stmtValidar->fetch(PDO::FETCH_OBJ);

    if($existe->total > 0){

        echo json_encode([
            'success' => false,
            'message' => 'La ubicación ya existe'
        ]);

        exit();
    }

    // INSERTAR
    $query = '
        INSERT INTO bodega_kpis_ubicaciones (nombre, status)
        VALUES (:nom, :status)
    ';

    $stmnt = $PDOconnection->prepare($query);

    $resultado = $stmnt->execute([
        ':nom'    => $NombreUbicacion,
        ':status' => 1
    ]);

    $response = [
        'success' => $resultado,
        'message' => $resultado
            ? 'Ubicación creada correctamente'
            : 'No se pudo crear la ubicación',

        'data' => [
            'nombre' => $NombreUbicacion
        ]
    ];

} catch (PDOException $e) {

    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);

?>