<?php
    include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
    include '../../paginacion.php';

    if(!empty($_POST['page'])){
        $page = $_POST['page'];
    }

    $sql = "SELECT
                Code,
                U_SECUENCIA,
                CardCode,
                CardName,
                fecha_solicitud_anulacion,
                usuario_solicitud_anulacion,
                comentario_solicitud_anulacion
            FROM
                inventariobodega
            WHERE
                status_aprobacion_anulacion='P'
            LIMIT $offset, $per_page";

    $d0 = $ObjConn->QueryAll($sql);


    $sql1 = "SELECT
                Code
            FROM
                inventariobodega
            WHERE
                status_aprobacion_anulacion='P' AND status='P'
        ";

    $d1 = $ObjConn->QueryAll($sql1);
    $numrows = count($d1);
    $total_pages = ceil($numrows/ $per_page);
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

<div class="table-wrapper">
    <div class="table-responsive table-scroll" id="table-scroll">
    <table class='table table-hover table-condensed table-bordered main-table' id="main-table">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" style="width: 7%"># Factura</th>
                <th class="text-center" style="width: 7%">Código Cliente</th>
                <th class="text-center" style="width: 20%">Nombre Cliente</th>
                <th class="text-center" style="width: 10%">Fecha Anulación</th>
                <th class="text-center" style="width: 4%">Usuario Anulación</th>
                <th class="text-center" style="width: 1%">Ver detalle</th>
                <th class="text-center" style="width: 1%">Aprobar</th>
                <th class="text-center" style="width: 1%">Rechazar</th>
            </tr>
        </thead>
        <tbody class="buscar">
    <?php if (is_array($d0) && count($d0) > 0): ?>
        <?php foreach ($d0 as $fila): ?>
        <tr>
            <td><?php echo $fila->U_SECUENCIA?></td>
            <td><?php echo $fila->CardCode?></td>
            <td><?php echo $fila->CardName?></td>
            <td><?php echo $fila->fecha_solicitud_anulacion ?></td>
            <td><?php echo strtoupper($fila->usuario_solicitud_anulacion) ?></td>
            <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_Ver" data-code2="<?php echo $fila->Code;?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-eye"></i>
                    </a>
                </td>
            <td class="text-center">
                <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_aprobarAnulacion" data-code="<?php echo $fila->Code?>">
                    <i style="font-size: 11pt !important;" class="fa-solid fa-check"></i>
                </a>
            </td>
            <td class="text-center">
                <a class="tlink8" data-bs-toggle="modal" data-bs-target="#M_rechazarAnulacion" data-code1="<?php echo $fila->Code?>">
                    <i style="font-size: 11pt !important;" class="fa-solid fa-xmark"></i>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        <!-- Pie de tabla con paginación -->
        <tr>
            <td colspan="9" class="text-center" style="padding-top: 12px;">
                Mostrando 
                <strong><?php echo $offset + 1; ?></strong>
                al
                <strong><?php echo min($offset + $per_page, $numrows); ?></strong>
                de
                <strong><?php echo $numrows; ?></strong>
                registros
                <br>
                <?php echo paginate($page, $total_pages, $adjacents); ?>
            </td>
        </tr>

    <?php else: ?>
        <tr>
            <td colspan="8" class="text-center" style="padding: 12px; font-size: 10pt; color:#555;">
                <strong>No hay solicitudes de anulación pendientes por aprobación.</strong>
            </td>
        </tr>
    <?php endif; ?>
</tbody>
    </table>
</div>
</div>