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

    // DELETE filtrado por id_empresa
    $sql = "DELETE FROM CategoriaProducto WHERE id_Categoria = ? AND id_empresa = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $id, $id_empresa);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $respuesta['status'] = 'exito';
                $respuesta['mensaje'] = 'Categoría eliminada correctamente.';
            } else {
                $respuesta['mensaje'] = 'No se encontró la categoría o no tienes permiso.';
            }
        } else {
            // Error de Foreign Key (Productos asociados)
            $respuesta['mensaje'] = 'No se puede eliminar: Esta categoría tiene productos asociados.';
        }
        $stmt->close();
    }
    $conn->close();
}

ob_end_clean();
echo json_encode($respuesta);
?>