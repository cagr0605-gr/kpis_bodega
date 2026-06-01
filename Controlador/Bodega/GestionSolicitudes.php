<?php

;
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
include '../../CommonFunctions.php';
include '../../paginacion.php';

$whereConsulta = "";
$innerJoin = "";
$condiciones = [];
$estado="";
$Tipo = "tso";
$colspan = "16";


if (!empty($_POST['CardCode'])) {
    $CardCode = $_POST['CardCode'];
    $condiciones[] = "T1.CardCode = '$CardCode'";
}

if (!empty($_POST['fechaInicio']) && !empty($_POST['fechaFin'])) {
    $fechaInicio = $_POST['fechaInicio'];
    $fechaFin = $_POST['fechaFin'];
    $condiciones[] = "date(T1.Fecha) BETWEEN '$fechaInicio' AND '$fechaFin'";
}

if (!empty($_POST['nFactura'])) {
    $nFactura = $_POST['nFactura'];
    $condiciones[] = "T1.DocNum LIKE '%$nFactura%' OR T1.U_SECUENCIA LIKE '%$nFactura%'";
}

if (!empty($_POST['SlpCode'])) {
    $SlpCode = $_POST['SlpCode'];
    $condiciones[] = "T1.SlpCode = '$SlpCode'";
}

//obtener el valor de estado enviado por ajax
if(!empty($_POST['valorEstado'])){
    $valorEstado = $_POST['valorEstado'];
    if ($valorEstado !== "T"){
        $condiciones[] = "T1.status = '$valorEstado'";
    }
}

if (!empty($_POST['ItemCode'])) {
    $ItemCode =  $_POST['ItemCode'];
    $innerJoin = "INNER JOIN inventariobodegadetallesol AS T2 ON T1.Code = T2.Code";
    $condiciones[] = "T2.ItemCode = '$ItemCode'";
}

if (count($condiciones) > 0) { 
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}


$sql = "SELECT DISTINCT
        T1.Code,
        T1.DocEntry,
        T1.SlpName,
        T1.DocNum,
        T1.U_SECUENCIA,
        T1.Fecha,
        T1.DocDate,
        T1.CardCode,
        T1.CardName,
        T1.Email,
        T1.Cellular,
        T1.status, 
        T1.username,
        T1.status_autorizacion_ingreso
    FROM inventariobodegasol AS T1
    $innerJoin
    $whereConsulta
    ORDER BY T1.Code DESC
    
    LIMIT $offset,$per_page;";

$d0 = $ObjConn->QueryAll($sql);


$sql = "SELECT
        T1.Code
    FROM 
        inventariobodegasol AS T1
    INNER JOIN 
       inventariobodegadetallesol AS T2 
            ON T1.Code = T2.Code
    $whereConsulta
    GROUP BY 
        T1.Code,
        T1.DocEntry,
        T1.SlpName,
        T1.DocNum,
        T1.U_SECUENCIA,
        T1.Fecha,
        T1.DocDate,
        T1.CardCode,
        T1.CardName,
        T1.Email,
        T1.Cellular,
        T1.observaciones,
        T1.username,
        T1.status_autorizacion_ingreso";
        
$d1 = $ObjConn->QueryAll($sql);

$numrows = count($d1);

$total_pages = ceil($numrows / $per_page);

