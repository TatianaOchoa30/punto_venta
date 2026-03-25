<?php

/**
 * Verifica si un usuario existe por Nombre o Email
 * Realiza un LEFT JOIN con la tabla empresas para validar el estado del servicio
 */
function usrExists($conn, $usr_Name) {
    $sql = "SELECT u.*, e.fecha_vencimiento, e.estado_servicio 
            FROM usuarios u 
            LEFT JOIN empresas e ON u.id_empresa = e.id_empresa 
            WHERE u.usr_Name = ? OR u.usr_Email = ?;";
    
    $stmt = mysqli_stmt_init($conn);

    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ss", $usr_Name, $usr_Name);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($resultado)) {
        return $row;
    } else {
        return false;
    }
}

// Validaciones de Registro
function emptyInputSignup($name, $email, $pwd, $pwdRepeat) {
    return (empty($name) || empty($email) || empty($pwd) || empty($pwdRepeat));
}

function invalidEmail($email) {
    return !filter_var($email, FILTER_VALIDATE_EMAIL);
}

function pwdMatch($pwd, $pwdRepeat) {
    return ($pwd !== $pwdRepeat);
}

function uidExists($conn, $name, $email) {
    $sql = "SELECT * FROM usuarios WHERE usr_Name = ? OR usr_Email = ?;";
    $stmt = mysqli_stmt_init($conn);

    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ss", $name, $email);
    mysqli_stmt_execute($stmt);
    $resultData = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($resultData)) {
        return $row;
    } else {
        return false;
    }
}

// Validaciones de Login
function emptyInputLogin($username, $pwd) {
    return (empty($username) || empty($pwd));
}

/**
 * Procesa el inicio de sesión validando credenciales y estado de la empresa
 */
function loginUser($conn, $username, $pwd) {
    $user = usrExists($conn, $username);
    
    if (!$user) {
        return "Error";
    }

    if (password_verify($pwd, $user['usr_Pwd'])) {
        
        // --- VALIDACIONES DE EMPRESA Y VENCIMIENTO ---
        $hoy = date('Y-m-d');
        
        if (!empty($user['id_empresa'])) {
            // Validar si el servicio está activo
            if ($user['estado_servicio'] !== 'activo') {
                header("Location: ../../index.php?error=inactivo");
                exit();
            }
            // Validar si la suscripción expiró
            if ($hoy > $user['fecha_vencimiento']) {
                header("Location: ../../index.php?error=vencido");
                exit();
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        session_regenerate_id(true);

        // --- VARIABLES DE SESIÓN MAESTRAS ---
        $_SESSION["usr_Id"] = $user["usr_Id"];
        $_SESSION["usr_Name"] = $user["usr_Name"];
        $_SESSION["usr_Rol"] = $user["usr_Rol"];
        $_SESSION["id_empresa"] = $user["id_empresa"]; 

        header("Location: public/vistas/inicio.php"); 
        exit();
    } else {
        return "Error";
    }
}

/**
 * Crea un nuevo usuario vinculado a una empresa específica
 */
function createUser($conn, $name, $email, $pwd, $rol, $id_empresa){
    $sql = "INSERT INTO usuarios (id_empresa, usr_Name, usr_Email, usr_Pwd, usr_Rol)
            VALUES (?, ?, ?, ?, ?);";

    $stmt = mysqli_stmt_init($conn);
    if (!mysqli_stmt_prepare($stmt, $sql)) {
        return "Error en SQL";
    }

    $pwdHashed = password_hash($pwd, PASSWORD_DEFAULT);
    mysqli_stmt_bind_param($stmt, "issss", $id_empresa, $name, $email, $pwdHashed, $rol);
    
    if (mysqli_stmt_execute($stmt)){
        mysqli_stmt_close($stmt);
        return "Creado con exito";
    } else {
        return "Error al ejecutar: " . mysqli_stmt_error($stmt);
    }
}