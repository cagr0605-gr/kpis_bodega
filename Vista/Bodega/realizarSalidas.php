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

      .modal-pos-arriba {
            margin-top: 10px !important;
        }
    </style>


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
                    <li class="breadcrumb-item active" aria-current="page">Realizar Salida</li>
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
                url: 'Controlador/Bodega/realizarSalidas.php',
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
}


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
</script>