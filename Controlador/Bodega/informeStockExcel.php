<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

set_time_limit(180);
ini_set('memory_limit', '-1');

require "../../Librerias/vendor/autoload.php";
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$where = $where2 = "";
$order = "";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$condiciones = [];
$condiciones[] = "T1.status <> 'A'";

// Procesamiento de filtros para el WHERE
if (!empty($_POST['CardCode']))  $condiciones[]  =  "T1.CardCode = '".$_POST['CardCode']."'";
if (!empty($_POST['ItemCode']))  $condiciones[]  =  "T2.ItemCode = '".$_POST['ItemCode']."'";
if (!empty($_POST['SlpCode']))   $condiciones[]  =  "T1.SlpCode = '" .$_POST['SlpCode']."'";
if (!empty($_POST['WhsCode']))   $condiciones[]  =  "T2.WhsCode = '" .$_POST['WhsCode']."'";
if (!empty($_POST['nFactura']))  $condiciones[]  =  "T1.DocNum LIKE '%".$_POST['nFactura']."%' OR T1.U_SECUENCIA LIKE '%".$_POST['nFactura']."%'";

if (count($condiciones) > 0) { 
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}

// 1. CONSULTA DE DATOS CON TU ESTRUCTURA SOLICITADA
$sql = "SELECT
            T1.U_SECUENCIA,
            T1.DocDate,
            T2.ItemCode,
            T2.Dscription,
            T1.SlpName,
            T1.CardCode,
            T1.CardName,
            ((T2.Quantity - T2.cant_salida) * T2.Price) AS Total_Linea,
            T2.ubicacion,
            (T2.Quantity - T2.cant_salida) AS Total_unidades,
            T2.Price,
            (DATEDIFF(NOW(), T1.DocDate)) AS Dias_Antiguedad
        FROM 
            inventariobodega AS T1
        INNER JOIN 
            inventariobodegadetalle AS T2 
                ON T1.Code = T2.Code
        $whereConsulta" . 
        (empty($whereConsulta) ? "WHERE " : "AND ") . " (T2.Quantity - T2.cant_salida) > 0";

$d0 = $ObjConn->QueryAll($sql);

$fila = 2;
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

foreach (range('A', 'K') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}
$sheet->setCellValue('A1', 'Factura');
$sheet->setCellValue('B1', 'Fecha Factura');
$sheet->setCellValue('C1', 'Codigo');
$sheet->setCellValue('D1', 'Descripcion');
$sheet->setCellValue('E1', 'Vendedor');
$sheet->setCellValue('F1', 'Cod. Cliente');
$sheet->setCellValue('G1', 'Nombre Cliente');
$sheet->setCellValue('H1', 'ubicacion');
$sheet->setCellValue('I1', 'Dias Antiguedad');
$sheet->setCellValue('J1', 'Valor');
$sheet->setCellValue('K1', 'Stock Principal');

foreach ($d0 as $fila1) {
    $sheet->setCellValue("A$fila", $fila1->U_SECUENCIA);
    $sheet->setCellValue("B$fila", $fila1->DocDate);
    $sheet->setCellValue("C$fila", $fila1->ItemCode);
    $sheet->setCellValue("D$fila", $fila1->Dscription);
    $sheet->setCellValue("E$fila", $fila1->SlpName);
    $sheet->setCellValue("F$fila", $fila1->CardCode);
    $sheet->setCellValue("G$fila", $fila1->CardName);
    $sheet->setCellValue("H$fila", $fila1->ubicacion);
    $sheet->setCellValue("I$fila", $fila1->Dias_Antiguedad);
    $sheet->setCellValue("J$fila", $fila1->Total_Linea);
    $sheet->getStyle("J$fila")
        ->getNumberFormat()
        ->setFormatCode("_(\"$\"* #,##0.00_);_(\"$\"* \(#,##0.00\);_(\"$\"* \"-\"??_);_(@_)");
     $sheet->setCellValue("K$fila", $fila1->Total_unidades);
     $fila++;
}

$writer = new Xlsx($spreadsheet);
$fileName = "stock_bodega_terceros.xlsx";

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . urlencode($fileName) . '"');
$writer->save('php://output');
exit;

?>

<script>
$(document).ready(function () {
    $('#btnEnviar').click(function () {
        $('#consulta').submit();
    });
});
</script>