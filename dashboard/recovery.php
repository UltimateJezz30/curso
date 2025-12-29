<?php
session_start();
require_once('../modelo/conexion.php');
if (file_exists(__DIR__ . '/../config_produccion.php')) {
    require_once(__DIR__ . '/../config_produccion.php');
}
if (file_exists(__DIR__ . '/../includes/resend_config.php')) {
    require_once(__DIR__ . '/../includes/resend_config.php');
}
require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mensaje = '';
$tipo_mensaje = '';

// Verificar si las columnas de reset existen
try {
    $checkResetColumns = $bd->query("SHOW COLUMNS FROM usuario LIKE 'reset_token'");
    $hasResetFields = $checkResetColumns->rowCount() > 0;
} catch (Exception $e) {
    $hasResetFields = false;
}

function enviarCorreo($para, $nombre, $asunto, $cuerpo) {
    if (defined('RESEND_ENABLED') && RESEND_ENABLED && function_exists('enviarCorreoResend')) {
        $resp = enviarCorreoResend($para, $asunto, $cuerpo);
        if ($resp !== false) {
            return true;
        }
    }
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = defined('SMTP_USERNAME') ? SMTP_USERNAME : 'espaciosarquitectonicos.cc@gmail.com';
        $mail->Password = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : 'rhtu ywrw clne zacf';
        $mail->SMTPSecure = defined('SMTP_SECURE') ? SMTP_SECURE : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : $mail->Username;
        $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'EAC';
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($para, $nombre);
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $cuerpo;
        $mail->CharSet = 'UTF-8';
        $mail->send();
        return true;
    } catch (Exception $e) {
        throw new Exception("Error al enviar el correo: {$mail->ErrorInfo}");
    }
}

