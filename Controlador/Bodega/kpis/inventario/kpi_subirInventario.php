<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
// NOTA: PhpSpreadsheet requiere Composer. Instalar con: composer require phpoffice/phpspreadsheet
// Si ya está instalado, descomentar la línea de abajo:
// require_once __DIR__ . '/../../../../vendor/autoload.php';

header('Content-Type: application/json');

use PhpOffice\PhpSpreadsheet\IOFactory;

$pdo = $PDOconnection;
$id_cronograma = (int)($_POST['id_cronograma'] ?? 0);
$id_ubicacion = (int)($_POST['id_ubicacion'] ?? 0);
$nombre_ubicacion = $_POST['nombre_ubicacion'] ?? '';
$action = $_POST['action'] ?? 'preview';

if (!$id_cronograma || !$id_ubicacion || !$nombre_ubicacion) {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
    exit;
}

try {

    if ($action === 'preview') {
        if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'Error al subir archivo']);
            exit;
        }

        $archivo = $_FILES['archivo']['tmp_name'];
        $spreadsheet = IOFactory::load($archivo);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        $items = [];
        foreach ($rows as $index => $row) {
            if ($index === 0) continue;
            if (empty(trim($row[0] ?? ''))) continue;

            $cantidad_sap = (float)str_replace(',', '', $row[5] ?? 0);
            $fisico_raw = str_replace(',', '', $row[6] ?? '');
            $fisico = $fisico_raw !== '' ? (float)$fisico_raw : null;
            $costo_promedio = (float)str_replace(',', '', $row[8] ?? 0);
            $diferencia = $fisico !== null ? $fisico - $cantidad_sap : null;
            $dif_dinero = $diferencia !== null ? $diferencia * $costo_promedio : null;

            $items[] = [
                'item_code' => trim($row[0] ?? ''),
                'item_name' => trim($row[1] ?? ''),
                'grupo' => trim($row[2] ?? ''),
                'ubicacion_sap' => trim($row[3] ?? ''),
                'whs_code' => trim($row[4] ?? ''),
                'cantidad_sap' => $cantidad_sap,
                'fisico' => $fisico,
                'costo_promedio' => $costo_promedio,
                'total' => (float)str_replace(',', '', $row[9] ?? 0),
                'diferencia' => $diferencia,
                'dif_dinero' => $dif_dinero,
            ];
        }

        // Store in session for later save
        session_start();
        $_SESSION['inventario_preview'] = [
            'id_cronograma' => $id_cronograma,
            'id_ubicacion' => $id_ubicacion,
            'nombre_ubicacion' => $nombre_ubicacion,
            'items' => $items,
        ];

        // Calculate summary
        $total_items = count($items);
        $total_cantidad_sap = array_sum(array_column($items, 'cantidad_sap'));
        $total_fisico = array_sum(array_filter(array_column($items, 'fisico'), fn($v) => $v !== null));
        $items_con_fisico = count(array_filter($items, fn($i) => $i['fisico'] !== null));
        $items_con_diferencia = count(array_filter($items, fn($i) => $i['diferencia'] !== null && $i['diferencia'] != 0));
        $total_diferencia = array_sum(array_filter(array_column($items, 'diferencia'), fn($v) => $v !== null));
        $total_dif_dinero = array_sum(array_filter(array_column($items, 'dif_dinero'), fn($v) => $v !== null));

        echo json_encode([
            'status' => 'ok',
            'action' => 'preview',
            'total_items' => $total_items,
            'items' => $items,
            'resumen' => [
                'total_items' => $total_items,
                'total_cantidad_sap' => $total_cantidad_sap,
                'total_fisico' => $total_fisico,
                'items_con_fisico' => $items_con_fisico,
                'items_con_diferencia' => $items_con_diferencia,
                'total_diferencia' => $total_diferencia,
                'total_dif_dinero' => $total_dif_dinero,
            ]
        ]);

    } elseif ($action === 'save') {
        session_start();
        if (!isset($_SESSION['inventario_preview'])) {
            echo json_encode(['status' => 'error', 'message' => 'No hay datos de inventario para guardar. Primero cargue el Excel.']);
            exit;
        }

        $data = $_SESSION['inventario_preview'];
        $usuario = $_COOKIE['loginv2'] ?? 'sistema';

        $pdo->beginTransaction();

        $stmtCab = $pdo->prepare("INSERT INTO bodega_kpis_inventario_cabecera
            (id_cronograma, id_ubicacion, nombre_ubicacion, usuario_subio, total_items_excel, estado, fecha_subida)
            VALUES (:id_cronograma, :id_ubicacion, :nombre_ubicacion, :usuario, :total_items, 'COMPLETADO', NOW())");
        $stmtCab->execute([
            ':id_cronograma' => $data['id_cronograma'],
            ':id_ubicacion' => $data['id_ubicacion'],
            ':nombre_ubicacion' => $data['nombre_ubicacion'],
            ':usuario' => $usuario,
            ':total_items' => count($data['items']),
        ]);
        $id_inventario = $pdo->lastInsertId();

        $stmtDet = $pdo->prepare("INSERT INTO bodega_kpis_inventario_detalle
            (id_inventario, item_code, item_name, grupo, ubicacion_sap, whs_code, cantidad_sap, costo_promedio, total, fisico, diferencia, dif_dinero)
            VALUES (:id_inv, :item_code, :item_name, :grupo, :ubicacion_sap, :whs_code, :cantidad_sap, :costo_promedio, :total, :fisico, :diferencia, :dif_dinero)");

        foreach ($data['items'] as $item) {
            $stmtDet->execute([
                ':id_inv' => $id_inventario,
                ':item_code' => $item['item_code'],
                ':item_name' => $item['item_name'],
                ':grupo' => $item['grupo'],
                ':ubicacion_sap' => $item['ubicacion_sap'],
                ':whs_code' => $item['whs_code'],
                ':cantidad_sap' => $item['cantidad_sap'],
                ':costo_promedio' => $item['costo_promedio'],
                ':total' => $item['total'],
                ':fisico' => $item['fisico'],
                ':diferencia' => $item['diferencia'],
                ':dif_dinero' => $item['dif_dinero'],
            ]);
        }

        $pdo->commit();

        $stmtUpd = $pdo->prepare("UPDATE bodega_kpis_cronogramas_ubicaciones SET estado = 'I' WHERE id_cronograma = :id_cronograma AND id_ubicacion = :id_ubicacion");
        $stmtUpd->execute([
            ':id_cronograma' => $data['id_cronograma'],
            ':id_ubicacion' => $data['id_ubicacion'],
        ]);

        unset($_SESSION['inventario_preview']);

        echo json_encode([
            'status' => 'ok',
            'action' => 'save',
            'message' => 'Inventario guardado correctamente. Total: ' . count($data['items']) . ' items.',
            'id_inventario' => $id_inventario
        ]);
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
