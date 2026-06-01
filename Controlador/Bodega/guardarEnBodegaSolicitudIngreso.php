<?php

include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
date_default_timezone_set('America/Bogota');
$username = $_COOKIE['loginv2'];
ob_start();

$Tipo ="tpi";

$tabla_encabezado_ingreso = 'inventariobodega';
$tabla_detalle_ingreso    = 'inventariobodegadetalle';

$tabla_encabezado_sol = 'inventariobodegasol';
$tabla_detalle_detalle_sol    = 'inventariobodegadetallesol'; 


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
    $U_SECUENCIA = trim($_POST['U_SECUENCIA'] ?? 0);
    $comments = trim($_POST['Comments'] ?? '');
    $observaciones = trim($_POST['comentarioAutorizacion'] ?? '');
    $comentarioAutorizacion = trim($_POST['comentarioAutorizacion']);
    $cellular = trim($_POST['Phone1'] ?? '');
    $code = (int)($_POST['Code']) ?? '';
    
    $stmtHeader = $pdo->prepare(
        "INSERT INTO  $tabla_encabezado_ingreso
            (DocDate, SlpCode,SlpName,CardCode,CardName,Email,DocEntry,DocNum,U_SECUENCIA,Comments,Observaciones,Cellular,username,status,BaseEntry)
         VALUES
            (:DocDate,:SlpCode,:SlpName,:CardCode,:CardName,:Email,:DocEntry,:DocNum,:U_SECUENCIA,:Comments,:comentarioAutorizacion,:Cellular,:username,:status,:BaseEntry)"
    );

    $stmtHeader->execute([
        ':DocDate'                  => $docDate,
        ':SlpCode'                  => $slpCode,
        ':SlpName'                  => $slpName,
        ':CardCode'                 => $cardCode,
        ':CardName'                 => $cardName,
        ':Email'                    => $email,
        ':DocEntry'                 => $docEntry,
        ':DocNum'                   => $docNum,
        ':U_SECUENCIA'              => $U_SECUENCIA,
        ':Comments'                 => $comments,
        ':comentarioAutorizacion'   => $observaciones,
        ':Cellular'                 => $cellular,
        ':username'                 => $username,
        ':status'                   => "O",
        ':BaseEntry'                => $code
    ]);


    $encabezadoId = (int)$pdo->lastInsertId();

    // ==========================================================
    // A. NUEVO: REGISTRO DE AUDITORÍA PARA LA VINCULACIÓN (BASE ENTRY)
    // ==========================================================
    if (!empty($code)) {
        $sqlLogBaseEntry = "
            INSERT INTO inventario_log_modificaciones 
            (
                fecha_modificacion, 
                usuario_id, 
                tabla_nombre, 
                registro_id, 
                tipo_operacion, 
                nombre_campo, 
                valor_anterior, 
                valor_nuevo,
                comentario
            ) 
            VALUES 
            (
                NOW(), 
                :Username, 
                'inventariobodega', 
                :EncabezadoId, 
                'INSERT', 
                'BaseEntry', 
                NULL, 
                :CodeSolicitud,
                'Entrada creada y vinculada a la Solicitud de Ingreso (SOL. Code: ' || :CodeSolicitud || ')'
            )
        ";

        $stmtLogBaseEntry = $pdo->prepare($sqlLogBaseEntry);
        // Usamos el ID de la nueva entrada como registro_id y el Code de la solicitud como valor_nuevo
        $stmtLogBaseEntry->execute([
            ':Username'      => $username, 
            ':EncabezadoId'  => $encabezadoId, 
            ':CodeSolicitud' => $code
        ]);
    }
    // ==========================================================
    // FIN DE REGISTRO BASE ENTRY
    // ==========================================================

    $procesarCheck              = $_POST['procesarCheck'] ?? [];
    $itemCodes                  = $_POST['ItemCode'] ?? [];
    $dscription                 = $_POST['Dscription'] ?? [];
    $cantidades                 = $_POST['cantidadEnBodega'] ?? [];
    $cantidadFactura            = $_POST['cantidadFactura'] ?? [];
    $cantidadDisponible         = $_POST['cantidadDisponible'] ?? [];
    $ubicacion                  = $_POST['ubicacion'] ?? [];
    $lineNums                   = $_POST['LineNum'] ?? [];
    $prices                     = $_POST['Price'] ?? [];
    $whsCodes                   = $_POST['WhsCode'] ?? [];
    $whsNames                   = $_POST['WhsName'] ?? [];
    $stockPrices                = $_POST['StockPrice'] ?? [];
    $ocrCodes                   = $_POST['OcrCode'] ?? [];
    $ocrNames                   = $_POST['OcrName'] ?? [];
    $taxCodes                   = $_POST['TaxCode'] ?? [];
    $rates                      = $_POST['Rate'] ?? [];
    $vatSums                    = $_POST['VatSum'] ?? [];
    $priceAfVat                 = $_POST['PriceAfVAT'] ?? [];
    $discPrcnt                  = $_POST['DiscPrcnt'] ?? [];
    $priceBefDi                 = $_POST['PriceBefDi'] ?? [];
    $Cantidadsalida             = 0;

    $totalFilas = count($itemCodes);

    $stmtDetalle = $pdo->prepare(
        "INSERT INTO $tabla_detalle_ingreso
            (Code, ItemCode, Dscription, Quantity, ubicacion, LineNum, Price, WhsCode, WhsName,StockPrice, OcrCode, OcrName, TaxCode, Rate, VatSum, PriceAfVAT, DiscPrcnt, PriceBefDi, cant_salida)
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
            ':WhsName'     => trim($whsNames[$i] ?? ''),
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

    $stmtHeaderSol = $pdo->prepare(
        "UPDATE $tabla_encabezado_sol
         SET 
            status_autorizacion_ingreso =:statusAutorizacion,
            usuario_autorizacion_ingreso =:usuarioAutorizacion,
            fecha_autorizacion_ingreso =:fechaAutorizacion,
            comentario_autorizacion_ingreso =:comentarioAutorizacion,
            status=:status
        WHERE
            Code=:code"
    );

    $stmtHeaderSol->execute([
        ':statusAutorizacion'           => "A",
        ':usuarioAutorizacion'          => $username,
        ':fechaAutorizacion'            =>date('Y-m-d H:i:s'),
        ':comentarioAutorizacion'       =>$comentarioAutorizacion,
        ':status'                       =>"C",
        ':code'                         =>$code
    ]);
    

    if($Tipo =="tpi"){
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
    // ==========================================================
    // REGISTRO DE TRAZABILIDAD MAESTRA (POST-COMMIT)
    // ==========================================================
    try {
        // 1. LOG EN LA SOLICITUD (TABLA: inventariobodegasol)
        // Registramos que el jefe aprobó y la solicitud se cerró.
        $sqlLogSol = "INSERT INTO inventario_log_modificaciones 
                      (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_nuevo, comentario) 
                      VALUES (NOW(), :user, 'inventariobodegasol', :code, 'UPDATE', 'status_autorizacion_ingreso', 'A', :obs)";
        
        $stmtLogSol = $pdo->prepare($sqlLogSol);
        $stmtLogSol->execute([
            ':user' => $username,
            ':code' => $code,
            ':obs'  => "SOLICITUD APROBADA. Se generó el ingreso a bodega #" . $encabezadoId
        ]);

        // 2. LOG EN LA ENTRADA (TABLA: inventariobodega)
        // Ya tienes un bloque arriba de 'BaseEntry', pero lo ideal es registrar 
        // la creación oficial de la entrada aquí para que aparezca en su propia traza.
        $sqlLogIng = "INSERT INTO inventario_log_modificaciones 
                      (fecha_modificacion, usuario_id, tabla_nombre, registro_id, tipo_operacion, nombre_campo, valor_nuevo, comentario) 
                      VALUES (NOW(), :user, 'inventariobodega', :ingresoId, 'INSERT', 'status', 'O', :obs)";
        
        $stmtLogIng = $pdo->prepare($sqlLogIng);
        $stmtLogIng->execute([
            ':user'      => $username,
            ':ingresoId' => $encabezadoId,
            ':obs'       => "Entrada creada por aprobación de solicitud #" . $code
        ]);

    } catch (Exception $e_log) {
        // Error silencioso en log para no afectar la respuesta principal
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
