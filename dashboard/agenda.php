<?php
session_start();
require_once "../modelo/conexion.php";

if (!isset($_SESSION['user_email'])) {
    echo "<script>
        alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
        window.location.replace('../dashboard/login.php');
    </script>";
    exit();
}

$user_email = $_SESSION['user_email'];
$user_rol = null;
$nav_foto_perfil = null;
// Obtener el rol de la sesión si está disponible
if (isset($_SESSION['rol'])) {
    $user_rol = $_SESSION['rol'];
}

$query = "SELECT nombres, apellidos, documento_identidad, id_rol, foto_perfil FROM usuario WHERE correo = ?";
$stmt = $bd->prepare($query);
$stmt->execute([$user_email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $nombre_completo = $user['nombres'] . " " . $user['apellidos'];
    // Si no estaba en la sesión, obtenerlo de la base de datos
    if ($user_rol === null) {
        $user_rol = $user['id_rol'];
    }

    $nombres = explode(" ", trim($user['nombres']));
    $apellidos = explode(" ", trim($user['apellidos']));
    
    $inicial_nombre = strtoupper(substr($nombres[0], 0, 1));
    $inicial_apellido = strtoupper(substr($apellidos[0], 0, 1));
    $codigo_usuario = $inicial_nombre . $inicial_apellido;
    // Foto de perfil solo para roles 2 y 3 con imagen válida
    if (!empty($user['foto_perfil']) && $user['foto_perfil'] !== 'img/perfiles/default-avatar.png') {
        if (in_array((int)$user_rol, [2, 3], true)) {
            $foto_perfil_path = $user['foto_perfil'];
            if (strpos($foto_perfil_path, 'http://') === 0 || strpos($foto_perfil_path, 'https://') === 0) {
                $nav_foto_perfil = $foto_perfil_path;
            } else {
                $nav_foto_perfil = '../' . ltrim($foto_perfil_path, '/');
            }
        }
    }
} else {
    $nombre_completo = "Usuario";
    $codigo_usuario = "XX";
}

$fecha_actual = date('d/m/Y');

function getLastNumber($prefix) {
    global $bd;
    $query = "SELECT id_agenda FROM agenda WHERE id_agenda LIKE ? ORDER BY id_agenda DESC LIMIT 1";
    $stmt = $bd->prepare($query);
    $stmt->execute([$prefix . "%"]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $lastNumber = intval(substr($result['id_agenda'], -3));
        return $lastNumber + 1;
    }
    return 1;
}

$lastNumber = getLastNumber($codigo_usuario);
$codigo_solicitud = $codigo_usuario . str_pad($lastNumber, 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Consulta - EAC</title>
    <?php include 'loader-assets.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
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
        align-items: center;
        gap: 1.2rem;
        opacity: 0;
        transform: translateX(0);
        pointer-events: none;
        transition: opacity 0.25s ease 0.1s;
        white-space: nowrap;
        overflow: visible;
    }
    .nav-links ul li.user-menu {
        pointer-events: auto !important;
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
.nav-link.nav-link-user {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}
.nav-user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    overflow: hidden;
    border: 2px solid #ecddab;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.15);
}
.nav-user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.nav-user-name {
    max-width: 220px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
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
    flex-direction: column;
    align-items: center;
    padding: 0 2rem;
    width: 100%;
    margin: 0 auto;
    position: relative;
}
.contact {
    --bg-light: #efefef;
    --bg-dark: #707070;
    --clr: #D4AF37;
    --clr-alpha: #9c9c9c60;
    margin-top: 12rem;
    margin-left: auto;
    margin-right: auto;
    margin-bottom: 8rem;
    top: 15px;
    background: transparent;
    border-radius: 8px;
    padding: 30px;
    width: 100%;
    max-width: 500px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    position: relative;
    transform: none;
    border: 5px solid #D4AF37;
}
.contact::before {
    content: '';
    position: absolute;
    top: -10px;
    left: -10px;
    right: -10px;
    bottom: -10px;
    border: 4px solid #D4AF37;
    border-radius: 12px;
    z-index: -1;
    background-color: transparent;
}
.contact::after {
    content: '';
    position: absolute;
    top: -18px;
    left: -18px;
    right: -18px;
    bottom: -18px;
    border: 4px solid white;
    border-radius: 16px;
    z-index: -2;
    background-color: transparent;
}
.contact h2 {
    text-align: center;
    color: #D4AF37;
    margin-bottom: 2rem;
    font-size: 2.25rem;
}
.contact form {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
    width: 100%;
}
.contact .input-span {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.contact input[type="text"],
.contact input[type="datetime-local"],
.contact textarea {
    border-radius: 0.5rem;
    padding: 1rem 0.75rem;
    width: 100%;
    border: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background-color: var(--clr-alpha);
    outline: 2px solid var(--bg-dark);
    font-size: 1rem;
    font-family: 'Caviar Dreams', sans-serif;
    box-sizing: border-box;
}
.contact input[type="text"]:focus,
.contact input[type="datetime-local"]:focus,
.contact textarea:focus {
    outline: 2px solid var(--clr);
}
.contact textarea:focus {
    background-color: white;
}
.contact input[type="datetime-local"]:focus,
.contact input#direccion_obra:focus {
    background-color: white;
}
.contact input[type="text"][readonly] {
    background-color: #e0e0e0;
    cursor: not-allowed;
}
.contact input[name="documento_identidad"] {
    background-color: white !important;
}
.contact input#direccion_registrada {
    background-color: white !important;
}
.contact form > div[style*="display: flex"] input[type="text"],
.contact form > div[style*="display: flex"] input[type="datetime-local"] {
    width: 45% !important;
}
.contact form .container input[type="text"] {
    width: 70% !important;
}
.contact form .container input[type="checkbox"] {
    width: auto !important;
}
.contact textarea {
    min-height: 150px;
    resize: vertical;
}
.contact button {
    padding: 1rem 0.75rem;
    width: 100%;
    max-width: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    border-radius: 3rem;
    background-color: var(--bg-dark);
    color: var(--bg-light);
    border: none;
    cursor: pointer;
    transition: all 300ms;
    font-weight: 600;
    font-size: 0.9rem;
    margin: 0 auto;
}
.contact button:hover {
    background-color: var(--clr);
    color: var(--bg-dark);
}
.contact .submit-btn,
.submit-btn {
    --btn-width: 140px;
    --btn-height: 45px;
    --btn-font-size: 16px;
    --btn-border-radius: 10px;
    
    width: var(--btn-width) !important;
    height: var(--btn-height) !important;
    max-width: var(--btn-width) !important;
    min-width: var(--btn-width) !important;
    padding: 0 !important;
    
    border: none;
    border-radius: var(--btn-border-radius);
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
    font-size: var(--btn-font-size);
    font-weight: bold;
}
.submit-btn::before {
    position: absolute;
    content: "Enviar Mensaje";
    color: #ffd277;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 97%;
    height: 90%;
    border-radius: calc(var(--btn-border-radius) - 2px);
    transition-duration: 1s;
    background-color: rgba(255, 255, 255, 0.9);
    background-size: 200%;
    font-family: 'Caviar Dreams', sans-serif;
    font-size: var(--btn-font-size);
    font-weight: bold;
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
footer {
    background: transparent;
    color: #000;
    text-align: center;
    padding: 1rem 0;
    width: 100%;
    margin-top: auto;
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
.success-message {
    background-color: #dff0d8;
    color: #3c763d;
    padding: 15px;
    margin-bottom: 20px;
    border: 1px solid #d6e9c6;
    border-radius: 4px;
    text-align: center;
}
.request-number {
    background-color: #f8f9fa;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.9em;
    display: inline-block;
    margin-bottom: 20px;
    border: 1px solid #ddd;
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
                        <li><a class="nav-link" href="../dashboard/agenda.php">Agendar Consulta</a></li>
                        <li class="user-menu" style="position:relative;">
                            <a class="nav-link nav-link-user" href="#">
                                <span class="nav-user-name"><?php echo htmlspecialchars($nombre_completo); ?></span>
                                <?php if (!empty($nav_foto_perfil)): ?>
                                    <span class="nav-user-avatar">
                                        <img src="<?php echo htmlspecialchars($nav_foto_perfil); ?>" alt="Foto de perfil" onerror="this.style.display='none'; this.closest('.nav-user-avatar').style.display='none';">
                                    </span>
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </a>
                            <div class="dropdown">
                                <?php
                                // Determinar la URL del perfil según el rol del usuario
                                if ($user_rol == 3) {
                                    $perfil_url = "../seccione2/perfil.php";
                                } elseif ($user_rol == 2) {
                                    $perfil_url = "../panelAdmin.php?seccion=adminProfile";
                                } else {
                                    // Por defecto o para administradores (id_rol == 1)
                                    $perfil_url = "../panelAdmin.php?seccion=adminProfile";
                                }
                                ?>
                                <a class="nav-link" href="<?php echo $perfil_url; ?>">Perfil</a>
                                <a class="nav-link" href="../seccione2/configuracion.php">Configuración</a>
                                <a class="nav-link" href="cerrar.php">Cerrar Sesión</a>
                            </div>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <section class="contact">
        <h2>
            Prográma tu Reunión
            <span id="request-code"
                style="font-weight: normal; margin-left: 10px;"><?php echo htmlspecialchars($codigo_solicitud); ?></span>
        </h2>
        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
        <div id="success-message" class="success-message">¡Tu solicitud ha sido enviada con éxito!</div>
        <script>
        setTimeout(function() {
            var successMessage = document.getElementById('success-message');
            if (successMessage) {
                successMessage.style.transition = 'opacity 0.5s ease';
                successMessage.style.opacity = '0';
                setTimeout(function() {
                    successMessage.style.display = 'none';
                }, 500);
            }
        }, 3000);
        </script>
        <?php endif; ?>

        <form action="../grabacion/grabaAgenda.php" method="POST" id="solicitudForm">
            <input type="hidden" name="id_agenda" value="<?php echo htmlspecialchars($codigo_solicitud); ?>">
            <textarea name="descripcion" placeholder="Escribe tu mensaje..." required></textarea>
            <div style="display: flex; justify-content: space-between; margin-top: 5px;">
                <input type="text" name="documento_identidad" placeholder="Documento de Identidad"
                    value="<?php echo htmlspecialchars($user['documento_identidad']); ?>" readonly style="width: 45%;">
                <input type="datetime-local" id="fecha_hora" name="fecha_hora" required style="width: 45%;" onclick="this.showPicker ? this.showPicker() : null;">
            </div>
            <div class="container">
                <?php
                $stmt = $bd->prepare("SELECT direccion_completa FROM usuario WHERE correo = ?");
                $stmt->execute([$_SESSION['user_email']]);
                $direccion_usuario = $stmt->fetchColumn();
                ?>
                <div style="display: flex; align-items: center; margin: 5px 0; gap: 10px;">
                    <input type="text" id="direccion_registrada" value="<?php echo htmlspecialchars($direccion_usuario); ?>" readonly style="width: 70%; margin-top: 5px; margin-bottom: 5px;" placeholder="Dirección registrada">
                    <input type="checkbox" id="usar_direccion_registrada" style="margin-left: 5px;">
                </div>

                <input type="text" id="direccion_obra" name="direccion_obra" placeholder="Dirección de la obra" 
                   value="" required style="width: 70%; margin-top: 5px; margin-bottom: 10px;">

                <script>
                document.getElementById('usar_direccion_registrada').addEventListener('change', function() {
                    var direccionRegistrada = document.getElementById('direccion_registrada').value;
                    var direccionObra = document.getElementById('direccion_obra');
                    
                    if (this.checked) {
                        direccionObra.value = direccionRegistrada;
                        direccionObra.readOnly = true;
                        direccionObra.style.backgroundColor = 'white';
                    } else {
                        direccionObra.value = '';
                        direccionObra.readOnly = false;
                        direccionObra.style.backgroundColor = '';
                    }
                });
                </script>
                <script>
                
                document.getElementById('fecha_hora').addEventListener('click', function() {
                    if (this.showPicker) {
                        this.showPicker();
                    }
                });
                </script>
            </div>
            <input type="hidden" name="estatus" value="Pendiente">
            <button type="submit" class="submit-btn">Enviar Mensaje</button>
        </form>
    </section>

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