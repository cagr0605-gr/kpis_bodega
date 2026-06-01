<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
ob_start();
require_once($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Librerias/vendor/autoload.php");

use Dompdf\Dompdf;
use Dompdf\Options;

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    echo 'ID inválido.';
    exit;
}

try {
    if (!isset($PDOconnection) || !($PDOconnection instanceof PDO)) {
        throw new RuntimeException('Conexión a base de datos no disponible.');
    }

    $stmtCab = $PDOconnection->prepare("
        SELECT *
        FROM bapus_salidas_cabecera
        WHERE id = :id
    ");
    $stmtCab->execute([':id' => $id]);
    $cabecera = $stmtCab->fetch(PDO::FETCH_OBJ);

    if (!$cabecera) {
        echo 'Salida no encontrada.';
        exit;
    }

    $stmtDet = $PDOconnection->prepare("
        SELECT
            T2.id AS id_salida_detalle,
            T2.cantidad,
            T2.precio,
            T2.OcrCode,
            T2.OcrName,
            T3.referencia_bapu,
            T3.grupo_bapu,
            T3.descuento_bapu,
            T3.ubicacion,
            T4.U_SECUENCIA,
            T4.DocNum
        FROM bapus_salidas_detalle AS T2
        LEFT JOIN bapus_entradas_detalle AS T3 ON T2.id_entrada_detalle = T3.id
        LEFT JOIN bapus_entradas_cabecera AS T4 ON T3.id_cabecera = T4.id
        WHERE T2.id_salida = :id
    ");
    $stmtDet->execute([':id' => $id]);
    $detalles = $stmtDet->fetchAll(PDO::FETCH_OBJ);

    if (!$detalles) {
        echo 'No se encontraron registros de detalle.';
        exit;
    }

    $stmtuser = $PDOconnection->prepare("
        SELECT nom_com, cedula
        FROM usuarios
        WHERE username = :username
    ");
    $stmtuser->execute([':username' => $cabecera->username]);
    $userData = $stmtuser->fetch(PDO::FETCH_ASSOC);

    $logo = '';
    $logoPath = $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Img/logocompletov3.png';
    if (file_exists($logoPath)) {
        $logoData = base64_encode(file_get_contents($logoPath));
        $logo = '<img src="data:image/png;base64,' . $logoData . '" style="height: 65px;" />';
    }

    $totalCantidad = 0;
    $totalValor = 0;
    $filasHtml = '';

    foreach ($detalles as $d) {
        $cantidad = (float) $d->cantidad;
        $totalCantidad += $cantidad;

        $precio = $d->precio !== null ? (float) $d->precio : 0;
        $totalLinea = $precio * $cantidad;
        $totalValor += $totalLinea;

        $filasHtml .= '
            <tr>
                <td>' . htmlspecialchars($d->U_SECUENCIA ?? '') . '</td>
                <td>' . htmlspecialchars($d->referencia_bapu ?? '') . '</td>
                <td>' . htmlspecialchars($d->grupo_bapu ?? '') . '</td>
                <td>' . htmlspecialchars($d->ubicacion ?? '') . '</td>
                <td>' . htmlspecialchars($d->OcrName ?? '') . '</td>
                <td class="text-center">' . number_format($cantidad, 2, ',', '.') . '</td>
                <td class="text-right">' . ($d->precio !== null ? number_format($precio, 3, ',', '.') : 'Pendiente') . '</td>
                <td class="text-right">' . ($d->precio !== null ? number_format($totalLinea, 3, ',', '.') : 'Pendiente') . '</td>
            </tr>
        ';
    }

    $estadoTexto = '';
    $badgeColor = '';
    switch ($cabecera->status) {
        case 'P': $estadoTexto = 'PENDIENTE CONTABILIDAD'; $badgeColor = '#f59e0b'; break;
        case 'C': $estadoTexto = 'CERRADO'; $badgeColor = '#10b981'; break;
        case 'A': $estadoTexto = 'ANULADO'; $badgeColor = '#ef4444'; break;
        default:  $estadoTexto = $cabecera->status; $badgeColor = '#6b7280';
    }

    $observaciones = !empty($cabecera->comentario_salida) ? nl2br(htmlspecialchars($cabecera->comentario_salida)) : 'Sin observaciones';
    $nombreUsuario = $userData ? strtoupper(htmlspecialchars($userData['nom_com'])) : strtoupper(htmlspecialchars($cabecera->username));

    $estilos = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 10px; color: #1f2937; margin: 20px; }
            .header { display: table; width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
            .header-logo { display: table-cell; vertical-align: middle; width: auto; }
            .header-logo img { display: block; }
            .header-text { display: table-cell; text-align: right; vertical-align: middle; width: auto; }
            .document-title { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; padding: 0; line-height: 1.3; }
            .meta { font-size: 11px; color: #475569; margin-top: 4px; padding: 0; line-height: 1.3; }
            .info-card { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #ffffff; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
            .info-grid { display: table; width: 100%; }
            .info-col { display: table-cell; width: 50%; vertical-align: top; padding: 0 10px; }
            .info-col:first-child { border-right: 1px solid #e2e8f0; padding-right: 15px; }
            .info-col:last-child { padding-left: 15px; }
            .section-title { font-size: 10px; text-transform: uppercase; color: #0f172a; margin-bottom: 10px; font-weight: bold; letter-spacing: 0.5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
            .data-table { width: 100%; border-collapse: collapse; }
            .data-table tr { border-bottom: none; }
            .data-table td { padding: 4px 0; border: none; vertical-align: top; }
            .row-label { color: #64748b; font-weight: 600; font-size: 9px; text-transform: uppercase; width: 30%; padding-right: 15px; }
            .row-value { color: #0f172a; font-size: 10px; font-weight: 500; width: 70%; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            thead th { background: #0f172a; color: #ffffff; padding: 8px 4px; font-size: 9px; text-transform: uppercase; font-weight: bold; }
            tbody td { border-bottom: 1px solid #e2e8f0; padding: 6px 4px; font-size: 9px; }
            tbody tr:nth-child(odd) { background: #f8fafc; }
            tfoot td { background: #0f172a; color: #ffffff; padding: 8px 4px; font-size: 10px; font-weight: bold; border-top: 2px solid #0f172a; }
            tfoot td.text-right { text-align: right; }
            tfoot td.text-center { text-align: center; }
            .text-left { text-align: left; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .observaciones { margin-top: 16px; border: 1px solid #c7d2fe; background: #eef2ff; border-radius: 6px; padding: 10px; font-size: 9px; line-height: 1.4; }
            .firmas { margin-top: 30px; display: table; width: 100%; }
            .firma-box { display: table-cell; width: 50%; vertical-align: top; padding: 15px; border: 1px solid #e2e8f0; border-radius: 6px; margin: 0 5px; background: #fafafa; }
            .firma-title { font-size: 10px; text-transform: uppercase; color: #0f172a; margin-bottom: 40px; font-weight: bold; text-align: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }
            .firma-line { border-top: 1px solid #cbd5e1; margin-top: 50px; padding-top: 5px; }
            .firma-name { font-size: 9px; color: #64748b; text-align: center; }
            .estado-badge { display: inline-block; padding: 3px 10px; border-radius: 4px; color: #fff; font-size: 10px; font-weight: bold; background-color: ' . $badgeColor . '; }
        </style>
    ';

    $marcaAgua = '';
    if ($cabecera->status === 'A') {
        $marcaAgua = '
            <style>
            .sello-anulado-texto {
                position: fixed;
                top: 40%;
                left: 53%;
                transform: translate(-50%, -50%) rotate(-15deg);
                font-size: 90px;
                font-weight: bold;
                color: rgba(200, 0, 0, 0.20);
                text-transform: uppercase;
                z-index: 0;
                letter-spacing: 8px;
                border: 12px solid rgba(200, 0, 0, 0.35);
                border-radius: 50%;
                padding: 10px;
                opacity: 0.25;
            }
            </style>
            <div class="sello-anulado-texto">ANULADO</div>
        ';
    }

    $html = $estilos . $marcaAgua . '
        <div class="header">
            <div class="header-logo">' . $logo . '</div>
            <div class="header-text">
                <div class="document-title">Salida de Mercancía de Bodega</div>
                <div class="meta">Salida #' . htmlspecialchars($cabecera->id) . ' &nbsp;|&nbsp; Estado: <span class="estado-badge">' . $estadoTexto . '</span></div>
            </div>
        </div>
        <div class="info-card">
            <div class="info-grid">
                <div class="info-col">
                    <div class="section-title">Datos Generales</div>
                    <table class="data-table">
                        <tr>
                            <td class="row-label">Fecha salida</td>
                            <td class="row-value">' . date("d/m/Y H:i", strtotime($cabecera->Fecha)) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Usuario</td>
                            <td class="row-value">' . $nombreUsuario . '</td>
                        </tr>
                    </table>
                </div>
                <div class="info-col">
                    <div class="section-title">Recibe</div>
                    <table class="data-table">
                        <tr>
                            <td class="row-label">Nombre</td>
                            <td class="row-value">' . strtoupper(htmlspecialchars($cabecera->Nombre_recibe)) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Cédula</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->Cedula_recibe) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Proveedor</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->Nombre_proveedor) . ' (' . htmlspecialchars($cabecera->Codigo_proveedor) . ')</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Factura</th>
                    <th>Ref. BAPU</th>
                    <th>Grupo</th>
                    <th>Ubicación</th>
                    <th>Almacén</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>' . $filasHtml . '</tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right" style="text-align: right; font-weight: bold;">TOTALES:</td>
                    <td class="text-center">' . number_format($totalCantidad, 2, ',', '.') . '</td>
                    <td></td>
                    <td class="text-right">' . number_format($totalValor, 3, ',', '.') . '</td>
                </tr>
            </tfoot>
        </table>
        <div class="observaciones">
            <div><strong>Observaciones:</strong> ' . $observaciones . '</div>
        </div>
        <div class="firmas">
            <div class="firma-box">
                <div class="firma-title">Firma Quien Recibe</div>
                <div class="firma-line"></div>
                <div class="firma-name">' . strtoupper(htmlspecialchars($cabecera->Nombre_recibe)) . '</div>
                <div class="firma-name" style="margin-top: 5px; font-size: 8px;">C.C./NIT: ' . htmlspecialchars($cabecera->Cedula_recibe) . '</div>
            </div>
            <div class="firma-box">
                <div class="firma-title">Firma Entrega Bodega</div>
                <div class="firma-line"></div>
                <div class="firma-name">' . $nombreUsuario . '</div>
                <div class="firma-name" style="margin-top: 5px; font-size: 8px;">Fecha: ' . date('d/m/Y') . '</div>
            </div>
        </div>
    ';

    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'Arial');
    $options->set('dpi', 110);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('letter', 'portrait');
    $dompdf->render();
    $dompdf->stream('SalidaBodega_' . $cabecera->id . '.pdf', ['Attachment' => false]);
    exit;
} catch (Throwable $e) {
    ob_end_clean();
    echo 'Error al generar el PDF: ' . $e->getMessage();
    exit;
}
