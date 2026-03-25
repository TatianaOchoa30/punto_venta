<?php
header('Content-Type: application/json');
session_start();

$respuesta = [
    'exito' => false,
    'mensaje' => '',
    'datos_recibidos' => []
];

if (!isset($_SESSION["usr_Id"]) || !isset($_SESSION["id_empresa"])) {
    $respuesta['mensaje'] = 'Error 403 Forbidden: Sesión no válida';
    echo json_encode($respuesta);
    exit();
}

$id_empresa = $_SESSION['id_empresa']; 
define('MAX_PETICION', 2000);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respuesta['mensaje'] = 'Método no permitido';
    echo json_encode($respuesta);
    exit();
}

require_once 'config.php';
$datos = json_decode(file_get_contents('php://input'), true);
$modulo  = $datos['modulo'] ?? '';
$accion  = $datos['accion'] ?? '';
$termino = $datos['termino'] ?? '';
$id_prod = $datos['id'] ?? null; 

switch ($modulo) {
    case 'productos':
        if ($accion === 'obtener_stock') {
            if (!$id_prod) {
                $respuesta['mensaje'] = 'ID de producto no proporcionado';
                echo json_encode($respuesta);
                exit();
            }
            $sql = "SELECT stock FROM producto WHERE id_Producto = ? AND id_empresa = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $id_prod, $id_empresa);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();
            if ($res) {
                echo json_encode(['exito' => true, 'stock' => floatval($res['stock'])]);
            } else {
                echo json_encode(['exito' => false, 'mensaje' => 'Producto no encontrado']);
            }
            exit();
        }

        if ($accion === 'listar') {
            $sql = "SELECT 
                        p.id_Producto, p.folio_producto, p.nombre, p.Precio, p.precio_proveedor, p.stock, 
                        p.unidad_medida, p.Codigo_de_barras, p.id_Categoria, 
                        COALESCE(c.nombre_categorio, 'Sin categoría') AS nombre_categorio, 
                        p.id_Proveedor, COALESCE(pr.Nombre_proveedor, 'Sin proveedor') AS Nombre_proveedor
                    FROM producto p
                    LEFT JOIN categoriaproducto c ON p.id_Categoria = c.id_Categoria
                    LEFT JOIN proveedores pr ON p.id_Proveedor = pr.id_Proveedor
                    WHERE p.estado = 1 AND p.id_empresa = ?
                    ORDER BY p.id_Producto ASC
                    LIMIT " . MAX_PETICION;

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_empresa);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($fila = $result->fetch_assoc()) { $respuesta['datos_recibidos'][] = $fila; }
            $respuesta['exito'] = true;
            echo json_encode($respuesta);
            exit();
        }

        if ($accion === 'buscar') {
            $sql = "SELECT 
                        p.id_Producto, p.folio_producto, p.nombre, p.Precio, p.precio_proveedor, p.stock, 
                        p.unidad_medida, p.Codigo_de_barras, p.id_Categoria, 
                        COALESCE(c.nombre_categorio, 'Sin categoría') AS nombre_categorio, 
                        p.id_Proveedor, COALESCE(pr.Nombre_proveedor, 'Sin proveedor') AS Nombre_proveedor
                    FROM producto p
                    LEFT JOIN categoriaproducto c ON p.id_Categoria = c.id_Categoria
                    LEFT JOIN proveedores pr ON p.id_Proveedor = pr.id_Proveedor
                    WHERE p.estado = 1 AND p.id_empresa = ? 
                    AND (p.nombre LIKE ? OR p.Codigo_de_barras LIKE ?)
                    ORDER BY p.id_Producto ASC";

            $stmt = $conn->prepare($sql);
            $param = "%$termino%";
            $stmt->bind_param("iss", $id_empresa, $param, $param);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($fila = $result->fetch_assoc()) { $respuesta['datos_recibidos'][] = $fila; }
            $respuesta['exito'] = true;
            echo json_encode($respuesta);
            exit();
        }
    break;

    
