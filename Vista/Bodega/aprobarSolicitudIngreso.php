<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/reloj.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
<?php 

if (empty($_GET['code'])) {
    echo 'Error no existe la variable';
    exit;
}

$code = $_GET['code'] ?? null;
 
?>

<div class="row mt-2">
        <div class="col-md-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/GestionSolicitudes">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Ingresar a Bodega</li>
                </ol>
            </nav>
        </div>


        <input type="hidden" name="code" id="code" value="<?php echo $code ?>">
                        

        <br />
        <div id="loader" style="margin-top: 15px;">
            <!-- Carga de datos ajax aqui -->
        </div>
        <div class='outer_div' style="margin-top: -25px;">
            <!-- Carga de datos ajax aqui -->
        </div>
</div>

<script>
    $(document).ready(function(){
        load(1);
    });
    
    function load(page) {
            //obtener  'code'
            let code = $("#code").val();
            //si no es vacío se quita el mensaje
            $('#Mensaje').html('');
            //preparación del objeto para enviar la variable numFactura al controlador
            var parametros = {
                'code': code
            };
            $("#loader").fadeIn('slow');
            $.ajax({
                method: 'post',
                url: 'Controlador/Bodega/aprobarSolicitudIngreso.php',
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
            });
        }
           
</script>