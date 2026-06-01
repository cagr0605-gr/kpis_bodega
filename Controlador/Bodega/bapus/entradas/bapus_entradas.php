<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
<!-- <link href="css/RNDC/EstilosRNDC.css" rel="stylesheet" /> -->
<link href="css/estilos/btnoption.css" rel="stylesheet" />
<style>
.input-tabla {
    width: 100%;
    text-align: right;
    border: none;
    background-color: transparent;
    font-size: 14px;
    padding: 2px 6px;
    box-sizing: border-box;
    color: #212529;
}

.input-tabla:focus {
    outline: none;
    background-color: #f3f6ff;
    /* Un leve color al enfocar */
    border-radius: 4px;
}

td.text-end {
    vertical-align: middle;
}

table tr td {
    padding: 0 2px 0 2px !important;
    font-size: 8.5pt !important;
}

table tr th {
    padding: 0.3rem !important;
    font-size: 9pt !important;
}

/* CSS Adicional para desactivar el boton de anular cuando ya está anulada el registro */
.tlink8.disabled {
    pointer-events: none; /* Desactiva el click */
    opacity: 0.65;        /* Lo hace ver atenuado */
    cursor: not-allowed;  /* Cambia el cursor */
}

.table-hover tbody tr:hover td,
.table-hover tbody tr:hover th {
    background-color: #FFF757;
}
</style>
<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
include '../../../../CommonFunctions.php';
include '../../../../paginacion.php';

$whereConsulta = "";
$innerJoin = "";
$condiciones = [];
$estado="";
$Tipo = "tso";
$colspan = "11";

$usarDetalle = false;


if (!empty($_POST['fechaInicio']) && !empty($_POST['fechaFin'])) {
    $fechaInicio = $_POST['fechaInicio'];
    $fechaFin = $_POST['fechaFin'];
    $condiciones[] = "date(T1.Fecha) BETWEEN '$fechaInicio' AND '$fechaFin'";
}

if (!empty($_POST['nFactura'])) {
    $nFactura = $_POST['nFactura'];
    $condiciones[] = "T1.DocNum LIKE '%$nFactura%' OR T1.U_SECUENCIA LIKE '%$nFactura%'";
}

if (!empty($_POST['referencia'])) {
    $referencia = $_POST['referencia'];
    $usarDetalle = true;
    $condiciones[] = "T2.id_referencia = '$referencia'";
}

//obtener el valor de estado enviado por ajax
if(!empty($_POST['valorEstado'])){
    $valorEstado = $_POST['valorEstado'];
    if ($valorEstado !== "T"){
        $condiciones[] = "T2.status = '$valorEstado'";
    }
}

//obtener el valor de estado enviado por ajax
if(!empty($_POST['grupo'])){
        $grupo = $_POST['grupo'];
        $usarDetalle = true;
        $condiciones[] = "T2.id_grupo = '$grupo'";

}

// if ($usarDetalle) {

//     $innerJoin = "
//         INNER JOIN bapus_entradas_detalle AS T2
//             ON T1.id = T2.id_cabecera
//     ";
// }

if (count($condiciones) > 0) {
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}


$sql = "SELECT DISTINCT
        T1.id as id_cabecera,
        T1.DocEntry,
        T1.DocNum,
        T1.U_SECUENCIA,
        T1.Fecha,
        T1.DocDate,
        T1.CardCode,
        T1.CardName,
        T1.username,
        T2.id as id_detalle,
        T2.referencia_bapu,
        T2.grupo_bapu,
        T2.descuento_bapu,
        T2.ubicacion,
        (T2.cantidadFactura - T2.cant_salida) as stock,
        T2.status
    FROM bapus_entradas_cabecera AS T1
    INNER JOIN bapus_entradas_detalle AS T2
             ON T1.id = T2.id_cabecera
    $whereConsulta
    ORDER BY T1.id DESC
    LIMIT $offset,$per_page;";

