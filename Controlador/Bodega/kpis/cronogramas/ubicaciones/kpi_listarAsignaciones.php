<?php
require_once __DIR__ . '/../../../../../Config/db_pruebas.php';

$pdo = $PDOconnection;
$id_cronograma = $_POST['id_cronograma'] ?? 0;

$sql = "SELECT
            a.*,
            u.nombre AS nombre_ubicacion
        FROM bodega_kpis_cronogramas_ubicaciones a
        INNER JOIN bodega_kpis_ubicaciones u ON a.id_ubicacion = u.id
        WHERE a.id_cronograma = :id_cronograma
        ORDER BY a.fecha_inicio ASC, a.id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id_cronograma' => $id_cronograma]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$html = '';
if ($rows):
    foreach ($rows as $r):
        $badge = $r['estado'] == 'I' ? 'primary' : ($r['estado'] == 'A' ? 'success' : 'secondary');
        $label = $r['estado'] == 'I' ? 'Inventariado' : ($r['estado'] == 'A' ? 'Activo' : 'Inactivo');
        $html .= '<tr data-id="' . $r['id'] . '" data-id-ubicacion="' . $r['id_ubicacion'] . '">';
        $html .= '<td class="text-center">' . htmlspecialchars($r['nombre_ubicacion']) . '</td>';
        $html .= '<td><div class="input-date-wrapper"><span class="calendar-icon"><i class="fa fa-calendar"></i></span><input type="text" class="form-control form-control-sm fecha-inicio" value="' . $r['fecha_inicio'] . '" readonly></div></td>';
        $html .= '<td><div class="input-date-wrapper"><span class="calendar-icon"><i class="fa fa-calendar"></i></span><input type="text" class="form-control form-control-sm fecha-fin" value="' . $r['fecha_fin'] . '" readonly></div></td>';
        $html .= '<td class="text-center"><span class="badge bg-' . $badge . ' estatus-badge">' . $label . '</span></td>';
        $html .= '<td class="text-center">
                    <a href="index2.php?view=Vista/Bodega/kpis/inventario/kpi_inventario&amp;id_cronograma=' . $id_cronograma . '&amp;id_ubicacion=' . $r['id_ubicacion'] . '" class="btn btn-info btn-sm" title="Ver inventario"><i class="fa fa-box"></i></a>
                  </td>';
                $esInv = $r['estado'] == 'I';
        $html .= '<td class="text-center">
                    <button class="btn btn-danger btn-sm" onclick="eliminarAsignacion(' . $r['id'] . ')' . ($esInv ? ' return false;' : '') . '" ' . ($esInv ? 'disabled title="No se puede eliminar, ya tiene inventario"' : '') . '><i class="fa fa-trash"></i></button>
                  </td>';
        $html .= '</tr>';
    endforeach;
else:
    $html = '<tr><td colspan="6" class="text-center text-muted">No hay ubicaciones asignadas</td></tr>';
endif;

$sqlUbicaciones = "SELECT id, nombre FROM bodega_kpis_ubicaciones WHERE status = '1' ORDER BY nombre ASC";
$stmtUbicaciones = $pdo->query($sqlUbicaciones);
$ubicaciones = $stmtUbicaciones->fetchAll(PDO::FETCH_ASSOC);

$optUbicaciones = '<option value="">Seleccione...</option>';
foreach ($ubicaciones as $u) {
    $optUbicaciones .= '<option value="' . $u['id'] . '">' . htmlspecialchars($u['nombre']) . '</option>';
}

$cronograma = $pdo->prepare("SELECT fecha_inicio, fecha_fin FROM bodega_kpis_cronogramas WHERE id = :id");
$cronograma->execute([':id' => $id_cronograma]);
$cronoData = $cronograma->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'status' => 'ok',
    'html' => $html,
    'ubicaciones' => $optUbicaciones,
    'crono_fecha_inicio' => $cronoData['fecha_inicio'] ?? null,
    'crono_fecha_fin' => $cronoData['fecha_fin'] ?? null
]);
