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

.texto-col{
    max-width:200px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

</style>

<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
include '../../CommonFunctions.php';
include '../../paginacion.php'; 

$condiciones = [];
$condiciones[] = "T1.status <> 'A'";

$permisosid = "'1','239'";
include '../../permisos/permisosv2.php';


// Procesamiento de filtros para el WHERE

if (!empty($_POST['CardCode']))  $condiciones[]  =  "T1.CardCode = '".$_POST['CardCode']."'";
if (!empty($_POST['ItemCode']))  $condiciones[]  =  "T2.ItemCode = '".$_POST['ItemCode']."'";
if (!empty($_POST['SlpCode']))   $condiciones[]  =  "T1.SlpCode = '" .$_POST['SlpCode']."'";
if (!empty($_POST['WhsCode']))   $condiciones[]  =  "T2.WhsCode = '" .$_POST['WhsCode']."'";
if (!empty($_POST['nFactura']))  $condiciones[]  =  "(T1.DocNum LIKE '%".$_POST['nFactura']."%' OR T1.U_SECUENCIA LIKE '%".$_POST['nFactura']."%')";



$stock = $_POST['stock'] ?? NULL;


if (!empty($_POST['fechaInicio']) && !empty($_POST['fechaFin'])) {
    $fechaInicio = $_POST['fechaInicio'];
    $fechaFin    = $_POST['fechaFin'];
    $condiciones[] = "date(T1.DocDate) BETWEEN '$fechaInicio' AND '$fechaFin'";
} elseif (!empty($_POST['fechaInicio'])) {
    $fechaInicio = $_POST['fechaInicio'];
    $condiciones[] = "date(T1.DocDate) >= '$fechaInicio'";
} elseif (!empty($_POST['fechaFin'])) {
    $fechaFin = $_POST['fechaFin'];
    $condiciones[] = "date(T1.DocDate) <= '$fechaFin'";
}

if ($stock == "sinStock"){
    $condiciones[]  =  "(T2.Quantity - T2.cant_salida) = 0";

}elseif($stock == "conStock"){
    $condiciones[]  =  "(T2.Quantity - T2.cant_salida) > 0";
}

if (count($condiciones) > 0) { 
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}


$sql = "SELECT
            T2.DocEntry,
            T1.Fecha,
            T2.ItemCode,
            T2.Dscription,
            T1.SlpName,
            T1.CardCode,
            T1.CardName,
            T1.U_SECUENCIA,
            ((T2.Quantity - T2.cant_salida) * T2.Price) AS Total_Linea,
            T2.ubicacion,
            (T2.Quantity - T2.cant_salida) AS Total_unidades,
            T2.Price,
            (DATEDIFF(NOW(), T1.DocDate)) AS Dias_Antiguedad
        FROM inventariobodega AS T1
        INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
        $whereConsulta
        LIMIT $offset, $per_page";

$d0 = $ObjConn->QueryAll($sql);

// 2. CONSULTA DE CONTEO 
$sqlCount = "SELECT COUNT(*) AS total_filas
             FROM (
                SELECT 1 
                FROM inventariobodega AS T1
                INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
                $whereConsulta
             ) AS SubqueryAlias";

$d1 = $ObjConn->QueryAll($sqlCount);
$numrows = (is_array($d1) && count($d1) > 0) ? $d1[0]->total_filas : 0;
$total_pages = ceil($numrows / $per_page);
?>
<?php if (isset($_GET['mensaje']) && trim($_GET['mensaje']) !== ''): ?>
    <div id="alerta" class="alert custom-alert alert-dismissible fade show" role="alert">
        <strong>¡Atención! </strong><?php echo htmlspecialchars($_GET['mensaje'], ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>
<div class="table-responsive table-scroll" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table">
        <thead class="thead-primary">
            <tr>
                <th class="text-center">Fecha Entrada</th>
                <th class="text-center">Factura</th>
                <th class="text-center" style="width: 100px;">Código</th>
                <th class="text-center" style="width: ">Descripción</th>
                <th class="text-center">Vendedor</th>
                <th class="text-center">Cod. Cliente</th>
                <th class="text-center">Nombre Cliente</th>
                <th class="text-center">Ubicación</th>
                <th class="text-center">Días Antig.</th>
                <th class="text-center">Valor</th>
                <th class="text-center" style="width: 80px;">Cantidad</th>
            </tr>
        </thead>
        <tbody class="buscar">
            <?php if (is_array($d0) && count($d0) > 0): ?>
                <?php 
                $contadorPágina = 0;
                foreach ($d0 as $fila): 
                    $contadorPágina++;
                ?>
                <tr class="NumFilas">
                    <td><?php echo date("Y-m-d",strtotime($fila->Fecha)); ?></td>
                    <td><?php echo $fila->U_SECUENCIA; ?></td>
                    <td><?php echo $fila->ItemCode; ?></td>
                    <td class="texto-col">
                        <span class="tooltip-bs" title="<?php echo $fila->Dscription; ?>">
                            <?php echo $fila->Dscription; ?>
                        </span>
                    </td>
                    <td><?php echo $fila->SlpName; ?></td>
                    <td><?php echo $fila->CardCode; ?></td>
                    <td><?php echo $fila->CardName; ?></td>
                    <td class="text-center"><?php echo $fila->ubicacion . " "; ?>
                        <?php  if ($permisos>0): ?>
                            <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_EditarUbicacion" data-docentry="<?php echo $fila->DocEntry;?>" data-ubicacion="<?php echo $fila->ubicacion; ?>">
                            <i style="font-size: 11pt !important;" class="fa-solid fa-pen"></i>
                        <?php endif ?>
                    </a>
                    </td>
                    <td class="text-center"><?php echo $fila->Dias_Antiguedad; ?></td>
                    <td class="text-end"><?php echo number_format($fila->Total_Linea, 2, ',', '.'); ?></td>
                    <td class="text-end">
                        <?php echo number_format($fila->Total_unidades, 2, ',', '.'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr>

                </tr>
                <tr>
                    <td colspan="11" class="bg-white" style="padding: 10px !important;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="small text-muted">
                                <?php
                                $inicios = $offset + 1;
                                $finales = $offset + $contadorPágina;
                                echo "Mostrando $inicios al $finales de $numrows registros";
                                ?>
                            </div>
                            <div class="pagination-wrapper">
                                <?php echo paginate($page, $total_pages, $adjacents); ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="11" class="text-center p-4">No se encontraron resultados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el))



    //mensaje de alerta
// Animación de salida al cerrar 
const alertEl = document.getElementById('alerta');

if (alertEl) { // ✅ solo si existe la alerta
    const closeBtn = alertEl.querySelector('.btn-close');

    // Animación al cerrar manualmente
    closeBtn.addEventListener('click', () => {
        alertEl.style.animation = 'slideOut 0.4s forwards';
        setTimeout(() => alertEl.remove(), 1000);
    });

    // Ocultar automáticamente después de 6 segundos
    setTimeout(() => {
        alertEl.style.animation = 'slideOut 0.4s forwards';
        setTimeout(() => alertEl.remove(), 1000);
    }, 6000);
}


// --- Eliminar solo el parámetro "mensaje" de la URL ---
document.addEventListener("DOMContentLoaded", () => {
    const url = new URL(window.location.href);

    if (url.searchParams.has('mensaje')) {
        // Quita solo el parámetro "mensaje"
        url.searchParams.delete('mensaje');

        // Actualiza la URL sin recargar la página
        window.history.replaceState({}, document.title, url.toString());
    }
});
</script>
</script>