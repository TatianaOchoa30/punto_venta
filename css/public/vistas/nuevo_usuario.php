<?php
session_start();
require_once '../../include/config.php';

$id_empresa = $_SESSION['id_empresa'] ?? null;
$rol_admin = $_SESSION['usr_Rol'] ?? '';

if (!$id_empresa || $rol_admin !== 'admin') {
    exit('ERROR_PERMISOS');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('ERROR_METHOD');
}

$nombre = trim($_POST['usr_Name'] ?? '');
$email  = trim($_POST['usr_Email'] ?? '');
$rol    = $_POST['usr_Rol'] ?? 'user';
$pwd    = $_POST['usr_Pwd'] ?? '';

if (!$nombre || !$email || !$rol || !$pwd) {
    exit('ERROR_CAMPOS_VACIOS');
}

// Validación de contraseña
if (strlen($pwd) < 8 || !preg_match('/[A-Z]/', $pwd) || !preg_match('/\d/', $pwd)) {
    exit("ERROR_PASSWORD|La contraseña debe tener 8 caracteres, una mayúscula y un número.");
}

$pwdHash = password_hash($pwd, PASSWORD_DEFAULT);

// Verificar si el correo ya existe
$stmtCheck = $conn->prepare("SELECT usr_Id FROM usuarios WHERE usr_Email = ? AND id_empresa = ?");
$stmtCheck->bind_param("si", $email, $id_empresa);
$stmtCheck->execute();
    if ($stmtCheck->get_result()->num_rows > 0) {
        echo 'ERROR_EMAIL|Este correo ya está registrado, por favor prueba con uno nuevo.';
    exit();
}

// Lógica de Folio: Obtener el máximo folio actual de la empresa y sumar 1
$stmtFolio = $conn->prepare("SELECT MAX(folio_usuario) as max_folio FROM usuarios WHERE id_empresa = ?");
$stmtFolio->bind_param("i", $id_empresa);
$stmtFolio->execute();
$resFolio = $stmtFolio->get_result()->fetch_assoc();
$nuevo_folio = ($resFolio['max_folio']) ? $resFolio['max_folio'] + 1 : 1;

// INSERT con nombres exactos: usr_name, usr_Email, usr_Pwd, usr_Rol, folio_usuario, id_empresa
$stmt = $conn->prepare("INSERT INTO usuarios (usr_name, usr_Email, usr_Pwd, usr_Rol, folio_usuario, id_empresa) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssii", $nombre, $email, $pwdHash, $rol, $nuevo_folio, $id_empresa);

if ($stmt->execute()) {
    echo 'OK';
} else {
    echo 'ERROR_DB: ' . $conn->error;
}
$stmt->close();
$conn->close();
?>