$d0 = $ObjConn->QueryAll($sql);


$sql = "SELECT
        T1.id
    FROM
        bapus_entradas_cabecera AS T1
    INNER JOIN
       bapus_entradas_detalle AS T2
            ON T1.id = T2.id_cabecera
    $whereConsulta
    GROUP BY
        T1.id,
        T1.DocEntry,
        T1.SlpName,
        T1.DocNum,
        T1.U_SECUENCIA,
        T1.Fecha,
        T1.DocDate,
        T1.CardCode,
        T1.CardName,
        T1.observaciones,
        T1.username";

$d1 = $ObjConn->QueryAll($sql);

$numrows = count($d1);

$total_pages = ceil($numrows / $per_page);

$permisosid = "'1','272'";
include ($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');

$permisosidv5 = "'1','273'";
include ($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv5.php');
?>

<div class="table-responsive table-scroll mt-2" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
        style="white-space: nowrap; overflow-x: auto;">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" scope="col"># Factura</th>
                <th class="text-center" scope="col">F. Ingreso</th>
                <th class="text-center" scope="col">F. Factura</th>
                <th class="text-center" scope="col">Usuario</th>
                <th class="text-center" scope="col">Rer. BAPU</th>
                <th class="text-center" scope="col">Grupo. BAPU</th>
                <th class="text-center" scope="col">Desc. BAPU</th>
                <th class="text-center" scope="col">Ubicación</th>
                <th class="text-center" scope="col">Estado</th>
                <th class="text-center" scope="col">stock</th>
                <th class="text-center" scope="col">Detalle</th>
                

            </tr>
        </thead>
        <tbody class="buscar">
            <?php if (is_array($d0) && count($d0) > 0): ?>
            <?php
            $finales = 0;
            foreach ($d0 as $fila):
            $finales++;
            ?>
            <tr class="NumFilas" id="Articulo<?php echo $fila->DocEntry ?>">
                <td name="DocNum"><?php echo $fila->U_SECUENCIA?></td>
                <td name="fecha"><?php echo date("Y-m-d",strtotime($fila->Fecha))?></td>
                <td name="fecha"><?php echo $fila->DocDate?></td>
                <td name="username"><?php echo strtoupper($fila->username) ?></td>
                <td name="referencia_bapu"><?php echo strtoupper($fila->referencia_bapu) ?></td>
                <td name="grupo_bapu"><?php echo strtoupper($fila->grupo_bapu) ?></td>
                <td class="text-end" name="descuento_bapu"><?php echo number_format($fila->descuento_bapu,2) ?></td>
                <td name="descuento_bapu"><?php echo strtoupper($fila->ubicacion) ?></td>
                <?php
                    if ($fila->status == "O"){
                        $estado = "En Bodega";
                    }elseif ($fila->status == "C"){
                        $estado = "Cerrado";
                    }elseif($fila->status == "S"){
                        $estado = "Salida";
                    }
                ?>
                <td name="status"><?php echo strtoupper($estado) ?></td>
                <td class="text-end" name="stock"><?php echo strtoupper($fila->stock) ?></td>
                
                <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_Ver"  
                        data-idcabecera="<?php echo $fila->id_cabecera;?>"
                        data-iddetalle="<?php echo $fila->id_detalle;?>">
                            <i style="font-size: 11pt !important;" class="fa-solid fa-eye"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach ?>
            <tr>
                <td colspan="<?php echo $colspan ?>" style="padding-top: 10px !important">
                    <?php
                    $inicios = $offset + 1;
                    $finales += $inicios - 1;
                    echo "Mostrando $inicios al $finales de $numrows registros";
                    echo paginate($page, $total_pages, $adjacents);
                    ?>
                </td>
            </tr>
            <?php else: ?>
            <tr>
                <td colspan="<?php echo $colspan ?>" class="text-center">No se encontraron resultados.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<script>


</script>