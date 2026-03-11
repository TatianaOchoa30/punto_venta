<?php
// ==================================================
// CONTROL DE SESIÓN Y ROL
// ==================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Bloqueo de seguridad: Validar empresa
if (!isset($_SESSION['id_empresa'])) {
    die("Error: No se ha identificado la empresa.");
}

$id_empresa = $_SESSION['id_empresa'];

// ==================================================
// CONEXIÓN + AUTOLOAD
// ==================================================
require_once dirname(__DIR__) . '/../include/config.php';
require_once dirname(__DIR__) . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ==================================================
// MES Y AÑO
// ==================================================
$mes  = $_GET['mes']  ?? date('m');
$anio = $_GET['anio'] ?? date('Y');

/* ================= CONSULTAS FILTRADAS POR EMPRESA (USANDO FOLIO) ================= */

// Consulta para el desglose detallado (Web y Excel)
$sqlVentas = "
    SELECT
        v.folio_venta, 
        v.Fecha, 
        v.horaVenta, 
        v.cliente,
        COALESCE(u.usr_Name, 'Usuario eliminado') AS usuario,
        GROUP_CONCAT(CONCAT('(', d.cantidad, p.unidad_medida, ') ', p.nombre) SEPARATOR ' | ') AS detalles_articulos,
        SUM(CASE WHEN p.unidad_medida = 'PZ' THEN d.cantidad ELSE 0 END) AS piezas,
        SUM(CASE WHEN p.unidad_medida = 'KG' THEN d.cantidad ELSE 0 END) AS kilos,
        SUM(d.subtotal) AS total,
        SUM(d.subtotal - (d.cantidad * COALESCE(d.costo_unitario, p.precio_proveedor, 0))) AS ganancia
    FROM Venta v
    LEFT JOIN usuarios u ON v.id_Usuario = u.usr_Id
    INNER JOIN DetalleVenta d ON v.id_Venta = d.id_venta
    INNER JOIN Producto p ON d.id_Producto = p.id_Producto
    WHERE MONTH(v.Fecha) = ? AND YEAR(v.Fecha) = ? AND v.id_empresa = ?
    GROUP BY v.id_Venta
    ORDER BY v.Fecha ASC, v.folio_venta ASC
";

$sqlResumen = "
    SELECT
        COUNT(DISTINCT v.id_Venta) AS totalVentas,
        COALESCE(SUM(CASE WHEN p.unidad_medida = 'PZ' THEN d.cantidad ELSE 0 END), 0) AS totalPiezas,
        COALESCE(SUM(CASE WHEN p.unidad_medida = 'KG' THEN d.cantidad ELSE 0 END), 0) AS totalKilos,
        COALESCE(SUM(d.subtotal), 0) AS totalGenerado,
        COALESCE(SUM(d.subtotal - (d.cantidad * COALESCE(d.costo_unitario, p.precio_proveedor, 0))), 0) AS gananciaNeta
    FROM Venta v
    INNER JOIN DetalleVenta d ON v.id_Venta = d.id_venta
    INNER JOIN Producto p ON d.id_Producto = p.id_Producto
    WHERE MONTH(v.Fecha) = ? AND YEAR(v.Fecha) = ? AND v.id_empresa = ?
";

// Ejecutar Resumen Financiero
$stmtResumen = $conn->prepare($sqlResumen);
$stmtResumen->bind_param("iii", $mes, $anio, $id_empresa);
$stmtResumen->execute();
$resumen = $stmtResumen->get_result()->fetch_assoc();

