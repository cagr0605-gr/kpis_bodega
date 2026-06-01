<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


$docentry = $_POST['docentry'] ?? NULL;
$ubicacion = $_POST['Ubicacion'] ?? NULL;

$q = $PDOconnection->prepare("UPDATE inventariobodegadetalle SET ubicacion=? WHERE DocEntry=?");
$q->execute([$ubicacion,$docentry]);

if($q->rowCount()>0){
    echo "0-||-Se actualizó la ubicación correctamente";
}else{
    echo "1-||-No se realizó ningún cambio (mismo valor)";
}

