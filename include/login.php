<?php
// Validamos que la petición sea POST para seguridad
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

// 1. Recoger datos y limpiar espacios
$username = trim($_POST["username"] ?? "");
$pwd = $_POST["pwd"] ?? "";

// Importante: Asegurar rutas correctas de los archivos requeridos
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// 2. Validación de campos vacíos
if (emptyInputLogin($username, $pwd) !== false) {
    header("Location: index.php?error=login-error");
    exit();
}

// 3. CONSULTA CON PREPARED STATEMENTS (MÁXIMA SEGURIDAD)
$sql = "SELECT u.*, e.fecha_vencimiento, e.estado_servicio 
        FROM usuarios u 
        INNER JOIN empresas e ON u.id_empresa = e.id_empresa 
        WHERE u.usr_Email = ? OR u.usr_Name = ?;";

$stmt = mysqli_stmt_init($conn);
if (!mysqli_stmt_prepare($stmt, $sql)) {
    header("Location: index.php?error=stmtfailed");
    exit();
}

mysqli_stmt_bind_param($stmt, "ss", $username, $username);
mysqli_stmt_execute($stmt);
$resultData = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($resultData)) {
    
    // 4. Verificar Contraseña
    if (password_verify($pwd, $row["usr_Pwd"])) {
        
        // 5. Verificar estado de la empresa
        if ($row['estado_servicio'] !== 'activo') {
            header("Location: index.php?error=inactivo");
            exit();
        }

        // 6. Verificar VENCIMIENTO
        $hoy = date('Y-m-d');
        if ($hoy > $row['fecha_vencimiento']) {
            header("Location: index.php?error=vencido");
            exit();
        }

        // 7. SI TODO ESTÁ BIEN: Iniciar Sesión
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        session_regenerate_id(true);

        $_SESSION["usr_Id"] = $row["usr_Id"];
        $_SESSION["usr_Name"] = $row["usr_Name"];
        $_SESSION["usr_Rol"] = $row["usr_Rol"];
        $_SESSION["id_empresa"] = $row["id_empresa"]; // FILTRO MAESTRO

        /* ============================================================
        CAMBIO CRÍTICO AQUÍ:
        Redirigimos al DASHBOARD, no a la vista interna.
        El Dashboard se encargará de incluir el inicio.php correctamente.
        ============================================================
        */
        header("Location: public/dashboard.php?view=inicio");
        exit();

    } else {
        header("Location: index.php?error=credential-error");
        exit();
    }
} else {
    header("Location: index.php?error=credential-error");
    exit();
}

mysqli_stmt_close($stmt);