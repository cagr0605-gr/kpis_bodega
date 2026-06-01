<?php
/**
 * MODO PRUEBA: Generar PDF sin enviar correos
 */

set_time_limit(180);
ini_set('memory_limit', '512M');

require $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Librerias/vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

// ✅ LOGO DINÁMICO
$logo = '';
$logoPath = $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Img/logocompletov3.png';

if (file_exists($logoPath)) {
    $logoData = base64_encode(file_get_contents($logoPath));
    $logo = '<img src="data:image/png;base64,' . $logoData . '" style="height: 65px;" />';
}

// Conexión
date_default_timezone_set('America/Bogota');
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametrosoff.php");

try {
    $pdo = $PDOconnection;

    // 🔥 SOLO 1 REGISTRO PARA PRUEBA
    $sql = "SELECT 
                T1.Code,
                T1.DocDate,
                T1.status, 
                T1.CardName, 
                T2.ItemCode, 
                T2.Dscription, 
                (T2.Quantity - T2.cant_salida) AS TotalEnBodega
            FROM inventariobodega AS T1
            INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
            WHERE DATEDIFF(NOW(), T1.DocDate) >= 150 
              AND (T2.Quantity - T2.cant_salida) > 0
              AND T1.status = 'O'
            LIMIT 5";

    $stmt = $pdo->query($sql);
    $productos = $stmt->fetchAll();

    if (!$productos) {
        exit("No hay datos para prueba.");
    }

    $nombreCliente = utf8_decode($productos[0]['CardName']);

    // 🧾 HTML DEL PDF
    $htmlPdf = "
    <html>
    <head>
        <style>
            body { font-family: Helvetica, sans-serif; color: #333; }
            .header { display: table; width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 10px; }
            .header-logo { display: table-cell; }
            .header-text { display: table-cell; text-align: right; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #004a8d; color: white; padding: 8px; }
            td { border: 1px solid #ddd; padding: 6px; font-size: 11px; }
        </style>
    </head>
    <body>

        <div class='header'>
            <div class='header-logo'>{$logo}</div>
            <div class='header-text'>
                <h3>Aviso Preventivo de Permanencia en Bodega</h3>
                <p>Fecha: " . date('d/m/Y') . "</p>
            </div>
        </div>

        <p>Cliente: <strong>{$nombreCliente}</strong></p>

        <table>
            <thead>
                <tr>
                    <th>Referencia</th>
                    <th>Descripción</th>
                    <th>Cantidad</th>
                    <th>Fecha de Ingreso</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>";

    foreach ($productos as $p) {

        $cantidad = number_format($p['TotalEnBodega'], 2);
        $fecha = date('d/m/Y', strtotime($p['DocDate']));
        $estado = ($p['status'] == 'O') ? 'Abierto' : 'Cerrado';

        $htmlPdf .= "
            <tr>
                <td>{$p['ItemCode']}</td>
                <td>" . utf8_decode($p['Dscription']) . "</td>
                <td align='center'>{$cantidad}</td>
                <td align='center'>{$fecha}</td>
                <td align='center'>{$estado}</td>
            </tr>";
    }

    $htmlPdf .= "
            </tbody>
        </table>

        <p style='margin-top:20px; font-size:10px; color:#777;'>
            Documento generado automáticamente (modo prueba)
        </p>

    </body>
    </html>";

    // 📄 GENERAR PDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($htmlPdf);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $pdfOutput = $dompdf->output();

    // 💾 GUARDAR ARCHIVO
    $ruta = $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/Bodega/pruebas/correo.pdf";
    file_put_contents($ruta, $pdfOutput);

    echo "✅ PDF generado correctamente en:<br>$ruta";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}