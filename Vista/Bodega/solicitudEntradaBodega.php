<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/reloj.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
<?php 
$permisosid = "'1','226'";
include 'permisos/permisosv2.php';
?>
<?php if($permisos > '0'): ?>
<div class="row mt-2">
        <div class="col-md-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/solicitudEntradaBodega">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/solicitudEntradaBodega">Solicitud de Entrada</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Nueva Solicitud de Entrada</li>
                </ol>
            </nav>
        </div>

        <div class="col-12">
            <div class=" card card-signin">
                <div class="card-body">
                    <div class="row mt-2">
                        <div class="col-md-1">
                            <label for="page"><b>No. Factura:</b></label>
                        </div>
                        <div class="col-md-2">
                            <input type="text" style="text-transform: uppercase" ; class="w-100 scss" name="docnum" id="docnum">
                        </div> 
                        <div class="col-md-2">
                            <button type="button" id="btnConsultar" style="margin-top: 0px;" class="bcss btn-primary" onclick="load()">Consultar</button>
                        </div>                       
                    </div>
                    <div class="col-mt-2" style="margin-top: 10px;" id="Mensaje"></div>
                </div>
            </div>
        </div>

        <br />
        <div id="loader" style="margin-top: 15px;">
            <!-- Carga de datos ajax aqui -->
        </div>
        <div class='outer_div' style="margin-top: -25px;">
            <!-- Carga de datos ajax aqui -->
        </div>
</div>

<script>
    function load(page) {
            const tipo="solicitud";
            //obtener el valor del input llamado 'docnum'
            let numFactura = $("#docnum").val();
            //validamos que el input no sea vacío
            if (numFactura == '') {
                //si es vacío muestra un mensaje
                $('#Mensaje').html('<span style="color:red;">Debe ingresar un numero de factura</span>')
                return;
            }  else  {
                //si no es vacío se quita el mensaje
                $('#Mensaje').html('')
                //preparación del objeto para enviar la variable numFactura al controlador
                var parametros = {
                    'numFactura': numFactura,
                    'tipo': tipo
                };
                $("#loader").fadeIn('slow');
                $.ajax({
                    method: 'post',
                    url: 'Controlador/Bodega/IngresarProductoBodega.php',
                    data: parametros,
                    beforeSend: function(objeto) {
                        $(".outer_div").html("");
                        $("#loader").html("<div style='text-align: center !important'><img width='50' height='50' id='carga' src='img/loading1.gif'/></div>");
                    },
                    success: function(data) {
                        $(".outer_div").html(data).fadeIn('slow');
                        $("#loader").html("");
                        $("#idExcel").attr('disabled', false);
                    }
                })
            }
        }     
</script>
<?php else : include 'noautorizado.php'; ?>
<?php endif ?>