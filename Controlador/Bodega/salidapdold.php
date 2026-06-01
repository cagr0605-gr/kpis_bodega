<?php
session_start();
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
ob_start();
require_once($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Librerias/vendor/autoload.php");

use Dompdf\Dompdf;
use Dompdf\Options;

// Configuraciones de conexión (Importante: Habilitar errores si tienes problemas)
if (isset($PDOconnection) && ($PDOconnection instanceof PDO)) {
    // Esto ayuda a capturar errores SQL si los hay
    $PDOconnection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
}


const TABLA_ENCABEZADO = 'inventariobodegasalidas';
const TABLA_DETALLE    = 'inventariobodegasalidasdetalle';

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

    $stmtDocumento = $PDOconnection->prepare("
        SELECT
            H.Code AS NumSalida,
            H.Fecha AS Fecha_Salida,
            H.DocNum AS DocNum_Entrada, -- Renombrado para claridad
            H.U_SECUENCIA,
            H.CardCode,
            H.CardName,
            H.Username,
            H.Comentario_salida,
            H.Recibe_nombre,
            H.Recibe_Documento,
            H.placa,
            IB.Cellular,
            IB.SlpName,
            IB.DocDate AS Fecha_Factura,
            IB.Email,
            IB.Observaciones AS Comentarios_Ingreso,
            IBD.Quantity AS Cantidad_Ingresada_Original,
            IBD.cant_salida AS Cantidad_Previamente_Salida,
            D.LineNum_entrada,
            D.ItemCode,
            D.Dscription,
            D.Quantity AS Cantidad_Salida_Actual,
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
        FROM ". TABLA_ENCABEZADO ." H
        INNER JOIN 
            " . TABLA_DETALLE . " D 
                ON H.Code = D.Code_salida
        INNER JOIN
            inventariobodega IB
                ON H.Code_entrada = IB.Code
        INNER JOIN
            inventariobodegadetalle AS IBD
                ON IB.Code = IBD.Code AND D.LineNum_entrada = IBD.LineNum
        WHERE 
            H.Code=:Code
        ORDER BY D.ItemCode
    ");
    
    $stmtDocumento->execute([':Code' => $code]);
    $detallesYCabecera = $stmtDocumento->fetchAll(PDO::FETCH_OBJ);

    if (!$detallesYCabecera) {
        echo 'No se encontró información para el documento solicitado.';
        exit;
    }

    $cabecera = $detallesYCabecera[0];

    // Consulta para el nombre completo del usuario que registra
    $stmtusername = $PDOconnection->prepare("SELECT nom_com, cedula FROM usuarios WHERE username=:username");
    $stmtusername->execute([":username" => $cabecera->Username]);
    $resultadoNombre = $stmtusername->fetch(PDO::FETCH_ASSOC);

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
    foreach ($detallesYCabecera as $detalle) {
        $cantidadSalida = (float) $detalle->Cantidad_Salida_Actual;
        $cantidadIngresada = (float) $detalle->Cantidad_Ingresada_Original;
        $cantidadPreviaSalida = (float) $detalle->Cantidad_Previamente_Salida;
        $cantidadRemanente = $cantidadIngresada - $cantidadPreviaSalida; 

        $precio = (float)$detalle->Price;
        $subtotal = $precio * $cantidadSalida;
        $iva = (float) $detalle->VatSum;
        $totalLinea = (float) $detalle->PriceAfVAT;

        $totales['cantidad'] += $cantidadSalida; 
        $totales['subtotal'] += $subtotal;
        $totales['iva']      += $iva;
        $totales['total']    += $totalLinea;

        $filasHtml .= '
            <tr>
                
                <td>' . htmlspecialchars($detalle->ItemCode) . '</td>
                <td class="text-left">' . htmlspecialchars($detalle->Dscription) . '</td>
                <td>' . strtoupper(htmlspecialchars($detalle->ubicacion)) . '</td>
                <td>' . htmlspecialchars($detalle->OcrName) . '</td>
                <td class="text-center">' . number_format($cantidadIngresada, 2, ',', '.') . '</td>
                <td class="text-center" style="font-weight: bold;">' . number_format($cantidadSalida, 2, ',', '.') . '</td>
                <td class="text-center">' . number_format($cantidadRemanente, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($precio, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($subtotal, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($iva, 2, ',', '.') . '</td>
                <td class="text-right">' . number_format($totalLinea, 2, ',', '.') . '</td>
            </tr>
        ';
    }

    $observaciones = !empty($cabecera->Comentario_salida) ? nl2br(strtoupper(htmlspecialchars($cabecera->Comentario_salida))) : 'Sin comentarios de salida';
    $comentariosIngreso = !empty($cabecera->Comentarios_Ingreso) ? nl2br(htmlspecialchars($cabecera->Comentarios_Ingreso)) : 'Sin comentarios de ingreso';
    $usuarioNombre = $resultadoNombre ? strtoupper(htmlspecialchars($resultadoNombre['nom_com'])) : htmlspecialchars($cabecera->Username);

    $estilos = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 10px; color: #1f2937; margin: 20px; }
            .header { display: table; width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
            .header-logo { display: table-cell; vertical-align: middle; width: auto; }
            .header-logo img { display: block; }
            .header-text { display: table-cell; text-align: right; vertical-align: middle; width: auto; }
            .document-title { font-size: 16px; font-weight: bold; color: #cc0000; margin: 0; padding: 0; line-height: 1.3; } /* Color Salida (Rojo) */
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
            .row-label { color: #64748b; font-weight: 600; font-size: 9px; text-transform: uppercase; width: 35%; padding-right: 15px; }
            .row-value { color: #0f172a; font-size: 10px; font-weight: 500; width: 65%; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            thead th { background: #cc0000; color: #ffffff; padding: 8px 4px; font-size: 8px; text-transform: uppercase; font-weight: bold; } /* Color Salida (Rojo) */
            tbody td { border-bottom: 1px solid #e2e8f0; padding: 6px 4px; font-size: 8px; }
            tbody tr:nth-child(odd) { background: #f8fafc; }
            tfoot td { background: #cc0000; color: #ffffff; padding: 8px 4px; font-size: 9px; font-weight: bold; border-top: 2px solid #cc0000; } /* Color Salida (Rojo) */
            tfoot td.text-right { text-align: right; }
            tfoot td.text-center { text-align: center; }
            .text-left { text-align: left; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .observaciones { margin-top: 16px; border: 1px solid #fecaca; background: #fef2f2; border-radius: 6px; padding: 10px; font-size: 9px; line-height: 1.4; } /* Color Salida (Rojo claro) */
            .firmas { margin-top: 30px; display: table; width: 100%; }
            .firma-box { display: table-cell; width: 50%; vertical-align: top; padding: 15px; border: 1px solid #e2e8f0; border-radius: 6px; margin: 0 5px; background: #fafafa; }
            .firma-title { font-size: 10px; text-transform: uppercase; color: #0f172a; margin-bottom: 40px; font-weight: bold; text-align: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }
            .firma-line { border-top: 1px solid #cbd5e1; margin-top: 50px; padding-top: 5px; }
            .firma-name { font-size: 9px; color: #64748b; text-align: center; }
        </style>
    ';

    $marcaAgua = '';
     if ($estado == "A") {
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
                inset:35%;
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

    $html = $estilos . $marcaAgua .'
        <div class="header">
            <div class="header-logo">' . $logo . '</div>
            <div class="header-text">
                <div class="document-title">SALIDA DE MERCANCÍA DE BODEGA N° ' . htmlspecialchars($cabecera->NumSalida) . '</div>
                <div class="meta">Fecha de Salida: ' . htmlspecialchars($cabecera->Fecha_Salida) . '</div>
            </div>
        </div>
        <div class="info-card">
            <div class="info-grid">
                <div class="info-col">
                    <div class="section-title">Datos de la Salida</div>
                    <table class="data-table">
                        <tr>
                            <td class="row-label">Recibe (Nombre)</td>
                            <td class="row-value">' . strtoupper(htmlspecialchars($cabecera->Recibe_nombre)) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Recibe (Doc)</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->Recibe_Documento) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Vehículo/Placa</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->placa) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Registró Salida</td>
                            <td class="row-value">' . $usuarioNombre . '</td>
                        </tr>
                    </table>
                </div>
                <div class="info-col">
                    <div class="section-title">Cliente / Origen de Factura</div>
                    <table class="data-table">
                        <tr>
                            <td class="row-label">Cliente</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->CardCode . ' - ' . $cabecera->CardName) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">N° Factura Origen</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->U_SECUENCIA) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Fecha Factura</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->Fecha_Factura) . '</td>
                        </tr>
                        <tr>
                            <td class="row-label">Vendedor</td>
                            <td class="row-value">' . htmlspecialchars($cabecera->SlpName) . '</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    
                    <th rowspan="2">Código Ítem</th>
                    <th rowspan="2" class="text-left">Descripción</th>
                    <th rowspan="2">Ubicación</th>
                    <th rowspan="2">C. Costos</th>
                    <th colspan="3" style="text-align: center; border-bottom: 1px solid #ffffff;">Trazabilidad y Stock</th>
                    <th colspan="4" style="text-align: center; border-bottom: 1px solid #ffffff;">Valores de Salida</th>
                </tr>
                <tr>
                    <th>Cant. Ingreso</th>
                    <th>Cant. Salida</th>
                    <th>Stock Final</th>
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
                    <td></td>
                    <td class="text-right">' . number_format($totales['subtotal'], 2, ',', '.') . '</td>
                    <td class="text-right">' . number_format($totales['iva'], 2, ',', '.') . '</td>
                    <td class="text-right">' . number_format($totales['total'], 2, ',', '.') . '</td>
                </tr>
            </tfoot>
        </table>
        <div class="observaciones">
            <div><strong>Comentarios de la Salida:</strong> ' . strtoupper($observaciones) . '</div>
            <div style="margin-top:6px;"><strong>Comentarios de la Entrada (Origen):</strong> ' . strtoupper($comentariosIngreso) . '</div>
        </div>
        <div class="firmas">
            <div class="firma-box">
                <div class="firma-title">Firma Recibe (Cliente/Transporte)</div>
                <div class="firma-line"></div>
                <div class="firma-name">' . strtoupper(htmlspecialchars($cabecera->Recibe_nombre)) . '</div>
                <div class="firma-name" style="margin-top: 5px; font-size: 8px;">C.C./ID: ' . htmlspecialchars($cabecera->Recibe_Documento) . '</div>
            </div>
            <div class="firma-box">
                <div class="firma-title">Firma Entrega Bodega</div>
                <div class="firma-line"></div>
                <div class="firma-name">' . $usuarioNombre . '</div>
                <div class="firma-name" style="margin-top: 5px; font-size: 8px;">Fecha de Salida: ' . htmlspecialchars($cabecera->Fecha_Salida) . '</div>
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
    $dompdf->stream('SalidaBodega_' . $cabecera->NumSalida. '.pdf', ['Attachment' => false]);
    exit;
} catch (Throwable $e) {
    ob_end_clean();
    echo 'Error al generar el PDF: ' . $e->getMessage();
    exit;
}