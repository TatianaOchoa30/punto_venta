<?php
// ==================================================
// CONTROL DE SESIÓN Y SEGURIDAD
// ==================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
// FECHAS
// ==================================================
$fechaInicio = $_GET['fecha_inicio'] ?? null;
$fechaFin    = $_GET['fecha_fin'] ?? null;

// ==================================================
// CONSULTA BASE (Filtrada por Empresa y usando Folio)
// ==================================================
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
    WHERE (v.Fecha BETWEEN ? AND ?) AND v.id_empresa = ?
    GROUP BY v.id_Venta
    ORDER BY v.Fecha ASC, v.folio_venta ASC
";

// ==================================================
// EXPORTAR EXCEL (CON FOLIOS)
// ==================================================
if (isset($_GET['export']) && $_GET['export'] === 'excel' && $fechaInicio && $fechaFin) {
    while (ob_get_level()) { ob_end_clean(); }
    
    $stmtExcel = $conn->prepare($sqlVentas);
    $stmtExcel->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
    $stmtExcel->execute();
    $resultExcel = $stmtExcel->get_result();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Reporte Semanal');

    // Cabeceras
    $sheet->fromArray(['Folio Venta','Fecha','Hora','Cliente','Usuario','Detalle Productos','Cant. PZ','Cant. KG','Total','Ganancia'], null, 'A1');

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
    header("Content-Disposition: attachment; filename=Reporte_Semanal_Folios_$fechaInicio.xlsx");
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// ==================================================
// RESUMEN FINANCIERO
// ==================================================
$resumen = ['totalVentas'=>0, 'totalPiezas'=>0, 'totalKilos'=>0, 'totalGenerado'=>0, 'gananciaNeta'=>0];
$resultDetalle = null;

if ($fechaInicio && $fechaFin) {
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
        WHERE (v.Fecha BETWEEN ? AND ?) AND v.id_empresa = ?
    ";

    $stmtResumen = $conn->prepare($sqlResumen);
    $stmtResumen->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
    $stmtResumen->execute();
    $resumen = $stmtResumen->get_result()->fetch_assoc();

    $stmtDetalle = $conn->prepare($sqlVentas);
    $stmtDetalle->bind_param("ssi", $fechaInicio, $fechaFin, $id_empresa);
    $stmtDetalle->execute();
    $resultDetalle = $stmtDetalle->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="reporte_ventas_semanal.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>

<div class="reporte-container">
    <div class="header-glass">
        <h1>Reporte de Ventas Semanal</h1>
        <p>Filtrado por folios de empresa</p>
    </div>

    <form method="GET" action="dashboard.php" class="card top-controls">
        <input type="hidden" name="view" value="reportes">
        <input type="hidden" name="reporte" value="ventas_semanal">

        <div class="search-container double-input">
            <div class="input-wrapper">
                <label>Desde</label>
                <input type="date" name="fecha_inicio" id="fecha_inicio" required value="<?= htmlspecialchars($fechaInicio ?? '') ?>">
            </div>
            <div class="input-wrapper">
                <label>Hasta</label>
                <input type="date" name="fecha_fin" id="fecha_fin" readonly value="<?= htmlspecialchars($fechaFin ?? '') ?>" class="input-readonly">
            </div>
        </div>

        <div class="filter-actions">
            <button class="btn-primary-glass" type="submit"><i class="ri-bar-chart-2-line"></i> Generar</button>
            <button class="btn-success-glass" type="submit" name="export" value="excel" <?= !$fechaInicio ? 'disabled' : '' ?>>
                <i class="ri-file-excel-2-line"></i> Exportar a Excel
            </button>
        </div>
    </form>

    <?php if ($fechaInicio && $fechaFin): ?>
        <div class="table-container mb-4">
            <table class="tabla-resumen">
                <thead>
                    <tr>
                        <th>Ventas</th>
                        <th>Piezas</th>
                        <th>Kilos</th>
                        <th>Ingreso Total</th>
                        <th>Ganancia Neta</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge-cat"><?= $resumen['totalVentas'] ?></span></td>
                        <td><?= number_format($resumen['totalPiezas'], 0) ?> pz</td>
                        <td><?= number_format($resumen['totalKilos'], 3) ?> kg</td>
                        <td class="prod-precio">$<?= number_format($resumen['totalGenerado'], 2) ?></td>
                        <td class="ganancia-text">$<?= number_format($resumen['gananciaNeta'], 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <h3 class="table-title">Desglose Semanal por Folio</h3>
            <table class="tabla-detalle">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Fecha/Hora</th>
                        <th>Cliente</th>
                        <th>Detalle</th>
                        <th>PZ</th>
                        <th>KG</th>
                        <th>Total</th>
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
                                <td><?= number_format($row['piezas'], 0) ?></td>
                                <td><?= number_format($row['kilos'], 3) ?></td>
                                <td class="prod-precio">$<?= number_format($row['total'], 2) ?></td>
                                <td class="ganancia-text">$<?= number_format($row['ganancia'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" style="text-align:center;">Sin movimientos.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('fecha_inicio').addEventListener('change', function() {
    if(this.value) {
        let fInicio = new Date(this.value + "T00:00:00"); 
        fInicio.setDate(fInicio.getDate() + 6);
        let y = fInicio.getFullYear();
        let m = String(fInicio.getMonth() + 1).padStart(2, '0');
        let d = String(fInicio.getDate()).padStart(2, '0');
        document.getElementById('fecha_fin').value = `${y}-${m}-${d}`;
    }
});
</script>
</body>
</html>