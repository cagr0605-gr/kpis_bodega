<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


//obtener el username de la cookie
$username = $_COOKIE['loginv2'];

if(!empty($_GET['id'])){
    $id = $_GET['id'];
}

$tabla_cabecera = "bapus_solicitudes_cabecera";
$tabla_detalle = "bapus_solocitudes_detalle";        

// Si falta id, no se hace la consulta
if (!$id) {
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
            H.status,
            H.username,
            H.Comments,
            H.observaciones,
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
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<div class="card mt-1">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h4 class="mb-0">
                <i class="fa-solid fa-file-invoice"></i> Información De Solicitud de Ingreso
            </h4>
        </div>
        <small class="text-muted"><strong>Solicitado por: </strong><?php echo $resultadousername['nom_com'] ?></small>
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
            <div class="col-md-12"><strong>Comentario Ingreso: </strong>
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
            <th>Cantidad Ingresada</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($resultado) > 0): ?>
            <?php foreach ($resultado as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['ItemCode']); ?></td>
                    <td><?php echo htmlspecialchars($row['Dscription']); ?></td>
                    <td><?php echo htmlspecialchars(strtoupper($row['referencia_bapu'])) . " - GRUPO: " .  htmlspecialchars(strtoupper($row['grupo_bapu'])); ?></td>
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
<div class="row mt-1">
    <div class="col-md-12">
            <div class="card-body">
                <h6><strong>Motivo de Rechazo</strong> <span style="color: red;">*</span></h6>
                <textarea id="comentariosAnulacion" name="comentariosAnulacion" class="form-control" rows="3"
                    placeholder="Ingrese el motivo por el cual desea rechazar la solicitud"
                    maxlength="200" required minlength="1" maxlength="200"></textarea>
            </div>
    </div>
</div>
<div class="row mt-3">
    <div class="col-md-1">
        <button type="button" class="btn btn-primary"id="anular" data-id=<?php echo $id; ?>>
            Rechazar
        </button>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$('#anular').on('click', function () {

    let id = $(this).data("id");
    let observaciones = $("#comentariosAnulacion").val().trim();

    // Validación
    if (observaciones.length < 1) {

        Swal.fire({
            icon: 'warning',
            title: 'Campo requerido',
            text: 'Debes ingresar el motivo de rechazo.'
        });

        return;
    }

    // Confirmación
    Swal.fire({
        title: '¿Desea rechazar la solicitud?',
        text: "Esta acción enviará la solicitud.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, enviar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33'
    }).then((result) => {

        if (result.isConfirmed) {

            $.ajax({
                url: 'Controlador/Bodega/bapus/anularSolicitudIngreso.php',
                type: 'POST',
                data: {
                    id: id,
                    observaciones: observaciones
                },

                beforeSend: function () {

                    Swal.fire({
                        title: 'Enviando...',
                        text: 'Por favor espera',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                },

                success: function (response) {

                    Swal.close();

                    const [status, mensaje] = response.split('-||-');

                    if (status === '0') {

                        Swal.fire({
                            icon: 'success',
                            title: 'Solicitud enviada',
                            text: mensaje
                        }).then(() => {

                            window.location.href = 'index2.php?view=Vista/Bodega/bapus/bapus_solicitudes';

                        });

                    } else {

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: mensaje
                        });

                    }

                    $("#Btn_MA")
                        .prop("disabled", false)
                        .html('Guardar');

                    console.log(response);
                },

                error: function (xhr, status, error) {

                    Swal.close();

                    Swal.fire({
                        icon: 'error',
                        title: 'Error del servidor',
                        text: 'Ocurrió un problema al procesar la solicitud.'
                    });

                    console.error(error);
                }
            });

        }

    });

});
</script>
</script>