if (isset($_GET['token'])) {
    try {
        $token = $_GET['token'];
        
        if ($hasResetFields) {
            $query = "SELECT * FROM usuario WHERE reset_token = ? AND reset_expira > NOW()";
            $stmt = $bd->prepare($query);
            $stmt->execute([$token]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $usuario = null;
        }

        if (!$usuario) {
            $mensaje = "El enlace ha expirado o no es válido";
            $tipo_mensaje = "error";
        }
    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nueva_clave'])) {
    try {
        $token = $_POST['token'];
        $nueva_clave = $_POST['nueva_clave'];
        $confirmar_clave = $_POST['confirmar_clave'];

        if ($nueva_clave !== $confirmar_clave) {
            $mensaje = "Las contraseñas no coinciden";
            $tipo_mensaje = "error";
        } else {
            if ($hasResetFields) {
                $query = "SELECT * FROM usuario WHERE reset_token = ? AND reset_expira > NOW()";
                $stmt = $bd->prepare($query);
                $stmt->execute([$token]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($usuario) {
                    $clave_hash = password_hash($nueva_clave, PASSWORD_DEFAULT);
                    $query = "UPDATE usuario SET clave = ?, reset_token = NULL, reset_expira = NULL WHERE documento_identidad = ?";
                    $stmt = $bd->prepare($query);
                    $stmt->execute([$clave_hash, $usuario['documento_identidad']]);

                    $mensaje = "Tu contraseña ha sido actualizada correctamente";
                    $tipo_mensaje = "success";
                    header("refresh:2;url=login.php");
                } else {
                    $mensaje = "El enlace ha expirado o no es válido";
                    $tipo_mensaje = "error";
                }
            } else {
                $mensaje = "La funcionalidad de recuperación de contraseña no está disponible. Por favor, contacta al administrador.";
                $tipo_mensaje = "error";
            }
        }
    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['correo'])) {
    $correo = trim($_POST['correo']);
    
    if (empty($correo)) {
        $mensaje = "Por favor, ingrese su correo electrónico";
        $tipo_mensaje = "error";
    } else {
        try {
            $query = "SELECT * FROM usuario WHERE correo = ?";
            $stmt = $bd->prepare($query);
            $stmt->execute([$correo]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                // Verificar si las columnas existen, si no, crearlas
                if (!$hasResetFields) {
                    try {
                        $bd->exec("ALTER TABLE usuario ADD COLUMN reset_token VARCHAR(64) NULL");
                        $bd->exec("ALTER TABLE usuario ADD COLUMN reset_expira DATETIME NULL");
                        $hasResetFields = true;
                    } catch (PDOException $e) {
                        $mensaje = "Error al configurar la recuperación de contraseña. Por favor, contacta al administrador.";
                        $tipo_mensaje = "error";
                        $usuario = null;
                    }
                }
                
                if ($usuario && $hasResetFields) {
                    $token = bin2hex(random_bytes(32));
                    $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));

                    $query = "UPDATE usuario SET reset_token = ?, reset_expira = ? WHERE correo = ?";
                    $stmt = $bd->prepare($query);
                    $stmt->execute([$token, $expira, $correo]);

                    $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? 'https' : 'http';
                    $basePath = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                    $reset_link = $scheme . "://" . $_SERVER['HTTP_HOST'] . $basePath . "/recovery.php?token=" . $token;

                    $asunto = "Recuperación de Contraseña - EAC";
                    $mensaje_correo = "
                    <html>
                    <body style='font-family: Caviar Dreams, sans-serif; line-height: 1.7; color: #333;'>
                        <div style='max-width: 600px; margin: 0 auto;'>
                            <h2 style='color: #D4AF37; margin: 0 0 14px;'>Recuperación de Contraseña</h2>
                            <p style='margin: 0 0 10px;'>Hola " . htmlspecialchars($usuario['nombres']) . ", has solicitado restablecer tu contraseña.</p>
                            <p style='margin: 0 0 10px;'>Haz clic en el siguiente enlace para restablecerla:</p>
                            <br><br>
                            <p style='text-align: center; margin: 0;'>
                                <a href='" . $reset_link . "' style='background-color: #D4AF37; color: white; padding: 12px 22px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: 600;'>Restablecer Contraseña</a>
                            </p>
                            <br><br>
                            <p style='margin: 0 0 8px;'>O copia y pega este enlace en tu navegador:</p>
                            <br><br>
                            <p style='margin: 0 0 14px;'>" . $reset_link . "</p>
                            <br><br>
                            <p style='margin: 0 0 6px;'>Este enlace expirará en 1 hora. Si no solicitaste este cambio, puedes ignorar este correo.</p>
                            <br>
                            <p style='margin: 14px 0 0;'>Saludos, Equipo EAC</p>
                        </div>
                    </body>
                    </html>";

                    try {
                        if (enviarCorreo($correo, $usuario['nombres'], $asunto, $mensaje_correo)) {
                            $mensaje = "Se ha enviado un enlace a tu correo para restablecer tu contraseña";
                            $tipo_mensaje = "success";
                        }
                    } catch (Exception $e) {
                        $mensaje = "Error al enviar el correo: " . $e->getMessage();
                        $tipo_mensaje = "error";
                    }
                }
            } else {
                $mensaje = "No existe una cuenta asociada a este correo electrónico";
                $tipo_mensaje = "error";
            }
        } catch (Exception $e) {
            $mensaje = "Error: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - EAC</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        margin: 0;
    }
    header {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1000;
        display: flex;
        justify-content: center;
        padding: 1rem;
        transition: opacity 0.3s ease;
        opacity: 1;
        background: transparent;
    }
    header.transparent {
        opacity: 0;
        pointer-events: none;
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
        overflow: visible;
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
        opacity: 0;
        transition: opacity 0.25s ease 0.1s;
    }
    .nav-wrapper:hover .nav-trigger {
        opacity: 1;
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
        flex-direction: row;
        align-items: center;
        gap: 1.2rem;
        opacity: 0;
        transform: translateX(0);
        pointer-events: none;
        transition: opacity 0.25s ease 0.1s;
        white-space: nowrap;
        overflow: visible;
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
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center;
        justify-content: flex-start;
        gap: 0.75rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    nav[aria-label="Main Navigation"] ul li {
        list-style: none;
        display: inline-flex !important;
        align-items: center;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu {
        position: relative !important;
        overflow: visible !important;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu > a {
        pointer-events: auto !important;
        position: relative;
        z-index: 10;
    }
    nav[aria-label="Main Navigation"] ul {
        overflow: visible !important;
    }
    nav[aria-label="Main Navigation"] {
        overflow: visible !important;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown {
        position: absolute !important;
        top: calc(100% + 5px) !important;
        right: 0 !important;
        background: rgba(255,255,255,0.98) !important;
        padding: 0.5rem 0.75rem !important;
        border-radius: 12px !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 0.35rem !important;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s ease, visibility 0.2s ease !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        border: 1px solid rgba(212,175,55,0.3) !important;
        z-index: 10000 !important;
        visibility: hidden;
        min-width: 180px !important;
        white-space: nowrap !important;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu:hover .dropdown,
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown:hover {
        opacity: 1 !important;
        pointer-events: auto !important;
        visibility: visible !important;
        display: flex !important;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown .nav-link {
        color: #ecddab;
        padding: 0.5rem 0.75rem;
        border-radius: 999px;
        white-space: nowrap;
        transition: color 0.5s ease;
        position: relative;
        z-index: 1;
        display: block;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown .nav-link::before {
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
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown .nav-link:hover::before {
        transform: scaleY(1);
        opacity: 1;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown .nav-link::after {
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
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown .nav-link:hover::after {
        transform: scaleY(1);
        opacity: 1;
        background-color: #ecddab;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu .dropdown .nav-link:hover {
        background-color: transparent;
        color: #ffffff;
    }
    main {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 2rem;
        min-height: calc(100vh - 180px);
        margin-top: 7rem;
        margin-bottom: 7rem;
    }
    .recovery-container {
        background-color: white;
        padding: 2rem;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
        width: 100%;
        max-width: 400px;
        margin-top: 7rem;
        color: #333;
        position: relative;
    }
    .recovery-container:before {
        content: '';
        position: absolute;
        top: -20px;
        left: -20px;
        right: -20px;
        bottom: -20px;
        border-radius: 12px;
        z-index: -1;
        background-color: none;
        border: 6px solid white;
    }
    .recovery-container:after {
        content: '';
        position: absolute;
        top: -26px;
        left: -26px;
        right: -26px;
        bottom: -26px;
        border-radius: 14px;
        z-index: -2;
        background-color: transparent;
        border: 5px solid #D4AF37;
    }
    .content-header {
        text-align: center;
        margin-bottom: 2rem;
    }
    .content-header h1 {
        color: #D4AF37;
        margin-bottom: 0.5rem;
    }
    .content-header p {
        color: #666;
    }
    .recovery-container form {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding-left: 2em;
        padding-right: 2em;
        padding-bottom: 0.4em;
        background-color: transparent;
        border-radius: 25px;
        transition: 0.4s ease-in-out;
    }
    .recovery-container:hover form {
        background-color: rgba(0, 0, 0, 0.05);
        transform: scale(0.98);
        border-radius: 20px;
    }
    .recovery-container:hover {
        box-shadow: 0px 0px 60px 8px rgba(212, 175, 55, 0.8);
    }
    .form-group {
        margin-bottom: 1.5rem;
    }
    label {
        display: block;
        margin-bottom: 0.5rem;
        color: #333;
        font-weight: 500;
    }
    .password-container {
        position: relative;
        width: 100%;
    }
    .password-container input {
        width: 100%;
        padding: 0.8rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
        transition: border-color 0.3s;
    }
    .password-container input:focus {
        border-color: #D4AF37;
        outline: none;
    }
    .recovery-container input[type="email"] {
        width: 100%;
        padding: 0.8rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
        transition: border-color 0.3s;
    }
    .recovery-container input[type="email"]:focus {
        border-color: #D4AF37;
        outline: none;
    }
    .toggle-password {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #666;
        transition: color 0.3s;
    }
    .toggle-password:hover {
        color: #D4AF37;
    }
    .btn-submit {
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
    .btn-submit::before {
        position: absolute;
        content: attr(data-text);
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
        top: 50%;
        left: 50.25%;
        transform: translate(-50%, -50%);
    }
    .btn-submit:hover {
        background-position: right;
        transition-duration: 1s;
    }
    .btn-submit:hover::before {
        background-position: right;
        transition-duration: 1s;
    }
    .btn-submit:active {
        transform: scale(0.95);
    }
    .alert {
        padding: 1rem;
        border-radius: 4px;
        margin-bottom: 1rem;
        text-align: center;
    }
    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .back-link {
        display: block;
        text-align: center;
        margin-top: 1rem;
        color: #666;
        text-decoration: none;
        transition: color 0.3s;
    }
    .back-link:hover {
        color: #D4AF37;
    }
    .icon {
        font-size: 3rem;
        color: #D4AF37;
        margin-bottom: 1rem;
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
    @media (max-width: 768px) {
        .white-bar {
            flex-direction: column;
            padding: 10px;
            width: 95%;
        }
        .logo {
            margin-left: 0;
        }
        nav[aria-label="Main Navigation"] {
            margin-right: 0;
            width: 100%;
        }
        nav[aria-label="Main Navigation"] ul {
            flex-direction: column;
            gap: 10px;
            text-align: center;
            margin-top: 10px;
            width: 100%;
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
    .whatsapp-face.front {
        background: radial-gradient(circle at 50% 50%, #25D366 0%, #128C7E 100%);
        background-clip: padding-box;
    }
    .whatsapp-face.back {
        background: radial-gradient(circle at 50% 50%, #128C7E 0%, #25D366 100%);
        transform: rotateY(180deg) scaleX(-1);
    }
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
                        <?php if (isset($_SESSION['user_email']) && isset($nombre_completo)): ?>
                        <li class="user-menu">
                            <a class="nav-link" href="#"><?php echo htmlspecialchars($nombre_completo); ?> <i class="fas fa-user"></i></a>
                            <div class="dropdown">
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
        <div class="recovery-container">
            <?php if (isset($_GET['token'])): ?>
                <div class="content-header">
                    <i class="fas fa-key icon"></i>
                    <h1>Nueva Contraseña</h1>
                    <p>Ingresa y confirma tu nueva contraseña</p>
                </div>

                <?php if (!empty($mensaje)): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>

                <?php if ($usuario): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                        <div class="form-group">
                            <label for="nueva_clave" style="color: rgb(219, 208, 42);">Nueva Contraseña:</label>
                            <div class="password-container">
                                <input type="password" id="nueva_clave" name="nueva_clave" required>
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('nueva_clave')"></i>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirmar_clave" style="color: rgb(219, 208, 42);">Confirmar Contraseña:</label>
                            <div class="password-container">
                                <input type="password" id="confirmar_clave" name="confirmar_clave" required>
                                <i class="fas fa-eye toggle-password" onclick="togglePassword('confirmar_clave')"></i>
                            </div>
                        </div>
                        <button type="submit" class="btn-submit" data-text="Cambiar Contraseña">
                            Cambiar Contraseña
                        </button>
                    </form>

                    <script>
                    function togglePassword(inputId) {
                        const input = document.getElementById(inputId);
                        const icon = input.nextElementSibling;
                        
                        if (input.type === 'password') {
                            input.type = 'text';
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        } else {
                            input.type = 'password';
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        }
                    }

                    function handlePasswordCopy(e) {
                        const selectedText = window.getSelection().toString();
                        
                        if (selectedText) {

                            e.preventDefault();
                            
                            navigator.clipboard.writeText(selectedText)
                                .then(() => {
                                    console.log('Texto copiado exitosamente');
                                })
                                .catch(err => {
                                    console.error('Error al copiar texto: ', err);
                                });
                        }
                    }

                    document.getElementById('nueva_clave').addEventListener('keydown', function(e) {

                        if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                            handlePasswordCopy(e);
                        }
                    });

                    document.getElementById('confirmar_clave').addEventListener('keydown', function(e) {
                        if ((e.ctrlKey || e.metaKey) && e.key === 'c') {
                            handlePasswordCopy(e);
                        }
                    });

                    document.getElementById('nueva_clave').addEventListener('copy', handlePasswordCopy);
                    document.getElementById('confirmar_clave').addEventListener('copy', handlePasswordCopy);
                    </script>
                <?php endif; ?>

            <?php else: ?>

                <div class="content-header">
                    <i class="fas fa-lock icon"></i>
                    <h1 style="color: rgb(219, 208, 42);">Recuperar Contraseña</h1>
                    <p style="color: rgb(219, 208, 42);">Ingresa tu correo electrónico para recibir las instrucciones</p>
                </div>

                <?php if (!empty($mensaje)): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="correo" style="color: rgb(219, 208, 42);">Correo Electrónico:</label>
                        <input type="email" id="correo" name="correo" required 
                               placeholder="Ingresa tu E-mail">
                    </div>

                    <button type="submit" class="btn-submit" data-text="Enviar Instrucciones">
                        Enviar Instrucciones
                    </button>
                </form>
            <?php endif; ?>

            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left" style="color: rgb(219, 208, 42);"></i> <span style="color: rgb(219, 208, 42);">Volver al Inicio de Sesión</span>
            </a>
        </div>
    </main>

    <script>
    // Ocultar mensajes de alerta automáticamente después de 3 segundos
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.5s ease-out';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            }, 3000);
        });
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
