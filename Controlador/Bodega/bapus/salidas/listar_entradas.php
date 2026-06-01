<style>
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
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");



// Consulta
$sql = "SELECT
            T1.id as id_entrada_cabecera,
            T1.DocEntry,
            T1.DocNum,
            T1.U_SECUENCIA,
            T1.Fecha,
            T1.DocDate,
            T1.status as estado_cabecera,
            T2.LineNum,
            T2.id as id_entrada_detalle,
            T2.ubicacion,
            T2.referencia_bapu,
            T2.id_referencia,
            T2.grupo_bapu,
            T2.id_grupo,
            T2.descuento_bapu,
            T2.ubicacion,
            (T2.cantidadFactura - T2.cant_salida) as stock,
            T2.status as estado_detalle,
            T2.OcrCode,
            T2.OcrName
        FROM bapus_entradas_cabecera AS T1
        INNER JOIN bapus_entradas_detalle AS T2
                ON T1.id = T2.id_cabecera
        WHERE
            T2.status = 'O'
            AND T2.status = 'O'
            AND (T2.cantidadFactura - T2.cant_salida) > 0
        ORDER BY T1.DocDate DESC";

$d1 = $ObjConn->QueryAll($sql);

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
                    No encontramos registros para bapus en bodega.
                    Verifica o intenta nuevamente más tarde.
                </p>
            </div>
        </div>
    </div>
<?php
    return;
}

?>

<!-- Encabezado Estilo Minimalista -->
<form method="post" id="formulario_salida">
    <!-- Apartado para mostrar mensajes ---->
            <div class="row mt-1">
                <div class="col-md-5" id="MensajeObs"></div>
            </div>
    
    <div class="card">
        <div class="card-body p-1">
            <!--  Contador de los item seleccionados con el checkbox ---->
            <div class="row mt-0">
                <div class="col-md-11"><label style="font-size:10px;">Seleccionados: <span id="seleccion">0</span> Items para salida</label></div>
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
                            <th class="text-center" style="width: 6%">Factura</th>
                            <th class="text-center" style="width: 15%">Referencia BAPU</th>
                            <th class="text-center" style="width: 4%">Grupo BAPU</th>
                            <th class="text-center" style="width: 18%">Ubicacion</th>
                            <th class="text-center" style="width: 15%">Disponible</th>
                            <th class="text-center" style="width: 15%">Almacén</th>
                            <th class="text-center" style="width: 7%">Estado</th>
                            <th class="text-center" style="width: 11%">Valor Descuento</th>
                        </tr>
                    </thead>
                    <tbody class="buscar">
                        <?php foreach ($d1 as $fila): ?>
                            <tr class="NumFilas" id="Articulo<?php echo $fila->DocEntry ?>">
                                <td style="width: 2%">
                                    <div style="text-align: center; margin-top: 2px; margin-bottom: -2px !important;"
                                        class="custom-control custom-checkbox">
                                        <input type="checkbox" name="check[]" class="custom-control-input ids1" id='<?php echo $fila->DocEntry . '_' . $fila->LineNum ?>' value='<?php echo $fila->DocEntry . '_' . $fila->LineNum ?>'>
                                        <label class="custom-control-label" for='<?php echo $fila->DocEntry . '_' . $fila->LineNum ?>'></label>
                                        <input type="hidden" class="procesarCheck" id="procesarCheck<?php echo $fila->DocEntry . '_' . $fila->LineNum ?>" name="procesarCheck[]" value="NO">
                                    </div>
                                </td>

                                <td>
                                    <input type="text" class="icss" name="U_SECUENCIA[]" value="<?php echo $fila->U_SECUENCIA?>" readonly>
                                    <input type="hidden" name="DocNum[]" value="<?php echo $fila->DocNum?>" readonly>
                                </td>
                                <td>
                                    <input type="text" class="w-100 icss" name="referencia[]" value="<?php echo $fila->referencia_bapu?>" readonly>
                                    <input type="hidden" name="idreferencia[]" value="<?php echo $fila->id_referencia?>">
                                    <input type="hidden" name="id_entrada_detalle[]" value="<?php echo $fila->id_entrada_detalle?>">
                                    <input type="hidden" name="id_entrada_cabecera[]" value="<?php echo $fila->id_entrada_cabecera?>">
                                </td>
                                <td>
                                    <input type="text" class="w-100 icss" name="grupo[]" value="<?php echo $fila->grupo_bapu?>" readonly>
                                    <input type="hidden"  name="idgrupo[]" value="<?php echo $fila->id_grupo?>">
                                </td>
                                <td><input type="text" class="w-100 icss text-start ubicacion" name="ubicacion[]" value="<?php echo $fila->ubicacion?>" readonly></td> 
                                <td>
                                    <input type="hidden" name="LineNum[]" value="<?php echo $fila->LineNum ?>">
                                    <input type="hidden" name="OcrCode[]" value="<?php echo $fila->OcrCode?>">
                                    <input type="text" class="w-100 icss cantidadEnBodega text-end" name="cantidadDisponible[]" value="<?php echo number_format($fila->stock, 2, ',', '.') ?>" readonly>
                                </td>

                                <td> <input type="text" class="w-100 icss" name="OcrName[]" value="<?php echo $fila->OcrName?>" readonly></td>
                                <td> 
                                    <input type="text" class="w-100 icss" name="statusDetalle[]" value="<?php echo ($fila->estado_detalle == 'O') ? 'EN BODEGA' : $fila->estado_detalle?>" readonly>
                                    <input type="hidden" class="w-100 icss" name="statuscabecera[]" value="<?php echo $fila->estado_cabecera?>">
                                </td>
                                <td><input type="text" class="w-100 icss text-end" name="descuento[]" value="<?php echo  number_format($fila->descuento_bapu, 2,',','.')?>" readonly></td>
                                            
                            </tr>
                        <?php endforeach ?> 
                    </tbody>
                </table>   
            </div>
        </div>
    </div>
    
    
    <div class="card mt-2">
    <div class="p-2">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="observaciones" class="h6 mb-1">
                    <strong>Observaciones</strong> <span class="text-danger">*</span>
                </label>
                <textarea id="observaciones" name="observaciones" class="form-control form-control-sm" rows="2"
                    placeholder="Ingrese las observaciones..." maxlength="200" required></textarea>
            </div>
            <div class="col-md-3">
                <label class="h6 mb-1"><strong>Proveedor</strong></label>
                <select name="tipo_salida" class="scss w-100 select2-buscar">
                    <option value="">Seleccione...</option>
                    <?php
                    $sqlProv = '
                                SELECT
                                    T1."CardCode",
                                    T1."CardName"
                                FROM "' . $SBOBASE . '"."OCRD" T1
                                WHERE
                                    T1."CardType" = \'S\'
                                    AND T1."CardCode" LIKE \'PN%\'
                                    AND T1."frozenFor" = \'N\'
                                    AND T1."validFor" = \'Y\'
                                ORDER BY T1."CardName" ASC
                            ';
                    $proveedores = $ObjConn2->QueryAll($sqlProv);
                    foreach ($proveedores as $p):
                    ?>
                        <option value="<?php echo $p->CardCode ?>"><?php echo $p->CardName ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="codigo_proveedor" id="codigo_proveedor">
                <input type="hidden" name="nombre_proveedor" id="nombre_proveedor">
            </div>
            <div class="col-md-2">
                <label class="h6 mb-1"><strong>Cédula</strong></label>
                <input type="text" name="cedula" class="icss w-100" placeholder="Cédula de quien recibe">
            </div>
            <div class="col-md-3">
                <label class="h6 mb-1"><strong>Nombre</strong></label>
                <input type="text" name="nombre_recibe" class="icss w-100" placeholder="Nombre de quien recibe">
            </div>
        </div>
    </div>
