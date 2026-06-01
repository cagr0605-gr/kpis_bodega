<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php
include($_SERVER['DOCUMENT_ROOT'] . "/Intranet/Controlador/ServiceLayer/parametros.php");

$id = $_GET['id'] ?? null;

if (empty($id) || !is_numeric($id)) {
    echo "ID inválido";
    exit;
}

$pdo = $PDOconnection;

$stmtCab = $pdo->prepare("SELECT * FROM bapus_salidas_cabecera WHERE id = :id");
$stmtCab->execute([':id' => $id]);
$cabecera = $stmtCab->fetch(PDO::FETCH_OBJ);

if (!$cabecera) {
    echo "Salida no encontrada";
    exit;
}

$stmtDet = $pdo->prepare("
    SELECT
        T2.id AS id_salida_detalle,
        T2.cantidad,
        T2.precio,
        T2.OcrCode,
        T2.OcrName,
        T3.referencia_bapu,
        T3.grupo_bapu,
        T3.descuento_bapu,
        T3.ubicacion,
        T4.U_SECUENCIA,
        T4.DocNum
    FROM bapus_salidas_detalle AS T2
    LEFT JOIN bapus_entradas_detalle AS T3 ON T2.id_entrada_detalle = T3.id
    LEFT JOIN bapus_entradas_cabecera AS T4 ON T3.id_cabecera = T4.id
    WHERE T2.id_salida = :id
");
$stmtDet->execute([':id' => $id]);
$detalles = $stmtDet->fetchAll(PDO::FETCH_OBJ);

$stmtUser = $pdo->prepare("SELECT nom_com FROM usuarios WHERE username = :username");

$stmtUser->execute([':username' => $cabecera->username]);
$res = $stmtUser->fetch(PDO::FETCH_ASSOC);
$nomUsuario = $res ? $res['nom_com'] : strtoupper($cabecera->username);

$nomAnulacion = '';
if (!empty($cabecera->usuario_anulacion)) {
    $stmtUser->execute([':username' => $cabecera->usuario_anulacion]);
    $res = $stmtUser->fetch(PDO::FETCH_ASSOC);
    $nomAnulacion = $res ? $res['nom_com'] : strtoupper($cabecera->usuario_anulacion);
}

$almacenes = [];
$grupos = [];
foreach ($detalles as $d) {
    if (!empty($d->OcrName) && !in_array($d->OcrName, $almacenes)) {
        $almacenes[] = $d->OcrName;
    }
    if (!empty($d->grupo_bapu) && !in_array($d->grupo_bapu, $grupos)) {
        $grupos[] = $d->grupo_bapu;
    }
}
sort($almacenes);
sort($grupos);

$status = trim($cabecera->status);
$estadoTexto = "";
$badge = "secondary";
if ($status == "P") { $estadoTexto = "PENDIENTE CONTABILIDAD"; $badge = "warning"; }
elseif ($status == "C") { $estadoTexto = "CERRADO"; $badge = "success"; }
elseif ($status == "A") { $estadoTexto = "ANULADO"; $badge = "danger"; }
else { $estadoTexto = $status; $badge = "secondary"; }

$permisoPrecios = false;
if ($cabecera->status === 'P') {
    $permisosid = "'1','276'";
    include($_SERVER['DOCUMENT_ROOT'] . '/Intranet/permisos/permisosv2.php');
    $permisoPrecios = $permisos > 0;
}
?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-1">
                <i class="fa-solid fa-truck"></i> Información de Salida de Bodega
            </h4>
            <span class="badge rounded-0 bg-<?= $badge ?>" style="font-size: 1rem;">
                <?= $estadoTexto ?>
            </span>
        </div>
        <small class="text-muted"><strong>Usuario que realizó la Salida: </strong><?php echo $nomUsuario . " | Salida #" . $cabecera->id ?></small>
        <hr>

        <div class="row mb-1">
            <div class="col-md-2"><strong>Fecha Salida:</strong></div>
            <div class="col-md-4">
                <?= date('d/m/Y H:i', strtotime($cabecera->Fecha)); ?>
            </div>
            <div class="col-md-2"><strong># Salida:</strong></div>
            <div class="col-md-4">
                <?= $cabecera->id; ?>
            </div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><strong>Recibe:</strong></div>
            <div class="col-md-4">
                <?= strtoupper($cabecera->Nombre_recibe); ?>
            </div>
            <div class="col-md-2"><strong>Cédula:</strong></div>
            <div class="col-md-4">
                <?= $cabecera->Cedula_recibe; ?>
            </div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><strong>Proveedor:</strong></div>
            <div class="col-md-10">
                <?php echo $cabecera->Nombre_proveedor . " (" . $cabecera->Codigo_proveedor . ")"; ?>
            </div>
        </div>

        <div class="row mb-1">
            <div class="col-md-2"><strong>Observaciones:</strong></div>
            <div class="col-md-10">
                <?= !empty($cabecera->comentario_salida) ? strtoupper(htmlspecialchars($cabecera->comentario_salida)) : "SIN OBSERVACIONES"; ?>
            </div>
        </div>

        <?php if (!empty($cabecera->nota_credito)): ?>
        <div class="row mb-1">
            <div class="col-md-2"><strong>Nota Crédito:</strong></div>
            <div class="col-md-4">
                <?= $cabecera->nota_credito; ?>
            </div>
            <div class="col-md-2"><strong>Obs. Contable:</strong></div>
            <div class="col-md-4">
                <?= !empty($cabecera->observacion_contable) ? $cabecera->observacion_contable : '—'; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($status === 'A' && !empty($cabecera->usuario_anulacion)): ?>
        <hr>
        <h5 class="text-danger"><i class="fa-solid fa-ban"></i> Información de Anulación</h5>
        <div class="row mb-1">
            <div class="col-md-2"><strong>Anulado por:</strong></div>
            <div class="col-md-4">
                <?= $nomAnulacion; ?>
            </div>
            <div class="col-md-2"><strong>Fecha Anulación:</strong></div>
            <div class="col-md-4">
                <?= date('d/m/Y H:i', strtotime($cabecera->Fecha_anulacion)); ?>
            </div>
        </div>
        <div class="row mb-1">
            <div class="col-md-2"><strong>Motivo:</strong></div>
            <div class="col-md-10">
                <?= !empty($cabecera->comentario_anulacion) ? strtoupper(htmlspecialchars($cabecera->comentario_anulacion)) : "SIN MOTIVO"; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mb-2 mt-3">
    <div class="col-md-3">
        <label><small><b>Filtrar por Almacén:</b></small></label>
        <select id="filtroAlmacen" class="scss w-100" onchange="filtrar()">
            <option value="">Todos</option>
            <?php foreach ($almacenes as $a): ?>
                <option value="<?php echo $a ?>"><?php echo $a ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label><small><b>Filtrar por Grupo:</b></small></label>
        <select id="filtroGrupo" class="scss w-100" onchange="filtrar()">
            <option value="">Todos</option>
            <?php foreach ($grupos as $g): ?>
                <option value="<?php echo $g ?>"><?php echo $g ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <small><b>Total Filtrado: </b> <span id="totalFiltrado">$0</span></small>
    </div>
    <?php if ($permisoPrecios): ?>
    <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-outline-primary btn-sm" id="btnAgrupar"><i class="fa-solid fa-layer-group"></i> Agrupar</button>
    </div>
    <div class="col-md-2 d-flex align-items-end justify-content-end">
        <small id="itemsCount" class="text-muted"></small>
    </div>
    <?php else: ?>
    <div class="col-md-4 d-flex align-items-end justify-content-end">
        <small id="itemsCount" class="text-muted"></small>
    </div>
    <?php endif; ?>
</div>

<div style="max-height: 400px; overflow-y: auto;">
<table class="table table-hover table-condensed table-bordered main-table" style="white-space: nowrap; font-size:9pt;" id="tablaDetalleSalida">
    <thead class="thead-primary">
        <tr>
            <th class="text-center">Factura</th>
            <th class="text-center">Ref. BAPU</th>
            <th class="text-center">Grupo</th>
            <th class="text-center">Ubicación</th>
            <th class="text-center">Almacén</th>
            <th class="text-center">Cantidad</th>
            <th class="text-center" style="width:120px;">Precio</th>
            <th class="text-center" style="width:130px;">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($detalles as $d): ?>
        <tr data-almacen="<?php echo $d->OcrName ?>" data-grupo="<?php echo $d->grupo_bapu ?>">
            <td><?php echo $d->U_SECUENCIA ?></td>
            <td><?php echo $d->referencia_bapu ?></td>
            <td><?php echo $d->grupo_bapu ?></td>
            <td><?php echo $d->ubicacion ?></td>
            <td><?php echo $d->OcrName ?></td>
            <td class="text-end cantidad"><?php echo number_format($d->cantidad, 2, ',', '.') ?></td>
            <td class="text-end precio">
                <?php if ($permisoPrecios): ?>
                    <input type="text" class="icss input-precio text-end" style="min-width:90px;"
                           data-id="<?php echo $d->id_salida_detalle ?>"
                           value="<?php echo ($d->precio !== null) ? number_format($d->precio, 3, ',', '.') : '' ?>"
                           placeholder="0,000">
                <?php else: ?>
                    <?php echo ($d->precio !== null) ? number_format($d->precio, 3, ',', '.') : 'Pendiente' ?>
                <?php endif; ?>
            </td>
            <td class="text-end total" style="width:130px; max-width:130px; white-space:nowrap;" data-total="<?php echo ($d->precio !== null) ? $d->cantidad * $d->precio : 0 ?>">
                <?php echo ($d->precio !== null) ? number_format($d->cantidad * $d->precio, 3, ',', '.') : 'Pendiente' ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($permisoPrecios): ?>
<div id="grupoPreciosContainer" style="display:none;" class="card mt-3 shadow-sm">
    <div class="card-body py-2">
        <h6 class="text-dark mb-2"><i class="fa-solid fa-layer-group text-dark"></i> Precios por Grupo</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered" id="tablaGrupoPrecios">
                <thead class="thead-primary">
                    <tr>
                        <th>Grupo</th>
                        <th class="text-end">Items</th>
                        <th class="text-end">Cant. Total</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">Total Grupo</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-3 shadow-sm">
    <div class="card-body py-2">
        <h6 class="text-dark mb-2"><i class="fa-solid fa-calculator text-dark"></i> Datos Contables</h6>
        <div class="row">
            <div class="col-md-4">
                <label class="form-label small mb-0"><strong>N° Nota Crédito:</strong></label>
                <input type="text" id="campoNotaCredito" class="form-control form-control-sm"
                       value="<?php echo htmlspecialchars($cabecera->nota_credito ?? '') ?>"
                       placeholder="Ej: NC-2025-001">
            </div>
            <div class="col-md-8">
                <label class="form-label small mb-0"><strong>Observación Contable:</strong></label>
                <input type="text" id="campoObsContable" class="form-control form-control-sm"
                       value="<?php echo htmlspecialchars($cabecera->observacion_contable ?? '') ?>"
                       placeholder="Observaciones">
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($permisoPrecios): ?>
<div class="row mt-3">
    <div class="col-12 text-end">
        <button class="btn btn-primary me-2" id="btnCerrarSalida" style="display:none;"><i class="fa-solid fa-check-circle"></i> Cerrar Salida</button>
        <button class="btn btn-primary" id="btnGuardarPrecios"><i class="fa-solid fa-save"></i> Guardar Precios</button>
    </div>
</div>
<?php endif; ?>

<script>
function parseNum(str) {
    if (!str) return 0;
    return parseFloat(str.toString().trim().replace(/\./g, '').replace(',', '.')) || 0;
}

function recalcularTotalFila(fila) {
    var cantidad = parseNum(fila.querySelector('.cantidad')?.textContent);
    var inputPrecio = fila.querySelector('.input-precio');
    var precio = 0;
    if (inputPrecio) {
        var val = inputPrecio.value.trim();
        if (val) precio = parseNum(val);
    } else {
        var precioCelda = fila.querySelector('.precio');
        if (precioCelda && precioCelda.textContent.trim() !== 'Pendiente') {
            precio = parseNum(precioCelda.textContent);
        }
    }
    var totalFila = cantidad * precio;
    var tdTotal = fila.querySelector('.total');
    if (tdTotal) {
        tdTotal.textContent = totalFila > 0 ? '$' + totalFila.toLocaleString('es-CO', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) : 'Pendiente';
    }
    return totalFila;
}

function recalcularTotal() {
    var filtroAlmacen = document.getElementById('filtroAlmacen').value;
    var filtroGrupo = document.getElementById('filtroGrupo').value;
    var filas = document.querySelectorAll('#tablaDetalleSalida tbody tr');
    var total = 0;
    var visibles = 0;

    filas.forEach(function(fila) {
        var almacen = fila.getAttribute('data-almacen') || '';
        var grupo = fila.getAttribute('data-grupo') || '';
        if ((filtroAlmacen !== '' && almacen !== filtroAlmacen) ||
            (filtroGrupo !== '' && grupo !== filtroGrupo)) {
            fila.style.display = 'none';
            return;
        }
        fila.style.display = '';
        visibles++;

        total += recalcularTotalFila(fila);
    });

    document.getElementById('totalFiltrado').textContent = '$' + total.toLocaleString('es-CO', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    document.getElementById('itemsCount').textContent = visibles + ' ítem(s)';
}

function filtrar() {
    recalcularTotal();
    if (modoAgrupado) {
        construirGrupos();
    }
}

recalcularTotal();
<?php if ($permisoPrecios): ?>
$('.input-precio').each(function() { formatPrecio($(this)); });
<?php endif; ?>

<?php if ($permisoPrecios): ?>
var modoAgrupado = false;

function construirGrupos() {
    var filtroAlmacen = document.getElementById('filtroAlmacen').value;
    var filtroGrupo = document.getElementById('filtroGrupo').value;
    var grupos = {};
    var filas = document.querySelectorAll('#tablaDetalleSalida tbody tr');

    filas.forEach(function(fila) {
        var almacen = fila.getAttribute('data-almacen') || '';
        var grupo = fila.getAttribute('data-grupo') || '';
        if ((filtroAlmacen !== '' && almacen !== filtroAlmacen) ||
            (filtroGrupo !== '' && grupo !== filtroGrupo)) {
            return;
        }
        var grupoKey = grupo || 'SIN GRUPO';
        var cantidad = parseNum(fila.querySelector('.cantidad')?.textContent);
        var input = fila.querySelector('.input-precio');
        var precio = input ? parseNum(input.value) : 0;

        if (!grupos[grupoKey]) {
            grupos[grupoKey] = { items: 0, cantidad: 0, precio: '' };
        }
        grupos[grupoKey].items++;
        grupos[grupoKey].cantidad += cantidad;
        if (precio > 0 && !grupos[grupoKey].precio) {
            grupos[grupoKey].precio = precio;
        }
    });

    var tbody = document.querySelector('#tablaGrupoPrecios tbody');
    tbody.innerHTML = '';
    var totalGeneral = 0;

    Object.keys(grupos).sort().forEach(function(grupo) {
        var data = grupos[grupo];
        var tr = document.createElement('tr');
        tr.innerHTML = '<td>' + grupo + '</td>' +
            '<td class="text-end">' + data.items + '</td>' +
            '<td class="text-end cantidad-grupo">' + data.cantidad.toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</td>' +
            '<td class="text-end"><input type="text" class="icss input-precio-grupo text-end" style="min-width:90px;" data-grupo="' + grupo + '" value="' + (data.precio > 0 ? data.precio.toLocaleString('es-CO', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) : '') + '" placeholder="0,000"></td>' +
            '<td class="text-end total-grupo">$0</td>';
        tbody.appendChild(tr);
    });

    recalcularTotalGrupo();
}

function recalcularTotalGrupo() {
    var total = 0;
    document.querySelectorAll('#tablaGrupoPrecios tbody tr').forEach(function(tr) {
        var cantTxt = tr.querySelector('.cantidad-grupo')?.textContent;
        var cantidad = parseNum(cantTxt);
        var input = tr.querySelector('.input-precio-grupo');
        var precio = input ? parseNum(input.value) : 0;
        var sub = cantidad * precio;
        tr.querySelector('.total-grupo').textContent = '$' + sub.toLocaleString('es-CO', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
        total += sub;
    });
}

function agrupar() {
    construirGrupos();
    $('#grupoPreciosContainer').show();
    $('#tablaDetalleSalida .input-precio').prop('disabled', true);
    $('#btnAgrupar').removeClass('btn-outline-primary').addClass('btn-outline-danger').html('<i class="fa-solid fa-layer-group"></i> Desagrupar');
    modoAgrupado = true;
}

function desagrupar() {
    $('#tablaGrupoPrecios tbody tr').each(function() {
        var grupo = $(this).find('.input-precio-grupo').data('grupo');
        var precio = $(this).find('.input-precio-grupo').val().trim();
        if (precio) {
            $('#tablaDetalleSalida tbody tr[data-grupo="' + grupo + '"] .input-precio').val(precio);
        }
    });
    $('#grupoPreciosContainer').hide();
    $('#tablaDetalleSalida .input-precio').prop('disabled', false);
    $('#btnAgrupar').removeClass('btn-outline-danger').addClass('btn-outline-primary').html('<i class="fa-solid fa-layer-group"></i> Agrupar');
    modoAgrupado = false;
    recalcularTotal();
}

$('#btnAgrupar').on('click', function() {
    if (modoAgrupado) {
        desagrupar();
    } else {
        agrupar();
    }
});

function formatPrecio(input) {
    var val = input.val().trim();
    if (!val) return;
    var num = parseNum(val);
    if (num > 0) {
        input.val(num.toLocaleString('es-CO', { minimumFractionDigits: 3, maximumFractionDigits: 3 }));
    }
}

$(document).on('blur', '.input-precio, .input-precio-grupo', function() {
    formatPrecio($(this));
    recalcularTotal();
    if ($(this).hasClass('input-precio-grupo')) {
        recalcularTotalGrupo();
    }
    verificarCerrarSalida();
});

$(document).on('keyup', '.input-precio', function() {
    recalcularTotal();
    verificarCerrarSalida();
});

$(document).on('keyup', '.input-precio-grupo', function() {
    var grupo = $(this).data('grupo');
    var precio = $(this).val().trim();
    if (precio) {
        $('#tablaDetalleSalida tbody tr[data-grupo="' + grupo + '"] .input-precio').val(precio);
    }
    recalcularTotalGrupo();
    recalcularTotal();
    verificarCerrarSalida();
});

function verificarCerrarSalida() {
    var todosPreciosOk = true;
    $('#tablaDetalleSalida tbody tr .input-precio').each(function() {
        var val = $(this).val().trim();
        if (!val || parseNum(val) <= 0) {
            todosPreciosOk = false;
            return false;
        }
    });

    var notaCredito = $('#campoNotaCredito').val().trim();
    var obsContable = $('#campoObsContable').val().trim();

    if (todosPreciosOk && notaCredito && obsContable) {
        $('#btnCerrarSalida').show();
    } else {
        $('#btnCerrarSalida').hide();
    }
}

$('#campoNotaCredito, #campoObsContable').on('keyup', verificarCerrarSalida);

$('#btnGuardarPrecios').on('click', function() {
    if (modoAgrupado) desagrupar();

    var precios = [];
    $('#tablaDetalleSalida tbody tr').each(function() {
        var input = $(this).find('.input-precio');
        if (input.length) {
            precios.push({ id: input.data('id'), precio: input.val().trim() });
        }
    });

    if (precios.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Sin precios', text: 'No hay precios para guardar.', timer: 2000, showConfirmButton: false });
        return;
    }

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/salidas/guardar_precios_salida.php',
        data: {
            id_salida: <?php echo $id ?>,
            precios: JSON.stringify(precios)
        },
        dataType: 'json',
        beforeSend: function() {
            $('#btnGuardarPrecios').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Guardando...');
        },
        success: function(resp) {
            if (resp.status === 'ok') {
                Swal.fire({ icon: 'success', title: 'Guardado', text: resp.mensaje, timer: 2000, showConfirmButton: false });
                verificarCerrarSalida();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: resp.mensaje });
            }
        },
        error: function() {
            Swal.fire({ icon: 'error', title: 'Error de comunicación', text: 'No se pudo guardar los precios.' });
        },
        complete: function() {
            $('#btnGuardarPrecios').prop('disabled', false).html('<i class="fa-solid fa-save"></i> Guardar Precios');
        }
    });
});

