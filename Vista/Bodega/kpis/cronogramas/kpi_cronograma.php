<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<?php
require_once __DIR__ . '/../../../../Config/db_pruebas.php';
$anioActual = date('Y');
?>
<style>
    input:required { box-shadow: none !important; }
    input:invalid { box-shadow: none !important; background-color: white !important; }

    .input-date-wrapper {
        position: relative;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
    }

    .input-date-wrapper .fecha-inicio,
    .input-date-wrapper .fecha-fin {
        padding-left: 30px;
        padding-right: 8px;
        min-height: 32px;
        border: 1px solid #ced4da;
        border-radius: 5px;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        background: #fff;
        cursor: pointer;
        font-size: 13px;
        width: 140px;
    }

    .input-date-wrapper .fecha-inicio:hover,
    .input-date-wrapper .fecha-fin:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        transform: translateY(-1px);
        border-color: #86b7fe;
        background: #f8fbff;
    }

    .input-date-wrapper .fecha-inicio:focus,
    .input-date-wrapper .fecha-fin:focus {
        box-shadow: 0 6px 18px rgba(13,110,253,0.2);
        transform: translateY(-2px);
        border-color: #0d6efd;
        outline: none;
        background: #fff;
    }

    .input-date-wrapper .calendar-icon {
        position: absolute;
        left: 9px;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
        pointer-events: none;
        font-size: 13px;
        z-index: 1;
        transition: color 0.25s ease, transform 0.25s ease;
    }

    .input-date-wrapper:hover .calendar-icon {
        color: #0d6efd;
        transform: translateY(-50%) scale(1.1);
    }

    .input-date-wrapper .fecha-inicio:focus ~ .calendar-icon,
    .input-date-wrapper .fecha-fin:focus ~ .calendar-icon {
        color: #0d6efd;
        transform: translateY(-50%) scale(1.15);
    }

    .table-scroll-wrapper {
        max-height: 300px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }

    .table-scroll-wrapper thead {
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .table-scroll-wrapper thead th {
        background: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
    }
</style>

<div class="row mt-2">
    <div class="col-md-8">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index2.php?view=Vista/Bodega/kpis/cronogramas/kpi_cronograma">Inicio</a></li>
                <li class="breadcrumb-item active" aria-current="page">Cronogramas de Inventario</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span><i class="fa fa-calendar"></i> Gestión de Cronogramas</span>
        <button class="btn btn-light btn-sm" onclick="nuevoCronograma()"><i class="fa fa-plus"></i> Nuevo Cronograma</button>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3">
                <label for="filtroAnio">Año</label>
                <select class="form-control" id="filtroAnio">
                    <option value="">Todos</option>
                    <?php for ($a = $anioActual; $a >= $anioActual - 5; $a--): ?>
                    <option value="<?php echo $a ?>"><?php echo $a ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>
        <div id="outer-div">
            <table class="table table-hover table-bordered table-sm" id="main-table">
                <thead class="bg-primary text-white">
                    <tr>
                        <th class="text-center">#</th>
                        <th>Nombre</th>
                        <th class="text-center">Año</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Ubic.</th>
                        <th>Cierre</th>
                        <th>Creado por</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear/Editar -->
<div class="modal fade" id="modalCronograma" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle">Nuevo Cronograma</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="cronoId">
                <div class="mb-3">
                    <label for="cronoNombre">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="cronoNombre" maxlength="255" required>
                </div>
                <div class="mb-3">
                    <label for="cronoAnio">Año <span class="text-danger">*</span></label>
                    <select class="form-control" id="cronoAnio" required>
                        <?php for ($a = $anioActual; $a >= $anioActual - 5; $a--): ?>
                        <option value="<?php echo $a ?>"><?php echo $a ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="cronoInicio">Fecha Inicio <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="cronoInicio" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="cronoFin">Fecha Fin <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="cronoFin" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnGuardar" onclick="guardarCronograma()">Guardar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Gestionar Ubicaciones -->
<div class="modal fade" id="modalUbicaciones" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Gestionar Ubicaciones</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="cronoIdUbicaciones">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="table-scroll-wrapper">
                            <table class="table table-bordered table-sm" id="tabla-ubicaciones-asignadas">
                                <thead class="table-light">
                                    <tr>
                                        <th>Ubicación</th>
                                        <th>Fecha Inicio</th>
                                        <th>Fecha Fin</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-center">Inventario</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td colspan="6" class="text-center text-muted">Cargando...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label>Ubicación</label>
                        <select class="form-control form-control-sm" id="nuevaUbicacion"></select>
                    </div>
                    <div class="col-md-3">
                        <label>Fecha Inicio</label>
                        <input type="text" class="form-control form-control-sm" id="nuevaUbicacionInicio">
                    </div>
                    <div class="col-md-3">
                        <label>Fecha Fin</label>
                        <input type="text" class="form-control form-control-sm" id="nuevaUbicacionFin">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-success btn-sm w-100" onclick="agregarAsignacion()"><i class="fa fa-plus"></i> Agregar</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
<script>
var cronoPickerInicio, cronoPickerFin, ubicacionPickerInicio, ubicacionPickerFin;

function initCronoPickers(anio) {
    var minDate = new Date(parseInt(anio), 0, 1);
    var maxDate = new Date(parseInt(anio), 11, 31);
    if (cronoPickerInicio) cronoPickerInicio.destroy();
    if (cronoPickerFin) cronoPickerFin.destroy();
    cronoPickerInicio = flatpickr('#cronoInicio', { dateFormat: 'Y-m-d', minDate: minDate, maxDate: maxDate, locale: 'es' });
    cronoPickerFin = flatpickr('#cronoFin', { dateFormat: 'Y-m-d', minDate: minDate, maxDate: maxDate, locale: 'es' });
}

function initUbicacionPickers(minDate, maxDate) {
    if (ubicacionPickerInicio) ubicacionPickerInicio.destroy();
    if (ubicacionPickerFin) ubicacionPickerFin.destroy();
    ubicacionPickerInicio = flatpickr('#nuevaUbicacionInicio', { dateFormat: 'Y-m-d', minDate: minDate, maxDate: maxDate, locale: 'es' });
    ubicacionPickerFin = flatpickr('#nuevaUbicacionFin', { dateFormat: 'Y-m-d', minDate: minDate, maxDate: maxDate, locale: 'es' });
}

$(document).ready(function() {
    cargarTabla();
    $('#filtroAnio').on('change', function() { cargarTabla($(this).val()); });
    initCronoPickers($('#cronoAnio').val());
    $('#cronoAnio').on('change', function() { initCronoPickers($(this).val()); });
});

function cargarTabla(anio) {
    if (anio === undefined) anio = $('#filtroAnio').val();
    $.ajax({
        url: 'Controlador/Bodega/kpis/cronogramas/kpi_listarCronogramas.php?_=' + Date.now(),
        method: 'POST',
        data: { anio: anio },
        beforeSend: function() {
            $('#main-table tbody').html('<tr><td colspan="10" class="text-center"><span class="spinner-border spinner-border-sm me-1" role="status"></span> Cargando...</td></tr>');
        },
        success: function(response) {
            $('#main-table tbody').html(response);
        },
        error: function(xhr, status, error) {
            $('#main-table tbody').html('<tr><td colspan="10" class="text-center text-danger">Error: ' + error + '</td></tr>');
        }
    });
}

function nuevoCronograma() {
    $('#cronoId').val('');
    $('#modalTitle').text('Nuevo Cronograma');
    $('#cronoNombre').val('');
    var anio = new Date().getFullYear();
    $('#cronoAnio').val(anio);
    cronoPickerInicio.setDate(null);
    cronoPickerFin.setDate(null);
    initCronoPickers(anio);
    $('#modalCronograma').modal('show');
}

function editarCronograma(id) {
    $.ajax({
        url: 'Controlador/Bodega/kpis/cronogramas/kpi_obtenerCronograma.php',
        method: 'POST',
        data: { id: id },
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                var d = r.data;
                $('#cronoId').val(d.id);
                $('#modalTitle').text('Editar Cronograma');
                $('#cronoNombre').val(d.nombre);
                $('#cronoAnio').val(d.anio);
                initCronoPickers(d.anio);
                cronoPickerInicio.setDate(d.fecha_inicio);
                cronoPickerFin.setDate(d.fecha_fin);
                $('#modalCronograma').modal('show');
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        }
    });
}

