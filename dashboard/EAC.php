<?php
session_start();
require_once "../modelo/conexion.php";

$nombre_completo = "Iniciar Sesión - Registro";
$user_rol = null;
$nav_foto_perfil = null;
if (isset($_SESSION['user_email'])) {
    $user_email = $_SESSION['user_email'];
    // Obtener el rol de la sesión si está disponible, sino de la base de datos
    if (isset($_SESSION['rol'])) {
        $user_rol = $_SESSION['rol'];
    }
    
    $query = "SELECT nombres, apellidos, id_rol, foto_perfil FROM usuario WHERE correo = ?";
    $stmt = $bd->prepare($query);
    $stmt->execute([$user_email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $nombre_completo = $user['nombres'] . " " . $user['apellidos'];
        // Si no estaba en la sesión, obtenerlo de la base de datos
        if ($user_rol === null) {
            $user_rol = $user['id_rol'];
        }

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
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conócenos - EAC</title>
    <?php include 'loader-assets.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script>
    function showAccessModal(event) {
        if (!<?php echo isset($_SESSION['user_email']) ? 'true' : 'false'; ?>) {
            event.preventDefault();
            alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
            window.location.href = 'login.php';
        }
    }
    </script>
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
nav[aria-label="Main Navigation"] ul li.user-menu {
    pointer-events: auto !important;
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
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
    background: transparent;
    min-height: 500px;
    overflow: hidden;
    box-shadow: none;
}
footer {
    background: transparent;
    color: #000;
    text-align: center;
    padding: 1rem 0;
    width: 100%;
    font-size: 0.9rem;
    margin-top: 5px;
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

footer .card,
.social-icons .card {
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
footer .card svg,
.social-icons .card svg {
    height: 25px;
}
footer .card::before,
.social-icons .card::before {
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
footer .card:hover,
.social-icons .card:hover {
    box-shadow: 0 14px 28px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
}
footer .card:hover::before,
.social-icons .card:hover::before {
    opacity: 0;
    transform: translateY(-100%);
}
footer .card .iso-pro,
.social-icons .card .iso-pro {
    position: relative;
    z-index: 0;
    opacity: 0;
    transition: 0.5s;
}
footer .card:hover .iso-pro,
.social-icons .card:hover .iso-pro {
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

.user-menu {
    position: relative;
}
.dropdown {
    display: none;
    position: absolute;
    right: 0;
    background-color: white;
    min-width: 160px;
    box-shadow: 0px 8px 16px 0px rgba(0, 0, 0, 0.2);
    z-index: 1;
    border-radius: 5px;
}
.dropdown a {
    color: black;
    padding: 12px 16px;
    text-decoration: none;
    display: block;
    text-align: left;
}
.dropdown a:hover {
    background-color: #f1f1f1;
}
.user-menu:hover .dropdown {
    display: block;
}
.values-section {
    color: black;
    margin-top: 150px !important;
    margin-bottom: 200px !important;
    padding-top: 30px;
    padding-bottom: 20px;
}
.commitment-section {
    color: #000000;
    margin-top: 150px !important;
    margin-bottom: 200px !important;
    padding-top: 30px;
    padding-bottom: 20px;
}
.commitment-section .container {
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    padding: 20px;
}
.commitment-section .container .glass {
    position: relative;
    width: 360px;
    height: 250px;
    background: linear-gradient(rgba(255, 255, 255, 0.25), rgba(255, 255, 255, 0.1));
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 25px 25px rgba(0, 0, 0, 0.25);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    transition: 0.5s;
    border-radius: 10px;
    margin: 0 -45px;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    transform: rotate(calc(var(--r) * 1deg));
    padding: 20px;
    box-sizing: border-box;
    overflow: hidden;
}
.commitment-section .container:hover .glass {
    transform: rotate(0deg);
    margin: 0 10px;
}
.commitment-section .container .glass::before {
    content: attr(data-text);
    position: absolute;
    bottom: 0;
    width: 100%;
    height: 40px;
    background: rgba(255, 255, 255, 0.05);
    display: flex;
    justify-content: center;
    align-items: center;
    color: #fff;
    font-weight: bold;
    font-size: 1.1em;
    border-radius: 0 0 10px 10px;
}
.commitment-section .container .glass h3 {
    color: rgb(219, 208, 42);
    text-align: center;
    margin: 0 0 15px 0;
    font-size: 1.3em;
    z-index: 2;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
    font-weight: bold;
    transition: color 0.5s;
}
.commitment-section .container .glass p {
    text-align: justify;
    color: #333;
    margin: 0;
    padding: 0 10px;
    z-index: 2;
    line-height: 1.6;
    font-weight: 500;
    text-shadow: 0.5px 0.5px 1px rgba(255, 255, 255, 0.5);
    transition: color 0.5s;
}
.commitment-section .container .glass:hover {
    background: linear-gradient(rgba(212, 175, 55, 0.7), rgba(212, 175, 55, 0.5));
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}
.commitment-section .container .glass:hover h3 {
    color: white;
}
.commitment-section .container .glass:hover p {
    color: white;
}
.scroll-fade-in {
    opacity: 0.001;
    transform: translateY(50px);
    will-change: transform, opacity;
    transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.8s cubic-bezier(0.16, 1, 0.3, 1),
                filter 0.8s cubic-bezier(0.16, 1, 0.3, 1);
    filter: blur(10px);
    -webkit-filter: blur(10px);
}
.scroll-fade-in.visible {
    opacity: 1;
    transform: translateY(0);
    filter: blur(0);
    -webkit-filter: blur(0);
}
.scroll-fade-soft {
    opacity: 0.001;
    transform: translateY(30px);
    will-change: transform, opacity;
    transition: opacity 1s ease-out,
                transform 1s ease-out;
}
.scroll-fade-soft.visible {
    opacity: 1;
    transform: translateY(0);
}
.scroll-scale-fade {
    opacity: 0.001;
    transform: translateY(50px) scale(0.9);
    will-change: transform, opacity;
    transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.8s cubic-bezier(0.16, 1, 0.3, 1);
}
.scroll-scale-fade.visible {
    opacity: 1;
    transform: translateY(0) scale(1);
}
.scroll-fade-in-delay-1 {
    transition-delay: 0.1s;
}
.scroll-fade-in-delay-2 {
    transition-delay: 0.2s;
}
.scroll-fade-in-delay-3 {
    transition-delay: 0.3s;
}
.scroll-fade-in-delay-4 {
    transition-delay: 0.4s;
}
.history-container {
    margin-bottom: 200px !important;
    margin-top: 0;
    padding-bottom: 20px;
}
.history-card-wrapper {
    position: relative;
    width: 100%;
    max-width: 1000px;
    margin: 0 auto 80px auto;
    display: flex;
    align-items: center;
    gap: 20px;
}
.history-card {
    width: 100%;
    height: 600px;
    perspective: 1000px;
    flex: 1;
}
.history-card-inner {
    width: 100%;
    height: 100%;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.999s;
}
.history-card.flipped .history-card-inner {
    transform: rotateY(180deg);
}
.history-card-arrow {
    width: 50px;
    height: 50px;
    background-color: #D4AF37;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 3px solid #D4AF37;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    z-index: 10;
}
.history-card-arrow:hover {
    background-color: #B8941F;
    border-color: #B8941F;
    transform: scale(1.1);
    box-shadow: 0 4px 8px rgba(0,0,0,0.3);
}
.history-card-arrow:active {
    transform: scale(0.95);
}
.history-card-arrow svg {
    width: 30px;
    height: 30px;
    fill: white;
}
.history-card-arrow.left {
    order: -1;
}
.history-card-arrow.right {
    order: 1;
}
.history-card-front,
.history-card-back {
    position: absolute;
    width: 100%;
    height: 100%;
    backface-visibility: hidden;
    border-radius: 5px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    border: 4px solid #D4AF37;
    overflow: hidden;
}
.history-card-front {
    background-color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    transform: rotateY(0deg);
    padding: 0;
}
.history-card-front iframe {
    width: 100%;
    height: 100%;
    border: none;
    border-radius: 5px;
}
.history-card-back {
    background-color: white;
    color: #333;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 30px 40px;
    transform: rotateY(180deg);
    box-sizing: border-box;
    overflow: hidden;
}
.history-card-back p {
    text-align: justify;
    color: #333;
    line-height: 1.8;
    font-size: 1.1em;
    margin: 0;
    position: relative;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    white-space: normal;
    word-wrap: break-word;
}
.history-card-back p.typing::after {
    content: '';
    display: inline-block;
    width: 2px;
    height: 1.2em;
    background-color: rgba(51, 51, 51, 0.75);
    margin-left: 1px;
    vertical-align: text-bottom;
    animation: blinkingCursor 500ms steps(50) infinite normal;
}
.history-card-back p.typing-complete::after {
    display: none;
}
.history-card-back p:not(:first-child) {
    margin-top: 20px;
}
@keyframes blinkingCursor {
    from { 
        opacity: 1;
    }
    to { 
        opacity: 0;
    }
}
.history-container .history-section {
    margin-top: 20px;
}
.mission-vision-container {
    margin-top: 150px !important;
    padding: 50px 0;
}
.mission-section {
    margin-bottom: 250px !important;
    padding-bottom: 30px;
}
.vision-section {
    margin-top: 180px !important;
    margin-bottom: 200px !important;
    padding-top: 30px;
    padding-bottom: 20px;
}
.history-section,
.mission-section,
.vision-section,
.values-section,
.commitment-section,
.team-section {
    opacity: 0.001;
    will-change: transform, opacity;
    transition: opacity 1s cubic-bezier(0.16, 1, 0.3, 1),
                transform 1s cubic-bezier(0.16, 1, 0.3, 1),
                filter 1s cubic-bezier(0.16, 1, 0.3, 1);
    filter: blur(15px);
    -webkit-filter: blur(15px);
    margin-bottom: 80px;
    margin-top: 60px;
}
.team-section {
    margin-top: 150px !important;
    margin-bottom: 25px !important;
    padding-top: 30px;
}
.team-image-container {
    position: relative;
    border-radius: 50%;
    height: 200px;
    width: 200px;
    background-color: transparent;
}
.team-spinner {
    position: absolute;
    top: 0;
    left: 0;
    border-radius: 50%;
    height: 100%;
    width: 100%;
    animation: rotate_3922 1.2s linear infinite;
    background-color: transparent;
}
.team-spinner span {
    position: absolute;
    top: 0;
    left: 0;
    border-radius: 50%;
    height: 100%;
    width: 100%;
    background-color: transparent;
    background-image: linear-gradient(#D4AF37 0%, #FFFFFF 50%, #E5E4E2 100%);
}
.team-spinner span:nth-of-type(1) {
    filter: blur(5px);
}
.team-spinner span:nth-of-type(2) {
    filter: blur(10px);
}
.team-spinner span:nth-of-type(3) {
    filter: blur(25px);
}
.team-spinner span:nth-of-type(4) {
    filter: blur(50px);
}
.team-image-wrapper {
    position: absolute;
    top: 0;
    left: 0;
}
@keyframes rotate_3922 {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
.history-section.scroll-down,
.mission-section.scroll-down,
.vision-section.scroll-down,
.values-section.scroll-down,
.commitment-section.scroll-down,
.team-section.scroll-down {
    transform: translateY(50px);
}
.history-section.scroll-up,
.mission-section.scroll-up,
.vision-section.scroll-up,
.values-section.scroll-up,
.commitment-section.scroll-up,
.team-section.scroll-up {
    transform: translateY(-50px);
}
.history-section.visible-down,
.mission-section.visible-down,
.vision-section.visible-down,
.values-section.visible-down,
.commitment-section.visible-down,
.team-section.visible-down {
    opacity: 1;
    transform: translateY(0);
    filter: blur(0);
    -webkit-filter: blur(0);
}
.history-section.visible-up,
.mission-section.visible-up,
.vision-section.visible-up,
.values-section.visible-up,
.commitment-section.visible-up,
.team-section.visible-up {
    opacity: 1;
    transform: translateY(0);
    filter: blur(0);
    -webkit-filter: blur(0);
}
.value-item {
    opacity: 0.001;
    will-change: transform, opacity;
    transition: opacity 0.6s ease-out,
                transform 0.6s ease-out;
}
.value-item.scroll-down {
    transform: translateY(30px);
}
.value-item.scroll-up {
    transform: translateY(-30px);
}
.value-item.visible-down {
    opacity: 1;
    transform: translateY(0);
}
.value-item.visible-up {
    opacity: 1;
    transform: translateY(0);
}
@media (prefers-reduced-motion: reduce) {
    .scroll-fade-in,
    .scroll-fade-soft,
    .scroll-scale-fade,
    .history-section,
    .mission-section,
    .vision-section,
    .values-section,
    .commitment-section,
    .team-section,
    .value-item {
        opacity: 1 !important;
        transform: none !important;
        filter: none !important;
        -webkit-filter: none !important;
        transition: none !important;
    }
}
.section-title {
    color: #D4AF37;
    text-align: center;
    font-size: 2.5em;
    margin: 40px auto 30px auto;
    background-color: white;
    padding: 15px 30px;
    border-radius: 10px;
    display: inline-block;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    max-width: fit-content;
    overflow: hidden;
    position: relative;
    transform-style: preserve-3d;
    perspective: 1000px;
    transition: all 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    cursor: pointer;
    z-index: 2;
}
.section-title * {
    position: relative;
    z-index: 2;
}
.section-title:hover {
    background: #D4AF37;
    color: white;
    transform: rotateY(10deg) rotateX(10deg) scale(1.05);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
}
.section-title:before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.1));
    transition: transform 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    z-index: 1;
}
.section-title:hover:before {
    transform: translateX(-100%);
}
.section-title:after {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.1));
    transition: transform 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    z-index: 1;
}
.section-title:hover:after {
    transform: translateX(100%);
}
.gold-line {
    width: 100px;
    height: 3px;
    background: #D4AF37;
    margin: 10px auto 0;
    border-radius: 3px;
    position: relative;
    z-index: 2;
    transition: background 0.5s cubic-bezier(0.23, 1, 0.320, 1);
}
.section-title:hover .gold-line {
    background: white;
}
.team-section .value-card {
    display: flex;
    position: relative;
    background-color: white;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    text-decoration: none;
    z-index: 0;
    overflow: hidden;
    transition: all 0.35s ease-out;
    min-height: 80px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.team-section .value-card:before {
    content: '';
    position: absolute;
    z-index: -1;
    top: -16px;
    right: -16px;
    background: linear-gradient(135deg, #D4AF37, #B8941F);
    height: 32px;
    width: 32px;
    border-radius: 32px;
    transform: scale(1);
    transform-origin: 50% 50%;
    transition: transform 0.35s ease-out;
}
.team-section .value-card:hover:before {
    transform: scale(28);
}
.team-section .value-card h3 {
    color: rgb(219, 208, 42);
    font-size: 1.2em;
    font-weight: 700;
    margin: 0 auto;
    transition: all 0.5s ease-out;
    position: relative;
    z-index: 2;
    opacity: 1;
    text-align: center;
    width: 100%;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.team-section .value-card:hover h3 {
    opacity: 0;
    transform: translateY(-10px);
    pointer-events: none;
}
.team-section .value-card p {
    transition: all 0.5s ease-out;
    position: absolute;
    z-index: 3;
    opacity: 0;
    text-align: center;
    width: 100%;
    font-size: 1.5em;
    font-weight: bold;
    padding: 0 15px;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) translateY(20px) scale(0.8);
    pointer-events: none;
}
.team-section .value-card:hover p {
    opacity: 1;
    transform: translate(-50%, -50%) translateY(0) scale(1);
    color: rgba(255, 255, 255, 1) !important;
}
.team-section .value-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: white;
    border-radius: 10px;
    z-index: 1;
    opacity: 1;
    transition: all 0.5s ease-out;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    pointer-events: none;
}
.team-section .value-card:hover::after {
    opacity: 0;
    transform: scale(0.9) translateY(-5px);
    pointer-events: none;
}
.values-section .value-item.value-card {
    width: 240px;
    height: 294px;
    perspective: 900px;
    margin: 0 auto;
}
.values-section .value-item.value-card .card {
    height: 100%;
    width: 100%;
    background-color: transparent;
    position: relative;
    transition: transform 1500ms;
    transform-style: preserve-3d;
    border-radius: 2rem;
}
.values-section .value-item.value-card:hover > .card {
    cursor: pointer;
    transform: rotateY(180deg) rotateZ(180deg);
}
.values-section .value-item.value-card .first-content {
    height: 100%;
    width: 100%;
    border-radius: 2rem;
    position: absolute;
    box-shadow: 0 0 10px 2px rgba(50, 50, 50, 0.25);
    backface-visibility: hidden;
    color: white;
    background: #D4AF37;
    border: 4px solid white;
    display: flex;
    justify-content: center;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    padding: 20px;
    box-sizing: border-box;
}
.values-section .value-item.value-card .second-content {
    height: 100%;
    width: 100%;
    border-radius: 2rem;
    position: absolute;
    box-shadow: 0 0 10px 2px rgba(50, 50, 50, 0.25);
    backface-visibility: hidden;
    color: #D4AF37;
    background: white;
    border: 4px solid #D4AF37;
    display: flex;
    justify-content: center;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    padding: 20px;
    box-sizing: border-box;
    transform: rotateY(180deg) rotateZ(180deg);
}
.values-section .value-item.value-card .first-content h3,
.values-section .value-item.value-card .second-content .back-heading {
    font-size: 28px;
    font-family: 'Caviar Dreams', sans-serif;
    font-weight: bold;
    color: white;
    text-align: center;
    margin: 0;
}
.values-section .value-item.value-card .second-content ul {
    list-style-type: none;
    padding: 0;
    margin: 0;
    text-align: left;
    width: 100%;
}
.values-section .value-item.value-card .second-content ul li {
    color: #D4AF37;
    font-size: 1em;
    margin-bottom: 10px;
    font-weight: 600;
    line-height: 1.6;
}
.values-section .value-item.value-card .second-content ul li span {
    color: #D4AF37;
    font-weight: 700;
}
.mission-vision-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 20px;
    border-radius: 15px;
    cursor: pointer;
    color: #ecddab;
    background-color: white;
    border: 2px solid #ecddab;
    font-family: 'Caviar Dreams', sans-serif;
    transition: color 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275),
                background-color 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    transform-style: preserve-3d;
    overflow: visible;
    z-index: 1;
}

.mission-vision-card > * {
    position: relative;
    z-index: 2;
}

.mission-vision-card::before {
    content: "";
    position: absolute;
    inset: -8px;
    width: calc(100% + 16px);
    height: calc(100% + 16px);
    border-radius: 15px;
    background: linear-gradient(-45deg, #ecddab 0%, #d4af37 50%, #ecddab 100%);
    z-index: -1;
    pointer-events: none;
    transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    transform: rotate(0deg);
    opacity: 0;
}

.mission-vision-card::after {
    content: "";
    z-index: 0;
    position: absolute;
    inset: 0;
    background: linear-gradient(-45deg, #ecddab 0%, #d4af37 50%, #ecddab 100%);
    transform: translate3d(0, 0, 0) scale(0.95);
    filter: blur(40px);
    border-radius: 15px;
    pointer-events: none;
    transition: filter 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    opacity: 0;
}

.mission-vision-card:hover {
    color: white;
    background-color: #ecddab;
}

.mission-vision-card:hover::before {
    transform: rotate(180deg);
    opacity: 1;
    background: linear-gradient(-45deg, #d4af37 0%, #ecddab 50%, #d4af37 100%);
}

.mission-vision-card:hover::after {
    filter: blur(50px);
    opacity: 0.3;
}
.mission-book {
    position: relative;
    border-radius: 10px;
    width: 350px;
    height: 480px;
    background-image: url('https://i.imgur.com/gM2enDe.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    -webkit-box-shadow: 1px 1px 12px #000;
    box-shadow: 1px 1px 12px #000;
    -webkit-transform: preserve-3d;
    -ms-transform: preserve-3d;
    transform: preserve-3d;
    -webkit-perspective: 2000px;
    perspective: 2000px;
    display: -webkit-box;
    display: -ms-flexbox;
    display: flex;
    -webkit-box-align: center;
    -ms-flex-align: center;
    align-items: center;
    -webkit-box-pack: center;
    -ms-flex-pack: center;
    justify-content: center;
    color: #000;
}
.mission-book-cover {
    top: 0;
    position: absolute;
    background-image: url('https://i.imgur.com/mYZX2Vg.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    width: 100%;
    height: 100%;
    border-radius: 10px;
    cursor: pointer;
    -webkit-transition: all 0.5s;
    transition: all 0.5s;
    -webkit-transform-origin: 0;
    -ms-transform-origin: 0;
    transform-origin: 0;
    -webkit-box-shadow: 1px 1px 12px #000;
    box-shadow: 1px 1px 12px #000;
    display: -webkit-box;
    display: -ms-flexbox;
    display: flex;
    -webkit-box-align: center;
    -ms-flex-align: center;
    align-items: center;
    -webkit-box-pack: center;
    -ms-flex-pack: center;
    justify-content: center;
}
.mission-book:hover .mission-book-cover {
    -webkit-transition: all 0.5s;
    transition: all 0.5s;
    -webkit-transform: rotatey(-80deg);
    -ms-transform: rotatey(-80deg);
    transform: rotatey(-80deg);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    'use strict';
    
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    
    if (prefersReducedMotion) {
        document.querySelectorAll('.scroll-fade-in, .scroll-fade-soft, .scroll-scale-fade, .history-section, .mission-section, .vision-section, .values-section, .commitment-section, .team-section, .value-item').forEach(el => {
            el.classList.add('visible-down');
        });
        return;
    }
    let lastScrollY = window.scrollY || window.pageYOffset;
    let scrollDirection = 'down';
    let ticking = false;
    function updateScrollDirection() {
        const currentScrollY = window.scrollY || window.pageYOffset;
        const scrollDifference = currentScrollY - lastScrollY;
        if (Math.abs(scrollDifference) > 3) {
            scrollDirection = scrollDifference > 0 ? 'down' : 'up';
            lastScrollY = currentScrollY;
        }
        ticking = false;
    }
    window.addEventListener('scroll', function() {
        if (!ticking) {
            window.requestAnimationFrame(updateScrollDirection);
            ticking = true;
        }
    }, { passive: true });
    
    const observerOptions = {
        root: null,
        rootMargin: '0px 0px -100px 0px', 
        threshold: 0.1 
    };
    const elementStates = new Map();
    
    function handleIntersection(entries, observer) {
        entries.forEach(entry => {
            const element = entry.target;
            const wasIntersecting = elementStates.get(element) || false;
            
            if (entry.isIntersecting) {
                const elementTop = entry.boundingClientRect.top;
                const elementBottom = entry.boundingClientRect.bottom;
                const viewportHeight = window.innerHeight;
              
                element.classList.remove('visible-down', 'visible-up');
                
                if (scrollDirection === 'up') {
                    element.classList.remove('scroll-down', 'visible-down');
                    element.classList.add('scroll-up');
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            element.classList.remove('scroll-up');
                            element.classList.add('visible-up');
                        });
                    });
                } else {
                    element.classList.remove('scroll-up', 'visible-up');
                    element.classList.add('scroll-down');
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            element.classList.remove('scroll-down');
                            element.classList.add('visible-down');
                        });
                    });
                }
                
                elementStates.set(element, true);
            } else {
                const elementTop = entry.boundingClientRect.top;
                const viewportHeight = window.innerHeight;
                
                element.classList.remove('visible-down', 'visible-up');
                
                if (elementTop < -50) {
                    element.classList.remove('scroll-up');
                    element.classList.add('scroll-down');
                } else if (elementTop > viewportHeight + 50) {
                    element.classList.remove('scroll-down');
                    element.classList.add('scroll-up');
                }
                
                elementStates.set(element, false);
            }
        });
    }
    
    const observer = new IntersectionObserver(handleIntersection, observerOptions);

    const sections = document.querySelectorAll(
        '.history-section, .mission-section, .vision-section, .values-section, .commitment-section, .team-section'
    );
    
    sections.forEach(section => {
        section.classList.add('scroll-down');
        observer.observe(section);
    });
    
    const fadeElements = document.querySelectorAll(
        '.scroll-fade-in, .scroll-fade-soft, .scroll-scale-fade'
    );
    
    fadeElements.forEach(element => {
        element.classList.add('scroll-down');
        observer.observe(element);
    });

    const valueItems = document.querySelectorAll('.value-item');
    valueItems.forEach(item => {
        item.classList.add('scroll-down');
        observer.observe(item);
    });

    valueItems.forEach((item, index) => {
        if (index < 6) {
            const delayClass = `scroll-fade-in-delay-${(index % 4) + 1}`;
            item.classList.add(delayClass);
        }
    });
    
    const historyCard = document.getElementById('history-card');
    const arrowLeft = document.getElementById('history-card-arrow-left');
    const arrowRight = document.getElementById('history-card-arrow-right');
    
    if (historyCard && arrowLeft && arrowRight) {
        let isFlipped = false;
        let typingIntervals = [];
        
        function typeCharByChar(paragraph, text, speed = 50, callback) {
            let currentIndex = 0;
            paragraph.textContent = '';
            paragraph.classList.add('typing');
            paragraph.classList.remove('typing-complete');
            
            const interval = setInterval(() => {
                if (currentIndex < text.length) {
                    
                    paragraph.textContent += text[currentIndex];
                    currentIndex++;
                } else {
                    clearInterval(interval);
                    paragraph.classList.remove('typing');
                    paragraph.classList.add('typing-complete');
                    if (callback) callback();
                }
            }, speed);
            
            typingIntervals.push(interval);
            return interval;
        }
        
        function flipToBack() {
            if (!isFlipped) {
                isFlipped = true;
                historyCard.classList.add('flipped');
                
                const paragraphs = historyCard.querySelectorAll('.history-card-back p');
                
                typingIntervals.forEach(interval => clearInterval(interval));
                typingIntervals = [];
                
                paragraphs.forEach(p => {
                    p.textContent = '';
                    p.classList.remove('typing', 'typing-complete');
                });
                
                paragraphs.forEach((paragraph, index) => {
                    const text = paragraph.getAttribute('data-text');
                    if (text) {
                        
                        let delay = 0;
                        const charSpeed = 50;
                        for (let i = 0; i < index; i++) {
                            const prevText = paragraphs[i].getAttribute('data-text');
                            if (prevText) {
                                delay += prevText.length * charSpeed; 
                            }
                        }
                        
                        setTimeout(() => {
                            typeCharByChar(paragraph, text, charSpeed, () => {
                    
                            });
                        }, delay);
                    }
                });
            }
        }
        
        function flipToFront() {
            if (isFlipped) {
                isFlipped = false;
                historyCard.classList.remove('flipped');
                
                typingIntervals.forEach(interval => clearInterval(interval));
                typingIntervals = [];
                
                const paragraphs = historyCard.querySelectorAll('.history-card-back p');
                paragraphs.forEach(p => {
                    p.textContent = '';
                    p.classList.remove('typing', 'typing-complete');
                });
            }
        }
        
        arrowLeft.addEventListener('click', flipToFront);
        arrowRight.addEventListener('click', flipToBack);
    }
    
    const videoIframe = document.querySelector('.history-card-front iframe');
    if (videoIframe) {
        let loopInterval = null;
        const baseUrl = 'https://www.dailymotion.com/embed/video/x9tmjea';
        const params = 'autoplay=1&loop=1&controls=0&mute=0&ui-start-screen-enabled=0&ui-logo=0&endscreen-enable=0';
        
       
        function reiniciarVideo() {
            
            videoIframe.src = '';
            setTimeout(function() {
                videoIframe.src = baseUrl + '?' + params;
            }, 100);
        }
        
        window.addEventListener('message', function(event) {
            
            if (event.origin && event.origin.includes('dailymotion.com')) {
                
                if (event.data && (event.data.event === 'videoend' || event.data.event === 'end' || event.data.event === 'video_end')) {
                    reiniciarVideo();
                }
            }
        });
        
        function iniciarLoop() {
            if (loopInterval) {
                clearInterval(loopInterval);
            }
            loopInterval = setInterval(function() {
                reiniciarVideo();
            }, 88000);
        }
        
        videoIframe.addEventListener('load', iniciarLoop);
        
        if (videoIframe.complete || videoIframe.readyState === 'complete') {
            iniciarLoop();
        } else {
            
            setTimeout(iniciarLoop, 1000);
        }
    }
    
});
</script>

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
                        <li><a class="nav-link" href="EAC.php">Conócenos</a></li>
                        <li><a class="nav-link" href="servicios.php">Servicios</a></li>
                        <li><a class="nav-link" href="index.php">Contáctanos</a></li>
                        <li><a class="nav-link" href="agenda.php" onclick="showAccessModal(event)">Agendar Consulta</a></li>
                        <?php if (isset($_SESSION['user_email'])): ?>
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
                                <a class="nav-link" href="../panelAdmin.php?seccion=configuracion">Configuración</a>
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
        <div class="history-container">
            <section class="history-section" style="text-align: center;">
                <h1 class="section-title">
                    Historia de la Empresa
                    <div class="gold-line"></div>
                </h1>
                <div class="history-card-wrapper">
                    <div class="history-card-arrow left" id="history-card-arrow-left">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/>
                        </svg>
                    </div>
                    <div class="history-card" id="history-card">
                        <div class="history-card-inner">
                            <div class="history-card-front">
                                <iframe 
                                    src="https://www.dailymotion.com/embed/video/x9tmjea?autoplay=1&loop=1&controls=0&mute=0&ui-start-screen-enabled=0&ui-logo=0&endscreen-enable=0" 
                                    allow="autoplay; encrypted-media"
                                    allowfullscreen>
                                </iframe>
                            </div>
                            <div class="history-card-back">
                                <p data-text="EAC Construcciones nació en el año 2014, en medio de desafíos globales, como una visión compartida de dos profesionales apasionados por la arquitectura y la innovación. Desde nuestros inicios, nos hemos dedicado a transformar espacios y crear ambientes que reflejen la personalidad única de cada cliente."></p>
                                <p data-text="A lo largo de estos años, hemos crecido de manera constante, expandiendo nuestros servicios y consolidando un equipo de profesionales altamente capacitados. Cada proyecto completado ha sido un testimonio de nuestro compromiso con la excelencia y la innovación en el campo de la construcción y el diseño arquitectónico."></p>
                                <p data-text="Hoy, EAC Construcciones se ha convertido en un referente en el sector, destacando por nuestra capacidad para combinar funcionalidad, estética y sostenibilidad en cada uno de nuestros proyectos. Seguimos comprometidos con nuestra misión de crear espacios que inspiren y mejoren la calidad de vida de nuestros clientes."></p>
                            </div>
                        </div>
                    </div>
                    <div class="history-card-arrow right" id="history-card-arrow-right">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/>
                        </svg>
                    </div>
                </div>
            </section>
        </div>

        <div class="mission-vision-container">
            <section class="mission-section"
                style="display: flex; align-items: center; gap: 30px;">
                <div style="flex: 1; text-align: center;">
                    <h1 class="section-title" style="margin-bottom: 30px;">
                        Misión
                        <div class="gold-line"></div>
                    </h1>
                    <p class="mission-vision-card"
                        style="text-align: justify; position: relative;">
                        En el equipo de EAC Construcciones, transformamos espacios en experiencias únicas que reflejen
                        la personalidad y el estilo de nuestros clientes.
                        Combinando funcionalidad, estética y sostenibilidad, creamos ambientes que inspiran y mejoran la
                        calidad de vida.
                    </p>
                </div>
                <div style="flex: 1; display: flex; justify-content: center;">
                    <div class="mission-book">
                        <div class="mission-book-cover"></div>
                    </div>
                </div>
            </section>

            <section class="vision-section" style="display: flex; align-items: center; gap: 30px;">
                <div style="flex: 1; display: flex; justify-content: center;">
                    <img src="https://www.revit.news/wp-content/uploads/2020/09/Viewing-multiple-heatmaps-inside-Project-Dasher.gif" alt="Visión EAC"
                        style="max-width: 120%; width: 120%; height: auto; border-radius: 10px;">
                </div>
                <div style="flex: 1; text-align: center; margin-left: 80px; margin-top: -60px;">
                    <h1 class="section-title" style="margin-bottom: 30px;">
                        Visión
                        <div class="gold-line"></div>
                    </h1>
                    <p class="mission-vision-card"
                        style="text-align: justify; position: relative;">
                        En el equipo de EAC Construcciones, buscamos ser reconocidos como la empresa líder en
                        arquitectura e interiorismo, innovando constantemente y superando
                        las expectativas de nuestros clientes. Queremos construir un futuro donde cada espacio sea un
                        reflejo de
                        armonía y bienestar, influyendo de manera positiva en la calidad y el confort de nuestros
                        clientes.
                    </p>
                </div>
            </section>

            <section class="values-section" style="text-align: center;">
                <h1 class="section-title">
                    Valores
                    <div class="gold-line"></div>
                </h1>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; padding: 20px; max-width: 1200px; margin: 0 auto;">
                    <div class="value-item value-card">
                        <div class="card">
                            <div class="first-content">
                                <h3>Calidad</h3>
                            </div>
                            <div class="second-content">
                                <ul style="list-style-type: none; padding-left: 10px;">
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Excelencia en la Ejecución</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Materiales de Primera</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Atención al Detalle</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="value-item value-card">
                        <div class="card">
                            <div class="first-content">
                                <h3>Integridad</h3>
                            </div>
                            <div class="second-content">
                                <ul style="list-style-type: none; padding-left: 10px;">
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Ética Profesional</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Cumplimiento de Compromisos</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Relaciones de Confianza</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="value-item value-card">
                        <div class="card">
                            <div class="first-content">
                                <h3>Innovación</h3>
                            </div>
                            <div class="second-content">
                                <ul style="list-style-type: none; padding-left: 10px;">
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Mejora Continua</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Adaptación a Nuevas Tecnologías</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Creatividad</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="value-item value-card">
                        <div class="card">
                            <div class="first-content">
                                <h3>Compromiso</h3>
                            </div>
                            <div class="second-content">
                                <ul style="list-style-type: none; padding-left: 10px;">
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Satisfacción del Cliente</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Trabajo en Equipo</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Responsabilidad Social</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="value-item value-card">
                        <div class="card">
                            <div class="first-content">
                                <h3>Profesionalismo</h3>
                            </div>
                            <div class="second-content">
                                <ul style="list-style-type: none; padding-left: 10px;">
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Capacitación Continua</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Comunicación Continua</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Imagen Corporativa</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="value-item value-card">
                        <div class="card">
                            <div class="first-content">
                                <h3>Seguridad</h3>
                            </div>
                            <div class="second-content">
                                <ul style="list-style-type: none; padding-left: 10px;">
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Absoluta Prioridad</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Cultura de Prevención</li>
                                    <li><span style="color:rgb(0, 0, 0); font-size: 26px;">•</span> Cumplimiento Normativo</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="commitment-section" style="text-align: center;">
                <h1 class="section-title">
                    Compromiso Institucional
                    <div class="gold-line"></div>
                </h1>
                <div
                    style="background-color: transparent; padding: 20px; border-radius: 10px; max-width: 1200px; margin: 0 auto;">
                    <div class="container">
                        <div class="glass" style="--r: -15;">
                            <h3>Con Nuestros Clientes</h3>
                            <p>Entregar proyectos que superen las expectativas, utilizando
                                materiales de primera y técnicas constructivas avanzadas.</p>
                        </div>
                        <div class="glass" style="--r: 10;">
                            <h3>Con el Medio Ambiente</h3>
                            <p>Minimizar nuestro impacto ambiental, promoviendo la
                                eficiencia energética y el uso de materiales ecológicos.</p>
                        </div>
                        <div class="glass" style="--r: -10;">
                            <h3>Con la Sociedad</h3>
                            <p>Actuar con ética y transparencia, fomentando el desarrollo
                                sostenible y la responsabilidad social.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="team-section" style="text-align: center;">
                <h1 class="section-title">
                    Junta Directiva
                    <div class="gold-line"></div>
                </h1>
                <div
                    style="display: flex; justify-content: center; gap: 60px; padding: 20px; max-width: 1000px; margin: 0 auto;">
                    <div style="text-align: center;">
                        <div class="team-image-container"
                            style="width: 200px; height: 200px; border-radius: 50%; overflow: visible; margin: 0 auto; position: relative;">
                            <div class="team-spinner">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                            <div class="team-image-wrapper" style="width: 100%; height: 100%; border-radius: 50%; overflow: hidden; border: 3px solid #C0C0C0; box-shadow: 0 4px 8px rgba(0,0,0,0.2); position: absolute; top: 0; left: 0; z-index: 1;">
                                <img src="https://i.imgur.com/dDtDKSv.jpg" alt="Director" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                        </div>
                        <div class="value-card" style="margin-top: 15px;">
                            <h3 style="color:rgb(219, 208, 42); font-size: 1.2em;">Crismar Fernanda Cardenas Parra</h3>
                            <p style="color: rgb(219, 208, 42); font-weight: bold;">Directora General</p>
                        </div>
                    </div>

                    <div style="text-align: center;">
                        <div class="team-image-container"
                            style="width: 200px; height: 200px; border-radius: 50%; overflow: visible; margin: 0 auto; position: relative;">
                            <div class="team-spinner">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                            <div class="team-image-wrapper" style="width: 100%; height: 100%; border-radius: 50%; overflow: hidden; border: 3px solid #C0C0C0; box-shadow: 0 4px 8px rgba(0,0,0,0.2); display: flex; align-items: center; justify-content: center; position: absolute; top: 0; left: 0; z-index: 1;">
                                <img src="https://i.imgur.com/ytyGQmd.jpg" alt="CEO"
                                    style="width: 100%; height: 100%; object-fit: cover; object-position: center 43%; padding: 0; transform: scale(1.2);">
                            </div>
                        </div>
                        <div class="value-card" style="margin-top: 15px;">
                            <h3 style="color:rgb(219, 208, 42); font-size: 1.2em;">Angel Eduardo Cárdenas Parra</h3>
                            <p style="color: rgb(219, 208, 42); font-weight: bold;">CEO</p>
                        </div>
                    </div>

                    <div style="text-align: center;">
                        <div class="team-image-container"
                            style="width: 200px; height: 200px; border-radius: 50%; overflow: visible; margin: 0 auto; position: relative;">
                            <div class="team-spinner">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                            <div class="team-image-wrapper" style="width: 100%; height: 100%; border-radius: 50%; overflow: hidden; border: 3px solid #C0C0C0; box-shadow: 0 4px 8px rgba(0,0,0,0.2); position: absolute; top: 0; left: 0; z-index: 1;">
                                <img src="https://i.imgur.com/t7B34sw.jpg" alt="Subdirector"
                                    style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                        </div>
                        <div class="value-card" style="margin-top: 15px;">
                            <h3 style="color:rgb(219, 208, 42); font-size: 1.2em;">Jesús Gustavo Rojas Herrera</h3>
                            <p style="color: rgb(219, 208, 42); font-weight: bold;">Departamento de Sistemas</p>
                        </div>
                    </div>
                </div>
            </section>

    </main>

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
    footer .card::before,
    .social-icons .card::before {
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
    footer .card:hover::before,
    .social-icons .card:hover::before {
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
    .values-section .value-item.value-card .card::before {
        content: none;
        display: none;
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