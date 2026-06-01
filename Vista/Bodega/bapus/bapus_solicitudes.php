
<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
$permisosid = "'1','281'";
include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
?>
<?php if ($permisos > 0): ?>
<div class="row mt-2 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="index2.php?view=Vista/Bodega/bapus/bapus_solicitudes">Inicio</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Gestión de Solicitudes - Bapus</li>
            </ol>
        </nav>
    </div>
    <div class="col-md-4 text-end">
        <?php
        $permisosid = "'1','286'";
        include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
        if ($permisos > 0):
        ?>
        <a href="index2.php?view=Vista/Bodega/bapus/formulario_registro_bapu&Tipo=tso" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle"></i> Nueva Solicitud
        </a>
        <?php endif; ?>
    </div>
</div>
<hr> <!-- Una línea divisoria para separar el encabezado del contenido -->
<!-- overlay para que aparezca mensaje y no se pueda hacer nada mientras todo carga --->
<div id="overlay">
    <div id="loading-message"></div>
</div>

<form>
    <div class="row">
        <!-- Filtros por fecha -->
        <div class="col-md-2">
            <label for="fechaInicio">Fecha Inicial</label>
            <input type="date" class="w-100 icss" id="fechaInicio" name="fechaInicio">
        </div>
        <div class="col-md-2">
            <label for="fechaFinal">Fecha Final</label>
            <input type="date" class="w-100 icss" id="fechaFinal" name="fechaFinal">
        </div>
        

        <!-- Filtro por numero de la factura -->
        <div class="col-md-2">
            <label for="nFactura"># Factura</label>
            <input type="text" class="w-100 icss" id="nFactura" name="nFactura">
        </div>
        <!--Filtro por Referencia-->
        <div class="col-md-2">
            <label for="referencia">Referencia Bapu:</label>
             <?php
                                        $query = "
                                                    SELECT 
                                                        T1.id_referencia,
                                                        T1.referencia,
                                                        T2.id AS id_grupo,
                                                        T2.nombre,
                                                        T2.descuento,
                                                        T2.medidas,
                                                        T2.precio
                                                    FROM 
                                                        bapus_referencias AS T1
                                                    INNER JOIN
                                                        bapus_grupos AS T2 
                                                            ON T1.id_grupo = T2.id";
                                        $stmnt = $PDOconnection->prepare($query);
                                        $stmnt->execute();
                                        $listado = $stmnt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <select type="text" class="scss w-100 referenciaBapu" name="referenciaBapu[]" id="referencia">
                    <option value="">Seleccione una Referencia...</option>
                        <?php foreach($listado as $referencia):?>
                            <option value="<?php echo $referencia['id_referencia']?>"
                                data-referencia="<?php echo $referencia['referencia']?>" 
                                data-nombre="<?php echo $referencia['nombre']; ?>" 
                                data-descuento="<?php echo $referencia['descuento']; ?>"
                                data-idgrupo="<?php echo $referencia['id_grupo']; ?>"
                            >
                                    <?php echo $referencia['referencia']?>
                            </option>
                        <?php endforeach ?>
                </select>
            
        </div>

        <!--Filtro por grupo-->
        <div class="col-md-2">
            <label for="grupo">Grupo Bapu:</label>
            <select class="scss w-100" name="grupo" id="Grupos">
                <!-- Cargar grupos en el select -->
            </select>
        </div>
        <!--Filtro por Estado-->
        <div class="col-md-1">
            <label for="estado">Estado</label>
            <select name="estado" id="estado" class="w-100 scss">
                <option value="T">Todos</option>
                <option value="O">Abierto</option>
                <option value="C">Cerrado</option>
                <option value="A">Anulado</option>
            </select>
            <input type="hidden" name="valorEstado" id="valorEstado">
        </div>
        <!-- para la paginación -->
        <div class="col-md-1">
            <label for="page">Registros</label>
            <select class="w-100 scss" name="page" id="page" onchange="load(1);">
                <option value="50" selected>50</option>
                <option value="100">100</option>
                <option value="150">150</option>
                <option value="200">200</option>
                <option value="250">250</option>
            </select>
        </div>
    </div>
</form>

<div id="loader">
    <!-- Carga de ajax aqui -->
</div>

<div class="outer-div">
    <!-- Carga de ajax aqui -->
