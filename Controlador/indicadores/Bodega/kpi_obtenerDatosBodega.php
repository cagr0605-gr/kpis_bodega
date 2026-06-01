<?php
require_once __DIR__ . '/../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$pdo = $PDOconnection;
$anio = (int)($_GET['anio'] ?? date('Y'));

try {
    // ================================================================
    // INDICADOR 1: Cumplimiento del Conteo Cíclico
    // ================================================================
    
    // 1a. Conteos programados por mes: ubicaciones asignadas a cronogramas activos del año
    $sqlProg = "SELECT 
                    MONTH(cu.fecha_inicio) as mes,
                    COUNT(*) as programados
                FROM bodega_kpis_cronogramas_ubicaciones cu
                INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
                WHERE c.anio = :anio1
                GROUP BY MONTH(cu.fecha_inicio)
                ORDER BY mes";
    $stmtProg = $pdo->prepare($sqlProg);
    $stmtProg->execute([':anio1' => $anio]);
    $programados = $stmtProg->fetchAll(PDO::FETCH_ASSOC);
    
    $progPorMes = [];
    foreach ($programados as $p) {
        $progPorMes[(int)$p['mes']] = (int)$p['programados'];
    }

    // 1b. Conteos realizados por mes: ubicaciones con estado 'I' (Inventariado)
    $sqlReal = "SELECT 
                    MONTH(cu.fecha_inicio) as mes,
                    COUNT(*) as realizados
                FROM bodega_kpis_cronogramas_ubicaciones cu
                INNER JOIN bodega_kpis_cronogramas c ON cu.id_cronograma = c.id
                WHERE c.anio = :anio2 AND cu.estado = 'I'
                GROUP BY MONTH(cu.fecha_inicio)
                ORDER BY mes";
    $stmtReal = $pdo->prepare($sqlReal);
    $stmtReal->execute([':anio2' => $anio]);
    $realizados = $stmtReal->fetchAll(PDO::FETCH_ASSOC);
    
    $realPorMes = [];
    foreach ($realizados as $r) {
        $mes = (int)$r['mes'];
        $realPorMes[$mes] = (int)$r['realizados'];
    }

    // ================================================================
    // INDICADOR 2: Precisión de Inventario (por mes)
    // ================================================================
    
    $sqlPrec = "SELECT 
                    MONTH(cu.fecha_inicio) as mes,
                    SUM(det.cantidad_sap) as total_sap,
                    SUM(det.fisico) as total_fisico,
                    SUM(ABS(det.fisico - det.cantidad_sap)) as total_diferencia,
                    COUNT(DISTINCT cab.id) as total_inventarios,
                    COUNT(det.id) as total_items
                FROM bodega_kpis_inventario_detalle det
                INNER JOIN bodega_kpis_inventario_cabecera cab ON det.id_inventario = cab.id
                INNER JOIN bodega_kpis_cronogramas_ubicaciones cu ON cab.id_cronograma = cu.id_cronograma AND cab.id_ubicacion = cu.id_ubicacion
                WHERE YEAR(cu.fecha_inicio) = :anio3
                GROUP BY MONTH(cu.fecha_inicio)
                ORDER BY mes";
    $stmtPrec = $pdo->prepare($sqlPrec);
    $stmtPrec->execute([':anio3' => $anio]);
    $precisionData = $stmtPrec->fetchAll(PDO::FETCH_ASSOC);
    
    $precPorMes = [];
    foreach ($precisionData as $prec) {
        $mes = (int)$prec['mes'];
        $sap = (float)$prec['total_sap'];
        $fis = (float)$prec['total_fisico'];
        $diferencia = (float)$prec['total_diferencia'];
        $precision = $sap > 0 ? round((1 - $diferencia / $sap) * 100, 2) : null;
        $precPorMes[$mes] = [
            'valor' => $precision,
            'total_sap' => $sap,
            'total_fisico' => $fis,
            'total_inventarios' => (int)$prec['total_inventarios'],
            'total_items' => (int)$prec['total_items'],
        ];
    }

    // ================================================================
    // Construir datos de los 2 indicadores
    // ================================================================
    
    $mesesES_corto = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
    $mes_actual = (int)date('m');
    $resultado = [];

    // -- Indicador 1 --
    $meses1 = [];
    for ($m = 1; $m <= 12; $m++) {
        $prog = $progPorMes[$m] ?? 0;
        $real = $realPorMes[$m] ?? 0;
        $valor = $prog > 0 ? round(($real / $prog) * 100, 2) : ($prog == 0 && $real > 0 ? null : null);
        
        // Estado
        $estado = null;
        if ($valor !== null) {
            if ($valor >= 100) $estado = 'V';
            elseif ($valor >= 70) $estado = 'A';
            else $estado = 'R';
        }
        
        $meses1[] = [
            'mes' => $m,
            'mes_nombre' => $mesesES_corto[$m],
            'valor' => $valor,
            'conteos_programados' => $prog,
            'conteos_realizados' => $real,
            'estado' => $estado,
        ];
    }

    $valores1 = array_filter(array_column($meses1, 'valor'), fn($v) => $v !== null);
    $promedio1 = count($valores1) > 0 ? round(array_sum($valores1) / count($valores1), 2) : null;

    $resultado[] = [
        'id' => 1,
        'nombre' => 'Cumplimiento del Conteo Cíclico',
        'descripcion' => 'Mide el porcentaje de cumplimiento de las actividades de control y verificación de inventario ejecutadas frente a las programadas en el periodo.',
        'formula' => '((Conteos realizados) / (Conteos programados)) * 100',
        'unidad_medida' => '%',
        'meta_verde' => 100,
        'meta_amarilla_min' => 70,
        'meta_amarilla_max' => 99.99,
        'proceso' => 'Bodega',
        'orden' => 1,
        'mes_actual' => $meses1[$mes_actual - 1],
        'mes_anterior' => $mes_actual > 1 ? $meses1[$mes_actual - 2] : null,
        'promedio_ytd' => $promedio1,
        'meses' => $meses1,
        'es_dinamico' => true,
    ];

    // -- Indicador 2 --
    $meses2 = [];
    for ($m = 1; $m <= 12; $m++) {
        $data = $precPorMes[$m] ?? null;
        $valor = $data ? $data['valor'] : null;
        
        $estado = null;
        if ($valor !== null) {
            if ($valor >= 90) $estado = 'V';
            elseif ($valor >= 70) $estado = 'A';
            else $estado = 'R';
        }
        
        $meses2[] = [
            'mes' => $m,
            'mes_nombre' => $mesesES_corto[$m],
            'valor' => $valor,
            'conteos_programados' => null,
            'conteos_realizados' => null,
            'estado' => $estado,
            'total_sap' => $data ? $data['total_sap'] : null,
            'total_fisico' => $data ? $data['total_fisico'] : null,
            'total_inventarios' => $data ? $data['total_inventarios'] : null,
            'total_items' => $data ? $data['total_items'] : null,
        ];
    }

    $valores2 = array_filter(array_column($meses2, 'valor'), fn($v) => $v !== null);
    $promedio2 = count($valores2) > 0 ? round(array_sum($valores2) / count($valores2), 2) : null;

    $resultado[] = [
        'id' => 2,
        'nombre' => 'Precisión de Inventario',
        'descripcion' => 'Mide el nivel de exactitud y concordancia entre el inventario físico y el registrado en el sistema.',
        'formula' => '(1 - SUM(|Físico - SAP|) / SUM(SAP)) * 100',
        'unidad_medida' => '%',
        'meta_verde' => 90,
        'meta_amarilla_min' => 70,
        'meta_amarilla_max' => 89.99,
        'proceso' => 'Bodega',
        'orden' => 2,
        'mes_actual' => $meses2[$mes_actual - 1],
        'mes_anterior' => $mes_actual > 1 ? $meses2[$mes_actual - 2] : null,
        'promedio_ytd' => $promedio2,
        'meses' => $meses2,
        'es_dinamico' => true,
    ];

    echo json_encode([
        'status' => 'ok',
        'anio' => $anio,
        'indicadores' => $resultado,
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
