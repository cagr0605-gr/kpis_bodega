<?php

include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
date_default_timezone_set('America/Bogota');
$username = $_COOKIE['loginv2'];
ob_start();

// --- FUNCIÓN PARA TELEGRAM ENVIAR MENSAJE A TELEGRAM CUANDO SE HAGA UNA NUEVA SOLICITUD DE INGRESO ---
    function enviarNotificacionTelegram($mensaje) {
            $token = "8183017477:AAFceW_uJ0AKgF9MucHPGO0pUZgs2-5TRY8"; // Token de Telegram bot
            $chat_id = "-5127083215"; // id del grupo de telegram
            
            $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
            $params = [
                'chat_id' => $chat_id,
                'text' => $mensaje,
                'parse_mode' => 'HTML'
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $result = curl_exec($ch);
            curl_close($ch);
            return $result;


            // Opcional: Revisar si hubo error en el envío
            if ($resultado === false) {
                error_log("Error enviando a Telegram: " . curl_error($ch));
            }
            curl_close($ch);
            return $result;
        }

$Tipo = $_POST['Tipo'] ?? null;

if ($Tipo =="tpi"){
    $tabla_encabezado = 'inventariobodega';
    $tabla_detalle    = 'inventariobodegadetalle';
    $parametro_tipo = $Tipo;
}else if($Tipo =="tso"){
    $tabla_encabezado = 'inventariobodegasol';
    $tabla_detalle    = 'inventariobodegadetallesol'; 
}

$UserName = $_COOKIE["loginv2"];

function parseDecimal(?string $valor): float {
    if ($valor === null || $valor === '') {
        return 0.0;
    }
    $normalizado = str_replace(['.', ','], ['', '.'], $valor);
    return is_numeric($normalizado) ? (float)$normalizado : 0.0;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo '1-||-Método no permitido.';
        exit;
    }

    if (!isset($PDOconnection) || !($PDOconnection instanceof PDO)) {
        echo '1-||-Conexión a base de datos no disponible.';
        exit;
    }

    $pdo = $PDOconnection;
    $pdo->beginTransaction();

    $docDate = $_POST['DocDate'] ?? null;
    $docDate = $docDate ? date('Y-m-d', strtotime($docDate)) : date('Y-m-d');

    $slpCode = trim($_POST['SlpCode'] ?? '');
    $slpName = trim($_POST['SlpName'] ?? '');
    $cardCode = trim($_POST['CardCode'] ?? '');
    $cardName = trim($_POST['CardName'] ?? '');
    $email    = trim($_POST['E_Mail'] ?? '');
    $docEntry = (int)($_POST['DocEntry'] ?? 0);
    $docNum   = (int)($_POST['DocNum'] ?? 0);
    $U_SECUENCIA = trim($_POST['U_SECUENCIA'] ?? '');
    $comments = trim($_POST['Comments'] ?? '');
    $observaciones = trim($_POST['observaciones'] ?? '');
    $cellular = trim($_POST['Phone1'] ?? '');
    


    $stmtHeader = $pdo->prepare(
        "INSERT INTO  $tabla_encabezado
            (DocDate, SlpCode, SlpName, CardCode, CardName, Email, DocEntry, DocNum, U_SECUENCIA, Comments, Observaciones, Cellular, username,status)
         VALUES
            (:DocDate, :SlpCode, :SlpName, :CardCode, :CardName, :Email, :DocEntry, :DocNum, :U_SECUENCIA,:Comments, :Observaciones, :Cellular, :username,:status)"
    );

    $stmtHeader->execute([
        ':DocDate'       => $docDate,
        ':SlpCode'       => $slpCode,
        ':SlpName'       => $slpName,
        ':CardCode'      => $cardCode,
        ':CardName'      => $cardName,
        ':Email'         => $email,
        ':DocEntry'      => $docEntry,
        ':DocNum'        => $docNum,
        ':U_SECUENCIA'   => $U_SECUENCIA,
        ':Comments'      => $comments,
        ':Observaciones' => $observaciones,
        ':Cellular'      => $cellular,
        ':username'      => $username,
        ':status'        => "O",
    ]);

    $encabezadoId = (int)$pdo->lastInsertId();

    $procesarCheck = $_POST['procesarCheck'] ?? [];
    $itemCodes     = $_POST['ItemCode'] ?? [];
    $dscription    = $_POST['Dscription'] ?? [];
    $cantidades    = $_POST['cantidadEnBodega'] ?? [];
    $cantidadFactura = $_POST['cantidadFactura'] ?? [];
    $cantidadDisponible    = $_POST['cantidadDisponible'] ?? [];
    $ubicacion     = $_POST['ubicacion'] ?? [];
    $lineNums      = $_POST['LineNum'] ?? [];
    $prices        = $_POST['Price'] ?? [];
    $whsCodes      = $_POST['WhsCode'] ?? [];
    $WhsNames      = $_POST['WhsName'] ?? [];
    $stockPrices   = $_POST['StockPrice'] ?? [];
    $ocrCodes      = $_POST['OcrCode'] ?? [];
    $ocrNames      = $_POST['OcrName'] ?? [];
    $taxCodes      = $_POST['TaxCode'] ?? [];
    $rates         = $_POST['Rate'] ?? [];
    $vatSums       = $_POST['VatSum'] ?? [];
    $priceAfVat    = $_POST['PriceAfVAT'] ?? [];
    $discPrcnt     = $_POST['DiscPrcnt'] ?? [];
    $priceBefDi    = $_POST['PriceBefDi'] ?? [];
    $Cantidadsalida = 0;

    $totalFilas = count($itemCodes);

    $stmtDetalle = $pdo->prepare(
        "INSERT INTO $tabla_detalle
            (Code, ItemCode, Dscription, Quantity, ubicacion, LineNum, Price, WhsCode, WhsName, StockPrice, OcrCode, OcrName, TaxCode, Rate, VatSum, PriceAfVAT, DiscPrcnt, PriceBefDi, cant_salida)
         VALUES
            (:Code, :ItemCode, :Dscription, :Quantity, :ubicacion, :LineNum, :Price, :WhsCode, :WhsName, :StockPrice, :OcrCode, :OcrName, :TaxCode, :Rate, :VatSum, :PriceAfVAT, :DiscPrcnt, :PriceBefDi, :Cantidadsalida)"
    );

    $detallesInsertados = 0;
    $validarUbicacion = 0;
    $ubicacion_actual = '';

    for ($i = 0; $i < $totalFilas; $i++) {
        $procesar = $procesarCheck[$i] ?? 'NO';
        if ($procesar !== 'Y') {
            continue;
        }

        $cantidad = parseDecimal($cantidades[$i] ?? '');
        if ($cantidad <= 0) {
            continue;
        }

        //validacion de decimales
        if ($cantidad != floor($cantidad)) {
            $pdo->rollBack();
            echo '1-||-La cantidad "' . $cantidad . '" no puede tener decimales. Solo se permiten valores enteros.';
            exit;
        }

        $ubicacion_actual = trim($ubicacion[$i] ?? '');
        if ($procesar == 'Y'){
            if(empty($ubicacion_actual)){
                $validarUbicacion++;
            }
        }

        if ($Tipo=="tpi"){
            $maximoPermitido = intval($cantidadFactura[$i]) - intval($cantidadDisponible[$i]);
            if(intval($cantidades[$i])+intval($cantidadDisponible[$i])>intval($cantidadFactura[$i])){
                $pdo->rollBack();

                if($maximoPermitido==0){
                    echo "1-||-Las cantidades de este productos ya fueron ingresadas en totalidad";
                }else{
                    echo "1-||-La cantidad a ingresar es invalida!!!, puedes ingresar máximo $maximoPermitido";
                }
                    
                exit;
            }
        }else if($Tipo=="tso"){
            $maximoPermitido = intval($cantidadFactura[$i]) - intval($cantidadDisponible[$i]);

            if (intval($cantidades[$i]) + intval($cantidadDisponible[$i]) > intval($cantidadFactura[$i])) {
                $pdo->rollBack();

                if ($maximoPermitido == 0) {
                    echo "1-||-Las cantidades de este producto ya fueron ingresadas en totalidad, no es necesario que hagas una solicitud de ingreso";
                } else {
                    echo "1-||-La cantidad a ingresar es invalida!!!, puedes ingresar máximo $maximoPermitido";
                }

                exit;
            }
        }
            
        $maximoPermitido = intval($cantidadFactura[$i]) - intval($cantidadDisponible[$i]);
        if(intval($cantidades[$i])+intval($cantidadDisponible[$i])>intval($cantidadFactura[$i])){
            $pdo->rollBack();
            if($maximoPermitido==0){
                echo "1-||-Las cantidades de este productos ya fueron ingresadas en totalidad";
            }else{
                echo "1-||-La cantidad a ingresar es invalida!!!, puedes ingresar máximo $maximoPermitido";
            }
                
            exit;
        }
        

        $stmtDetalle->execute([
            ':Code'        => $encabezadoId,
            ':ItemCode'    => trim($itemCodes[$i] ?? ''),
            ':Dscription'  => trim($dscription[$i] ?? ''),
            ':Quantity'    => $cantidad,
            ':ubicacion'   => trim($ubicacion[$i] ?? ''),
            ':LineNum'     => (int)($lineNums[$i] ?? 0),
            ':Price'       => parseDecimal($prices[$i] ?? ''),
            ':WhsCode'     => trim($whsCodes[$i] ?? ''),
            ':WhsName'     => trim($WhsNames[$i] ?? ''), 
            ':StockPrice'  => parseDecimal($stockPrices[$i] ?? ''),
            ':OcrCode'     => trim($ocrCodes[$i] ?? ''),
            ':OcrName'     => trim($ocrNames[$i] ?? ''),
            ':TaxCode'     => trim($taxCodes[$i] ?? ''),
            ':Rate'        => parseDecimal($rates[$i] ?? ''),
            ':VatSum'      => parseDecimal($vatSums[$i] ?? ''),
            ':PriceAfVAT'  => parseDecimal($priceAfVat[$i] ?? ''),
            ':DiscPrcnt'   => parseDecimal($discPrcnt[$i] ?? ''),
            ':PriceBefDi'  => $priceBefDi[$i] ?? '',
            ':Cantidadsalida' => $Cantidadsalida,
            
        ]);

        $detallesInsertados++;
    }


    if($Tipo=="tpi"){
        if($validarUbicacion>0){
        $pdo->rollBack();
        echo '1-||-El campo de ubicación no puede ser vacío';
        exit;
    }
    }

    if ($detallesInsertados === 0) {
        $pdo->rollBack();
        echo '1-||-No se seleccionó ningún ítem para guardar';
        exit;
    }

    $pdo->commit();


    if ($Tipo=="tso"){
        
        if ($Tipo == "tso") {
            try {
                $msgTelegram = "<b>🔔 NUEVA SOLICITUD DE INGRESO</b>\n\n";
                $msgTelegram .= "<b>🆔 Solicitud:</b> #" . $encabezadoId . "\n";
                $msgTelegram .= "<b>👤 Cliente:</b> " . $cardName . "\n";
                $msgTelegram .= "<b>📄 Factura SAP:</b> " . $docNum . "\n";
                $msgTelegram .= "<b>✍️ Creado por:</b> " . $username . "\n";
                $msgTelegram .= "<b>📅 Fecha:</b> " . date('d/m/Y H:i:s') . "\n\n";
                $msgTelegram .= "<i>Favor revisar la Intranet para su aprobación.</i>";

                enviarNotificacionTelegram($msgTelegram);
            } catch (Exception $e_tel) {
                // No bloqueamos el proceso si falla Telegram
            }
        }
    }

    // --------------------------------------------------------------------------
    // REGISTRO EN LOG DE TRAZABILIDAD MAESTRA
    // --------------------------------------------------------------------------
    try {
        $tipoEvento = ($Tipo == "tso") ? "CREACIÓN DE SOLICITUD" : "CREACIÓN DE ENTRADA";
        $comentarioLog = ($Tipo == "tso") 
            ? "Se creó una nueva solicitud de ingreso basada en la factura #$docNum" 
            : "Ingreso directo a bodega desde factura #$docNum";

        $sqlLog = "INSERT INTO inventario_log_modificaciones 
                   (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_nuevo, comentario) 
                   VALUES (NOW(), :user, :tabla, :reg_id, 'INSERT', 'status', 'O', :comentario)";
        
        $stmtLog = $pdo->prepare($sqlLog);
        $stmtLog->execute([
            ':user'       => $username,
            ':tabla'      => $tabla_encabezado,
            ':reg_id'     => $encabezadoId,
            ':comentario' => $tipoEvento . ". " . $comentarioLog
        ]);
    } catch (Exception $e_log) {
        // Opcional: Podrías loguear si el insert del log falla, 
        // pero no bloqueamos la respuesta al usuario porque los datos principales ya se guardaron.
    }
    
    echo "0-||-Datos guardados correctamente";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo '1-||-Error al guardar la información: ' . $e->getMessage();
    exit;
}

?>
