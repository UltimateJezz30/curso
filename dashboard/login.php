<?php
session_start();
require_once('../modelo/conexion.php');
require_once('oauth_config.php');
require_once('../includes/recaptcha_config.php');

$error_message = '';
$success_message = '';

// Verificar token de verificación de email si se accede desde el link
if (isset($_GET['verify']) && !empty($_GET['verify'])) {
    $verification_token = $_GET['verify'];
    
    try {
        // Verificar si la tabla tiene los campos de verificación
        $checkColumns = $bd->query("SHOW COLUMNS FROM usuario LIKE 'verification_token'");
        $hasVerificationFields = $checkColumns->rowCount() > 0;
        
        if ($hasVerificationFields) {
            // Buscar usuario con el token válido y no expirado
            $query = "SELECT * FROM usuario WHERE verification_token = ? AND verification_expires > NOW() AND email_verified = 0";
            $stmt = $bd->prepare($query);
            $stmt->execute([$verification_token]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario) {
                // Marcar el correo como verificado
                $updateQuery = "UPDATE usuario SET email_verified = 1, verification_token = NULL, verification_expires = NULL WHERE correo = ?";
                $updateStmt = $bd->prepare($updateQuery);
                $updateStmt->execute([$usuario['correo']]);
                
                $success_message = '¡Correo electrónico verificado exitosamente! Ahora puedes iniciar sesión.';
            } else {
                // Verificar si el token existe pero ya expiró o ya fue usado
                $checkTokenQuery = "SELECT * FROM usuario WHERE verification_token = ?";
                $checkStmt = $bd->prepare($checkTokenQuery);
                $checkStmt->execute([$verification_token]);
                $tokenExists = $checkStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($tokenExists) {
                    if ($tokenExists['email_verified'] == 1) {
                        $success_message = 'Este correo electrónico ya fue verificado anteriormente. Puedes iniciar sesión.';
                    } else {
                        $error_message = 'El enlace de verificación ha expirado. Por favor, contacta al administrador para solicitar un nuevo enlace.';
                    }
                } else {
                    $error_message = 'El enlace de verificación no es válido. Por favor, verifica que copiaste el enlace completo.';
                }
            }
        } else {
            $error_message = 'La verificación de correo electrónico no está habilitada en este sistema.';
        }
    } catch (PDOException $e) {
        $error_message = 'Error al verificar el correo electrónico. Por favor, inténtalo de nuevo.';
        error_log('Error en verificación de email: ' . $e->getMessage());
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['correo']) && isset($_POST['clave'])) {
    
    if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED) {
        $turnstile_token = $_POST['cf-turnstile-response'] ?? '';
        
        if (empty($turnstile_token)) {
            $error_message = 'Por favor, completa la verificación de seguridad.';
        } else {
            $turnstile_response = verifyRecaptcha($turnstile_token, TURNSTILE_SECRET_KEY);
            
            if (!$turnstile_response || !isset($turnstile_response['success']) || !$turnstile_response['success']) {
                $error_message = 'Error en la verificación de seguridad. Por favor, inténtalo de nuevo.';
            }
        }
    }
    
    if (empty($error_message)) {
        $correo = $_POST['correo'];
        $claveIngresada = $_POST['clave'];

        $sql = "SELECT * FROM usuario WHERE correo = ?";
        $stmt = $bd->prepare($sql);
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $error_message = 'El usuario no está registrado.';
        } else {
            if (password_verify($claveIngresada, $usuario['clave'])) {
                $_SESSION['user_email'] = $usuario['correo'];
                $_SESSION['rol'] = $usuario['id_rol']; 
                $_SESSION['nombres'] = $usuario['nombres']; 
                $_SESSION['apellidos'] = $usuario['apellidos'];

                if ($usuario['id_rol'] == 1 || $usuario['id_rol'] == 2) {
                    header("Location: ../panelAdmin.php");
                    exit();
                } else if ($usuario['id_rol'] == 3) {
                    header("Location: ../inicio.php");
                    exit();
                }
            } else {
                $error_message = 'La contraseña es incorrecta.';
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
    <title>Login</title>
    <?php include 'loader-assets.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED && defined('TURNSTILE_SITE_KEY') && TURNSTILE_SITE_KEY !== 'TU_TURNSTILE_SITE_KEY_AQUI'): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php if (defined('GOOGLE_RECAPTCHA_ENABLED') && GOOGLE_RECAPTCHA_ENABLED && defined('GOOGLE_RECAPTCHA_SITE_KEY') && GOOGLE_RECAPTCHA_SITE_KEY !== 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI'): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?php echo GOOGLE_RECAPTCHA_SITE_KEY; ?>"></script>
    <?php endif; ?>
    <?php endif; ?>
    <style>
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('../webfontkit/caviardreams-webfont.woff2') format('woff2'),
             url('../webfontkit/caviardreams-webfont.woff') format('woff');
        font-weight: normal;
        font-style: normal;
    }
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('../webfontkit/caviardreams_bold-webfont.woff2') format('woff2'),
             url('../webfontkit/caviardreams_bold-webfont.woff') format('woff');
        font-weight: bold;
        font-style: normal;
    }
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('../webfontkit/caviardreams_italic-webfont.woff2') format('woff2'),
             url('../webfontkit/caviardreams_italic-webfont.woff') format('woff');
        font-weight: normal;
        font-style: italic;
    }
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('../webfontkit/caviardreams_bolditalic-webfont.woff2') format('woff2'),
             url('../webfontkit/caviardreams_bolditalic-webfont.woff') format('woff');
        font-weight: bold;
        font-style: italic;
    }
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    body {
        font-family: 'Caviar Dreams', sans-serif;
        line-height: 1.6;
        background: url('https://i.imgur.com/C2ctx2v.jpg') no-repeat center center fixed;
        background-size: cover;
        background-attachment: fixed;
        color: white;
        margin: 0;
        padding: 0;
        min-height: 100vh;
        width: 100%;
        overflow-x: hidden;
        display: flex;
        flex-direction: column;
    }
    header {
        display: flex;
        justify-content: center;
        padding: 1rem;
        background: transparent;
    }
    main {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 3rem 2rem 2rem 2rem;
        min-height: calc(100vh - 200px);
        margin-top: 1rem;
        position: relative;
    }
    .nav-wrapper {
        position: relative;
    }
    .nav-wrapper::before {
        content: '';
        position: absolute;
        top: -1rem;
        left: 50%;
        transform: translateX(-50%);
        width: 130px;
        height: calc(100% + 2rem);
        background: #ecddab;
        border-radius: 999px;
        opacity: 0;
        transition: width 0.35s ease, opacity 0.35s ease;
        z-index: -1;
        pointer-events: none;
    }
    .nav-wrapper:hover::before {
        width: 1200px;
        opacity: 1;
    }
    .nav-bar {
        display: flex;
        align-items: center;
        gap: 1rem;
        background: rgba(255,255,255,0.95);
        border-radius: 999px;
        padding: 0.5rem 0.75rem;
        box-shadow: 0 18px 45px rgba(0,0,0,0.25);
        border: 1px solid rgba(212,175,55,0.5);
        width: 130px;
        overflow: hidden;
        transition: width 0.35s ease;
    }
    .nav-wrapper:hover .nav-bar {
        width: 1200px;
        background: rgba(255,255,255,0.98);
        border-color: rgba(212,175,55,0.7);
    }
    .brand-btn {
        padding: 0.4rem 0.9rem;
        border-radius: 999px;
        border: none;
        background: linear-gradient(135deg,#22c55e,#0ea5e9);
        color: #f9fafb;
        font-weight: 700;
        letter-spacing: 0.08em;
        font-size: 0.9rem;
        text-transform: uppercase;
        cursor: pointer;
        white-space: nowrap;
    }
    .nav-trigger {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .nav-trigger::before {
        content: "⋯";
        color: #666;
        font-size: 1.5rem;
        transition: transform 0.25s ease, color 0.25s ease;
    }
    .nav-wrapper:hover .nav-trigger::before {
        transform: rotate(90deg);
        color: #D4AF37;
    }
    .nav-links {
        display: flex;
        align-items: center;
        gap: 1.2rem;
        opacity: 0;
        transform: translateX(0);
        pointer-events: none;
        transition: opacity 0.25s ease 0.1s;
        white-space: nowrap;
    }
    .nav-wrapper:hover .nav-links {
        opacity: 1;
        transform: translateX(0);
        pointer-events: auto;
    }
    .nav-link {
        position: relative;
        color: #ecddab;
        text-decoration: none;
        font-size: 1.2rem;
        padding: 0.5rem 1rem;
        border-radius: 999px;
        transition: color 0.5s ease;
        white-space: nowrap;
        font-weight: normal;
        z-index: 1;
        display: block;
    }
    .nav-link::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-top: 2px solid #ecddab;
        border-bottom: 2px solid #ecddab;
        transform: scaleY(2);
        opacity: 0;
        transition: 0.5s;
        z-index: -1;
        border-radius: 999px;
    }
    .nav-link:hover::before {
        transform: scaleY(1);
        opacity: 1;
    }
    .nav-link::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: #ecddab;
        transform: scaleY(0);
        opacity: 0;
        transition: 0.5s;
        z-index: -1;
        border-radius: 999px;
    }
    .nav-link:hover::after {
        transform: scaleY(1);
        opacity: 1;
        background-color: #ecddab;
    }
    .nav-link:hover {
        color: #fff;
    }
    .nav-link--primary {
        background: rgba(212,175,55,0.15);
        border: 1px solid rgba(212,175,55,0.4);
    }
    .nav-link--primary:hover {
        background: rgba(212,175,55,0.3);
    }
    .white-bar {
        background: white;
        padding: 4px 10px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        transition: margin-left 0.35s ease;
    }
    .nav-wrapper:hover .white-bar {
        margin-left: 2rem;
    }
    .logo {
        display: flex;
        align-items: center;
        transition: transform 0.35s ease, margin-left 0.35s ease;
    }
    .nav-wrapper:hover .logo {
        transform: translateX(20px);
        margin-left: 20px;
    }
    .logo img {
        width: 80px;
        height: auto;
    }
    nav[aria-label="Main Navigation"] ul {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    nav[aria-label="Main Navigation"] ul li {
        list-style: none;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu {
        position: relative;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown {
        position: absolute;
        top: 40px;
        right: 0;
        background: rgba(255,255,255,0.98);
        padding: 0.5rem 0.75rem;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        opacity: 0;
        pointer-events: none;
        transition: 0.2s ease;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        border: 1px solid rgba(212,175,55,0.3);
    }
    nav[aria-label="Main Navigation"] ul li.user-menu:hover .dropdown {
        opacity: 1;
        pointer-events: auto;
    }
    .login-frame {
        border: 3px solid transparent;
        border-radius: 25px;
        padding: 25px;
        transition: all 400ms ease;
        box-shadow: 0 0 40px transparent;
        backdrop-filter: blur(6px);
        position: relative;
        width: 100%;
        max-width: 550px;
        margin: 0 auto;
        z-index: 1;
    }
    .login-frame:hover,
    .login-frame:focus-within,
    .login-frame.open {
        border-color: rgba(212, 175, 55, 0.5);
        box-shadow: 0 0 40px rgba(212, 175, 55, 0.4);
    }
    .login-container {
        background-color: rgba(255, 255, 255, 0.95);
        width: 100%;
        max-width: 100%;
        padding: 0;
        text-align: center;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(15, 22, 40, 0.12);
        overflow: hidden;
        transition: all 400ms ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
    }
    .animated-bar {
        position: absolute;
        height: 48px;
        background-color: #D4AF37;
        border-radius: 10px;
        opacity: 0.7;
        transition: all 0.3s ease-in-out;
        z-index: 1;
        top: 40px;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
    }
    .login-container.closed {
        cursor: pointer;
    }
    .login-container .panel {
        max-height: 0;
        opacity: 0;
        overflow: hidden;
        transition: max-height 400ms ease, opacity 400ms ease;
        width: 100%;
        padding: 0 18px;
        box-sizing: border-box;
    }
    .login-frame:hover .panel,
    .login-frame:focus-within .panel,
    .login-frame.open .panel {
        opacity: 1;
        max-height: 1000px;
        padding: 0 18px 18px;
    }
    .mini-title {
        font-size: 22px;
        font-weight: 800;
        color: #D4AF37;
        padding: 20px;
        text-align: center;
        display: block;
        margin: 0;
        width: 100%;
        box-sizing: border-box;
        transition: transform 0.3s ease, color 0.3s ease;
        position: relative;
        z-index: 2;
    }
    .login-frame:not(.open):hover .mini-title {
        transform: scale(1.05);
        color: #C4A137;
    }
    h2 {
        margin-bottom: 1rem;
        font-size: 2rem;
        color: #D4AF37;
    }
    label {
        display: block;
        margin-bottom: 5px;
        text-align: left;
        position: relative;
        z-index: 2;
    }
    input[type="email"],
    input[type="password"] {
        width: 100%;
        padding: 10px;
        margin-bottom: 20px;
        border: 1px solid #ccc;
        border-radius: 50px;
        outline: none;
        font-size: 16px;
        position: relative;
        z-index: 2;
    }
    button {
        width: 40%;
        background-color: #D4AF37;
        color: white;
        padding: 10px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
    }
    button:hover {
        background-color: #D4AF37;
    }
    .submit-btn {
        width: 140px;
        height: 45px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(to right, #77530a, #ffd277, #77530a, #77530a, #ffd277, #77530a);
        background-size: 250%;
        background-position: left;
        color: transparent;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition-duration: 1s;
        overflow: hidden;
        margin: 10px auto 0 auto;
        font-size: 16px;
        font-weight: bold;
    }
    .submit-btn::before {
        position: absolute;
        content: "Iniciar Sesión";
        color: #ffd277;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 97%;
        height: 90%;
        border-radius: 8px;
        transition-duration: 1s;
        background-color: rgba(255, 255, 255, 0.9);
        background-size: 200%;
    }
    .submit-btn:hover {
        background-position: right;
        transition-duration: 1s;
    }
    .submit-btn:hover::before {
        background-position: right;
        transition-duration: 1s;
    }
    .submit-btn:active {
        transform: scale(0.95);
    }
    .registration-info {
        margin-top: 10px;
        text-align: center;
    }
    .registration-info p {
        margin: 10px 0;
    }
    .recovery-info {
        text-align: center;
        margin-top: 10px;
    }
    .recovery-info p {
        margin: 10px 0;
    }
    footer {
        background: transparent;
        color: #000;
        text-align: center;
        padding: 1rem 0;
        width: 100%;
        z-index: 1000;
        margin-top: 2.2rem;
        position: relative;
    }
    footer p {
        margin-bottom: 0.5rem;
        color: #D4AF37;
        font-weight: bold;
        background: white;
        display: inline-block;
        padding: 8px 16px;
        border-radius: 5px;
        border: 2px solid #D4AF37;
    }
    footer .social-icons {
        display: flex;
        flex-direction: row;
        justify-content: center;
        align-items: center;
        gap: 10px;
        margin-top: 0.5rem;
    }
    .footer-image-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        margin-top: 0.5rem;
        position: absolute;
        right: 15rem;
        top: calc(50% - 1rem);
        transform: translateY(-50%);
        gap: 0.5rem;
    }
    .footer-image-title {
        color: #D4AF37;
        font-size: 0.9rem;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-family: 'Caviar Dreams', sans-serif;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    }
    .footer-image-card {
        width: 200px;
        height: 105px;
        background: transparent;
        border-radius: 20px;
        transition: all .3s;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 8px;
        box-sizing: border-box;
    }
    .footer-image-card2 {
        width: 100%;
        height: 100%;
        background-color: white;
        border-radius: 15px;
        transition: all .2s;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .footer-image-card2:hover {
        transform: scale(0.98);
        border-radius: 20px;
    }
    .footer-image-card:hover {
        box-shadow: 0px 0px 30px 1px #D4AF37;
    }
    .footer-image-container img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 15px;
    }
    .card {
        position: relative;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        background: #e7e7e7;
        box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        overflow: visible;
        height: 80px;
        width: 380px;
        margin: 0 auto;
        border-radius: 5px;
        gap: 0.75rem;
        padding: 0 1rem;
    }
    .card svg {
        height: 25px;
    }
    .card::before {
        content: "Social Media";
        position: absolute;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        transition: 0.25s linear;
        z-index: 1;
        left: 0;
        top: 0;
        background-color: #FFFFFF;
        color: #D4AF37;
        font-family: 'Caviar Dreams', sans-serif;
        font-size: 24px;
        font-weight: 700;
        border-radius: 5px;
    }
    .card:hover {
        box-shadow: 0 14px 28px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
    }
    .card:hover::before {
        opacity: 0;
        transform: translateY(-100%);
    }
    .card .iso-pro {
        position: relative;
        z-index: 0;
        opacity: 0;
        transition: 0.5s;
    }
    .card:hover .iso-pro {
        opacity: 1;
        z-index: 2;
    }
    .socialContainer {
        transition: all 0.3s;
        padding: 1rem;
        height: 60px;
        width: 60px;
        border-radius: 100%;
        color: rgb(255, 174, 0);
        fill: currentColor;
        box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.3),
            inset 0 0 5px rgba(255, 255, 255, 0.5), 0 5px 5px rgba(0, 0, 0, 0.164);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        cursor: pointer;
        background-color: rgb(44, 44, 44);
    }
    .socialSvg {
        width: 24px;
        height: 24px;
        transition: all 0.3s;
        color: rgb(255, 174, 0);
        fill: currentColor;
    }
    .socialSvg path {
        fill: currentColor;
    }
    .iso-pro:hover .socialContainer {
        transform: translate(5px, -5px);
    }
    .iso-pro span {
        opacity: 0;
        position: absolute;
        top: 0;
        left: 0;
        border: 2px solid;
        border-color: currentColor;
        box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.3),
            inset 0 0 5px rgba(255, 255, 255, 0.5), 0 5px 5px rgba(0, 0, 0, 0.164);
        border-radius: 50%;
        transition: all 0.3s;
        height: 60px;
        width: 60px;
        pointer-events: none;
    }
    .iso-pro:hover span {
        opacity: 1;
    }
    .iso-pro:hover span:nth-child(1) {
        opacity: 0.2;
    }
    .iso-pro:hover span:nth-child(2) {
        opacity: 0.4;
        transform: translate(5px, -5px);
    }
    .iso-pro:hover span:nth-child(3) {
        opacity: 0.6;
        transform: translate(10px, -10px);
    }
    .iso-pro.containerOne span {
        border-color: #d62976;
        color: #d62976;
    }
    .iso-pro.containerTwo span {
        border-color: #1877f2;
        color: #1877f2;
    }
    .iso-pro.containerThree span {
        border-color: #0072b1;
        color: #0072b1;
    }
    .iso-pro.containerFour span {
        border-color: #ea4335;
        color: #ea4335;
    }
    .iso-pro.containerOne:hover .socialContainer {
        background-color: #d62976;
    }
    .iso-pro.containerTwo:hover .socialContainer {
        background-color: #1877f2;
    }
    .iso-pro.containerThree:hover .socialContainer {
        background-color: #0072b1;
    }
    .iso-pro.containerFour:hover .socialContainer {
        background-color: #ea4335;
    }
    .password-container {
        position: relative;
        width: 100%;
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        z-index: 2;
    }
    .password-container input {
        width: 100%;
        padding: 10px 40px 10px 20px;
        border: 1px solid #ccc;
        border-radius: 50px;
        font-size: 16px;
        outline: none;
        margin-bottom: 0;
    }
    .password-container button {
        position: absolute;
        right: 10px;
        background: none;
        border: none;
        padding: 0;
        width: 30px;
        height: 30px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: rgb(219, 208, 42);
        z-index: 10;
    }
    .password-container button i {
        font-size: 18px;
        color: rgb(219, 208, 42) !important;
        display: inline-block;
    }
    .access-message {
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 15px;
        text-align: center;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1000;
        font-size: 16px;
        animation: slideDown 0.5s ease-out;
    }
    @keyframes slideDown {
        from {
            transform: translateY(-100%);
        }

        to {
            transform: translateY(0);
        }
    }
    .provider-buttons {
        display: flex;
        justify-content: center;
        gap: 20px;
        margin: 20px 0;
    }
    .provider-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 120px;
        height: 45px;
        border: 2px solid #ddd;
        border-radius: 8px;
        background: white;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        color: #333;
        font-weight: bold;
        font-size: 14px;
    }
    .provider-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    .gmail-btn {
        border-color: #ea4335;
        color: #ea4335;
    }
    .gmail-btn:hover {
        background-color: #ea4335;
        color: white;
    }
    .hotmail-btn {
        border-color: #0078d4;
        color: #0078d4;
    }
    .hotmail-btn:hover {
        background-color: #0078d4;
        color: white;
    }
    .yahoo-btn {
        border-color: #6001d2;
        color: #6001d2;
    }
    .yahoo-btn:hover {
        background-color: #6001d2;
        color: white;
    }
    .linkedin-btn {
        border-color: #0072b1;
        color: #0072b1;
    }
    .linkedin-btn:hover {
        background-color: #0072b1;
        color: white;
    }
    .provider-btn i {
        margin-right: 8px;
        font-size: 18px;
    }
    .divider {
        text-align: center;
        margin: 20px 0;
        position: relative;
        color: #666;
    }
    .divider::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        height: 1px;
        background: #ddd;
        z-index: 1;
    }
    .divider span {
        background: white;
        padding: 0 15px;
        position: relative;
        z-index: 2;
    }
    </style>
