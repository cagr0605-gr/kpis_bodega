<?php

$permisosid = "'1','280'";
include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');

?>
<?php if ($permisos > 0): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<div class="row">
    <div class="col-md-8 col-lg-12"> 
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-header bg-primary text-white py-1 px-4">
                <h6 class="card-title mb-0">
                    <i class="bi bi-funnel-fill"></i> Opciones de Filtro para Grupos de BAPUS
                </h6>
            </div>
            
            <div class="card-body p-2">
                <form class="row g-3 align-items-end">
                    <div class="col-md-3 d-flex flex-column">
                        <label class="form-label mb-1 small fw-bold">Nombre del Grupo</label>
                        <input type="text" class="icss" autocomplete="off" id="grupo" name="grupo">
                    </div>
                    <div class="col-md-3 d-flex flex-column">
                        <label class="form-label mb-1 small fw-bold">Estado</label>
                        <select class="scss" name="estado" id="estado">
                            <option value="" selected>Todos</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex">
                        <button id="btnCrearGrupo" class="btn btn-primary btn-sm mx-2" style="height: 22px; font-size: 0.7rem;" onclick="MostrarModalCrearGrupo(event)">Crear Grupo</button>
                        <button type="reset" class="btn btn-outline-secondary btn-sm" style="height: 22px; font-size: 0.7rem;">Limpiar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8 col-lg-12"> 
        <div class="card shadow-sm border-0 mt-4 w-50">
            <div class="card-header bg-primary text-white py-1 px-4">
                <h6 class="card-title mb-0">
                    <i class="bi bi-list"></i> LiStado de Grupos
                </h6>
            </div>
            
            <div class="card-body p-2 w-100">
                <div id="loader"><!-- esta es como la bandera que aparece cuando está cargando el contenido --></div>
                <div class="table-responsive table-scroll" id="table-scroll">
                    <table class="table table-hover table-condensed table-bordered main-table" id="main-table"
                        style="white-space: nowrap; overflow-x: auto;">
                        <thead class="thead-primary">
                            <tr>
                                <th class="text-center" style="width:1%;">id</th>
                                <th class="text-center">Nombre</th>
                                <th class="text-center" style="width:1%;">Precio</th>
                                <th class="text-center" style="width:1%;">Medidas</th>
                                <th class="text-center" style="width:1%;">Descuento</th>
                                <th class="text-center" style="width:1%;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="out" class="buscar">
                            
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- ================== MODAL Crear Grupo================== -->
<div class="modal fade" id="M_Crear" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" >
    <div class="modal-dialog modal-lg modal-pos-arriba">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Crear Grupo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form class="form" id="formulario_crear_grupo" action="Controlador/Bodega/bapus/ControladorBapus.php">        
                <div class="modal-body" id="contenidoModalDetalle">
                    <div class="row">
                        <input type="hidden" id="accion" name="accion" value="crear">
                        <input type="hidden" name="id" id="idGrupo">  
                        <div class="col-md-4">
                            <label for="NombreGrupo">Nombre:</label>
                            <input class="form-control" type="text" name="NombreGrupo" id="NombreGrupo" autocomplete="off" required>
                        </div>
                        <div class="col-md-4">
                            <label for="PrecioGrupo">Precio:</label>
                            <input class="form-control" type="number" name="PrecioGrupo" id="PrecioGrupo" autocomplete="off" min=0 required>
                        </div>
                        <div class="col-md-4">
                            <label for="DescuentoGrupo">Descuento:</label>
                            <input class="form-control" type="number" name="DescuentoGrupo" id="DescuentoGrupo" autocomplete="off" min=0 required>
                        </div>
                        <div class="col-md-4">
                            <label for="DescuentoGrupo">Medidas:</label>
                            <input class="form-control" type="text" name="MedidasGrupo" id="MedidasGrupo" autocomplete="off" required>
                        </div>
                        <div class="col-md-4" id="contenedorEstado" style="display: none;">
                            <label for="EstadoGrupo">Estado:</label>
                            <select class="form-control" name="EstadoGrupo" id="EstadoGrupo">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                        
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Grupo
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
<br>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function(){
    load();

    $('#formulario_crear_grupo').on('submit', function(e){
        e.preventDefault();
        const datos = $(this).serialize();

        // Mostramos un mensaje de "Cargando..."
        Swal.fire({
            title: 'Procesando...',
            text: 'Espera un momento, por favor',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: "Controlador/Bodega/bapus/ControladorBapus.php",
            type: 'POST',
            data: datos,
            success: function(respuesta) {
                if (respuesta.status === 'success') {
                    
                    // Alerta de éxito
                    Swal.fire({
                        icon: 'success',
                        title: '¡Se actualizó correctamente el Grupo!',
                        text: respuesta.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    
                    // Cerrar el modal usando la API de Bootstrap
                    const modal = document.getElementById('M_Crear');
                    const modalInstancia = bootstrap.Modal.getInstance(modal);
                    modalInstancia.hide();
                    
                    // Limpiamos los campos
                    $('#formulario_crear_grupo')[0].reset();

                    // Recargamos la tabla
                    load();
                    
                } else {
                    // Alerta de error
                    Swal.fire({
                        icon: 'error',
                        title: 'Hubo un problema',
                        text: respuesta.message
                    });
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error de servidor',
                    text: 'No se pudo completar la operación.'
                });
            }
        });
    });


    $('#estado').on('change', function(){
        load();
    });

    $('#M_Crear').on('hidden.bs.modal', function() {
        $('#formulario_crear_grupo')[0].reset();
        $('#accion').val('crear');
        $('#contenedorEstado').hide();
        $('#M_Crear .modal-title').text('Crear Grupo');
    });
});



