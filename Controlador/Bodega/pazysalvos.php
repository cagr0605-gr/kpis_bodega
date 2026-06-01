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

/* Estilo para que la flecha sea visible y el cursor indique acción */
.btn-toggle-detail {
    color: #007bff; /* Color del enlace principal */
    cursor: pointer;
    font-size: 11pt !important;
    text-decoration: none; /* Quitar subrayado por defecto */
}
/* Estilo para la fila que contiene el detalle (Sub-fila) */
.collapse-row-detail td {
    border-top: none !important;
}

/* ---------------------------------------------------------------- */
/* ANULACIÓN FORZADA DEL HOVER POR JAVASCRIPT */
/* ---------------------------------------------------------------- */

.table-hover tbody .collapse-row-detail:hover td {
    background-color: #FFFF !important;
}

/* 1. Fija el fondo del encabezado de la sub-tabla (THEAD) a AZUL estático y su color de texto a blanco */
.detalle-factura-content table thead tr th {
    background-color: #0D488E !important; /* El color AZUL que quieres */
    color: white !important; /* Para que el texto sea legible */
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
    $condiciones[] = "T1.DocNum LIKE '%$nFactura%'";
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
    $innerJoin = "INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code";
    $condiciones[] = "T2.ItemCode = '$ItemCode'";
}

if (count($condiciones) > 0) { 
    $whereConsulta = "WHERE " . implode(" AND ", $condiciones);
}
$sql = "SELECT
        T1.Code,
        T1.DocEntry,
        T1.SlpName,
        T1.DocNum,
        T1.Fecha,
        T1.DocDate,
        T1.CardCode,
        T1.CardName,
        T1.Email,
        T1.Cellular,
        T1.status,
        T1.username
    FROM inventariobodega AS T1
    $innerJoin
    $whereConsulta
    GROUP BY 
        T1.DocNum
    ORDER BY T1.Code DESC
    LIMIT $offset,$per_page;";



$d0 = $ObjConn->QueryAll($sql);


$sql = "SELECT
        T1.Code
    FROM 
        inventariobodega AS T1
    INNER JOIN 
       inventariobodegadetalle AS T2 
            ON T1.Code = T2.Code
    $whereConsulta
    GROUP BY 
        T1.Code,
        T1.DocEntry,
        T1.SlpName,
        T1.DocNum,
        T1.Fecha,
        T1.DocDate,
        T1.CardCode,
        T1.CardName,
        T1.Email,
        T1.Cellular,
        T1.observaciones,
        T1.username";
$d1 = $ObjConn->QueryAll($sql);
$numrows = count($d1);
$total_pages = ceil($numrows / $per_page);
?>


<div class="table-responsive table-scroll" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
        style="white-space: nowrap; overflow-x: auto;">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" scope="col"># Factura</th>
                <th class="text-center" scope="col">Fecha Ingreso</th>
                <th class="text-center" scope="col">Fecha Factura</th>
                <th class="text-center" scope="col">Código Cliente</th>
                <th class="text-center" scope="col">Nombre Cliente</th>
                <th class="text-center" scope="col">Email Cliente</th>
                <th class="text-center" scope="col">Celular Cliente</th>
                <th class="text-center" scope="col">Vendedor</th>
                <th class="text-center" scope="col">Detalle</th>
                <th class="text-center" scope="col">PDF</th>
            </tr>
        </thead>
        <tbody class="buscar">
            <?php if (is_array($d0) && count($d0) > 0): ?>
            <?php 
                $finales = 0;
                foreach ($d0 as $fila): 
                $finales++;
                // ID ÚNICO para el Collapse (combinando DocNum y CardCode para evitar duplicados en la paginación)
                $collapseId = 'collapse' . $fila->DocNum . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $fila->CardCode); 
            ?>
            
            <tr class="NumFilas main-data-row" id="Articulo<?php echo $fila->DocEntry ?>">
                <td name="DocNum"><?php echo $fila->DocNum?></td>
                <td name="fecha"><?php echo date("Y-m-d",strtotime($fila->Fecha))?></td>
                <td name="fecha"><?php echo $fila->DocDate?></td>
                <td name="CardCode"><?php echo $fila->CardCode ?></td>
                <td name="CardName"><?php echo $fila->CardName ?></td>
                <td name="Email"><?php echo strtoupper($fila->Email) ?></td>
                <td name="Cellular"><?php echo $fila->Cellular ?></td>
                <td name="SlpName"><?php echo $fila->SlpName ?></td>
                
                <td class="text-center">
                    <a class="btn-toggle-detail" 
                       data-toggle="collapse" 
                       href="#<?php echo $collapseId; ?>" 
                       role="button" 
                       aria-expanded="false" 
                       aria-controls="<?php echo $collapseId; ?>">
                       <i class="fa fa-caret-down"></i> 
                    </a>
                </td>
                
                <td class="text-center">
                    <a class="tlink8" href="Controlador/Bodega/BodegaEntradaPdf.php?code=<?php echo $fila->Code; ?>&estado=<?php echo $fila->status?>" target="_blank" title="Generar PDF">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-file-pdf text-danger"></i>
                    </a>
                </td>
            </tr>

            <tr class="collapse-row-detail">
                <td colspan="10">
                    <div class="collapse" id="<?php echo $collapseId; ?>">
                        <div class="detalle-factura-content pl-3 pr-3 pt-3" 
                             data-docnum="<?php echo $fila->DocNum; ?>"
                             data-cardcode="<?php echo $fila->CardCode; ?>"
                             id="content-<?php echo $collapseId; ?>">
                            
                            <div class="text-center">
                                <i class="fa fa-spinner fa-spin fa-2x text-primary"></i> Cargando Entradas...
                            </div>
                            
                        </div>
                    </div>
                </td>
            </tr>

            <?php endforeach ?>
            <?php else: ?>
            <tr>
                <td colspan="12" class="text-center">No se encontraron resultados.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<script>