function guardarCronograma() {
    var id = $('#cronoId').val();
    var nombre = $('#cronoNombre').val().trim();
    var anio = $('#cronoAnio').val();
    var fecha_inicio = $('#cronoInicio').val();
    var fecha_fin = $('#cronoFin').val();

    if (!nombre || !anio || !fecha_inicio || !fecha_fin) {
        Swal.fire({ icon: 'warning', title: 'Campos requeridos', text: 'Todos los campos son obligatorios' });
        return;
    }

    var url = id ? 'Controlador/Bodega/kpis/cronogramas/kpi_editarCronograma.php' : 'Controlador/Bodega/kpis/cronogramas/kpi_crearCronograma.php';
    var datos = { nombre: nombre, anio: anio, fecha_inicio: fecha_inicio, fecha_fin: fecha_fin };
    if (id) datos.id = id;

    $.ajax({
        url: url,
        method: 'POST',
        data: datos,
        dataType: 'json',
        beforeSend: function() {
            $('#btnGuardar').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Guardando...');
        },
        success: function(r) {
            if (r.status === 'ok') {
                Swal.fire({ icon: 'success', title: 'Correcto', text: r.message, timer: 1500, showConfirmButton: false });
                $('#modalCronograma').modal('hide');
                cargarTabla();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        },
        error: function() {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error en la petición' });
        },
        complete: function() {
            $('#btnGuardar').prop('disabled', false).html('Guardar');
        }
    });
}

function gestionarUbicaciones(id) {
    $('#cronoIdUbicaciones').val(id);
    $('#modalUbicaciones').modal('show');
    cargarAsignaciones(id);
}

var flatpickrInicioRows = [];
var flatpickrFinRows = [];

function cargarAsignaciones(id) {
    $.ajax({
        url: 'Controlador/Bodega/kpis/cronogramas/ubicaciones/kpi_listarAsignaciones.php',
        method: 'POST',
        data: { id_cronograma: id },
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                $('#tabla-ubicaciones-asignadas tbody').html(r.html);
                $('#nuevaUbicacion').html(r.ubicaciones);
                if (r.crono_fecha_inicio && r.crono_fecha_fin) {
                    initUbicacionPickers(r.crono_fecha_inicio, r.crono_fecha_fin);
                    initFlatpickrFilas(r.crono_fecha_inicio, r.crono_fecha_fin);
                }
            }
        }
    });
}

