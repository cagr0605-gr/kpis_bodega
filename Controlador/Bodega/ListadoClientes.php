<?php

include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
include '../../CommonFunctions.php';

$where = "1 = 1"; // condición por defecto (si no hay filtros) , para que me funcione el $where, porque si lo dejo solo con AND habrá error
$Tipo = $_GET['Tipo'] ?? null;
if ($Tipo == "tso"){
    $tabla_cabecera = "inventariobodegasol";
    $tabla_detalle = "inventariobodegadetallesol";

}else if($Tipo == "tpi"){
    $tabla_cabecera = "inventariobodega";
    $tabla_detalle = "inventariobodegadetalle";    
}

if (isset($_GET['Dato']) && trim($_GET['Dato']) !== '') {
    $palabras = explode(' ', trim($_GET['Dato']));
    $condiciones = [];

    foreach ($palabras as $descripcion) {
        $descripcion = str_replace(['ñ', 'Ñ'], ['n', 'N'], $descripcion);
        $descripcion = addslashes($descripcion);

        $condiciones[] = "(
            UPPER(T1.CardCode) LIKE UPPER('%" . $descripcion . "%')
            OR UPPER(REPLACE(REPLACE(T1.CardName, 'ñ', 'n'), 'Ñ', 'N')) LIKE UPPER('%" . $descripcion . "%')
        )";
    }

    // Une las condiciones con AND → todas las palabras deben coincidir
    $where .= " AND " . implode(' AND ', $condiciones);
}

$sql = "
    SELECT
        DISTINCT
        T1.CardCode,
        T1.CardName,
        T1.Docnum
    FROM
        $tabla_cabecera AS T1
    WHERE
        $where
    ORDER BY
        T1.CardName,
        T1.CardCode,
        T1.Docnum
";


$d1 = $ObjConn->QueryAll($sql);

$result = [];

foreach ($d1 as $fila){
    $label = str_replace($SearchPattern,"",$fila->CardCode) . ' - ' . str_replace($SearchPattern, "",$fila->CardName);
    $value = $fila->CardCode . '-|-' . $fila->CardName;

    $result[]= ['label'=>$label, 'value'=>$value];
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);

?>