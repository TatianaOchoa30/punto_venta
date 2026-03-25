<?php
ob_start();
session_start();
header('Content-Type: application/json');

$respuesta = array('status' => 'error', 'mensaje' => '');
$id_empresa = $_SESSION['id_empresa'] ?? null;

if (!isset($_SESSION["usr_Id"]) || !$id_empresa) {
    $respuesta['mensaje'] = 'Sesión inválida o expirada.';
    echo json_encode($respuesta);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once '../include/config.php'; 

    $id = intval($_POST['id_Producto']);
    $nombre = htmlspecialchars(trim($_POST['nombre']));
    $precio = floatval($_POST['precio']);
    $precio_proveedor = floatval($_POST['precio_proveedor']); 
    $stock = floatval($_POST['stock']); // Soporta decimales para KG
    $unidad = htmlspecialchars(trim($_POST['unidad_medida']));
    $codigo = htmlspecialchars(trim($_POST['Codigo_de_barras']));
    $categoria = intval($_POST['id_Categoria']);
    $proveedor = intval($_POST['id_Proveedor']);

    if (empty($id) || empty($nombre) || empty($unidad) || empty($codigo)) {
        $respuesta['mensaje'] = 'Por favor, complete todos los campos obligatorios.';
        echo json_encode($respuesta);
        exit();
    }

    $check_sql = "SELECT id_Producto FROM producto WHERE Codigo_de_barras = ? AND id_Producto != ? AND id_empresa = ? AND estado = 1";
    $check_stmt = $conn->prepare($check_sql);
    if ($check_stmt) {
        $check_stmt->bind_param("sii", $codigo, $id, $id_empresa);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0) {
            $respuesta['mensaje'] = 'El código de barras ya pertenece a otro producto activo.';
            $check_stmt->close(); 
            $conn->close(); 
            ob_end_clean();
            echo json_encode($respuesta); 
            exit();
        }
        $check_stmt->close();
    }

    $sql = "UPDATE producto 
            SET nombre=?, Precio=?, precio_proveedor=?, stock=?, unidad_medida=?, Codigo_de_barras=?, id_Categoria=?, id_Proveedor=? 
            WHERE id_Producto=? AND id_empresa=?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param(
            "sdddssiiii",
            $nombre, $precio, $precio_proveedor, $stock, $unidad, $codigo, $categoria, $proveedor, $id, $id_empresa
        );

        if ($stmt->execute()) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = 'Producto actualizado correctamente.';
        } else {
            $respuesta['mensaje'] = 'Error al ejecutar la actualización: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $respuesta['mensaje'] = 'Error en la preparación de la consulta.';
    }
    $conn->close();
}

ob_end_clean();
echo json_encode($respuesta);
?>