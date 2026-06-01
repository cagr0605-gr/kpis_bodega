<?php
set_time_limit(180);
ini_set('memory_limit', '512M');

require $_SERVER['DOCUMENT_ROOT'] . "/Intranet/Librerias/vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dompdf\Dompdf;
use Dompdf\Options;

// LOGO PDF
$logo = '';
$logoPath = $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Img/logocompletov3.png';

if (file_exists($logoPath)) {
    $logoData = base64_encode(file_get_contents($logoPath));
    $logo = '<img src="data:image/png;base64,' . $logoData . '" style="height: 65px;" />';
}

date_default_timezone_set('America/Bogota');
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametrosoff.php");

try {
    $pdo = $PDOconnection;

    // 🔥 SOLO UN CLIENTE (para prueba)
    $sql = "SELECT 
                T1.Code,
                T1.DocDate,
                T1.status, 
                T1.CardName, 
                T1.Email,
                T1.SlpName,
                V.Email AS EmailVendedor, 
                T2.ItemCode, 
                T2.Dscription, 
                (T2.Quantity - T2.cant_salida) AS TotalEnBodega,
                DATEDIFF(NOW(), T1.DocDate) AS Dias_Antiguedad
            FROM inventariobodega AS T1
            INNER JOIN inventariobodegadetalle AS T2 ON T1.Code = T2.Code
            LEFT JOIN inventariobodega_vendedores_correos AS V ON T1.SlpCode = V.SlpCode
            WHERE DATEDIFF(NOW(), T1.DocDate) >= 150 
              AND (T2.Quantity - T2.cant_salida) > 0
              AND T1.status = 'O'
            LIMIT 5";

    $stmt = $pdo->query($sql);
    $productos = $stmt->fetchAll();

    if (!$productos) {
        exit("No hay datos para prueba.");
    }

    // 🔥 DATOS COMO PRODUCCIÓN
    $nombreCliente = utf8_decode($productos[0]['CardName']);
    $nombreVendedor = $productos[0]['SlpName'];
    $emailVendedor = $productos[0]['EmailVendedor'];

    // ================= PDF =================
    $htmlPdf = "
    <html>
    <head>
        <style>
            body { font-family: 'Helvetica', sans-serif; color: #333; }
            .header { display: table; width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
            .header-logo { display: table-cell; }
            .header-text { display: table-cell; text-align: right; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #004a8d; color: white; padding: 10px; font-size: 13px; }
            td { border: 1px solid #ddd; padding: 8px; font-size: 11px; }
        </style>
    </head>
    <body>

        <div class='header'>
            <div class='header-logo'>{$logo}</div>
            <div class='header-text'>
                <div>Aviso Preventivo de Permanencia en Bodega</div>
                <div>Fecha: " . date('d/m/Y') . "</div>
            </div>
        </div>

        <p>Estimado cliente <strong>$nombreCliente</strong>,</p>

        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Cantidad</th>
                    <th>Antigüedad</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>";

    foreach ($productos as $p) {

        $fecha = date('d/m/Y', strtotime($p['DocDate']));
        $estado = ($p['status'] == 'O') ? 'Abierto' : 'Cerrado';

        $htmlPdf .= "
        <tr>
            <td>{$p['ItemCode']}</td>
            <td>" . utf8_decode($p['Dscription']) . "</td>
            <td>{$p['TotalEnBodega']}</td>
            <td>{$p['Dias_Antiguedad']} días</td>
            <td>{$fecha}</td>
            <td>{$estado}</td>
        </tr>";
    }

    $htmlPdf .= "</tbody></table></body></html>";

    $dompdf = new Dompdf(new Options());
    $dompdf->loadHtml($htmlPdf);
    $dompdf->render();
    $pdfOutput = $dompdf->output();

    // ================= CORREO =================
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = 'mail.transpiedecuesta.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'noreply@transpiedecuesta.com';
    $mail->Password = '$iste#mas2022';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;

    $mail->setFrom('noreply@transpiedecuesta.com', 'Intranet Transpiedecuesta');

    // 🔴 SOLO CORREO DE PRUEBA
    $mail->addAddress('analista.datos@transpiedecuesta.com.co', $nombreCliente);

    // (opcional) mantener CC como en producción
    if (!empty($emailVendedor)) {
        $mail->addCC($emailVendedor, $nombreVendedor);
    }

    $mail->isHTML(true);

    // 🔥 MISMO ASUNTO
    $mail->Subject = utf8_decode("Aviso Preventivo: Salida de Mercancía - $nombreCliente");

    // 🔥 MISMO CUERPO EXACTO
    $cuerpo = "
    <div style='font-family: Arial, sans-serif;'>
        <h3 style='color: #004a8d;'>Notificaci&oacute;n de Inventario en Custodia</h3>
        <p>Cordial Saludo,</p>
        <p>Como parte de nuestro compromiso con la <b>eficiencia log&iacute;stica</b> de nuestros clientes, le compartimos el estado de sus productos con una permanencia superior a los <b>150 d&iacute;as</b> en nuestras bodegas.</p>
        <p>Este reporte tiene como fin brindarle mayor visibilidad sobre la rotaci&oacute;n de su stock, permiti&eacute;ndole gestionar sus despachos con antelaci&oacute;n y aprovechar al m&aacute;ximo nuestro periodo de cortes&iacute;a de 180 d&iacute;as.</p>
        <p>Le invitamos a revisar el archivo adjunto para su control interno y programaci&oacute;n de salidas.</p>
        <div style='margin-top:20px;'>
            <img src='cid:logo_empresa' width='200'>
        </div>
        <hr>
        <p style='font-size: 10px; color: #777;'>Mensaje generado autom&aacute;ticamente, por favor no responder.</p>
    </div>";

    $logoCorreo = $_SERVER['DOCUMENT_ROOT'] . '/Intranet/Img/logocompletov3.png';
    $mail->AddEmbeddedImage($logoCorreo, 'logo_empresa');

    $mail->Body = utf8_decode($cuerpo);

    $mail->addStringAttachment($pdfOutput, "Reporte_Custodia_" . date('Ymd') . ".pdf");

    $mail->send();

    echo "✅ Correo de prueba enviado (idéntico a producción)";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}