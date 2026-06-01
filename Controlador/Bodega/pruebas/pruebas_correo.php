<?php
set_time_limit(180);
ini_set('memory_limit', '512M');

require "C:/xampp/htdocs/Intranet/Librerias/vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dompdf\Dompdf;
use Dompdf\Options;

// Logo PDF
$logo = '';
$logoPath = "C:/xampp/htdocs/Intranet/Img/logocompletov3.png";
if (file_exists($logoPath)) {
    $logoData = base64_encode(file_get_contents($logoPath));
    $logo = '<img src="data:image/png;base64,' . $logoData . '" style="height: 65px;" />';
}

date_default_timezone_set('America/Bogota');
include("C:/xampp/htdocs/Intranet/Controlador/ServiceLayer/parametrosoff.php");
$ObjConn = new ConnectionDatabase('MySQL');

try {
    $pdo = $PDOconnection;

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
            WHERE 
                (T2.Quantity - T2.cant_salida) > 0
                AND T1.status = 'O'
            ORDER BY T1.Email";

    $stmt = $pdo->query($sql);
    $datosRaw = $stmt->fetchAll();

    if (!$datosRaw) {
        exit("No hay datos.\n");
    }

    // Agrupar por cliente
    foreach ($datosRaw as $fila) {
        if (!empty($fila['Email'])) {
            $llave = $fila['CardName'] . "|||" . $fila['Email'];
            $envios[$llave][] = $fila;
        }
    }

    echo "================ INICIO PRUEBAS ================\n";

    $contador = 0;

    foreach ($envios as $identificador => $productos) {

        // $contador++;
        // if ($contador > 5) {
        //     exit("Prueba detenida (5 clientes)\n");
        // }

        list($nombreCliente, $emailDestino) = explode("|||", $identificador);

        $nombreCliente = utf8_decode($productos[0]['CardName']);
        $emailVendedor = $productos[0]['EmailVendedor'];
        $nombreVendedor = $productos[0]['SlpName'];

        // 🔍 DEBUG
        echo "----------------------------------------\n";
        echo "Cliente: $nombreCliente\n";
        echo "Email original: $emailDestino\n";
        echo "Productos: " . count($productos) . "\n";

        foreach ($productos as $p) {
            echo "- {$p['ItemCode']} | {$p['Dias_Antiguedad']} días | {$p['TotalEnBodega']}\n";
        }

        // ===== GENERAR PDF =====
        $htmlPdf = "<html><body>
        <h3>Cliente: $nombreCliente</h3>
        <table border='1' width='100%' cellpadding='5'>
        <tr>
            <th>Codigo</th>
            <th>Descripcion</th>
            <th>Cantidad</th>
            <th>Dias</th>
        </tr>";

        foreach ($productos as $p) {
            $htmlPdf .= "<tr>
                <td>{$p['ItemCode']}</td>
                <td>{$p['Dscription']}</td>
                <td>{$p['TotalEnBodega']}</td>
                <td>{$p['Dias_Antiguedad']}</td>
            </tr>";
        }

        $htmlPdf .= "</table></body></html>";

        $options = new Options();
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($htmlPdf);
        $dompdf->render();
        $pdfOutput = $dompdf->output();

        // ===== CORREO =====
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'mail.transpiedecuesta.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'noreply@transpiedecuesta.com';
            $mail->Password = '$iste#mas2022';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;

            $mail->setFrom('noreply@transpiedecuesta.com', 'Pruebas');

            // 🔴 SIEMPRE TE LLEGA A TI
            $mail->addAddress('analista.datos@transpiedecuesta.com.co', $nombreCliente);
            $mail->addCC('cagaitan340@gmail.com', $nombreVendedor);

            $mail->isHTML(true);
            $mail->Subject = "PRUEBA - $nombreCliente";

            $mail->Body = "Cliente: $nombreCliente<br>Productos: " . count($productos);

            // Logo embebido
            $mail->AddEmbeddedImage($logoPath, 'logo_empresa');

            $mail->addStringAttachment($pdfOutput, "reporte.pdf");

            $mail->send();

            echo "✅ Enviado correctamente\n";

        } catch (Exception $e) {
            echo "❌ Error enviando a $emailDestino: {$mail->ErrorInfo}\n";
        }
    }

    echo "================ FIN ================\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}