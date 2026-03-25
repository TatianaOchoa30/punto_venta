<?php
session_start();

// 1. SEGURIDAD DE SESIÓN REFORZADA
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION["usr_Id"]) || !isset($_SESSION["id_empresa"])) {
    session_unset();
    session_destroy();
    header("Location: ../index.php?error=login-error");
    exit();
}

$nombre_usuario = $_SESSION["usr_Name"];
$id_empresa = $_SESSION["id_empresa"]; 

// 2. MANEJO DE VISTAS Y REPORTES
$view = $_GET['view'] ?? 'inicio';
$reporte = $_GET['reporte'] ?? null;

// EXPORTAR EXCEL
if ($view === 'reportes' && isset($_GET['export']) && $_GET['export'] === 'excel') {
    if ($reporte === 'ventas_dia' && isset($_GET['fecha'])) {
        include __DIR__ . '/vistas/reporte_ventas_dia.php';
        exit();
    }
    if ($reporte === 'ventas_semanal' && isset($_GET['fecha_inicio']) && isset($_GET['fecha_fin'])) {
        include __DIR__ . '/vistas/reporte_ventas_semanal.php';
        exit();
    }
    if ($reporte === 'ventas_mes') {
        include __DIR__ . '/vistas/reporte_ventas_mensual.php';
        exit();
    }
    if ($reporte === 'general') {
        include __DIR__ . '/vistas/reporte_general.php';
        exit();
    }
}

// 3. TÍTULOS DINÁMICOS
$titulo = "Panel Principal";
switch ($view) {
    case 'ventas': $titulo = "Ventas"; break;
    case 'usuarios': $titulo = "Usuarios"; break;
    case 'productos': $titulo = "Productos"; break;
    case 'proveedores': $titulo = "Proveedores"; break;
    case 'categorias': $titulo = "Categorías"; break;
    case 'reportes':
        switch ($reporte) {
            case 'ventas_dia': $titulo = "Reporte del Día"; break;
            case 'ventas_semanal': $titulo = "Reporte Semanal"; break;
            case 'ventas_mes': $titulo = "Reporte Mensual"; break;
            case 'general': $titulo = "Reporte General"; break;
        }
        break;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    
    <?php 
    // CARGA DINÁMICA DE CSS (Destruye el caché automáticamente)
    $css_map = [
        'inicio' => 'inicio.css',
        'productos' => 'productos.css',
        'ventas' => 'ventas.css',
        'proveedores' => 'proveedores.css',
        'categorias' => 'categorias.css',
        'usuarios' => 'usuarios.css'
    ];
    if (isset($css_map[$view])) {
        echo '<link rel="stylesheet" href="' . $css_map[$view] . '?v=' . time() . '">';
    }
    
    if ($view === 'reportes') {
        if ($reporte === 'ventas_dia') echo '<link rel="stylesheet" href="reporte_ventas_dia.css?v='.time().'">';
        elseif ($reporte === 'ventas_semanal') echo '<link rel="stylesheet" href="reporte_ventas_semanal.css?v='.time().'">';
        elseif ($reporte === 'ventas_mes') echo '<link rel="stylesheet" href="reporte_ventas_mensual.css?v='.time().'">';
        elseif ($reporte === 'general') echo '<link rel="stylesheet" href="reporte_general.css?v='.time().'">';
    }
    ?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    
    <title><?php echo $titulo; ?></title>
    
    <link rel="icon" href="../css/logo.png?v=<?php echo time(); ?>" type="image/png">

    <style>
        body.dark-theme select {
            background-color: rgba(255, 255, 255, 0.05) !important;
            color: white !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
        }
        body.dark-theme select option {
            background-color: #0f172a !important; 
            color: white !important;
        }
    </style>
</head>

<body class="dashboard">

<script>
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-theme');
    }
</script>

<nav class="topbar">
    <div class="topbar-start">
        <span class="topbar-title"><?php echo $titulo; ?></span>
        <button class="menu-toggle" id="menuToggle" aria-label="Abrir menú">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>
    <div class="topbar-right">
        <button id="themeToggleDashboard" class="theme-toggle" aria-label="Cambiar tema">
            <i class="ri-sun-line" id="themeIconDashboard"></i>
        </button>
        
        <span class="welcome">Hola <?php echo htmlspecialchars($_SESSION["usr_Name"]); ?></span>
        <div class="user-info">
            <i class="ri-user-fill"></i>
        </div>
    </div>
</nav>

