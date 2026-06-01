<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
// $permisosid = "'1','233'";
// include 'permisos/permisosv2.php';
?>

<style>
          /* Colores personalizados */
      .custom-alert {
        background-color: #0e4a92;
        color: #fff;
        border: none;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        position: fixed;
        bottom: 20px;
        right: 20px;
        max-width: 350px;
        z-index: 1050;
        opacity: 0;
        transform: translateY(20px);
        animation: slideIn 0.5s forwards;
      }

      .custom-alert .btn-close {
        filter: invert(1);
        opacity: 0.8;
      }

      .custom-alert strong {
        color: #ffd700;
      }

      @keyframes slideIn {
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      @keyframes slideOut {
        from {
          opacity: 1;
          transform: translateY(0);
        }
        to {
          opacity: 0;
          transform: translateY(20px);
        }
      }

      @media (max-width: 576px) {
        .custom-alert {
          right: 10px;
          left: 10px;
          max-width: none;
        }
      }


      input:required {
        box-shadow: none !important;
      }

      input:invalid {
          box-shadow: none !important;
          background-color: white !important;
      }
    
      select.form-control.custom-select{
        appearance: auto !important;
        -webkit-appearance: menulist !important;
        -moz-appearance: menulist !important;
        background-image: auto !important;
    }
      
</style>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<!-- <?php //if($permisos > '0'): ?> -->
<div class="row mt-2">
  <div class="col-md-4">
      <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/kpis/ubicaciones/kpi_ubicaciones">Inicio</a></li>
              <li class="breadcrumb-item active" aria-current="page">Ubicaciones</li>
              
          </ol>
      </nav>
  </div>
</div>

<div class="row">
      <div class="card-header bg-primary text-white">
       <span class="fa fa-tasks"></span> Gestión de Ubicaciones
      </div>
      <div class="card-body shadow-sm">
          <div class="row">
            <div class="col-md-4">
                <div class="card-header bg-primary text-white">
                    <span class="fa fa-pencil"></span> Crear Ubicación
                </div>
                <form id="FormularioCrear" action="#">
                  <div class="card-body shadow-sm">
                    <div class="col-md-12">
                        <label for="NombreUbicacion">Ubicación:</label>
                        <select class="form-control custom-select" name="NombreUbicacion" id="NombreUbicacion">
                            <option value="">Seleccione una ubicación...</option>
                            <?php 
                                $stmtUbis = $PDOconnection->query("SELECT id, nombre FROM bodega_kpis_ubicaciones WHERE status = '1' ORDER BY nombre ASC");
                                $ubicacionesLocal = $stmtUbis->fetchAll(PDO::FETCH_OBJ);
                            ?>
                            <?php foreach($ubicacionesLocal as $ubicacion): ?>
                                <option value="<?php echo htmlspecialchars($ubicacion->nombre); ?>">
                                    <?php echo strtoupper(htmlspecialchars($ubicacion->nombre)); ?>
                                </option>  
                            <?php endforeach; ?>
                            </select>
                    </div>
                    <button class="btn btn-primary mt-2" type="submit">Guardar Area</button>
                  </div>
                </form>
            </div>
            <div class="col-md-8">
              <div class="card-header bg-primary text-white">
                  <span class="fa fa-list"></span> Listado Ubicaciones
              </div>
              <div class="card-body shadow-sm">
                  <div class="row">
                      <div class="col-md-12">
                          <div id='outer-div' style="margin-top: 15px;">
                              <!-- Carga de datos ajax aqui -->
                          </div>
                      </div>
                  </div>
              </div>
            </div>
          </div>
      </div>
</div>

<!--Modal para editar ubicacion-->
<div class="modal fade" id="ModalEditarUbicacion" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Editar Ubicación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="row">

                 <div class="col-md-3">
                      <input type="hidden" name="IdUbicacionEditar" id="IdUbicacionEditar" readonly>
                      <label for="NombreUbicacionEditar">Ubicación:</label>
                      <input type="text" class="form-control" id="NombreUbicacionEditar" name="NombreUbicacionEditar">
                  </div>             

                   <div class="col-md-2">
                      <label for="StatusUbicacionEditar">Estado:</label>
                      <select name="StatusUbicacionEditar" id="StatusUbicacionEditar" class="form-control custom-select">
                          <option value="1">Activo</option>
                          <option value="0">Inactivo</option>
                      </select>
                  </div>
                </div>
            </div>

            <div class="modal-footer">
              <button 
                  type="button" 
                  class="btn btn-secondary" 
                  data-bs-dismiss="modal">
                  Cerrar
              </button>

              <button 
                  type="button" 
                  class="btn btn-primary"
                  onclick="guardarUbicacion()">
                  Guardar cambios
              </button>
            </div>

        </div>
    </div>
</div> 







<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function(){
  cargarUbicacionesTabla();
});

