<?php
header('Content-Type: application/json');
require_once 'config.php';
session_start();

// 1. VALIDAR AUTORIZACIÓN
if (!isset($_SESSION["id_empresa"])) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Acceso denegado: Sesión expirada"
    ]);
    exit();
}

$id_empresa = $_SESSION['id_empresa'];
$input = json_decode(file_get_contents('php://input'), true);

// 2. VALIDAR PARÁMETROS DE ENTRADA
if (!isset($input['id']) || empty($input['id'])) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "ID de producto no especificado"
    ]);
    exit();
}

$idProducto = intval($input['id']);

// 3. CONSULTA DE STOCK FILTRADA POR EMPRESA
// Garantiza que un usuario no pueda ver stock de productos de otra empresa
try {
    $sql = "SELECT stock FROM Producto WHERE id_Producto = ? AND id_empresa = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $idProducto, $id_empresa);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result) {
        echo json_encode([
            "exito" => true,
            "stock" => floatval($result['stock']) // floatval permite manejar decimales (KG)
        ]);
    } else {
        echo json_encode([
            "exito" => false,
            "mensaje" => "El producto no pertenece a su inventario"
        ]);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Error interno del servidor"
    ]);
}

$conn->close();