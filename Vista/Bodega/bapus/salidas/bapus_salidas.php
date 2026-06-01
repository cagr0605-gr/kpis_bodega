<div class="row mt-2 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="index2.php?view=Vista/Bodega/bapus/salidas/bapus_salidas">Inicio</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Gestión de Salidas - Bapus</li>
            </ol>
        </nav>
    </div>
    <div class="col-md-4 text-end">
        <?php
        $permisosid = "'1','285'";
        include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
        if ($permisos > 0):
        ?>
        <a href="index2.php?view=Vista/Bodega/bapus/salidas/preparar_salida" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle"></i> Nueva Salida
        </a>
        <?php endif; ?>
    </div>
</div>
<hr> 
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
            <select class="scss w-100" name="referencia" id="referencia">
                <option value="">Todas...</option>
                <?php
                $refs = $PDOconnection->prepare("
                    SELECT T1.id_referencia, T1.referencia, T2.nombre
                    FROM bapus_referencias T1
                    INNER JOIN bapus_grupos T2 ON T1.id_grupo = T2.id
                    ORDER BY T1.referencia
                ");
                $refs->execute();
                foreach ($refs->fetchAll(PDO::FETCH_ASSOC) as $r):
                ?>
                    <option value="<?php echo $r['id_referencia'] ?>"><?php echo $r['referencia'] ?> (<?php echo $r['nombre'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>

        <!--Filtro por grupo-->
        <div class="col-md-2">
            <label for="grupo">Grupo Bapu:</label>
            <select class="scss w-100" name="grupo" id="Grupos">
                <option value="">Todos...</option>
                <?php
                $grupos = $PDOconnection->prepare("SELECT id, nombre FROM bapus_grupos WHERE estado = 1 ORDER BY nombre");
                $grupos->execute();
                foreach ($grupos->fetchAll(PDO::FETCH_ASSOC) as $g):
                ?>
                    <option value="<?php echo $g['id'] ?>"><?php echo $g['nombre'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!--Filtro por Estado-->
        <div class="col-md-1">
            <label for="estado">Estado</label>
            <select name="estado" id="estado" class="w-100 scss">
                <option value="T">Todos</option>
                <option value="P">Pendiente Contabilidad</option>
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

<!-- ================== MODAL anular salida ================== -->
<div class="modal fade" id="M_Anular" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa-solid fa-ban"></i> Anular Salida #<span id="anularLabel"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="anularId" value="">
                <div id="anularDetalleContainer" class="mb-3">
                    <div class="text-center py-3">
                        <img width="28" height="28" src="img/loading1.gif"/> Cargando detalle...
                    </div>
                </div>
                <hr>
                <div class="mb-3">
                    <label for="anularMotivo" class="form-label"><strong>Motivo de la anulación:</strong> <span class="text-danger">*</span></label>
                    <textarea id="anularMotivo" class="form-control" rows="3" placeholder="Describa el motivo de la anulación" required></textarea>
                    <div class="invalid-feedback">Debe ingresar un motivo de anulación.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnConfirmarAnular"><i class="fa-solid fa-check"></i> Sí, anular</button>
            </div>
        </div>
    </div>
</div>



<script>
$(document).ready(function(){
    load(1);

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
        }, 500);
    });

    $('#referencia').on('change', function(){
        load(1);
    });

    $('#Grupos').on('change', function(){
        load(1);
    });

    $('#estado').on('change', function(){
        $('#valorEstado').val($(this).val());
        load(1);
    });
});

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
        "referencia": referencia,
        "grupo": grupo,
        'per_page': per_page,
        "page": page,
        "valorEstado": valorEstado
    };

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/salidas/bapus_salidas.php',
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

$('#M_Ver').on('show.bs.modal', function(e) {
    var button = $(e.relatedTarget);
    var idsalida = button.data('idsalida');
    var modal = $(this);
    modal.find('.modal-title').text('Detalle Salida #' + idsalida);
    modal.find('.modal-body').load('Vista/Bodega/bapus/salidas/modal_detalle_salida.php?id='+ idsalida);
});

$(document).on('click', '.btnAnular', function(e) {
    e.preventDefault();
    var id = $(this).data('idsalida');
    $('#anularId').val(id);
    $('#anularLabel').text(id);
    $('#anularMotivo').val('');
    $('#anularDetalleContainer').html(
        "<div class='text-center py-3'><img width='28' height='28' src='img/loading1.gif'/> Cargando detalle...</div>"
    );
    $('#anularDetalleContainer').load('Vista/Bodega/bapus/salidas/resumen_salida_anular.php?id=' + id);
    $('#M_Anular').modal('show');
});

$('#btnConfirmarAnular').on('click', function() {
    var id = $('#anularId').val();
    var motivo = $('#anularMotivo').val().trim();

    if (!motivo) {
        $('#anularMotivo').addClass('is-invalid').focus();
        return;
    }
    $('#anularMotivo').removeClass('is-invalid');
    $('#M_Anular').modal('hide');

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/salidas/anular_salida.php',
        data: { id: id, comentario_anulacion: motivo },
        dataType: 'json',
        beforeSend: function() {
            $('#loader').html(
                "<div style='margin-top: 10px;'><img width='28' height='28' id='carga' src='img/loading1.gif'/> Anulando salida...</div>"
            );
        },
        success: function(resp) {
            if (resp.status === 'ok') {
                alert(resp.mensaje);
                load(1);
            } else {
                alert('Error: ' + resp.mensaje);
            }
        },
        error: function() {
            alert('Error de comunicación al anular la salida.');
        },
        complete: function() {
            $('#loader').html('');
        }
    });
});


</script>