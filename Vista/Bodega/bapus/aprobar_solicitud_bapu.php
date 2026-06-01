<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/reloj.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
<?php 

if (empty($_GET['id'])) {
    echo 'Error no existe la variable';
    exit;
}

$id = $_GET['id'] ?? null;
 
?>

<div class="row mt-2">
        <div class="col-md-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/bapus/bapus_solicitudes">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Ingresar a Bodega</li>
                </ol>
            </nav>
        </div>


        <input type="hidden" name="code" id="id" value="<?php echo $id ?>">
                        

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
            let id = $("#id").val();
            //si no es vacío se quita el mensaje
            $('#Mensaje').html('');
            var parametros = {
                'id': id
            };
            $("#loader").fadeIn('slow');
            $.ajax({
                method: 'post',
                url: 'Controlador/Bodega/bapus/aprobar_solicitud_bapu.php',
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