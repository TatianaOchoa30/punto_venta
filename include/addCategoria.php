<?php
ob_start();
session_start();
header('Content-Type: application/json');

$respuesta = array('status' => 'error', 'mensaje' => '');

if (!isset($_SESSION["usr_Id"]) || !isset($_SESSION['id_empresa'])) {
    $respuesta['mensaje'] = 'Sesión no válida o empresa no identificada.';
    echo json_encode($respuesta);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once '../include/config.php';

    $id_empresa = $_SESSION['id_empresa'];
    $nombre = htmlspecialchars(trim($_POST['nombre_categorio'] ?? ''));

    if (empty($nombre)) {
        $respuesta['mensaje'] = 'El nombre de la categoría es obligatorio.';
        echo json_encode($respuesta);
        exit();
    }

    // VALIDACIÓN: Verificar duplicado en la misma empresa
    // Quita el "AND estado = 1"
    $check_sql = "SELECT id_Categoria FROM CategoriaProducto WHERE nombre_categorio = ? AND id_empresa = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if ($check_stmt) {
        $check_stmt->bind_param("si", $nombre, $id_empresa);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $respuesta['mensaje'] = 'Ya tienes una categoría con este nombre.';
            $check_stmt->close(); $conn->close(); ob_end_clean();
            echo json_encode($respuesta); exit(); 
        }
        $check_stmt->close();
    }

    // --- LÓGICA DE FOLIO POR EMPRESA ---
    $folio_sql = "SELECT COALESCE(MAX(folio_categoria), 0) + 1 AS siguiente FROM CategoriaProducto WHERE id_empresa = ?";
    $f_stmt = $conn->prepare($folio_sql);
    $f_stmt->bind_param("i", $id_empresa);
    $f_stmt->execute();
    $f_res = $f_stmt->get_result()->fetch_assoc();
    $nuevo_folio = $f_res['siguiente'];
    $f_stmt->close();
    
            
    // --- LÓGICA DE INSERCIÓN ---
    $sql = "INSERT INTO CategoriaProducto (nombre_categorio, id_empresa, folio_categoria) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("sii", $nombre, $id_empresa, $nuevo_folio);
        if ($stmt->execute()) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = 'Categoría creada correctamente (Folio #'.$nuevo_folio.').';
        } else {
            $respuesta['mensaje'] = 'Error al guardar: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $respuesta['mensaje'] = 'Error en preparación de consulta: ' . $conn->error;
    }
    $conn->close();
}

ob_end_clean();
echo json_encode($respuesta);
?>