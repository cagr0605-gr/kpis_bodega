<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
$permisosid = "'1','279'";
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
                    <i class="bi bi-funnel-fill"></i> Opciones de Filtro para Referencias de BAPUS
                </h6>
            </div>
            
            <div class="card-body p-2">
                <form class="row g-3 align-items-end">
                    <div class="col-md-3 d-flex flex-column">
                        <label class="form-label mb-1 small fw-bold">Nombre de la Referencia</label>
                        <input type="text" class="icss" autocomplete="off" id="referencia_filtro" name="referencia_filtro">
                    </div>
                    <div class="col-md-3 d-flex flex-column">
                        <label class="form-label mb-1 small fw-bold">Grupo</label>
                        <select class="scss" id="grupo_filtro" name="grupo_filtro">
                            <option value="">Todos</option>
                            <?php
                            $stmtG = $PDOconnection->prepare("SELECT id, nombre FROM bapus_grupos WHERE estado = 1 ORDER BY nombre");
                            $stmtG->execute();
                            foreach ($stmtG->fetchAll(PDO::FETCH_ASSOC) as $g):
                            ?>
                                <option value="<?php echo $g['id'] ?>"><?php echo $g['nombre'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="reset" class="btn btn-outline-secondary btn-sm" style="height: 22px; font-size: 0.7rem;">Limpiar</button>
                    </div>
                    <div class="col-md-2"></div>
                    <div class="col-md-3 d-flex justify-content-end align-items-end">
                        <button id="btnCrearReferencia" class="btn btn-primary btn-sm" style="height: 22px; font-size: 0.7rem;" onclick="MostrarModalCrearGrupo(event)">Crear Referencia</button>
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
                                <th class="text-center">Referencia</th>
                                <th class="text-center" style="width:1%;">Grupo</th>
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


<!-- ================== MODAL Crear Referencias================== -->
<div class="modal fade" id="M_Crear" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" >
    <div class="modal-dialog modal-lg modal-pos-arriba">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Crear Referencia</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form class="form" id="formulario_crear_referencia" action="Controlador/Bodega/bapus/ControladorReferencias.php">        
                <div class="modal-body" id="contenidoModalDetalle">
                    <div class="row">
                        <input type="hidden" id="accion" name="accion" value="crear">
                        <div class="col-md-4">
                            <label for="referencia">Nombre:</label>
                            <input class="form-control" type="text" name="referencia" id="referencia" autocomplete="off" required>
                        </div>
                        <div class="col-md-4" id="contenedorGrupo">
                            <label for="Grupo">Grupo:</label>
                            <select class="form-control" name="grupo" id="Grupos">
                               <!-- Cargar grupos en el select -->
                            </select>
                        </div>   
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Referencia
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
<br>

<!-- ================== MODAL EDITAR Referencias================== -->
<div class="modal fade" id="M_Editar" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" >
    <div class="modal-dialog modal-lg modal-pos-arriba">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Editar Referencia</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form class="form" id="formulario_editar_referencia" action="Controlador/Bodega/bapus/ControladorReferencias.php">        
                <div class="modal-body" id="contenidoModalDetalle">
                    <div class="row">
                        <input type="hidden" id="accionEditar" name="accionEditar" value="editar">
                        <input type="hidden" name="id" id="idReferencia">  
                        <div class="col-md-4">
                            <label for="referencia">Nombre:</label>
                            <input class="form-control" type="text" name="referenciaEditar" id="referenciaEditar" autocomplete="off" required>
                        </div>
                        <div class="col-md-4" id="contenedorGrupoEditar">
                            <label for="Grupo">Grupo:</label>
                            <select class="form-control" name="grupo_editar" id="Grupos-Editar">
                               <!-- Cargar grupos en el select -->
                            </select>
                        </div>
                        
                        
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Referencia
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

    $('#referencia').on('input', function(){
            this.value = this.value.toUpperCase();
    });

    load();

    $('#formulario_crear_referencia').on('submit', function(e){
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
            url: "Controlador/Bodega/bapus/ControladorReferencia.php",
            method: 'POST',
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
                    $('#formulario_crear_referencia')[0].reset();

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


   $('#formulario_editar_referencia').on('submit', function(e){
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
            url: "Controlador/Bodega/bapus/ControladorReferencia.php",
            method: 'POST',
            data: datos,
            success: function(respuesta) {
                if (respuesta.status === 'success') {
                    
                    // Alerta de éxito
                    Swal.fire({
                        icon: 'success',
                        title: '¡Se actualizó correctamente la referencia!',
                        text: respuesta.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    
                    // Cerrar el modal usando la API de Bootstrap
                    const modal = document.getElementById('M_Editar');
                    const modalInstancia = bootstrap.Modal.getInstance(modal);
                    modalInstancia.hide();
                    
                    // Limpiamos los campos
                    $('#formulario_editar_referencia')[0].reset();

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
});



function load(){
    const referencia = $('#referencia_filtro').val();
    const grupo = $('#grupo_filtro').val();
    const parametros = {
        'referencia_filtro' : referencia,
        'grupo_filtro' : grupo,
        'accion' : 'listar',
    };

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/ControladorReferencia.php',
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
    $('#contenedorEstado').hide();
    var ModalCrearGrupo = new bootstrap.Modal(document.getElementById('M_Crear'));
    ModalCrearGrupo.show();
    obtenerGrupos();
};


let timer;
$('#referencia_filtro').on('keyup', function(){
    const valor = $(this).val();
    clearTimeout(timer);
    timer = setTimeout(function() {
        load();
    }, 200); 
});

$('#grupo_filtro').on('change', function(){
    load();
});



function PrepararEdicionReferencia(datos) {
    console.log("Datos recibidos para editar:", datos);
    // 1. Cambiamos el aspecto del modal
    $('#M_Editar .modal-title').text('Editar Referencia: ' + datos.referencia);
    $('#M_Crear .modal-header');
    
    //Seteamos el valor de la acción para que el controlador sepa que debe hacer un UPDATE
    $('#accionEditar').val('editar'); 

    //Llenamos los campos del formulario con los IDs del HTML
    // Asegúrate de tener un <input type="hidden" name="id" id="idGrupo"> en tu form
    $('#idReferencia').val(datos.id_referencia); 
    $('#referenciaEditar').val(datos.referencia);
    //Abrimos el modal
    var modalEditar = new bootstrap.Modal(document.getElementById('M_Editar'));
    modalEditar.show();
    obtenerGruposEditar('#Grupos-Editar', datos.id_grupo);
}


function EliminarReferencia(id, nombre) {
    Swal.fire({
        title: '¿Eliminar referencia?',
        text: 'Se eliminará: ' + nombre,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                method: 'POST',
                url: 'Controlador/Bodega/bapus/ControladorReferencia.php',
                data: { accion: 'eliminar', id: id },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'Eliminado', text: resp.message, timer: 1500, showConfirmButton: false });
                        load();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: resp.message });
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo eliminar la referencia.' });
                }
            });
        }
    });
}

function obtenerGrupos(){
    var parametros = {
        accion : 'obtener-grupos'
    }
    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/ControladorBapus.php',
        data: parametros,
        success: function(respuesta){
            $('#Grupos').html(respuesta);
        }

    });
}

function obtenerGruposEditar(idSelect, idParaSeleccionar=null){
    var parametros = {
        accion : 'obtener-grupos'
    }
    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/ControladorBapus.php',
        data: parametros,
        success: function(respuesta){
            $('#Grupos-Editar').html(respuesta);

            if(idParaSeleccionar){
                $(idSelect).val(idParaSeleccionar);
            }
        }

    });
}
    
    


    


    
</script>

<?php else: include 'noautorizado.php';  ?>
<?php endif; ?>