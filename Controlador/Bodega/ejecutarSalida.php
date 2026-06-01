<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

date_default_timezone_set('America/Bogota');
ob_start();

function parseDecimal(?string $valor): float {
    if ($valor === null || $valor === '') {
        return 0.0;
    }
    $normalizado = str_replace(['.', ','], ['', '.'], $valor);
    return is_numeric($normalizado) ? (float)$normalizado : 0.0;
    }

try{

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

    //Variables de cabecera de salidas
    $code                   = $_POST['Code'] ?? null;
    $cardCode               = trim($_POST['CardCode'] ?? '');
    $cardName               = trim($_POST['CardName'] ?? '');
    $docNum                 = (int)($_POST['DocNum'] ?? 0);
    $U_SECUENCIA            = trim($_POST['U_SECUENCIA'] ?? 0);
    $fecha                  = date('Y-m-d H:i:s');
    $username               = $_COOKIE['loginv2'];
    $comentarioSalida       = trim($_POST['comentarioSalida']) ?? '';
    $nombreRecibe           = trim($_POST['NombreRecibe']) ?? '';
    $documentoRecibe        = trim($_POST['DocumentoRecibe']) ?? '';
    $placa                  = strtoupper(trim($_POST['placa'])) ?? '';

    $stmtHeaderSalida=$pdo->prepare(
        "INSERT INTO inventariobodegasalidas 
            (Code_entrada,DocNum,U_SECUENCIA,Fecha,Username,Comentario_salida,CardCode,CardName,Recibe_nombre,Recibe_documento,placa,status) 
                values
            (:CodeEntrada,:DocNum,:U_SECUENCIA,:Fecha,:Username,:ComentarioSalida,:CardCode,:CardName,:RecibeNombre,:RecibeDocumento,:Placa,:status)" 
    );

    $stmtHeaderSalida->execute([
        ':CodeEntrada'          => $code,
        ':DocNum'               => $docNum,
        ':U_SECUENCIA'          => $U_SECUENCIA,
        ':Fecha'                => $fecha,
        ':Username'             => $username,
        ':ComentarioSalida'     => $comentarioSalida,
        ':CardCode'             => $cardCode,
        ':CardName'             => $cardName,
        ':RecibeNombre'         => $nombreRecibe,
        ':RecibeDocumento'      => $documentoRecibe,
        ':Placa'                => $placa,
        ':status'               => 'O'
    ]);

    //linea agregada
    $code_salida = (int)$pdo->lastInsertId();

    //Para el detalle
    //variables
    $procesarCheck                  = $_POST['procesarCheck'] ?? [];
    $code_salida                    = (int)$pdo->lastInsertId();
    $lineNum_entradas               = $_POST['LineNum'] ?? [];
    $itemCodes                      = $_POST['ItemCode'] ?? [];
    $Dscriptions                    = $_POST['Dscription'] ?? [];
    $entregados                     = $_POST['cantidadSalida'] ?? [];
    $cantidadSalidas                = $_POST['cantidadDisponibleParaDespachar'] ?? [];
    $ubicacions                     = $_POST['ubicacion'] ?? [];
    $precios                        = $_POST['Price'] ?? [];
    $precioStocks                   = $_POST['StockPrice'] ?? [];
    $WhsCodes                       = $_POST['WhsCode'] ?? [];
    $OcrCodes                       = $_POST['OcrCode'] ?? [];
    $OcrNames                       = $_POST['OcrName'] ?? [];
    $TaxCodes                       = $_POST['TaxCode'] ?? [];
    $Rates                          = $_POST['Rate'] ?? [];
    $VatSums                        = $_POST['VatSum'] ?? [];
    $priceAfVATs                    = $_POST['PriceAfVAT'] ?? [];

    $totalFilas = count($itemCodes);

    // obtener el ultimo id ingresado en la cabecera
    $stmtDetalle=$pdo->prepare(
        "INSERT INTO inventariobodegasalidasdetalle
            (Code_salida,LineNum_entrada,ItemCode,Dscription,Quantity,Ubicacion,Price,StockPrice,WhsCode,OcrCode,OcrName,TaxCode,Rate,VatSum,PriceAfVAT)
                values 
            (:CodeSalida,:LineNumEntrada,:ItemCode,:Dscription,:CantidadSalida,:Ubicacion,:Precio,:PrecioStock,:WhsCode,:OcrCode,:OcrName,:TaxCode,:Rate,:VatSum,:PriceAfVAT)"
    );

    $detallesInsertados = 0;
    $cambiarEnlace="";
    for($i = 0; $i < $totalFilas; $i++){
        $procesar = $procesarCheck[$i] ?? 'NO';
        if ($procesar !== 'Y') {
            continue;
        }

        $cantidad = parseDecimal($cantidadSalidas[$i] ?? '');
        if ($cantidad <= 0) {
            continue;
        }

        //validacion de decimales
        if ($cantidad != floor($cantidad)) {
            $pdo->rollBack();
            echo '1-||-La cantidad "' . $cantidad . '" no puede tener decimales. Solo se permiten valores enteros.';
            exit;
        }

        $stmtDetalle->execute([
        ':CodeSalida'                   => $code_salida, 
        ':LineNumEntrada'               => $lineNum_entradas[$i], 
        ':ItemCode'                     => trim($itemCodes[$i]),
        ':Dscription'                   => trim($Dscriptions[$i]),
        ':CantidadSalida'               => $cantidadSalidas[$i],
        ':Ubicacion'                    => trim($ubicacions[$i]),
        ':Precio'                       => parseDecimal($precios[$i]),
        ':PrecioStock'                  => parseDecimal($precioStocks[$i]), 
        ':WhsCode'                      => trim($WhsCodes[$i]),
        ':OcrCode'                      => trim($OcrCodes[$i]),
        ':OcrName'                      => trim($OcrNames[$i]),
        ':TaxCode'                      => trim($TaxCodes[$i]),
        ':Rate'                         => parseDecimal($Rates[$i]),
        ':VatSum'                       => parseDecimal($VatSums[$i]),
        ':PriceAfVAT'                   => parseDecimal($priceAfVATs[$i])
        ]);

        $cantSal = parseDecimal($cantidadSalidas[$i] ?? '0');
        $entregado = parseDecimal($entregados[$i] ?? '0');
        $cantidadSalidaInsertar = $cantSal + $entregado;

        $stmtSalidasUpdate=$pdo->prepare(
        "UPDATE 
            inventariobodegadetalle
        SET
            cant_salida =:cantidadSalida
        WHERE
            Code=:Code
            AND LineNum=:LineNum"
        );

        $stmtSalidasUpdate->execute([
            ':cantidadSalida'    => $cantidadSalidaInsertar,
            ':Code'              => $code,
            ':LineNum'           => $lineNum_entradas[$i]
        ]);

        $detallesInsertados++;
    }


    // =======================================================================
    // === ESTE BLOQUE SE EJECUTA DESPUÉS DE TODAS LAS ACTUALIZACIONES DE SALDO ===
    // =======================================================================

    if ($detallesInsertados > 0) {
        
        // 1. Contamos cuántas líneas de esta entrada ($code) todavía tienen stock pendiente
        $stmtCheckPendientes = $pdo->prepare(
            "SELECT 
                COUNT(*) AS pendientes 
             FROM 
                inventariobodegadetalle 
             WHERE 
                Code=:CodeEntrada 
               AND Quantity > cant_salida"
        );
        $stmtCheckPendientes->execute([':CodeEntrada' => $code]);
        $resultado = $stmtCheckPendientes->fetch(PDO::FETCH_ASSOC);
        $lineasPendientes = (int)($resultado['pendientes'] ?? 0);

        // 2. Si COUNT es 0, cerramos la cabecera
        if ($lineasPendientes === 0) {
            $stmtCerrarCabecera = $pdo->prepare(
                "UPDATE inventariobodega 
                 SET status = 'C' 
                 WHERE Code =:CodeEntrada"
            );

            $stmtCerrarCabecera->execute([':CodeEntrada' => $code]);
            $filasActualizadas = $stmtCerrarCabecera->rowCount();

            // 🔔 Paso 2b: Registrar la auditoría si la entrada se cerró
             if ($filasActualizadas > 0) {
                 $sqlLogCierre = "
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
                         :CodeEntrada, 
                         'UPDATE', 
                         'status', 
                         'O',
                         'C',
                         'Cierre automático por consumo total de todas las líneas.'
                     )
                 ";
                 $stmtLogCierre = $pdo->prepare($sqlLogCierre);
                 // Asumiendo que la variable $username (usuario logueado) está disponible en este script
                 $stmtLogCierre->execute([
                     ':Username'      => $username, 
                     ':CodeEntrada'   => $code
                 ]);
             }

            $cambiarEnlace='y';
        }
        
    }
    
    // =======================================================================

    if ($detallesInsertados === 0) {
        $pdo->rollBack();
        echo '1-||-No se seleccionó ningún ítem para guardar';
        exit;
    }

    $pdo->commit();

    //linea agregada actualizada se puso $code_salida como parametro de respuesta
    echo "0-||-se realizó correctamente la salida de mercancía-||-$code_salida-||-$cambiarEnlace-||-$code";

}catch(Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo '1-||-Error al guardar la información: ' . $e->getMessage();
    exit;
}