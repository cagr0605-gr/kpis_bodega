<style>
    
    input:required,
    textarea:required {
        background-color: white;
        border-radius:5px;
        border:
    }
    
    .input-tabla {
        width: 100%;
        text-align: right;
        border: none;
        background-color: transparent;
        font-size: 14px;
        padding: 2px 6px;
        box-sizing: border-box;
        color: #212529;
    }

    .input-tabla:focus {
        outline: none;
        background-color: #f3f6ff;
        /* Un leve color al enfocar */
        border-radius: 4px;
    }

    td.text-end {
        vertical-align: middle;
    }

    table tr td {
        padding: 0 2px 0 2px !important;
        font-size: 8.5pt !important;
    }

    table tr th {
        padding: 0.3rem !important;
        font-size: 9pt !important;
    }

    .table-hover tbody tr:hover td,
    .table-hover tbody tr:hover th {
        background-color: #FFF757;
    }

    .modal-nombre-bodega-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.4);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 1050;
    }

    .modal-nombre-bodega {
        background: #ffffff;
        border-radius: 12px;
        padding: 20px 24px;
        max-width: 320px;
        width: 90%;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        text-align: center;
    }

    .modal-nombre-bodega h6 {
        font-weight: 700;
        color: #0d6efd;
        margin-bottom: 12px;
    }

    .modal-nombre-bodega p {
        margin: 0;
        color: #374151;
        font-size: 14px;
    }

</style>

<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");


$code = $_POST['code'] ?? null;

// Consulta solicitud de ingreso
$sql = "SELECT
            T1.Fecha,
            T1.DocDate,
            T1.SlpCode,
            T1.SlpName,
            T1.CardCode,
            T1.CardName,
            T1.Email AS E_Mail,
            T1.DocEntry,
            T1.DocNum,
            T1.U_SECUENCIA,
            T1.Comments,
            T1.Observaciones,
            T1.Cellular AS Phone1,
            T1.username,
            T2.ItemCode,
            T2.Dscription,
            T2.Quantity,
            T2.cant_salida,
            T2.ubicacion,
            T2.LineNum,
            T2.Price,
            T2.WhsCode,
            T2.StockPrice,
            T2.OcrCode,
            T2.OcrName,
            T2.TaxCode,
            T2.Rate,
            T2.VatSum,
            T2.PriceAfVat,
            T2.DiscPrcnt,
            T2.PriceBefDi
        FROM
            inventariobodega AS T1
        INNER JOIN
            inventariobodegadetalle AS T2
                ON T1.Code = T2.Code
        WHERE
            T1.Code = :code";

$pdo = $PDOconnection;
$stmt = $pdo->prepare($sql);
$stmt->execute([":code" => $code]);
$d1 = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sqlNombreUsuario = "SELECT
                        nom_com
                    FROM 
                        usuarios
                    WHERE
                        username=:username"
;

$stmt4= $pdo->prepare($sqlNombreUsuario);
$stmt4->execute([":username" => $d1[0]['username']]);
$resultadousername = $stmt4->fetch(PDO::FETCH_ASSOC);
if (empty($d1)) {
?>
    <div class="d-flex justify-content-center align-items-center mt-5">
        <div class="card shadow-lg border-0" style="max-width: 480px; width: 100%;">
            <div class="card-body text-center p-4">
                <div class="mb-3">
                    <i class="fas fa-box-open" style="font-size: 48px; color: #0d6efd;"></i>
                </div>
                <h5 class="card-title mb-2" style="color: #0d6efd;">Sin información disponible</h5>
                <p class="card-text text-muted mb-0">
                    No encontramos registros para la factura <strong><?php echo htmlspecialchars($numFactura); ?></strong>.
                    Verifica el número ingresado o intenta nuevamente más tarde.
                </p>
            </div>
        </div>
    </div>
<?php
    return;
}
?>

