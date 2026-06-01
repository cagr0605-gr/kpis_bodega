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

.descripcion-corta{
    max-width: 250px;  /* ajusta ancho */
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

</style>
<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
include '../../CommonFunctions.php';
include '../../paginacion.php'; 

$condiciones = [];

if (!empty($_POST['ItemCode'])) {
    $item = trim($_POST['ItemCode']);
    $item = addslashes($item); // evita romper comillas
    $condiciones[] = "T2.ItemCode LIKE '%$item%'";
}

$whereConsulta = '';
if(count($condiciones) > 0){
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}

$sql = "SELECT 
            T2.ItemCode,
            T2.Dscription,
            SUM(T2.Quantity * T2.Price) AS precio_total,
            (SUM(T2.Quantity * T2.Price)/ SUM(T2.Quantity - T2.cant_salida)) AS precio_unitario,
            SUM(T2.Quantity - T2.cant_salida) AS Total_unidades
        FROM 
            inventariobodega AS T1
        INNER JOIN 
            inventariobodegadetalle AS T2 ON T1.Code = T2.Code
        $whereConsulta
        GROUP BY T2.ItemCode
        ORDER BY T2.ItemCode
        LIMIT $offset, $per_page";

$d0 = $ObjConn->QueryAll($sql);

/* ===== CONTEO PARA PAGINACIÓN ===== */
$sql= "SELECT COUNT(*) AS total_filas
             FROM (
                SELECT 1
                FROM inventariobodega AS T1
                INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
                $whereConsulta
                GROUP BY T2.ItemCode
             ) AS SubqueryAlias";

$d1 = $ObjConn->QueryAll($sql);
$numrows = (is_array($d1) && count($d1) > 0) ? $d1[0]->total_filas : 0;
$total_pages = ceil($numrows / $per_page);

?>

<div class="table-responsive table-scroll mt-2" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" style="width:3%">Código</th>
                <th class="text-center" style="width:40%">Descripcion</th>
                <th class="text-center" style="width:5%">Precio unitario (Promedio)</th>
                <th class="text-center" style="width:3%">Precio total</th>
                <th class="text-center" style="width:3%">Total Unidades</th>
            </tr>
        </thead>

        <tbody>
        <?php if(is_array($d0) && count($d0) > 0): ?>
            <?php 
                $contadorPágina = 0;
                foreach ($d0 as $fila): 
                    $contadorPágina++;
            ?>
                
                <tr>
                    <td class="text-center"><?php echo $fila->ItemCode; ?></td>
                    <td class="descripcion-corta" title="<?php echo $fila->Dscription; ?>">
                        <?php echo $fila->Dscription; ?>
                    </td>
                    <td class="text-end">
                        <?php echo number_format($fila->precio_unitario,2,',','.'); ?>
                    </td>
                    <td class="text-end">
                        <?php echo number_format($fila->precio_total,2,',','.'); ?>
                    </td>
                    <td class="text-end">
                        <?php echo number_format($fila->Total_unidades,2,',','.'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" class="bg-white" style="padding: 10px !important;">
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
                <td colspan="5" class="text-center p-4">
                    No se encontraron resultados
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>