/* ================= EXPORTAR EXCEL ================= */

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    while (ob_get_level()) { ob_end_clean(); }
    
    $stmtExcel = $conn->prepare($sqlVentas);
    $stmtExcel->bind_param("iii", $mes, $anio, $id_empresa);
    $stmtExcel->execute();
    $resultExcel = $stmtExcel->get_result();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Reporte Mensual');

    // Cabeceras con Folio
    $sheet->fromArray(['Folio Venta','Fecha','Hora','Cliente','Usuario','Productos','PZ','KG','Total','Ganancia'], null, 'A1');

    $row = 2;
    while ($v = $resultExcel->fetch_assoc()) {
        $sheet->setCellValue("A$row", $v['folio_venta']);
        $sheet->setCellValue("B$row", date('d/m/Y', strtotime($v['Fecha'])));
        $sheet->setCellValue("C$row", $v['horaVenta']);
        $sheet->setCellValue("D$row", $v['cliente']);
        $sheet->setCellValue("E$row", $v['usuario']);
        $sheet->setCellValue("F$row", $v['detalles_articulos']);
        $sheet->setCellValue("G$row", $v['piezas']);
        $sheet->setCellValue("H$row", $v['kilos']);
        $sheet->setCellValue("I$row", $v['total']);
        $sheet->setCellValue("J$row", $v['ganancia']);
        $row++;
    }

    foreach(range('A','J') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=Ventas_Mensual_Folios_{$anio}_{$mes}.xlsx");
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// Obtener detalles para la tabla HTML
$stmtDetalle = $conn->prepare($sqlVentas);
$stmtDetalle->bind_param("iii", $mes, $anio, $id_empresa);
$stmtDetalle->execute();
$resultDetalle = $stmtDetalle->get_result();

$mesesNombres = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Mensual</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="reporte_ventas_mensual.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>

<div class="reporte-container">

    <div class="header-glass">
        <h1>Reporte de Ventas Mensual</h1>
        <p>Control por Folios de Empresa</p>
    </div>

    <form method="GET" action="dashboard.php" class="card top-controls">
        <input type="hidden" name="view" value="reportes">
        <input type="hidden" name="reporte" value="ventas_mes">

        <div class="search-container double-input">
            <div class="input-wrapper">
                <label>Mes</label>
                <select name="mes">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= ($m == $mes ? 'selected' : '') ?>><?= $mesesNombres[$m-1] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="input-wrapper" style="max-width: 120px;">
                <label>Año</label>
                <input type="number" name="anio" value="<?= $anio ?>" min="2000" max="2100">
            </div>
        </div>

        <div class="filter-actions">
            <button class="btn-primary-glass" type="submit">
                <i class="ri-bar-chart-2-line"></i> Generar
            </button>

            <button class="btn-success-glass" type="submit" name="export" value="excel">
                <i class="ri-file-excel-2-line"></i> Exportar a Excel
            </button>
        </div>
    </form>

    <p class="resultados-texto">
        Mostrando resultados de <strong style="color: #3381DF; font-weight:800;"><?= $mesesNombres[$mes-1] ?> del <?= $anio ?></strong>
    </p>

    <div class="table-container mb-4">
        <h3 class="table-title">Resumen Financiero</h3>
        <table class="tabla-resumen">
            <thead>
                <tr>
                    <th>Total ventas</th>
                    <th>Piezas (PZ)</th>
                    <th>Granel (KG)</th>
                    <th>Total Generado</th>
                    <th>Ganancia Neta</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="badge-cat"><?= $resumen['totalVentas'] ?? 0 ?></span></td>
                    <td><span class="badge-cat"><?= number_format($resumen['totalPiezas'] ?? 0, 0) ?> pz</span></td>
                    <td><span class="badge-cat"><?= number_format($resumen['totalKilos'] ?? 0, 3) ?> kg</span></td>
                    <td class="prod-precio">$<?= number_format($resumen['totalGenerado'] ?? 0, 2) ?></td>
                    <td class="ganancia-text">$<?= number_format($resumen['gananciaNeta'] ?? 0, 2) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="table-container">
        <h3 class="table-title">Desglose de Movimientos por Folio</h3>
        <table class="tabla-detalle">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Fecha/Hora</th>
                    <th>Cliente</th>
                    <th>Productos (Cant - Nombre)</th>
                    <th>PZ</th>
                    <th>KG</th>
                    <th>Total Venta</th>
                    <th>Ganancia</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultDetalle && $resultDetalle->num_rows > 0): ?>
                    <?php while ($row = $resultDetalle->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?= $row['folio_venta'] ?></strong></td>
                            <td class="hora-text">
                                <?= date('d/m/y', strtotime($row['Fecha'])) ?><br>
                                <span class="badge-hora"><?= date('H:i', strtotime($row['horaVenta'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars($row['cliente']) ?></td>
                            <td class="productos-text"><?= htmlspecialchars($row['detalles_articulos']) ?></td>
                            <td class="col-cantidad"><?= $row['piezas'] > 0 ? number_format($row['piezas'], 0) : '-' ?></td>
                            <td class="col-cantidad"><?= $row['kilos'] > 0 ? number_format($row['kilos'], 3) : '-' ?></td>
                            <td class="prod-precio">$<?= number_format($row['total'], 2) ?></td>
                            <td class="ganancia-text">$<?= number_format($row['ganancia'], 2) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty" style="text-align: center; padding: 25px;">
                            No hay ventas registradas para este periodo.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>