<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ==================================================
// CONTROL DE SESIÓN Y CONEXIÓN
// ==================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_empresa'])) {
    die("Error: No se ha identificado la empresa.");
}

$id_empresa = $_SESSION['id_empresa'];

// Rutas de archivos
require_once dirname(__DIR__) . '/../include/config.php';
require_once dirname(__DIR__) . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ==================================================
// PARÁMETROS DE FECHA
// ==================================================
$fecha = $_GET['fecha'] ?? null;
$fechaFormateada = $fecha ? date('d/m/Y', strtotime($fecha)) : null;

// ==================================================
// LÓGICA DE EXPORTACIÓN EXCEL (POR FOLIO)
// ==================================================
if (isset($_GET['export']) && $_GET['export'] === 'excel' && $fecha) {
    while (ob_get_level()) { ob_end_clean(); }

    $sqlExcel = "
        SELECT 
            v.folio_venta, 
            v.horaVenta,
            v.cliente,
            p.nombre AS nombre_producto,
            d.cantidad,
            p.unidad_medida,
            d.PrecioUnitario,
            d.subtotal,
            (d.subtotal - (d.cantidad * COALESCE(d.costo_unitario, p.precio_proveedor, 0))) AS ganancia
        FROM venta v
        INNER JOIN detalleventa d ON v.id_Venta = d.id_venta
        INNER JOIN producto p ON d.id_Producto = p.id_Producto
        WHERE v.Fecha = ? AND v.id_empresa = ?
        ORDER BY v.folio_venta ASC, v.horaVenta ASC
    ";

    $stmtExcel = $conn->prepare($sqlExcel);
    $stmtExcel->bind_param("si", $fecha, $id_empresa);
    $stmtExcel->execute();
    $resultExcel = $stmtExcel->get_result();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Detalle Diario');

    // Cabeceras (Usamos Folio)
    $sheet->fromArray([
        'Folio Venta', 'Hora', 'Cliente', 'Producto', 'Cantidad', 'Unidad', 'Precio Unit.', 'Subtotal', 'Ganancia'
    ], null, 'A1');

    $row = 2;
    while ($v = $resultExcel->fetch_assoc()) {
        $sheet->setCellValue("A$row", $v['folio_venta']);
        $sheet->setCellValue("B$row", $v['horaVenta']);
        $sheet->setCellValue("C$row", $v['cliente']);
        $sheet->setCellValue("D$row", $v['nombre_producto']);
        $sheet->setCellValue("E$row", $v['cantidad']);
        $sheet->setCellValue("F$row", $v['unidad_medida']);
        $sheet->setCellValue("G$row", $v['PrecioUnitario']);
        $sheet->setCellValue("H$row", $v['subtotal']);
        $sheet->setCellValue("I$row", $v['ganancia']);
        $row++;
    }

    foreach(range('A','I') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=Reporte_Folios_$fecha.xlsx");
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// ==================================================
// CONSULTAS PARA VISTA WEB (RESUMEN Y DETALLE)
// ==================================================
$resumen = ['totalVentas'=>0, 'totalPiezas'=>0, 'totalKilos'=>0, 'totalGenerado'=>0, 'gananciaNeta'=>0];
$resultDetalle = null;

if ($fecha) {
    // 1. Consulta Resumen CORREGIDA
    $sqlRes = "SELECT 
                COUNT(DISTINCT v.id_Venta) AS totalVentas,
                COALESCE(SUM(CASE WHEN UPPER(p.unidad_medida) LIKE 'P%' THEN d.cantidad ELSE 0 END), 0) AS totalPiezas,
                COALESCE(SUM(CASE WHEN UPPER(p.unidad_medida) LIKE 'K%' THEN d.cantidad ELSE 0 END), 0) AS totalKilos,
                COALESCE(SUM(d.subtotal), 0) AS totalGenerado,
                COALESCE(SUM(d.subtotal - (d.cantidad * COALESCE(d.costo_unitario, p.precio_proveedor, 0))), 0) AS gananciaNeta
               FROM venta v
               INNER JOIN detalleventa d ON v.id_Venta = d.id_venta
               INNER JOIN producto p ON d.id_Producto = p.id_Producto
               WHERE v.Fecha = ? AND v.id_empresa = ?";
    
    $stR = $conn->prepare($sqlRes);
    $stR->bind_param("si", $fecha, $id_empresa);
    $stR->execute();
    $resumen = $stR->get_result()->fetch_assoc();

    // 2. Consulta Detalle para Tabla CORREGIDA
    $sqlWeb = "SELECT 
                v.folio_venta,
                v.horaVenta,
                v.cliente,
                GROUP_CONCAT(CONCAT('(', d.cantidad, ' ', p.unidad_medida, ') ', p.nombre) SEPARATOR ' | ') AS detalles,
                SUM(CASE WHEN UPPER(p.unidad_medida) LIKE 'P%' THEN d.cantidad ELSE 0 END) AS piezas,
                SUM(CASE WHEN UPPER(p.unidad_medida) LIKE 'K%' THEN d.cantidad ELSE 0 END) AS kilos,
                SUM(d.subtotal) AS total,
                SUM(d.subtotal - (d.cantidad * COALESCE(d.costo_unitario, p.precio_proveedor, 0))) AS ganancia
               FROM venta v
               INNER JOIN detalleventa d ON v.id_Venta = d.id_venta
               INNER JOIN producto p ON d.id_Producto = p.id_Producto
               WHERE v.Fecha = ? AND v.id_empresa = ?
               GROUP BY v.id_Venta
               ORDER BY v.folio_venta ASC";
               
    $stW = $conn->prepare($sqlWeb);
    $stW->bind_param("si", $fecha, $id_empresa);
    $stW->execute();
    $resultDetalle = $stW->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="reporte_ventas_dia.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>

<div class="reporte-container">
    <div class="header-glass">
        <h1>Reporte de Ventas Diarias</h1>
    </div>

    <form method="GET" action="dashboard.php" class="card top-controls">
        <input type="hidden" name="view" value="reportes">
        <input type="hidden" name="reporte" value="ventas_dia">
        <div class="search-container">
            <input type="date" name="fecha" value="<?= htmlspecialchars($fecha ?? '') ?>" required>
        </div>
        <div class="filter-actions">
            <button class="btn-primary-glass" type="submit"><i class="ri-bar-chart-2-line"></i> Generar</button>
            <button class="btn-success-glass" type="submit" name="export" value="excel" <?= !$fecha ? 'disabled' : '' ?>>
                <i class="ri-file-excel-2-line"></i> Exportar a Excel
            </button>
        </div>
    </form>

    <?php if ($fechaFormateada): ?>
        <p class="resultados-texto">Resultados del: <strong><?= $fechaFormateada ?></strong></p>

        <div class="table-container mb-4">
            <table class="tabla-resumen">
                <thead>
                    <tr>
                        <th>Ventas Totales</th>
                        <th>Piezas</th>
                        <th>Granel (KG)</th>
                        <th>Ingreso Bruto</th>
                        <th>Ganancia Estimada</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge-cat"><?= $resumen['totalVentas'] ?></span></td>
                        <td><?= number_format($resumen['totalPiezas'], 0) ?></td>
                        <td><?= number_format($resumen['totalKilos'], 3) ?> kg</td>
                        <td class="prod-precio">$<?= number_format($resumen['totalGenerado'], 2) ?></td>
                        <td class="ganancia-text">$<?= number_format($resumen['gananciaNeta'], 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <h3 class="table-title">Desglose por Folio</h3>
            <table class="tabla-detalle">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Hora</th>
                        <th>Cliente</th>
                        <th>Productos</th>
                        <th>Cant. PZ</th>
                        <th>Cant. KG</th>
                        <th>Total</th>
                        <th>Ganancia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultDetalle && $resultDetalle->num_rows > 0): ?>
                        <?php while ($row = $resultDetalle->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?= $row['folio_venta'] ?></strong></td>
                                <td class="hora-text"><?= date('H:i', strtotime($row['horaVenta'])) ?></td>
                                <td><?= htmlspecialchars($row['cliente']) ?></td>
                                <td class="productos-text"><?= htmlspecialchars($row['detalles']) ?></td>
                                <td><?= $row['piezas'] > 0 ? number_format($row['piezas'], 0) : '-' ?></td>
                                <td><?= $row['kilos'] > 0 ? number_format($row['kilos'], 3) : '-' ?></td>
                                <td class="prod-precio">$<?= number_format($row['total'], 2) ?></td>
                                <td class="ganancia-text">$<?= number_format($row['ganancia'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" style="text-align:center;">No hay registros.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>