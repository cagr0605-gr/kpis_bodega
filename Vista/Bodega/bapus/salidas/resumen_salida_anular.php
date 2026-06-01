<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$id = $_GET['id'] ?? null;

if (empty($id) || !is_numeric($id)) {
    echo "ID inválido";
    exit;
}

$pdo = $PDOconnection;

$stmtCab = $pdo->prepare("SELECT * FROM bapus_salidas_cabecera WHERE id = :id");
$stmtCab->execute([':id' => $id]);
$cabecera = $stmtCab->fetch(PDO::FETCH_OBJ);

if (!$cabecera) {
    echo "Salida no encontrada";
    exit;
}

$stmtDet = $pdo->prepare("
    SELECT
        T2.cantidad,
        T2.precio,
        T2.OcrCode,
        T2.OcrName,
        T3.referencia_bapu,
        T3.grupo_bapu,
        T3.ubicacion,
        T4.U_SECUENCIA
    FROM bapus_salidas_detalle AS T2
    LEFT JOIN bapus_entradas_detalle AS T3 ON T2.id_entrada_detalle = T3.id
    LEFT JOIN bapus_entradas_cabecera AS T4 ON T3.id_cabecera = T4.id
    WHERE T2.id_salida = :id
");
$stmtDet->execute([':id' => $id]);
$detalles = $stmtDet->fetchAll(PDO::FETCH_OBJ);
?>

<div class="card shadow-sm">
    <div class="card-body py-2">
        <div class="row mb-1">
            <div class="col-md-2"><strong>Fecha:</strong></div>
            <div class="col-md-4"><?= date('d/m/Y H:i', strtotime($cabecera->Fecha)) ?></div>
            <div class="col-md-2"><strong>Recibe:</strong></div>
            <div class="col-md-4"><?= strtoupper($cabecera->Nombre_recibe) ?></div>
        </div>
        <div class="row mb-1">
            <div class="col-md-2"><strong>Cédula:</strong></div>
            <div class="col-md-4"><?= $cabecera->Cedula_recibe ?></div>
            <div class="col-md-2"><strong>Proveedor:</strong></div>
            <div class="col-md-4"><?= $cabecera->Nombre_proveedor ?></div>
        </div>
    </div>
</div>

<table class="table table-hover table-condensed table-bordered mt-2" style="font-size:9pt;">
    <thead class="thead-primary">
        <tr>
            <th class="text-center">Factura</th>
            <th class="text-center">Ref. BAPU</th>
            <th class="text-center">Grupo</th>
            <th class="text-center">Ubicación</th>
            <th class="text-center">Almacén</th>
            <th class="text-center">Cantidad</th>
            <th class="text-center">Precio</th>
            <th class="text-center">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($detalles as $d): ?>
        <tr>
            <td><?= $d->U_SECUENCIA ?></td>
            <td><?= $d->referencia_bapu ?></td>
            <td><?= $d->grupo_bapu ?></td>
            <td><?= $d->ubicacion ?></td>
            <td><?= $d->OcrName ?></td>
            <td class="text-end"><?= number_format($d->cantidad, 2, ',', '.') ?></td>
            <td class="text-end"><?= ($d->precio !== null) ? number_format($d->precio, 3, ',', '.') : 'Pendiente' ?></td>
            <td class="text-end"><?= ($d->precio !== null) ? number_format($d->cantidad * $d->precio, 3, ',', '.') : 'Pendiente' ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
