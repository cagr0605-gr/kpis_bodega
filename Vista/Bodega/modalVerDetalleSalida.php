<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$tabla_cabecera = "inventariobodegasalidas";
$tabla_detalle = "inventariobodegasalidasdetalle";


if(!empty($_GET['code'])){
    $code = $_GET['code'];
}

// Si falta code, no se hace la consulta
if (!$code) {
    echo "<div class='alert alert-danger'>No se recibió el identificador del documento.</div>";
    exit;
}



$sql = "SELECT
            H.Code AS NumSalida,
            H.Code_entrada,
            H.Fecha,
            H.DocNum,
            H.U_SECUENCIA,
            H.CardCode,
            H.CardName,
            H.Username,
            H.Comentario_salida,
            H.Recibe_nombre,
            H.Recibe_Documento,
            H.placa,
            H.status,
            H.usuario_anulacion,
            H.comentario_anulacion,
            H.Fecha_anulacion,
            IB.Cellular,
            IB.SlpName,
            IB.DocDate,
            IB.Email,
            IBD.Quantity AS cantidad_ingresada,
            IBD.cant_salida,
            D.LineNum_entrada,
            D.ItemCode,
            D.Dscription,
            D.Quantity,
            D.ubicacion,
            D.Price,
            D.StockPrice,
            D.WhsCode,
            D.OcrCode,
            D.OcrName,
            D.TaxCode,
            D.Rate,
            D.VatSum,
            D.PriceAfVAT
        FROM $tabla_cabecera H
        INNER JOIN 
            $tabla_detalle D 
                ON H.Code = D.Code_salida
        INNER JOIN
            inventariobodega IB
                ON H.Code_entrada = IB.Code
        INNER JOIN
            inventariobodegadetalle AS IBD
                ON IB.Code = IBD.Code
                AND D.LineNum_entrada = IBD.LineNum
        WHERE 
            H.Code=:Code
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
$stmt2->execute([":username" => $resultado[0]['Username']
]);
$resultadoNombreSalida = $stmt2->fetch(PDO::FETCH_ASSOC);

$stmt4 = $pdo->prepare("SELECT
                        nom_com
                    FROM 
                        usuarios
                    WHERE
                        username=:username");
$stmt4->execute([":username" => $resultado[0]['usuario_anulacion']]);
$resultadoNombreAnulacion = $stmt4->fetch(PDO::FETCH_ASSOC);

?>

<div class="card shadow-sm">
    <div class="card-body">
        <!-- Título con estado -->
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-1">
                <i class="fa-solid fa-file-invoice"></i> Información de Salida
            </h4>
            <!-- Etiqueta de estado -->
            <?php
                $status = trim($resultado[0]['status']);
                $estado = "";
                $badge = "secondary";

                if ($status == "O") { $estado = "OPERATIVO"; $badge = "primary"; }
                elseif ($status == "A") { $estado = "ANULADO"; $badge = "danger"; }
            ?>
            <span class="badge rounded-0 bg-<?= $badge ?>" style="font-size: 1rem;">
                <?= $estado ?>
            </span>
        </div>
        <small class="text-muted"><strong>Usuario Salida: </strong><?php echo $resultadoNombreSalida['nom_com'] . " | Registro " . $code?></small>
        <hr>

        <!-- Primer bloque -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Fecha Salida:</strong></div>
            <div class="col-md-4">
                <?= date('d-m-Y', strtotime($resultado[0]['Fecha'])); ?>
            </div>
            <div class="col-md-2"><strong>N° Entrada:</strong></div>
            <div class="col-md-4">
                <?= $resultado[0]['Code_entrada']; ?>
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


        <!-- Comentarios Salida -->
        <div class="row mb-1">
            <div class="col-md-2"><strong>Comentarios Salida:</strong></div>
            <div class="col-md-10">
                    <?= !empty($resultado[0]['Comentario_salida']) ? strtoupper(htmlspecialchars($resultado[0]['Comentario_salida'])) : "SIN COMENTARIOS"; ?>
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
            <th class="text-center">Ubicación</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($resultado) > 0): ?>
            <?php foreach ($resultado as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['ItemCode']); ?></td>
                    <td><?php echo htmlspecialchars($row['Dscription']); ?></td>
                    <td class="text-end"><?php echo number_format($row['cantidad_ingresada'], 2); ?></td>
                    <td class="text-end"><?php echo number_format($row['Quantity'], 2); ?></td>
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
        <h5 class="mb-2"><i class="fa-solid fa-ban"></i> Salida Anulada</h5>
        <p class="mt-2 mb-1"><strong>Fecha Solicitud Anulación:</strong> <?= $resultado[0]['Fecha_anulacion'] ?></p>
        <p class="mt-1 mb-1"><strong>Usuario que Solicitó Anulacion:</strong> <?php echo strtoupper($resultado[0]['usuario_anulacion'] . " - " . strtoupper($resultadoNombreAnulacion['nom_com'])) ?></p>
        <p class="mt-1 mb-1"><strong>Comentario: </strong><?= strtoupper(htmlspecialchars($resultado[0]['comentario_anulacion'])) ?></p> 
    </div>
<?php endif; ?>
</div>