</div>
<!-- ================== MODAL ver detalle================== -->
<div class="modal fade" id="M_Ver" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" >
    <div class="modal-dialog modal-xl modal-pos-arriba">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Detalle de Factura</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="contenidoModalDetalle">
                
            </div>
        </div>
    </div>
</div>
<!-- Modal rechazar solicitud -->
<div class="modal fade" id="M_rechazar" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-pos-arriba">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Rechazar Solicitud de Ingreso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="contenidoModalDetalle">
                
            </div>
        </div>
    </div>
</div>
<!-- ================== MODAL Anular ingreso================== -->
<div class="modal fade" id="M_Anular" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-pos-arriba">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Anular Ingreso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="contenidoModalDetalle">
                
            </div>
        </div>
    </div>
</div>
<script>
$(document).ready(function(){
    
    load(1);
    let id_grupo = null;
    $('#Grupos').on('change', function(){
        id_grupo = $(this).val();
    });
    obtenerGrupos('#Grupos',id_grupo);
    

    //interactividad en los inputs de los filtros
    $('#fechaInicio').on('change', function(){
        load(1);
    });

    $('#fechaFinal').on('change', function(){
        load(1);
    });

    let timer;
    $('#nFactura').on('keyup', function(){
        clearTimeout(timer);
         timer = setTimeout(function(){
            load(1);
        }, 500); // 500ms
    });

    $('#referencia').on('change', function(){
        load(1);
    });

    $('#Grupos').on('change',function(){
        load(1);
    });

    $('#estado').on('change', function(){
        $('#valorEstado').val($(this).val());
        load(1);
    });

});

function obtenerGrupos(idSelect, idParaSeleccionar=null){
var parametros = {
    accion : 'obtener-grupos'
}
$.ajax({
    method: 'POST',
    url: 'Controlador/Bodega/bapus/ControladorBapus.php',
    data: parametros,
    success: function(respuesta){
        $('#Grupos').html(respuesta);

        if(idParaSeleccionar){
            $(idSelect).val(idParaSeleccionar);
        }
    }

});
}

function load(page) {
    var per_page = $("#page").val();
    var fechaInicio = $("#fechaInicio").val();
    var fechaFin = $('#fechaFinal').val();
    var nFactura = $('#nFactura').val();
    var referencia = $('#referencia').val();
    var grupo = $('#Grupos').val();
    var valorEstado = $('#valorEstado').val();


    parametros = {
        "fechaInicio": fechaInicio,
        "fechaFin": fechaFin,
        "nFactura": nFactura,
        'per_page': per_page,
        "page": page,
        "referencia": referencia,
        "grupo": grupo,
        "valorEstado": valorEstado
    };

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/listadoSolicitudes.php',
        data: parametros,
        beforeSend: function(objeto) {
            $('#loader').html(
                "<div style='margin-top: 10px;'><img width='28' height='28' id='carga' src='img/loading1.gif'/> Cargando informacion...</div>"
            )
        },
        success: function(data) {
            $(".outer-div").html(data).fadeIn('slow');
            $("#loader").html("");
        }
    })
}


// Al abrir el modal M_rechazar
$('#M_rechazar').on('show.bs.modal', function(e) {
    var button = $(e.relatedTarget);
    var id = button.data('id');
    var modal = $(this);
    modal.find('.modal-title').text('Rechazar Solicitud Ingreso');
    modal.find('.modal-body').load('Vista/Bodega/bapus/modales/ModalRechazarSolicitud.php?id='+ id);
});

// Al abrir el modal M_Ver
$('#M_Ver').on('show.bs.modal', function(e) {
    var button = $(e.relatedTarget);
    var id = button.data('id');
    var modal = $(this);
    modal.find('.modal-title').text('Detalle Solicitud de Ingreso');
    modal.find('.modal-body').load('Vista/Bodega/bapus/modales/ModalVerDetalleSolicitudIngreso.php?id='+ id);
});

// Al abrir el modal M_Anular
$('#M_Anular').on('show.bs.modal', function(e) {
    var button = $(e.relatedTarget);
    var id = button.data('id');
    var modal = $(this);
    modal.find('.modal-title').text('Anular ingreso');
    modal.find('.modal-body').load('Vista/Bodega/bapus/modales/ModalAnularSolicitudIngreso.php?id='+ id); 
});
</script>

<?php else: include 'noautorizado.php'; ?>

<?php endif; ?>