</head>

<body>
    <header>
        <div class="nav-wrapper">
            <div class="nav-bar">
                <div class="white-bar">
                    <div class="logo">
                        <a href="../inicio.php"><img src="https://i.imgur.com/81P96p3.jpg" alt="E Logo" width="80"></a>
                    </div>
                </div>
                <div class="nav-trigger"></div>
                <nav class="nav-links" aria-label="Main Navigation">
                    <ul>
                        <li><a class="nav-link" href="../dashboard/EAC.php">Conócenos</a></li>
                        <li><a class="nav-link" href="../dashboard/servicios.php">Servicios</a></li>
                        <li><a class="nav-link" href="../dashboard/index.php">Contáctanos</a></li>
                        <li><a class="nav-link" href="../dashboard/agenda.php" onclick="showAccessModal(event)">Agendar Consulta</a></li>
                        <?php if (isset($_SESSION['user_email'])): ?>
                        <li class="user-menu" style="position:relative;">
                            <a class="nav-link" href="#"><?php echo htmlspecialchars($nombre_completo); ?> <i class="fas fa-user"></i></a>
                            <div class="dropdown" style="position:absolute; top:40px; right:0; background:rgba(255,255,255,0.98); padding:0.5rem 0.75rem; border-radius:12px; display:flex; flex-direction:column; gap:0.35rem; opacity:0; pointer-events:none; transition:0.2s ease; box-shadow:0 4px 12px rgba(0,0,0,0.15); border:1px solid rgba(212,175,55,0.3);">
                                <a class="nav-link" href="menu.php">Perfil</a>
                                <a class="nav-link" href="menu.php?seccion=configuracion">Configuración</a>
                                <a class="nav-link" href="cerrar.php">Cerrar Sesión</a>
                            </div>
                        </li>
                        <?php else: ?>
                        <li><a class="nav-link" href="login.php">Iniciar Sesión - Registro</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main style="margin-top: 8rem;">
        <div class="login-frame" id="loginFrame" tabindex="0" role="region" aria-label="Acceso rápido de inicio de sesión">
            <div class="login-container" id="loginCard">
                <div class="animated-bar" id="animated-bar"></div>
                <div class="mini-title">¡BIENVENIDOS!</div>

                <div class="panel" aria-hidden="true">
                    <?php if (!empty($success_message)): ?>
                        <div style="background-color: #d4edda; color: #155724; padding: 15px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #c3e6cb;">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($error_message)): ?>
                        <div id="error-message" class="error-message" style="background-color: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #f5c6cb;">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success_message)): ?>
                        <div style="background-color: #d4edda; color: #155724; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #c3e6cb;">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="provider-buttons">
                        <a href="#" class="provider-btn hotmail-btn" onclick="loginWithHotmail(); return false;">
                            <i class="fab fa-microsoft"></i>
                            Outlook
                        </a>
                        <a href="#" class="provider-btn gmail-btn" onclick="loginWithGmail(); return false;">
                            <i class="fab fa-google"></i>
                            Google
                        </a>
                        <a href="#" class="provider-btn linkedin-btn" onclick="loginWithLinkedIn(); return false;">
                            <i class="fab fa-linkedin"></i>
                            LinkedIn
                        </a>
                        <a href="#" class="provider-btn yahoo-btn" onclick="loginWithYahoo(); return false;">
                            <i class="fab fa-yahoo"></i>
                            Yahoo
                        </a>
                    </div>
                    
                    <div class="divider">
                        <span>o</span>
                    </div>
                    
                    <form id="loginForm" action="" method="POST" aria-label="Formulario de inicio de sesión">
                        <label for="email" style="color: rgb(219, 208, 42);">Correo Electrónico:</label>
                        <input type="email" id="email" name="correo" required placeholder="Ingrese su E-mail"
                            style="width: 100%; padding: 10px; font-size: 16px; box-sizing: border-box;">

                        <label for="password" style="color: rgb(219, 208, 42);">Contraseña:</label>
                        <div class="password-container">
                            <input type="password" id="password" name="clave" required placeholder="Ingrese su Contraseña"
                                style="width: 100%; padding: 10px; font-size: 16px; box-sizing: border-box;">
                            <button type="button" onclick="togglePassword('password', this)">
                                <i class="fas fa-eye" style="color: rgb(219, 208, 42);"></i>
                            </button>
                        </div>

                        <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED && defined('TURNSTILE_SITE_KEY') && TURNSTILE_SITE_KEY !== 'TU_TURNSTILE_SITE_KEY_AQUI'): ?>
                        <div id="turnstile-container" style="margin: 15px 0; display: none; justify-content: center;"></div>
                        <?php endif; ?>
                        <button type="submit" class="submit-btn" id="submitBtn">Iniciar Sesión</button>
                    </form>
                    <div class="registration-info">
                        <p style="color: rgb(219, 208, 42);">¿No estás Registrado?</p>
                        <p><a href="register.php">Regístrate</a></p>
                    </div>
                    <div class="recovery-info">
                        <p><a href="recovery.php">¿Olvidaste tu Contraseña?</a></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    (function(){
        const frame = document.getElementById('loginFrame');
        const card = document.getElementById('loginCard');
        const panel = card.querySelector('.panel');
        const form = document.getElementById('loginForm');
        
        <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED && defined('TURNSTILE_SITE_KEY') && TURNSTILE_SITE_KEY !== 'TU_TURNSTILE_SITE_KEY_AQUI'): ?>
        let turnstileWidgetId = null;
        let turnstileCompleted = false;
        const submitBtn = document.getElementById('submitBtn');
        const turnstileContainer = document.getElementById('turnstile-container');
        const siteKey = '<?php echo htmlspecialchars(TURNSTILE_SITE_KEY); ?>';
        
        function checkTurnstileToken() {
            const turnstileResponse = document.querySelector('input[name="cf-turnstile-response"]');
            return turnstileResponse && turnstileResponse.value;
        }
        
        if (form && submitBtn && turnstileContainer) {
            
            form.addEventListener('submit', function(event) {
                
                if (checkTurnstileToken() && turnstileCompleted) {
                    
                    return true;
                }
                
                if (!checkTurnstileToken() || !turnstileCompleted) {
                    event.preventDefault();
                    
                    turnstileContainer.style.display = 'flex';
                    
                    if (turnstileWidgetId === null && typeof turnstile !== 'undefined') {
                        turnstileWidgetId = turnstile.render(turnstileContainer, {
                            sitekey: siteKey,
                            callback: function(token) {
                                
                                turnstileCompleted = true;
                                
                                submitBtn.style.opacity = '1';
                                submitBtn.disabled = false;
                            },
                            'error-callback': function() {
                                alert('Error en la verificación de seguridad. Por favor, inténtalo de nuevo.');
                                turnstileContainer.style.display = 'none';
                                if (turnstileWidgetId !== null) {
                                    turnstile.reset(turnstileWidgetId);
                                    turnstileWidgetId = null;
                                }
                                turnstileCompleted = false;
                            }
                        });
                    } else if (typeof turnstile === 'undefined') {
                        
                        alert('Cargando verificación de seguridad... Por favor, intenta de nuevo en un momento.');
                        turnstileContainer.style.display = 'none';
                    } else if (turnstileWidgetId !== null) {
                        
                        turnstile.reset(turnstileWidgetId);
                        turnstileCompleted = false;
                    }
                    
                    return false;
                }
            });
        }
        <?php endif; ?>

        function updateCursor() {
            if (frame.classList.contains('open')) {
                card.classList.remove('closed');
            } else {
                card.classList.add('closed');
            }
        }
        updateCursor();
        const hasMessages = <?php echo (!empty($error_message) || !empty($success_message)) ? 'true' : 'false'; ?>;
        if (hasMessages) {
            frame.classList.add('open');
            panel.setAttribute('aria-hidden', 'false');
            updateCursor();
        }
        const isTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        
        if (isTouch) {
            frame.addEventListener('click', function(e) {
                if (!frame.classList.contains('open')) {
                    frame.classList.add('open');
                    panel.setAttribute('aria-hidden', 'false');
                    updateCursor();
                }
            });
            document.addEventListener('click', function(e) {
                if (!frame.contains(e.target) && frame.classList.contains('open')) {
                    frame.classList.remove('open');
                    panel.setAttribute('aria-hidden', 'true');
                    updateCursor();
                }
            });
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && frame.classList.contains('open')) {
                frame.classList.remove('open');
                panel.setAttribute('aria-hidden', 'true');
                frame.blur();
                updateCursor();
            }
        });
        frame.addEventListener('mouseenter', function() {
            if (!frame.classList.contains('open')) {
                card.classList.add('closed');
            }
        });
        frame.addEventListener('mouseleave', function() {
            if (!frame.classList.contains('open')) {
                card.classList.add('closed');
            } else {
                card.classList.remove('closed');
            }
        });
    })();

    function togglePassword(id, button) {
        const field = document.getElementById(id);
        const icon = button.querySelector('i');

        if (field.type === "password") {
            field.type = "text";
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = "password";
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).catch(err => console.error('Error al copiar: ', err));
    }

    const passwordField = document.getElementById('password');

    passwordField.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'c') {
            e.preventDefault();
            copyToClipboard(this.value);
        }
    });

    passwordField.addEventListener('copy', function(e) {
        e.preventDefault();
        copyToClipboard(this.value);
    });

    function handleContextMenu(event) {
        event.preventDefault();
        const text = event.target.value;
        copyToClipboard(text);
    }

    function showAccessModal(event) {
        if (!<?php echo isset($_SESSION['user_email']) ? 'true' : 'false'; ?>) {
            event.preventDefault();
            alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
            window.location.href = 'login.php?redirect=agenda.php';
        }
    }
    
    // Listener global para mensajes de OAuth (solo se agrega una vez)
    if (!window.oauthListenerAdded) {
        window.oauthListenerAdded = true;
        window.addEventListener('message', function(event) {
            // Manejar login de Gmail
            if (event.data.type === 'gmail_login_success') {
                const redirectUrl = event.data.redirectUrl || '../inicio.php';
                window.location.href = redirectUrl;
            } else if (event.data.type === 'gmail_login_error') {
                // NO mostrar alert automáticamente - dejar que el usuario vea la ventana popup con todos los detalles
                // El alert puede ocultar información importante
                console.log('Error de autenticación con Google:', event.data.message);
                // Mostrar solo un mensaje breve si no hay ventana popup visible
                if (!event.data.hasDetails) {
                    if (event.data.message) {
                        alert('Error de autenticación con Google: ' + event.data.message);
                    } else {
                        alert('Error en la autenticación con Google. Por favor, revisa la ventana popup para más detalles.');
                    }
                }
                // Si hay detalles, la ventana popup los mostrará - no interrumpir con alert
            }
            // Manejar login de Microsoft
            else if (event.data.type === 'hotmail_login_success') {
                const redirectUrl = event.data.redirectUrl || '../inicio.php';
                window.location.href = redirectUrl;
            } else if (event.data.type === 'hotmail_login_error') {
                alert('Error: ' + event.data.message);
            }
            // Manejar login de LinkedIn
            else if (event.data.type === 'linkedin_login_success') {
                const redirectUrl = event.data.redirectUrl || '../inicio.php';
                window.location.href = redirectUrl;
            } else if (event.data.type === 'linkedin_login_error') {
                alert('Error: ' + event.data.message);
            }
            // Manejar login de Yahoo
            else if (event.data.type === 'yahoo_login_success') {
                const redirectUrl = event.data.redirectUrl || '../inicio.php';
                window.location.href = redirectUrl;
            } else if (event.data.type === 'yahoo_login_error') {
                alert('Error: ' + event.data.message);
            }
        });
    }
    
    function loginWithGmail() {
        <?php if (defined('GOOGLE_RECAPTCHA_ENABLED') && GOOGLE_RECAPTCHA_ENABLED && defined('GOOGLE_RECAPTCHA_SITE_KEY') && GOOGLE_RECAPTCHA_SITE_KEY !== 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI'): ?>
        // Ejecutar reCAPTCHA v3 antes de redirigir
        grecaptcha.ready(function() {
            grecaptcha.execute('<?php echo GOOGLE_RECAPTCHA_SITE_KEY; ?>', {action: 'login_with_gmail'}).then(function(token) {
                // Guardar el token en sessionStorage para verificación posterior
                sessionStorage.setItem('gmail_recaptcha_token', token);
                
                // Redirigir a OAuth de Google para login
                const redirectUri = encodeURIComponent('<?php echo GOOGLE_REDIRECT_URI; ?>');
                const clientId = '<?php echo GOOGLE_CLIENT_ID; ?>';
                const scopes = encodeURIComponent('https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email');
                const state = 'gmail_login';
                
                const gmailUrl = `https://accounts.google.com/o/oauth2/v2/auth?client_id=${clientId}&redirect_uri=${redirectUri}&response_type=code&scope=${scopes}&state=${state}&access_type=online&prompt=select_account`;
                
                const gmailWindow = window.open(
                    gmailUrl,
                    'GmailLogin',
                    'width=500,height=600,scrollbars=yes,resizable=yes'
                );
            }).catch(function(error) {
                console.error('Error en reCAPTCHA:', error);
                alert('Error en la verificación de seguridad. Por favor, inténtalo de nuevo.');
            });
        });
        <?php else: ?>
        // Redirigir a OAuth de Google para login (sin reCAPTCHA)
        const redirectUri = encodeURIComponent('<?php echo GOOGLE_REDIRECT_URI; ?>');
        const clientId = '<?php echo GOOGLE_CLIENT_ID; ?>';
        const scopes = encodeURIComponent('https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email');
        const state = 'gmail_login';
        
        const gmailUrl = `https://accounts.google.com/o/oauth2/v2/auth?client_id=${clientId}&redirect_uri=${redirectUri}&response_type=code&scope=${scopes}&state=${state}&access_type=online&prompt=select_account`;
        
        const gmailWindow = window.open(
            gmailUrl,
            'GmailLogin',
            'width=500,height=600,scrollbars=yes,resizable=yes'
        );
        <?php endif; ?>
    }
    
    function loginWithHotmail() {
        <?php if (defined('GOOGLE_RECAPTCHA_ENABLED') && GOOGLE_RECAPTCHA_ENABLED && defined('GOOGLE_RECAPTCHA_SITE_KEY') && GOOGLE_RECAPTCHA_SITE_KEY !== 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI'): ?>
        // Ejecutar reCAPTCHA v3 antes de redirigir (usando Google reCAPTCHA para Outlook también)
        grecaptcha.ready(function() {
            grecaptcha.execute('<?php echo GOOGLE_RECAPTCHA_SITE_KEY; ?>', {action: 'login_with_outlook'}).then(function(token) {
                // Guardar el token en sessionStorage para verificación posterior
                sessionStorage.setItem('outlook_recaptcha_token', token);
                
                const redirectUri = encodeURIComponent('<?php echo MICROSOFT_REDIRECT_URI; ?>');
                const clientId = '<?php echo MICROSOFT_CLIENT_ID; ?>';
                const scopes = encodeURIComponent('<?php echo implode(' ', MICROSOFT_SCOPES); ?>');
                const state = 'hotmail_login'; // Estado que indica que es un intento de login, no registro
                
                const hotmailUrl = `<?php echo MICROSOFT_AUTH_URL; ?>?client_id=${clientId}&redirect_uri=${redirectUri}&response_type=code&scope=${scopes}&state=${state}&access_type=online&prompt=select_account`;
                
                const hotmailWindow = window.open(
                    hotmailUrl,
                    'HotmailLogin',
                    'width=500,height=600,scrollbars=yes,resizable=yes'
                );
            }).catch(function(error) {
                console.error('Error en reCAPTCHA:', error);
                alert('Error en la verificación de seguridad. Por favor, inténtalo de nuevo.');
            });
        });
        <?php else: ?>
        // Redirigir a OAuth de Microsoft para login (sin reCAPTCHA)
        const redirectUri = encodeURIComponent('<?php echo MICROSOFT_REDIRECT_URI; ?>');
        const clientId = '<?php echo MICROSOFT_CLIENT_ID; ?>';
        const scopes = encodeURIComponent('<?php echo implode(' ', MICROSOFT_SCOPES); ?>');
        const state = 'hotmail_login'; // Estado que indica que es un intento de login, no registro
        
        const hotmailUrl = `<?php echo MICROSOFT_AUTH_URL; ?>?client_id=${clientId}&redirect_uri=${redirectUri}&response_type=code&scope=${scopes}&state=${state}&access_type=online&prompt=select_account`;
        
        const hotmailWindow = window.open(
            hotmailUrl,
            'HotmailLogin',
            'width=500,height=600,scrollbars=yes,resizable=yes'
        );
        <?php endif; ?>
    }
    
    function loginWithYahoo() {
        const client_id = '<?php echo YAHOO_CLIENT_ID; ?>';
        const redirect_uri = encodeURIComponent('<?php echo YAHOO_REDIRECT_URI; ?>');
        const scope = encodeURIComponent('openid profile email');
        const state = 'yahoo_login';
        
        if (!client_id || client_id === 'TU_YAHOO_CLIENT_ID_AQUI' || client_id.trim() === '') {
            alert('Error: Debes configurar tu Client ID de Yahoo.\n\n' +
                  'Para configurarlo:\n' +
                  '1. Ve a https://developer.yahoo.com/\n' +
                  '2. Crea una aplicación y obtén tu Client ID y Client Secret\n' +
                  '3. Ve a config_produccion.php\n' +
                  '4. Descomenta y completa las líneas:\n' +
                  '   define(\'YAHOO_CLIENT_ID\', \'tu_client_id_aqui\');\n' +
                  '   define(\'YAHOO_CLIENT_SECRET\', \'tu_client_secret_aqui\');');
            return false;
        }
        
        const authUrl = `https://api.login.yahoo.com/oauth2/request_auth?` +
            `client_id=${encodeURIComponent(client_id)}&` +
            `redirect_uri=${redirect_uri}&` +
            `response_type=code&` +
            `scope=${scope}&` +
            `state=${state}`;
        
        const yahooWindow = window.open(
            authUrl,
            'YahooLogin',
            'width=500,height=600,scrollbars=yes,resizable=yes'
        );
    }
    
    function loginWithLinkedIn() {
        const client_id = '<?php echo LINKEDIN_CLIENT_ID; ?>';
        const redirect_uri = encodeURIComponent('<?php echo LINKEDIN_REDIRECT_URI; ?>');
        const scope = encodeURIComponent('<?php echo implode(' ', LINKEDIN_SCOPES); ?>');
        const response_type = 'code';
        const state = 'linkedin_login';
        
        if (!client_id || client_id === 'TU_LINKEDIN_CLIENT_ID_AQUI' || client_id.trim() === '') {
            alert('Error: Debes configurar tu Client ID de LinkedIn.\n\n' +
                  'Para configurarlo:\n' +
                  '1. Ve a config_produccion.php\n' +
                  '2. Descomenta y completa las líneas:\n' +
                  '   define(\'LINKEDIN_CLIENT_ID\', \'tu_client_id_aqui\');\n' +
                  '   define(\'LINKEDIN_CLIENT_SECRET\', \'tu_client_secret_aqui\');\n\n' +
                  'Para obtener estos valores:\n' +
                  'https://www.linkedin.com/developers/apps');
            return false;
        }
        
        const authUrl = `<?php echo LINKEDIN_AUTH_URL; ?>?` +
            `response_type=${response_type}&` +
            `client_id=${client_id}&` +
            `redirect_uri=${redirect_uri}&` +
            `state=${state}&` +
            `scope=${scope}`;
        
        const linkedinWindow = window.open(
            authUrl,
            'LinkedInLogin',
            'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
        );
        
        if (linkedinWindow) {
            const checkClosed = setInterval(() => {
                if (linkedinWindow.closed) {
                    clearInterval(checkClosed);
                }
            }, 1000);
        }
    }
    
    // Código para la barra animada
    document.addEventListener('DOMContentLoaded', function() {
        const bar = document.getElementById('animated-bar');
        const loginContainer = document.querySelector('.login-container');
        const miniTitle = document.querySelector('.mini-title');
        const allInputs = document.querySelectorAll('.login-container input[type="email"], .login-container input[type="password"]');
        const allLabels = document.querySelectorAll('.login-container label');
        
        if (!bar || !loginContainer) return;
        
        // Guardar colores originales de los labels
        allLabels.forEach(label => {
            if (!label.dataset.originalColor) {
                label.dataset.originalColor = window.getComputedStyle(label).color;
            }
        });
        
        // Función para calcular la posición del título
        function calculateTitlePosition() {
            if (!miniTitle || !loginContainer) return '40px';
            
            const containerRect = loginContainer.getBoundingClientRect();
            const titleRect = miniTitle.getBoundingClientRect();
            
            // Calcular la posición relativa del título dentro del contenedor
            const relativeTop = titleRect.top - containerRect.top;
            // Ajustar para centrar la barra verticalmente sobre el título
            const titleHeight = titleRect.height;
            const barHeight = 48;
            const topPosition = relativeTop + (titleHeight / 2) - (barHeight / 2);
            
            return topPosition + 'px';
        }
        
        // Función para calcular el ancho del texto del título
        function calculateTitleTextWidth() {
            if (!miniTitle) return 0;
            
            const tempSpan = document.createElement('span');
            tempSpan.style.visibility = 'hidden';
            tempSpan.style.position = 'absolute';
            tempSpan.style.whiteSpace = 'nowrap';
            tempSpan.style.fontSize = window.getComputedStyle(miniTitle).fontSize;
            tempSpan.style.fontFamily = window.getComputedStyle(miniTitle).fontFamily;
            tempSpan.style.fontWeight = window.getComputedStyle(miniTitle).fontWeight;
            tempSpan.textContent = miniTitle.textContent;
            
            document.body.appendChild(tempSpan);
            const width = tempSpan.offsetWidth;
            document.body.removeChild(tempSpan);
            
            // Agregar padding adicional para que cubra completamente el texto incluyendo los signos de exclamación
            return width + 30; // Aumentar el ancho en 30px para cubrir mejor el texto
        }
        
        // Función para ajustar la barra al tamaño y posición del título
        function setBarToTitleSize() {
            const titleWidth = calculateTitleTextWidth();
            const titlePosition = calculateTitlePosition();
            
            if (titleWidth > 0) {
                bar.style.width = titleWidth + 'px';
                bar.style.left = '50%';
                bar.style.transform = 'translateX(-50%)';
                bar.style.top = titlePosition;
                bar.style.height = '48px';
                bar.style.opacity = '0.7';
            }
        }
        
        if (miniTitle) {
            miniTitle.style.color = 'white';
            setTimeout(() => {
                setBarToTitleSize();
            }, 100);
            
            window.addEventListener('resize', () => {
                // Verificar si la barra está en la posición del título
                const currentTop = bar.style.top;
                const titlePos = calculateTitlePosition();
                if (currentTop === titlePos || Math.abs(parseFloat(currentTop) - parseFloat(titlePos)) < 5) {
                    setBarToTitleSize();
                }
            });
        }
        
        // Función para calcular la posición de la barra sobre un input
        function calculateBarPosition(inputElement) {
            const containerRect = loginContainer.getBoundingClientRect();
            const inputRect = inputElement.getBoundingClientRect();
            
            const inputId = inputElement.id;
            const label = document.querySelector(`label[for="${inputId}"]`);
            
            let relativeTop;
            let barHeight;
            
            if (label) {
                const labelRect = label.getBoundingClientRect();
                const labelTop = labelRect.top - containerRect.top;
                const inputBottom = inputRect.bottom - containerRect.top;
                relativeTop = labelTop - 5;
                barHeight = (inputBottom - labelTop) + 10;
            } else {
                relativeTop = inputRect.top - containerRect.top - 8;
                barHeight = 64;
            }
            
            calculateBarPosition.barHeight = barHeight;
            return relativeTop + 'px';
        }
        
        // Función para manejar el focus/hover
        function handleFocus(inputElement) {
            const position = calculateBarPosition(inputElement);
            const barHeight = calculateBarPosition.barHeight || 64;
            
            bar.style.top = position;
            bar.style.width = '120%';
            bar.style.left = '-10%';
            bar.style.transform = 'none';
            bar.style.height = barHeight + 'px';
            bar.style.opacity = '1';
            
            if (miniTitle) {
                miniTitle.style.color = '#D4AF37';
            }
            
            allLabels.forEach(label => {
                const originalColor = label.dataset.originalColor || 'rgb(219, 208, 42)';
                label.style.color = originalColor;
            });
            
            const inputId = inputElement.id;
            const label = document.querySelector(`label[for="${inputId}"]`);
            
            if (label) {
                label.style.color = 'white';
                label.style.position = 'relative';
                label.style.zIndex = '10';
            }
        }
        
        let currentHoveredInput = null;
        let mouseLeaveTimeout = null;
        
        // Función para encontrar el input bajo el cursor
        function findInputUnderCursor(x, y) {
            for (const input of allInputs) {
                const rect = input.getBoundingClientRect();
                if (x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom) {
                    return input;
                }
                
                const inputId = input.id;
                const label = document.querySelector(`label[for="${inputId}"]`);
                
                if (label) {
                    const labelRect = label.getBoundingClientRect();
                    if (x >= labelRect.left && x <= labelRect.right && y >= labelRect.top && y <= labelRect.bottom) {
                        return input;
                    }
                }
            }
            return null;
        }
        
        // Manejar movimiento del mouse
        function handleMouseMove(e) {
            if (mouseLeaveTimeout) {
                clearTimeout(mouseLeaveTimeout);
                mouseLeaveTimeout = null;
            }
            
            const inputUnderCursor = findInputUnderCursor(e.clientX, e.clientY);
            
            if (inputUnderCursor && inputUnderCursor !== currentHoveredInput) {
                currentHoveredInput = inputUnderCursor;
                handleFocus(inputUnderCursor);
            } else if (!inputUnderCursor && currentHoveredInput) {
                mouseLeaveTimeout = setTimeout(() => {
                    currentHoveredInput = null;
                    setBarToTitleSize();
                    
                    if (miniTitle) {
                        miniTitle.style.color = 'white';
                    }
                    
                    allLabels.forEach(label => {
                        const originalColor = label.dataset.originalColor || 'rgb(219, 208, 42)';
                        label.style.color = originalColor;
                        label.style.zIndex = '';
                    });
                }, 150);
            }
        }
        
        const form = document.getElementById('loginForm');
        if (form) {
            form.addEventListener('mousemove', handleMouseMove);
            form.addEventListener('mouseleave', () => {
                if (mouseLeaveTimeout) {
                    clearTimeout(mouseLeaveTimeout);
                    mouseLeaveTimeout = null;
                }
                currentHoveredInput = null;
                setBarToTitleSize();
                
                if (miniTitle) {
                    miniTitle.style.color = 'white';
                }
                
                allLabels.forEach(label => {
                    const originalColor = label.dataset.originalColor || 'rgb(219, 208, 42)';
                    label.style.color = originalColor;
                    label.style.zIndex = '';
                });
            });
        }
        
        // Event listeners para cada input
        allInputs.forEach(input => {
            input.addEventListener('mouseenter', () => {
                if (mouseLeaveTimeout) {
                    clearTimeout(mouseLeaveTimeout);
                    mouseLeaveTimeout = null;
                }
                currentHoveredInput = input;
                handleFocus(input);
            });
            
            input.addEventListener('focus', () => {
                if (mouseLeaveTimeout) {
                    clearTimeout(mouseLeaveTimeout);
                    mouseLeaveTimeout = null;
                }
                currentHoveredInput = input;
                handleFocus(input);
            });
            
            input.addEventListener('blur', () => {
                setTimeout(() => {
                    if (document.activeElement !== input) {
                        currentHoveredInput = null;
                        setBarToTitleSize();
                        
                        if (miniTitle) {
                            miniTitle.style.color = 'white';
                        }
                        
                        allLabels.forEach(label => {
                            const originalColor = label.dataset.originalColor || 'rgb(219, 208, 42)';
                            label.style.color = originalColor;
                            label.style.zIndex = '';
                        });
                    }
                }, 200);
            });
            
            const inputId = input.id;
            const label = document.querySelector(`label[for="${inputId}"]`);
            if (label) {
                label.addEventListener('mouseenter', () => {
                    if (mouseLeaveTimeout) {
                        clearTimeout(mouseLeaveTimeout);
                        mouseLeaveTimeout = null;
                    }
                    currentHoveredInput = input;
                    handleFocus(input);
                });
            }
        });
    });
    
    // Ocultar automáticamente el mensaje "El usuario no está registrado." después de 3 segundos
    document.addEventListener('DOMContentLoaded', function() {
        const errorMessage = document.getElementById('error-message');
        if (errorMessage) {
            const errorText = errorMessage.textContent || errorMessage.innerText;
            if (errorText.includes('El usuario no está registrado.')) {
                setTimeout(function() {
                    errorMessage.style.transition = 'opacity 0.5s ease-out';
                    errorMessage.style.opacity = '0';
                    setTimeout(function() {
                        errorMessage.style.display = 'none';
                    }, 500);
                }, 3000);
            }
        }
    });
    </script>

    <a href="https://wa.me/584144987063" target="_blank" class="whatsapp-float" aria-label="Contactar por WhatsApp">
        <div class="whatsapp-scene">
            <div class="whatsapp-coin">
                <div class="whatsapp-face front">
                    <div class="whatsapp-logo"></div>
                    <div class="whatsapp-shine"></div>
                </div>
                <div class="whatsapp-face back">
                    <div class="whatsapp-logo"></div>
                    <div class="whatsapp-shine"></div>
                </div>
            </div>
        </div>
    </a>

    <style>
    
    .whatsapp-float {
        position: fixed;
        bottom: 20px;
        left: 20px;
        z-index: 9999;
        text-decoration: none;
        width: 70px;
        height: 70px;
        display: flex;
        align-items: center;
        justify-content: center;
        perspective: 400px;
    }
    
    .whatsapp-scene {
        width: 70px;
        height: 70px;
        display: flex;
        align-items: center;
        justify-content: center;
        perspective: 400px;
        transition: transform 0.3s ease;
    }
    
    .whatsapp-coin {
        width: 70px;
        height: 70px;
        position: relative;
        transform-style: preserve-3d;
        animation: rotateCoin 3.8s linear infinite;
        transition: transform 0.3s ease;
    }
    
    .whatsapp-float:hover .whatsapp-coin {
        animation-play-state: paused;
    }
    
    .whatsapp-float:hover .whatsapp-scene {
        transform: scale(1.1);
    }
    
    @keyframes rotateCoin {
        0% { transform: rotateY(0deg); }
        100% { transform: rotateY(360deg); }
    }
    
    .whatsapp-face {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        backface-visibility: hidden;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
    }
    
    /* Cara frontal */
    .whatsapp-face.front {
        background: radial-gradient(circle at 50% 50%, #25D366 0%, #128C7E 100%);
        background-clip: padding-box;
    }
    
    /* Cara trasera */
    .whatsapp-face.back {
        background: radial-gradient(circle at 50% 50%, #128C7E 0%, #25D366 100%);
        transform: rotateY(180deg) scaleX(-1);
    }
    
    /* Logo WhatsApp centrado con efecto 3D */
    .whatsapp-logo {
        background-image: url('https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg');
        background-repeat: no-repeat;
        background-position: center;
        background-size: 70%;
        width: 100%;
        height: 100%;
        filter:
            drop-shadow(0 2px 3px rgba(0, 0, 0, 0.35))
            drop-shadow(0 -1px 2px rgba(255, 255, 255, 0.2))
            drop-shadow(0 0 4px rgba(255, 255, 255, 0.4));
        transform: translateZ(4px);
    }
    
    /* Capa de reflejo (brillo superior animado) */
    .whatsapp-shine {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: radial-gradient(circle at 30% 20%, rgba(255,255,255,0.35), transparent 60%);
        mix-blend-mode: screen;
        opacity: 0.8;
        animation: shineMove 4s ease-in-out infinite alternate;
        pointer-events: none;
    }
    
    @keyframes shineMove {
        0% { transform: rotateZ(0deg) scale(1); opacity: 0.8; }
        100% { transform: rotateZ(20deg) scale(1.05); opacity: 0.4; }
    }
    
    @media (max-width: 768px) {
        .whatsapp-float {
            width: 60px;
            height: 60px;
            bottom: 15px;
            left: 15px;
            perspective: 300px;
        }
        
        .whatsapp-scene {
            width: 60px;
            height: 60px;
            perspective: 300px;
        }
        
        .whatsapp-coin {
            width: 60px;
            height: 60px;
        }
    }
    /* Estilos para reducir el tamaño del chatbot Chatbase */
    iframe[src*="chatbase"], 
    iframe[id*="chatbase"],
    div[id*="chatbase"],
    div[class*="chatbase"],
    #chatbase-widget,
    .chatbase-widget {
        width: 320px !important;
        height: 500px !important;
        max-width: 320px !important;
        max-height: 500px !important;
    }
    /* Reducir el tamaño del botón flotante también */
    button[class*="chatbase"],
    div[class*="chatbase-button"],
    #chatbase-button {
        width: 56px !important;
        height: 56px !important;
    }
    footer {
        background: transparent;
        color: #000;
        text-align: center;
        padding: 1rem 0;
        width: 100%;
        font-size: 0.9rem;
        position: relative;
    }
    footer p {
        margin-bottom: 0.5rem;
        color: #D4AF37;
        font-weight: bold;
        background: white;
        display: inline-block;
        padding: 8px 16px;
        border-radius: 5px;
        border: 2px solid #D4AF37;
    }
    footer .social-icons {
        display: flex;
        flex-direction: row;
        justify-content: center;
        align-items: center;
        gap: 10px;
        margin-top: 0.5rem;
    }
    .card {
        position: relative;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        background: #ecddab;
        box-shadow: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.24);
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        overflow: visible;
        height: 80px;
        width: 380px;
        margin: 0 auto;
        border-radius: 5px;
        gap: 0.75rem;
        padding: 0 1rem;
    }
    .card svg {
        height: 25px;
    }
    .card::before {
        content: "Social Media";
        position: absolute;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        transition: 0.25s linear;
        z-index: 1;
        left: 0;
        top: 0;
        background-color: white;
        color: #D4AF37;
        font-family: 'Caviar Dreams', sans-serif;
        font-size: 24px;
        font-weight: 700;
        border-radius: 5px;
    }
    .card:hover {
        box-shadow: 0 14px 28px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
    }
    .card:hover::before {
        opacity: 0;
        transform: translateY(-100%);
    }
    .card .iso-pro {
        position: relative;
        z-index: 0;
        opacity: 0;
        transition: 0.5s;
    }
    .card:hover .iso-pro {
        opacity: 1;
        z-index: 2;
    }
    .socialContainer {
        transition: all 0.3s;
        padding: 1rem;
        height: 60px;
        width: 60px;
        border-radius: 100%;
        color: rgb(255, 174, 0);
        fill: currentColor;
        box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.3),
            inset 0 0 5px rgba(255, 255, 255, 0.5), 0 5px 5px rgba(0, 0, 0, 0.164);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        cursor: pointer;
        background-color: white;
    }
    .socialSvg {
        width: 24px;
        height: 24px;
        transition: all 0.3s;
        color: rgb(255, 174, 0);
        fill: currentColor;
    }
    .socialSvg path {
        fill: currentColor;
    }
    .iso-pro:hover .socialContainer {
        transform: translate(5px, -5px);
    }
    .iso-pro span {
        opacity: 0;
        position: absolute;
        top: 0;
        left: 0;
        border: 2px solid;
        border-color: currentColor;
        box-shadow: inset 0 0 20px rgba(255, 255, 255, 0.3),
            inset 0 0 5px rgba(255, 255, 255, 0.5), 0 5px 5px rgba(0, 0, 0, 0.164);
        border-radius: 50%;
        transition: all 0.3s;
        height: 60px;
        width: 60px;
        pointer-events: none;
    }
    .iso-pro:hover span {
        opacity: 1;
    }
    .iso-pro:hover span:nth-child(1) {
        opacity: 0.2;
    }
    .iso-pro:hover span:nth-child(2) {
        opacity: 0.4;
        transform: translate(5px, -5px);
    }
    .iso-pro:hover span:nth-child(3) {
        opacity: 0.6;
        transform: translate(10px, -10px);
    }
    .iso-pro.containerOne span {
        border-color: #d62976;
        color: #d62976;
    }
    .iso-pro.containerTwo span {
        border-color: #1877f2;
        color: #1877f2;
    }
    .iso-pro.containerThree span {
        border-color: #0072b1;
        color: #0072b1;
    }
    .iso-pro.containerFour span {
        border-color: #ea4335;
        color: #ea4335;
    }
    .iso-pro.containerOne:hover .socialContainer {
        background-color: #d62976;
    }
    .iso-pro.containerTwo:hover .socialContainer {
        background-color: #1877f2;
    }
    .iso-pro.containerThree:hover .socialContainer {
        background-color: #0072b1;
    }
    .iso-pro.containerFour:hover .socialContainer {
        background-color: #ea4335;
    }
    </style>

    <footer>
        <p>2014-2025 EAC. Valencia - Carabobo, Venezuela. RIF:V18613767-8.</p>
        <div class="social-icons">
            <div class="card">
                <div class="iso-pro containerFour">
                    <span></span>
                    <span></span>
                    <span></span>
                    <a href="https://mail.google.com/mail/?view=cm&fs=1&to=espaciosarquitectonicos.cc@gmail.com"
                        aria-label="Gmail" target="_blank">
                        <div class="socialContainer containerFour">
                            <svg class="socialSvg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                            </svg>
                        </div>
                    </a>
                </div>
                <div class="iso-pro containerThree">
                    <span></span>
                    <span></span>
                    <span></span>
                    <a href="https://www.linkedin.com/company/eac-construcciones" aria-label="LinkedIn"
                        target="_blank">
                        <div class="socialContainer containerThree">
                            <svg class="socialSvg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/>
                            </svg>
                        </div>
                    </a>
                </div>
                <div class="iso-pro containerTwo">
                    <span></span>
                    <span></span>
                    <span></span>
                    <a href="https://www.facebook.com/profile.php?id=61573840108046" aria-label="Facebook" target="_blank">
                        <div class="socialContainer containerTwo">
                            <svg class="socialSvg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                        </div>
                    </a>
                </div>
                <div class="iso-pro containerOne">
                    <span></span>
                    <span></span>
                    <span></span>
                    <a href="https://www.instagram.com/esp.arquitectonicos_cc?igsh=MWk5Zzd4MzhwYjU3cA==" aria-label="Instagram"
                        target="_blank">
                        <div class="socialContainer containerOne">
                            <svg class="socialSvg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.666.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                            </svg>
                        </div>
                    </a>
                </div>
            </div>
        </div>
        <div class="footer-image-container">
            <div class="footer-image-title">AFILIADO DE:</div>
            <div class="footer-image-card">
                <div class="footer-image-card2">
                    <img src="https://i.imgur.com/2L0yJHC.jpg" alt="EAC Footer">
                </div>
            </div>
        </div>
    </footer>
    <?php 
    require_once '../includes/chatbase_config.php';
    require_once '../includes/chatbase_widget.php';
    ?>
</body>

</html>