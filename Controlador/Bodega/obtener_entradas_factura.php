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
/* CORRECCIÓN CLAVE: Excluir las filas de detalle del hover     */
/* ---------------------------------------------------------------- */

.table-hover tbody tr:not(.collapse-row-detail):hover td,
.table-hover tbody tr:not(.collapse-row-detail):hover th {
    /* Este es el fondo amarillo que quieres mantener solo en las filas principales */
    background-color: #FFF757;
}

/* Opcional: Si quieres asegurarte de que el fondo del detalle sea blanco, puedes añadir esto: */
.collapse-row-detail {
    background-color: white !important;
}
</style>
<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
include '../../CommonFunctions.php';

$estado="";
$docNum = $_GET['docNum'] ?? NULL;

$sql = "
       SELECT * FROM
        (SELECT
                'ENTRADA' AS DocType,
                T1.Code,
                T1.Fecha,
                T1.CardCode,
                T1.CardName,
                T1.status,
                T1.username
            FROM inventariobodega AS T1
            WHERE
                T1.DocNum = $docNum
            UNION ALL
                SELECT
         			'SALIDA' AS DocType,
         			T2.Code,
                    T2.Fecha,
                    T2.CardCode,
                    T2.CardName,
                    T2.status,
                    T2.username
            FROM inventariobodegasalidas AS T2
            WHERE
                T2.DocNum=$docNum
                AND T2.status<>'A') AS D1
                
            ORDER BY D1.Fecha ASC";
$d0 = $ObjConn->QueryAll($sql);
?>


<div class="table-responsive table-scroll" id="table-scroll">
    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
        style="white-space: nowrap; overflow-x: auto;">
        <thead class="thead-primary">
            <tr>
                <th class="text-center" style="width: 1%" scope="col">Movimiento</th>
                <th class="text-center" style="width: 1%" scope="col">Codigo</th>
                <th class="text-center" style="width: 1%" scope="col">Fecha</th>
                <th class="text-center" style="width: 2%" scope="col">Usuario</th>
                <th class="text-center" style="width: 1%" scope="col">Estado</th>
                <th class="text-center" style="width: 1%"scope="col">Detalle</th>
            </tr>
        </thead>
        <tbody class="buscar">
            <?php if (is_array($d0) && count($d0) > 0): ?>
            <?php 
            $finales = 0;
            foreach ($d0 as $fila): 
            $finales++;
            ?>
            <tr class="NumFilas">
                <td name="DocNum"><?php echo $fila->DocType?></td>
                <td name="DocNum"><?php echo $fila->Code?></td>
                <td name="fecha"><?php echo date("Y-m-d",strtotime($fila->Fecha))?></td>
                <td name="username"><?php echo strtoupper($fila->username) ?></td>
                <?php
                    if ($fila->status == "O"){
                        if($fila->DocType=="ENTRADA"){
                           $estado = "Abierto"; 
                        }elseif($fila->DocType=="SALIDA"){
                            $estado = "Operativo";
                        }
                    }elseif ($fila->status == "A"){
                        $estado = "Anulado";
                    }elseif($fila->status == "P"){
                        $estado = "Pendiente";
                    }elseif($fila->status == "C"){
                        $estado = "Cerrado";
                    }elseif($fila->status=="NA"){
                        $estado = "NO APLICA";
                    }
                ?>
                <td name="estado"><?php echo strtoupper($estado) ?></td>
                <?php
                    if($fila->DocType=="ENTRADA"){
                        $modal="#M_Ver";
                    }elseif($fila->DocType=="SALIDA"){
                        $modal="#M_VerSalida";
                    }
                ?>
                <td class="text-center">
                    <a class="tlink8" data-bs-toggle="modal" data-bs-target="<?php echo $modal ?>" data-num="<?php echo $docNum?>" data-code="<?php echo $fila->Code;?>">
                        <i style="font-size: 11pt !important;" class="fa-solid fa-eye"></i>
                    </a>
                </td>
                
            </tr>
            <?php endforeach ?>
            <?php else: ?>
            <tr>
                <td colspan="7" class="text-center">No se encontraron resultados.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