$('#FormularioCrear').on('submit', function(e){
    e.preventDefault();

  
    const NombreUbicacion   = $('#NombreUbicacion').val();

    parametros =  {
      'NombreUbicacion': NombreUbicacion,
    };


    $.ajax({
      url: "Controlador/Bodega/kpis/ubicaciones/kpi_crearUbicacion.php",
      method: "POST",
      data: parametros,
      dataType: 'json',
      success: function(response){
          if(response.success){
            swal.fire({
                title: 'Correcto',
                text: response.message,
                icon:'success',
            });
            $('#FormularioCrear')[0].reset();
            cargarUbicacionesTabla();
          }else{
            Swal.fire({
                  title: 'Error',
                  text: response.message,
                  icon: 'error',
              });
          }
      },
      error: function(){
        Swal.fire({
              title: 'Error',
              text: 'Ocurrió un error en la petición AJAX',
              icon: 'error',
          });
      }
    });
});


function cargarUbicacionesTabla(){

    $.ajax({

        url: "Controlador/Bodega/kpis/ubicaciones/kpi_listarUbicaciones.php",

        method: "POST",

        beforeSend: function(){

            $('#outer-div').html(`
                <div style='margin-top:10px;'>
                    <span class='spinner-border spinner-border-sm me-1' role='status'></span>
                    Cargando información...
                </div>
            `);

        },

        success:function(response){

            $('#outer-div').html(response);

            // Verificar si existe tabla
            if ($('#main-table').length){

                // Destruir si ya existe
                if ($.fn.DataTable.isDataTable('#main-table')) {

                    $('#main-table').DataTable().destroy();

                }

                // Inicializar DataTable
                $('#main-table').DataTable({

                    destroy: true,

                    pageLength: 10,

                    responsive: true,

                    language: {

                        lengthMenu: "Mostrar _MENU_ registros por página",

                        zeroRecords: "No se encontraron resultados",

                        info: "Mostrando _START_ a _END_ de _TOTAL_ registros",

                        infoEmpty: "No hay registros disponibles",

                        infoFiltered: "(filtrado de _MAX_ registros totales)",

                        search: "Buscar:",

                        paginate: {
                            first: "Primero",
                            last: "Último",
                            next: "Siguiente",
                            previous: "Anterior"
                        }

                    }

                });

            }

        },

        error: function(){

            $('#outer-div').html('Error al cargar');

        }

    });

}

function editarUbicacion(id, nombre_ubicacion, status){
  $('#IdUbicacionEditar').val(id);
  $('#NombreUbicacionEditar').val(nombre_ubicacion);
  $('#StatusUbicacionEditar').val(status);
  $('#ModalEditarUbicacion').modal('show');
}

function guardarUbicacion(){
  const idUbicacion = $('#IdUbicacionEditar').val();
  const nombre_ubicacion = $('#NombreUbicacionEditar').val();
  const status = $('#StatusUbicacionEditar').val();
  const parametros = {
      'id'              : idUbicacion,
      'nom_ubicacion'       : nombre_ubicacion,
      'status'          : status,
  };

  $.ajax({
    url:"Controlador/Bodega/kpis/ubicaciones/kpi_editarUbicacion.php",
    method: "POST",
    data: parametros,
    dataType: 'json',
    success: function(response){
        if(response.success){
            swal.fire({
                title: 'Correcto',
                text: response.message,
                icon:'success',
            });
          }else{
            Swal.fire({
                  title: 'Error',
                  text: response.message,
                  icon: 'error',
              });
          }
          cargarUbicacionesTabla();
          $('#ModalEditarUbicacion').modal('hide');
    },
    error: function(){
      Swal.fire({
              title: 'Error',
              text: 'Ocurrió un error en la petición AJAX',
              icon: 'error',
          });
    }
  });
}

function eliminarArea(id, nombre_area) {
  Swal.fire({
        title: '¿Eliminar Area?',
        text: 'Se eliminará el Area: ' + nombre_area,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6'
    }).then((result) => {

        if(result.isConfirmed){

            $.ajax({
                url:"Controlador/ControlInterno/PlanesTrabajo/Parametros/EliminarArea.php",
                method: "POST",
                data: { 'id' : id },
                dataType: 'json',

                success: function(response){

                    if(response.success){

                        Swal.fire({
                            title: 'Eliminado',
                            text: response.message,
                            icon: 'success'
                        });

                        cargarUbicacionesTabla();

                    }else{

                        Swal.fire({
                            title: 'Error',
                            text: response.message,
                            icon: 'error'
                        });
                    }
                },

                error: function(){

                    Swal.fire({
                        title: 'Error',
                        text: 'Ocurrió un error en la petición AJAX',
                        icon: 'error'
                    });
                }
            });

        }

    });
}


</script>
