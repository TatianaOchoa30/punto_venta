<?php
require_once 'include/config.php'; 

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (empty($_POST['nombre_negocio']) || empty($_POST['usr_Name']) || empty($_POST['usr_Email']) || empty($_POST['usr_Pwd'])) {
        $mensaje = "<div class='alert error'>Por favor, llena todos los campos obligatorios.</div>";
    } else {
        $negocio = mysqli_real_escape_string($conn, $_POST['nombre_negocio']);
        $nombre  = mysqli_real_escape_string($conn, $_POST['usr_Name']);
        $email   = mysqli_real_escape_string($conn, $_POST['usr_Email']);
        $pwd     = $_POST['usr_Pwd'];

        $regex_pwd = "/^(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/";

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensaje = "<div class='alert error'>El formato del correo electrónico no es válido.</div>";
        } elseif (!preg_match($regex_pwd, $pwd)) {
            $mensaje = "<div class='alert error'>La contraseña no cumple con los requisitos de seguridad.</div>";
        } else {
            $checkEmail = mysqli_query($conn, "SELECT usr_Email FROM usuarios WHERE usr_Email = '$email'");
            
            if (mysqli_num_rows($checkEmail) > 0) {
                $mensaje = "<div class='alert error'>Este correo ya está registrado.</div>";
            } else {
                $pwd_hashed = password_hash($pwd, PASSWORD_DEFAULT);
                $fecha_inicio = date('Y-m-d');
                $fecha_fin    = date('Y-m-d', strtotime('+30 days'));

                $sql_empresa = "INSERT INTO empresas (nombre_negocio, tipo_cuenta, fecha_registro, fecha_vencimiento, estado_servicio) 
                                VALUES ('$negocio', 'PRUEBA', '$fecha_inicio', '$fecha_fin', 'activo')";

                if (mysqli_query($conn, $sql_empresa)) {
                    $id_nueva_empresa = mysqli_insert_id($conn); 

                    $sql_usuario = "INSERT INTO usuarios (id_empresa, usr_Name, usr_Email, usr_Pwd, usr_Rol) 
                                    VALUES ('$id_nueva_empresa', '$nombre', '$email', '$pwd_hashed', 'admin')";

                    if (mysqli_query($conn, $sql_usuario)) {
                        
                        // --- LÓGICA DE ENVÍO DE CORREO ---
                        $url_login = "https://abarrotesary.nedimi.com"; // CAMBIA ESTO POR TU URL REAL
                        $asunto = "Bienvenido a tu prueba gratuita de Punto de Venta";
                        
                        $cuerpo = "
                        <html>
                        <head><title>Bienvenido</title></head>
                        <body>
                            <h2>¡Hola $nombre!</h2>
                            <p>Gracias por registrar tu negocio <strong>$negocio</strong>.</p>
                            <p>Tu mes de prueba gratuita ha comenzado y vence el <strong>$fecha_fin</strong>.</p>
                            <p>Puedes acceder a tu sistema aquí: <a href='$url_login'>Acceder al Punto de Venta</a></p>
                            <br>
                            <p>Tus datos de acceso:</p>
                            <ul>
                                <li><strong>Usuario:</strong> $email</li>
                                <li><strong>Contraseña:</strong> (La que configuraste en el registro)</li>
                            </ul>
                        </body>
                        </html>
                        ";

                        // Cabeceras para enviar correo en formato HTML
                        $headers = "MIME-Version: 1.0" . "\r\n";
                        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                        $headers .= "From: Soporte Punto de Venta <no-reply@tu-dominio.com>" . "\r\n";

                        // Enviar el correo
                        @mail($email, $asunto, $cuerpo, $headers);
                        // --- FIN LÓGICA DE CORREO ---

                        $mensaje = "<div class='alert success'>
                                        <strong>¡Registro exitoso!</strong><br>
                                        Hemos enviado un correo a <strong>$email</strong> con los detalles de acceso.<br>
                                        Tu prueba vence el: $fecha_fin.<br>
                                        <a href='index.php'>Haz clic aquí para iniciar sesión</a>
                                    </div>";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Prueba Gratuita - Punto de Venta</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; display: flex; justify-content: center; padding: 40px 20px; background: #eceff1; color: #333; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #2c3e50; margin-bottom: 5px; }
        p.subtitle { text-align: center; color: #7f8c8d; font-size: 0.9em; margin-bottom: 25px; }
        label { font-weight: bold; font-size: 0.85em; color: #34495e; display: block; margin-top: 15px; }
        input { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #dcdde1; border-radius: 6px; box-sizing: border-box; transition: 0.3s; }
        .pass-container { position: relative; }
        .ver-pass { position: absolute; right: 12px; top: 18px; cursor: pointer; font-size: 0.75em; color: #3498db; font-weight: bold; }
        .ayuda-pass { font-size: 0.72em; color: #7f8c8d; margin-top: -5px; line-height: 1.2; }
        button { width: 100%; padding: 14px; background: #27ae60; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 1em; font-weight: bold; margin-top: 20px; }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9em; line-height: 1.4; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>

<div class="card">
    <h2>Mes de Prueba Gratis</h2>
    <p class="subtitle">Configura tu negocio en segundos</p>
    
    <?php echo $mensaje; ?>

    <form method="POST" action="" onsubmit="return validarForm();">
        <label>Nombre del Negocio</label>
        <input type="text" name="nombre_negocio" placeholder="Ej. Abarrotes Doña Mari" required>

        <label>Tu Nombre</label>
        <input type="text" name="usr_Name" placeholder="Ej. Juan Pérez" required>

        <label>Correo Electrónico</label>
        <input type="email" name="usr_Email" placeholder="ejemplo@correo.com" required>

        <label>Crea una Contraseña</label>
        <div class="pass-container">
            <input type="password" name="usr_Pwd" id="pass" placeholder="Mínimo 8 caracteres" required>
            <span class="ver-pass" onclick="togglePass()">MOSTRAR</span>
        </div>
        <p class="ayuda-pass">Mínimo 8 caracteres, una mayúscula, un número y un símbolo.</p>

        <button type="submit">EMPEZAR MI PRUEBA</button>
    </form>
</div>

<script>
function togglePass() {
    var x = document.getElementById("pass");
    var btn = document.querySelector(".ver-pass");
    if (x.type === "password") { x.type = "text"; btn.innerHTML = "OCULTAR"; } 
    else { x.type = "password"; btn.innerHTML = "MOSTRAR"; }
}

function validarForm() {
    var pass = document.getElementById("pass").value;
    var regex = /^(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;
    if(!regex.test(pass)) {
        alert("La contraseña no cumple con los requisitos mínimos.");
        return false;
    }
    return true;
}
</script>

</body>
</html>