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
    $nombre = htmlspecialchars(trim($_POST['Nombre_proveedor'] ?? ''));
    $contacto = htmlspecialchars(trim($_POST['Contacto_proveedor'] ?? ''));

    if (empty($nombre)) {
        $respuesta['mensaje'] = 'El nombre del proveedor es obligatorio.';
        echo json_encode($respuesta);
        exit();
    }

    // VALIDACIÓN: Evitar nombres duplicados en la misma empresa
    $check_sql = "SELECT id_Proveedor FROM Proveedores WHERE Nombre_proveedor = ? AND id_empresa = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if ($check_stmt) {
        $check_stmt->bind_param("si", $nombre, $id_empresa);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $respuesta['mensaje'] = 'Ya tienes un proveedor registrado con este nombre.';
            $check_stmt->close(); $conn->close(); ob_end_clean();
            echo json_encode($respuesta); exit(); 
        }
        $check_stmt->close();
    }

    // --- LÓGICA DE FOLIO POR EMPRESA ---
    $folio_sql = "SELECT COALESCE(MAX(folio_proveedor), 0) + 1 AS siguiente FROM Proveedores WHERE id_empresa = ?";
    $f_stmt = $conn->prepare($folio_sql);
    $f_stmt->bind_param("i", $id_empresa);
    $f_stmt->execute();
    $nuevo_folio = $f_stmt->get_result()->fetch_assoc()['siguiente'];
    $f_stmt->close();

    // INSERTAR
    $sql = "INSERT INTO Proveedores (Nombre_proveedor, contacto_proveedor, id_empresa, folio_proveedor) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("ssii", $nombre, $contacto, $id_empresa, $nuevo_folio);
        if ($stmt->execute()) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = "Proveedor #$nuevo_folio guardado correctamente.";
        } else {
            $respuesta['mensaje'] = 'Error al guardar: ' . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
ob_end_clean();
echo json_encode($respuesta);