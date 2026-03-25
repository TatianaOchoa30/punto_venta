<?php
session_start();

/* Vaciar variables */
$_SESSION = [];

/* Destruir sesiиоn */
session_destroy();

/* Eliminar cookie de sesiиоn */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

/* Evitar cache */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

/* Redirigir al login */
header("Location: ../index.php");
exit;