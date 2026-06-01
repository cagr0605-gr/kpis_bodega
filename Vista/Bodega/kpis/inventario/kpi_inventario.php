<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';

$id_cronograma = (int)($_GET['id_cronograma'] ?? 0);
$id_ubicacion = (int)($_GET['id_ubicacion'] ?? 0);

if (!$id_cronograma || !$id_ubicacion) {
    echo '<div class="alert alert-danger">Parámetros inválidos</div>';
    return;
}

$pdo = $PDOconnection;
$stmt = $pdo->prepare("SELECT id, nombre, anio FROM bodega_kpis_cronogramas WHERE id = :id");
$stmt->execute([':id' => $id_cronograma]);
$cronograma = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt2 = $pdo->prepare("SELECT id, nombre FROM bodega_kpis_ubicaciones WHERE id = :id");
$stmt2->execute([':id' => $id_ubicacion]);
$ubicacion = $stmt2->fetch(PDO::FETCH_ASSOC);

if (!$cronograma || !$ubicacion) {
    echo '<div class="alert alert-danger">Cronograma o ubicación no encontrados</div>';
    return;
}
?>

<style>
    input:required { box-shadow: none !important; }
    input:invalid { box-shadow: none !important; background-color: white !important; }
    .resumen-card { font-size: 0.95rem; }
    .resumen-card .card-text { font-size: 1.2rem; font-weight: 700; }
    .resumen-card .card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        cursor: default;
    }
    .resumen-card .card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.12);
    }
    .resumen-card .card-clickable {
        cursor: pointer;
    }
    .resumen-card .card-clickable:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(108,117,125,0.25);
    }
    #tabla-items td, #tabla-items th,
    #tabla-detalle td, #tabla-detalle th,
    #table-inventarios td, #table-inventarios th {
        font-size: 0.75rem !important;
        padding: 0.2rem 0.3rem !important;
        white-space: nowrap !important;
    }

    .table-scroll-detalle {
        overflow-x: auto;
        overflow-y: auto;
        max-height: 450px;
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }

    .table-scroll-detalle thead {
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .table-scroll-detalle thead th {
        border-bottom: 2px solid #dee2e6;
    }

    .table-scroll-detalle thead th,
    .table-scroll-detalle tbody td {
        white-space: nowrap;
    }
</style>

<div class="row mt-2">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/kpis/cronogramas/kpi_cronograma">Inicio</a></li>
                <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="volverCronograma()">Cronogramas</a></li>
                <li class="breadcrumb-item active">Inventario: <?php echo htmlspecialchars($ubicacion['nombre']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <span><i class="fa fa-box"></i> Inventario - Ubicación <strong><?php echo htmlspecialchars($ubicacion['nombre']) ?></strong></span>
                <span class="badge bg-light text-dark">Cronograma: <?php echo htmlspecialchars($cronograma['nombre']) ?> (<?php echo $cronograma['anio'] ?>)</span>
            </div>
            <div class="card-body">

                <!-- Cargar Excel -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <form id="formCargarExcel" enctype="multipart/form-data">
                            <input type="hidden" name="id_cronograma" value="<?php echo $id_cronograma ?>">
                            <input type="hidden" name="id_ubicacion" value="<?php echo $id_ubicacion ?>">
                            <input type="hidden" name="nombre_ubicacion" value="<?php echo htmlspecialchars($ubicacion['nombre']) ?>">
                            <input type="hidden" name="action" value="preview">
                            <label class="btn btn-primary" id="btnCargarExcel">
                                <i class="fa fa-file-excel"></i> Cargar Excel
                                <input type="file" name="archivo" accept=".xlsx,.xls" style="display:none" onchange="cargarExcel(this)">
                            </label>
                            <small class="text-muted ms-2">Seleccione el archivo Excel de la ubicación</small>
                        </form>
                    </div>
                </div>

                <!-- Resumen -->
                <div id="resumen-preview" style="display:none;" class="row mb-3 resumen-card" style="cursor:pointer;"></div>

                <!-- Tabla preview -->
                <div id="tabla-preview" style="display:none;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">Items del inventario</h6>
                        <div>
                            <button class="btn btn-secondary" id="btnLimpiarPreview" onclick="limpiarPreview()" style="display:none;">
                                <i class="fa fa-times"></i> Limpiar
                            </button>
                            <button class="btn btn-primary" id="btnGuardarBD" onclick="guardarInventario()" style="display:none;">
                                <i class="fa fa-save"></i> Guardar
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive" id="tabla-preview-container"></div>
                </div>

                <hr>

                <!-- Inventarios anteriores -->
                <h6 class="fw-bold">Inventarios guardados anteriormente</h6>
                <div id="inventarios-anteriores">
                    <p class="text-muted text-center">Cargando...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal detalle -->
<div class="modal fade" id="modalDetalle" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl" style="max-width: 95%;">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Detalle del Inventario</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="detalle-resumen" class="row mb-3 resumen-card"></div>
                <div id="detalle-body">Cargando...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal items con diferencia -->
<div class="modal fade" id="modalItemsDiferencia" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl" style="max-width: 95%;">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title">Items con Diferencia</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="diferencia-body">Cargando...</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
var idCronograma = <?php echo $id_cronograma ?>;
var idUbicacion = <?php echo $id_ubicacion ?>;

$(document).ready(function() {
    cargarInventariosAnteriores();
});

function volverCronograma() {
    window.location.href = 'index2.php?view=Vista/Bodega/kpis/cronogramas/kpi_cronograma';
}

function fmtNum(n) {
    return Number(n || 0).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function cargarExcel(input) {
    if (!input.files || !input.files[0]) return;

    Swal.fire({ title: 'Procesando archivo...', text: 'Por favor espere', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    var formData = new FormData($('#formCargarExcel')[0]);
    formData.append('archivo', input.files[0]);

    $.ajax({
        url: 'Controlador/Bodega/kpis/inventario/kpi_subirInventario.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(r) {
            Swal.close();
            input.value = '';
            if (r.status === 'ok') {
                mostrarPreview(r);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        },
        error: function() {
            Swal.close();
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error al leer el archivo' });
            input.value = '';
        }
    });
}

var itemsPreviewGlobal = [];

function mostrarPreview(r) {
    itemsPreviewGlobal = r.items || [];
    var res = r.resumen;

    var resumenHtml = '<div class="col-md-2"><div class="card text-center border-primary h-100"><div class="card-body p-2"><small class="text-muted">Total Items</small><div class="card-text text-primary">' + res.total_items + '</div></div></div></div>' +
        '<div class="col-md-2"><div class="card text-center border-info h-100"><div class="card-body p-2"><small class="text-muted">Cant. SAP</small><div class="card-text text-info">' + fmtNum(res.total_cantidad_sap) + '</div></div></div></div>' +
        '<div class="col-md-2"><div class="card text-center border-success h-100"><div class="card-body p-2"><small class="text-muted">Cant. Físico</small><div class="card-text text-success">' + fmtNum(res.total_fisico) + '</div></div></div></div>' +
        '<div class="col-md-2"><div class="card text-center border-warning h-100"><div class="card-body p-2"><small class="text-muted">Diferencia</small><div class="card-text text-warning">' + fmtNum(res.total_diferencia) + '</div></div></div></div>' +
        '<div class="col-md-2"><div class="card text-center border-danger h-100"><div class="card-body p-2"><small class="text-muted">$ Diferencia</small><div class="card-text text-danger">' + fmtNum(res.total_dif_dinero) + '</div></div></div></div>' +
        '<div class="col-md-2"><div class="card text-center border-secondary h-100 card-clickable" onclick="mostrarItemsDiferencia()" title="Ver items con diferencia"><div class="card-body p-2"><small class="text-muted">Items con Diferencia</small><div class="card-text text-secondary">' + res.items_con_diferencia + '</div></div></div></div>';

    $('#resumen-preview').html(resumenHtml).show();

    var html = '<table class="table table-bordered table-sm table-hover" id="tabla-items" style="border: 1px solid #dee2e6;">' +
        '<thead class="bg-primary text-white"><tr>' +
        '<th style="min-width:120px;">Código</th><th>Descripción</th><th>Grupo</th><th>Ubicación</th>' +
        '<th class="text-end">Cant. SAP</th><th class="text-end">Físico</th><th class="text-end">Diferencia</th>' +
        '<th class="text-end">Costo Prom.</th><th class="text-end">$ Diferencia</th>' +
        '</tr></thead><tbody>';

    $.each(r.items, function(i, item) {
        var difClass = item.diferencia < 0 ? 'text-danger' : (item.diferencia > 0 ? 'text-success' : '');
        html += '<tr>' +
            '<td style="min-width:120px;white-space:nowrap;">' + item.item_code + '</td>' +
            '<td style="white-space:nowrap;">' + item.item_name + '</td>' +
            '<td style="white-space:nowrap;">' + item.grupo + '</td>' +
            '<td style="white-space:nowrap;">' + item.ubicacion_sap + '</td>' +
            '<td class="text-end" style="white-space:nowrap;">' + fmtNum(item.cantidad_sap) + '</td>' +
            '<td class="text-end" style="white-space:nowrap;">' + (item.fisico !== null ? fmtNum(item.fisico) : '-') + '</td>' +
            '<td class="text-end ' + difClass + '" style="white-space:nowrap;">' + (item.diferencia !== null ? fmtNum(item.diferencia) : '-') + '</td>' +
            '<td class="text-end" style="white-space:nowrap;">' + fmtNum(item.costo_promedio) + '</td>' +
            '<td class="text-end ' + difClass + '" style="white-space:nowrap;">' + (item.dif_dinero !== null ? fmtNum(item.dif_dinero) : '-') + '</td>' +
            '</tr>';
    });
    html += '</tbody></table>';

    $('#tabla-preview-container').html(html);
    $('#tabla-preview').show();
    $('#btnGuardarBD').show();
    $('#btnLimpiarPreview').show();

    if ($.fn.DataTable.isDataTable('#tabla-items')) {
        $('#tabla-items').DataTable().destroy();
    }
    $('#tabla-items').DataTable({
        pageLength: 25,
        autoWidth: false,
        language: {
            lengthMenu: "Mostrar _MENU_ registros",
            zeroRecords: "No se encontraron resultados",
            info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
            infoEmpty: "No hay registros",
            infoFiltered: "(filtrado de _MAX_ total)",
            search: "Buscar:",
            paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
        }
    });
}

function mostrarItemsDiferencia() {
    var items = itemsPreviewGlobal.filter(function(item) { return item.diferencia !== null && item.diferencia != 0; });
    if (!items.length) {
        Swal.fire({ icon: 'info', title: 'Sin diferencias', text: 'No hay items con diferencia' });
        return;
    }

    var html = '<table class="table table-bordered table-sm table-hover" id="tabla-diferencia" style="border: 1px solid #dee2e6;">' +
        '<thead class="bg-secondary text-white"><tr>' +
        '<th style="min-width:120px;">Código</th><th>Descripción</th><th>Grupo</th><th>Ubicación</th>' +
        '<th class="text-end">Cant. SAP</th><th class="text-end">Físico</th><th class="text-end">Diferencia</th>' +
        '<th class="text-end">Costo Prom.</th><th class="text-end">$ Diferencia</th>' +
        '</tr></thead><tbody>';

    $.each(items, function(i, item) {
        var difClass = item.diferencia < 0 ? 'text-danger' : 'text-success';
        html += '<tr>' +
            '<td style="min-width:120px;white-space:nowrap;">' + item.item_code + '</td>' +
            '<td style="white-space:nowrap;">' + item.item_name + '</td>' +
            '<td style="white-space:nowrap;">' + item.grupo + '</td>' +
            '<td style="white-space:nowrap;">' + item.ubicacion_sap + '</td>' +
            '<td class="text-end" style="white-space:nowrap;">' + fmtNum(item.cantidad_sap) + '</td>' +
            '<td class="text-end" style="white-space:nowrap;">' + (item.fisico !== null ? fmtNum(item.fisico) : '-') + '</td>' +
            '<td class="text-end ' + difClass + '" style="white-space:nowrap;">' + fmtNum(item.diferencia) + '</td>' +
            '<td class="text-end" style="white-space:nowrap;">' + fmtNum(item.costo_promedio) + '</td>' +
            '<td class="text-end ' + difClass + '" style="white-space:nowrap;">' + fmtNum(item.dif_dinero) + '</td>' +
            '</tr>';
    });
    html += '</tbody></table>';

    $('#diferencia-body').html(html);
    $('#modalItemsDiferencia').modal('show');

    if ($.fn.DataTable.isDataTable('#tabla-diferencia')) {
        $('#tabla-diferencia').DataTable().destroy();
    }
    $('#tabla-diferencia').DataTable({
        pageLength: 10,
        autoWidth: false,
        language: {
            lengthMenu: "Mostrar _MENU_ registros",
            zeroRecords: "No se encontraron resultados",
            info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
            infoEmpty: "No hay registros",
            infoFiltered: "(filtrado de _MAX_ total)",
            search: "Buscar:",
            paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
        }
    });
}

function limpiarPreview() {
    $('#tabla-preview').hide();
    $('#btnGuardarBD').hide();
    $('#btnLimpiarPreview').hide();
    $('#resumen-preview').hide().empty();
    $('#tabla-preview-container').empty();
    var input = $('#formCargarExcel input[type="file"]');
    input.val('');
}

function guardarInventario() {
    Swal.fire({
        title: '¿Guardar inventario?',
        text: 'Se guardarán todos los items en la base de datos',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#28a745'
    }).then((result) => {
        if (!result.isConfirmed) return;

        Swal.fire({ title: 'Guardando...', text: 'Por favor espere', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        $.ajax({
            url: 'Controlador/Bodega/kpis/inventario/kpi_subirInventario.php',
            method: 'POST',
            data: {
                action: 'save',
                id_cronograma: idCronograma,
                id_ubicacion: idUbicacion,
                nombre_ubicacion: $('input[name="nombre_ubicacion"]').val()
            },
            dataType: 'json',
            success: function(r) {
                Swal.close();
                if (r.status === 'ok') {
                    Swal.fire({ icon: 'success', title: 'Guardado', text: r.message, timer: 2000, showConfirmButton: false });
                    $('#tabla-preview').hide();
                    $('#btnGuardarBD').hide();
                    $('#resumen-preview').hide();
                    cargarInventariosAnteriores();
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: r.message });
                }
            },
            error: function() {
                Swal.close();
                Swal.fire({ icon: 'error', title: 'Error', text: 'Error al guardar' });
            }
        });
    });
}

function toggleCargarExcel(disabled) {
    var btn = $('#btnCargarExcel');
    var input = btn.find('input[type="file"]');
    if (disabled) {
        btn.addClass('disabled opacity-50');
        input.prop('disabled', true);
        btn.attr('title', 'Ya existe inventario guardado, no se puede cargar otro');
    } else {
        btn.removeClass('disabled opacity-50');
        input.prop('disabled', false);
        btn.removeAttr('title');
    }
}

function cargarInventariosAnteriores() {
    $.ajax({
        url: 'Controlador/Bodega/kpis/inventario/kpi_listarInventarios.php',
        method: 'POST',
        dataType: 'json',
        data: { id_cronograma: idCronograma, id_ubicacion: idUbicacion },
        success: function(r) {
            $('#inventarios-anteriores').html(r.html);
            toggleCargarExcel(r.tiene_inventario);
        }
    });
}

function verDetalle(id) {
    $('#modalDetalle').modal('show');
    $('#detalle-body').html('<p class="text-center">Cargando...</p>');

    $.ajax({
        url: 'Controlador/Bodega/kpis/inventario/kpi_verDetalle.php',
        method: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                var res = r.resumen;
                var resumenHtml = '<div class="col-md-2"><div class="card text-center border-primary h-100"><div class="card-body p-2"><small class="text-muted">Total Items</small><div class="card-text text-primary">' + res.total_items + '</div></div></div></div>' +
                    '<div class="col-md-2"><div class="card text-center border-info h-100"><div class="card-body p-2"><small class="text-muted">Cant. SAP</small><div class="card-text text-info">' + fmtNum(res.total_cantidad_sap) + '</div></div></div></div>' +
                    '<div class="col-md-2"><div class="card text-center border-success h-100"><div class="card-body p-2"><small class="text-muted">Cant. Físico</small><div class="card-text text-success">' + fmtNum(res.total_fisico) + '</div></div></div></div>' +
                    '<div class="col-md-2"><div class="card text-center border-warning h-100"><div class="card-body p-2"><small class="text-muted">Diferencia</small><div class="card-text text-warning">' + fmtNum(res.total_diferencia) + '</div></div></div></div>' +
                    '<div class="col-md-2"><div class="card text-center border-danger h-100"><div class="card-body p-2"><small class="text-muted">$ Diferencia</small><div class="card-text text-danger">' + fmtNum(res.total_dif_dinero) + '</div></div></div></div>' +
                    '<div class="col-md-2"><div class="card text-center border-secondary h-100"><div class="card-body p-2"><small class="text-muted">Items con Diferencia</small><div class="card-text text-secondary">' + res.items_con_diferencia + '</div></div></div></div>';
                $('#detalle-resumen').html(resumenHtml);

                var html = '<div class="table-scroll-detalle">' +
                    '<table class="table table-bordered table-sm table-hover" id="tabla-detalle" style="border: 1px solid #dee2e6;">' +
                    '<thead class="bg-primary text-white"><tr>' +
                    '<th style="min-width:120px;">Código</th><th>Descripción</th><th>Grupo</th><th>Ubicación</th>' +
                    '<th class="text-end">Cant. SAP</th><th class="text-end">Físico</th><th class="text-end">Diferencia</th>' +
                    '<th class="text-end">Costo Prom.</th><th class="text-end">$ Diferencia</th>' +
                    '</tr></thead><tbody>';

                $.each(r.items, function(i, item) {
                    var difClass = item.diferencia < 0 ? 'text-danger' : (item.diferencia > 0 ? 'text-success' : '');
                    html += '<tr>' +
                        '<td style="min-width:120px;white-space:nowrap;">' + item.item_code + '</td>' +
                        '<td style="white-space:nowrap;">' + item.item_name + '</td>' +
                        '<td style="white-space:nowrap;">' + item.grupo + '</td>' +
                        '<td style="white-space:nowrap;">' + item.ubicacion_sap + '</td>' +
                        '<td class="text-end" style="white-space:nowrap;">' + fmtNum(item.cantidad_sap) + '</td>' +
                        '<td class="text-end" style="white-space:nowrap;">' + (item.fisico !== null ? fmtNum(item.fisico) : '-') + '</td>' +
                        '<td class="text-end ' + difClass + '" style="white-space:nowrap;">' + (item.diferencia !== null ? fmtNum(item.diferencia) : '-') + '</td>' +
                        '<td class="text-end" style="white-space:nowrap;">' + fmtNum(item.costo_promedio) + '</td>' +
                        '<td class="text-end ' + difClass + '" style="white-space:nowrap;">' + (item.dif_dinero !== null ? fmtNum(item.dif_dinero) : '-') + '</td>' +
                        '</tr>';
                });
                html += '</tbody></table></div>';
                $('#detalle-body').html(html);
                $('#tabla-detalle').DataTable({
                    pageLength: 10,
                    language: {
                        lengthMenu: "Mostrar _MENU_ registros",
                        zeroRecords: "No se encontraron resultados",
                        info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        infoEmpty: "No hay registros",
                        infoFiltered: "(filtrado de _MAX_ total)",
                        search: "Buscar:",
                        paginate: { first: "Primero", last: "Último", next: "Siguiente", previous: "Anterior" }
                    }
                });
            } else {
                $('#detalle-body').html('<div class="alert alert-danger">' + r.message + '</div>');
            }
        },
        error: function() {
            $('#detalle-body').html('<div class="alert alert-danger">Error al cargar detalle</div>');
        }
    });
}
</script>
