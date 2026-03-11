<?php
ob_start();
session_start();
header('Content-Type: application/json');

$respuesta = array('status' => 'error', 'mensaje' => '');
$id_empresa = $_SESSION['id_empresa'] ?? null;

if (!isset($_SESSION["usr_Id"]) || !$id_empresa) {
    $respuesta['mensaje'] = 'Acceso denegado.';
    echo json_encode($respuesta);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    require_once '../include/config.php';

    $id = filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);

    if (!$id) {
        $respuesta['mensaje'] = 'ID no válido.';
        echo json_encode($respuesta);
        exit();
    }

    // Seguridad: Se requiere que el ID coincida y pertenezca a la empresa
    $sql = "UPDATE Producto SET estado = 0 WHERE id_Producto = ? AND id_empresa = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $id, $id_empresa);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = 'Producto eliminado correctamente.';
        } else {
            $respuesta['mensaje'] = 'No se pudo eliminar el producto o no tienes permisos.';
        }
        $stmt->close();
    } else {
        $respuesta['mensaje'] = 'Error DB.';
    }
    
    $conn->close();
}

ob_end_clean();
echo json_encode($respuesta);
?>