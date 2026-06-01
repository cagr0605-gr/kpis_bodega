<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");




$tabla_cabecera = "inventariobodegasol";
$tabla_detalle = "inventariobodegadetallesol";


if(!empty($_GET['code'])){
    $code = $_GET['code'];
}


if(!empty($_GET['docNum'])){
    $docNum = $_GET['docNum'];
}

// Si falta code, no se hace la consulta
if (!$code) {
    echo "<div class='alert alert-danger'>No se recibió el identificador del documento.</div>";
    exit;
}


$sql = "SELECT
            H.DocDate,
            H.Fecha,
            H.DocNum,
            H.U_SECUENCIA,
            H.Email,
            H.Cellular,
            H.SlpName,
            H.CardCode,
            H.CardName,
            H.status,
            H.username,
            H.Comments,
            H.observaciones,
            H.fecha_anulacion,
            H.usuario_anulacion,
            H.comentario_anulacion,
            H.status_autorizacion_ingreso,
            H.usuario_autorizacion_ingreso,
            H.fecha_autorizacion_ingreso,
            H.comentario_autorizacion_ingreso,
            D.ItemCode,
            D.Dscription,
            D.Quantity AS TotalIngresado,
            D.ubicacion 
        FROM $tabla_cabecera H
        INNER JOIN 
            $tabla_detalle D 
                ON H.Code = D.Code
        WHERE 
            H.Code = :Code
        ORDER BY D.ItemCode
";

$pdo = $PDOconnection;
$stmt = $pdo->prepare($sql);
$stmt->execute([":Code" => $code]);
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sqlNombreUsuario = "SELECT
                        nom_com
                    FROM 
                        usuarios
                    WHERE
                        username=:username"
;



$stmt2 = $pdo->prepare($sqlNombreUsuario);
$stmt2->execute([":username" => $resultado[0]['usuario_anulacion']]);
$resultadoNombre = $stmt2->fetch(PDO::FETCH_ASSOC);

$stmt3 = $pdo->prepare($sqlNombreUsuario);
$stmt3->execute([":username" => $resultado[0]['usuario_autorizacion_ingreso']]);
$resultadoNombreAutorizacion = $stmt3->fetch(PDO::FETCH_ASSOC);

$stmt4= $pdo->prepare($sqlNombreUsuario);
$stmt4->execute([":username" => $resultado[0]['username']]);
$resultadousername = $stmt4->fetch(PDO::FETCH_ASSOC);

?>
<div class="card shadow-sm mt-1">
    <div class="card-body">

        <!-- Título con estado -->
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h4 class="mb-0">
                <i class="fa-solid fa-file-invoice"></i> Información De Solicitud de Ingreso
            </h4>
             

            <!-- Etiqueta de estado -->
            <?php
                $status = trim($resultado[0]['status']);
                $status_atuorizacion = trim($resultado[0]['status_autorizacion_ingreso']);
                $estado = "";
                $badge = "secondary";

                if ($status == "O") { $estado = "ABIERTO"; $badge = "primary"; }
                elseif ($status == "C") {
                    if($status_atuorizacion=="A"){
                        $estado = "CERRADO - APROBADO"; 
                        $badge = "success";
                    }elseif($status_atuorizacion=="R"){
                        $estado ="CERRADO - RECHAZADO"; 
                        $badge = "danger";
                    }
                         
                }
                elseif ($status == "P") { $estado = "PENDIENTE APROBACIÓN"; $badge = "warning"; }
                elseif ($status == "A") { $estado = "ANULADO"; $badge = "danger"; }
            ?>

            <span class="badge rounded-0 bg-<?= $badge ?>" style="font-size: 1rem;">
                <?= $estado ?>
            </span>
        </div>
        <small class="text-muted"><strong>Solicitado por: </strong><?php echo $resultadousername['nom_com'] ?></small>

        <hr>

        <!-- Primer bloque -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Fecha Solicitud Ingreso:</strong></div>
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
                <?= $resultado[0]['CardCode'] . " - " . $resultado[0]['CardName']; ?>
            </div>
        </div>

        <!-- Email y celular -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Email:</strong></div>
            <div class="col-md-4">
                <?= strtoupper($resultado[0]['Email']); ?>
            </div>

            <div class="col-md-2"><strong>Celular:</strong></div>
            <div class="col-md-4">
                <?= $resultado[0]['Cellular']; ?>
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
        <div class="row mb-3">
            <div class="col-md-2"><strong>Comentario Ingreso:</strong></div>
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
            <th>ItemCode</th>
            <th>Descripción</th>
            <th class="text-end">Cantidad Ingresada</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($resultado) > 0): ?>
            <?php foreach ($resultado as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['ItemCode']); ?></td>
                    <td><?php echo htmlspecialchars($row['Dscription']); ?></td>
                    <td class="text-end"><?php echo number_format($row['TotalIngresado'], 2); ?></td>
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

