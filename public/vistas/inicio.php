<?php
// Aseguramos que la sesión esté activa antes de intentar leerla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validamos que existan las variables para evitar los Warnings
$id_empresa = $_SESSION["id_empresa"] ?? null;
$nombre_usuario = $_SESSION["usr_Name"] ?? "Usuario";

// Si por alguna razón la sesión se perdió, redirigir al login
if (!$id_empresa) {
    header("Location: ../index.php?error=session-lost");
    exit();
}

// ============================
// CONEXIÓN
// ============================
require_once __DIR__ . '/../../include/config.php';

// FECHA ACTUAL
$hoy = date('Y-m-d');

// ============================
// VENTAS DEL DÍA (Filtrado por Empresa)
// ============================
$sqlVentasDia = "
    SELECT COALESCE(SUM(d.subtotal), 0) AS totalDia
    FROM Venta v
    INNER JOIN DetalleVenta d ON v.id_Venta = d.id_venta
    WHERE v.Fecha = ? AND v.id_empresa = ?
";
$stmt = $conn->prepare($sqlVentasDia);
$stmt->bind_param("si", $hoy, $id_empresa);
$stmt->execute();
$ventasDia = $stmt->get_result()->fetch_assoc()['totalDia'];

// ============================
// PRODUCTOS TOTALES (Filtrado por Empresa)
// ============================
$sqlProductos = "SELECT COUNT(*) AS total FROM Producto WHERE id_empresa = ?";
$stmtP = $conn->prepare($sqlProductos);
$stmtP->bind_param("i", $id_empresa);
$stmtP->execute();
$productosTotales = $stmtP->get_result()->fetch_assoc()['total'];

// ============================
// PRODUCTOS BAJOS EN STOCK (Filtrado por Empresa)
// ============================
$sqlBajoStock = "
    SELECT COUNT(*) AS total 
    FROM Producto 
    WHERE id_empresa = ? AND estado = 1
    AND (
        (unidad_medida = 'PZ' AND stock <= 10)
        OR
        (unidad_medida = 'KG' AND stock <= 0.5)
    )
";
$stmtB = $conn->prepare($sqlBajoStock);
$stmtB->bind_param("i", $id_empresa);
$stmtB->execute();
$productosBajoStock = $stmtB->get_result()->fetch_assoc()['total'];

// ============================
// USUARIOS ACTIVOS (Solo de esta Empresa)
// ============================
$sqlUsuarios = "SELECT COUNT(*) AS total FROM usuarios WHERE id_empresa = ?";
$stmtU = $conn->prepare($sqlUsuarios);
$stmtU->bind_param("i", $id_empresa);
$stmtU->execute();
$usuariosActivos = $stmtU->get_result()->fetch_assoc()['total'];

// ============================
// LISTA PRODUCTOS BAJO STOCK (Filtrado por Empresa)
// ============================
$sqlLista = "
    SELECT nombre, precio, stock, unidad_medida
    FROM Producto
    WHERE id_empresa = ? AND estado = 1
    AND (
        (unidad_medida = 'PZ' AND stock <= 10)
        OR
        (unidad_medida = 'KG' AND stock <= 0.5)
    )
    ORDER BY stock ASC
";
$stmtL = $conn->prepare($sqlLista);
$stmtL->bind_param("i", $id_empresa);
$stmtL->execute();
$listaBajoStock = $stmtL->get_result();
?>

<div class="header-glass">
    <h1>Bienvenidos al sistema, <?= htmlspecialchars($nombre_usuario) ?></h1>
    <p>Resumen de tu negocio al día de hoy.</p>
</div>

<div class="dashboard-grid">
    <div class="metric-card">
        <div class="card-icon success">
            <i class="ri-line-chart-line"></i>
        </div>
        <div class="card-content">
            <h3>Ventas del d&iacute;a</h3>
            <p class="text-success">$<?= number_format($ventasDia, 2) ?></p>
        </div>
    </div>

    <div class="metric-card">
        <div class="card-icon primary">
            <i class="ri-box-3-line"></i>
        </div>
        <div class="card-content">
            <h3>Productos Totales</h3>
            <p class="text-primary"><?= $productosTotales ?></p>
        </div>
    </div>

    <div class="metric-card">
        <div class="card-icon warning">
            <i class="ri-alert-line"></i>
        </div>
        <div class="card-content">
            <h3>Bajos en stock</h3>
            <p class="text-warning"><?= $productosBajoStock ?></p>
        </div>
    </div>

    <div class="metric-card">
        <div class="card-icon info">
            <i class="ri-user-3-line"></i>
        </div>
        <div class="card-content">
            <h3>Usuarios activos</h3>
            <p class="text-info"><?= $usuariosActivos ?></p>
        </div>
    </div>
</div>

<div class="table-container wrapper-inicio">
    <h3 class="table-title">Atenci&oacute;n: Productos con Bajo Stock</h3>

    <table id="tablaBajoStock">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Stock actual</th>
                <th>Unidad</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($listaBajoStock && $listaBajoStock->num_rows > 0): ?>
            <?php while ($row = $listaBajoStock->fetch_assoc()): ?>
                <tr>
                    <td class="prod-nombre"><?= htmlspecialchars($row['nombre']) ?></td>
                    <td class="prod-precio">$<?= number_format($row['precio'], 2) ?></td>
                    
                    <?php 
                        $esCritico = ($row['unidad_medida'] == 'PZ' && $row['stock'] <= 5) || ($row['unidad_medida'] == 'KG' && $row['stock'] <= 0.3);
                        $claseColor = $esCritico ? 'stock-critico' : 'stock-alerta';
                    ?>
                    <td class="<?= $claseColor ?>">
                        <?= $row['stock'] ?>
                    </td>
                    
                    <td><span class="badge-unidad"><?= htmlspecialchars($row['unidad_medida']) ?></span></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" class="empty" style="text-align:center; padding: 25px;">
                    <i class="ri-checkbox-circle-fill" style="color: #16a34a; font-size: 1.5rem; vertical-align: middle;"></i>
                    Todo en orden. No hay productos con bajo stock.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>