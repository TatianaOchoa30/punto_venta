<?php
session_start();
header('Content-Type: application/json');

$respuesta = array('status' => 'error', 'mensaje' => 'Error interno');
$id_empresa = $_SESSION['id_empresa'] ?? null;

if (!isset($_SESSION["usr_Id"]) || !$id_empresa) {
    echo json_encode(['status' => 'error', 'mensaje' => 'Sesión no válida.']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once '../include/config.php';

    $id = filter_var($_POST['id'], FILTER_SANITIZE_NUMBER_INT);
    $nombre = htmlspecialchars(trim($_POST['nombre_categorio']));

    if (empty($id) || empty($nombre)) {
        echo json_encode(['status' => 'error', 'mensaje' => 'Datos incompletos.']);
        exit();
    }

    // 1. Verificar duplicados
    // Busca esta sección y déjala exactamente así:
$check_sql = "SELECT id_Categoria FROM CategoriaProducto WHERE nombre_categorio = ? AND id_Categoria != ? AND id_empresa = ?";
$check_stmt = $conn->prepare($check_sql);

if ($check_stmt) {
    // Fíjate que ahora solo pasamos 3 parámetros (sii) porque quitamos el 'estado'
    $check_stmt->bind_param("sii", $nombre, $id, $id_empresa);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        $respuesta['mensaje'] = 'Ya tienes otra categoría con este nombre.';
        $check_stmt->close(); 
        // No cierres la conexión aquí todavía, solo el stmt
        echo json_encode($respuesta); 
        exit();
    }
    $check_stmt->close();
}

    // 2. Actualizar
    $sql = "UPDATE CategoriaProducto SET nombre_categorio = ? WHERE id_Categoria = ? AND id_empresa = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sii", $nombre, $id, $id_empresa);
        if ($stmt->execute()) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = 'Categoría actualizada correctamente.';
        } else {
            $respuesta['mensaje'] = 'Error al actualizar en la base de datos.';
        }
        $stmt->close();
    }
    $conn->close();
}

echo json_encode($respuesta);
exit();