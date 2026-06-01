<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
ob_start();
require_once($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Librerias/vendor/autoload.php");

use Dompdf\Dompdf;
use Dompdf\Options;

const TABLA_ENCABEZADO = 'inventariobodega';
const TABLA_DETALLE    = 'inventariobodegadetalle';

$code = isset($_GET['code']) ? (int) $_GET['code'] : 0;
$estado = $_GET['estado'] ?? NULL;

if ($code <= 0) {
    echo 'Código inválido.';
    exit;
}

try {
    if (!isset($PDOconnection) || !($PDOconnection instanceof PDO)) {
        throw new RuntimeException('Conexión a base de datos no disponible.');
    }

    $stmtHeader = $PDOconnection->prepare("
        SELECT 
            Code,
            DocEntry,
            DocNum,
            U_SECUENCIA,
            DATE(Fecha) AS FechaRegistro,
            DocDate,
            SlpCode,
            SlpName,
            CardCode,
            CardName,
            Email,
            Cellular,
            Comments,
            Observaciones,
            username,
            status
        FROM " . TABLA_ENCABEZADO . "
        WHERE Code = :code
        LIMIT 1
    ");
    $stmtHeader->execute([':code' => $code]);
    $cabecera = $stmtHeader->fetch(PDO::FETCH_OBJ);

    if (!$cabecera) {
        echo 'No se encontró información para el documento solicitado.';
        exit;
    }

    $stmtDetalle = $PDOconnection->prepare("
        SELECT 
            ItemCode,
            Dscription,
            Quantity,
            LineNum,
            Price,
            WhsCode,
            StockPrice,
            OcrCode,
            OcrName,
            TaxCode,
            Rate,
            VatSum,
            PriceAfVAT,
            DiscPrcnt,
            PriceBefDi
        FROM " . TABLA_DETALLE . "
        WHERE Code = :code
        ORDER BY LineNum ASC
    ");
    $stmtDetalle->execute([':code' => $code]);
    $detalles = $stmtDetalle->fetchAll(PDO::FETCH_OBJ);

    if (!$detalles) {
        echo 'No se encontraron registros de detalle para este documento.';
        exit;
    }

    $stmtusername = $PDOconnection->prepare("SELECT
                                            nom_com,
                                            cedula
                                        FROM 
                                            usuarios
                                        WHERE
                                            username=:username"
                                            );


    $stmtusername->execute([":username" => $cabecera->username]);
    $resultadoNombre = $stmtusername->fetchAll(PDO::FETCH_ASSOC);

    $logo = '';
    $logoPath = $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Img/logocompletov3.png';
    if (file_exists($logoPath)) {
        $logoData = base64_encode(file_get_contents($logoPath));
        $logo = '<img src="data:image/png;base64,' . $logoData . '" style="height: 65px;" />';
    }

    $totales = [
        'cantidad' => 0,
        'subtotal' => 0,
        'iva'      => 0,
        'total'    => 0
    ];

    $filasHtml = '';
    foreach ($detalles as $detalle) {
        $cantidad = (float) $detalle->Quantity;
        $precio = (float) $detalle->Price;
        $subtotal = $precio * $cantidad;
        $iva = (float) $detalle->VatSum;
        $totalLinea = (float) $detalle->PriceAfVAT;

        $totales['cantidad'] += $cantidad;
        $totales['subtotal'] += $subtotal;
        $totales['iva']      += $iva;
        $totales['total']    += $totalLinea;

        $filasHtml .= '
            <tr>
                <td>' . htmlspecialchars($detalle->LineNum) . '</td>
                <td>' . htmlspecialchars($detalle->ItemCode) . '</td>
                <td class="text-left">' . htmlspecialchars($detalle->Dscription) . '</td>
                <td>' . htmlspecialchars($detalle->WhsCode) . '</td>
                <td>' . htmlspecialchars($detalle->OcrCode) . '</td>
                <td class="text-center">' . number_format($cantidad, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($precio, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($subtotal, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($iva, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($totalLinea, 2, ',', '.') . '</td>
            </tr>
        ';
    }

    $observaciones = !empty($cabecera->Observaciones) ? nl2br(htmlspecialchars($cabecera->Observaciones)) : 'Sin observaciones';
    $comentarios = !empty($cabecera->Comments) ? nl2br(htmlspecialchars($cabecera->Comments)) : 'Sin comentarios';

    $marcaAgua = '';
    if ($estado === "A") {

        $selloPath = $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Img/sello_anulado.png';
        $selloBase64 = '';

        if (file_exists($selloPath)) {
            $selloBase64 = base64_encode(file_get_contents($selloPath));
        }

        $marcaAgua = '
            <style>
            .sello-anulado {
                position: fixed;
                top: 45%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-20deg);
                width: 600px;
                height: 600px;
                border: 12px solid rgba(200, 0, 0, 0.35);
                border-radius: 50%;
                z-index: 0;
                opacity: 0.25;
            }

            .sello-anulado:before {
                content: "";
                position: absolute;
                inset:35%,
                border: 6px solid rgba(200, 0, 0, 0.35);
                border-radius: 50%;
            }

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
                padding:10px;
                opacity: 0.25;
            }
        </style>

        
        <div class="sello-anulado-texto"> ANULADO</div>
    ';
    }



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
            .observaciones { margin-top: 16px;  background: #ffffff; border-radius: 6px; padding: 10px; font-size: 9px; line-height: 1.4; }
            .firmas { margin-top: 30px; display: table; width: 100%; }
            .firma-box { display: table-cell; width: 50%; vertical-align: top; padding: 15px; border: 1px solid #ffff; border-radius: 6px; margin: 0 5px; background: #ffff; }
            .firma-title { font-size: 10px; text-transform: uppercase; color: #0f172a; margin-bottom: 40px; font-weight: bold; text-align: center; padding-bottom: 5px; }
            .firma-line { border-top: 1px solid #cbd5e1; margin-top: 50px; padding-top: 5px; }
            .firma-name { font-size: 9px; color: #64748b; text-align: center; }
        </style>
    ';

    $html = $estilos . $marcaAgua .'
        <div class="header">
            <div class="header-logo">' . $logo . '</div>
            <div class="header-text">
                <div class="document-title">Ingreso de Mercancía a Bodega</div>
                <div class="meta">Registro #' . htmlspecialchars($cabecera->Code) . ' &nbsp;|&nbsp; Factura ' . htmlspecialchars($cabecera->U_SECUENCIA) . '</div>
            </div>
        </div>
        <div class="info-card">
            <div class="info-grid">
                <div class="info-col">
                    <div class="section-title">Datos Generales</div>
                    <table class="data-table">
                        <tr>
                            <td class="row-label">Fecha ingreso</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->FechaRegistro) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Fecha factura</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->DocDate) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">DocEntry SAP</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->DocEntry) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Creado por</td>
                            <td class="row-value">' . strtoupper(htmlspecialchars($resultadoNombre[0]['nom_com'])) . '</td>
                        </tr>
                    </table>
                </div>
                <div class="info-col">
                    <div class="section-title">Cliente</div>
                    <table class="data-table">
                        <tr>
                            <td class="row-label">Código / Nombre</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->CardCode . ' - ' . $cabecera->CardName) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Email</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->Email) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Celular</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->Cellular) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Vendedor</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->SlpCode . ' - ' . $cabecera->SlpName) . '</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Ln</th>
                    <th>Código</th>
                    <th class="text-left">Descripción</th>
                    <th>Almacén</th>
                    <th>C. Costos</th>
                    <th>Cantidad</th>
                    <th>Precio Unit.</th>
                    <th>Subtotal</th>
                    <th>IVA</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>' . $filasHtml . '</tbody>
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right" style="text-align: right; font-weight: bold;">TOTALES:</td>
                    <td class="text-center">' . number_format($totales['cantidad'], 2, ',', '.') . '</td>
                    <td></td>
                    <td class="text-right">' . number_format($totales['subtotal'], 2, ',', '.') . '</td>
                    <td class="text-right">' . number_format($totales['iva'], 2, ',', '.') . '</td>
                    <td class="text-right">' . number_format($totales['total'], 2, ',', '.') . '</td>
                </tr>
            </tfoot>
        </table>
        <div class="observaciones">
            <div><strong>Observaciones:</strong> ' . $observaciones . '</div>
            <div style="margin-top:6px;"><strong>Comentarios SAP:</strong> ' . $comentarios . '</div>
        </div>
        <div class="firmas">
            <div class="firma-box">
                <div class="firma-title">Firma Cliente</div>
                <div class="firma-line"></div>
                <div class="firma-name">' . htmlspecialchars($cabecera->CardName) . '</div>
                <div class="firma-name" style="margin-top: 5px; font-size: 8px;">C.C./NIT: ' . htmlspecialchars($cabecera->CardCode) . '</div>
            </div>
            <div class="firma-box">
                <div class="firma-title">Firma Entrega Bodega</div>
                <div class="firma-line"></div>
                <div class="firma-name">Responsable de Bodega</div>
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
    $dompdf->stream('IngresoBodega_' . $cabecera->DocNum . '.pdf', ['Attachment' => false]);
    exit;
} catch (Throwable $e) {
    ob_end_clean();
    echo 'Error al generar el PDF: ' . $e->getMessage();
    exit;
}