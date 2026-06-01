<?php

$tipo = htmlspecialchars($_GET['Tipo'] ?? '', ENT_QUOTES, 'UTF-8');

// 2. Validamos si quedó algo después de la limpieza
if (empty($tipo)) {
    echo "Hay un error con el tipo de registro!!!";
    return;
}
?>

<div class="card mt-2">
    <div class="card-body p-3">
        <div class="row">
            <div class="col-md-12">
                <label>Consultar Por Número de Factura: </label>
                <input type="hidden" name="Tipo" id="Tipo" value="<?php echo $tipo; ?>">
                <input type="text" name="numFactura" id="numFactura" class="icss" style="width:300px;" autocomplete="off">
                <button type="button" id="btnConsultar" style="margin-top: 0px;" class="bcss btn-primary" onclick="load()">Consultar</button>
                <label style="font-size:10px;" id="Mensaje"></label>                           
            </div>
        </div>
    </div>
</div>

<div id="loader" class="mt-2">
    <!-- Carga de datos ajax aqui -->
</div>
<div class='outer_div' class="mt-2">
    <!-- Carga de datos ajax aqui -->
</div>

<script>
     function load(page) {
            //obtener el valor del input llamado 'docnum'
            let numFactura = $("#numFactura").val().trim();
            let Tipo = $("#Tipo").val();

            //validamos que el input no sea vacío
            if (numFactura == '') {
                //si es vacío muestra un mensaje
                $('#Mensaje').html('<span style="color:red;">Debe ingresar un numero de factura!!!</span>')
                return;
            }  else  {
                //si no es vacío se quita el mensaje
                $('#Mensaje').html('')
                //preparación del objeto para enviar la variable numFactura al controlador
                var parametros = {
                    'numFactura': numFactura,
                    'Tipo': Tipo
                };
                $("#loader").fadeIn('slow');
                $.ajax({
                    method: 'post',
                    url: 'Controlador/Bodega/bapus/formulario_registro_bapu.php',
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