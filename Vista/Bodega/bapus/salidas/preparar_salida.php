<div class="row mt-2 align-items-center">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="index2.php?view=Vista/Bodega/bapus/salidas/bapus_salidas">Inicio</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="index2.php?view=Vista/Bodega/bapus/salidas/bapus_salidas">Gestion salidas</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Preparar Salida</li>
            </ol>
        </nav>
    </div>
</div>
<hr> 

<div id="loader">
    <!-- Carga de ajax aqui -->
</div>

<div class="outer-div">
    <!-- Carga de ajax aqui -->
</div>

<script>
$(document).ready(function(){
    load(1);
});

function load(page) {
    
    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/salidas/listar_entradas.php',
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


</script>