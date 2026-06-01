<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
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

.tlink8.disabled {
    pointer-events: none;
    opacity: 0.65;
    cursor: not-allowed;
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

$permisosid = "'1','275'";
include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
$permisoAnular = $permisos > 0;

$whereConsulta = "";
$condiciones = [];
$estado = "";
$colspan = $permisoAnular ? "9" : "8";

if (!empty($_POST['fechaInicio']) && !empty($_POST['fechaFin'])) {
    $fechaInicio = $_POST['fechaInicio'];
    $fechaFin = $_POST['fechaFin'];
    $condiciones[] = "date(T1.Fecha) BETWEEN '$fechaInicio' AND '$fechaFin'";
}

if (!empty($_POST['nFactura'])) {
    $nFactura = $_POST['nFactura'];
    $condiciones[] = "T1.id IN (SELECT DISTINCT T4.id FROM bapus_entradas_cabecera T4 INNER JOIN bapus_entradas_detalle T3 ON T4.id = T3.id_cabecera INNER JOIN bapus_salidas_detalle T2 ON T3.id = T2.id_entrada_detalle WHERE T2.id_salida = T1.id AND (T4.DocNum LIKE '%$nFactura%' OR T4.U_SECUENCIA LIKE '%$nFactura%'))";
}

if (!empty($_POST['referencia'])) {
    $referencia = $_POST['referencia'];
    $condiciones[] = "T1.id IN (SELECT T2.id_salida FROM bapus_salidas_detalle T2 INNER JOIN bapus_entradas_detalle T3 ON T2.id_entrada_detalle = T3.id WHERE T3.id_referencia = '$referencia')";
}

if (!empty($_POST['grupo'])) {
    $grupo = $_POST['grupo'];
    $condiciones[] = "T1.id IN (SELECT T2.id_salida FROM bapus_salidas_detalle T2 INNER JOIN bapus_entradas_detalle T3 ON T2.id_entrada_detalle = T3.id WHERE T3.id_grupo = '$grupo')";
}

if (!empty($_POST['valorEstado'])) {
    $valorEstado = $_POST['valorEstado'];
    if ($valorEstado !== "T") {
        $condiciones[] = "T1.status = '$valorEstado'";
    }
}

if (count($condiciones) > 0) {
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}

$sql = "SELECT
            T1.id,
            T1.Fecha,
            T1.username,
            T1.comentario_salida,
            T1.Nombre_recibe,
            T1.Cedula_recibe,
            T1.Nombre_proveedor,
            T1.Codigo_proveedor,
            T1.status
        FROM bapus_salidas_cabecera AS T1
        $whereConsulta
        ORDER BY T1.id DESC
        LIMIT $offset,$per_page;";

$d0 = $ObjConn->QueryAll($sql);

$sql = "SELECT
            T1.id
        FROM bapus_salidas_cabecera AS T1
        $whereConsulta";

$d1 = $ObjConn->QueryAll($sql);

$numrows = count($d1);
$total_pages = ceil($numrows / $per_page);
?>

<div class="table-responsive table-scroll mt-2" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
        style="white-space: nowrap; overflow-x: auto;">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" scope="col">#</th>
                <th class="text-center" scope="col">F. Salida</th>
                <th class="text-center" scope="col">Usuario</th>
                <th class="text-center" scope="col">Recibe</th>
                <th class="text-center" scope="col">Proveedor</th>
                <th class="text-center" scope="col">Estado</th>
                <th class="text-center" scope="col">Detalle</th>
                <?php if ($permisoAnular): ?>
                <th class="text-center" scope="col">Anular</th>
                <?php endif; ?>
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
            <tr class="NumFilas" id="Salida<?php echo $fila->id ?>">
                <td name="id"><?php echo $fila->id ?></td>
                <td name="fecha"><?php echo date("Y-m-d", strtotime($fila->Fecha)) ?></td>
                <td name="username"><?php echo strtoupper($fila->username) ?></td>
                <td name="recibe"><?php echo strtoupper($fila->Nombre_recibe) ?></td>
                <td name="proveedor"><?php echo $fila->Nombre_proveedor ?></td>
                <?php
                    if ($fila->status == "P") {
                        $estado = "Pendiente Contabilidad";
                    } elseif ($fila->status == "C") {
                        $estado = "Cerrado";
                    } elseif ($fila->status == "A") {
                        $estado = "Anulado";
                    } else {
                        $estado = $fila->status;
                    }
                ?>
                <td name="status"><?php echo strtoupper($estado) ?></td>
                <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_Ver" data-idsalida="<?php echo $fila->id; ?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-eye"></i>
                    </a>
                </td>
                <?php if ($permisoAnular): ?>
                <td class="text-center">
                    <?php
                    $anularDisabled = ($fila->status !== 'P') ? ' disabled tabindex="-1"' : '';
                    ?>
                    <a class="tlink8 btnAnular<?php echo $anularDisabled ?>" href="#" title="Anular Salida" data-idsalida="<?php echo $fila->id; ?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-circle-xmark"></i>
                    </a>
                </td>
                <?php endif; ?>
                <td class="text-center">
                    <a class="tlink8" href="Controlador/Bodega/bapus/salidas/PdfSalidas.php?id=<?php echo $fila->id; ?>" target="_blank" title="Generar PDF">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-file-pdf text-danger"></i>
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
