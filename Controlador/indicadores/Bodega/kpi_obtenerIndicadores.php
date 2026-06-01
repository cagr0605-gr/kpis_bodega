<?php
require_once __DIR__ . '/../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$pdo = $PDOconnection;
$id_indicador = isset($_GET['id_indicador']) ? (int)$_GET['id_indicador'] : 0;
$anio = (int)($_GET['anio'] ?? date('Y'));

try {
    // Traer indicadores desde la BD
    $stmtInd = $pdo->query("
        SELECT id, nombre, descripcion, objetivo, formula,
               tipo, grupo, perspectiva, unidad_medida,
               CAST(meta_verde AS DECIMAL(10,2)) as meta_verde,
               CAST(meta_amarilla_min AS DECIMAL(10,2)) as meta_amarilla_min,
               CAST(meta_amarilla_max AS DECIMAL(10,2)) as meta_amarilla_max,
               fuente_informacion, responsable, autorizados, proceso, orden
        FROM bodega_kpis_indicadores
        WHERE estado = 'A'
        ORDER BY orden
    ");
    $indicadores = $stmtInd->fetchAll(PDO::FETCH_ASSOC);
    // Convertir campos numéricos
    foreach ($indicadores as &$ind) {
        $ind['id'] = (int)$ind['id'];
        $ind['meta_verde'] = (float)$ind['meta_verde'];
        $ind['meta_amarilla_min'] = (float)$ind['meta_amarilla_min'];
        $ind['meta_amarilla_max'] = (float)$ind['meta_amarilla_max'];
        $ind['orden'] = (int)$ind['orden'];
    }
    unset($ind);

    // Extraer procesos únicos
    $procesos = [];
    foreach ($indicadores as $ind) {
        $p = $ind['proceso'] ?? 'General';
        if (!in_array($p, $procesos)) $procesos[] = $p;
    }
    sort($procesos);

    $data = ['indicadores' => $indicadores, 'procesos' => $procesos];

    if ($id_indicador) {
        // Obtener observaciones guardadas para este indicador y año
        $stmtObs = $pdo->prepare("
            SELECT mes, id, valor, estado, observacion, analizado_por, conteos_programados, conteos_realizados
            FROM bodega_kpis_resultados 
            WHERE id_indicador = :id AND anio = :anio
            ORDER BY mes ASC
        ");
        $stmtObs->execute([':id' => $id_indicador, ':anio' => $anio]);
        $observaciones = $stmtObs->fetchAll(PDO::FETCH_ASSOC);
        
        $obsPorMes = [];
        foreach ($observaciones as $o) {
            $obsPorMes[(int)$o['mes']] = $o;
        }

        // Calcular datos dinámicos según el indicador
        if ($id_indicador == 1) {
            // Indicador 1: Conteo Cíclico
            $sqlProg = "SELECT MONTH(cu.fecha_inicio) as mes, COUNT(*) as programados
                        FROM bodega_kpis_cronogramas_ubicaciones cu
                        INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
                        WHERE c.anio = :anio1
                        GROUP BY MONTH(cu.fecha_inicio)";
            $stmtProg = $pdo->prepare($sqlProg);
            $stmtProg->execute([':anio1' => $anio]);
            $progData = $stmtProg->fetchAll(PDO::FETCH_ASSOC);
            $progPorMes = [];
            foreach ($progData as $p) $progPorMes[(int)$p['mes']] = (int)$p['programados'];

            $sqlReal = "SELECT MONTH(cu.fecha_inicio) as mes, COUNT(*) as realizados
                        FROM bodega_kpis_cronogramas_ubicaciones cu
                        INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
                        WHERE c.anio = :anio2 AND cu.estado = 'I'
                        GROUP BY MONTH(cu.fecha_inicio)";
            $stmtReal = $pdo->prepare($sqlReal);
            $stmtReal->execute([':anio2' => $anio]);
            $realData = $stmtReal->fetchAll(PDO::FETCH_ASSOC);
            $realPorMes = [];
            foreach ($realData as $r) $realPorMes[(int)$r['mes']] = (int)$r['realizados'];

            $mesesES_corto = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
            $mesesES_largo = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

            $meses = [];
            for ($m = 1; $m <= 12; $m++) {
                $prog = $progPorMes[$m] ?? 0;
                $real = $realPorMes[$m] ?? 0;
                $valor = $prog > 0 ? round(($real / $prog) * 100, 2) : null;
                
                $estado = null;
                if ($valor !== null) {
                    if ($valor >= 100) $estado = 'V';
                    elseif ($valor >= 70) $estado = 'A';
                    else $estado = 'R';
                }

                $obs = $obsPorMes[$m] ?? null;
                
                $meses[] = [
                    'id' => $obs ? (int)$obs['id'] : null,
                    'mes' => $m,
                    'mes_nombre' => $mesesES_corto[$m],
                    'mes_completo' => $mesesES_largo[$m],
                    'valor' => $obs && $obs['valor'] !== null ? (float)$obs['valor'] : $valor,
                    'conteos_programados' => $prog,
                    'conteos_realizados' => $real,
                    'estado' => $obs && $obs['estado'] ? $obs['estado'] : $estado,
                    'observacion' => $obs ? $obs['observacion'] : null,
                    'analizado_por' => $obs ? $obs['analizado_por'] : null,
                    'tiene_datos' => ($prog > 0 || $real > 0),
                ];
            }

        } else {
            // Indicador 2: Precisión de Inventario
            $sqlPrec = "SELECT 
                            MONTH(cu.fecha_inicio) as mes,
                            SUM(det.cantidad_sap) as total_sap,
                            SUM(det.fisico) as total_fisico,
                            SUM(ABS(det.fisico - det.cantidad_sap)) as total_diferencia
                        FROM bodega_kpis_inventario_detalle det
                        INNER JOIN bodega_kpis_inventario_cabecera cab ON det.id_inventario = cab.id
                        INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
                        WHERE YEAR(cu.fecha_inicio) = :anio3
                        GROUP BY MONTH(cu.fecha_inicio)
                        ORDER BY mes";
            $stmtPrec = $pdo->prepare($sqlPrec);
            $stmtPrec->execute([':anio3' => $anio]);
            $precData = $stmtPrec->fetchAll(PDO::FETCH_ASSOC);
            
            $precPorMes = [];
            foreach ($precData as $p) {
                $m = (int)$p['mes'];
                $sap = (float)$p['total_sap'];
                $diferencia = (float)$p['total_diferencia'];
                $precPorMes[$m] = [
                    'valor' => $sap > 0 ? round((1 - $diferencia / $sap) * 100, 2) : null,
                ];
            }

            $mesesES_corto = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
            $mesesES_largo = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

            $meses = [];
            for ($m = 1; $m <= 12; $m++) {
                $data = $precPorMes[$m] ?? null;
                $valor = $data ? $data['valor'] : null;
                
                $estado = null;
                if ($valor !== null) {
                    if ($valor >= 90) $estado = 'V';
                    elseif ($valor >= 70) $estado = 'A';
                    else $estado = 'R';
                }

                $obs = $obsPorMes[$m] ?? null;

                $meses[] = [
                    'id' => $obs ? (int)$obs['id'] : null,
                    'mes' => $m,
                    'mes_nombre' => $mesesES_corto[$m],
                    'mes_completo' => $mesesES_largo[$m],
                    'valor' => $obs && $obs['valor'] !== null ? (float)$obs['valor'] : $valor,
                    'conteos_programados' => null,
                    'conteos_realizados' => null,
                    'estado' => $obs && $obs['estado'] ? $obs['estado'] : $estado,
                    'observacion' => $obs ? $obs['observacion'] : null,
                    'analizado_por' => $obs ? $obs['analizado_por'] : null,
                    'tiene_datos' => ($valor !== null),
                ];
            }
        }

        $indicadorSel = null;
        foreach ($indicadores as $ind) {
            if ($ind['id'] == $id_indicador) {
                $indicadorSel = $ind;
                break;
            }
        }

        $data['indicador'] = $indicadorSel;
        $data['resultados'] = $meses;
        $data['anio'] = $anio;
    }

    echo json_encode(['status' => 'ok', 'data' => $data]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
