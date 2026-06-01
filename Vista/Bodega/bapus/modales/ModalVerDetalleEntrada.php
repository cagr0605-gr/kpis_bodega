<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$tabla_cabecera = "bapus_entradas_cabecera";
$tabla_detalle = "bapus_entradas_detalle";


if(!empty($_GET['idcabecera'])){
    $idcabecera = $_GET['idcabecera'];
}

if(!empty($_GET['iddetalle'])){
    $iddetalle = $_GET['iddetalle'];
}

// Si falta idcabecera, no se hace la consulta
if (!$idcabecera) {
    echo "<div class='alert alert-danger'>No se recibió el identificador del documento.</div>";
    exit;
}



$sql = "SELECT
            H.DocDate,
            H.Fecha,
            H.DocNum,
            H.U_SECUENCIA,
            H.SlpName,
            H.CardCode,
            H.CardName,
            H.Comments,
            H.observaciones,
            H.username,
            D.ItemCode,
            D.Dscription,
            D.cantidadFactura AS TotalIngresado,
            D.cant_salida,
            D.grupo_bapu,
            D.referencia_bapu,
            D.descuento_bapu,
            D.status,
            D.ubicacion 
        FROM $tabla_cabecera H
        INNER JOIN 
            $tabla_detalle D 
                ON H.id = D.id_cabecera
        WHERE 
            H.id = :idcabecera
        AND 
            D.id = :iddetalle
        ORDER BY D.ItemCode
";

$pdo = $PDOconnection;
$stmt = $pdo->prepare($sql);
$stmt->execute([
                ":idcabecera" => $idcabecera,
                ":iddetalle" => $iddetalle
            ]);

$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sqlNombreUsuarioIngreso = "SELECT
                        nom_com
                    FROM 
                        usuarios
                    WHERE
                        username=:username"
;
$stmt3 = $pdo->prepare($sqlNombreUsuarioIngreso);
$stmt3->execute([":username" => $resultado[0]['username']]);
$resultadoNombreIngreso = $stmt3->fetch(PDO::FETCH_ASSOC);

?>

<div class="card shadow-sm">
    <div class="card-body">
        <!-- Título con estado -->
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-1">
                <i class="fa-solid fa-file-invoice"></i> Información de Ingreso a Bodega
            </h4>

            <!-- Etiqueta de estado -->
            <?php
                $status = trim($resultado[0]['status']);
                $estado = "";
                $badge = "secondary";

                if ($status == "O") { $estado = "EN BODEGA"; $badge = "primary"; }
                elseif ($status == "C") { $estado = "CERRADO"; $badge = "success"; }
                elseif ($status == "P") { $estado = "PENDIENTE APROBACIÓN DE ANULACIÓN"; $badge = "warning"; }
                elseif ($status == "A") { $estado = "ANULADO"; $badge = "danger"; }
            ?>

            <span class="badge rounded-0 bg-<?= $badge ?>" style="font-size: 1rem;">
                <?= $estado ?>
            </span>
        </div>
        <small class="text-muted"><strong>Usuario que Aprobó el Ingreso: </strong><?php echo $resultadoNombreIngreso['nom_com'] . " | Registro " . $idcabecera?></small>
        <hr>

        <!-- Primer bloque -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Fecha Ingreso:</strong></div>
            <div class="col-md-10">
                <?= date('d-m-Y', strtotime($resultado[0]['Fecha'])); ?>
            </div>
        </div>

        <!-- Primer bloque -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>N° Factura:</strong></div>
            <div class="col-md-4">
                <?= $resultado[0]['U_SECUENCIA']; ?>
            </div>
            <div class="col-md-2"><strong>Fecha Factura:</strong></div>
            <div class="col-md-4">
                <?= date('d-m-Y', strtotime($resultado[0]['DocDate'])); ?>
            </div>
        </div>

        <!-- Cuarto bloque -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Vendedor:</strong></div>
            <div class="col-md-4">
                <?= $resultado[0]['SlpName']; ?>
            </div>
            <div class="col-md-2"><strong>Cliente:</strong></div>
            <div class="col-md-4">
                <?php echo $resultado[0]['CardCode'] . " - " . $resultado[0]['CardName']; ?>
            </div>
        </div>

        <!-- Comentarios -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Comentarios Factura:</strong></div>
            <div class="col-md-10">
                    <?= !empty($resultado[0]['Comments']) ? strtoupper(htmlspecialchars($resultado[0]['Comments'])) : "SIN COMENTARIOS"; ?>
            </div>
        </div>

        <!-- Observaciones -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Comentarios Ingreso:</strong></div>
            <div class="col-md-10">
                <?= strtoupper($resultado[0]['observaciones']); ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de resultados -->
<table class="table table-hover table-condensed table-bordered main-table mt-3" style="white-space: nowrap; overflow-x: auto;">
    <thead class="thead-primary">
        <tr>
            <th class="text-center">Codigo</th>
            <th class="text-center">Descripción</th>
            <th class="text-center">Ref. BAPU</th>
            <th class="text-center">Gru. BAPU</th>
            <th class="text-center">Desc. BAPU</th>
            <th class="text-center">Cantidad Ingresada</th>
            <th class="text-center">Salidas</th>
            <th class="text-center">Disponibles</th>
            <th class="text-center">Ubicación</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($resultado) > 0): ?>
            <?php foreach ($resultado as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['ItemCode']); ?></td>
                    <td><?php echo htmlspecialchars($row['Dscription']); ?></td>
                    <td><?php echo htmlspecialchars(strtoupper($row['referencia_bapu'])) ?></td>
                    <td><?php echo htmlspecialchars(strtoupper($row['grupo_bapu'])); ?></td>
                    <td class="text-end"><?php echo number_format($row['descuento_bapu'], 2); ?></td>
                    <td class="text-end"><?php echo number_format($row['TotalIngresado'], 2); ?></td>
                    <td class="text-end"><?php echo number_format($row['cant_salida'], 2); ?></td>

                    <?php 
                    $disponibles = $row['TotalIngresado'] - $row['cant_salida'];
                    ?>
                    <td class="text-end"><?php echo number_format($disponibles, 2); ?></td>

                    <td><?php echo strtoupper(htmlspecialchars($row['ubicacion'])); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" class="text-center text-muted">
                    No se encontraron ingresos para esta factura.
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
