<?php

include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

header('Content-Type: application/json');

date_default_timezone_set('America/Bogota');
function parseMoney(?string $valor): float {

    if ($valor === null || trim($valor) === '') {
        return 0;
    }

    // quitar puntos de miles
    $valor = str_replace('.', '', trim($valor));

    // convertir coma decimal a punto
    $valor = str_replace(',', '.', $valor);

    return (float)$valor;
}
function parseDecimal(?string $valor): float {

    if ($valor === null || $valor === '') {
        return 0.0;
    }

    $valor = trim($valor);

    // Formato: 1.500,25
    if (strpos($valor, ',') !== false) {

        $valor = str_replace('.', '', $valor);
        $valor = str_replace(',', '.', $valor);
    }

    return is_numeric($valor) ? (float)$valor : 0.0;
}

try {

    $pdo = $PDOconnection;

    $pdo->beginTransaction();

    $fecha_actual = date('Y-m-d H:i:s');

    $tipo = $_POST['Tipo'] ?? '';

    if ($tipo !== 'tpi' && $tipo !== 'tso') {
        throw new Exception('Tipo inválido');
    }

    /*
    |--------------------------------------------------------------------------
    | TABLAS
    |--------------------------------------------------------------------------
    */

    $tablaCabecera = ($tipo === 'tpi')
        ? 'bapus_entradas_cabecera'
        : 'bapus_solicitudes_cabecera';

    $tablaDetalle = ($tipo === 'tpi')
        ? 'bapus_entradas_detalle'
        : 'bapus_solocitudes_detalle';

    $DocEntry = (int)($_POST['DocEntry'] ?? 0);

    /*
    |--------------------------------------------------------------------------
    | CABECERA
    |--------------------------------------------------------------------------
    */

    if ($tipo === 'tpi') {

        $queryCabecera = "

            INSERT INTO $tablaCabecera
            (
                DocEntry,
                DocNum,
                DocDate,
                U_SECUENCIA,
                SlpCode,
                SlpName,
                CardCode,
                CardName,
                Fecha,
                observaciones,
                Comments,
                status,
                username,
                id_solicitud
            )

            VALUES
            (
                :DocEntry,
                :DocNum,
                :DocDate,
                :U_SECUENCIA,
                :SlpCode,
                :SlpName,
                :CardCode,
                :CardName,
                :Fecha,
                :observaciones,
                :Comments,
                'O',
                :username,
                :id_solicitud
            )

        ";

    } else {

        $queryCabecera = "

            INSERT INTO $tablaCabecera
            (
                DocEntry,
                DocNum,
                DocDate,
                U_SECUENCIA,
                SlpCode,
                SlpName,
                CardCode,
                CardName,
                Fecha,
                observaciones,
                Comments,
                status,
                username
            )

            VALUES
            (
                :DocEntry,
                :DocNum,
                :DocDate,
                :U_SECUENCIA,
                :SlpCode,
                :SlpName,
                :CardCode,
                :CardName,
                :Fecha,
                :observaciones,
                :Comments,
                'O',
                :username
            )

        ";
    }

    /*
    |--------------------------------------------------------------------------
    | OBSERVACIONES
    |--------------------------------------------------------------------------
    */

    $observaciones = '';

    if ($tipo === 'tpi') {
        $observaciones = $_POST['comentario_autorizacion_ingreso'] ?? '';
    } else {
        $observaciones = $_POST['observaciones'] ?? '';
    }

    /*
    |--------------------------------------------------------------------------
    | PARAMS CABECERA
    |--------------------------------------------------------------------------
    */

    $paramsCabecera = [

        ':DocEntry' => $DocEntry,
        ':DocNum' => $_POST['DocNum'] ?? '',
        ':DocDate' => $_POST['DocDate'] ?? '',
        ':U_SECUENCIA' => $_POST['U_SECUENCIA'] ?? '',
        ':SlpCode' => $_POST['SlpCode'] ?? '',
        ':SlpName' => $_POST['SlpName'] ?? '',
        ':CardCode' => $_POST['CardCode'] ?? '',
        ':CardName' => $_POST['CardName'] ?? '',
        ':Fecha' => $fecha_actual,
        ':observaciones' => $observaciones,
        ':Comments' => $_POST['Comments'] ?? '',
        ':username' => $_COOKIE['loginv2'] ?? 'sistema'

    ];

    // Solo tpi
    if ($tipo === 'tpi') {
        $paramsCabecera[':id_solicitud'] = $_POST['id_solicitud'] ?? 0;
    }

    $stmtCabecera = $pdo->prepare($queryCabecera);

    $stmtCabecera->execute($paramsCabecera);

    $idCabecera = $pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | DETALLE
    |--------------------------------------------------------------------------
    */

    if ($tipo === 'tpi') {

        $queryDetalle = "

            INSERT INTO $tablaDetalle
            (
                id_cabecera,
                LineNum,
                ItemCode,
                Dscription,
                TaxCode,
                OcrName,
                OcrCode,
                CantidadFactura,
                cant_salida,
                DiscPrcnt,
                PriceBefDi,
                WhsName,
                WhsCode,
                grupo_bapu,
                id_grupo,
                referencia_bapu,
                id_referencia,
                descuento_bapu,
                StockPrice,
                Price,
                SubTotal,
                Rate,
                VatSum,
                PriceAfVAT
            )

            VALUES
            (
                :id_cabecera,
                :LineNum,
                :ItemCode,
                :Dscription,
                :TaxCode,
                :OcrName,
                :OcrCode,
                :CantidadFactura,
                :cant_salida,
                :DiscPrcnt,
                :PriceBefDi,
                :WhsName,
                :WhsCode,
                :grupo_bapu,
                :id_grupo,
                :referencia_bapu,
                :id_referencia,
                :descuento_bapu,
                :StockPrice,
                :Price,
                :SubTotal,
                :Rate,
                :VatSum,
                :PriceAfVAT
            )

        ";

    } else {

        $queryDetalle = "

            INSERT INTO $tablaDetalle
            (
                id_cabecera,
                LineNum,
                ItemCode,
                Dscription,
                TaxCode,
                OcrName,
                OcrCode,
                CantidadFactura,
                DiscPrcnt,
                PriceBefDi,
                WhsName,
                WhsCode,
                grupo_bapu,
                id_grupo,
                referencia_bapu,
                id_referencia,
                descuento_bapu,
                StockPrice,
                Price,
                SubTotal,
                Rate,
                VatSum,
                PriceAfVAT
            )

            VALUES
            (
                :id_cabecera,
                :LineNum,
                :ItemCode,
                :Dscription,
                :TaxCode,
                :OcrName,
                :OcrCode,
                :CantidadFactura,
                :DiscPrcnt,
                :PriceBefDi,
                :WhsName,
                :WhsCode,
                :grupo_bapu,
                :id_grupo,
                :referencia_bapu,
                :id_referencia,
                :descuento_bapu,
                :StockPrice,
                :Price,
                :SubTotal,
                :Rate,
                :VatSum,
                :PriceAfVAT
            )

        ";
    }

    $stmtDetalle = $pdo->prepare($queryDetalle);

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES
    |--------------------------------------------------------------------------
    */

    $checks = $_POST['procesarCheck'] ?? [];

    $detallesInsertados = 0;

    $validarUbicacion = 0;

    $ubicaciones = $_POST['ubicacion'] ?? [];

    /*
    |--------------------------------------------------------------------------
    | RECORRER DETALLES
    |--------------------------------------------------------------------------
    */

    foreach ($checks as $i => $valor) {

        if ($valor !== 'Y') {
            continue;
        }

        $cantidad = parseDecimal($_POST['cantidadEnBodega'][$i] ?? '');

        if ($cantidad <= 0) {
            continue;
        }

        // No permitir decimales
        if ($cantidad != floor($cantidad)) {

            $pdo->rollBack();

            echo json_encode([
                'status' => 'error',
                'mensaje' => 'La cantidad "' . $cantidad . '" no puede tener decimales.'
            ]);

            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR CANTIDADES
        |--------------------------------------------------------------------------
        */

        $cantidadFactura = intval($_POST['cantidadFactura'][$i] ?? 0);

        $cantidadDisponible = intval($_POST['cantidadDisponible'][$i] ?? 0);

        $solicitado = intval($_POST['cantidadEnBodega'][$i] ?? 0);

        $maximoPermitido = $cantidadFactura - $cantidadDisponible;

        if (($solicitado + $cantidadDisponible) > $cantidadFactura) {

            $pdo->rollBack();

            $msg = ($maximoPermitido <= 0)
                ? "Las cantidades de este producto ya fueron ingresadas en su totalidad."
                : "La cantidad es inválida. Puedes ingresar máximo $maximoPermitido";

            echo json_encode([
                'status' => 'error',
                'mensaje' => $msg
            ]);

            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR UBICACION SOLO TPI
        |--------------------------------------------------------------------------
        */

        if ($tipo === 'tpi' && empty($ubicaciones[$i] ?? '')) {
            $validarUbicacion++;
        }

        /*
        |--------------------------------------------------------------------------
        | PARAMS DETALLE
        |--------------------------------------------------------------------------
        */

        $paramsDetalle = [

            ':id_cabecera' => $idCabecera,
            ':LineNum' => $_POST['LineNum'][$i] ?? 0,
            ':ItemCode' => $_POST['ItemCode'][$i] ?? '',
            ':Dscription' => $_POST['Dscription'][$i] ?? '',
            ':TaxCode' => $_POST['TaxCode'][$i] ?? '',
            ':OcrName' => $_POST['OcrName'][$i] ?? '',
            ':OcrCode' => $_POST['OcrCode'][$i] ?? '',
            ':CantidadFactura' => $cantidad,
            ':DiscPrcnt' => $_POST['DiscPrcnt'][$i] ?? 0,
            ':PriceBefDi' => $_POST['PriceBefDi'][$i] ?? 0,
            ':WhsName' => $_POST['WhsName'][$i] ?? '',
            ':WhsCode' => $_POST['WhsCode'][$i] ?? '',
            ':grupo_bapu' => $_POST['grupo'][$i] ?? '',
            ':id_grupo' => $_POST['idgrupo'][$i] ?? '',
            ':referencia_bapu' => $_POST['referencia'][$i] ?? '',
            ':id_referencia' => $_POST['referenciaBapu'][$i] ?? '',
            ':descuento_bapu' => $_POST['descuento'][$i] ?? 0,
            ':StockPrice' => parseDecimal($_POST['StockPrice'][$i] ?? 0),
            ':Price' => parseDecimal($_POST['Price'][$i] ?? 0),
            ':SubTotal' => parseDecimal($_POST['SubTotal'][$i] ?? 0),
            ':Rate' => parseDecimal($_POST['Rate'][$i] ?? 0),
            ':VatSum' => parseDecimal($_POST['VatSum'][$i] ?? 0),
            ':PriceAfVAT' => parseDecimal($_POST['PriceAfVAT'][$i] ?? 0)

        ];

        // SOLO TPI
        if ($tipo === 'tpi') {
            $paramsDetalle[':cant_salida'] = 0;
        }

        $stmtDetalle->execute($paramsDetalle);

        $detallesInsertados++;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR UBICACIONES
    |--------------------------------------------------------------------------
    */

    if ($tipo === 'tpi' && $validarUbicacion > 0) {

        $pdo->rollBack();

        echo json_encode([
            'status' => 'error',
            'mensaje' => 'El campo de ubicación no puede estar vacío'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR ITEMS
    |--------------------------------------------------------------------------
    */

    if ($detallesInsertados === 0) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        echo json_encode([
            'status' => 'error',
            'mensaje' => 'No se seleccionó ningún ítem válido para guardar o las cantidades son cero.'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | COMMIT
    |--------------------------------------------------------------------------
    */

    $pdo->commit();

    echo json_encode([
        'status' => 'ok',
        'mensaje' => 'Guardado correctamente'
    ]);

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'status' => 'error',
        'mensaje' => $e->getMessage()
    ]);
}