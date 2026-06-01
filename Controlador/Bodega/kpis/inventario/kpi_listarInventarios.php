<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';

header('Content-Type: application/json');

$pdo = $PDOconnection;
$id_cronograma = (int)($_POST['id_cronograma'] ?? 0);
$id_ubicacion = (int)($_POST['id_ubicacion'] ?? 0);

$sql = "SELECT * FROM bodega_kpis_inventario_cabecera
        WHERE id_cronograma = :id_cronograma AND id_ubicacion = :id_ubicacion
        ORDER BY fecha_subida DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':id_cronograma' => $id_cronograma,
    ':id_ubicacion' => $id_ubicacion,
]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tiene_inventario = !empty($rows);

if ($rows):
    $html = '<table class="table table-bordered table-sm table-hover" id="table-inventarios" style="border: 1px solid #dee2e6;">
        <thead class="bg-primary text-white">
            <tr>
                <th class="text-center">#</th>
                <th>Fecha</th>
                <th>Usuario</th>
                <th class="text-center">Total Items</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Acción</th>
            </tr>
        </thead>
        <tbody>';
    foreach ($rows as $r):
        $html .= '<tr>
                    <td class="text-center">' . $r['id'] . '</td>
                    <td>' . date('d/m/Y H:i', strtotime($r['fecha_subida'])) . '</td>
                    <td>' . htmlspecialchars($r['usuario_subio']) . '</td>
                    <td class="text-center">' . $r['total_items_excel'] . '</td>
                    <td class="text-center">
                        <span class="badge bg-success">' . htmlspecialchars($r['estado']) . '</span>
                    </td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-info" onclick="verDetalle(' . $r['id'] . ')">
                            <i class="fa fa-eye"></i>
                        </button>
                    </td>
                </tr>';
    endforeach;
    $html .= '</tbody></table>';
else:
    $html = '<p class="text-muted text-center">No hay inventarios subidos para esta ubicación</p>';
endif;

echo json_encode(['html' => $html, 'tiene_inventario' => $tiene_inventario]);
