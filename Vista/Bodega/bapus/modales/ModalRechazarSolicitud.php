<?php



include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


//obtener el username de la cookie
$username = $_COOKIE['loginv2'];
$id = $_GET['id'] ?? '';

$tabla_cabecera = "bapus_solicitudes_cabecera";
$tabla_detalle = "bapus_solocitudes_detalle";        

// Si falta id, no se hace la consulta
if (!$id) {
    echo "<div class='alert alert-danger'>No se recibió el identificador del documento.</div>";
    exit;
}

$sql = "SELECT
            H.id,
            H.DocDate,
            H.Fecha,
            H.DocNum,
            H.SlpName,
            H.CardCode,
            H.CardName,
            H.status,
            H.Comments,
            H.observaciones,
            H.username,
            D.ItemCode,
            D.Dscription,
            D.cantidadFactura AS TotalIngresado,
            D.referencia_bapu,
            D.grupo_bapu
        FROM $tabla_cabecera H
        INNER JOIN 
            $tabla_detalle D 
                ON H.id = D.id_cabecera
        WHERE 
            H.id = :id
        ORDER BY D.ItemCode
";



$pdo = $PDOconnection;
$stmt = $pdo->prepare($sql);
$stmt->execute([":id" => $id]);
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sqlNombreUsuario = "SELECT
                        nom_com
                    FROM 
                        usuarios
                    WHERE
                        username=:username"
;

$stmt4= $pdo->prepare($sqlNombreUsuario);
$stmt4->execute([":username" => $resultado[0]['username']]);
$resultadousername = $stmt4->fetch(PDO::FETCH_ASSOC);

?>
<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<div class="card mt-1">
    <div class="card-body p-3">

        <div class="d-flex justify-content-between align-items-center mb-1">
            <h4 class="mb-0">
                <i class="fa-solid fa-file-invoice"></i> Información De Solicitud de Ingreso
            </h4>
        </div>
        <small class="text-muted"><strong>Solicitado por: </strong><?php echo $resultadousername['nom_com'] . " | Registro " . $resultado[0]['id']?></small>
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
            <div class="col-md-4"><?php echo $resultado[0]['DocNum']; ?></div>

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

        </div>

        <div class="row mb-1">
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
                    echo (strtoupper($resultado[0]['Comments'])); 
                }else{
                    echo "NO HAY COMENTARIOS";
                }

                ?>
                    
            </div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><b>Comentario Ingreso:</b></div>
            <div class="col-md-9">
                <?php echo strtoupper(($resultado[0]['observaciones'])); ?>
            </div>
        </div>

    </div>
</div>

<!-- Tabla de resultados -->
<table class="table table-hover table-condensed table-bordered main-table mt-2" style="white-space: nowrap; overflow-x: auto;">
    <thead class="thead-primary">
        <tr>
            <th>ItemCode</th>
            <th>Descripción</th>
            <th>BAPU</th>
            <th>Cantidad</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($resultado) > 0): ?>
            <?php foreach ($resultado as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['ItemCode']); ?></td>
                    <td><?php echo htmlspecialchars($row['Dscription']); ?></td>
                    <td><?php echo htmlspecialchars(strtoupper($row['referencia_bapu'])) . " - GRUPO: " . htmlspecialchars(strtoupper($row['grupo_bapu'])); ?></td>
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
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body p-3">
                <h6><strong>Motivo de Rechazo</strong> <span style="color: red;">*</span></h6>
                <textarea id="comentariosRechazo" name="comentariosRechazo" class="form-control" rows="3"
                    placeholder="Ingrese el motivo por el cual desea rechazar la solicitud de ingreso"
                    maxlength="200" required minlength="1" maxlength="200"></textarea>
            </div>
        </div>
    </div>
</div>
<div class="row mt-3">
    <div class="col-md-1">
        <button type="button" class="btn btn-primary" id="rechazar" data-id="<?php echo $id; ?>">
            Anular
        </button>
    </div>
</div>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $('#rechazar').on('click', function(){
        let id = $(this).data("id");
        let observaciones = $("#comentariosRechazo").val().trim();


        // Validación simple
        if (observaciones.length < 1) {
            alert("Debes ingresar el motivo de rechazo.");
            return;
        }

        confirm("¿Desea rechazar la solicitud de ingreso?");

        $.ajax({
            url:'Controlador/Bodega/bapus/rechazarSolicitudIngreso.php',
            type: 'POST',
            data:{
                id:id,
                observaciones:observaciones
            },
            success: function(response){
                const [status, mensaje] = response.split('-||-');
                
               Swal.fire({
                icon: 'success',
                title: 'Correcto',
                text: mensaje,
                timer: 3000,
                timerProgressBar: true,
                showConfirmButton: false
            });

            setTimeout(() => {
                window.location.href = 'index2.php?view=Vista/Bodega/bapus/bapus_solicitudes';
            }, 3000);
                
                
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

