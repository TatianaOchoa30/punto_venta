<?php
// ==================================================
// CONTROL DE SESIÓN Y SEGURIDAD
// ==================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Bloqueo de seguridad por empresa
if (!isset($_SESSION['id_empresa'])) {
    die("Error: No se ha identificado la empresa.");
}

$id_empresa = $_SESSION['id_empresa'];

// ==================================================
// CONEXIÓN Y LIBRERÍAS
// ==================================================
require_once dirname(__DIR__) . '/../include/config.php';
require_once dirname(__DIR__) . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ==================================================
// FECHAS (PERÍODO)
// ==================================================
$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin    = $_GET['fecha_fin'] ?? date('Y-m-t');

// ==================================================
// EXPORTAR A EXCEL (CON FOLIOS)
// ==================================================
if (isset($_GET['export']) && $_GET['export'] === 'excel' && $fechaInicio && $fechaFin) {

    while (ob_get_level()) { ob_end_clean(); }

    // 1. Consulta Resumen para Excel
    $sqlResumenExcel = "
        SELECT
            COUNT(DISTINCT v.id_Venta) AS pedidos,
            COALESCE(SUM(d.subtotal), 0) AS ventas_totales,
            COALESCE(SUM(d.subtotal - (d.cantidad * COALESCE(d.costo_unitario, p.precio_proveedor, 0))), 0) AS ganancia_neta
        FROM venta v
        INNER JOIN detalleventa d ON v.id_Venta = d.id_venta
        INNER JOIN producto p ON d.id_Producto = p.id_Producto
        WHERE (v.Fecha BETWEEN ? AND ?) AND v.id_empresa = ?
    ";
    $stmtExcel = $conn->prepare($sqlResumenExcel);
    $stmtExcel->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
    $stmtExcel->execute();
    $resumenExcel = $stmtExcel->get_result()->fetch_assoc();

    // 2. Consulta Top Productos para Excel
    $sqlTopExcel = "
        SELECT
            p.nombre,
            p.unidad_medida,
            COALESCE(cp.nombre_categorio, 'Sin categoría') AS categoria,
            SUM(d.cantidad) AS vendidos,
            SUM(d.subtotal) AS total
        FROM detalleventa d
        INNER JOIN producto p ON d.id_Producto = p.id_Producto
        LEFT JOIN categoriaproducto cp ON p.id_Categoria = cp.id_Categoria
        INNER JOIN venta v ON d.id_venta = v.id_Venta
        WHERE (v.Fecha BETWEEN ? AND ?) AND v.id_empresa = ?
        GROUP BY p.id_Producto
        ORDER BY vendidos DESC
        LIMIT 5
    ";
    $stmtTopExcel = $conn->prepare($sqlTopExcel);
    $stmtTopExcel->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
    $stmtTopExcel->execute();
    $topProductosExcel = $stmtTopExcel->get_result();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Reporte General');

    $sheet->setCellValue('A1', 'Reporte General de Ventas');
    $sheet->setCellValue('A3', 'Periodo:');
    $sheet->setCellValue('B3', "$fechaInicio a $fechaFin");

    $sheet->setCellValue('A5', 'Ventas Totales');
    $sheet->setCellValue('B5', number_format($resumenExcel['ventas_totales'] ?? 0, 2));

    $sheet->setCellValue('A6', 'Ganancia Neta');
    $sheet->setCellValue('B6', number_format($resumenExcel['ganancia_neta'] ?? 0, 2));

    $sheet->setCellValue('A7', 'Pedidos');
    $sheet->setCellValue('B7', $resumenExcel['pedidos'] ?? 0);

    $fila = 9;
    $sheet->setCellValue("A$fila", 'Top 5 Productos Más Vendidos');
    $fila += 2;

    $sheet->setCellValue("A$fila", 'Producto');
    $sheet->setCellValue("B$fila", 'Categoría');
    $sheet->setCellValue("C$fila", 'Vendidos');
    $sheet->setCellValue("D$fila", 'Total');
    $fila++;

    while ($row = $topProductosExcel->fetch_assoc()) {
        $sheet->setCellValue("A$fila", $row['nombre']);
        $sheet->setCellValue("B$fila", $row['categoria']);
        $sheet->setCellValue("C$fila", round($row['vendidos'], 3) . " " . $row['unidad_medida']);
        $sheet->setCellValue("D$fila", $row['total']); 
        $fila++;
    }

    foreach(range('A','D') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

    $filename = "reporte_general_{$fechaInicio}_{$fechaFin}.xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// ==================================================
// CONSULTAS PARA HTML (FILTRADAS POR EMPRESA)
// ==================================================

// 1. Resumen de Métricas
$sqlResumen = "
    SELECT 
        COALESCE(SUM(dv.subtotal),0) AS ventas_totales,
        COUNT(DISTINCT v.id_Venta) AS pedidos,
        COALESCE(SUM(dv.subtotal - (dv.cantidad * COALESCE(dv.costo_unitario, p.precio_proveedor, 0))), 0) AS ganancia_neta
    FROM venta v
    INNER JOIN detalleventa dv ON v.id_Venta = dv.id_venta
    INNER JOIN producto p ON dv.id_Producto = p.id_Producto
    WHERE (v.Fecha BETWEEN ? AND ?) AND v.id_empresa = ?
";
$stmtResumen = $conn->prepare($sqlResumen);
$stmtResumen->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
$stmtResumen->execute();
$resumen = $stmtResumen->get_result()->fetch_assoc();

$ventasTotales = $resumen['ventas_totales'] ?? 0;
$pedidos       = $resumen['pedidos'] ?? 0;
$gananciaNeta  = $resumen['ganancia_neta'] ?? 0;

// 2. Top Productos
$sqlTopProductos = "
    SELECT 
        p.nombre AS producto,
        p.unidad_medida,
        COALESCE(c.nombre_categorio, 'Sin categoría') AS categoria,
        SUM(dv.cantidad) AS vendidos,
        SUM(dv.subtotal) AS total
    FROM detalleventa dv
    INNER JOIN venta v ON dv.id_venta = v.id_Venta
    INNER JOIN producto p ON dv.id_Producto = p.id_Producto
    LEFT JOIN categoriaproducto c ON p.id_Categoria = c.id_Categoria
    WHERE (v.Fecha BETWEEN ? AND ?) AND v.id_empresa = ?
    GROUP BY p.id_Producto
    ORDER BY vendidos DESC
    LIMIT 5
";
$stmtTop = $conn->prepare($sqlTopProductos);
$stmtTop->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
$stmtTop->execute();
$topProductos = $stmtTop->get_result();

// 3. Últimos Tickets (USANDO FOLIO_VENTA)
$sqlUltimasVentas = "
    SELECT folio_venta, total, Fecha, horaVenta
    FROM venta
    WHERE id_empresa = ?
    ORDER BY Fecha DESC, horaVenta DESC
    LIMIT 5
";
$stmtUltimas = $conn->prepare($sqlUltimasVentas);
$stmtUltimas->bind_param("i", $id_empresa);
$stmtUltimas->execute();
$ultimasVentas = $stmtUltimas->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte General | Cristal</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="reporte_general.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>

<div class="reporte-container">

    <div class="header-glass">
        <h1>Reporte General Analítico</h1>
        <p>Resumen integral de métricas y rendimiento por empresa.</p>
    </div>

    <form method="GET" action="dashboard.php" class="card top-controls">
        <input type="hidden" name="view" value="reportes">
        <input type="hidden" name="reporte" value="general">

        <div class="search-container double-input">
            <div class="input-wrapper">
                <label>Desde</label>
                <input type="date" name="fecha_inicio" value="<?= htmlspecialchars($fechaInicio) ?>">
            </div>
            <div class="input-wrapper">
                <label>Hasta</label>
                <input type="date" name="fecha_fin" value="<?= htmlspecialchars($fechaFin) ?>">
            </div>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn-primary-glass">
                <i class="ri-bar-chart-2-line"></i> Generar
            </button>
            <button type="submit" name="export" value="excel" class="btn-success-glass">
                <i class="ri-file-excel-2-line"></i> Exportar a Excel
            </button>
        </div>
    </form>

    <div class="dashboard-grid">
        <div class="metric-card">
            <div class="card-icon success">
                <i class="ri-money-dollar-circle-line"></i>
            </div>
            <div class="card-content">
                <h3>Total Ventas</h3>
                <p class="text-success">$<?= number_format($ventasTotales, 2) ?></p>
            </div>
        </div>

        <div class="metric-card">
            <div class="card-icon primary">
                <i class="ri-line-chart-line"></i>
            </div>
            <div class="card-content">
                <h3>Ganancia Neta</h3>
                <p class="text-primary">$<?= number_format($gananciaNeta, 2) ?></p>
            </div>
        </div>

        <div class="metric-card">
            <div class="card-icon warning">
                <i class="ri-shopping-bag-3-line"></i>
            </div>
            <div class="card-content">
                <h3>Pedidos</h3>
                <p class="text-warning"><?= $pedidos ?></p>
            </div>
        </div>

        <div class="metric-card">
            <div class="card-icon info">
                <i class="ri-star-smile-line"></i>
            </div>
            <div class="card-content" style="text-align: center;">
                <h3>Producto Top</h3>
                <?php if ($topProductos && $topProductos->num_rows > 0): 
                    $top = $topProductos->fetch_assoc(); ?>
                    <p class="text-info" style="font-size: 1.1rem; line-height: 1.1; margin-top:5px;"><?= htmlspecialchars($top['producto']) ?></p>
                    <span class="badge-unidad" style="margin-top:5px;"><?= round($top['vendidos'], 3) ?> <small><?= $top['unidad_medida'] ?></small></span>
                <?php else: ?>
                    <p class="text-info" style="font-size: 1rem;">Sin datos</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="bottom-grid">
        <div class="table-container wrapper-top">
            <h3 class="table-title">Top 5 Productos Más Vendidos</h3>
            <table class="tabla-top">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Cantidad</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($topProductos && $topProductos->num_rows > 0): ?>
                        <?php $topProductos->data_seek(0); ?>
                        <?php while ($row = $topProductos->fetch_assoc()): ?>
                            <tr>
                                <td class="prod-nombre"><?= htmlspecialchars($row['producto']) ?></td>
                                <td><span class="badge-cat"><?= htmlspecialchars($row['categoria']) ?></span></td>
                                <td class="col-cantidad"><?= round($row['vendidos'], 3) ?> <small class="text-muted"><?= $row['unidad_medida'] ?></small></td>
                                <td class="prod-precio">$<?= number_format($row['total'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center; padding:20px;">No hay datos en este rango.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="sales-list-container">
            <h3 class="table-title">Últimos Tickets (Folios)</h3>
            <ul class="sales-list">
                <?php if ($ultimasVentas && $ultimasVentas->num_rows > 0): ?>
                    <?php while ($v = $ultimasVentas->fetch_assoc()): ?>
                        <li class="sale-item">
                            <div class="sale-left">
                                <div class="sale-icon">
                                    <i class="ri-ticket-2-fill"></i>
                                </div>
                                <div class="sale-info">
                                    <strong>#Folio <?= $v['folio_venta'] ?></strong>
                                    <span class="sale-sub"><?= date('d/m/Y', strtotime($v['Fecha'])) ?> - <?= date('H:i', strtotime($v['horaVenta'])) ?></span>
                                </div>
                            </div>
                            <div class="sale-total">
                                $<?= number_format($v['total'], 2) ?>
                            </div>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <li class="sale-item">Sin tickets recientes</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

</body>
</html>