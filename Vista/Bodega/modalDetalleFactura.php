<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$tabla_cabecera = "inventariobodega";
$tabla_detalle = "inventariobodegadetalle";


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
            H.Comments,
            H.observaciones,
            H.username,
            H.fecha_solicitud_anulacion,
            H.usuario_solicitud_anulacion,
            H.comentario_solicitud_anulacion,
            H.usuario_aprobacion_anulacion,
            H.fecha_aprobacion_anulacion,
            D.ItemCode,
            D.Dscription,
            D.Quantity AS TotalIngresado,
            D.cant_salida,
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
$stmt2->execute([":username" => $resultado[0]['usuario_solicitud_anulacion']
]);
$resultadoNombre = $stmt2->fetch(PDO::FETCH_ASSOC);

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


$stmt4 = $pdo->prepare("SELECT
                        nom_com
                    FROM 
                        usuarios
                    WHERE
                        username=:username");
$stmt4->execute([":username" => $resultado[0]['usuario_aprobacion_anulacion']]);
$resultadoNombreAprobacion = $stmt4->fetch(PDO::FETCH_ASSOC);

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

                if ($status == "O") { $estado = "ABIERTO"; $badge = "primary"; }
                elseif ($status == "C") { $estado = "CERRADO"; $badge = "success"; }
                elseif ($status == "P") { $estado = "PENDIENTE APROBACIÓN DE ANULACIÓN"; $badge = "warning"; }
                elseif ($status == "A") { $estado = "ANULADO"; $badge = "danger"; }
            ?>

            <span class="badge rounded-0 bg-<?= $badge ?>" style="font-size: 1rem;">
                <?= $estado ?>
            </span>
        </div>
        <small class="text-muted"><strong>Usuario Ingreso: </strong><?php echo $resultadoNombreIngreso['nom_com'] . " | Registro " . $code?></small>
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
            <th class="text-center">ItemCode</th>
            <th class="text-center">Descripción</th>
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
<div>
         <!-- Info de anulación -->
        <?php if ($status == "A"): ?>
            <div class="alert alert-danger rounded-0 small">
                <h5 class="mb-2"><i class="fa-solid fa-ban"></i> Documento Anulado</h5>
                <p class="mt-2 mb-1"><strong>Fecha Solicitud Anulación:</strong> <?= $resultado[0]['fecha_solicitud_anulacion'] ?></p>
                <p class="mt-1 mb-1"><strong>Usuario que Solicitó Anulacion:</strong> <?php echo strtoupper($resultado[0]['usuario_solicitud_anulacion'] . " - " . strtoupper($resultadoNombre['nom_com'])) ?></p>
                <p class="mt-1 mb-1"><strong>Comentario: </strong><?= strtoupper(htmlspecialchars($resultado[0]['comentario_solicitud_anulacion'])) ?></p>
                <p class="mt-1 mb-1"><strong>Usuario que aprobó la anulación: </strong><?= strtoupper(nl2br(htmlspecialchars($resultado[0]['usuario_aprobacion_anulacion']) . " - " . strtoupper($resultadoNombreAprobacion['nom_com']))) ?></p>
                <p class="mt-1 mb-1"><strong>Fecha de Aprobación: </strong><?= htmlspecialchars($resultado[0]['fecha_aprobacion_anulacion']) ?></p>
                    
            </div>
        <?php endif; ?>

         <!-- Info de anulación -->
        <?php if ($status == "P"): ?>
            <div class="alert alert-warning mt-3 rounded-0 small">
                <h5 class="mb-2"><i class="fa-solid fa-ban"></i> Ingreso Pendite Anulacion</h5>
                <p class="mt-2 mb-1"><strong>Fecha Solicitud de anulación:</strong> <?= $resultado[0]['fecha_solicitud_anulacion'] ?></p>
                <p class="mt-1 mb-1"><strong>Usuario Que solicita la anulación:</strong> <?php echo strtoupper($resultado[0]['usuario_solicitud_anulacion']) . " - " . strtoupper($resultadoNombre['nom_com'])?></p>
                <p class="mt-1 mb-1"><strong>Comentario del usuario que solicita la Anulación: </strong><?= strtoupper(nl2br(htmlspecialchars($resultado[0]['comentario_solicitud_anulacion']))) ?></p>
            </div>
        <?php endif; ?>
</div>
<?php if($status=="O"): ?>
    <div>
        <a class="btn btn-primary rounded-0" href="index2.php?view=Vista/Bodega/realizarSalidas&code=<?php echo $code;?>">Ejecutar Salida</a>
    </div>
<?php endif; ?>
