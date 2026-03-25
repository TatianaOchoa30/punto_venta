<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Usuario</title>
</head>
<body>

    <section class="signup-form">
        <h2>Registrarse</h2>
        <form action="include/signup.inc.php" method="post">
            <input type="text" name="name" placeholder="Nombre de usuario...">
            <input type="text" name="email" placeholder="Email...">
            <input type="password" name="pwd" placeholder="Contraseña...">
            <input type="password" name="pwdrepeat" placeholder="Repetir contraseña...">
            <button type="submit" name="submit">Registrarse</button>
        </form>

        <?php
        if (isset($_GET["error"])) {
            if ($_GET["error"] == "emptyinput") {
                echo "<p>¡Llena todos los campos!</p>";
            }
            else if ($_GET["error"] == "invalidemail") {
                echo "<p>¡El correo no es válido!</p>";
            }
            else if ($_GET["error"] == "passwordsdontmatch") {
                echo "<p>¡Las contraseñas no coinciden!</p>";
            }
            else if ($_GET["error"] == "usertaken") {
                echo "<p>¡El nombre de usuario o el correo ya están registrados!</p>";
            }
            else if ($_GET["error"] == "stmtfailed") {
                echo "<p>Algo salió mal, intenta de nuevo.</p>";
            }
            else if ($_GET["error"] == "none") {
                echo "<p>¡Te has registrado exitosamente!</p>";
            }
        }
        ?>
    </section>

</body>
</html>