/* ================= PROVEEDORES ================= */
    case 'proveedores':
        if ($accion === 'listar') {
            // AGREGAMOS folio_proveedor a la consulta
            $sql = "SELECT id_Proveedor, folio_proveedor, Nombre_proveedor, contacto_proveedor 
                    FROM proveedores 
                    WHERE id_empresa = ?
                    ORDER BY folio_proveedor ASC LIMIT " . MAX_PETICION; // Ordenamos por folio
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_empresa);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result) {
                while ($fila = $result->fetch_assoc()) {
                    $respuesta['datos_recibidos'][] = $fila;
                }
                $respuesta['exito'] = true;
            }
            echo json_encode($respuesta);
            exit();
        }

        if ($accion === 'buscar') {
            // AGREGAMOS folio_proveedor a la consulta de búsqueda también
            $sql = "SELECT id_Proveedor, folio_proveedor, Nombre_proveedor, contacto_proveedor
                    FROM proveedores
                    WHERE id_empresa = ? AND (Nombre_proveedor LIKE ? OR folio_proveedor LIKE ?)
                    ORDER BY folio_proveedor ASC";

            $stmt = $conn->prepare($sql);
            $param = "%$termino%";
            $stmt->bind_param("iss", $id_empresa, $param, $param);
            $stmt->execute();
            $result = $stmt->get_result();

            while ($fila = $result->fetch_assoc()) {
                $respuesta['datos_recibidos'][] = $fila;
            }
            $respuesta['exito'] = true;
            echo json_encode($respuesta);
            exit();
        }
    break;

    /* ================= CATEGORIAS ================= */
    /* ================= CATEGORIAS ================= */
    case 'categorias':
        if ($accion === 'listar') {
            // Quitamos el "AND estado = 1" temporalmente para verificar si es eso, 
            // o asegúrate de que tus inserts siempre graben estado = 1
            $sql = "SELECT id_Categoria, folio_categoria, nombre_categorio 
                    FROM categoriaproducto 
                    WHERE id_empresa = ? 
                    ORDER BY folio_categoria ASC";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_empresa);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $respuesta['datos_recibidos'] = []; // Limpiar array
            while ($fila = $result->fetch_assoc()) { 
                $respuesta['datos_recibidos'][] = $fila; 
            }
            $respuesta['exito'] = true;
            echo json_encode($respuesta);
            exit();
        }

        if ($accion === 'buscar') {
            // Incluimos folio_categoria también en la búsqueda para que no se rompa el renderizado
            $sql = "SELECT id_Categoria, folio_categoria, nombre_categorio
                    FROM categoriaproducto
                    WHERE id_empresa = ? AND (nombre_categorio LIKE ? OR id_Categoria LIKE ?)
                    ORDER BY folio_categoria ASC";

            $stmt = $conn->prepare($sql);
            $param = "%$termino%";
            $stmt->bind_param("iss", $id_empresa, $param, $param);
            $stmt->execute();
            $result = $stmt->get_result();

            $respuesta['datos_recibidos'] = [];
            while ($fila = $result->fetch_assoc()) {
                $respuesta['datos_recibidos'][] = $fila;
            }

            $respuesta['exito'] = true;
            echo json_encode($respuesta);
            exit();
        }
    break;

    default:
        $respuesta['mensaje'] = 'Modulo no válido';
        echo json_encode($respuesta);
        exit();
}

/* ================= FUNCIONES GENERALES ================= */

function listar($tabla, $campoOrden, $orden = "ASC", $id_empresa)
{
    global $conn, $respuesta;

    $sql = "SELECT *
            FROM $tabla
            WHERE id_empresa = ?
            ORDER BY $campoOrden $orden
            LIMIT " . MAX_PETICION;

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_empresa);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result) {
        while ($fila = $result->fetch_assoc()) {
            $respuesta['datos_recibidos'][] = $fila;
        }
        $respuesta['exito'] = true;
        $respuesta['mensaje'] = 'Datos obtenidos correctamente';
    }

    echo json_encode($respuesta);
    exit();
}