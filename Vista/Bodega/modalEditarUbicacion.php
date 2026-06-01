<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$docentry = $_GET['docentry'] ?? NULL;
$ubicacion = $_GET['ubicacion'] ?? NULL;

?>

<div class="card mt-3">
    <div class="card-body">
        <div style="display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-pen-to-square"></i>
            <h4 style="margin:0;">Editar Ubicación</h4>
        </div>
    </div>
    
    <!-- Descripción -->
    <div class="ms-3 mb-3 w-100">
    <form action="Controlador/Bodega/editarUbicacion.php">
        <div class="row align-items-center">

            <div class="col-md-8">
                <input type="hidden" name="docentry" value="<?php echo $docentry ?>">
                <input type="text" 
                       class="form-control" 
                       name="Ubicacion" 
                       id="Ubicacion" 
                       value="<?php echo $ubicacion ?>">
            </div>

            <div class="col-md-3">
                <button class="btn btn-primary w-100">
                    Editar
                </button>
            </div>

        </div>
    </form>
</div>
</div>

<script>
    $('form').on('submit', function(e){
            e.preventDefault();
            var originalAction = 'Controlador/Bodega/editarUbicacion.php';
            const $form = $(this);
            const datos = $form.serialize();
            
            $.ajax({
                url: originalAction,
                method: 'POST',
                data: datos,
                success: function(response){
                    const [status, mensaje] = response.split('-||-');
                    if (status === '0') {
                        window.location.href = 'index2.php?view=Vista/Bodega/informeStock&mensaje=' + encodeURIComponent(mensaje);
                        console.log(mensaje)
                    }else if(status==='1'){
                        window.location.href = 'index2.php?view=Vista/Bodega/informeStock&mensaje=' + encodeURIComponent(mensaje);
                    }
                }
            });
        });
</script>