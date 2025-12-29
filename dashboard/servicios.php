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
    <title>Servicios - EAC</title>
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
    padding: 2rem;
    max-width: 1200px;
    margin: 0 auto;
    background: white;
    min-height: 500px;
    overflow: hidden;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
}
.services-container {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 20px;
    padding: 20px;
}
.service {
    height: 200px;
    width: 30%;
    border-radius: 10px;
    padding: 1px;
    background: radial-gradient(circle 230px at 0% 0%, #ffffff, #0c0d0d);
    position: relative;
    cursor: pointer;
    transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
}
.service-inner {
    z-index: 1;
    width: 100%;
    height: 100%;
    border-radius: 9px;
    border: solid 1px #202222;
    background: radial-gradient(circle 280px at 0% 0%, #666666, #1a1c1c);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    flex-direction: column;
    color: #fff;
    overflow: hidden;
}
.service-inner::before {
    content: "";
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    background-image: var(--service-bg-image);
    opacity: 0.9;
    z-index: 0;
    transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
}
.service-dot {
    width: 5px;
    aspect-ratio: 1;
    position: absolute;
    background-color: #fff;
    box-shadow: 0 0 10px #ffffff;
    border-radius: 100px;
    z-index: 2;
    right: 10%;
    top: 10%;
    animation: moveDot 6s linear infinite;
    pointer-events: none;
}
.service-ray {
    width: 220px;
    height: 45px;
    border-radius: 100px;
    position: absolute;
    background-color: #c7c7c7;
    opacity: 0.4;
    box-shadow: 0 0 50px #fff;
    filter: blur(10px);
    transform-origin: 10%;
    top: 0%;
    left: 0;
    transform: rotate(40deg);
    pointer-events: none;
    z-index: 1;
}
.service-line {
    position: absolute;
    background-color: #2c2c2c;
    pointer-events: none;
    z-index: 1;
}
.service-line.topl {
    width: 100%;
    height: 1px;
    top: 10%;
    background: linear-gradient(90deg, #888888 30%, #1d1f1f 70%);
}
.service-line.bottoml {
    width: 100%;
    height: 1px;
    bottom: 10%;
}
.service-line.leftl {
    left: 10%;
    width: 1px;
    height: 100%;
    background: linear-gradient(180deg, #747474 30%, #222424 70%);
}
.service-line.rightl {
    right: 10%;
    width: 1px;
    height: 100%;
}
@keyframes moveDot {
    0%,
    100% {
        top: 10%;
        right: 10%;
    }
    25% {
        top: 10%;
        right: calc(100% - 35px);
    }
    50% {
        top: calc(100% - 30px);
        right: calc(100% - 35px);
    }
    75% {
        top: calc(100% - 30px);
        right: 10%;
    }
}
.service-title {
    font-family: 'Caviar Dreams', sans-serif;
    font-size: 22px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7);
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    padding: 5px 10px;
    border-radius: 5px;
    background: rgba(0, 0, 0, 0.15);
    z-index: 3;
    color: white;
    transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
    white-space: nowrap;
}
.service-inner::before {
    content: "";
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    background-image: var(--service-bg-image);
    opacity: 0.9;
    z-index: 0;
    transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
}
.service-icon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 48px;
    height: 48px;
    z-index: 2;
    transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
    opacity: 0;
}
.service-icon svg {
    width: 100%;
    height: 100%;
    fill: white;
    filter: drop-shadow(2px 2px 4px rgba(0, 0, 0, 0.5));
}
.service__content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-45deg);
    width: 100%;
    height: 100%;
    padding: 20px;
    box-sizing: border-box;
    background: linear-gradient(135deg, rgb(212, 175, 55), rgb(184, 134, 11));
    opacity: 0;
    transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
    z-index: 4;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    border-radius: 9px;
}
.service__title {
    margin: 0;
    font-size: 24px;
    color: white;
    font-weight: 700;
    font-family: 'Caviar Dreams', sans-serif;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
}
.service__description {
    margin: 10px 0 0;
    font-size: 14px;
    color: white;
    line-height: 1.4;
    font-weight: 700;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
}
.service:hover {
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
}
.service:hover .service-title {
    opacity: 0;
    transform: translate(-50%, -50%) rotate(45deg) scale(0);
}
.service:hover .service-icon {
    opacity: 0;
    transform: translate(-50%, -50%) rotate(-45deg) scale(0);
}
.service:hover .service__content {
    transform: translate(-50%, -50%) rotate(0deg);
    opacity: 1;
}
.service:hover .service-inner::before {
    opacity: 0.3;
}
footer {
    background: transparent;
    color: #000;
    text-align: center;
    padding: 1rem 0;
    width: 100%;
    font-size: 0.9rem;
    margin-top: 2rem;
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
.nav-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    max-width: 1200px;
    margin: 0 auto;
}
.content {
    background-color: transparent;
    padding: 20px;
    margin-top: 8rem;
}
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    background-color: rgba(0, 0, 0, 0.4);
    justify-content: center;
    align-items: center;
}
.modal-content {
    background-color: white;
    padding: 15px;
    border: 1px solid #888;
    width: 90%;
    max-width: 550px;
    overflow: hidden;
}
</style>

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

    <div class="content">

    </div>

    <div id="services-container" class="services-container">
        <?php
        $query = "SELECT nombre_servicio, estatus FROM servicios ORDER BY id_servicio";
        $stmt = $bd->prepare($query);
        $stmt->execute();
        $servicios_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $services = [
            ["Arquitectura", "https://i.imgur.com/r7ZSSr0.jpg"],
            ["Proyectos", "https://i.imgur.com/HBWhY16.jpg"],
            ["Interiores", "https://i.imgur.com/0PIrlfx.jpg"],
            ["Paisajismo", "https://i.imgur.com/zMZAuBL.jpg"],
            ["Arquitectura Comercial", "https://i.imgur.com/wlwNkBH.jpg"],
            ["Diseño y Confección de Mobiliario", "https://i.imgur.com/1EO2vly.jpg"],
            ["Arquitectura Modular", "https://i.imgur.com/sY9k7zR.jpg"]
        ];

        $service_descriptions = [
            "Diseñamos espacios funcionales y estéticos que se integran con su entorno. Cada proyecto refleja equilibrio, identidad y propósito.",
            "Transformamos ideas en obras coherentes y duraderas. Cada proyecto combina creatividad, técnica y visión arquitectónica.",
            "Creamos ambientes que transmiten confort y personalidad. Cuidamos cada detalle para lograr armonía y bienestar.",
            "Diseñamos espacios naturales que conectan arquitectura y entorno. Buscamos equilibrio, belleza y sostenibilidad.",
            "Proyectamos espacios que fortalecen la identidad de marca. Diseño estratégico para experiencias atractivas y funcionales.",
            "Creamos mobiliario a medida que une diseño, funcionalidad y carácter. Cada pieza complementa y realza el espacio.",
            "Innovamos con sistemas flexibles y sostenibles. Diseño modular que combina eficiencia, estética y adaptabilidad."
        ];

        foreach ($services as $index => [$name, $img]): 
            $description = isset($service_descriptions[$index]) ? $service_descriptions[$index] : '';
            $service_status = isset($servicios_status[$name]) ? $servicios_status[$name] : 'Activo';
        ?>
        <div class="service" 
            style="--service-bg-image: url('<?php echo $img ?>');"
            <?php if (!isset($_SESSION['user_email'])): ?> onclick="redirectToLogin()" <?php else: ?>
            onclick="checkServiceStatus('<?php echo $name ?>', '<?php echo $service_status ?>')" <?php endif; ?>>
            <div class="service-inner">
                <div class="service-dot"></div>
                <div class="service-ray"></div>
                <div class="service-line topl"></div>
                <div class="service-line bottoml"></div>
                <div class="service-line leftl"></div>
                <div class="service-line rightl"></div>
                <span class="service-title"><?php echo $name ?></span>
                <div class="service__content">
                    <p class="service__description"><?php echo $description ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div id="service-modal" class="modal" onclick="handleModalClick(event)">
        <div class="modal-content" onclick="event.stopPropagation();">
            <iframe id="modal-iframe" src="" style="width: 100%; height: 500px; border: none;"></iframe>
        </div>
    </div>

    <script>

    function redirectToLogin() {
        alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
        window.location.href = 'login.php?redirect=dashboard/solicitud.php';
    }
    function checkServiceStatus(serviceName, status) {
        if (status === 'Inactivo') {
            alert(
                'Lo sentimos, este Servicio está temporalmente no disponible de momento. Agradecemos su comprensión.'
            );
            return;
        }
        openModal(serviceName);
    }
    function openModal(serviceName) {
        <?php if (!isset($_SESSION['user_email'])): ?>
        redirectToLogin();
        return;
        <?php else: ?>
        const iframe = document.getElementById('modal-iframe');
        iframe.src = `solicitud.php?service=${encodeURIComponent(serviceName)}`;
        document.getElementById('service-modal').style.display = 'flex';
        <?php endif; ?>
    }
    function closeModal() {
        document.getElementById('service-modal').style.display = 'none';
        const iframe = document.getElementById('modal-iframe');
        iframe.src = "";
    }
    function handleModalClick(event) {
        if (event.target.id === 'service-modal') {
            closeModal();
        }
    }
    function showAccessModal(event) {
        if (!<?php echo isset($_SESSION['user_email']) ? 'true' : 'false'; ?>) {
            event.preventDefault();
            alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
            window.location.href = 'login.php?redirect=agenda.php';
        }
    }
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