<!--Encabezado de la factura ---->
<form action="Controlador/Bodega/guardarEnBodega.php" method="post">
    <div class="card mt-3 p-1">
        <div class="card-body p-2">
            <div>
                <h4 class="mb-0">
                    <i class="fa-solid fa-file-invoice"></i> Información General
                </h4>
            </div>
            <small class="text-muted"><strong>Ingresado por: </strong><?php echo $resultadousername['nom_com'] ?></small>
            <hr>
            <div class="row">
                <div class="col-md-1">
                    <b>Fecha actual:</b>
                </div>
                <div class="col-md-11">
                    <?php
                    date_default_timezone_set('America/Bogota');
                    echo date('Y/m/d h:i a');
                    ?>
                </div>
            </div>
            <div class="row">
                <div class="col-md-1"><b>N° Factura:</b></div>
                <div class="col-md-3"><?php echo $d1[0]['U_SECUENCIA']; ?></div>
                <div class="col-md-1"><b>Fecha:</b></div>
                <div class="col-md-3"><?php echo date('d-m-Y', strtotime($d1[0]['DocDate'])); ?></div>
                <div class="col-md-1"><b>Email:</b></div>
                <div class="col-md-3"><?php echo strtoupper($d1[0]['E_Mail']); ?></div>
                <div class="col-md-1"><b>Celular:</b></div>
                <div class="col-md-3"><?php echo $d1[0]['Phone1']; ?></div>
                <div class="col-md-1"><b>Cliente:</b></div>
                <div class="col-md-3"><?php echo $d1[0]['CardCode'] . " - " . $d1[0]['CardName']; ?></div>
                <div class="col-md-1"><b>Vendedor:</b></div>
                <div class="col-md-3"><?php echo $d1[0]['SlpName']; ?></div>
                <div class="col-md-12">
                    <b>Comentarios:</b> <?php echo strtoupper($d1[0]['Comments']); ?>
                </div>
                <div class="col-md-12"><strong>Comentario Ingreso:</strong>
                    <?php echo strtoupper($d1[0]['Observaciones']); ?>
                </div>
                <input type="hidden" name="DocEntry" value="<?php echo $d1[0]['DocEntry']; ?>">
                <input type="hidden" name="DocNum" value="<?php echo $d1[0]['DocNum']; ?>">
                <input type="hidden" name="U_SECUENCIA" value="<?php echo $d1[0]['U_SECUENCIA']; ?>">
                <input type="hidden" name="DocDate" value="<?php echo $d1[0]['DocDate']; ?>">
                <input type="hidden" name="E_Mail" value="<?php echo $d1[0]['E_Mail']; ?>">
                <input type="hidden" name="Phone1" value="<?php echo $d1[0]['Phone1']; ?>">
                <input type="hidden" name="CardName" value="<?php echo $d1[0]['CardName']; ?>">
                <input type="hidden" name="CardCode" value="<?php echo $d1[0]['CardCode']; ?>">
                <input type="hidden" name="SlpName" value="<?php echo $d1[0]['SlpName']; ?>">
                <input type="hidden" name="SlpCode" value="<?php echo $d1[0]['SlpCode']; ?>">
                <input type="hidden" name="Comments" value="<?php echo $d1[0]['Comments']; ?>">
                <input type="hidden" name="Observaciones" value="<?php echo $d1[0]['Observaciones']; ?>">
                <input type="hidden" name="Tipo" id="Tipo" value="tpi">
                <input type="hidden" name="Code" id="Code" value="<?php echo $code ?>">
            </div>
        </div>
    </div>
    <!--  Contador de los item seleccionados con el checkbox ---->
    <div class="row mt-1">
        <div class="col-md-11">Seleccionados: <span id="seleccion">0</span></div>
    </div>
    <!-- Apartado para mostrar mensajes ---->
    <div class="row mt-1">
        <div class="col-md-5" id="MensajeObs"></div>
    </div>
    <div class="table-responsive table-scroll" id="table-scroll">
        <table class='table table-hover table-condensed table-bordered main-table' id="main-table">
            <thead class='thead-primary'>
                <tr>
                    <th class="text-center align-middle" style="width: 1%;">
                        <div class="custom-control custom-checkbox"
                            style="text-align: center; margin-top: 2px; margin-bottom: -2px !important;">
                            <input type="checkbox" id="selectall" class="custom-control-input selectall ids1">
                            <label class="custom-control-label" for="selectall"></label>
                        </div>
                    </th>
                    <th class="text-center" style="width: 6%">Código Item</th>
                    <th class="text-center" style="width: 30%">Descripción</th>
                    <th class="text-center" style="width: 4%">C.Ingresada</th>
                    <th class="text-center" style="width: 4%">Entregadas</th>
                    <th class="text-center" style="width: 4%">Entregar</th>
                    <th class="text-center" style="width: 6%">Ubicacion</th>
                    <th class="text-center" style="width: 7%">C.Venta</th>
                    <th class="text-center" style="width: 9%">Precio</th>
                    <th class="text-center" style="width: 8%">Sub Total</th>
                    <th class="text-center" style="width: 4%">% IVA</th>
                    <th class="text-center" style="width: 7%">IVA</th>
                    <th class="text-center" style="width: 11%">Total</th>
                </tr>
            </thead>
            <tbody class="buscar">
                <?php foreach ($d1 as $fila): ?>
                    <?php 
                        $sql2="
                            SELECT
                                H.DocNum,
                                D.ItemCode,
                                D.Dscription,
                                sum(D.Quantity) AS total
                            FROM 
                                inventariobodega AS H
                            INNER JOIN
                                inventariobodegadetalle AS D
                                ON 
                                H.Code = D.Code
                            WHERE
                                DocNum=:DocNum
                                AND ItemCode=:ItemCode
                        ";

                        $pdo = $PDOconnection;
                        $stmt = $pdo->prepare($sql2);
                        $stmt->execute([
                            ':DocNum' => $fila['DocNum'],
                            ':ItemCode' => $fila['ItemCode']
                        ]);

                        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    ?>
                    
                    <tr class="NumFilas" id="Articulo<?php echo $fila['DocEntry'] ?>">
                        <td style="width: 2%">
                            <div style="text-align: center; margin-top: 2px; margin-bottom: -2px !important;"
                                class="custom-control custom-checkbox">
                                <input type="checkbox" name="check[]" class="custom-control-input ids1" id='<?php echo $fila['DocEntry'] . '_' . $fila['LineNum'] ?>' value='<?php echo $fila['DocEntry'] . '_' . $fila['LineNum'] ?>' disabled>
                                <label class="custom-control-label" for='<?php echo $fila['DocEntry'] . '_' . $fila['LineNum'] ?>'></label>
                                <input type="hidden" class="procesarCheck" id="procesarCheck<?php echo $fila['DocEntry'] . '_' . $fila['LineNum'] ?>" name="procesarCheck[]" value="NO">
                            </div>
                        </td>
                        <td>
                            <input type="text" class="w-100 icss" name="ItemCode[]" value="<?php echo $fila['ItemCode'] ?>" readonly>
                            <input type="hidden" class="w-100 icss" name="LineNum[]" value="<?php echo $fila['LineNum'] ?>">
                            <input type="hidden" class="w-100 icss" name="TaxCode[]" value="<?php echo $fila['TaxCode'] ?>">
                            <input type="hidden" class="w-100 icss" name="OcrName[]" value="<?php echo $fila['OcrName'] ?>">
                            <input type="hidden" class="w-100 icss" name="OcrCode[]" value="<?php echo $fila['OcrCode'] ?>" readonly>
                            <input type="hidden" class="w-100 icss" name="DiscPrcnt[]" value="<?php echo $fila['DiscPrcnt'] ?>">
                            <input type="hidden" class="w-100 icss" name="PriceBefDi[]" value="<?php echo $fila['PriceBefDi'] ?>">
                            <input type="hidden" class="w-100 icss" name="WhsCode[]" value="<?php echo $fila['WhsCode'] ?>" readonly>
                        </td>
                        <td><input type="text" class="w-100 icss" name="Dscription[]" value="<?php echo $fila['Dscription'] ?>" readonly></td>
                        <td><input type="text" class="w-100 icss text-end" name="cantidadEnBodega[]" value="<?php echo number_format($fila['Quantity'], 2, ',', '.') ?>" onclick="this.select();" readonly></td>
                        <td><input type="text" class="w-100 icss text-end " name="cantidadSalida[]" value="<?php echo number_format($fila['cant_salida'], 2, ',', '.') ?>" onclick="this.select();" readonly></td>
                        <?php 
                            $disponible = $fila['Quantity'] - $fila['cant_salida'];
                            if($disponible==0) {
                                $solo_lectura = "readonly";
                            }else{
                                $solo_lectura = "";
                            }
                        ?>
                        <td><input type="text" class="w-100 icss text-end cantidadEnBodega cantidadDisponible" name="cantidadDisponibleParaDespachar[]" value="<?php echo number_format(($fila['Quantity'] - $fila['cant_salida']), 2, ',', '.')?>" onclick="this.select();" <?php echo $solo_lectura ?>></td>
                        <td><input type="text" class="w-100 icss text-end" name="ubicacion[]" value="<?php echo $fila['ubicacion']; ?>" readonly></td>
                        <td><input type="text" class="w-100 icss text-end" name="StockPrice[]" value="<?php echo number_format($fila['StockPrice'], '3', ',', '.') ?>" readonly></td>
                        <td><input type="text" class="w-100 icss text-end" name="Price[]" value="<?php echo number_format($fila['Price'], '3', ',', '.') ?>" readonly></td>
                        <td><input type="text" class="w-100 icss text-end" name="SubTotal[]" value="<?php echo number_format($fila['Price'] * $disponible, '3', ',', '.') ?>" readonly></td>
                        <td><input type="text" class="w-100 icss text-end" name="Rate[]" value="<?php echo number_format($fila['Rate'], '0', ',', '.') ?>" readonly></td>
                        <td><input type="text" class="w-100 icss text-end" name="VatSum[]" value="<?php echo number_format($fila['VatSum'], '3', ',', '.') ?>" readonly></td>
                        <?php 
                            $priceAfVatFlotante =floatval(str_replace(',','.',$fila['PriceAfVat']));
                            $quantityFlotante =floatval(str_replace(',','.',$fila['Quantity']));
                            $total=$priceAfVatFlotante*$quantityFlotante;
                        ?>
                        <td><input type="text" class="w-100 icss text-end" name="PriceAfVAT[]" value="<?php echo number_format($total, '3', ',', '.') ?>" readonly></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div id="modalInfoOverlay" class="modal-nombre-bodega-overlay" onclick="ocultarModalDetalle(event)">
        <div class="modal-nombre-bodega">
            <h6 id="modalInfoTitulo">Detalle</h6>
            <p id="modalInfoTexto"></p>
            <button type="button" class="btn btn-sm btn-primary mt-3" onclick="cerrarModalDetalle()">Aceptar</button>
        </div>
    </div>
    <!-- Campo de Observaciones -->
    <div class="row">
        <div class="col-md-4">
                <div class="card-body">
                    <h6><strong>Comentarios de Salida</strong></h6>
                    <textarea id="comentarioSalida" name="comentarioSalida" class="form-control" rows="3" placeholder="Ingrese los comentarios" maxlength="200" required minlength="1" maxlength="200"></textarea>
                </div>
        </div>

        <div class="col-md-3">
                <div class="card-body">
                    <h6><strong>Nombre de quien Recibe: </strong></h6>
                    <input type="text" name="NombreRecibe" id="NombreRecibe" class="w-100 icss">
                    <h6 class="mt-1"><strong>Placa: </strong></h6>
                    <input type="text" name="placa" id="placa" class="w-30 icss">
                </div>
        </div>

        <div class="col-md-3">
                <div class="card-body">
                    <h6><strong>No. Documento: </strong></h6>
                    <input type="text" name="DocumentoRecibe" id="DocumentoRecibe" class="w-100 icss">
                </div>
        </div>  
    </div>
    <!--Boton que aparece cuando selecciono items del chexkbox ---->
    <div class="row mt-1">
        <div class="col-md-2 mb-1">
            <div id="divimp" style="display: none;">
                <button id="Btn_MA" style="width: 100% !important;" type="submit" class="btn-primary btn-block rounded-0">Registrar Salida</button>
            </div>
        </div>
    </div>
