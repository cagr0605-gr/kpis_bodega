<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


//obtener el username de la cookie
$username = $_COOKIE['loginv2'];

if(!empty($_GET['code'])){
    $code = $_GET['code'];
}

$Code_entrada = $_GET['centrada'] ?? NULL;

// echo $code . " " . $Code_entrada;
// exit();
if(isset($_GET['Tipo'])){
    $Tipo = $_GET['Tipo'];
}

$tabla_cabecera = "inventariobodegasalidas";
$tabla_detalle = "inventariobodegasalidasdetalle";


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
            IB.U_SECUENCIA,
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

?>

<div class="card shadow-sm">
    <div class="card-body">
        <!-- Título con estado -->
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-1">
                <i class="fa-solid fa-file-invoice"></i> Información de Salida
            </h4>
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
<!-- Campo de Observaciones -->
<div class="row mt-2">
    <div class="col-md-12">
            <div class="card-body">
                <h6><strong>Motivo de Anulación</strong> <span style="color: red;">*</span></h6>
                <textarea id="comentariosAnulacion" name="comentariosAnulacion" class="form-control" rows="3"
                    placeholder="Ingrese el motivo por el cual desea anular el registro"
                    maxlength="200" required minlength="1" maxlength="200"></textarea>
            </div>
        
    </div>
</div>
<div class="card-body">
     <button type="button"  class="btn btn-primary" id="anular" data-code=<?php echo $code; ?> data-centrada="<?php echo $Code_entrada ?>">
            Anular
    </button>
</div>

<script>
    $('#anular').on('click',function(){

        let code = $(this).data("code");
        let code_entrada = $(this).data("centrada");
        let observaciones = $("#comentariosAnulacion").val().trim();

         // Validación simple
        if (observaciones.length < 1) {
            alert("Debes ingresar el motivo de anulación.");
            return;
        }

        confirm("¿Desea enviar solicitud de Anulación de ingreso?");

         $.ajax({
            url:'Controlador/Bodega/ejecutarAnulacionSalida.php',
            type: 'POST',
            data:{
                code:code,
                centrada:code_entrada,
                observaciones:observaciones
            },
            success: function(response){
                const [status, mensaje] = response.split('-||-');

                if (status === '0') {
                    window.location.href = 'index2.php?view=Vista/Bodega/salidas&mensaje=' + encodeURIComponent(mensaje);
                }else{
                    // Mostrar alerta con el mensaje
                    const alerta = `
                    <div class="alert alert-danger fade show" role="alert">
                        <strong>Atención:</strong> ${mensaje}
                    </div>`;

                    $("#anular").prop("disabled", true);
                    // Agregar donde quieras mostrar el alert
                    $("#contenedor-alertas").html(alerta);
                }
                console.log(response);
            },
            error: function(xhr, status, error) {
                // Código a ejecutar si la petición falla
                console.error(error);
            }
        });
    });
</script>