$('#btnCerrarSalida').on('click', function() {
    if (modoAgrupado) desagrupar();

    var precios = [];
    $('#tablaDetalleSalida tbody tr').each(function() {
        var input = $(this).find('.input-precio');
        if (input.length) {
            precios.push({ id: input.data('id'), precio: input.val().trim() });
        }
    });

    var notaCredito = $('#campoNotaCredito').val().trim();
    var obsContable = $('#campoObsContable').val().trim();

    $.ajax({
        method: 'POST',
        url: 'Controlador/Bodega/bapus/salidas/guardar_precios_salida.php',
        data: {
            id_salida: <?php echo $id ?>,
            precios: JSON.stringify(precios),
            nota_credito: notaCredito,
            observacion_contable: obsContable
        },
        dataType: 'json',
        beforeSend: function() {
            $('#btnCerrarSalida').prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Cerrando...');
        },
        success: function(resp) {
            if (resp.status === 'ok') {
                Swal.fire({ icon: 'success', title: 'Salida Cerrada', text: resp.mensaje, timer: 2000, showConfirmButton: false });
                $('#M_Ver').modal('hide');
                if (typeof load === 'function') {
                    load(1);
                } else {
                    location.reload();
                }
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: resp.mensaje });
            }
        },
        error: function() {
            Swal.fire({ icon: 'error', title: 'Error de comunicación', text: 'No se pudo cerrar la salida.' });
        },
        complete: function() {
            $('#btnCerrarSalida').prop('disabled', false).html('<i class="fa-solid fa-check-circle"></i> Cerrar Salida');
        }
    });
});

verificarCerrarSalida();
<?php endif; ?>
</script>