<div>
    <!-- Info de anulación -->
        <?php if ($status == "A"): ?>
        <div class="alert alert-danger mt-3 small">
            <h5 class="mb-1"><i class="fa-solid fa-ban"></i> Solicitud de Ingreso Anulada</h5>

            <p class="mt-2 mb-1"><strong>Fecha:</strong> <?= $resultado[0]['fecha_anulacion'] ?></p>
            <p class="mt-1 mb-1"><strong>Usuario:</strong> <?php echo strtoupper($resultado[0]['usuario_anulacion'] . " - " . strtoupper($resultadoNombre['nom_com'])) ?></p>
            <p class="mt-1 mb-1"><strong>Comentario: </strong><?= strtoupper(nl2br(htmlspecialchars($resultado[0]['comentario_anulacion']))) ?></p>
                
        </div>
        <?php endif; ?>
    <!-- Info de Cierre -->
        <?php if ($status == "C"): ?>
            <?php if($resultado[0]['status_autorizacion_ingreso'] == "A"): ?>
                <div class="alert alert-success mt-3 rounded-0 small">
                    <h5 class="mb-1 fw-bold"><i class="fa-solid fa-check-double"></i> Los Productos fueron ingresados a Bodega</h5>
                    <p class="mt-2 mb-1"><strong>Fecha Autorización de Ingreso:</strong> <?= $resultado[0]['fecha_autorizacion_ingreso'] ?></p>
                    <p class="mt-1 mb-1"><strong>Usuario que Autorizó el ingreso:</strong> <?php echo strtoupper($resultado[0]['usuario_autorizacion_ingreso'] . " - " . strtoupper($resultadoNombreAutorizacion['nom_com'])) ?></p>
                    <p class="mt-1 mb-1"><strong>Comentario Autorización Ingreso: </strong><?php echo strtoupper(nl2br(htmlspecialchars($resultado[0]['comentario_autorizacion_ingreso']))) ?></p>
                        
                </div>
            <?php endif; ?>
             <?php if($resultado[0]['status_autorizacion_ingreso'] == "R"): ?>
                <div class="alert alert-danger mt-3 rounded-0 small">
                    <h5 class="mb-1"><i class="fa-solid fa-xmark"></i> Se rechazó la Solicitud!</h5>
                    <p class="mt-2 mb-1"><strong>Fecha Rechazo:</strong> <?= $resultado[0]['fecha_autorizacion_ingreso'] ?></p>
                    <p class="mt-1 mb-1"><strong>Usuario que rechazó:</strong> <?php echo strtoupper($resultado[0]['usuario_autorizacion_ingreso'] . " - " . strtoupper($resultadoNombreAutorizacion['nom_com'])) ?></p>
                    <p class="mt-1 mb-1"><strong>Comentario rechazo: </strong><?php echo strtoupper(nl2br(htmlspecialchars($resultado[0]['comentario_autorizacion_ingreso']))) ?></p>
                        
                </div>
            <?php endif; ?>
        <?php endif; ?>
</div>