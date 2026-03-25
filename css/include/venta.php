<?php
header('Content-Type: application/json');
require_once 'config.php';
session_start();

$respuesta = [
    'exito' => false,
    'mensaje' => ''
];

// ==================================================
// 1. VALIDAR SESIÓN Y EMPRESA
// ==================================================
if (!isset($_SESSION["usr_Id"]) || !isset($_SESSION["id_empresa"])) {
    $respuesta['mensaje'] = 'Error 403: Sesión no válida o caducada.';
    echo json_encode($respuesta);
    exit();
}

// Leer el JSON enviado por el JS
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['tipo']) || $input['tipo'] !== 'guardar_venta') {
    $respuesta['mensaje'] = 'Tipo de operación inválido.';
    echo json_encode($respuesta);
    exit();
}

// ==================================================
// 2. RECOPILACIÓN DE DATOS
// ==================================================
$idUsuario  = $_SESSION["usr_Id"];
$idEmpresa  = $_SESSION["id_empresa"]; 
$cliente    = htmlspecialchars(trim($input['cliente'] ?? 'Cliente General'));
$total      = floatval($input['total']);
$pago       = floatval($input['pago']);
$productos  = $input['productos'] ?? [];

// Validaciones básicas
if ($pago < $total) {
    echo json_encode(['exito' => false, 'mensaje' => 'El monto pagado es insuficiente.']);
    exit();
}

if (empty($productos)) {
    echo json_encode(['exito' => false, 'mensaje' => 'No hay productos en el carrito.']);
    exit();
}

// Calcular cambio exacto
$cambio = round($pago - $total, 2);

try {
    // Iniciamos transacción para seguridad total
    $conn->begin_transaction();

    // ==================================================
    // 3. LÓGICA DE FOLIO CORRELATIVO POR EMPRESA
    // ==================================================
    $sqlFolio = "SELECT COALESCE(MAX(folio_venta), 0) + 1 AS proximo_folio FROM venta WHERE id_empresa = ?";
    $stmtF = $conn->prepare($sqlFolio);
    $stmtF->bind_param("i", $idEmpresa);
    $stmtF->execute();
    $resFolio = $stmtF->get_result()->fetch_assoc();
    $nuevoFolio = $resFolio['proximo_folio'];
    $stmtF->close();

    // ==================================================
    // 4. INSERTAR CABECERA DE LA VENTA
    // ==================================================
    $sqlVenta = "INSERT INTO venta (Fecha, horaVenta, total, cambio, id_Usuario, id_empresa, cliente, folio_venta) 
                 VALUES (CURDATE(), CURTIME(), ?, ?, ?, ?, ?, ?)";
    
    $stmtVenta = $conn->prepare($sqlVenta);
    $stmtVenta->bind_param("ddiisi", $total, $cambio, $idUsuario, $idEmpresa, $cliente, $nuevoFolio);
    
    if (!$stmtVenta->execute()) {
        throw new Exception("Error al registrar la cabecera de venta.");
    }
    
    $idVentaPrimario = $conn->insert_id; 

    // ==================================================
    // 5. PROCESAR DETALLES Y ACTUALIZAR STOCK
    // ==================================================
    
    // Preparamos las sentencias fuera del bucle para mayor eficiencia
    $stmtDetalle = $conn->prepare(
        "INSERT INTO detalleventa (id_venta, id_Producto, cantidad, PrecioUnitario, subtotal, costo_unitario) 
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmtStock = $conn->prepare(
        "SELECT stock, precio_proveedor FROM producto WHERE id_Producto = ? AND id_empresa = ?"
    );

    $stmtUpdateStock = $conn->prepare(
        "UPDATE producto SET stock = stock - ? WHERE id_Producto = ? AND id_empresa = ?"
    );

    foreach ($productos as $prod) {
        $idProd   = intval($prod['id']);
        $cantidad = floatval($prod['cantidad']); 
        $precio   = floatval($prod['precio']);
        $subtotal = floatval($prod['subtotal']);

        // A. Obtener stock actual y el "Precio de Proveedor" (Costo)
        $stmtStock->bind_param("ii", $idProd, $idEmpresa);
        $stmtStock->execute();
        $resProd = $stmtStock->get_result()->fetch_assoc();

        if (!$resProd) {
            throw new Exception("El producto ID $idProd no existe en esta empresa.");
        }
        
        if ($resProd['stock'] < $cantidad) {
            throw new Exception("Stock insuficiente para: " . ($prod['nombre'] ?? $idProd));
        }

        // IMPORTANTE: Guardamos el costo unitario BASE (lo que cuesta 1 unidad o 1 kg)
        // La matemática de ganancia se hace en el reporte: Subtotal - (cantidad * costo_unitario)
        $costoUnitario = (float)($resProd['precio_proveedor'] ?? 0);

        // B. Insertar en DetalleVenta
        $stmtDetalle->bind_param("iidddd", $idVentaPrimario, $idProd, $cantidad, $precio, $subtotal, $costoUnitario);
        if (!$stmtDetalle->execute()) {
            throw new Exception("Error al insertar detalle del producto ID $idProd.");
        }

        // C. Actualizar Stock
        $stmtUpdateStock->bind_param("dii", $cantidad, $idProd, $idEmpresa);
        if (!$stmtUpdateStock->execute()) {
            throw new Exception("Error al descontar inventario del producto ID $idProd.");
        }
    }

    $conn->commit();

    echo json_encode([
        'exito'   => true,
        'mensaje' => "Venta #$nuevoFolio registrada con éxito.",
        'idVenta' => $idVentaPrimario,
        'folio'   => $nuevoFolio,
        'cambio'  => $cambio
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode([
        'exito'   => false, 
        'mensaje' => "Error: " . $e->getMessage()
    ]);
}

$conn->close();
?>