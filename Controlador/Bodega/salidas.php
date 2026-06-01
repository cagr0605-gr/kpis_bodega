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
include '../../CommonFunctions.php';
include '../../paginacion.php';

$whereConsulta = "";
$innerJoin = "";
$condiciones = [];
$estado="";
$Tipo="tpi";

$permisosid2="'228'";
include '../../permisos/permisosv4.php';

$permisosidv5="'229'";
include '../../permisos/permisosv5.php';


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

//obtener el valor de estado enviado por ajax
if(!empty($_POST['estado'])){
    $valorEstado = $_POST['estado'];
    if ($valorEstado !== "T"){
        $condiciones[] = "T1.status = '$valorEstado'";
    }
}


if (!empty($_POST['ItemCode'])) {
    $ItemCode =  $_POST['ItemCode'];
    $innerJoin = "INNER JOIN inventariobodegasalidasdetalle AS T2 ON T1.Code = T2.Code_salida";
    $condiciones[] = "T2.ItemCode = '$ItemCode'";
}

if (count($condiciones) > 0) { 
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}

$sql = "SELECT DISTINCT
        T1.Code,
        T1.Code_entrada,
        T1.DocNum,
        T1.U_SECUENCIA,
        T1.Fecha,
        T1.Username,
        T1.Comentario_salida,
        T1.CardCode,
        T1.CardName,
        T1.Recibe_nombre,
        T1.Recibe_documento,
        T1.placa,
        T1.status
    FROM inventariobodegasalidas AS T1
    $innerJoin
    $whereConsulta
    ORDER BY T1.Code DESC
    
    LIMIT $offset,$per_page;";
$d0 = $ObjConn->QueryAll($sql);


$sql = "SELECT
        T1.Code
    FROM 
        inventariobodegasalidas AS T1
    INNER JOIN 
       inventariobodegasalidasdetalle AS T2 
            ON T1.Code = T2.Code_salida
    $whereConsulta
    GROUP BY 
        T1.Code,
        T1.Code_entrada,
        T1.DocNum,
        T1.U_SECUENCIA,
        T1.Fecha,
        T1.Comentario_salida,
        T1.CardCode,
        T1.CardName,
        T1.Recibe_nombre,
        T1.Recibe_documento,
        T1.placa,
        T1.status";
        
$d1 = $ObjConn->QueryAll($sql);

$numrows = count($d1);

$total_pages = ceil($numrows / $per_page);
?>

<div class="table-responsive table-scroll" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
        style="white-space: nowrap; overflow-x: auto;">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" scope="col"># Salida</th>
                <th class="text-center" scope="col"># Factura</th>
                <th class="text-center" scope="col">Fecha Salida</th>
                <th class="text-center" scope="col">Código Cliente</th>
                <th class="text-center" scope="col">Nombre Cliente</th>
                <th class="text-center" scope="col">Usuario</th>
                <th class="text-center" scope="col">Estado</th>
                <th class="text-center" scope="col">Detalle</th>
                <th class="text-center" scope="col">Anular</th>
                <th class="text-center" scope="col">PDF</th>
            </tr>
        </thead>
        <tbody class="buscar">
            <?php if (is_array($d0) && count($d0) > 0): ?>
            <?php 
            $finales = 0;
            foreach ($d0 as $fila): 
            $finales++;
            ?>
            <tr class="NumFilas" id="Articulo<?php echo $fila->Code?>">
                <td name="DocNum"><?php echo $fila->Code?></td>
                <td name="DocNum"><?php echo $fila->U_SECUENCIA ?></td>
                <td name="fecha"><?php echo date("Y-m-d",strtotime($fila->Fecha))?></td>
                <td name="CardCode"><?php echo $fila->CardCode ?></td>
                <td name="CardName"><?php echo $fila->CardName ?></td>
                <td name="username"><?php echo strtoupper($fila->Username) ?></td>
                 <?php
                    if ($fila->status == "O"){
                        $estado = "OPERATIVO";
                    }elseif ($fila->status == "A"){
                        $estado = "ANULADO";
                    }
                ?>
                <td name="CardCName"><?php echo strtoupper($estado) ?></td>
                <?php 
                        if ($fila->status  == "A"){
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
                <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_VerSalida"  data-code="<?php echo $fila->Code;?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-eye"></i>
                    </a>
                </td>
                <td class="text-center">
                    <a class="tlink8<?php echo $disabled_attrs; ?>" data-bs-toggle="modal" data-bs-target="#M_AnulacionSalida"  data-codentrada="<?php echo $fila->Code_entrada;?>" data-code="<?php echo $fila->Code;?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-circle-xmark"></i>
                    </a>
                </td>
                <!-- boton de ver pdf-->
                <td class="text-center">
                    <a class="tlink8" href="Controlador/Bodega/salidapdf.php?code=<?php echo $fila->Code;?>" target="_blank" title="Generar PDF">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-file-pdf text-danger"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach ?>
            <tr>
                <td colspan='10' style="padding-top: 10px !important">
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
                <td colspan="10" class="text-center">No se encontraron resultados.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

