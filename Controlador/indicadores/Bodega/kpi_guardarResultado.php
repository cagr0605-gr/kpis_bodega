<?php
require_once __DIR__ . '/../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$pdo = $PDOconnection;

$id = (int)($_POST['id'] ?? 0);
$id_indicador = (int)($_POST['id_indicador'] ?? 0);
$anio = (int)($_POST['anio'] ?? 0);
$mes = (int)($_POST['mes'] ?? 0);
$observacion = $_POST['observacion'] ?? '';
$analizado_por = $_POST['analizado_por'] ?? '';

if (!$id_indicador || !$anio || !$mes) {
    echo json_encode(['status' => 'error', 'message' => 'Faltan datos requeridos (indicador, año, mes)']);
    exit;
}

try {
    // Determinar metas según el indicador
    $meta_verde = $id_indicador == 1 ? 100 : 90;
    $meta_amarilla_min = 70;

    // Obtener valor calculado desde los datos dinámicos
    $valor = null;
    $conteos_programados = null;
    $conteos_realizados = null;

    if ($id_indicador == 1) {
        // Calcular conteos programados del mes
        $stmt = $pdo->prepare("SELECT COUNT(*) as total 
            FROM bodega_kpis_cronogramas_ubicaciones cu
            INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
            WHERE c.anio = :anio AND MONTH(cu.fecha_inicio) = :mes");
        $stmt->execute([':anio' => $anio, ':mes' => $mes]);
        $conteos_programados = (int)$stmt->fetchColumn();

        // Calcular conteos realizados del mes: ubicaciones con estado 'I' (Inventariado)
        $stmt = $pdo->prepare("SELECT COUNT(*) as total 
            FROM bodega_kpis_cronogramas_ubicaciones cu
            INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
            WHERE c.anio = :anio2 AND MONTH(cu.fecha_inicio) = :mes2 AND cu.estado = 'I'");
        $stmt->execute([':anio2' => $anio, ':mes2' => $mes]);
        $conteos_realizados = (int)$stmt->fetchColumn();

        // Calcular valor
        if ($conteos_programados > 0) {
            $valor = round(($conteos_realizados / $conteos_programados) * 100, 2);
        }
    } else {
        // Indicador 2: Precisión de Inventario
        $stmt = $pdo->prepare("SELECT 
            SUM(det.cantidad_sap) as total_sap,
            SUM(det.fisico) as total_fisico,
            SUM(ABS(det.fisico - det.cantidad_sap)) as total_diferencia
            FROM bodega_kpis_inventario_detalle det
            INNER JOIN bodega_kpis_inventario_cabecera cab ON det.id_inventario = cab.id
            INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
            WHERE YEAR(cu.fecha_inicio) = :anio AND MONTH(cu.fecha_inicio) = :mes");
        $stmt->execute([':anio' => $anio, ':mes' => $mes]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $sap = (float)($row['total_sap'] ?? 0);
        $diferencia = (float)($row['total_diferencia'] ?? 0);
        if ($sap > 0) {
            $valor = round((1 - $diferencia / $sap) * 100, 2);
        }
    }

    // Determinar estado
    $estado = null;
    if ($valor !== null) {
        if ($valor >= $meta_verde) $estado = 'V';
        elseif ($valor >= $meta_amarilla_min) $estado = 'A';
        else $estado = 'R';
    }

    if ($id) {
        // Actualizar existente (solo observación y analista)
        $stmt = $pdo->prepare("UPDATE bodega_kpis_resultados SET 
            valor = :valor,
            conteos_programados = :prog,
            conteos_realizados = :real,
            estado = :estado,
            observacion = :observacion,
            analizado_por = :analizado_por,
            updated_at = NOW()
            WHERE id = :id");
        $stmt->execute([
            ':valor' => $valor,
            ':prog' => $conteos_programados,
            ':real' => $conteos_realizados,
            ':estado' => $estado,
            ':observacion' => $observacion,
            ':analizado_por' => $analizado_por,
            ':id' => $id,
        ]);
        $mensaje = 'Análisis guardado correctamente';
    } else {
        // Verificar si ya existe
        $stmtCheck = $pdo->prepare("SELECT id FROM bodega_kpis_resultados 
            WHERE id_indicador = :id_indicador AND anio = :anio AND mes = :mes");
        $stmtCheck->execute([':id_indicador' => $id_indicador, ':anio' => $anio, ':mes' => $mes]);
        $existente = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($existente) {
            $stmt = $pdo->prepare("UPDATE bodega_kpis_resultados SET 
                valor = :valor,
                conteos_programados = :prog,
                conteos_realizados = :real,
                estado = :estado,
                observacion = :observacion,
                analizado_por = :analizado_por,
                updated_at = NOW()
                WHERE id = :id");
            $stmt->execute([
                ':valor' => $valor,
                ':prog' => $conteos_programados,
                ':real' => $conteos_realizados,
                ':estado' => $estado,
                ':observacion' => $observacion,
                ':analizado_por' => $analizado_por,
                ':id' => $existente['id'],
            ]);
            $mensaje = 'Análisis actualizado correctamente';
        } else {
            $stmt = $pdo->prepare("INSERT INTO bodega_kpis_resultados 
                (id_indicador, anio, mes, valor, conteos_programados, conteos_realizados, estado, observacion, analizado_por)
                VALUES (:id_indicador, :anio, :mes, :valor, :prog, :real, :estado, :observacion, :analizado_por)");
            $stmt->execute([
                ':id_indicador' => $id_indicador,
                ':anio' => $anio,
                ':mes' => $mes,
                ':valor' => $valor,
                ':prog' => $conteos_programados,
                ':real' => $conteos_realizados,
                ':estado' => $estado,
                ':observacion' => $observacion,
                ':analizado_por' => $analizado_por,
            ]);
            $mensaje = 'Análisis guardado correctamente';
        }
    }

    echo json_encode([
        'status' => 'ok',
        'message' => $mensaje,
        'valor' => $valor,
        'estado' => $estado,
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