function initFlatpickrFilas(minDate, maxDate) {
    flatpickrInicioRows.forEach(function(fp) { if (fp) fp.destroy(); });
    flatpickrFinRows.forEach(function(fp) { if (fp) fp.destroy(); });
    flatpickrInicioRows = [];
    flatpickrFinRows = [];

    $('#tabla-ubicaciones-asignadas tbody .fecha-inicio').each(function() {
        flatpickrInicioRows.push(flatpickr(this, { dateFormat: 'Y-m-d', minDate: minDate, maxDate: maxDate, locale: 'es' }));
    });
    $('#tabla-ubicaciones-asignadas tbody .fecha-fin').each(function() {
        flatpickrFinRows.push(flatpickr(this, { dateFormat: 'Y-m-d', minDate: minDate, maxDate: maxDate, locale: 'es' }));
    });
}

$(document).on('change', '.fecha-inicio, .fecha-fin', function() {
    var tr = $(this).closest('tr');
    var id_ubicacion = tr.data('id-ubicacion');
    if (!id_ubicacion) return;
    var id_cronograma = $('#cronoIdUbicaciones').val();

    $.ajax({
        url: 'Controlador/Bodega/kpis/cronogramas/ubicaciones/kpi_guardarAsignacion.php',
        method: 'POST',
        data: {
            id_cronograma: id_cronograma,
            id_ubicacion: id_ubicacion,
            fecha_inicio: tr.find('.fecha-inicio').val(),
            fecha_fin: tr.find('.fecha-fin').val(),
            estado: 'A'
        },
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                tr.find('.estatus-badge').fadeOut(100).fadeIn(100);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        }
    });
});

function agregarAsignacion() {
    var id_cronograma = $('#cronoIdUbicaciones').val();
    var id_ubicacion = $('#nuevaUbicacion').val();
    var fecha_inicio = $('#nuevaUbicacionInicio').val();
    var fecha_fin = $('#nuevaUbicacionFin').val();

    if (!id_ubicacion || !fecha_inicio || !fecha_fin) {
        Swal.fire({ icon: 'warning', title: 'Campos requeridos', text: 'Seleccione ubicación y fechas' });
        return;
    }

    $.ajax({
        url: 'Controlador/Bodega/kpis/cronogramas/ubicaciones/kpi_guardarAsignacion.php',
        method: 'POST',
        data: {
            id_cronograma: id_cronograma,
            id_ubicacion: id_ubicacion,
            fecha_inicio: fecha_inicio,
            fecha_fin: fecha_fin,
            estado: 'A'
        },
        dataType: 'json',
        success: function(r) {
            if (r.status === 'ok') {
                Swal.fire({ icon: 'success', title: 'Correcto', text: r.message, timer: 1500, showConfirmButton: false });
                $('#nuevaUbicacion').val('');
                ubicacionPickerInicio.setDate(null);
                ubicacionPickerFin.setDate(null);
                cargarAsignaciones(id_cronograma);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message });
            }
        }
    });
}

function eliminarAsignacion(id) {
    Swal.fire({
        title: '¿Eliminar asignación?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'Controlador/Bodega/kpis/cronogramas/ubicaciones/kpi_eliminarAsignacion.php',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(r) {
                    if (r.status === 'ok') {
                        Swal.fire({ icon: 'success', title: 'Eliminado', text: r.message, timer: 1500, showConfirmButton: false });
                        cargarAsignaciones($('#cronoIdUbicaciones').val());
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: r.message });
                    }
                }
            });
        }
    });
}

function cambiarEstado(id, estadoActual) {
    var nuevoEstado = estadoActual === 'A' ? 'C' : 'A';
    var texto = nuevoEstado === 'C' ? 'cerrar' : 'activar';

    Swal.fire({
        title: '¿' + texto.charAt(0).toUpperCase() + texto.slice(1) + ' cronograma?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, ' + texto,
        cancelButtonText: 'Cancelar',
        confirmButtonColor: nuevoEstado === 'C' ? '#d33' : '#3085d6'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'Controlador/Bodega/kpis/cronogramas/kpi_cambiarEstadoCronograma.php',
                method: 'POST',
                data: { id: id, estado: nuevoEstado },
                dataType: 'json',
                success: function(r) {
                    if (r.status === 'ok') {
                        Swal.fire({ icon: 'success', title: 'Correcto', text: r.message, timer: 1500, showConfirmButton: false });
                        cargarTabla();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: r.message });
                    }
                }
            });
        }
    });
}
</script>
