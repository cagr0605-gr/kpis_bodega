<?php
// modalTraza.php - Visor de Trazabilidad Maestra Universal (Historial Permanente)
require_once $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php";
date_default_timezone_set('America/Bogota'); 

$pdo = $PDOconnection; 
$codeEntrada = $_GET['code'] ?? null;

if (empty($codeEntrada)) {
    echo "<p class='text-danger'>Error: Código de entrada no especificado.</p>";
    exit;
}

// --------------------------------------------------------------------------
// 1. FUNCIONES DE CONSULTA (Sin filtros de estado para ver historial completo)
// --------------------------------------------------------------------------

function obtenerDatosCabecera($pdo, $codeEntrada) {
    // Obtenemos los datos originales de creación
    $stmt = $pdo->prepare("SELECT DocNum, U_SECUENCIA, CardName, username, Fecha, BaseEntry, status FROM inventariobodega WHERE Code = :CodeEntrada");
    $stmt->execute([':CodeEntrada' => $codeEntrada]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function obtenerLogEventosEntrada($pdo, $codeEntrada) {
    $stmt = $pdo->prepare("
        SELECT L.fecha_modificacion, L.usuario_id, L.nombre_campo, L.valor_anterior, L.valor_nuevo, L.comentario
        FROM inventario_log_modificaciones L
        WHERE L.tabla_nombre = 'inventariobodega' AND L.registro_id = :CodeEntrada
        ORDER BY L.fecha_modificacion ASC
    ");
    $stmt->execute([':CodeEntrada' => $codeEntrada]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerMovimientosSalida($pdo, $codeEntrada) {
    // Traemos TODAS las salidas asociadas, incluso las anuladas para la trazabilidad
    $stmt = $pdo->prepare("
        SELECT HS.Code AS CodeSalida, HS.Fecha AS FechaSalida, HS.Username AS UsuarioSalida, 
               DS.Quantity AS CantidadSalida, DS.ItemCode, HS.status
        FROM inventariobodegasalidas HS 
        INNER JOIN inventariobodegasalidasdetalle DS ON HS.Code = DS.Code_salida
        WHERE HS.Code_entrada = :CodeEntrada
        ORDER BY HS.Fecha ASC
    ");
    $stmt->execute([':CodeEntrada' => $codeEntrada]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerNombreUsuario($usuarioID, $pdo) {
    if (empty($usuarioID)) return "Sistema/Automático";
    $stmt = $pdo->prepare("SELECT nom_com FROM usuarios WHERE username = :Username"); 
    $stmt->execute([':Username' => $usuarioID]);
    return $stmt->fetchColumn() ?: htmlspecialchars($usuarioID); 
}

function obtenerSaldos($pdo, $codeEntrada) {
    $stmt = $pdo->prepare("SELECT ItemCode, Dscription, Quantity, cant_salida FROM inventariobodegadetalle WHERE Code = :C");
    $stmt->execute([':C' => $codeEntrada]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --------------------------------------------------------------------------
// 2. CONSOLIDACIÓN DE EVENTOS
// --------------------------------------------------------------------------

$eventosMaestros = [];
$datosCabecera = obtenerDatosCabecera($pdo, $codeEntrada); 

if ($datosCabecera) {
    // A. SIEMPRE AGREGAR CREACIÓN (Punto de partida)
    $baseReq = !empty($datosCabecera['BaseEntry']) ? ' | Base Solicitud: ' . $datosCabecera['BaseEntry'] : '';
    $eventosMaestros[] = [
        'Fecha' => $datosCabecera['Fecha'], 
        'User' => $datosCabecera['username'], 
        'Tipo' => 'CREACIÓN',
        'Detalle' => "<b>Origen del Documento:</b> Entrada Cód: $codeEntrada | Factura: {$datosCabecera['U_SECUENCIA']} | Cliente: {$datosCabecera['CardName']}$baseReq",
        'Clase' => 'table-primary', 
        'Prioridad' => 10
    ];

    // B. LOGS DE MODIFICACIÓN (Ciclo de vida de la Entrada)
    foreach (obtenerLogEventosEntrada($pdo, $codeEntrada) as $log) {
        $tipo = ''; $desc = ''; $clase = ''; $pri = 50;

        if ($log['nombre_campo'] === 'status_aprobacion_anulacion') {
            if ($log['valor_nuevo'] === 'P') { $tipo = 'SOLICITUD ANULACIÓN'; $desc = 'Se inició proceso para anular este documento.'; $clase = 'table-warning'; $pri = 30; } 
            elseif ($log['valor_nuevo'] === 'S') { $tipo = 'APROBACIÓN ANULACIÓN'; $desc = 'La solicitud de anulación fue aprobada por gerencia.'; $clase = 'table-success'; $pri = 35; } 
            elseif ($log['valor_nuevo'] === 'N') { $tipo = 'RECHAZO ANULACIÓN'; $desc = 'La solicitud de anulación fue rechazada.'; $clase = 'table-danger'; $pri = 40; }
        } 
        elseif ($log['nombre_campo'] === 'status') {
            if ($log['valor_nuevo'] === 'A') { $tipo = 'ANULACIÓN DEFINITIVA'; $desc = '<b>EL DOCUMENTO HA SIDO ANULADO.</b> El stock ya no está disponible.'; $clase = 'table-danger'; $pri = 95; } 
            elseif ($log['valor_nuevo'] === 'O' && $log['valor_anterior'] === 'C') { $tipo = 'REAPERTURA'; $desc = 'Entrada reactivada a ABIERTO por retorno de ítems.'; $clase = 'table-success'; $pri = 80; }
            elseif ($log['valor_nuevo'] === 'C') { $tipo = 'CIERRE'; $desc = 'Documento cerrado por agotamiento de existencias.'; $clase = 'table-secondary'; $pri = 100; }
        }
        elseif ($log['nombre_campo'] === 'comentario_rechazo_anulacion') { $tipo = 'MOTIVO RECHAZO'; $desc = "Obs: " . $log['valor_nuevo']; $clase = 'table-danger'; $pri = 41; }
        elseif ($log['nombre_campo'] === 'comentario_solicitud_anulacion') { $tipo = 'MOTIVO SOLICITUD'; $desc = "Obs: " . $log['valor_nuevo']; $clase = 'table-warning'; $pri = 31; }

        if ($tipo) {
            $eventosMaestros[] = ['Fecha' => $log['fecha_modificacion'], 'User' => $log['usuario_id'], 'Tipo' => $tipo, 'Detalle' => $desc, 'Clase' => $clase, 'Prioridad' => $pri];
        }
    }

    // C. MOVIMIENTOS DE SALIDA (Para ver qué pasó antes de la anulación)
    foreach (obtenerMovimientosSalida($pdo, $codeEntrada) as $mov) {
        // Si la salida está activa
        if ($mov['status'] === 'O') {
            $eventosMaestros[] = [
                'Fecha' => $mov['FechaSalida'], 'User' => $mov['UsuarioSalida'], 'Tipo' => 'SALIDA',
                'Detalle' => "Despacho de " . number_format($mov['CantidadSalida'], 0) . " und. de {$mov['ItemCode']} (Salida #{$mov['CodeSalida']})",
                'Clase' => 'table-info', 'Prioridad' => 60
            ];
        } 
        // Si la salida fue anulada, lo mostramos como un evento de reversión
        else if ($mov['status'] === 'A') {
            $eventosMaestros[] = [
                'Fecha' => $mov['FechaSalida'], 'User' => $mov['UsuarioSalida'], 'Tipo' => 'SALIDA ANULADA',
                'Detalle' => "<del>Despacho de " . number_format($mov['CantidadSalida'], 0) . " und. de {$mov['ItemCode']} (Salida #{$mov['CodeSalida']})</del>",
                'Clase' => 'table-light text-muted', 'Prioridad' => 61
            ];
        }
    }
}

// ORDENAR CRONOLÓGICAMENTE
usort($eventosMaestros, function($a, $b) {
    return strtotime($a['Fecha']) <=> strtotime($b['Fecha']) ?: $a['Prioridad'] <=> $b['Prioridad'];
});

// --------------------------------------------------------------------------
// 3. DISEÑO
// --------------------------------------------------------------------------
?>

<style>
    .tabla-scroll-fijo {
        max-height: 200px;
        overflow-y: auto;
        border: 1px solid #ccc;
        border-radius: 4px;
    }
    .tabla-scroll-fijo thead th {
        position: sticky;
        top: 0;
        background-color: #f8f9fa !important;
        z-index: 10;
        box-shadow: inset 0 -1px 0 #ccc;
    }
    
</style>



<div class="container-fluid p-3">
    <div class="alert <?= ($datosCabecera['status'] == 'A') ? 'alert-danger' : 'alert-info' ?> mb-3 shadow-sm">
        <h4 class="mb-0">
            <i class="fa fa-history"></i> Trazabilidad: Entrada #<?= $codeEntrada ?> 
            <span class="pull-right">Estado: <b><?= ($datosCabecera['status'] == 'A') ? 'ANULADO' : (($datosCabecera['status'] == 'C') ? 'CERRADO' : 'ABIERTO') ?></b></span>
        </h4>
    </div>

    <div class="tabla-scroll-fijo">
        <table class="table table-hover table-bordered mb-0">
            <thead>
                <tr class="text-center">
                    <th style="width: 180px;">Fecha / Hora</th>
                    <th style="width: 180px;">Usuario</th>
                    <th style="width: 150px;">Evento</th>
                    <th>Detalle Minucioso</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($eventosMaestros as $ev): ?>
                    <tr class="<?= $ev['Clase'] ?>">
                        <td class="small text-center"><?= date('d/m/Y h:i:s A', strtotime($ev['Fecha'])) ?></td>
                        <td><strong><?= obtenerNombreUsuario($ev['User'], $pdo) ?></strong></td>
                        <td class="text-center"><span class="badge badge-dark text-dark"><?= $ev['Tipo'] ?></span></td>
                        <td><?= $ev['Detalle'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<h4 class="mt-4"><i class="fa fa-cubes"></i> Resumen de Stock Actual</h4>
<table class="table table-sm table-bordered table-striped mt-2 shadow-sm">
    <thead class="bg-secondary text-white">
        <tr class="text-center">
            <th>Item</th>
            <th>Descripción</th>
            <th>Ingresado</th>
            <th>Consumido</th>
            <th>Saldo</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach (obtenerSaldos($pdo, $codeEntrada) as $s): 
            // Cálculo de valores
            $estaAnulado = ($datosCabecera['status'] === 'A');
            $cantIngreso = $estaAnulado ? 0 : $s['Quantity'];
            $consumido   = $s['cant_salida'];
            $saldo       = $estaAnulado ? 0 : ($s['Quantity'] - $s['cant_salida']);

            // Formato Condicional de Fila
            $filaClase = '';
            if ($estaAnulado) {
                $filaClase = 'table-danger text-muted'; // Rojo tenue si está anulado
            } elseif ($saldo <= 0) {
                $filaClase = 'table-success'; // Verde si se completó el despacho
            }
        ?>
            <tr class="<?= $filaClase ?>">
                <td class="align-middle"><?= $s['ItemCode'] ?></td>
                <td class="align-middle"><?= $s['Dscription'] ?></td>
                <td class="text-right align-middle"><?= number_format($cantIngreso, 0) ?></td>
                <td class="text-right align-middle text-danger">
                    <?= ($consumido > 0) ? number_format($consumido, 0) : '0' ?>
                </td>
                <td class="text-right align-middle bg-warning" style="border-left: 2px solid #555 !important;">
                    <strong>
                        <?= number_format($saldo, 0)?>
                    </strong>
                </td>
            </tr>
        <?php endforeach; ?>