</div>

    <!--Boton que aparece cuando selecciono items del chexkbox ---->
<div class="row mt-2">
    <div class="col-md-2 mb-1">
        <div id="divimp" style="display: none;">
            <button id="Btn_MA" style="width: 100% !important;" type="submit" class="btn-primary btn-block rounded-0">Guardar</button>
        </div>
    </div>
</div>


</form>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>

    $(document).ready(function(){
        $('.select2-buscar').select2({
            placeholder: 'Buscar proveedor...',
            allowClear: true,
            width: '100%'
        });

        $('.select2-buscar').on('change', function() {
            var selected = $(this).find('option:selected');
            $('#codigo_proveedor').val($(this).val());
            $('#nombre_proveedor').val(selected.text());
        });
    });


    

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
            mostrarMensaje('ALERTA! La cantidad ingresada es mayor a la cantidad de la factura');
            $(this).val(formatCantidad(CantidadFactura));
            recalcularTotalesFila(row, CantidadFactura);
            actualizarCheckboxSegunCantidad(row, CantidadFactura);
        } else {
            $(this).val(formatCantidad(cantidad));
            actualizarCheckboxSegunCantidad(row, cantidad);
        }
    });


    $(function() {
        $(".ids1").on("click", actualizarContador);
        actualizarContador();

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
        actualizarContador();
    });

    function actualizarContador() {
        const seleccionados = $(".ids1:checked").length - ($("#selectall").is(":checked") ? 1 : 0);
        $("#seleccion").text(seleccionados);
    }

    //Seleccion individual
    $(document).off("click", ".ids1").on("click", ".ids1", function() {
        $("#selectall").prop("checked", $(".ids1").length === $(".ids1:checked").length);
        $('#divimp').toggle($(".ids1:checked").length > 0);
        $('#procesarCheck' + this.value).val(this.checked ? 'Y' : 'NO');
    });

    $('#formulario_salida').on('submit', function(e) {
        e.preventDefault();
        $('.ids1').prop('disabled', false);
        const datos = $(this).serialize();

        $.ajax({
            url: 'Controlador/Bodega/bapus/salidas/guardar_salidas.php',
            method: 'POST',
            data: datos,
            beforeSend: function(objeto) {
                $("#Btn_MA").prop("disabled", true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...');
            },
            success: function(response) {
                
                if(response.status=="ok"){
                    Swal.fire({
                        icon: 'success',
                        title: '¡Se creó la solicitud correctamente!',
                        text: response.mensaje,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {

                        window.location.href = 'index2.php?view=Vista/Bodega/bapus/salidas/bapus_salidas';

                    });;

                }else{
                    // Alerta de error
                    Swal.fire({
                        icon: 'error',
                        title: 'Hubo un problema',
                        text: response.mensaje
                    });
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