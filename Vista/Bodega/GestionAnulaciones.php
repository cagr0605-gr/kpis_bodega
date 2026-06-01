<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/reloj.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
<?php 
$permisosid = "'1','233'";
include 'permisos/permisosv2.php';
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
</style>
<?php if($permisos > '0'): ?>

<?php if (isset($_GET['mensaje']) && trim($_GET['mensaje']) !== ''): ?>
    <div id="alerta" class="alert custom-alert alert-dismissible fade show" role="alert">
        <strong>¡Atención! </strong><?php echo htmlspecialchars($_GET['mensaje'], ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>

<div class="row mt-2">
        <div class="col-md-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/ListadoInventarioBodega">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/ListadoInventarioBodega">Propiedad de terceros</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Gestion Anulaciones</li>
                    
                </ol>
            </nav>
        </div>
        <br />
        <div class="row">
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
        <div id="loader" style="margin-top: 15px;">
            <!-- Carga de datos ajax aqui -->
        </div>
        <div class='outer-div' style="margin-top: 15px;">
            <!-- Carga de datos ajax aqui -->
        </div>
</div>


<!-- ================== MODAL aprobar anulacion================== -->
<div class="modal fade" id="M_aprobarAnulacion" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Aprobar Anulación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAprobarAnulacion" method="post" action="Controlador/Bodega/aprobarAnulacion.php">
                <div class="modal-body" id="contenidoModalDetalle">
                    <input type="hidden" id="code" name="code">
                    <div class="text-center">
                        <span>¿Está seguro que desea aprobar la anulación?</span>
                    </div>
                    <div class="text-center mt-2">
                        <button type="submit" class="btn btn-primary">Aprobar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================== MODAL rechazar anulacion================== -->
<div class="modal fade" id="M_rechazarAnulacion" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Rechazar Anulación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formRechazarAnulacion" method="post" action="Controlador/Bodega/rechazarAnulacion.php">
                <div class="modal-body" id="contenidoModalDetalle1">
                    <input type="hidden" id="code1" name="code1">
                    <div class="text-center">
                        <span>¿Está seguro que desea rechazar la anulación?</span>
                    </div>
                    <div class="text-center mt-2">
                        <button type="submit" class="btn btn-primary">Rechazar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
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
<br>

<script>
    $(document).ready(function() {
        $("#overlay").hide();
        load(1);
    });

    function load(page) {
        var per_page = $("#page").val();
            $.ajax({
                method: 'POST',
                url: 'Controlador/Bodega/GestionAnulaciones.php',
                data: {'page':page, 'per_page': per_page},
                beforeSend: function(objeto) {
                    $('#loader').html(
                        "<div style='margin-top: 10px;'><img width='28' height='28' id='carga' src='img/loading1.gif'/> Cargando informacion...</div>"
                    )
                },
            success: function(data) {
                $(".outer-div").html(data).fadeIn('slow');
                $("#loader").html("");
            }
        });
        } 
        
    // Al abrir el modal anulacion
    $('#M_aprobarAnulacion').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget);
        var code = button.data('code');
        $('#code').val(code);   
    });


    $('#formAprobarAnulacion').on('submit', function(e){
        e.preventDefault();
        $.ajax({
            url: "Controlador/Bodega/aprobarAnulacion.php",
            type: "POST",
            data: $(this).serialize(), // Envía todos los campos (incluye el code)
            success: function (respuesta) {
                const [status, mensajeAnulacion] = respuesta.split('-||-');
                if (status === '0') {
                    window.location.href = 'index2.php?view=Vista/Bodega/GestionAnulaciones&mensaje=' + encodeURIComponent(mensajeAnulacion);
                } else {
                   alert(mensajeAnulacion);
                }   
            },
            error: function () {
                alert("Ocurrió un error al procesar la solicitud.");
            }
        });
    });

    // Al abrir el modal rechazarAnulacion
    $('#M_rechazarAnulacion').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget);
        var code = button.data('code1');
        $('#code1').val(code);   
    });

    $('#M_Ver').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget); 
        var code = button.data('code2');
        var modal = $(this);
        modal.find('.modal-title').text('Detalle del ingreso');
        modal.find('.modal-body').load('Vista/Bodega/modalDetalleFactura.php?code='+ code);
    });

    $('#formRechazarAnulacion').on('submit', function(e){
        e.preventDefault();
        $.ajax({
            url: "Controlador/Bodega/rechazarAnulacion.php",
            type: "POST",
            data: $(this).serialize(), // Envía todos los campos (incluye el code)
            success: function (respuesta) {
                const [status, mensajeAnulacion] = respuesta.split('-||-');
                if (status === '0') {
                    window.location.href = 'index2.php?view=Vista/Bodega/GestionAnulaciones&mensaje=' + encodeURIComponent(mensajeAnulacion);
                } else {
                   alert(mensajeAnulacion);
                }   
            },
            error: function () {
                alert("Ocurrió un error al procesar la solicitud.");
            }
        });
    });


    //mensaje de alerta
    // Animación de salida al cerrar 
    const alertEl = document.getElementById('alerta');

    if (alertEl) { // ✅ solo si existe la alerta
        const closeBtn = alertEl.querySelector('.btn-close');

        // Animación al cerrar manualmente
        closeBtn.addEventListener('click', () => {
            alertEl.style.animation = 'slideOut 0.4s forwards';
             setTimeout(() => alertEl.remove(), 1000);
    });

    // Ocultar automáticamente después de 6 segundos
    setTimeout(() => {
        alertEl.style.animation = 'slideOut 0.4s forwards';
        setTimeout(() => alertEl.remove(), 1000);
    }, 6000);


    // --- Eliminar solo el parámetro "mensaje" de la URL ---
    document.addEventListener("DOMContentLoaded", () => {
    const url = new URL(window.location.href);

    if (url.searchParams.has('mensaje')) {
        // Quita solo el parámetro "mensaje"
        url.searchParams.delete('mensaje');

        // Actualiza la URL sin recargar la página
        window.history.replaceState({}, document.title, url.toString());
    }
    });
}

</script>
<?php else : include 'noautorizado.php'; ?>
<?php endif ?>