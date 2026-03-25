<?php

if (isset($_POST["submit"])) {
    
    // Capturamos Nombre, Email y Contraseñas
    $name = $_POST["name"];
    $email = $_POST["email"];
    $pwd = $_POST["pwd"];
    $pwdRepeat = $_POST["pwdrepeat"];
    $rol = "usuario";

    require_once 'config.php';
    require_once 'functions.php';

    // --- VALIDACIONES ---

    // 1. ¿Hay campos vacíos?
    if (emptyInputSignup($name, $email, $pwd, $pwdRepeat) !== false) {
        header("location: ../signup.php?error=emptyinput");
        exit();
    }

    // 2. ¿El email es válido?
    if (invalidEmail($email) !== false) {
        header("location: ../signup.php?error=invalidemail");
        exit();
    }

    // 3. ¿Las contraseñas coinciden?
    if (pwdMatch($pwd, $pwdRepeat) !== false) {
        header("location: ../signup.php?error=passwordsdontmatch");
        exit();
    }

    // 4. ¿Existe el Usuario O el Email?
    // Esta función revisará si CUALQUIERA de los dos ya está en la BD
    if (uidExists($conn, $name, $email) !== false) {
        header("location: ../signup.php?error=usertaken");
        exit();
    }

    // Crear usuario
    echo(createUser($conn, $name, $email, $pwd, $rol));

} else {
    header("location: ../signup.php");
    exit();
}