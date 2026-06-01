<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


//obtener el username de la cookie
$username = $_COOKIE['loginv2'];

if(!empty($_GET['code'])){
    $code = $_GET['code'];
}

if(isset($_GET['Tipo'])){
    $Tipo = $_GET['Tipo'];
}

    $tabla_cabecera = "inventariobodega";
    $tabla_detalle = "inventariobodegadetalle";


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
            H.username,
            H.status,
            H.Comments,
            H.observaciones,
            D.ItemCode,
            D.Dscription,
            D.Quantity AS TotalIngresado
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
<div id="contenedor-alertas" class="m-1">

</div>
<div class="card mt-1 mb-2">
    <div class="card-body p-3">
        <h4 class="mb-2">
            <i class="fa-solid fa-file-invoice"></i> Información de Ingreso a Bodega
        </h4>
        <small class="text-muted"><strong>Usuario Ingreso: </strong><?php echo $resultadoNombreIngreso['nom_com'] . " | Registro " . $code?></small>
        <hr>
        <!-- Encabezado de datos -->
        <div class="row mb-2">
            <div class="col-md-2"><b>Fecha actual:</b></div>
            <div class="col-md-4">
                <?php
                date_default_timezone_set('America/Bogota');
                echo date('Y/m/d h:i a');
                ?>
            </div>
            <div class="col-md-2"><b>Estado:</b></div>
            <?php 
                $estado="";
                if ($resultado[0]['status']=="O"){
                    $estado = "ABIERTO";
                }elseif($resultado[0]['status']=="C"){
                    $estado = "CERRADO";
                }elseif($resultado[0]['status']=="P"){
                    $estado = "PENDIENTE APROBACIÓN";
                }

            ?>
            <div class="col-md-4"><?php echo $estado; ?></div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><b>N° Factura:</b></div>
            <div class="col-md-4"><?php echo $resultado[0]['U_SECUENCIA']; ?></div>

            <div class="col-md-2"><b>Fecha Factura:</b></div>
            <div class="col-md-4">
                <?php echo date('d-m-Y', strtotime($resultado[0]['DocDate'])); ?>
            </div>
            
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><b>Fecha Ingreso:</b></div>
            <div class="col-md-4">
                <?php echo date('d-m-Y', strtotime($resultado[0]['Fecha'])); ?>
            </div>

            <div class="col-md-2"><b>Email:</b></div>
            <div class="col-md-4"><?php echo strtoupper($resultado[0]['Email']); ?></div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><b>Celular:</b></div>
            <div class="col-md-4"><?php echo $resultado[0]['Cellular']; ?></div>

            <div class="col-md-2"><b>Cliente:</b></div>
            <div class="col-md-4">
                <?php echo $resultado[0]['CardCode'] . " - " . $resultado[0]['CardName']; ?>
            </div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><b>Vendedor:</b></div>
            <div class="col-md-4"><?php echo $resultado[0]['SlpName']; ?></div>

            <div class="col-md-2"><b>Comentarios Factura:</b></div>
            <div class="col-md-4">
                
                <?php if(!empty($resultado[0]['Comments'])){
                    echo ($resultado[0]['Comments']); 
                }else{
                    echo "No hay comentarios";
                }

                ?>
                    
            </div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><b>Comentario Ingreso:</b></div>
            <div class="col-md-10">
                <?php echo strtoupper(($resultado[0]['observaciones'])); ?>
            </div>
        </div>

    </div>
</div>



<!-- Tabla de resultados -->
<table class="table table-hover table-condensed table-bordered main-table" style="white-space: nowrap; overflow-x: auto;">
    <thead class="thead-primary">
        <tr>
            <th>ItemCode</th>
            <th>Descripción</th>
            <th>Cantidad Ingresada</th>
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
                <td colspan="3" class="text-center text-muted">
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
<div class="row">
    <div class="col-md-1">
        <button type="button"  class="btn btn-primary" id="anular" data-code=<?php echo $code; ?> data-tipo="<?php echo $Tipo ?>">
            Anular
        </button>
    </div>
</div>


<script>
    $('#anular').on('click', function(){
        let Tipo =$(this).data('tipo');
        let code = $(this).data("code");
        let observaciones = $("#comentariosAnulacion").val().trim();


        // Validación simple
        if (observaciones.length < 1) {
            alert("Debes ingresar el motivo de anulación.");
            return;
        }

        confirm("¿Desea enviar solicitud de Anulación de ingreso?");

        $.ajax({
            url:'Controlador/Bodega/procesarAnulacion.php',
            type: 'POST',
            data:{
                code:code,
                observaciones:observaciones
            },
            success: function(response){
                const [status, mensaje] = response.split('-||-');

                if (status === '0') {
                    window.location.href = 'index2.php?view=Vista/Bodega/ListadoInventarioBodega&mensaje=' + encodeURIComponent(mensaje);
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

                $("#Btn_MA").prop("disabled", false).html('Guardar');
                console.log(response);
            },
            error: function(xhr, status, error) {
                // Código a ejecutar si la petición falla
                console.error(error);
            }
        });
    });
</script>
