<?php
session_start();
require_once '../../include/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_empresa = $_SESSION['id_empresa'] ?? null;
    $rol_admin = $_SESSION['usr_Rol'] ?? '';

    if (!$id_empresa || $rol_admin !== 'admin') {
        exit("ERROR_SESION");
    }

    $id     = intval($_POST['edit_usr_id'] ?? $_POST['usr_Id'] ?? $_POST['id'] ?? 0); 
    $nombre = trim($_POST['edit_usr_name'] ?? $_POST['usr_Name'] ?? '');
    $email  = trim($_POST['edit_usr_email'] ?? $_POST['usr_Email'] ?? '');
    $rol    = trim($_POST['edit_usr_rol'] ?? $_POST['usr_Rol'] ?? '');

    if ($id === 0 || $nombre === '' || $email === '') {
        exit("Datos incompletos. Por favor, llena todos los campos obligatorios.");
    }

    try {
        // 1. Validar que el nuevo correo no le pertenezca ya a OTRO usuario
        $check = $conn->prepare("SELECT usr_Id FROM usuarios WHERE usr_Email = ? AND usr_Id != ? AND id_empresa = ?");
        $check->bind_param("sii", $email, $id, $id_empresa);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $check->close();
            exit("Este correo electrónico ya le pertenece a otro usuario. Elige uno diferente.");
        }
        $check->close();

        // 2. Ejecutar la actualización
        $sql = "UPDATE usuarios SET usr_Name = ?, usr_Email = ?, usr_Rol = ? WHERE usr_Id = ? AND id_empresa = ?";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Fallo en la preparación de la consulta: " . $conn->error);
        }
        
        $stmt->bind_param("sssii", $nombre, $email, $rol, $id, $id_empresa);

        if ($stmt->execute()) {
            echo "OK"; 
        } else {
            throw new Exception("Error al ejecutar: " . $stmt->error);
        }
        
        $stmt->close();

    } catch (Exception $e) {
        // 3. EL TRUCO: Guardamos el error real de SQL en el servidor (para que lo veas tú si lo necesitas)
        error_log("NEDIMIPOS Error SQL (editar_usuario.php): " . $e->getMessage());
        
        // Y le enviamos a la pantalla del cliente un mensaje 100% amigable y profesional
        echo "Ocurrió un problema técnico al intentar guardar. Por favor, inténtalo de nuevo o contacta a soporte.";
    }
}

if (isset($conn)) {
    $conn->close();
}
?>