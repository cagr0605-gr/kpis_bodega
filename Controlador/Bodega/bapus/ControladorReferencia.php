<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
require_once($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Modelo/Bodega/Bapus/ModeloReferencia.php");

$respuesta = ['status' => 'error', 'message' => 'Acción no válida'];
$accion = isset($_POST['accion']) ? $_POST['accion'] : '';
if (isset($_POST['accionEditar'])){
    $accion = $_POST['accionEditar'];
}


// Capturar los datos que envié desde el formulario en la vista
$referencia = isset($_POST['referencia'])       ? strtoupper(trim($_POST['referencia'])) : '';
$id_grupo   = isset($_POST['grupo'])            ? $_POST['grupo']                       : 0;

///////////////////////////////////////////


$objReferencia = new Referencia($PDOconnection);

$permisoEditar = false;
$permisoEliminar = false;
if ($accion === 'listar') {
    $permisosid = "'1','278'";
    include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
    $permisoEditar = $permisos > 0;

    $permisosid = "'1','277'";
    include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
    $permisoEliminar = $permisos > 0;
}

switch ($accion) {

    case 'crear':
        $resultado = $objReferencia->crearReferencia($referencia, $id_grupo);
        if ($resultado['ok']) {
            $respuesta = ['status' => 'success', 'message' => 'Referencia creada correctamente'];
        } else {
            $respuesta = ['status' => 'error', 'message' => 'No se pudo crear la referencia - detalle: ' . $resultado['error']];
        }
        break;

    case 'listar':
        $filtro = isset($_POST['referencia_filtro']) ? trim($_POST['referencia_filtro']) : '';
        $filtroGrupo = isset($_POST['grupo_filtro']) ? $_POST['grupo_filtro'] : '';
        $resultado = $objReferencia->listarReferencias($filtro, $filtroGrupo); 
    
        if ($resultado['ok']) {
            $html = '';
            foreach ($resultado['data'] as $g) {
                $datosJson = htmlspecialchars(json_encode($g), ENT_QUOTES, 'UTF-8');
                
                $acciones = "<td class='text-center' style='white-space: nowrap;'>";
                if ($permisoEditar) {
                    $acciones .= "<a class='tlink8' href='javascript:void(0)' onclick='PrepararEdicionReferencia($datosJson)' title='Editar' style='text-decoration:none;'>
                                    <i style='font-size: 11pt !important;' class='fa-solid fa-pencil'></i>
                                </a>";
                }
                if ($permisoEliminar) {
                    $acciones .= "<a class='tlink8 ms-2' href='javascript:void(0)' onclick='EliminarReferencia({$g['id_referencia']}, \"{$g['referencia']}\")' title='Eliminar' style='text-decoration:none;'>
                                    <i style='font-size: 11pt !important;' class='fa-solid fa-trash text-danger'></i>
                                </a>";
                }
                $acciones .= "</td>";
                
                $html .= "<tr>
                            <td class='text-center'>{$g['id_referencia']}</td>
                            <td>{$g['referencia']}</td>
                            <td>{$g['grupo']}</td>
                            <td class='text-end'>" . number_format($g['precio'], 2) . "</td>
                            <td class='text-center'>{$g['medidas']}</td>
                            <td class='text-center'>" . number_format($g['descuento'],2) . "</td>
                            $acciones
                        </tr>";
            }
            echo $html;
            exit;
        }else {
            echo "<tr><td colspan='7' class='text-center text-danger'>" . $resultado['error'] . "</td></tr>";
            exit;
        }

        break;



    case 'editar':
        $permisosid = "'1','278'";
        include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
        if ($permisos <= 0) {
            $respuesta = ['status' => 'error', 'message' => 'No tiene permisos para editar referencias.'];
            break;
        }
        $id_referencia      = isset($_POST['id'])                     ? $_POST['id']                               : 0;
        $referenciaEditar   = isset($_POST['referenciaEditar'])       ? strtoupper(trim($_POST['referenciaEditar']))  : '';
        $id_grupo_editar    = isset($_POST['grupo_editar'])           ? $_POST['grupo_editar']                        : 0;

        $resultado = $objReferencia->editarReferencia($id_referencia,$referenciaEditar,$id_grupo_editar);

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

    case 'eliminar':
        $permisosid = "'277'";
        include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
        if ($permisos <= 0) {
            $respuesta = ['status' => 'error', 'message' => 'No tiene permisos para eliminar referencias.'];
            break;
        }
        $id_referencia = isset($_POST['id']) ? $_POST['id'] : 0;
        $resultado = $objReferencia->eliminarReferencia($id_referencia);
        if ($resultado['status'] === 'success') {
            $respuesta = ['status' => 'success', 'message' => 'Referencia eliminada correctamente.'];
        } else {
            $respuesta = ['status' => 'error', 'message' => 'Error: ' . $resultado['message']];
        }
        break;
}

header('Content-Type: application/json');
echo json_encode($respuesta);
exit;





















?>