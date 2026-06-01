<?php
header('Content-Type: application/json');
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


if (!isset($_POST['itemCodes']) || !is_array($_POST['itemCodes'])) {
    echo json_encode([]);
    exit;
}

$itemCodes = $_POST['itemCodes'];

//hasta aqui esta imprimiendo todo bien

// placeholders (?, ?, ?)
$placeholders = implode(',', array_fill(0, count($itemCodes), '?'));

$sql = "
    SELECT 
        ItemCode,
        ubicacion
    FROM inventariobodegadetalle
    WHERE ItemCode IN ($placeholders)
    AND ubicacion <> 'NA'
";


$pdo = $PDOconnection;
$stmt = $pdo->prepare($sql);
$stmt->execute(array_values($itemCodes));

$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
// print_r($resultado);
// exit();

$respuesta = [];
foreach ($resultado as $row) {
    $respuesta[$row['ItemCode']] = $row['ubicacion'];
}

echo json_encode($respuesta);
?>