$permisosid = "'1','228'";   
include ($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');

$permisosidv5 = "'1','229'";
include ($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv5.php');
?>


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

<div class="table-responsive table-scroll" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
        style="white-space: nowrap; overflow-x: auto;">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" scope="col"># Factura</th>
                <th class="text-center" scope="col">F. Ingreso</th>
                <th class="text-center" scope="col">F. Factura</th>
                <th class="text-center" scope="col">Código Cliente</th>
                <th class="text-center" scope="col">Nombre Cliente</th>
                <th class="text-center" scope="col">Email Cliente</th>
                <th class="text-center" scope="col">Cel. Cliente</th>
                <th class="text-center" scope="col">Vendedor</th>
                <th class="text-center" scope="col">Usuario</th>
                <th class="text-center" scope="col">Estado</th>
                <th class="text-center" scope="col">Detalle</th>
                <?php if ($permisos > '0'): ?>
                    <th class="text-center" scope="col">Anular</th>
                <?php endif; ?>

                <?php if ($permisosv5 > '0'): ?>
                    <th class="text-center" scope="col">Aprobar</th>
                    <th class="text-center" scope="col">Rechazar</th>
                <?php endif; ?>
                <th class="text-center" scope="col">PDF</th>
                <th class="text-center" scope="col">Traza</th>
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
                <td name="CardCode"><?php echo $fila->CardCode ?></td>
                <td name="CardCName"><?php echo $fila->CardName ?></td>
                <td name="Email"><?php echo strtoupper($fila->Email) ?></td>
                <td name="Cellular"><?php echo $fila->Cellular ?></td>
                <td name="SlpName"><?php echo $fila->SlpName ?></td>
                <td name="username"><?php echo strtoupper($fila->username) ?></td>
                <?php
                    if ($fila->status == "O"){
                        $estado = "Abierto";
                    }elseif ($fila->status == "A"){
                        $estado = "Anulado";
                    }elseif($fila->status == "P"){
                        $estado = "Pendiente";
                    }elseif($fila->status == "C"){
                        if(($fila->status_autorizacion_ingreso == "R")){
                            $estado="Cerrado/Rechazado";
                        }else{
                             $estado="Cerrado/Entrada";
                        }
                    }
                ?>
                <td name="CardCName"><?php echo strtoupper($estado) ?></td>
                <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_Ver" data-docentry="<?php echo $fila->DocEntry;?>" data-num="<?php echo $fila->DocNum;?>" data-code="<?php echo $fila->Code;?>" data-tipo="<?php echo $Tipo ?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-eye"></i>
                    </a>
                </td>
                <?php 
                        if ($fila->status  == "A" || $fila->status  == "P" || $fila->status_autorizacion_ingreso == "R" || $fila->status =="C"){
                            // Si se cumple la condición, se añade las clase y atributos para inhabilitar
                            $disabled_attrs = ' disabled tabindex="-1"'; 
                            
                            //Para evitar que se abra el modal
                            $data_toggle = '';
                            $data_target = '';
                        }else {
                            // Si no se cumple la condición, las variable de atributos queda vacia
                            $disabled_attrs = '';
                            $data_toggle = 'data-bs-toggle="modal"';
                            $data_target = 'data-bs-target="#M_Anular"';
                        }
                    ?>


                <?php if ($permisos > '0'): ?>
                    <php $colspan = "14" ?>
                    <td class="text-center">
                        <!-- boton de anular abre modal de anulación-->
                        <a class="tlink8<?php echo $disabled_attrs; ?>" data-bs-toggle="modal" data-bs-target="#M_Anular" data-docentry="<?php echo $fila->DocEntry;?>" data-num="<?php echo $fila->DocNum;?>" data-code="<?php echo $fila->Code;?>" data-tipo="<?php echo $Tipo ?>">
                            <i style="font-size: 11pt !important;" class="fa-solid fa-circle-xmark"></i>
                        </a> 
                    </td>
                <?php endif; ?>


                <?php if ($permisosv5 > '0'): ?>
                    <?php $colspan = "15" ?>
                    <!-- Boton para aprobar la solicitud de ingreso -->
                    <td class="text-center">
                        <a class="tlink8<?php echo $disabled_attrs; ?>" href="index2.php?view=Vista/Bodega/aprobarSolicitudIngreso&code=<?php echo $fila->Code;?>">
                            <i style="font-size: 11pt !important;" class="fa-solid fa-circle-check"></i>
                        </a>
                    </td>
                

                    <!-- Boton para rechazar la solicitud de ingreso -->
                    <td class="text-center">
                        <a class="tlink8<?php echo $disabled_attrs; ?>" data-bs-toggle="modal" data-bs-target="#M_rechazar" data-code="<?php echo $fila->Code;?>">
                            <i style="font-size: 11pt !important;" class="fa-solid fa-square-xmark"></i>
                        </a>
                    </td>
                <?php endif; ?>



                <!-- boton de ver detalle abre modal de ver detalle del ingreso-->
                <td class="text-center">
                    <a class="tlink8" href="Controlador/Bodega/BodegaSolicitudIngresoPdf.php?code=<?php echo $fila->Code; ?>&estado=<?php echo $fila->status ?>" target="_blank" title="Generar PDF">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-file-pdf text-danger"></i>
                    </a>
                </td>
                <!-- boton de ver traza-->
                <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_traza" data-code="<?php echo $fila->Code;?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa fa-list"></i>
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


