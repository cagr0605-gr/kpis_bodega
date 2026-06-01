<?php
/**
 * index2.php - Punto de entrada principal
 * Sistema de navegación para el módulo KPIs de Bodega
 */

// Incluir conexión a base de datos
require_once __DIR__ . '/Config/db_pruebas.php';

// Obtener la vista solicitada
$view = $_GET['view'] ?? '';

// Mapa de vistas permitidas para seguridad
$allowed_views = [
    'Vista/Bodega/kpis/cronogramas/kpi_cronograma',
    'Vista/Bodega/kpis/ubicaciones/kpi_ubicaciones',
    'Vista/Bodega/kpis/inventario/kpi_inventario',
    'Vista/indicadores/Bodega/kpi_indicadores_bodega',
    'Vista/indicadores/Bodega/kpi_indicadores_general',
];

// Sanitizar: solo permitir vistas del mapa
$base_view = $view;
$is_allowed = in_array($base_view, $allowed_views);

$view_file = '';
if ($is_allowed) {
    $view_file = __DIR__ . '/' . $base_view . '.php';
}

// Título de la página según la vista
$page_title = 'Dashboard - KPIs';
$page_subtitle = 'Módulo de Indicadores';
switch ($base_view) {
    case 'Vista/Bodega/kpis/cronogramas/kpi_cronograma':
        $page_title = 'Cronogramas';
        $page_subtitle = 'Gestión de cronogramas de inventario';
        break;
    case 'Vista/Bodega/kpis/ubicaciones/kpi_ubicaciones':
        $page_title = 'Ubicaciones';
        $page_subtitle = 'Catálogo de ubicaciones de bodega';
        break;
    case 'Vista/Bodega/kpis/inventario/kpi_inventario':
        $page_title = 'Inventario Cíclico';
        $page_subtitle = 'Conteo de inventario por ubicación';
        break;
    case 'Vista/indicadores/Bodega/kpi_indicadores_bodega':
        $page_title = 'Dashboard Bodega';
        $page_subtitle = 'Panel de indicadores para personal de bodega';
        break;
    case 'Vista/indicadores/Bodega/kpi_indicadores_general':
        $page_title = 'Indicadores General';
        $page_subtitle = 'Análisis de indicadores para todas las áreas';
        break;
}

