<?php
ob_start();
session_start();
header('Content-Type: application/json');

$respuesta = array('status' => 'error', 'mensaje' => '');
$id_empresa = $_SESSION['id_empresa'] ?? null;

if (!isset($_SESSION["usr_Id"]) || !$id_empresa) {
    $respuesta['mensaje'] = 'Sesión no válida.';
    echo json_encode($respuesta);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once '../include/config.php';

    $id = filter_var($_POST['id'], FILTER_SANITIZE_NUMBER_INT);
    $nombre = htmlspecialchars(trim($_POST['Nombre_proveedor']));
    $contacto = htmlspecialchars(trim($_POST['Contacto_proveedor']));

    if (empty($id) || empty($nombre)) {
        $respuesta['mensaje'] = 'Datos incompletos.';
        echo json_encode($respuesta);
        exit();
    }

    // Validar nombre duplicado en otros registros
    $check_sql = "SELECT id_Proveedor FROM proveedores WHERE Nombre_proveedor = ? AND id_Proveedor != ? AND id_empresa = ?";
    $check_stmt = $conn->prepare($check_sql);
    if ($check_stmt) {
        $check_stmt->bind_param("sii", $nombre, $id, $id_empresa);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) {
            $respuesta['mensaje'] = 'Ya existe otro proveedor con ese nombre.';
            $check_stmt->close(); $conn->close(); ob_end_clean();
            echo json_encode($respuesta); exit();
        }
        $check_stmt->close();
    }

    $sql = "UPDATE proveedores SET Nombre_proveedor = ?, contacto_proveedor = ? WHERE id_Proveedor = ? AND id_empresa = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssii", $nombre, $contacto, $id, $id_empresa);
        if ($stmt->execute()) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = 'Proveedor actualizado correctamente.';
        }
        $stmt->close();
    }
    $conn->close();
}
ob_end_clean();
echo json_encode($respuesta);