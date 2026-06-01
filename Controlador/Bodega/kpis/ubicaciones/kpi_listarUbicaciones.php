<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';

$query = "SELECT * FROM bodega_kpis_ubicaciones";

$d0 = $ObjConn->QueryAll($query);
?>

<div class="table-responsive table-scroll" id="table-scroll">

    <table class="table table-hover table-condensed table-bordered main-table"
        id="main-table"
        style="white-space: nowrap; overflow-x: auto;">

        <thead class="thead-primary">
            <tr>
                <th class="text-center">ID</th>
                <th class="text-center">Nombre</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Acciones</th>
            </tr>
        </thead>

        <tbody class="buscar">

        <?php if (is_array($d0) && count($d0) > 0): ?>

            <?php foreach ($d0 as $row): ?>

                <?php
                    if ($row->status == "1") {
                        $status = "Activo";
                    } else if ($row->status == "0") {
                        $status = "Inactivo";
                    } else {
                        $status = "Desconocido";
                    }
                ?>

                <tr>

                    <td><?php echo $row->id; ?></td>
                    <td><?php echo $row->nombre; ?></td>
                    <td><?php echo $status; ?></td>
                    <td class="text-center">
                        <a 
                            class="tlink8"
                            onclick='editarUbicacion(<?= json_encode($row->id) ?>, <?= json_encode($row->nombre) ?>,<?= json_encode($row->status) ?> )'
                            style="cursor:pointer;">
                            <i class="fa fa-pencil"></i>
                        </a> 
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>