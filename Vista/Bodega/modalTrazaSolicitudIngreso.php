<?php
// modalTrazaSolicitud.php - Visor de Trazabilidad exclusivo para SOLICITUDES
require_once $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php";
date_default_timezone_set('America/Bogota'); 

$pdo = $PDOconnection; 
$codeSolicitud = $_GET['code'] ?? null;

if (empty($codeSolicitud)) {
    echo "<p class='text-danger'>Error: Código de solicitud no especificado.</p>";
    exit;
}

// 1. OBTENER DATOS DE LA SOLICITUD
$stmtSol = $pdo->prepare("SELECT 
                            DocNum, 
                            U_SECUENCIA,
                            CardName, 
                            username, 
                            Fecha, 
                            status_autorizacion_ingreso, 
                            status 
                        FROM 
                            inventariobodegasol 
                        WHERE Code = :C");
$stmtSol->execute([':C' => $codeSolicitud]);
$sol = $stmtSol->fetch(PDO::FETCH_ASSOC);

if (!$sol) {
    echo "<p class='text-danger'>Solicitud no encontrada.</p>";
    exit;
}

// 2. CONSULTAR LOGS EXCLUSIVOS DE ESTA SOLICITUD
$stmtLogs = $pdo->prepare("
    SELECT fecha_modificacion, usuario_id, nombre_campo, valor_nuevo, comentario 
    FROM inventario_log_modificaciones 
    WHERE tabla_nombre = 'inventariobodegasol' AND registro_id = :C 
    ORDER BY fecha_modificacion ASC
");
$stmtLogs->execute([':C' => $codeSolicitud]);
$logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

// 3. PROCESAR EVENTOS
$eventos = [];

// Evento inicial (Creación)
$eventos[] = [
    'Fecha' => $sol['Fecha'],
    'User'  => $sol['username'],
    'Tipo'  => 'CREACIÓN',
    'Clase' => 'table-primary',
    'Det'   => "Solicitud creada para factura SAP <b>{$sol['U_SECUENCIA']}</b>. Cliente: {$sol['CardName']}"
];

foreach ($logs as $l) {
    $clase = ""; $tipo = ""; $det = $l['comentario'];

    if ($l['nombre_campo'] === 'status_autorizacion_ingreso') {
        if ($l['valor_nuevo'] === 'A') { $tipo = "APROBACIÓN"; $clase = "table-success"; }
        elseif ($l['valor_nuevo'] === 'R') { $tipo = "RECHAZO"; $clase = "table-danger"; }
    } 
    elseif ($l['nombre_campo'] === 'status') {
        if ($l['valor_nuevo'] === 'A') { $tipo = "ANULACIÓN"; $clase = "table-warning"; }
        elseif ($l['valor_nuevo'] === 'C') { $tipo = "CIERRE"; $clase = "table-secondary"; $det = "Solicitud procesada y convertida en entrada."; }
    }

    if ($tipo != "") {
        $eventos[] = ['Fecha' => $l['fecha_modificacion'], 'User' => $l['usuario_id'], 'Tipo' => $tipo, 'Clase' => $clase, 'Det' => $det];
    }
}
?>

<div class="container-fluid">
    <div class="alert alert-info py-2">
        <i class="fa fa-info-circle"></i> Historial de gestión para la Solicitud #<b><?php echo $codeSolicitud; ?></b>
    </div>

    <table class="table table-sm table-hover border">
        <thead class="bg-light">
            <tr>
                <th>Fecha/Hora</th>
                <th>Usuario</th>
                <th>Estado</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($eventos as $ev): ?>
                <tr class="<?php echo $ev['Clase']; ?>">
                    <td style="font-size: 0.85em;"><?php echo date('d/m/Y h:i A', strtotime($ev['Fecha'])); ?></td>
                    <td><strong><?php echo $ev['User']; ?></strong></td>
                    <td><span class="badge badge-secondary"><?php echo $ev['Tipo']; ?></span></td>
                    <td><?php echo $ev['Det']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h5 class="mt-4"><i class="fa fa-list"></i> Ítems de la Solicitud</h5>
    <table class="table table-sm table-bordered">
        <thead>
            <tr>
                <th>Ítem</th>
                <th>Descripción</th>
                <th class="text-center">Cant. Solicitada</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmtD = $pdo->prepare("SELECT ItemCode, Dscription, Quantity, ubicacion FROM inventariobodegadetallesol WHERE Code = :C");
            $stmtD->execute([':C' => $codeSolicitud]);
            foreach ($stmtD->fetchAll() as $det): ?>
                <tr>
                    <td><?php echo $det['ItemCode']; ?></td>
                    <td><?php echo $det['Dscription']; ?></td>
                    <td class="text-center"><?php echo number_format($det['Quantity'], 0); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>