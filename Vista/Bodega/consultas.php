<link href="css/estilos/validaciones.css" rel="stylesheet" />
<link href="css/estilos/spanestados.css" rel="stylesheet" />
<link href="css/estilos/tabscostos.css" rel="stylesheet" />
<link href="css/RNDC/EstilosRNDC.css" rel="stylesheet" />
<link href="css/estilos/btnoption.css" rel="stylesheet" />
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
<div class="card mt-3">
    <div class="card-body">
        <div style="display:flex; align-items:center; gap:8px;">
                
                <i class="fa-solid fa-pen-to-square"></i>
                <h4 style="margin:0;">Consultar Stock Total</h4>
        </div>
    </div>
</div>

<div class="row mt-3">
    
    <!-- <div class="col-md-4">
        <label for="Producto">Articulo</label>
        <input type="text" class="w-100 icss" id="Dscription" name="Dscription" autocomplete="off" />  
    </div> -->

    <div class="col-md-2">
        <label for="Codigo">Codigo del Articulo</label>
        <input type="text" class="w-100 icss" id="ItemCode" name="ItemCode"/>
    </div>

    <!-- para la paginación -->
    <div class="col-md-1">
        <label for="page">Registros</label>
        <select class="w-100 scss" name="page" id="page" onchange="load(1);">
            <option value="20" selected>20</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="150">150</option>
            <option value="200">200</option>
            <option value="250">250</option>
        </select>
    </div>
</div>

<div id="loader">
    <!-- Carga de ajax aqui -->
</div>


<div class="outer-div">
    <!-- Cargar Aqui el contenido -->
</div>

<script>
    $(document).ready(function(){
        load(1);
    });

    $("#ItemCode").on("keyup", function(){
        load(1);
    });

    function load(page){
        var per_page    = $("#page").val();
        var itemCode    = $("#ItemCode").val();

        const parametros = {
            'per_page': per_page,
            'ItemCode': itemCode,
            "page": page
        }

        $.ajax({
            url: 'Controlador/Bodega/consultas.php',
            method: 'POST',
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
</script>