// Determinar elemento activo del navbar
$nav_active = '';
if (strpos($base_view, 'cronogramas') !== false) $nav_active = 'cronogramas';
elseif (strpos($base_view, 'ubicaciones') !== false) $nav_active = 'ubicaciones';
elseif (strpos($base_view, 'inventario') !== false) $nav_active = 'inventario';
elseif (strpos($base_view, 'indicadores_bodega') !== false) $nav_active = 'indicadores_bodega';
elseif (strpos($base_view, 'indicadores_general') !== false) $nav_active = 'indicadores_general';
$is_home = empty($view);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - KPIs Bodega</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <style>
        :root {
            --navbar-height: 60px;
            --primary-dark: #0b2b4f;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            padding-top: var(--navbar-height);
        }

        /* ===== NAVBAR ===== */
        .navbar-kpis {
            background: linear-gradient(135deg, #0b2b4f 0%, #1a4a7a 100%);
            box-shadow: 0 2px 12px rgba(0,0,0,0.15);
            min-height: var(--navbar-height);
            padding: 0 1rem;
        }

        .navbar-kpis .navbar-brand {
            font-weight: 700;
            color: #fff;
            font-size: 1.15rem;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.5rem 0;
        }

        .navbar-kpis .navbar-brand .brand-icon {
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.15);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .navbar-kpis .navbar-brand small {
            font-weight: 400;
            opacity: 0.6;
            font-size: 0.65rem;
            display: block;
            line-height: 1;
        }

        .navbar-kpis .navbar-nav .nav-link {
            color: rgba(255,255,255,0.75);
            font-weight: 500;
            font-size: 0.88rem;
            padding: 0.6rem 1rem;
            border-radius: 6px;
            transition: all 0.2s ease;
            margin: 0 2px;
        }

        .navbar-kpis .navbar-nav .nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,0.1);
        }

        .navbar-kpis .navbar-nav .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.18);
        }

        .navbar-kpis .navbar-nav .nav-link i {
            width: 20px;
            text-align: center;
            margin-right: 6px;
        }

        .navbar-kpis .navbar-text {
            color: rgba(255,255,255,0.6);
            font-size: 0.8rem;
        }

        .navbar-kpis .navbar-text .badge-date {
            background: rgba(255,255,255,0.12);
            color: #fff;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        /* ===== WELCOME / DASHBOARD ===== */
        .welcome-card {
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            cursor: pointer;
        }

        .welcome-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }

        .welcome-card .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin: 0 auto 1rem;
        }

        .welcome-card .card-title {
            font-size: 1.05rem;
            font-weight: 600;
        }

        .welcome-card .card-text {
            font-size: 0.85rem;
            color: #6c757d;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            padding: 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            background: #fff;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-header h4 {
            margin: 0;
            font-weight: 600;
            color: #212529;
        }

        .page-header .page-subtitle {
            font-size: 0.8rem;
            color: #6c757d;
            margin: 0;
        }

        .page-header .db-status {
            font-size: 0.78rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 576px) {
            .main-content {
                padding: 0.75rem;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .welcome-card .card-icon {
                width: 48px;
                height: 48px;
                font-size: 1.2rem;
            }
        }

        /* ===== SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(0,0,0,0.15);
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0,0,0,0.25);
        }
    </style>
</head>
<body>

    <!-- ===== NAVBAR SUPERIOR ===== -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-kpis fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index2.php">
                <div class="brand-icon">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <div>
                    KPIs Bodega
                    <small>Sistema de Indicadores</small>
                </div>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $is_home ? 'active' : ''; ?>" href="index2.php">
                            <i class="fa-solid fa-gauge-high"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $nav_active === 'cronogramas' ? 'active' : ''; ?>" href="index2.php?view=Vista/Bodega/kpis/cronogramas/kpi_cronograma">
                            <i class="fa-regular fa-calendar"></i> Cronogramas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $nav_active === 'ubicaciones' ? 'active' : ''; ?>" href="index2.php?view=Vista/Bodega/kpis/ubicaciones/kpi_ubicaciones">
                            <i class="fa-solid fa-location-dot"></i> Ubicaciones
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo in_array($nav_active, ['indicadores_bodega', 'indicadores_general']) ? 'active' : ''; ?>" href="#" id="indicadoresDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-chart-simple"></i> Indicadores
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="indicadoresDropdown" style="background:#1a4a7a; border: 1px solid rgba(255,255,255,0.1);">
                            <li>
                                <a class="dropdown-item <?php echo $nav_active === 'indicadores_bodega' ? 'active' : ''; ?>" href="index2.php?view=Vista/indicadores/Bodega/kpi_indicadores_bodega" style="color:rgba(255,255,255,0.85);">
                                    <i class="fa-solid fa-warehouse me-2"></i> Dashboard Bodega
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?php echo $nav_active === 'indicadores_general' ? 'active' : ''; ?>" href="index2.php?view=Vista/indicadores/Bodega/kpi_indicadores_general" style="color:rgba(255,255,255,0.85);">
                                    <i class="fa-solid fa-chart-pie me-2"></i> Vista General
                                </a>
                            </li>
                        </ul>
                    </li>
                    <?php if ($nav_active === 'inventario'): ?>
                    <li class="nav-item">
                        <a class="nav-link active" href="javascript:void(0)">
                            <i class="fa-solid fa-boxes-stacked"></i> Inventario
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>

                <span class="navbar-text d-none d-md-flex align-items-center gap-2">
                    <span class="badge-date">
                        <i class="fa-regular fa-calendar me-1"></i>
                        <?php echo strtoupper(date('d M Y')); ?>
                    </span>
                    <?php if (isset($PDOconnection)): ?>
                        <span class="badge-date" style="background:rgba(40,167,69,0.2);color:#75e08a;">
                            <i class="fa-solid fa-circle-check me-1"></i> BD Conectada
                        </span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </nav>

    <!-- ===== MAIN CONTENT ===== -->
    <main class="main-content">

        

        <!-- ===== CONTENIDO ===== -->
        <?php if (empty($view)): ?>

            <!-- Página de bienvenida / Dashboard -->
            <div class="row g-4">

                <div class="col-md-3">
                    <a href="index2.php?view=Vista/Bodega/kpis/cronogramas/kpi_cronograma" class="text-decoration-none">
                        <div class="card welcome-card h-100">
                            <div class="card-body text-center p-4">
                                <div class="card-icon bg-primary bg-opacity-10 text-primary">
                                    <i class="fa-regular fa-calendar"></i>
                                </div>
                                <h5 class="card-title">Cronogramas</h5>
                                <p class="card-text">Gestione los cronogramas de inventario por año, con fechas y asignación de ubicaciones.</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="index2.php?view=Vista/Bodega/kpis/ubicaciones/kpi_ubicaciones" class="text-decoration-none">
                        <div class="card welcome-card h-100">
                            <div class="card-body text-center p-4">
                                <div class="card-icon bg-success bg-opacity-10 text-success">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <h5 class="card-title">Ubicaciones</h5>
                                <p class="card-text">Administre el catálogo de ubicaciones físicas.</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="index2.php?view=Vista/Bodega/kpis/cronogramas/kpi_cronograma" class="text-decoration-none">
                        <div class="card welcome-card h-100">
                            <div class="card-body text-center p-4">
                                <div class="card-icon bg-info bg-opacity-10 text-info">
                                    <i class="fa-solid fa-boxes-stacked"></i>
                                </div>
                                <h5 class="card-title">Inventario</h5>
                                <p class="card-text">Realice inventarios cíclicos con carga de Excel.</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="index2.php?view=Vista/indicadores/Bodega/kpi_indicadores_bodega" class="text-decoration-none">
                        <div class="card welcome-card h-100">
                            <div class="card-body text-center p-4">
                                <div class="card-icon bg-warning bg-opacity-10 text-warning">
                                    <i class="fa-solid fa-chart-simple"></i>
                                </div>
                                <h5 class="card-title">Indicadores</h5>
                                <p class="card-text">Dashboard de indicadores y análisis para todas las áreas.</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12">
                    <div class="p-4 bg-white rounded-4 shadow-sm border-0">
                        <h6 class="fw-bold mb-3">
                            <i class="fa-solid fa-database text-success me-2"></i>
                            Estado de la Conexión
                        </h6>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <?php if (isset($PDOconnection)): ?>
                                <span class="badge bg-success fs-6 px-3 py-2">
                                    <i class="fa-solid fa-circle-check me-1"></i> Conectado
                                </span>
                                <span class="text-muted small">
                                    <i class="fa-solid fa-server me-1"></i> 
                                    Base: <strong>pruebas</strong> &middot; Servidor: <strong>localhost</strong>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger fs-6 px-3 py-2">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> Desconectado
                                </span>
                                <span class="text-muted small">Verifique que MySQL esté corriendo en XAMPP</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($view_file && file_exists($view_file)): ?>
            <!-- Cargar la vista solicitada -->
            <?php include $view_file; ?>
        <?php else: ?>
            <!-- Vista no encontrada -->
            <div class="text-center py-5">
                <i class="fa-solid fa-triangle-exclamation text-warning" style="font-size: 4rem;"></i>
                <h4 class="mt-3 fw-bold">Vista no encontrada</h4>
                <p class="text-muted">La vista solicitada <code><?php echo htmlspecialchars($view); ?></code> no existe o no está permitida.</p>
                <a href="index2.php" class="btn btn-primary mt-2">
                    <i class="fa-solid fa-house me-1"></i> Volver al inicio
                </a>
            </div>
        <?php endif; ?>

    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
