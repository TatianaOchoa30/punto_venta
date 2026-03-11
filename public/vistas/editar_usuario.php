<?php
session_start();
require_once '../../include/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_empresa = $_SESSION['id_empresa'] ?? null;
    $rol_admin = $_SESSION['usr_Rol'] ?? '';

    if (!$id_empresa || $rol_admin !== 'admin') {
        exit("ERROR_SESION");
    }

    $id     = intval($_POST['usr_Id']); 
    $nombre = trim($_POST['usr_Name']);
    $email  = trim($_POST['usr_Email']);
    $rol    = $_POST['usr_Rol'];

    // UPDATE respetando: usr_name, usr_Email, usr_Rol y la llave usr_Id
    $stmt = $conn->prepare("UPDATE usuarios SET usr_name = ?, usr_Email = ?, usr_Rol = ? WHERE usr_Id = ? AND id_empresa = ?");
    $stmt->bind_param("sssii", $nombre, $email, $rol, $id, $id_empresa);

    if ($stmt->execute()) {
        echo "OK"; 
    } else {
        echo "ERROR_DB";
    }
    $stmt->close();
}
$conn->close();
?>