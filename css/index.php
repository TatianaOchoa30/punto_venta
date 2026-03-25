<?php 
    ob_start();
    session_start();
    $emailIntento = $_SESSION['email_intento'] ?? '';
    unset($_SESSION['email_intento']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once 'include/login.php';
    }
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <title>NEDIMIPOS</title>
    <link rel="icon" type="image/png" href="css/logo.png">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="light-mode">

    <div class="pos-bg-icons">
        <i class="ri-shopping-cart-2-fill"></i>
        <i class="ri-barcode-box-line"></i>
        <i class="ri-coin-line"></i>
        <i class="ri-bank-card-line"></i>
        <i class="ri-price-tag-3-fill"></i>
        <i class="ri-shopping-basket-fill"></i>
        <i class="ri-hand-coin-line"></i>
        <i class="ri-box-3-fill"></i>
        <i class="ri-qr-code-line"></i>
        <i class="ri-wallet-3-fill"></i>
    </div>

    <div class="theme-switch" id="themeToggle">
        <i class="ri-sun-line" id="themeIcon"></i>
    </div>

    <main class="login-container">
        <section class="login-illustration">
            <div class="glow-bg"></div>
            <img src="css/logo.png" class="floating-logo" alt="Logo">
        </section>

        <section class="login-box">
            <div class="text-center">
                <h1 class="login-title">NEDIMI<span class="pos-highlight">POS</span></h1>
                <p class="login-subtitle">Bienvenidos</p>
            </div>
<?php if (isset($_GET['error'])): ?>
                
                <?php if ($_GET['error'] == "vencido"): ?>
                    <div class="alert-container text-center">
                        <i class="ri-error-warning-fill"></i>
                        <span>Tu periodo de prueba ha terminado.</span>
                    </div>
                
                    <?php
                        $mensaje = "Hola, quiero activar mi sistema NEDIMIPOS. Mi cuenta esta vencida.";
                        if (!empty($emailIntento)) {
                            $mensaje .= " Mi correo es: " . $emailIntento;
                        }
                        $mensajeURL = urlencode($mensaje);
                    ?>
                
                    <div class="whatsapp-container">
                        <a href="https://wa.me/52164604183?text=<?= $mensajeURL ?>" 
                           target="_blank" 
                           class="btn-whatsapp">
                           <i class="ri-whatsapp-line"></i> Activar cuenta
                        </a>
                    </div>

                <?php else: ?>
                    <div class="alert-container">
                        <i class="ri-error-warning-fill"></i>
                        <span>
                            <?php 
                                if($_GET['error'] == "inactivo") echo "Cuenta suspendida. Contacta a soporte.";
                                elseif($_GET['error'] == "empty-fields") echo "Por favor, llena todos los campos.";
                                elseif($_GET['error'] == "user-not-found") echo "El correo ingresado no est&aacute; registrado.";
                                elseif($_GET['error'] == "wrong-pwd") echo "La contrase&ntilde;a es incorrecta.";
                                else echo "Error al iniciar sesi&oacute;n.";
                            ?>
                        </span>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
            <form class="login-form" method="POST" action="">
                <div class="input-group">
                    <i class="ri-account-circle-fill input-icon"></i>
                    <input name="email" type="email" placeholder="Correo electr&oacute;nico" required autocomplete="off">
                </div>

                <div class="input-group">
                    <i class="ri-lock-password-fill input-icon"></i>
                    <input id="password" name="pwd" type="password" placeholder="Contraseña" required>
                    <div id="togglePassword" class="password-toggle-btn">
                        <i class="ri-eye-off-line"></i>
                    </div>
                </div>

                <button class="signin-btn" name="submit" type="submit">iniciar sesión</button>
            </form>
        </section>
    </main>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;

        const currentTheme = localStorage.getItem('theme');
        if (currentTheme === 'dark') {
            body.classList.replace('light-mode', 'dark-mode');
            themeIcon.className = 'ri-moon-fill';
        }

        themeToggle.addEventListener('click', () => {
            if (body.classList.contains('light-mode')) {
                body.classList.replace('light-mode', 'dark-mode');
                themeIcon.className = 'ri-moon-fill';
                localStorage.setItem('theme', 'dark');
            } else {
                body.classList.replace('dark-mode', 'light-mode');
                themeIcon.className = 'ri-sun-line';
                localStorage.setItem('theme', 'light');
            }
        });

        const togglePassword = document.getElementById("togglePassword");
        const passwordInput = document.getElementById("password");
        const eyeIcon = togglePassword.querySelector('i');

        togglePassword.addEventListener("click", function () {
            const isPassword = passwordInput.type === "password";
            passwordInput.type = isPassword ? "text" : "password";
            eyeIcon.classList.toggle("ri-eye-line", isPassword);
            eyeIcon.classList.toggle("ri-eye-off-line", !isPassword);
        });
    </script>
</body>
</html>