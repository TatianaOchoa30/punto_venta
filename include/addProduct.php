<?php
ob_start();
session_start();
header('Content-Type: application/json');

$respuesta = array('status' => 'error', 'mensaje' => '');

// Validar sesión y empresa
if (!isset($_SESSION["usr_Id"]) || !isset($_SESSION['id_empresa'])) {
    $respuesta['mensaje'] = 'Sesión inválida o empresa no identificada';
    echo json_encode($respuesta);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_once '../include/config.php';

    $id_empresa = $_SESSION['id_empresa'];
    $nombre = htmlspecialchars(trim($_POST['nombre']));
    $precio = floatval($_POST['precio']); 
    $precio_proveedor = floatval($_POST['precio_proveedor']); 
    $stock = floatval($_POST['stock']); // Soporta decimales para KG
    $unidad = htmlspecialchars(trim($_POST['unidad_medida']));
    $codigo = htmlspecialchars(trim($_POST['Codigo_de_barras']));
    $categoria = intval($_POST['id_Categoria']);
    $proveedor = intval($_POST['id_Proveedor']);

    if (empty($nombre) || empty($codigo) || empty($unidad)) {
        $respuesta['mensaje'] = 'Faltan datos obligatorios.';
        echo json_encode($respuesta);
        exit();
    }

    // Verificar si el código de barras ya existe EN ESTA EMPRESA
    $check_sql = "SELECT id_Producto FROM Producto WHERE Codigo_de_barras = ? AND id_empresa = ? AND estado = 1";
    $check_stmt = $conn->prepare($check_sql);
    
    if ($check_stmt) {
        $check_stmt->bind_param("si", $codigo, $id_empresa);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $respuesta['mensaje'] = 'El código de barras ya existe en tu inventario.';
            $check_stmt->close();
            $conn->close();
            ob_end_clean();
            echo json_encode($respuesta);
            exit(); 
        }
        $check_stmt->close();
    }

    // --- LÓGICA DE FOLIO PERSONALIZADO POR EMPRESA ---
    $folio_sql = "SELECT COALESCE(MAX(folio_producto), 0) + 1 AS siguiente FROM Producto WHERE id_empresa = ?";
    $f_stmt = $conn->prepare($folio_sql);
    $f_stmt->bind_param("i", $id_empresa);
    $f_stmt->execute();
    $f_res = $f_stmt->get_result()->fetch_assoc();
    $nuevo_folio = $f_res['siguiente'];
    $f_stmt->close();

    // Insertar incluyendo id_empresa y folio_producto
    $sql = "INSERT INTO Producto (nombre, Precio, precio_proveedor, stock, unidad_medida, Codigo_de_barras, id_Categoria, id_Proveedor, id_empresa, folio_producto, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        // "sdddssiiii" -> s(nombre), d(precio), d(proveedor), d(stock), s(unidad), s(codigo), i(cat), i(prov), i(empresa), i(folio)
        $stmt->bind_param("sdddssiiii", $nombre, $precio, $precio_proveedor, $stock, $unidad, $codigo, $categoria, $proveedor, $id_empresa, $nuevo_folio);
        
        if ($stmt->execute()) {
            $respuesta['status'] = 'exito';
            $respuesta['mensaje'] = 'Producto agregado correctamente (Folio #' . $nuevo_folio . ').';
        } else {
            $respuesta['mensaje'] = 'Error al guardar: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $respuesta['mensaje'] = 'Error en la preparación de la base de datos.';
    }
    $conn->close();
}

ob_end_clean();
echo json_encode($respuesta);
?>