$(document).ready(function() {

    // --------------------------------------------------------------------------
    // MANEJADOR ÚNICO DE CLICK: Controla la expansión, el icono y la carga AJAX
    // --------------------------------------------------------------------------
    $('#main-table').on('click', '.btn-toggle-detail', function(e) {
        
        e.preventDefault(); 

        var link = $(this);
        var targetId = link.attr('href'); // e.g., #collapse123_C001
        var icon = link.find('i');
        
        // 1. Control del Toggle y Rotación del Icono
        var isCurrentlyShown = $(targetId).hasClass('show');
        $(targetId).collapse('toggle');
        
        if (isCurrentlyShown) {
            // Si estaba abierto, se cierra -> Icono abajo
            icon.removeClass('fa-caret-up').addClass('fa-caret-down');
        } else {
            // Si estaba cerrado, se abre -> Icono arriba

            icon.removeClass('fa-caret-down').addClass('fa-caret-up');

            // 2. Lógica AJAX (SOLO si se está abriendo)
            
            var collapseId = targetId.substring(1); // Remover el '#'
            var contentDiv = $('#content-' + collapseId);
            
            var docNum = contentDiv.data('docnum');
            var cardCode = contentDiv.data('cardcode');
            
            if (contentDiv.data('loaded')) {
                return;
            }

            console.log(`[DEBUG] AJAX INICIO: Factura ${docNum}, Cliente ${cardCode}`);
            
            $.ajax({
                // RUTA ABSOLUTA (Asegúrate de que esta ruta sea la correcta para tu proyecto)
                url: '/Intranet/Controlador/Bodega/obtener_entradas_factura.php', 
                method: 'GET', // Usar GET (asumiendo que tu PHP espera $_GET)
                data: {
                    docNum: docNum,
                    cardCode: cardCode
                },
                success: function(response) {
                    contentDiv.html(response);
                    contentDiv.data('loaded', true); 
                    console.log("[DEBUG] AJAX ÉXITO: Contenido inyectado.");
                },
                error: function(xhr, status, error) {
                    var errorMsg = `Error AJAX: Status ${xhr.status}`;
                    console.error(errorMsg);
                    contentDiv.html('<div class="alert alert-danger">' + errorMsg + ' Verifique la ruta del archivo.</div>');
                }
            });
        }
    });

    // Desactivamos los listeners de Bootstrap para evitar conflictos
    $('#main-table').off('show.bs.collapse');
    $('#main-table').off('hide.bs.collapse');
    $('#main-table').off('shown.bs.collapse');
    $('#main-table').off('hidden.bs.collapse');

    // --------------------------------------------------------------------------
// CONTROL DE HOVER PARA EXCLUIR FILAS DE DETALLE
// --------------------------------------------------------------------------

// Cuando el mouse entra en la fila del detalle
$('#main-table').on('mouseenter', 'tr.collapse-row-detail', function() {
    // Buscamos la fila de datos anterior (la fila de la factura)
    var $prevRow = $(this).prev('tr.main-data-row'); 
    
    // Si la fila anterior existe, removemos la clase 'hover' que Bootstrap u otro CSS podría añadir
    // Nota: La clase 'hover' no existe, lo que sucede es el pseudo-selector ':hover', 
    // pero algunos frameworks añaden una clase 'hover' para simular. 
    // Para forzar la anulación del :hover, simplemente quitamos el efecto en la fila anterior.
    $prevRow.addClass('force-no-hover'); 
});

// Cuando el mouse sale de la fila del detalle
$('#main-table').on('mouseleave', 'tr.collapse-row-detail', function() {
    var $prevRow = $(this).prev('tr.main-data-row');
    $prevRow.removeClass('force-no-hover');
});

});
</script>