<div class="layout">
    <div class="sidebar menu" id="sidebar">
        <button class="sidebar-close" id="sidebarClose" aria-label="Cerrar menú">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div style="display: flex; justify-content: center; align-items: center; padding: 0 1rem 1.5rem 1rem; width: 100%; border-bottom: 1px solid rgba(100, 116, 139, 0.2); margin-bottom: 1rem;">
            <h3 style="margin: 0; font-family: var(--body-font); font-size: clamp(1.4rem, 2.5vw, 1.8rem); font-weight: 900; font-style: italic; letter-spacing: -0.05em; text-transform: uppercase; color: var(--color-7);">
                Nedimi<span style="color: #17c3a5;">POS</span>
            </h3>
        </div>
        <ul class="menu-list">
            <li class="menu-item"><a href="?view=inicio"><i class="fa-solid fa-house"></i><span>Inicio</span></a></li>
            <li class="menu-item"><a href="?view=ventas"><i class="fa-solid fa-cash-register"></i><span>Ventas</span></a></li>
            <li class="menu-item"><a href="?view=usuarios"><i class="fa-solid fa-users"></i><span>Usuarios</span></a></li>
            
            <li class="menu-item has-submenu">
                <a href="#" class="submenu-toggle">
                    <i class="fa-solid fa-warehouse"></i><span>Catálogo</span><i class="fa-solid fa-chevron-down arrow"></i>
                </a>
                <ul class="submenu">
                    <li><a href="?view=productos">Productos</a></li>
                    <li><a href="?view=proveedores">Proveedores</a></li>
                    <li><a href="?view=categorias">Categorías</a></li>
                </ul>
            </li>
            
            <li class="menu-item has-submenu">
                <a href="#" class="submenu-toggle">
                    <i class="fa-solid fa-chart-column"></i><span>Reportes</span><i class="fa-solid fa-chevron-down arrow"></i>
                </a>
                <ul class="submenu">
                    <li><a href="?view=reportes&reporte=ventas_dia">Del Día</a></li>
                    <li><a href="?view=reportes&reporte=ventas_semanal">Semanal</a></li>
                    <li><a href="?view=reportes&reporte=ventas_mes">Mensual</a></li>
                    <li><a href="?view=reportes&reporte=general">General</a></li>
                </ul>
            </li>
            
            <li class="menu-item logout">
                <a href="../include/logout.php">
                    <i class="ri-logout-box-r-line"></i><span>Cerrar sesión</span>
                </a>
            </li>
        </ul>
    </div>

    <main class="main-content">
        <?php
        $viewDir = 'vistas/';
        $allowedViews = ['inicio','usuarios','productos','proveedores','categorias','ventas','reportes'];

        if (in_array($view, $allowedViews)) {
            $viewFile = '';
            switch ($view) {
                case 'inicio': $viewFile = 'inicio.php'; break;
                case 'usuarios': $viewFile = 'usuarios.php'; break;
                case 'productos': $viewFile = 'productos.php'; break;
                case 'proveedores': $viewFile = 'proveedores.php'; break;
                case 'categorias': $viewFile = 'categorias.php'; break;
                case 'ventas': $viewFile = 'ventas.php'; break;
                case 'reportes':
                    $reportFiles = [
                        'ventas_dia' => 'reporte_ventas_dia.php',
                        'ventas_semanal' => 'reporte_ventas_semanal.php',
                        'ventas_mes' => 'reporte_ventas_mensual.php',
                        'general' => 'reporte_general.php'
                    ];
                    $viewFile = $reportFiles[$reporte] ?? null;
                    break;
            }

            if ($viewFile && file_exists($viewDir . $viewFile)) {
                include $viewDir . $viewFile;
            } else {
                echo "<h2>Error</h2><p>Vista no encontrada.</p>";
            }
        }
        ?>
    </main>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?php 
    $js_map = ['productos'=>'productos.js','ventas'=>'ventas.js','proveedores'=>'proveedores.js','categorias'=>'categorias.js','usuarios'=>'usuarios.js'];
    if (isset($js_map[$view])): 
?>
    <script src="../js/<?php echo $js_map[$view]; ?>?v=<?php echo time(); ?>"></script>
<?php endif; ?>

<script>
// Lógica de navegación y sidebar
const menuToggle = document.getElementById('menuToggle');
const sidebarClose = document.getElementById('sidebarClose');
const sidebar = document.getElementById('sidebar');

menuToggle.addEventListener('click', () => {
    document.body.classList.add('menu-open');
});

sidebarClose.addEventListener('click', () => {
    document.body.classList.remove('menu-open');
});

// DESPLEGAR SUBMENÚS (EFECTO ACORDEÓN)
document.querySelectorAll('.submenu-toggle').forEach(item => {
    item.addEventListener('click', e => {
        e.preventDefault();
        
        const parent = item.parentElement;
        const isActive = parent.classList.contains('active');

        // 1. Cerramos todos los demás submenús primero
        document.querySelectorAll('.has-submenu').forEach(menu => {
            menu.classList.remove('active');
        });

        // 2. Si el que clickeamos NO estaba abierto, lo abrimos
        if (!isActive) {
            parent.classList.add('active');
        }
    });
});

// MODO OSCURO
const themeBtn = document.getElementById('themeToggleDashboard');
themeBtn.addEventListener('click', () => {
    const isDark = document.body.classList.toggle('dark-theme');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    document.getElementById('themeIconDashboard').className = isDark ? 'ri-moon-fill' : 'ri-sun-line';
});
</script>

</body>
</html>