function load(){
    const estado = $('#estado').val();
    const grupo = $('#grupo').val();
    const parametros = {
        'estado' : estado,
        'grupo'  : grupo,
        'accion' : 'listar',
    };

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/ControladorBapus.php',
        data: parametros,
        beforeSend: function(objeto) {
            $('#loader').html(
                "<div style='margin-top: 10px;'><img width='28' height='28' id='carga' src='img/loading1.gif'/> Cargando informacion...</div>"
            );
        },
        success: function(data){
            $("#out").html(data).fadeIn('slow');
            $("#loader").html("");
        }

    })
}


//esta funcion muestra el modal para crear un grupo
function MostrarModalCrearGrupo(event){
    event.preventDefault();
    $('#formulario_crear_grupo')[0].reset();
    $('#accion').val('crear');
    $('#contenedorEstado').hide();
    $('#M_Crear .modal-title').text('Crear Grupo');
    var ModalCrearGrupo = new bootstrap.Modal(document.getElementById('M_Crear'));
    ModalCrearGrupo.show();
};

let timer;
$('#grupo').on('keyup', function(){
    const valor = $(this).val();
    clearTimeout(timer); //bueno esto es para que se limpie el timer anterior
    timer = setTimeout(function() {
        load();
        console.log("Cargando datos para: " + valor);
    }, 200); 
});



function PrepararEdicion(datos) {
    console.log("Datos recibidos para editar:", datos);
    // 1. Cambiamos el aspecto del modal
    $('#M_Crear .modal-title').text('Editar Grupo: ' + datos.nombre);
    $('#M_Crear .modal-header');
    
    //Seteamos el valor de la acción para que el controlador sepa que debe hacer un UPDATE
    $('#accion').val('editar'); 

    $('#contenedorEstado').show();

    //Llenamos los campos del formulario con los IDs del HTML
    // Asegúrate de tener un <input type="hidden" name="id" id="idGrupo"> en tu form
    $('#idGrupo').val(datos.id); 
    $('#NombreGrupo').val(datos.nombre);
    $('#PrecioGrupo').val(datos.precio);
    $('#DescuentoGrupo').val(datos.descuento);
    $('#MedidasGrupo').val(datos.medidas);
    $('#EstadoGrupo').val(datos.estado);

    //Abrimos el modal
    var modalEditar = new bootstrap.Modal(document.getElementById('M_Crear'));
    modalEditar.show();
}
   
</script>
<?php else: include 'noautorizado.php';  ?>
<?php endif; ?>