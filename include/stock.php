<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$id = $data['id'] ?? null;
$id_empresa = $_SESSION['id_empresa'] ?? null;

if (!$id || !$id_empresa) {
    echo json_encode(['exito' => false, 'mensaje' => 'Datos insuficientes.']);
    exit;
}

// AQUÍ ESTABA EL ERROR: Se cambió 'Producto' a 'producto'
$sql = "SELECT stock FROM producto WHERE id_Producto = ? AND id_empresa = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['exito' => false, 'mensaje' => 'Error de consulta en la BD.']);
    exit;
}

$stmt->bind_param("ii", $id, $id_empresa);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $fila = $resultado->fetch_assoc();
    echo json_encode(['exito' => true, 'stock' => floatval($fila['stock'])]);
} else {
    echo json_encode(['exito' => false, 'mensaje' => 'Producto no encontrado en esta empresa.']);
}

$stmt->close();
$conn->close();
?>