<?php
// Archivo independiente: prueba_telegram.php
date_default_timezone_set('America/Bogota');

function enviarNotificacionTelegram($mensaje) {
    $token = "8183017477:AAFceW_uJ0AKgF9MucHPGO0pUZgs2-5TRY8";
    $chat_id = "-5127083215"; // O el de un grupo de pruebas
    
    $url = "https://api.telegram.org/bot$token/sendMessage";
    $params = ['chat_id' => $chat_id, 'text' => $mensaje, 'parse_mode' => 'HTML'];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

// Simulamos los datos que enviaría tu script real
$encabezadoId = 9999; 
$cardName = "CLIENTE DE PRUEBA S.A.";
$docNum = 123456;
$username = "desarrollador_test";

$msgTelegram = "<b>🧪 NOTIFICACIÓN DE PRUEBA</b>\n\n";
$msgTelegram .= "<b>🆔 Solicitud:</b> #" . $encabezadoId . "\n";
$msgTelegram .= "<b>👤 Cliente:</b> " . $cardName . "\n";
$msgTelegram .= "<b>📄 Factura SAP:</b> " . $docNum . "\n";
$msgTelegram .= "<b>✍️ Creado por:</b> " . $username . "\n";
$msgTelegram .= "<b>📅 Fecha:</b> " . date('d/m/Y H:i:s') . "\n";

echo "Enviando prueba...";
echo enviarNotificacionTelegram($msgTelegram);