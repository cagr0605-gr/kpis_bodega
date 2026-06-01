<?php

include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

header('Content-Type: application/json');

date_default_timezone_set('America/Bogota');

$username = $_COOKIE['loginv2'] ?? 'sistema';

ob_start();

$Tipo = "tpi";

$tabla_encabezado_ingreso = 'bapus_entradas_cabecera';
$tabla_detalle_ingreso    = 'bapus_entradas_detalle';

$tabla_encabezado_sol = 'bapus_solicitudes_cabecera';
$tabla_detalle_detalle_sol = 'bapus_solocitudes_detalle';

function parseDecimal(?string $valor): float {

    if ($valor === null || $valor === '') {
        return 0.0;
    }

    $normalizado = str_replace(['.', ','], ['', '.'], $valor);

    return is_numeric($normalizado) ? (float)$normalizado : 0.0;
}

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        echo json_encode([
            'status' => 'error',
            'mensaje' => 'Método no permitido.'
        ]);

        exit;
    }

    if (!isset($PDOconnection) || !($PDOconnection instanceof PDO)) {

        echo json_encode([
            'status' => 'error',
            'mensaje' => 'Conexión a base de datos no disponible.'
        ]);

        exit;
    }

    $pdo = $PDOconnection;

    $pdo->beginTransaction();

    $docDate = $_POST['DocDate'] ?? null;

    $docDate = $docDate
        ? date('Y-m-d', strtotime($docDate))
        : date('Y-m-d');
    $fechaActual = date('Y-m-d H:i:s');
    $slpCode = trim($_POST['SlpCode'] ?? '');
    $slpName = trim($_POST['SlpName'] ?? '');
    $cardCode = trim($_POST['CardCode'] ?? '');
    $cardName = trim($_POST['CardName'] ?? '');
    $docEntry = (int)($_POST['DocEntry'] ?? 0);
    $docNum = (int)($_POST['DocNum'] ?? 0);
    $U_SECUENCIA = trim($_POST['U_SECUENCIA'] ?? 0);
    $comments = trim($_POST['Comments'] ?? '');
    $observaciones = trim($_POST['comentarioAutorizacion'] ?? '');
    $comentarioAutorizacion = trim($_POST['comentarioAutorizacion'] ?? '');
    $id = (int)($_POST['id_solicitud'] ?? 0);

    /*
    |--------------------------------------------------------------------------
    | CABECERA
    |--------------------------------------------------------------------------
    */

    $stmtHeader = $pdo->prepare(

        "INSERT INTO $tabla_encabezado_ingreso
        (
            DocDate,
            Fecha,
            SlpCode,
            SlpName,
            CardCode,
            CardName,
            DocEntry,
            DocNum,
            U_SECUENCIA,
            Comments,
            Observaciones,
            username,
            status,
            id_solicitud
        )

        VALUES
        (
            :DocDate,
            :Fecha,
            :SlpCode,
            :SlpName,
            :CardCode,
            :CardName,
            :DocEntry,
            :DocNum,
            :U_SECUENCIA,
            :Comments,
            :comentarioAutorizacion,
            :username,
            :status,
            :id_solicitud
        )"

    );

    $stmtHeader->execute([

        ':DocDate'                      => $docDate,
        ':SlpCode'                      => $slpCode,
        ':SlpName'                      => $slpName,
        ':CardCode'                     => $cardCode,
        ':CardName'                     => $cardName,
        ':Fecha'                        => $fechaActual,
        ':DocEntry'                     => $docEntry,
        ':DocNum'                       => $docNum,
        ':U_SECUENCIA'                  => $U_SECUENCIA,
        ':Comments'                     => $comments,
        ':comentarioAutorizacion'       => $observaciones,
        ':username'                     => $username,
        ':status'                       => 'O',
        ':id_solicitud'                 => $id
    ]);

    $encabezadoId = (int)$pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | DETALLE
    |--------------------------------------------------------------------------
    */

    $procesarCheck      = $_POST['procesarCheck'] ?? [];
    $itemCodes          = $_POST['ItemCode'] ?? [];
    $dscription         = $_POST['Dscription'] ?? [];
    $cantidades         = $_POST['cantidadEnBodega'] ?? [];
    $cantidadFactura    = $_POST['cantidadFactura'] ?? [];
    $cantidadDisponible = $_POST['cantidadDisponible'] ?? [];
    $id_grupo           = $_POST['idgrupo'] ?? [];
    $id_referencia      = $_POST['idreferencia'] ?? [];
    $grupo              = $_POST['grupo'] ?? [];
    $referencia         = $_POST['referenciaBapu'] ?? [];
    $descuento          = $_POST['descuento'] ?? [];
    $ubicacion          = $_POST['ubicacion'] ?? [];
    $lineNums           = $_POST['LineNum'] ?? [];
    $prices             = $_POST['Price'] ?? [];
    $whsCodes           = $_POST['WhsCode'] ?? [];
    $whsNames           = $_POST['WhsName'] ?? [];
    $stockPrices        = $_POST['StockPrice'] ?? [];
    $ocrCodes           = $_POST['OcrCode'] ?? [];
    $ocrNames           = $_POST['OcrName'] ?? [];
    $taxCodes           = $_POST['TaxCode'] ?? [];
    $rates              = $_POST['Rate'] ?? [];
    $vatSums            = $_POST['VatSum'] ?? [];
    $priceAfVat         = $_POST['PriceAfVAT'] ?? [];
    $discPrcnt          = $_POST['DiscPrcnt'] ?? [];
    $priceBefDi         = $_POST['PriceBefDi'] ?? [];

    $Cantidadsalida = 0;

    $totalFilas = count($itemCodes);

    $stmtDetalle = $pdo->prepare(

        "INSERT INTO $tabla_detalle_ingreso
        (
            id_cabecera,
            ItemCode,
            Dscription,
            cantidadFactura,
            ubicacion,
            LineNum,
            Price,
            id_grupo,
            grupo_bapu,
            id_referencia,
            referencia_bapu,
            descuento_bapu,
            WhsCode,
            WhsName,
            StockPrice,
            OcrCode,
            OcrName,
            TaxCode,
            Rate,
            VatSum,
            PriceAfVAT,
            DiscPrcnt,
            PriceBefDi,
            cant_salida,
            status
        )

        VALUES
        (
            :id_cabecera,
            :ItemCode,
            :Dscription,
            :cantidadFactura,
            :ubicacion,
            :LineNum,
            :Price,
            :id_grupo,
            :grupo_bapu,
            :id_referencia,
            :referencia_bapu,
            :descuento_bapu,
            :WhsCode,
            :WhsName,
            :StockPrice,
            :OcrCode,
            :OcrName,
            :TaxCode,
            :Rate,
            :VatSum,
            :PriceAfVAT,
            :DiscPrcnt,
            :PriceBefDi,
            :Cantidadsalida,
            :status
        )"

    );

    $detallesInsertados = 0;
    $validarUbicacion = 0;

    for ($i = 0; $i < $totalFilas; $i++) {

        $procesar = $procesarCheck[$i] ?? 'NO';

        if ($procesar !== 'Y') {
            continue;
        }

        $cantidad = parseDecimal($cantidades[$i] ?? '');

        if ($cantidad <= 0) {
            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR DECIMALES
        |--------------------------------------------------------------------------
        */

        if ($cantidad != floor($cantidad)) {

            $pdo->rollBack();

            echo json_encode([
                'status' => 'error',
                'mensaje' => 'La cantidad "' . $cantidad . '" no puede tener decimales. Solo se permiten valores enteros.'
            ]);

            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR UBICACIÓN
        |--------------------------------------------------------------------------
        */

        $ubicacion_actual = trim($ubicacion[$i] ?? '');

        if (empty($ubicacion_actual)) {
            $validarUbicacion++;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR CANTIDADES
        |--------------------------------------------------------------------------
        */

        $maximoPermitido =
            intval($cantidadFactura[$i]) -
            intval($cantidadDisponible[$i]);

        if (
            intval($cantidades[$i]) +
            intval($cantidadDisponible[$i]) >
            intval($cantidadFactura[$i])
        ) {

            $pdo->rollBack();

            if ($maximoPermitido == 0) {

                echo json_encode([
                    'status' => 'error',
                    'mensaje' => 'Las cantidades de este producto ya fueron ingresadas en totalidad'
                ]);

            } else {

                echo json_encode([
                    'status' => 'error',
                    'mensaje' => "La cantidad a ingresar es inválida. Puedes ingresar máximo $maximoPermitido"
                ]);
            }

            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | INSERT DETALLE
        |--------------------------------------------------------------------------
        */

        $stmtDetalle->execute([

            ':id_cabecera' => $encabezadoId,
            ':ItemCode' => trim($itemCodes[$i] ?? ''),
            ':Dscription' => trim($dscription[$i] ?? ''),
            ':cantidadFactura' => $cantidad,
            ':ubicacion' => $ubicacion_actual,
            ':LineNum' => (int)($lineNums[$i] ?? 0),
            ':Price' => parseDecimal($prices[$i] ?? ''),
            ':id_grupo' => trim($id_grupo[$i] ?? ''),
            ':grupo_bapu' => trim($grupo[$i] ?? ''),
            ':id_referencia' => trim($id_referencia[$i] ?? ''),
            ':referencia_bapu' => trim($referencia[$i] ?? ''),
            ':descuento_bapu' => trim($descuento[$i] ?? ''),
            ':WhsCode' => trim($whsCodes[$i] ?? ''),
            ':WhsName' => trim($whsNames[$i] ?? ''),
            ':StockPrice' => parseDecimal($stockPrices[$i] ?? ''),
            ':OcrCode' => trim($ocrCodes[$i] ?? ''),
            ':OcrName' => trim($ocrNames[$i] ?? ''),
            ':TaxCode' => trim($taxCodes[$i] ?? ''),
            ':Rate' => parseDecimal($rates[$i] ?? ''),
            ':VatSum' => parseDecimal($vatSums[$i] ?? ''),
            ':PriceAfVAT' => parseDecimal($priceAfVat[$i] ?? ''),
            ':DiscPrcnt' => parseDecimal($discPrcnt[$i] ?? ''),
            ':PriceBefDi' => $priceBefDi[$i] ?? '',
            ':Cantidadsalida' => $Cantidadsalida,
            ':status'         => 'O'

        ]);

        $detallesInsertados++;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR UBICACIÓN VACÍA
    |--------------------------------------------------------------------------
    */

    if ($validarUbicacion > 0) {

        $pdo->rollBack();

        echo json_encode([
            'status' => 'error',
            'mensaje' => 'El campo de ubicación no puede ser vacío'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR ITEMS
    |--------------------------------------------------------------------------
    */

    if ($detallesInsertados === 0) {

        $pdo->rollBack();

        echo json_encode([
            'status' => 'error',
            'mensaje' => 'No se seleccionó ningún ítem para guardar'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR SOLICITUD
    |--------------------------------------------------------------------------
    */

    $stmtHeaderSol = $pdo->prepare(

        "UPDATE $tabla_encabezado_sol

        SET
            status_autorizacion_ingreso = :statusAutorizacion,
            usuario_autorizacion_ingreso = :usuarioAutorizacion,
            fecha_autorizacion_ingreso = :fechaAutorizacion,
            comentario_autorizacion_ingreso = :comentarioAutorizacion,
            status = :status

        WHERE id = :id"

    );

    $stmtHeaderSol->execute([

        ':statusAutorizacion' => 'A',
        ':usuarioAutorizacion' => $username,
        ':fechaAutorizacion' => date('Y-m-d H:i:s'),
        ':comentarioAutorizacion' => $comentarioAutorizacion,
        ':status' => 'C',
        ':id' => $id

    ]);

    /*
    |--------------------------------------------------------------------------
    | COMMIT
    |--------------------------------------------------------------------------
    */

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'mensaje' => 'Datos guardados correctamente'
    ]);

    exit;

} catch (Throwable $e) {

    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'status' => 'error',
        'mensaje' => 'Error al guardar la información: ' . $e->getMessage()
    ]);

    exit;
}
?>