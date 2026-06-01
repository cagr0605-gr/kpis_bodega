<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';

$pdo = $PDOconnection;
$anio = $_POST['anio'] ?? '';

$sql = "SELECT c.*,
               (SELECT COUNT(*) FROM bodega_kpis_cronogramas_ubicaciones cu WHERE cu.id_cronograma = c.id) AS total_ubicaciones
        FROM bodega_kpis_cronogramas c";
$params = [];
if ($anio !== '') {
    $sql .= " WHERE c.anio = :anio";
    $params[':anio'] = $anio;
}
$sql .= " ORDER BY c.anio DESC, c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($rows):
    foreach ($rows as $r):
        $estadoLabel = $r['estado'] == 'A' ? 'Activo' : ($r['estado'] == 'C' ? 'Cerrado' : $r['estado']);
        $badge = $r['estado'] == 'A' ? 'success' : 'secondary';
?>
        <tr>
            <td class="text-center"><?php echo $r['id'] ?></td>
            <td><?php echo htmlspecialchars($r['nombre']) ?></td>
            <td class="text-center"><?php echo $r['anio'] ?></td>
            <td><?php echo date('d/m/Y', strtotime($r['fecha_inicio'])) ?></td>
            <td><?php echo date('d/m/Y', strtotime($r['fecha_fin'])) ?></td>
            <td class="text-center"><span class="badge bg-<?php echo $badge ?>"><?php echo $estadoLabel ?></span></td>
            <td class="text-center"><?php echo $r['total_ubicaciones'] ?></td>
            <td><?php echo $r['fecha_cierre'] ? date('d/m/Y H:i', strtotime($r['fecha_cierre'])) : '-' ?></td>
            <td><?php echo htmlspecialchars($r['usuario_crea']) ?></td>
            <td class="text-center" style="white-space:nowrap;">
                <a class="tlink8" href="javascript:void(0)" onclick="gestionarUbicaciones(<?php echo $r['id'] ?>)" title="Gestionar Ubicaciones"><i class="fas fa-th-list"></i></a>
                <a class="tlink8 ms-2" href="javascript:void(0)" onclick="editarCronograma(<?php echo $r['id'] ?>)" title="Editar"><i style="font-size:11pt;" class="fa-solid fa-pencil"></i></a>
            </td>
        </tr>
<?php
    endforeach;
else:
?>
    <tr><td colspan="10" class="text-center text-muted">No hay cronogramas registrados</td></tr>
<?php endif; ?>
