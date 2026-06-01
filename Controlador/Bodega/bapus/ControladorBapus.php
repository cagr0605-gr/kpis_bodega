<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
require_once($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Modelo/Bodega/Bapus/ModeloBapus.php");

// Definir la respuesta por defecto al principio
$respuesta = ['status' => 'error', 'message' => 'Acción no válida'];

$accion = isset($_POST['accion']) ? $_POST['accion'] : (isset($_GET['accion']) ? $_GET['accion'] : '');


$grupo    = isset($_POST['grupo'])    ? trim($_POST['grupo'])    : (isset($_GET['grupo'])    ? trim($_GET['grupo'])    : '');
$estado    = isset($_POST['estado'])    ? trim($_POST['estado'])    : (isset($_GET['estado'])    ? trim($_GET['estado'])    : '');



// Capturar los datos que envié desde el formulario en la vista
$nombre    = isset($_POST['NombreGrupo'])    ? trim($_POST['NombreGrupo'])    : '';
$precio    = isset($_POST['PrecioGrupo'])    ? $_POST['PrecioGrupo']          : 0;
$descuento = isset($_POST['DescuentoGrupo']) ? $_POST['DescuentoGrupo']       : 0;
$medidas   = isset($_POST['MedidasGrupo'])   ? trim($_POST['MedidasGrupo'])   : '';

//instanciar la clase que se importó con el modelo que se llama ModeloBapus, esta se importó al inicio del codigo después de los parametros de conexion a la bd
$objBapu = new Bapu($PDOconnection);

switch ($accion) {

    case 'crear':
        $resultado = $objBapu->crearGrupo($nombre, $precio, $descuento, $medidas);
        if ($resultado['ok']) {
            $respuesta = ['status' => 'success', 'message' => 'Grupo creado correctamente'];
        } else {
            $respuesta = ['status' => 'error', 'message' => 'No se pudo crear el grupo - detalle: ' . $resultado['error']];
        }
        break;

    case 'listar':
       $resultado = $objBapu->listarGrupos($grupo, $estado); 
    
        if ($resultado['ok']) {
            $html = '';
            foreach ($resultado['data'] as $g) {
                // Convertimos el array del grupo a JSON para que JS lo entienda fácil
                $datosJson = htmlspecialchars(json_encode($g), ENT_QUOTES, 'UTF-8');
                
                $html .= "<tr>
                            <td class='text-center'>{$g['id']}</td>
                            <td>{$g['nombre']}</td>
                            <td class='text-end'>" . number_format($g['precio'], 2) . "</td>
                            <td class='text-center'>{$g['medidas']}</td>
                            <td class='text-center'>" . number_format($g['descuento'],2) . "</td>
                            <td class='text-center'>
                                <a class='tlink8' href='javascript:void(0)' onclick='PrepararEdicion($datosJson)'>
                                    <i style='font-size: 11pt !important;' class='fa-solid fa-pencil'></i>
                                </a>
                            </td>
                        </tr>";
            }
            echo $html;
            exit;
        }else {
            echo "<tr><td colspan='6' class='text-center text-danger'>" . $resultado['error'] . "</td></tr>";
            exit;
        }

    case 'editar':
        $id         = isset($_POST['id'])                       ? trim($_POST['id'])                : '';
        $estado     = isset($_POST['EstadoGrupo'])              ? trim($_POST['EstadoGrupo'])       : '';
        $resultado  = $objBapu->editarGrupo($id, $nombre, $precio, $medidas, $descuento, $estado);

        if ($resultado['status'] === 'success') {
            if ($resultado['cambios'] > 0) {
                $respuesta = ['status' => 'success', 'message' => '¡Grupo actualizado con éxito!'];
            } else {
                $respuesta = ['status' => 'info', 'message' => 'No se realizaron cambios (los datos son iguales).'];
            }
        } else {
            $respuesta = ['status' => 'error', 'message' => 'Error: ' . $resultado['msg']];
        }
        break;

    case 'obtener-grupos':
        $resultado = $objBapu->obtenerGruposActivos();
    
        if ($resultado['ok']) {
            $options = "<option value=''>Seleccione un grupo...</option>";
            foreach ($resultado['data'] as $g) {
                $options .= "<option value='{$g['id']}'>{$g['nombre']}</option>";
            }
            echo $options;
             exit;
        } else {
            echo "<option value=''>Error al cargar grupos</option>";
             exit;
        }

    case 'obtener-referencias':
        $resultado = $objBapu->obtenerReferencias();

        if ($resultado['ok']) {
            $html = '';
            $currentGrupo = '';
            foreach ($resultado['data'] as $r) {
                if ($r['grupo'] !== $currentGrupo) {
                    if ($currentGrupo !== '') {
                        $html .= '</optgroup>';
                    }
                    $currentGrupo = $r['grupo'];
                    $html .= "<optgroup label=\"" . htmlspecialchars($currentGrupo) . "\">";
                }
                $html .= "<option value=\"{$r['id_referencia']}\">" . htmlspecialchars($r['referencia']) . "</option>";
            }
            if ($currentGrupo !== '') {
                $html .= '</optgroup>';
            }
            echo $html;
            exit;
        } else {
            echo '<option value="">Error al cargar referencias</option>';
            exit;
        }
             
}


header('Content-Type: application/json');
echo json_encode($respuesta);
exit;
