
 
<style>
    .main-content { margin-left: var(--sidebar-width); padding: 1.5rem; }
    .metric-card { transition: transform 0.3s ease-in-out; cursor: pointer; }
    .metric-card:hover { transform: translateY(-3px); box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important; }
    .bg-warning.text-auto { color: #212529 !important; }
    .bg-warning.text-auto .opacity-25 { opacity: 0.4 !important; }

    /* Estilos de Tabla densa (Tu estilo) */
    .table-responsive.dashboard-table table {
        font-size: 9pt !important;
        margin-bottom: 0; 
    }
    .table-responsive.dashboard-table table tr th,
    .table-responsive.dashboard-table table tr td {
            padding: 0.3rem 0.5rem !important; 
    }
    .table-hover-custom tbody tr:hover td,
    .table-hover-custom tbody tr:hover th {
        background-color: var(--hover-color);
    }
    .table-hover-custom thead.thead-primary {
        color: white;
    }

    /* Ajustes Responsivos */
    @media (max-width: 992px) {
        .sidebar { transform: translateX(-100%); }
        .main-content { margin-left: 0; }
    }
</style>

<div class="main-content">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 border-bottom">
        <h1 class="h3"><i class="bi bi-speedometer2 me-1"></i> Indicadores Clave de Custodia</h1>
        <input type="hidden" name="cargar" cargar="true" id="cargar">
    </div>

    <div id="contenido">
        <!-- Aqui se muestra todo el contenido -->
    </div>
</div>

<div id="loader">
    <!-- Carga de ajax aqui -->
</div>

<script>
$(document).ready(function(){
    const cargar = $('#cargar').val()
    $.ajax({
        method: 'POST',
        url:'Controlador/Bodega/dashboard.php',
        data: cargar,
        beforeSend: function(objeto) {
                $('#loader').html(
                    "<div style='margin-top: 10px;'><img width='28' height='28' id='carga' src='img/loading1.gif'/> Cargando informacion...</div>"
                )
        },
        success: function(data) {
                $("#contenido").html(data).fadeIn('slow');
                $("#loader").html("");
        }
    });
});
</script>