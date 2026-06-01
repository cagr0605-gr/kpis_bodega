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



<?php
    include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");
    include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/RNDC/Funciones.php");
    date_default_timezone_set('America/Bogota');
    $hoy = date('Y-m-d');
    $permisosid = "'1','225'";
    include 'permisos/permisosv2.php';


    $sql_almacenes = $PDOconnection->prepare("
                                            SELECT 
                                                WhsCode, 
                                                WhsName 
                                            FROM 
                                                inventariobodegadetalle 
                                            GROUP BY 
                                                WhsCode, 
                                                WhsName
                                            ORDER BY 
                                                WhsName ASC");

    $sql_almacenes->execute();
    $almacenes = $sql_almacenes->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if ($permisos > '0'): ?>
<!--Recibir la variable mensaje y mostrar alerta de que se guardó correctamente en la base de datos-->
<?php if (isset($_GET['mensaje']) && trim($_GET['mensaje']) !== ''): ?>
    <div id="alerta" class="alert custom-alert alert-dismissible fade show" role="alert">
        <strong>¡Atención! </strong><?php echo htmlspecialchars($_GET['mensaje'], ENT_QUOTES, 'UTF-8'); ?>
        <button type="button" class="btn-close" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>

<div class="row mt-2">
    <div class="col-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/informeStock">Inicio</a></li>
                <li class="breadcrumb-item active" aria-current="page">Informe de Stock</li>
            </ol>
        </nav>
    </div>
</div>


<!-- overlay para que aparezca mensaje y no se pueda hacer nada mientras todo carga --->
<div id="overlay">
    <div id="loading-message"></div>
</div>

<!-- Formulario de busqueda y filtros -->
<hr>
<form id="consulta" action="Controlador/Bodega/informeStockExcel.php" method="POST" target="_blank">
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
        <!-- Filtro por cedula de cliente y/o nombre de cliente -->
        <div class="col-md-3">
            <label for="Socio">Cliente</label>
            <input type="text" class="w-100 icss" id="Socio" name="Socio" autofocus autocomplete="off" />
            <input type="hidden" class="w-100 icss" id="CardCode" name="CardCode" />
        </div>
        <!--Filtro por vendedor-->
        <div class="col-md-3">
            <label for="vendedor">Vendedor</label>
            <input type="text" class="w-100 icss" id="Vendedor" name="Vendedor" autocomplete="off" />
            <input type="hidden" class="w-100 icss" id="SlpCode" name="SlpCode" />
        </div>     
        <!-- Filtro por numero de la factura -->
        <div class="col-md-2">
            <label for="nFactura"># Factura</label>
            <input type="text" class="w-100 icss" id="nFactura" name="nFactura">
        </div>
        <!--Filtro por vendedor-->
        <div class="col-md-4">
            <label for="Producto">Articulo</label>
            <input type="text" class="w-100 icss" id="Dscription" name="Dscription" autocomplete="off" />
            
        </div>
        <div class="col-md-2">
            <label for="Codigo">CodigoArticulo</label>
            <input type="text" class="w-100 icss" id="ItemCode" name="ItemCode" readonly/>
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
        <div class="col-md-2">
            <label for="almacen">Almacén:</label>
            <select class="w-100 scss" name="almacen" id="almacen" >
                <option value="">Todos</option>
                <?php foreach ($almacenes as $almacen): ?>
                    <option value="<?= htmlspecialchars($almacen['WhsCode']) ?>">
                        <?= htmlspecialchars($almacen['WhsName']) ?> (<?= htmlspecialchars($almacen['WhsCode']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- para la paginación -->
        <div class="col-md-1">
            <label for="stock">Stock</label>
            <select class="w-100 scss" name="stock" id="stock" onchange="load(1);">
                <option value="conStock" selected>Con Stock</option>
                <option value="sinStock">Sin Stock</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-success mt-3" id="btnEnviar">Exportar Excel</button>
        </div>
    </div>
</form>
<!-- ================== MODAL ver detalle================== -->
<div class="modal fade" id="M_EditarUbicacion" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" >
    <div class="modal-dialog modal-m modal-pos-arriba">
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
<!-- ================== MODAL Anular ingreso================== -->
<div class="modal fade" id="M_Anular" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Anular Ingreso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="contenidoModalDetalle">
                
            </div>
        </div>
    </div>
</div>
<!-- ================== MODAL traza================== -->
<div class="modal fade" id="M_traza" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Anular Ingreso</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="contenidoModalDetalle">
                
            </div>
        </div>
    </div>
</div>
<div id="Mensaje">
    <!-- Aqui va Mensaje Personalizado -->
</div>

<div id="loader">
    <!-- Carga de ajax aqui -->
</div>

<div class="outer-div">
    <!-- Carga de ajax aqui -->
</div>

<script>
    //funcion para crear una instancia de awesomplete de socio
    $(document).ready(function() { //inicio del document.ready
        $("#overlay").hide();
        load(1);

        const inputSocioAut = $('#Socio');
        const awesompleteSocio = new Awesomplete(inputSocioAut[0], {
            minChars: 3,
            maxItems: 20,
            sort: false,
            list: [],
        });

        //Enviar el CardCode
        let timeoutSocio;
        inputSocioAut.on('input', function() {
            clearTimeout(timeoutSocio);
            const query = this.value.trim();
            if (query.length >= 3) {
                timeoutSocio = setTimeout(() => {
                    fetch('Controlador/Bodega/ListadoClientes.php?Dato=' + encodeURIComponent(
                            query) + '&Tipo=tpi')
                        .then(response => response.json())
                        .then(data => {
                            awesompleteSocio.list = data;
                            console.log(awesompleteSocio.list);
                        })
                        .catch(error => console.error('error al cargar datos maestros de clientes:',
                            error));
                }, 500);
            }
        });

        const inputVendedor = $('#Vendedor');
        const awesompleteVendedor = new Awesomplete(inputVendedor[0], {
            minChars: 3,
            maxItems: 20,
            sort: false,
            list: [],
        });


        //awesomplete de los vendedores
        let timeoutVendedor;
        inputVendedor.on('input', function() {
            clearTimeout(timeoutVendedor);
            const queryVendedor = this.value.trim();
            if (queryVendedor.length >= 3) {
                timeoutVendedor = setTimeout(() => {
                    fetch('Controlador/Bodega/ListadoVendedores.php?Dato=' + encodeURIComponent(queryVendedor) + '&Tipo=tpi')
                        .then(response => response.json())
                        .then(data => {
                            awesompleteVendedor.list = data;
                        })
                        .catch(error => console.error(
                            'error al cargar datos maestros de vendedores:', error));
                }, 500)
            }
        });

        $(document).on('awesomplete-selectcomplete', '#Vendedor', function(e) {
            if ($(this).val() != null && $(this).val() != '') {
                var Value = $(this).val().split('-|-');
                let SlpCode = Value[0];
                let SlpName = Value[1];
                $('#Vendedor').val(SlpName);
                $('#SlpCode').val(SlpCode);
                load(1);
            }
        })


        //Funcion para que se guarde el valor del nombre y codigo de socio de negocio en los inputs correspondientes, 
        //cuando se le dá clic en la seleccion del select "cliente"
        $(document).on('awesomplete-selectcomplete', '#Socio', function(e) {
            if ($(this).val() != null && $(this).val() != '') {
                var Value = $(this).val().split('-|-');
                let CardCode = Value[0];
                let CardName = Value[1];
                $('#Socio').val(CardName);
                $('#CardCode').val(CardCode);
                load(1);
            }
        });

        //cuando se borra el contenido del input Cliente
        $('#Socio').on('input', function() {
            if ($(this).val().trim() === '') {
                $('#CardCode').val('');
                load(1); // recargar resultados sin cliente
            }
        });

        //cuando se borra el contenido del input Cliente
        $('#Vendedor').on('input', function() {
            if ($(this).val().trim() === '') {
                $('#SlpCode').val('');
                load(1); // recargar resultados sin Vendedor
            }
        });

        //Capturar el numero de la factura para aplicar filtro
        $("#nFactura").on('keyup', function() {
            clearTimeout($.data(this, 'timer'));
            $.data(this, 'timer', setTimeout(() => load(1), 650));
        });


        //Capturar el numero del codigo del articulo
        $("#CodigoArticulo").on('keyup', function() {
            clearTimeout($.data(this, 'timer'));
            $.data(this, 'timer', setTimeout(() => load(1), 650));
        });


        $('#fechaInicio, #fechaFinal').on('change', function() {
            const inicio = $('#fechaInicio').val();
            const final = $('#fechaFinal').val();
            load(1);
        });


        //consultar por Articulo
        const inputArticulo = $('#Dscription');
        const awesompleteArticulo = new Awesomplete(inputArticulo[0], {
            minChars: 3,
            maxItems: 20,
            sort: false,
            list: [],
        });

        //awesomplete de los artículos
        let timeoutArticulo;
        inputArticulo.on('input', function() {
            clearTimeout(timeoutArticulo);
            const queryArticulo = this.value.trim();
            if (queryArticulo.length >= 3) {
                timeoutArticulo = setTimeout(() => {
                    fetch('Controlador/Bodega/ListadoArticulos.php?Dato=' + encodeURIComponent(queryArticulo) + '&Tipo=tpi')
                        .then(response => response.json())
                        .then(data => {
                            awesompleteArticulo.list = data;
                        })
                        .catch(error => console.error(
                            'error al cargar datos maestros de Articulos:', error));
                }, 500)
            }
        });

        $(document).on('awesomplete-selectcomplete', '#Dscription', function(e) {
            if ($(this).val() != null && $(this).val() != '') {
                var Value = $(this).val().split('-|-');
                let ItemCode = Value[0];
                let Dscription = Value[1];
                $('#Dscription').val(Dscription);
                $('#ItemCode').val(ItemCode);
                $('#CodigoArticulo').val(ItemCode);
                load(1);
            }
        });

        //cuando se borra el contenido del input Articulo
        $('#Dscription').on('input', function() {
            if ($(this).val().trim() === '') {
                $('#ItemCode').val('');
                load(1); // recargar resultados sin Vendedor
            }
        });


        //obtener el valor del select cuando ocurre event onChange
        $('#almacen').on('change', function(){
            load(1);
        });

        $('#btnEnviar').click(function () {
            $('#consulta').submit();
        });

        $('#consulta').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            return false;
        }

    });
    }); //fin del document.ready


    // Al abrir el modal M_Ver
    $('#M_EditarUbicacion').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget);
        var docentry = button.data('docentry');
        var ubicacion = button.data('ubicacion');
        var modal = $(this);
        modal.find('.modal-title').text('Editar Ubicación ');
        modal.find('.modal-body').load('Vista/Bodega/modalEditarUbicacion.php?docentry='+ docentry + '&ubicacion=' + encodeURIComponent(ubicacion));
    });


    // Al abrir el modal M_Anular
    $('#M_Anular').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget);
        var code = button.data('code');
        var docNum = button.data('num');
        var Tipo = button.data('tipo');
        var modal = $(this);
        modal.find('.modal-title').text('Anular ingreso de la Factura ' + docNum);
        modal.find('.modal-body').load('Vista/Bodega/modalAnulacion.php?code='+ code + '&Tipo=' + Tipo);
    });

    // Al abrir el modal M_traza
    $('#M_traza').on('show.bs.modal', function(e) {
        var button = $(e.relatedTarget);
        var code = button.data('code');
        var docNum = button.data('num');
        var Tipo = button.data('tipo');
        var modal = $(this);
        modal.find('.modal-title').text('Trazabilidad de entrada');
        modal.find('.modal-body').load('Vista/Bodega/modalTraza.php?code='+ code);
    });



    function load(page) {
        var per_page    = $("#page").val();
        var fechaInicio = $("#fechaInicio").val();
        var fechaFin    = $('#fechaFinal').val();
        var nFactura    = $('#nFactura').val();
        var cliente     = $('#Socio').val();
        var CardCode    = $('#CardCode').val();
        var SlpCode     = $('#SlpCode').val();
        var SlpName     = $('#Vendedor').val();
        var Dscription  = $('#Dscription').val();
        var ItemCode    = $('#ItemCode').val();
        var WhsCode     = $('#almacen').val();
        var stock       = $('#stock').val();

        parametros = {
            "fechaInicio": fechaInicio,
            "fechaFin": fechaFin,
            "nFactura": nFactura,
            'per_page': per_page,
            "page": page,
            "cliente": cliente,
            "CardCode": CardCode,
            "SlpName": SlpName,
            "SlpCode": SlpCode,
            "Dscription": Dscription,
            "ItemCode": ItemCode,
            "WhsCode": WhsCode,
            "stock": stock   
        };

        $.ajax({
            method: 'POST',
            url: 'Controlador/Bodega/informeStock.php',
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

<?php else : include 'noautorizado.php'; ?>
<?php endif ?>