</form>
<script>

    $(document).ready(function () {

        $(".cantidadDisponible").on("blur", function () {

            let input = $(this);
            let fila = input.closest("tr");

            // Valor que el usuario escribe
            let valorIngresado = parseFloat(
                input.val().replace(/\./g, '').replace(',', '.')
            ) || 0;

            // Valor de cantidad en bodega
            let cantidadEnBodega = parseFloat(
                fila.find("input[name='cantidadEnBodega[]']").val().replace(/\./g, '').replace(',', '.')
            ) || 0;

            // Valor de cantidad salida
            let cantidadSalida = parseFloat(
                fila.find("input[name='cantidadSalida[]']").val().replace(/\./g, '').replace(',', '.')
            ) || 0;

            // Disponible real = bodega - salida
            let disponibleReal = cantidadEnBodega - cantidadSalida;

            // Si lo que escribe es mayor al disponible → restaurar
            if (valorIngresado > disponibleReal) {
                
                input.val(
                    disponibleReal.toLocaleString("es-VE", {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    })
                );
                mostrarMensaje("No se puede superar el maximo disponible!!!")
            }

        });

        //inhabilitar el checkbox (por defecto cuando se inicia el valor disponible es 0)

        // Recorre todas las filas al cargar la página
        $(".cantidadDisponible").each(function () {

            
            const fila = $(this).closest("tr");
            const disponible = parseNumber($(this).val());

            if(disponible == 0){ 
                actualizarCheckboxSegunCantidad(fila, disponible);
                console.log("Entrando...")
            }

            recalcularTotalesFila(fila, disponible);

        });

        

    });


    function mostrarModalDetalle(titulo, valor) {
        const overlay = document.getElementById('modalInfoOverlay');
        const texto = document.getElementById('modalInfoTexto');
        const tituloElemento = document.getElementById('modalInfoTitulo');

        if (tituloElemento) {
            tituloElemento.textContent = titulo || 'Detalle';
        }
        if (texto) {
            texto.textContent = valor && valor.trim() !== '' ? valor : 'Sin información disponible';
        }
        if (overlay) {
            overlay.style.display = 'flex';
        }
    }

    function parseNumber(value) {
        if (!value) return 0;
        return parseFloat(value.toString().replace(/\./g, '').replace(',', '.')) || 0;
    }

    function formatMoneda(value) {
        return value.toLocaleString('es-CO', {
            minimumFractionDigits: 3,
            maximumFractionDigits: 3
        });
    }

    function formatCantidad(value) {
        return value.toLocaleString('es-CO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function limpiarEntradaCantidad(valor) {
        if (!valor) {
            return '';
        }
        let resultado = '';
        let comaUsada = false;
        for (let i = 0; i < valor.length; i++) {
            const char = valor[i];
            if (/[0-9]/.test(char)) {
                resultado += char;
            } else if (char === ',' && !comaUsada && resultado.length > 0) {
                resultado += char;
                comaUsada = true;
            }
        }
        return resultado;
    }

    function mostrarMensaje(mensaje, tipo = 'error') {
        const contenedor = $('#MensajeObs');
        const color = tipo === 'success' ? 'green' : 'red';
        contenedor.html(`<span style="color:${color};">${mensaje}</span>`);
        setTimeout(() => contenedor.html(''), 7000);
    }

    function recalcularTotalesFila(row, cantidad) {
        const precio = parseNumber(row.find('input[name="Price[]"]').val());
        const rate = parseNumber(row.find('input[name="Rate[]"]').val());
        const subtotal = cantidad * precio;
        const vat = subtotal * (rate / 100);
        const total = subtotal + vat;
        row.find('input[name="SubTotal[]"]').val(formatMoneda(subtotal));
        row.find('input[name="VatSum[]"]').val(formatMoneda(vat));
        row.find('input[name="PriceAfVAT[]"]').val(formatMoneda(total));
    }

    function actualizarCheckboxSegunCantidad(row, cantidad) {
        const checkbox = row.find('.ids1');
        const hidden = row.find('.procesarCheck');

        if (cantidad > 0) {
            checkbox.prop('disabled', false);
        } else {
            checkbox.prop('checked', false);
            checkbox.prop('disabled', true);
            if (hidden.length) {
                hidden.val('NO');
            }
        }
        $('#divimp').toggle($(".ids1:checked").length > 0);
    }

    $(document).off('input', '.cantidadEnBodega').on('input', '.cantidadEnBodega', function(event) {
        let valorLimpio = limpiarEntradaCantidad($(this).val());
        if (valorLimpio !== $(this).val()) {
            $(this).val(valorLimpio);
        }
        if (event && event.originalEvent && event.originalEvent.data === '.') {
            mostrarMensaje('No se permite el uso de punto. Use coma para los decimales.');
            return;
        }
        const row = $(this).closest('tr');
        if (valorLimpio.includes(',')) {
            const partes = valorLimpio.split(',');
            if (partes[1] && partes[1].split('').some(dig => dig !== '0')) {
                mostrarMensaje('No se permiten decimales en la cantidad.');
                valorLimpio = partes[0];
                $(this).val(valorLimpio);
                recalcularTotalesFila($(this).closest('tr')[0]);
                $(this).blur();
                return;
            }
        }
        const cantidad = parseNumber(valorLimpio);
        recalcularTotalesFila(row, cantidad);
        actualizarCheckboxSegunCantidad(row, cantidad);
    });

    $(document).off('blur', '.cantidadEnBodega').on('blur', '.cantidadEnBodega', function() {
        const row = $(this).closest('tr');
        const cantidad = parseNumber($(this).val());
        const CantidadFactura = parseFloat(row.find('input[name="cantidadFactura[]"]').val());

        if (cantidad > CantidadFactura) {
            mostrarMensaje('ALERTA! La cantidad de salida ingresada es mayor a la cantidad almacenada en bodega');
            $(this).val(formatCantidad(CantidadFactura));
            recalcularTotalesFila(row, CantidadFactura);
            actualizarCheckboxSegunCantidad(row, CantidadFactura);
        } else {
            $(this).val(formatCantidad(cantidad));
            actualizarCheckboxSegunCantidad(row, cantidad);
        }
    });

    function cerrarModalDetalle() {
        const overlay = document.getElementById('modalInfoOverlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    function ocultarModalDetalle(event) {
        if (event.target && event.target.id === 'modalInfoOverlay') {
            cerrarModalDetalle();
        }
    }

    window.mostrarModalDetalle = mostrarModalDetalle;
    window.cerrarModalDetalle = cerrarModalDetalle;
    window.ocultarModalDetalle = ocultarModalDetalle;

    $(function() {

        //actualizar el contador cuando se actualice seleccion el checkbox
        const updateSeleccion = () => $("#seleccion").text($(".ids1:checked").length);
        $(".ids1").on("click", updateSeleccion);
        updateSeleccion();

        //Descontar de la seleccion es decir restarle
        const contarRegistrosSeleccionados = () => {
            const cantidadSeleccionados = $(".ids1:checked").length - ($("#selectall").is(":checked") ? 1 : 0);
            $("#seleccion").text(cantidadSeleccionados);
        };

        $(".ids1").on("click", contarRegistrosSeleccionados);
        contarRegistrosSeleccionados(); // Llamar a la función al cargar

        $('#main-table tbody tr').each(function() {
            const cantidad = parseNumber($(this).find('.cantidadEnBodega').val());
            actualizarCheckboxSegunCantidad($(this), cantidad);
        });
    });

    //CheckBox para seleccionar todo y quitar seleccion
    $(document).off("click", "#selectall").on("click", "#selectall", function() {
        const isChecked = this.checked;
        $(".ids1:not(:disabled)").prop("checked", isChecked).each(function() {
            $('#procesarCheck' + this.value).val(isChecked ? 'Y' : 'NO');
        });
        $('#divimp').toggle($(".ids1:checked").length > 0);
    });

    //Seleccion individual
    $(document).off("click", ".ids1").on("click", ".ids1", function() {
        $("#selectall").prop("checked", $(".ids1").length === $(".ids1:checked").length);
        $('#divimp').toggle($(".ids1:checked").length > 0);
        $('#procesarCheck' + this.value).val(this.checked ? 'Y' : 'NO');
    });

    $('form').on('submit', function(e) {
        e.preventDefault();

        var originalAction = 'Controlador/Bodega/ejecutarSalida.php';

        const $form = $(this);

        $('.ids1').prop('disabled', false);
        const datos = $form.serialize();

        $.ajax({
            url: originalAction,
            method: 'POST',
            data: datos,
            beforeSend: function(objeto) {
                $("#Btn_MA").prop("disabled", true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...');
            },
            success: function(response) {
                console.log("RESPONSE RAW:", response);
                // Linea agregada
                const [status, mensaje, codeSalida, cambiarEnlace, codeEntrada] = response.split('-||-');
                
                if (status === '0') {
                    if(cambiarEnlace!=""){
                        const urlPDF = 'Controlador/Bodega/salidapdf.php?code=' + encodeURIComponent(codeSalida);
                        window.open(urlPDF, '_blank');
                        window.location.href = 'index2.php?view=Vista/Bodega/listadoInventarioBodega&mensaje=' + encodeURIComponent(mensaje) + '&refresh=' + Date.now();
                    }else{
                        window.location.href = 'index2.php?view=Vista/Bodega/realizarSalidas&mensaje=' + encodeURIComponent(mensaje) + '&code='+ encodeURIComponent(code) + '&refresh=' + Date.now(); 
                    }
                        
                }else{
                    mostrarMensaje(mensaje, 'error');
                    console.log(mensaje);
                }
                $("#Btn_MA").prop("disabled", false).html('Guardar');   
            },
            error: function(xhr, status, error) {
                mostrarMensaje('Error al enviar los datos. Intenta nuevamente.');
                console.error('Error AJAX:', error);
            }
        });
    });

    document.addEventListener('keydown', function(event) {
        const target = event.target;
        if (target && target.tagName === 'INPUT' && event.key === 'Enter') {
            event.preventDefault();
        }
    });
</script>