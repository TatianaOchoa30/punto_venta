<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../include/config.php';

$id_empresa = $_SESSION['id_empresa'] ?? null;

// 🔐 1. Validar que sea admin
if (!isset($_SESSION['usr_Rol']) || $_SESSION['usr_Rol'] !== 'admin' || !$id_empresa) {
    echo "Error";
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $mi_id_sesion = intval($_SESSION['usr_Id']);

    // 🛡️ 2. No permitir auto eliminación
    if ($id === $mi_id_sesion) {
        echo "SELF_DELETE_BLOCK";
        exit();
    }

    // 🛡️ 3. Contar admins actuales SOLO DE ESTA EMPRESA
    $stmtCount = $conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE usr_Rol = 'admin' AND id_empresa = ?");
    $stmtCount->bind_param("i", $id_empresa);
    $stmtCount->execute();
    $totalAdmins = $stmtCount->get_result()->fetch_assoc()['total'];
    $stmtCount->close();

    // Obtener rol del usuario a eliminar (validando empresa)
    $stmtUser = $conn->prepare("SELECT usr_Rol FROM usuarios WHERE usr_Id = ? AND id_empresa = ?");
    $stmtUser->bind_param("ii", $id, $id_empresa);
    $stmtUser->execute();
    $userRow = $stmtUser->get_result()->fetch_assoc();
    $stmtUser->close();

    // Si es admin y es el último de SU empresa
    if ($userRow && $userRow['usr_Rol'] === 'admin' && $totalAdmins <= 1) {
        echo "LAST_ADMIN";
        exit();
    }

    // --- Proceder al borrado blindado ---
    $stmtDelete = $conn->prepare("DELETE FROM usuarios WHERE usr_Id = ? AND id_empresa = ?");
    $stmtDelete->bind_param("ii", $id, $id_empresa);

    if ($stmtDelete->execute()) {
        echo "OK";
    } else {
        echo "Error";
    }
    $stmtDelete->close();
} else {
    echo "Error";
}
$conn->close();
?>