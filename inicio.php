<?php
session_start();
require_once "modelo/conexion.php";
require_once "includes/obtener_noticias_dinamicas.php";
require_once "includes/obtener_reels_instagram.php";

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

        // Preparar la foto de perfil para el header (solo roles 2 y 3 con foto válida)
        if (!empty($user['foto_perfil']) && $user['foto_perfil'] !== 'img/perfiles/default-avatar.png') {
            if (in_array((int)$user_rol, [2, 3], true)) {
                $foto_perfil_path = $user['foto_perfil'];
                // Aceptar tanto rutas relativas como URLs absolutas
                if (strpos($foto_perfil_path, 'http://') === 0 || strpos($foto_perfil_path, 'https://') === 0) {
                    $nav_foto_perfil = $foto_perfil_path;
                } else {
                    // Desde inicio.php, la ruta guardada `img/perfiles/...` es directamente accesible
                    $nav_foto_perfil = $foto_perfil_path;
                }
            }
        }
    }
}

$noticias_dinamicas = new NoticiasDinamicas();
$noticias_html = $noticias_dinamicas->generarHTMLCompleto(6);

$instagram_reels = new InstagramReels();
$reels = $instagram_reels->obtenerReels(6);
$reels_html = $instagram_reels->generarHTMLReels($reels);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google-site-verification" content="ejcndtVjX9vncphyiWuVl086cjgbYB0LOlMCbQ__Vyo" />
    <title>Inicio</title>
    <?php include 'dashboard/loader-assets.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('webfontkit/caviardreams-webfont.woff2') format('woff2'),
             url('webfontkit/caviardreams-webfont.woff') format('woff');
        font-weight: normal;
        font-style: normal;
    }
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('webfontkit/caviardreams_bold-webfont.woff2') format('woff2'),
             url('webfontkit/caviardreams_bold-webfont.woff') format('woff');
        font-weight: bold;
        font-style: normal;
    }
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('webfontkit/caviardreams_italic-webfont.woff2') format('woff2'),
             url('webfontkit/caviardreams_italic-webfont.woff') format('woff');
        font-weight: normal;
        font-style: italic;
    }
    @font-face {
        font-family: 'Caviar Dreams';
        src: url('webfontkit/caviardreams_bolditalic-webfont.woff2') format('woff2'),
             url('webfontkit/caviardreams_bolditalic-webfont.woff') format('woff');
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
        padding-top: 0;
        min-height: 100vh;
        width: 100%;
        overflow-x: hidden;
        scroll-behavior: smooth;
    }
    .progress {
        position: fixed;
        inset: 0 0 auto 0;
        height: 4px;
        z-index: 10000;
        background: linear-gradient(90deg, #D4AF37, #FFD700);
        transform-origin: 0 50%;
        transform: scaleX(0);
        box-shadow: 0 0 12px rgba(212, 175, 55, 0.6);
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
    /* Mantener color #ecddab por defecto y en estados activos */
    .nav-link,
    .nav-link:link,
    .nav-link:visited {
        color: #ecddab;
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
        color: #fff !important;
    }
    /* Avatar de usuario dentro del enlace, sin cambiar el tamaño de la barra */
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
    /* Cuando NO está en hover, mantener color #ecddab en estados activos */
    .nav-link:not(:hover):active,
    .nav-link:not(:hover):focus,
    .nav-link:not(:hover):visited {
        color: #ecddab !important;
    }
    /* Cuando SÍ está en hover, el color debe ser blanco sin importar otros estados */
    .nav-link:hover:active,
    .nav-link:hover:focus,
    .nav-link:hover:visited {
        color: #fff !important;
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
    /* Estilos específicos para mantener el color del enlace del usuario en #ecddab */
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:link,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:visited,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:active,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:focus {
        color: #ecddab !important;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:not(:hover) {
        color: #ecddab !important;
    }
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:hover,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:hover:active,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:hover:focus,
    nav[aria-label="Main Navigation"] ul li.user-menu > .nav-link:hover:visited {
        color: #fff !important;
    }
    .header-info {
        background-color: white;
        padding: 5px 20px;
        display: flex;
        align-items: center;
    }
    .header-text {
        color: black;
        margin-left: 10px;
    }
    main {
        flex: 1;
    }
    main {
        padding: 2rem 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }
    main h1 {
        margin-bottom: 1rem;
        font-size: 2rem;
        color: #D4AF37;
    }
    main p {
        margin-bottom: 1rem;
        font-size: 1.1rem;
        line-height: 1.8;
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
    .hero {
        position: relative;
        height: 70vh;
        width: 100%;
        overflow: hidden;
    }
    .hero video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        z-index: -1;
    }
    .hero-content {
        position: relative;
        z-index: 1;
        color: white;
        text-align: center;
        padding: 0 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    .hero-content h1 {
        font-family: 'Caviar Dreams', sans-serif;
        font-size: 4em;
        margin-bottom: 20px;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        color: rgb(219, 208, 42);
    }
    .hero-content p {
        font-family: 'Caviar Dreams', sans-serif;
        font-size: 3em;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        color: rgb(219, 208, 42);
    }
    .cta-button {
        display: inline-block;
        background: #D4AF37;
        color: white;
        padding: 10px 20px;
        margin-top: 20px;
        text-decoration: none;
        font-size: 1.2rem;
        border-radius: 5px;
    }
    .cta-button:hover {
        background: #C39C34;
    }
    .services {
        display: flex;
        justify-content: space-around;
        padding: 50px 20px;
        text-align: center;
    }
    .service {
        max-width: 300px;
    }
    .service i {
        font-size: 3rem;
        color: #D4AF37;
    }
    .testimonials {
        background: #f8f8f8;
        padding: 50px 20px;
        text-align: center;
    }
    .testimonial {
        max-width: 600px;
        margin: auto;
        font-style: italic;
    }
    .contact form {
        display: flex;
        flex-direction: column;
        max-width: 500px;
        margin: auto;
    }
    .contact input,
    .contact textarea {
        margin-bottom: 10px;
        padding: 10px;
        width: 100%;
    }
    .contact button {
        background: #4caf50;
        color: white;
        padding: 10px;
        border: none;
        cursor: pointer;
    }
    .tracking-in-contract {
        animation: tracking-in-contract 5s linear both;
    }
    @keyframes tracking-in-contract {
        0% {
            letter-spacing: .6em;
            opacity: 0;
        }

        40% {
            opacity: .6;
        }

        100% {
            letter-spacing: normal;
            opacity: 1;
        }
    }
    .sound-controls {
        position: absolute;
        bottom: 20px;
        right: 20px;
        z-index: 10;
    }
    .sound-button {
        background: rgba(0, 0, 0, 0.7);
        color: white;
        border: none;
        border-radius: 30px;
        padding: 10px 15px;
        cursor: pointer;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 5px;
        transition: all 0.3s ease;
    }
    .sound-button:hover {
        background: rgba(76, 175, 80, 0.9);
    }
    .sound-button i {
        font-size: 18px;
    }
    .hidden {
        display: none;
    }
    .video-container {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
    }
    .video-container video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .active-video {
        opacity: 1;
        z-index: 2;
    }
    .inactive-video {
        opacity: 0;
        z-index: 1;
    }
    #design-service {
        background-image: url('img/DA.png');
        background-size: cover;
        background-position: center;
        padding: 30px 20px;
        border-radius: 10px;
        color: white;
        position: relative;
    }
    #design-service::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        background: rgba(0, 0, 0, 0.5);
        border-radius: 10px;
        z-index: -1;
    }
    #design-service i,
    #design-service h2,
    #design-service p {
        position: relative;
        z-index: 2;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
    }
    #construction-service {
        background-image: url('img/Construccion.png');
        background-size: cover;
        background-position: center;
        padding: 30px 20px;
        border-radius: 10px;
        color: white;
        position: relative;
    }
    #construction-service::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        background: rgba(0, 0, 0, 0.5);
        border-radius: 10px;
        z-index: -1;
    }
    #construction-service i,
    #construction-service h2,
    #construction-service p {
        position: relative;
        z-index: 2;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
    }
    #consulting-service {
        background-image: url('img/Asesor.png');
        background-size: cover;
        background-position: center;
        padding: 30px 20px;
        border-radius: 10px;
        color: white;
        position: relative;
    }
    #consulting-service::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        background: rgba(0, 0, 0, 0.5);
        border-radius: 10px;
        z-index: -1;
    }
    #consulting-service i,
    #consulting-service h2,
    #consulting-service p {
        position: relative;
        z-index: 2;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
    }
    .main-title-container {
        background-color: #D4AF37;
        padding: 15px 30px;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        margin: 60px auto 40px;
        width: auto;
        display: table;
        margin-left: auto;
        margin-right: auto;
    }
    .main-title {
        font-size: 3rem;
        color: white;
        margin: 0;
        text-align: center;
        font-weight: bold;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .hover-slice-gallery {
        width: 100%;
        height: 400px;
        display: flex;
        margin: 0 auto 50px;
        position: relative;
        overflow: hidden;
        border-radius: 8px;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
    }
    .slice {
        flex: 1;
        transition: all 0.5s ease;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        filter: grayscale(80%);
    }
    .slice:hover {
        flex: 3;
        filter: grayscale(0%);
    }
    .slice:hover::before {
        opacity: 0;
    }
    .slice::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.4);
        transition: opacity 0.5s ease;
        z-index: 1;
    }
    .slice-content {
        position: absolute;
        bottom: 20px;
        left: 20px;
        right: 20px;
        color: white;
        z-index: 2;
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.3s ease;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.8);
    }
    .slice:hover .slice-content {
        opacity: 1;
        transform: translateY(0);
    }
    .slice-number {
        font-size: 1.5rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    @media (max-width: 767px) {
        .hover-slice-gallery {
            height: 300px;
            flex-wrap: wrap;
        }
        .slice {
            min-width: 50%;
            height: 150px;
        }
        .slice:hover {
            flex: auto;
            transform: scale(1.05);
            z-index: 10;
        }
    }
    @media (max-width: 480px) {
        .slice {
            min-width: 100%;
            height: 180px;
        }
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
        z-index: 1000;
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
    #fullViewportCarousel {
        height: 100vh;
        width: 100vw;
        overflow: hidden;
    }
    #fullViewportCarousel .carousel-inner,
    #fullViewportCarousel .carousel-item {
        height: 100%;
    }
    #fullViewportCarousel .carousel-item img {
        object-fit: cover;
        height: 100%;
        width: 100%;
    }
    body,
    html {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }
    .video-gallery {
        padding: 40px 20px;
        text-align: center;
    }
    .video-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        max-width: 1200px;
        margin: 0 auto;
    }
    .video-container {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        aspect-ratio: 9/16;
    }
    .video-container video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .video-caption {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(0, 0, 0, 0.7);
        color: #D4AF37;
        padding: 15px;
        font-family: 'Caviar Dreams', sans-serif;
    }
    .testimonials-section {
        padding: 4rem 2rem;
        text-align: center;
        background: transparent;
        margin: 12rem auto 2rem auto;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .section-header {
        background: white;
        padding: 1.2rem 2rem;
        border-radius: 10px;
        margin: 0 auto 3rem auto;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        display: inline-block;
        width: auto;
        max-width: 90%;
        overflow: hidden;
        position: relative;
        transform-style: preserve-3d;
        perspective: 1000px;
        transition: all 0.5s cubic-bezier(0.23, 1, 0.320, 1);
        cursor: pointer;
    }
    .section-header:hover {
        background: #D4AF37;
        transform: rotateY(10deg) rotateX(10deg) scale(1.05);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }
    .section-header:before {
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
    .section-header:hover:before {
        transform: translateX(-100%);
    }
    .section-header:after {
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
    .section-header:hover:after {
        transform: translateX(100%);
    }
    .section-header h2 {
        font-size: 2.5rem;
        color: #D4AF37;
        margin-bottom: 1rem;
        text-transform: uppercase;
        letter-spacing: 2px;
        position: relative;
        z-index: 2;
        transition: color 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    }
    .section-header:hover h2 {
        color: white;
    }
    .gold-line {
        width: 100px;
        height: 3px;
        background: #D4AF37;
        margin: 0 auto 0;
        border-radius: 3px;
        position: relative;
        z-index: 2;
        transition: background 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    }
    .section-header:hover .gold-line {
        background: white;
    }
    .testimonials-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }
    .testimonial-card {
        position: relative;
        width: 100%;
        min-height: 450px;
        border-radius: 14px;
        z-index: 1111;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 20px 20px 60px #bebebe, -20px -20px 60px #ffffff;
        padding: 0;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        transform-style: preserve-3d;
        animation: rot 2s infinite ease;
    }
    .testimonial-card::before {
        content: "";
        position: absolute;
        top: 50%;
        left: 50%;
        width: 150%;
        height: 150%;
        background: conic-gradient(
            from 0deg,
            #D4AF37 0deg,
            #FFD700 30deg,
            #D4AF37 60deg,
            #FFD700 90deg,
            #D4AF37 120deg,
            #FFD700 150deg,
            #D4AF37 180deg,
            #FFD700 210deg,
            #D4AF37 240deg,
            #FFD700 270deg,
            #D4AF37 300deg,
            #FFD700 330deg,
            #D4AF37 360deg
        );
        animation: border-rotate 3s linear infinite;
        transform-origin: center center;
        transform: translate(-50%, -50%);
        z-index: 0;
    }
    @keyframes border-rotate {
        0% {
            transform: translate(-50%, -50%) rotate(0deg);
        }
        100% {
            transform: translate(-50%, -50%) rotate(360deg);
        }
    }
    @keyframes rot {
        0% {
            transform: rotateX(-15deg) translateY(0px);
        }
        50% {
            transform: rotateX(-15deg) translateY(-10px);
        }
        100% {
            transform: rotateX(-15deg) translateY(0px);
        }
    }
    .testimonial-card .bg {
        position: absolute;
        top: 5px;
        left: 5px;
        right: 5px;
        bottom: 5px;
        z-index: 2;
        background: rgba(255, 255, 255, .95);
        backdrop-filter: blur(24px);
        border-radius: 9px;
        overflow: hidden;
        padding: 2rem 1.8rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
    }
    .testimonial-card .blob {
        position: absolute;
        z-index: 1;
        top: 50%;
        left: 50%;
        width: 150px;
        height: 150px;
        border-radius: 50%;
        background-color: #ff0000;
        opacity: 1;
        filter: blur(12px);
        animation: blob-bounce 5s infinite ease;
    }
    @keyframes blob-bounce {
        0% {
            transform: translate(-100%, -100%) translate3d(0, 0, 0);
        }
        25% {
            transform: translate(-100%, -100%) translate3d(100%, 0, 0);
        }
        50% {
            transform: translate(-100%, -100%) translate3d(100%, 100%, 0);
        }
        75% {
            transform: translate(-100%, -100%) translate3d(0, 100%, 0);
        }
        100% {
            transform: translate(-100%, -100%) translate3d(0, 0, 0);
        }
    }
    .testimonial-card:hover {
        animation-play-state: paused;
        transform: rotateX(-15deg) translateY(-10px) scale(1.2) !important;
        box-shadow: 0px 0px 10px 10px #D4AF37;
        z-index: 1112;
    }
    .testimonial-card .quote-icon {
        font-size: 4rem;
        color: rgba(212, 175, 55, 0.15);
        position: absolute;
        top: 15px;
        left: 50%;
        transform: translateX(-50%);
        font-family: 'Caviar Dreams', sans-serif;
        line-height: 1;
        z-index: 3;
        width: 100%;
        text-align: center;
    }
    .testimonial-card .testimonial-text {
        font-size: 1.05rem;
        line-height: 1.7;
        color: black;
        font-style: italic;
        position: relative;
        z-index: 3;
        margin: 2.5rem 0 1.5rem 0;
        text-align: center;
        width: 100%;
        padding: 0 0.5rem;
        box-sizing: border-box;
    }
    .testimonial-card .client-info {
        margin-top: auto;
        text-align: center;
        border-top: 1px solid rgba(212, 175, 55, 0.3);
        padding-top: 1rem;
        position: relative;
        z-index: 3;
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .client-name {
        font-weight: bold;
        color: #D4AF37;
        font-size: 1.1rem;
        margin-bottom: 0.3rem;
        text-align: center;
        width: 100%;
    }
    .client-project {
        color: black;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        text-align: center;
        width: 100%;
    }
    .client-rating {
        color: #D4AF37;
        font-size: 0.9rem;
        text-align: center;
        width: 100%;
    }
    .testimonials-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('img/texture-bg.jpg') center/cover;
        opacity: 0.1;
        z-index: -1;
    }
    @media (max-width: 768px) {
        .section-header h2 {
            font-size: 2rem;
        }

        .testimonials-container {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 900px) {
        .video-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 600px) {
        .video-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 768px) {
        #fullViewportCarousel {
            height: 100svh;
        }
    }

    .video-service-wrapper {
        display: flex;
        gap: 2rem;
        align-items: center;
        margin: 2rem auto;
        justify-content: center;
        width: 100%;
        max-width: 1400px;
        flex-wrap: nowrap;
        position: relative;
    }
    .video-service-wrapper video {
        width: 300px;
        height: 500px;
        object-fit: cover;
        border-radius: 10px;
        flex-shrink: 0;
        display: block;
        background: rgba(0, 0, 0, 0.3);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
    }
    @media (max-width: 1024px) {
        .video-service-wrapper video {
            width: 200px;
            height: 400px;
        }
        .video-service-wrapper {
            gap: 1rem;
        }
    }
    @media (max-width: 768px) {
        .video-service-wrapper {
            flex-wrap: wrap;
            flex-direction: row;
        }
        .video-service-wrapper video {
            width: 150px;
            height: 250px;
            flex: 0 0 auto;
        }
        .video-service-wrapper .service {
            order: 3;
            width: 100%;
            max-width: 100%;
            margin-top: 1rem;
        }
        .video-service-wrapper video:first-child {
            order: 1;
        }
        .video-service-wrapper video:last-child {
            order: 2;
        }
    }
    @media (max-width: 480px) {
        .video-service-wrapper {
            flex-direction: column;
        }
        .video-service-wrapper video {
            width: 100%;
            max-width: 250px;
            height: auto;
            aspect-ratio: 9/16;
        }
        .video-service-wrapper .service {
            order: 2;
            margin-top: 1rem;
        }
    }
    .service {
        background: white;
        color: white;
        padding: 1.5rem;
        border-radius: 20px;
        border: 1px solid black;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        flex: 0 0 auto;
        width: 400px;
        min-height: 285px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        position: relative;
        transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        overflow: hidden;
        cursor: pointer;
    }
    .service:hover {
        background: #D4AF37;
        transform: scale(1.1) rotate(-2deg) !important;
        box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4), 0 0 20px rgba(212, 175, 55, 0.2);
        z-index: 10;
    }
    .service i {
        font-size: 4rem;
        margin-bottom: 0;
        color: rgb(241, 215, 130);
        width: 100%;
        height: 30%;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        transition: 0.2s ease-in-out;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .service:hover i {
        color: black;
    }
    .service .textBox {
        opacity: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 15px;
        transition: 0.2s ease-in-out;
        z-index: 2;
        position: relative;
        width: 100%;
    }
    .service .textBox .text {
        font-weight: bold;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5), 0 0 10px rgba(255, 255, 255, 0.3);
    }
    .service .textBox .head {
        font-size: 28px;
        font-weight: bold;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5), 0 0 10px rgba(255, 255, 255, 0.3);
    }
    .service .textBox .price {
        font-size: 20px;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5), 0 0 10px rgba(255, 255, 255, 0.3);
    }
    .service .textBox span {
        font-size: 16px;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5), 0 0 10px rgba(255, 255, 255, 0.3);
    }
    .service:hover .textBox {
        opacity: 1;
        transform: translateY(0);
    }
    .service:hover i {
        height: 65%;
        filter: blur(7px);
        animation: iconAnim 3s infinite;
        transform: translate(-50%, -50%) scale(1.1);
    }
    @keyframes iconAnim {
        0% {
            transform: translate(-50%, -50%) translateY(0);
        }
        50% {
            transform: translate(-50%, -50%) translateY(-20px);
        }
        100% {
            transform: translate(-50%, -50%) translateY(0);
        }
    }
    .service h2,
    .service h3 {
        font-family: 'Caviar Dreams', sans-serif;
        margin-bottom: 0;
        font-size: 28px;
        font-weight: bold;
        text-align: center;
        width: 100%;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5), 0 0 10px rgba(255, 255, 255, 0.3);
    }
    .service p {
        font-family: 'Caviar Dreams', sans-serif;
        color: white;
        margin: 0;
        font-size: 16px;
        font-weight: 500;
        text-align: center;
        width: 100%;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5), 0 0 10px rgba(255, 255, 255, 0.3);
    }
    .video-services-container {
        width: 100%;
        max-width: 1400px;
        margin: 12rem auto 2rem auto;
        padding: 0 2rem;
    }
    .video-services-container h3 {
        color: white;
        font-weight: bold;
    }
    .news-section {
        background: transparent;
        padding: 4rem 2rem;
        margin: 10rem auto 2rem auto;
        position: relative;
        overflow: hidden;
    }
    .news-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('img/EACfondo.png') center/cover;
        opacity: 0.05;
        z-index: 0;
    }
    .news-container {
        position: relative;
        z-index: 1;
        max-width: 1200px;
        margin: 0 auto;
    }
    .news-header {
        text-align: center;
        margin-bottom: 3rem;
    }
    .news-header-content {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        margin: 0 auto 2rem auto;
        display: block;
        width: 100%;
        max-width: 750px;
        overflow: hidden;
        position: relative;
        transform-style: preserve-3d;
        perspective: 1000px;
        transition: all 0.5s cubic-bezier(0.23, 1, 0.320, 1);
        cursor: pointer;
        text-align: center;
    }
    .news-header-content:hover {
        background: #D4AF37;
        transform: rotateY(10deg) rotateX(10deg) scale(1.05);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }
    .news-header-content:before {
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
    .news-header-content:hover:before {
        transform: translateX(-100%);
    }
    .news-header-content:after {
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
    .news-header-content:hover:after {
        transform: translateX(100%);
    }
    .news-header-content h2 {
        font-size: 2rem;
        color: #D4AF37;
        margin-bottom: 1rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-weight: bold;
        text-align: center;
        position: relative;
        z-index: 2;
        width: 100%;
        line-height: 1.3;
        transition: color 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    }
    .news-header-content:hover h2 {
        color: white;
    }
    .news-subtitle {
        font-size: 1.2rem;
        color: #666;
        margin-top: 1rem;
        margin-bottom: 0;
        position: relative;
        z-index: 2;
        text-align: center;
        transition: color 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    }
    .news-header-content:hover .news-subtitle {
        color: white;
    }
    .news-header-content .gold-line {
        background: #D4AF37;
        transition: background 0.5s cubic-bezier(0.23, 1, 0.320, 1);
    }
    .news-header-content:hover .gold-line {
        background: white;
    }
    .whatsapp-channel-link {
        display: inline-flex;
        align-items: center;
        background: #25D366;
        color: white;
        padding: 12px 24px;
        border-radius: 25px;
        text-decoration: none;
        font-weight: bold;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);
    }
    .whatsapp-channel-link:hover {
        background: #128C7E;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(37, 211, 102, 0.4);
        color: white;
    }
    .whatsapp-channel-link i {
        margin-right: 8px;
        font-size: 1.2rem;
    }
    .news-grid {
        width: 100%;
        min-height: 700px;
        height: auto;
        position: relative;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: visible;
        margin-top: 1rem;
        padding: 40px 0 100px 0;
    }
    .news-carousel-wrapper {
        width: 100%;
        height: 100%;
        min-height: 600px;
        position: relative;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: visible;
    }
    .news-carousel-inner {
        --w: 350px;
        --h: 450px;
        --translateZ: calc((var(--w) + var(--h)) / 1.8);
        --rotateX: -12deg;
        --perspective: 1200px;
        --quantity: 6;
        position: absolute;
        width: var(--w);
        height: var(--h);
        top: 45%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 2;
        transform-style: preserve-3d;
        animation: rotating-news 20s linear infinite;
    }
    @keyframes rotating-news {
        from {
            transform: translate(-50%, -50%) perspective(var(--perspective)) rotateX(var(--rotateX))
                rotateY(0);
        }
        to {
            transform: translate(-50%, -50%) perspective(var(--perspective)) rotateX(var(--rotateX))
                rotateY(1turn);
        }
    }
    .news-card {
        position: absolute;
        border: 2px solid rgba(212, 175, 55, 0.3);
        border-radius: 15px;
        overflow: hidden;
        inset: 0;
        background: white;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        height: 100%;
        transform: rotateY(calc((360deg / var(--quantity)) * var(--index)))
            translateZ(var(--translateZ));
        transform-style: preserve-3d;
        backface-visibility: hidden;
    }
    
    .news-card:hover {
        border-color: rgba(212, 175, 55, 0.6);
        box-shadow: 0 15px 35px rgba(212, 175, 55, 0.3);
    }
    .news-image {
        width: 100%;
        height: 200px;
        min-height: 200px;
        max-height: 200px;
        background: linear-gradient(45deg, #D4AF37, #F4D03F);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
        flex-shrink: 0;
        transform: translateZ(0);
    }
    .news-image i {
        font-size: 4rem;
        color: white;
        opacity: 0.8;
    }
    .news-category {
        position: absolute;
        top: 15px;
        left: 15px;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 5px 12px;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: bold;
    }
    .news-content {
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        flex: 1;
        transform: translateZ(0);
        background: white;
    }
    .news-title {
        font-size: 1.3rem;
        font-weight: bold;
        color: #333;
        margin-bottom: 0.8rem;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        min-height: 3.6rem;
        max-height: 3.6rem;
    }
    .news-excerpt {
        color: #666;
        line-height: 1.6;
        margin-bottom: 1rem;
        font-size: 0.95rem;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        flex: 1;
        min-height: 4.8rem;
        max-height: 4.8rem;
    }
    .news-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 1rem;
        border-top: 1px solid #eee;
        font-size: 0.85rem;
        color: #888;
        margin-top: auto;
        flex-shrink: 0;
    }
    .news-date {
        display: flex;
        align-items: center;
    }
    .news-date i {
        margin-right: 5px;
        color: #D4AF37;
    }
    .read-more {
        color: #D4AF37;
        text-decoration: none;
        font-weight: bold;
        transition: color 0.3s ease;
    }
    .read-more:hover {
        color: #B8941F;
    }
    .trending-badge {
        background: linear-gradient(45deg, #ff6b6b, #ee5a24);
        color: white;
        padding: 3px 8px;
        border-radius: 10px;
        font-size: 0.7rem;
        font-weight: bold;
        margin-left: 8px;
    }
    @media (max-width: 768px) {
        .news-header h2 {
            font-size: 2rem;
        }
        
        .news-grid {
            min-height: 600px;
            padding: 30px 0 80px 0;
            margin-top: 0.5rem;
        }
        
        .news-carousel-wrapper {
            min-height: 500px;
        }
        
        .news-carousel-inner {
            --w: 280px;
            --h: 400px;
            --translateZ: calc((var(--w) + var(--h)) / 3);
            --rotateX: -10deg;
        }
        
        .news-section {
            padding: 3rem 1rem;
        }
    }
    @media (max-width: 480px) {
        .news-grid {
            min-height: 550px;
            padding: 20px 0 60px 0;
            margin-top: 0.5rem;
        }
        
        .news-carousel-wrapper {
            min-height: 450px;
        }
        
        .news-carousel-inner {
            --w: 250px;
            --h: 380px;
            --translateZ: calc((var(--w) + var(--h)) / 3.5);
            --rotateX: -8deg;
        }
    }
    .infinite-carousel {
        position: relative;
        width: 100%;
        height: 650px;
        margin: 40px 0 20px 0;
        overflow: visible;
        box-shadow: none;
        background: transparent;
    }
    .carousel-track {
        display: flex;
        height: 100%;
        width: max-content;
        animation: scrollHorizontal 40s linear infinite;
    }
    .infinite-carousel .carousel-item {
        flex: 0 0 auto;
        width: 420px;
        height: 630px;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 20px;
        margin: 0 1.5rem;
        overflow: hidden;
        cursor: pointer;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .infinite-carousel .carousel-item:hover {
        transform: scale(1.05);
        box-shadow: 0 15px 35px rgba(212, 175, 55, 0.5);
        z-index: 10;
    }
    .infinite-carousel .carousel-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        filter: brightness(0.9);
        transition: filter 0.3s ease, opacity 0.5s ease-in-out;
    }
    .infinite-carousel .carousel-item:hover img { 
        filter: brightness(1); 
    }
    .carousel-caption {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: transparent;
        color: white;
        padding: 10px 35px 14px 35px;
        border-radius: 20px;
        text-align: center !important;
        z-index: 1000;
        pointer-events: auto;
        width: auto;
        max-height: 150px;
        max-width: 450px;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border: 2px solid rgba(255, 255, 255, 0.1);
        overflow: hidden;
        box-shadow:
            0 0 20px rgba(0, 0, 0, 0.3),
            inset 0 0 20px rgba(0, 0, 0, 0.2);
    }
    .carousel-caption::before {
        content: "";
        background: radial-gradient(
            circle at center,
            rgba(236, 221, 171, 0.1) 0%,
            rgba(236, 221, 171, 0.05) 50%,
            transparent 100%
        );
        filter: blur(20px);
        opacity: 0;
        width: 150%;
        height: 150%;
        position: absolute;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
        transition: opacity 0.3s ease;
        z-index: -1;
    }
    .carousel-caption:hover::before {
        opacity: 1;
    }
    .carousel-caption .glowing-elements {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: -1;
    }
    .carousel-caption .glow-1,
    .carousel-caption .glow-2,
    .carousel-caption .glow-3 {
        position: absolute;
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: radial-gradient(
            circle at center,
            rgba(236, 221, 171, 0.3) 0%,
            rgba(236, 221, 171, 0) 70%
        );
        filter: blur(15px);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .carousel-caption .glow-1 {
        top: -20px;
        left: -20px;
    }
    .carousel-caption .glow-2 {
        top: 50%;
        right: -30px;
        transform: translateY(-50%);
    }
    .carousel-caption .glow-3 {
        bottom: -20px;
        left: 30%;
    }
    .carousel-caption:hover .glowing-elements div {
        opacity: 1;
    }
    .carousel-caption .card-glare {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            125deg,
            rgba(255, 255, 255, 0) 0%,
            rgba(255, 255, 255, 0.05) 45%,
            rgba(255, 255, 255, 0.1) 50%,
            rgba(255, 255, 255, 0.05) 55%,
            rgba(255, 255, 255, 0) 100%
        );
        opacity: 0;
        transition: opacity 300ms;
        z-index: 1;
        pointer-events: none;
    }
    .carousel-caption:hover .card-glare {
        opacity: 1;
    }
    .carousel-caption .cyber-lines {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 0;
    }
    .carousel-caption .cyber-lines span {
        position: absolute;
        background: linear-gradient(
            90deg,
            transparent,
            rgba(92, 103, 255, 0.2),
            transparent
        );
    }
    .carousel-caption .cyber-lines span:nth-child(1) {
        top: 20%;
        left: 0;
        width: 100%;
        height: 1px;
        transform: scaleX(0);
        transform-origin: left;
        animation: lineGrow 3s linear infinite;
    }
    .carousel-caption .cyber-lines span:nth-child(2) {
        top: 40%;
        right: 0;
        width: 100%;
        height: 1px;
        transform: scaleX(0);
        transform-origin: right;
        animation: lineGrow 3s linear infinite 1s;
    }
    .carousel-caption .cyber-lines span:nth-child(3) {
        top: 60%;
        left: 0;
        width: 100%;
        height: 1px;
        transform: scaleX(0);
        transform-origin: left;
        animation: lineGrow 3s linear infinite 2s;
    }
    .carousel-caption .cyber-lines span:nth-child(4) {
        top: 80%;
        right: 0;
        width: 100%;
        height: 1px;
        transform: scaleX(0);
        transform-origin: right;
        animation: lineGrow 3s linear infinite 1.5s;
    }
    .carousel-caption .corner-elements {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 1;
    }
    .carousel-caption .corner-elements span {
        position: absolute;
        width: 15px;
        height: 15px;
        border: 3px solid #D4AF37;
        transition: all 0.3s ease;
        font-weight: bold;
    }
    .carousel-caption .corner-elements span:nth-child(1) {
        top: 10px;
        left: 10px;
        border-right: 0;
        border-bottom: 0;
    }
    .carousel-caption .corner-elements span:nth-child(2) {
        top: 10px;
        right: 10px;
        border-left: 0;
        border-bottom: 0;
    }
    .carousel-caption .corner-elements span:nth-child(3) {
        bottom: 10px;
        left: 10px;
        border-right: 0;
        border-top: 0;
    }
    .carousel-caption .corner-elements span:nth-child(4) {
        bottom: 10px;
        right: 10px;
        border-left: 0;
        border-top: 0;
    }
    .carousel-caption:hover .corner-elements span {
        border-color: #D4AF37;
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.8);
        border-width: 4px;
    }
    .carousel-caption .scan-line {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            to bottom,
            transparent,
            rgba(92, 103, 255, 0.1),
            transparent
        );
        transform: translateY(-100%);
        animation: scanMove 2s linear infinite;
        z-index: 1;
        pointer-events: none;
    }
    @keyframes lineGrow {
        0% {
            transform: scaleX(0);
            opacity: 0;
        }
        50% {
            transform: scaleX(1);
            opacity: 1;
        }
        100% {
            transform: scaleX(0);
            opacity: 0;
        }
    }
    @keyframes scanMove {
        0% {
            transform: translateY(-100%);
        }
        100% {
            transform: translateY(100%);
        }
    }
    .carousel-caption:hover {
        filter: brightness(1.1);
        transition: 300ms;
    }
    .carousel-caption h5 {
        font-size: 1.8rem;
        font-weight: bold;
        color: #D4AF37;
        text-align: center !important;
        margin: 0 0 4px 0;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.8);
        transition: all 0.3s ease;
        width: 100%;
        display: block;
        padding: 0;
        position: relative;
        z-index: 2;
    }
    .carousel-caption p { 
        font-size: 1.1rem; 
        margin: 0; 
        position: relative;
        z-index: 2;
    }
    @keyframes scrollHorizontal {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }
    .infinite-carousel::before,
    .infinite-carousel::after {
        content: none;
        display: none;
    }
    .image-modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.95);
        animation: fadeIn 0.3s ease;
    }
    .image-modal.active {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .modal-content {
        position: relative;
        max-width: 90%;
        max-height: 90%;
        margin: auto;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .modal-content img {
        max-width: 100%;
        max-height: 90vh;
        object-fit: contain;
        border-radius: 10px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        animation: zoomIn 0.3s ease;
    }
    @keyframes zoomIn {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .close-modal {
        position: absolute;
        top: 20px;
        right: 35px;
        color: #D4AF37;
        font-size: 40px;
        font-weight: bold;
        cursor: pointer;
        transition: color 0.3s ease, transform 0.3s ease;
        z-index: 10001;
    }
    .close-modal:hover {
        color: #fff;
        transform: rotate(90deg);
    }
    @media (max-width: 768px) {
        .infinite-carousel { height: 500px; overflow: visible; }
        .infinite-carousel .carousel-item { width: 320px; height: 480px; }
        div[style*="height: 650px"] { height: 500px !important; overflow: visible !important; padding-top: 20px !important; }
        .carousel-caption { top: 40%; left: 50%; transform: translate(-50%, -50%); padding: 8px 15px 12px 15px; }
        .carousel-caption h5 { font-size: 1.4rem; }
        .carousel-caption p { font-size: 1rem; }
        .modal-content img {
            max-width: 95%;
            max-height: 85vh;
        }
        .close-modal {
            top: 10px;
            right: 20px;
            font-size: 30px;
        }
    }
    @media (max-width: 576px) {
        .infinite-carousel { height: 450px; overflow: visible; }
        .infinite-carousel .carousel-item { width: 280px; height: 430px; margin: 0 0.8rem; }
        div[style*="height: 650px"] { height: 450px !important; overflow: visible !important; padding-top: 20px !important; }
        .carousel-caption { display: none; }
        .modal-content img {
            max-width: 98%;
            max-height: 80vh;
        }
    }
    .infinite-carousel:hover .carousel-track { animation-play-state: paused; }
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
    .zoom-card {
        transform: scale(0);
        transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1), 
                    opacity 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        opacity: 0;
        transform-origin: center center;
    }
    .zoom-card.active {
        transform: scale(1);
        opacity: 1;
    }
    .zoom-card:not(.active) {
        transform: scale(0);
        opacity: 0;
    }
    .zoom-card.active.testimonial-card:hover {
        transform: scale(1.2) !important;
    }
    .reveal {
        opacity: 0;
        transform: translateY(30px) scale(0);
        filter: blur(6px);
        transform-origin: center center;
    }
    .reveal.in-view {
        opacity: 1;
        transform: translateY(0) scale(1);
        filter: blur(0);
    }
    .reveal:not(.in-view) {
        opacity: 0;
        transform: translateY(30px) scale(0);
        filter: blur(6px);
    }
    .reveal,
    .reveal.in-view {
        transition: opacity 0.7s cubic-bezier(0.34, 1.56, 0.64, 1), 
                    transform 0.7s cubic-bezier(0.34, 1.56, 0.64, 1), 
                    filter 0.7s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .thumb {
        height: 180px;
        border-radius: 14px;
        background: linear-gradient(135deg, #2a2e58, #121532);
        position: relative;
        overflow: hidden;
    }
    .thumb::before {
        content: "";
        position: absolute;
        inset: -20%;
        background:
            radial-gradient(400px 200px at var(--mx, 50%) var(--my, 50%), rgba(212, 175, 55, 0.55), transparent 60%),
            radial-gradient(400px 200px at calc(var(--mx, 50%) + 120px) calc(var(--my, 50%) + 40px), rgba(255, 215, 0, 0.4), transparent 60%);
        transition: 0.08s linear;
    }
    @media (prefers-reduced-motion: reduce) {
        .reveal, .reveal.in-view {
            transition: opacity 0.3s ease;
        }
        .reveal {
            transform: translateY(0) scale(1);
            filter: none;
        }
        .reveal:not(.in-view) {
            transform: translateY(0) scale(1);
        }
        .thumb::before {
            transition: none;
        }
        .zoom-card {
            transition: opacity 0.3s ease;
        }
        .zoom-card:not(.active) {
            transform: scale(1);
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
    .hero-section-eac {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
        margin-bottom: 6rem;
    }
    .hero-bg-eac {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        overflow: hidden;
        z-index: 0;
        background: #000;
    }
    .hero-bg-eac video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        pointer-events: none;
        z-index: 0;
        border: none;
    }
    .hero-bg-overlay {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1;
        pointer-events: none;
    }
    .hero-content-eac {
        position: relative;
        z-index: 10;
        text-align: center;
        color: white;
        max-width: 900px;
        padding: 2rem;
    }
    .hero-badge-eac {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 9999px;
        margin-bottom: 1.5rem;
        font-size: 0.875rem;
        font-weight: 500;
        font-family: 'Caviar Dreams', sans-serif;
    }
    .hero-content-eac h1 {
        font-size: 3rem;
        font-weight: bold;
        margin-bottom: 1.5rem;
        line-height: 1.2;
        font-family: 'Caviar Dreams', sans-serif;
    }
    @media (min-width: 768px) {
        .hero-content-eac h1 {
            font-size: 4.5rem;
        }
    }
    .hero-gradient-eac {
        background: linear-gradient(to right, #D4AF37, #FFD700);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .hero-content-eac p {
        font-size: 1.25rem;
        margin-bottom: 2rem;
        color: rgba(255, 255, 255, 0.9);
        font-family: 'Caviar Dreams', sans-serif;
    }
    .hero-actions-eac {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        align-items: center;
        margin-bottom: 3rem;
    }
    @media (min-width: 640px) {
        .hero-actions-eac {
            flex-direction: row;
            justify-content: center;
        }
    }
    .hero-stats-eac {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 2rem;
        margin-top: 3rem;
        margin-bottom: 2rem;
    }
    @media (min-width: 768px) {
        .hero-stats-eac {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    .stat-item-eac {
        text-align: center;
    }
    .stat-number-eac {
        font-size: 2.5rem;
        font-weight: bold;
        color: #D4AF37;
        margin-bottom: 0.5rem;
        font-family: 'Caviar Dreams', sans-serif;
    }
    .stat-label-eac {
        font-size: 0.875rem;
        color: rgba(255, 255, 255, 0.8);
        font-family: 'Caviar Dreams', sans-serif;
    }
    .btn-hero-eac {
        padding: 0.75rem 1.5rem;
        border-radius: 0.5rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-family: 'Caviar Dreams', sans-serif;
    }
    .btn-hero-primary-eac {
        background: #D4AF37;
        color: white;
        border: 2px solid transparent;
    }
    .btn-hero-primary-eac:hover {
        background: transparent;
        border: 2px solid #ecddab;
        color: #ecddab;
        transform: scale(1.05);
    }
    .btn-hero-outline-eac {
        background: transparent;
        border: 2px solid white;
        color: white;
    }
    .btn-hero-outline-eac:hover {
        background: white;
        color: #ecddab;
    }
    .scroll-indicator-eac {
        position: absolute;
        bottom: 1rem;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        color: rgba(255, 255, 255, 0.7);
        cursor: pointer;
        z-index: 101;
    }
    .scroll-indicator-eac:hover {
        color: white;
    }
    .scroll-arrow-eac {
        animation: bounce-eac 2s infinite;
    }
    @keyframes bounce-eac {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    .fade-in-eac {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.8s, transform 0.8s;
    }
    .fade-in-eac.visible {
        opacity: 1;
        transform: translateY(0);
    }
    </style>
    <script>
    function getDaySeed() {
        const today = new Date();
        const year = today.getFullYear();
        const month = today.getMonth() + 1;
        const day = today.getDate();
        return year * 10000 + month * 100 + day;
    }
    const unsplashCollections = [
        ['1484154218962-a197022b5858', '1600607687939-ce8a6c25118c', '1600566753190-17f0baa2a6c3', '1600585154340-be6161a56a06', '1600607687644-c7171b42498f'],
        ['1512917774080-9991f1c4c750', '1600607687920-4e2a09cf159d', '1600607687780-4e2a09cf159d', '1600607687644-c7171b42498f', '1600566753086-3f5a5b917375'],
        ['1600607687939-ce8a6c25118c', '1600607687644-c7171b42498f', '1600566753190-17f0baa2a6c3', '1600585154526-990d1bee5fe5', '1600607687780-4e2a09cf159d'],
        ['1600607687644-c7171b42498f', '1600566753086-3f5a5b917375', '1600585154340-be6161a56a06', '1600607687939-ce8a6c25118c', '1484154218962-a197022b5858'],
        ['1600566753190-17f0baa2a6c3', '1600585154526-990d1bee5fe5', '1600607687939-ce8a6c25118c', '1600607687920-4e2a09cf159d', '1512917774080-9991f1c4c750'],
        ['1600607687920-4e2a09cf159d', '1600566753086-3f5a5b917375', '1600585154340-be6161a56a06', '1484154218962-a197022b5858', '1600607687780-4e2a09cf159d'],
        ['1484154218962-a197022b5858', '1600607687939-ce8a6c25118c', '1600566753190-17f0baa2a6c3', '1600585154340-be6161a56a06', '1600607687644-c7171b42498f'],
        ['1512917774080-9991f1c4c750', '1600607687920-4e2a09cf159d', '1600607687780-4e2a09cf159d', '1600607687644-c7171b42498f', '1600566753086-3f5a5b917375'],
        ['1600607687939-ce8a6c25118c', '1600607687644-c7171b42498f', '1600566753190-17f0baa2a6c3', '1600585154526-990d1bee5fe5', '1600607687780-4e2a09cf159d'],
        ['1600607687644-c7171b42498f', '1600566753086-3f5a5b917375', '1600585154340-be6161a56a06', '1600607687939-ce8a6c25118c', '1484154218962-a197022b5858'],
        ['1600566753190-17f0baa2a6c3', '1600585154526-990d1bee5fe5', '1600607687939-ce8a6c25118c', '1600607687920-4e2a09cf159d', '1512917774080-9991f1c4c750'],
        ['1600607687920-4e2a09cf159d', '1600566753086-3f5a5b917375', '1600585154340-be6161a56a06', '1484154218962-a197022b5858', '1600607687780-4e2a09cf159d'],
        ['1484154218962-a197022b5858', '1600607687939-ce8a6c25118c', '1600566753190-17f0baa2a6c3', '1600585154340-be6161a56a06', '1600607687644-c7171b42498f'],
        ['1512917774080-9991f1c4c750', '1600607687920-4e2a09cf159d', '1600607687780-4e2a09cf159d', '1600607687644-c7171b42498f', '1600566753086-3f5a5b917375'],
        ['1600607687939-ce8a6c25118c', '1600607687644-c7171b42498f', '1600566753190-17f0baa2a6c3', '1600585154526-990d1bee5fe5', '1600607687780-4e2a09cf159d'],
        ['1600607687644-c7171b42498f', '1600566753086-3f5a5b917375', '1600585154340-be6161a56a06', '1600607687939-ce8a6c25118c', '1484154218962-a197022b5858']
    ];
    const archDailyTerms = [
        'architecture', 'projects', 'interior-design', 'landscaping',
        'commercial-architecture', 'furniture-design-and-manufacturing', 'modular-architecture',
        'architectural-project', 'residential-architecture', 'commercial-building', 'interior-architecture',
        'urban-design', 'landscape-architecture', 'sustainable-architecture', 'contemporary-architecture',
        'modern-architecture', 'building-design', 'home-architecture', 'office-architecture',
        'luxury-architecture', 'minimalist-architecture', 'eco-architecture', 'industrial-architecture'
    ];
    function getUnsplashImage(index) {
        const seed = getDaySeed();
        const collection = unsplashCollections[index % unsplashCollections.length] || unsplashCollections[0];
        const imageIndex = (seed + index) % collection.length;
        const imageId = collection[imageIndex];
        const width = 420;
        const height = 630;
        
        return `https://images.unsplash.com/photo-${imageId}?w=${width}&h=${height}&fit=crop&q=80&auto=format`;
    }

    function getArchDailyStyleImage(index) {
        const seed = getDaySeed();
        const term = archDailyTerms[(seed + index) % archDailyTerms.length];
        const width = 420;
        const height = 630;
        
        return `https://source.unsplash.com/featured/${width}x${height}/?${term}&sig=${seed + index}`;
    }

    function getDriveImage(index) {
        const imgurImageIds = [
            'LX7YmzR',
            's3rhD22',
            'r45NVm0',
            'WXlGRoE',
            '7atM1q5',
            '3zErWSs',
            'a0LrDx5',
            'g3hbeKk',
            'T7DUsYF',
            'lXJd5jF',
            'NF8ZkdU',
            'pGahdij',
            'CnNMZau',
            'rkcQ0s8',
            'vxHjbaC',
            'LUECUNk'
        ];
        
        const imageIndex = index % 16;
        const imageId = imgurImageIds[imageIndex];
        
        return `https://i.imgur.com/${imageId}.jpg`;
    }

    function getDailyImage(index) {
        if (index < 16) {
            return getDriveImage(index);
        } else {
            if (index % 2 === 0) {
                return getUnsplashImage(index);
            } else {
                return getArchDailyStyleImage(index);
            }
        }
    }

    function updateImage(img, index) {
        img.style.opacity = '0.5';
        
        const newImg = new Image();
        let attempts = 0;
        const maxAttempts = 3;
        
        function tryLoadImage() {
            attempts++;
            let imageUrl;
            
            if (attempts === 1) {
                imageUrl = getDailyImage(index);
            } else if (attempts === 2) {
                if (index < 16) {
                    imageUrl = getDriveImage(index);
                } else {
                    if (index % 2 === 0) {
                        imageUrl = getArchDailyStyleImage(index);
                    } else {
                        imageUrl = getUnsplashImage(index);
                    }
                }
            } else {
                const defaultImages = [
                    '1484154218962-a197022b5858', '1512917774080-9991f1c4c750', '1600607687939-ce8a6c25118c',
                    '1600607687644-c7171b42498f', '1600566753190-17f0baa2a6c3', '1600607687920-4e2a09cf159d',
                    '1484154218962-a197022b5858', '1512917774080-9991f1c4c750', '1600607687939-ce8a6c25118c',
                    '1600607687644-c7171b42498f', '1600566753190-17f0baa2a6c3', '1600607687920-4e2a09cf159d',
                    '1484154218962-a197022b5858', '1512917774080-9991f1c4c750', '1600607687939-ce8a6c25118c',
                    '1600607687644-c7171b42498f'
                ];
                imageUrl = `https://images.unsplash.com/photo-${defaultImages[index % defaultImages.length]}?w=420&h=630&fit=crop&q=80&auto=format`;
            }
            
            newImg.onload = function() {
                img.src = this.src;
                img.style.opacity = '1';
            };
            
            newImg.onerror = function() {
                if (attempts < maxAttempts) {
                    tryLoadImage();
                } else {
                    const defaultImages = [
                        '1484154218962-a197022b5858', '1512917774080-9991f1c4c750', '1600607687939-ce8a6c25118c',
                        '1600607687644-c7171b42498f', '1600566753190-17f0baa2a6c3', '1600607687920-4e2a09cf159d'
                    ];
                    img.src = `https://images.unsplash.com/photo-${defaultImages[index % defaultImages.length]}?w=420&h=630&fit=crop&q=80&auto=format`;
                    img.style.opacity = '1';
                }
            };
            
            newImg.src = imageUrl;
        }
        
        tryLoadImage();
    }

    function checkAndUpdateImages() {
        const lastUpdate = localStorage.getItem('lastImageUpdate');
        const today = new Date().toDateString();
        
        if (lastUpdate !== today) {
            const images = document.querySelectorAll('#carouselTrack .carousel-item img');
            images.forEach((img, index) => {
                const itemIndex = parseInt(img.closest('.carousel-item').getAttribute('data-caption')) || index % 16;
                updateImage(img, itemIndex);
            });
            
            localStorage.setItem('lastImageUpdate', today);
        }
    }
    
    function showAccessModal(event) {
        if (!<?php echo isset($_SESSION['user_email']) ? 'true' : 'false'; ?>) {
            event.preventDefault();
            alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
            window.location.href = 'dashboard/login.php';
        }
    }
    
    function scrollToInfiniteCarousel() {
        const carouselTrack = document.getElementById('carouselTrack');
        if (carouselTrack) {
            
            const rect = carouselTrack.getBoundingClientRect();
            const currentScrollY = window.pageYOffset || document.documentElement.scrollTop;
            const elementTop = rect.top + currentScrollY;
            const elementHeight = rect.height;
            const windowHeight = window.innerHeight;
            const elementCenter = elementTop + (elementHeight / 2);
            const windowCenter = windowHeight / 2;
            const offset = 4 * 16; 
            const scrollPosition = elementCenter - windowCenter - offset;
            
            window.scrollTo({
                top: Math.max(0, scrollPosition),
                behavior: 'smooth'
            });
        }
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        
        const header = document.querySelector('header');
        const heroSection = document.querySelector('.hero-section-eac');
        
        function updateHeaderOpacity() {
            if (!header || !heroSection) return;
            
            const scrollY = window.scrollY || window.pageYOffset;
            const heroRect = heroSection.getBoundingClientRect();
            const heroTop = heroRect.top;
            const heroHeight = heroSection.offsetHeight;
            
            if (scrollY < heroHeight * 0.4) {
                
                const maxScroll = heroHeight * 0.4;
                const opacity = Math.min(scrollY / maxScroll, 1);
                header.style.opacity = Math.max(0, opacity);
                
                if (scrollY < heroHeight * 0.15) {
                    header.classList.add('transparent');
                } else {
                    header.classList.remove('transparent');
                }
            } else {
                
                header.style.opacity = 1;
                header.classList.remove('transparent');
            }
        }
        
        updateHeaderOpacity();
        
        window.addEventListener('scroll', updateHeaderOpacity, { passive: true });
        
        const fadeElements = document.querySelectorAll('.fade-in-eac');
        const observerFade = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });
        fadeElements.forEach(el => observerFade.observe(el));
        
        const carouselTrack = document.getElementById('carouselTrack');
        const infiniteCarousel = document.getElementById('infiniteCarousel');
        const captionTitle = document.getElementById('captionTitle');
        const captionText = document.getElementById('captionText');
        const captions = [
            { title: 'Diseño Arquitectónico', text: 'Transformamos tus ideas en realidad' },
            { title: 'Innovación en Espacios', text: 'Soluciones creativas para cada proyecto' },
            { title: 'Excelencia en Diseño', text: 'Calidad y atención al detalle' },
            { title: 'Proyectos Personalizados', text: 'Adaptados a tus necesidades' },
            { title: 'Arquitectura Moderna', text: 'Diseños contemporáneos e innovadores' },
            { title: 'Construcción de Calidad', text: 'Materiales y técnicas de vanguardia' },
            { title: 'Espacios Funcionales', text: 'Optimización de cada metro cuadrado' },
            { title: 'Interiores Únicos', text: 'Creando ambientes personalizados' },
            { title: 'Paisajismo Integral', text: 'Integrando naturaleza y diseño' },
            { title: 'Renovación y Remodelación', text: 'Transformando espacios existentes' },
            { title: 'Arquitectura Sostenible', text: 'Diseño respetuoso con el medio ambiente' },
            { title: 'Proyectos Comerciales', text: 'Espacios que impulsan tu negocio' },
            { title: 'Diseño de Interiores', text: 'Ambientes que reflejan tu personalidad' },
            { title: 'Arquitectura Residencial', text: 'Hogares pensados para ti' },
            { title: 'Consultoría Especializada', text: 'Asesoramiento profesional integral' },
            { title: 'Visualización 3D', text: 'Renderizados fotorrealistas' }
        ];
        
        function createCarouselItems() {
            if (!carouselTrack) return;
            for (let i = 0; i < 32; i++) {
                const itemIndex = i % 16;
                const carouselItem = document.createElement('div');
                carouselItem.className = 'carousel-item';
                carouselItem.setAttribute('data-caption', itemIndex);
                
                const img = document.createElement('img');
                img.alt = `Portfolio ${itemIndex + 1}`;
                img.style.opacity = '0.5';
                
                carouselItem.appendChild(img);
                carouselTrack.appendChild(carouselItem);
                
                updateImage(img, itemIndex);
            }
        }
        
        createCarouselItems();
        
        if (carouselTrack && infiniteCarousel && captionTitle && captionText) {
            captionTitle.textContent = captions[0].title;
            captionText.textContent = captions[0].text;

            carouselTrack.style.animation = 'scrollHorizontal 40s linear infinite';
            carouselTrack.style.animationPlayState = 'running';

            let currentCaptionIndex = 0;
            
            function updateCaption() {
                if (!captionTitle || !captionText) return;
                
                try {
                    if (captions[currentCaptionIndex]) {
                        captionTitle.textContent = captions[currentCaptionIndex].title;
                        captionText.textContent = captions[currentCaptionIndex].text;
                    }

                    currentCaptionIndex = (currentCaptionIndex + 1) % captions.length;
                } catch (error) {
                    console.error('Error updating caption:', error);
                }
            }

            setInterval(updateCaption, 3000);

            infiniteCarousel.addEventListener('mouseenter', function() {
                carouselTrack.style.animationPlayState = 'paused';
            });

            infiniteCarousel.addEventListener('mouseleave', function() {
                carouselTrack.style.animationPlayState = 'running';
            });
        }

        checkAndUpdateImages();
        
        setInterval(checkAndUpdateImages, 3600000); 

        const imageModal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImage');
        const closeModal = document.getElementById('closeModal');

        if (carouselTrack) {
            carouselTrack.addEventListener('click', function(e) {
                const carouselItem = e.target.closest('.carousel-item');
                if (carouselItem) {
                    e.stopPropagation();
                    const img = carouselItem.querySelector('img');
                    if (img && imageModal && modalImg) {
                        modalImg.src = img.src;
                        modalImg.alt = img.alt;
                        imageModal.classList.add('active');
                        document.body.style.overflow = 'hidden';
                    }
                }
            });
        }

        if (closeModal) {
            closeModal.addEventListener('click', function() {
                if (imageModal) {
                    imageModal.classList.remove('active');
                    document.body.style.overflow = ''; 
                }
            });
        }

        if (imageModal) {
            imageModal.addEventListener('click', function(e) {
                if (e.target === imageModal) {
                    imageModal.classList.remove('active');
                    document.body.style.overflow = ''; 
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && imageModal && imageModal.classList.contains('active')) {
                imageModal.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        function configurarAutoreproduccionReel6() {
            const reel6Videos = document.querySelectorAll('video[src*="EACreel6.mp4"], video[src*="C0BhHFr"], video[data-reel6="true"]');
            
            if (reel6Videos.length === 0) {
                console.log('No se encontraron videos EACreel6.mp4');
                return;
            }
            
            reel6Videos.forEach(function(video) {

                if (video._reel6Configurado) {
                    return;
                }
                video._reel6Configurado = true;
                
                console.log('Configurando autoreproducción para:', video.src);

                if (video.hasAttribute('loop')) {
                    video.removeAttribute('loop');
                }

                if (!video.hasAttribute('muted')) {
                    video.setAttribute('muted', 'muted');
                    video.muted = true;
                }

                function reiniciarYReproducir() {
                    if (!video) return;
                    
                    console.log('Reiniciando EACreel6 desde el inicio');
                    video.currentTime = 0;
                    
                    setTimeout(function() {
                        if (video.paused || video.ended) {
                            video.muted = true; 
                            const playPromise = video.play();
                            if (playPromise !== undefined) {
                                playPromise.then(function() {
                                    console.log('EACreel6 reproduciéndose correctamente');
                                }).catch(function(error) {
                                    console.error('Error al reproducir EACreel6:', error);
                                    setTimeout(reiniciarYReproducir, 500);
                                });
                            }
                        }
                    }, 50);
                }

                function handleEnded() {
                    console.log('EACreel6 terminó, reiniciando...');
                    reiniciarYReproducir();
                }

                let ultimoTiempo = 0;
                function handleTimeUpdate() {
                    if (!video || !video.duration) return;
                    
                    const tiempoActual = video.currentTime;
                    const duracion = video.duration;

                    if (duracion > 0 && tiempoActual >= duracion - 0.2 && tiempoActual < duracion) {
                        if (ultimoTiempo < duracion - 0.2) {

                            console.log('EACreel6 cerca del final, preparando reinicio...');
                        }
                    }

                    if (duracion > 0 && tiempoActual >= duracion - 0.05) {
                        reiniciarYReproducir();
                    }
                    
                    ultimoTiempo = tiempoActual;
                }

                video.addEventListener('ended', handleEnded, false);
                video.addEventListener('timeupdate', handleTimeUpdate, false);

                const intervaloVerificacion = setInterval(function() {
                    if (!video || !document.contains(video)) {
                        clearInterval(intervaloVerificacion);
                        return;
                    }
                    
                    if (video.duration > 0) {
                        if (video.ended || (video.currentTime >= video.duration - 0.05 && !video.paused)) {
                            reiniciarYReproducir();
                        }
                    }
                }, 100);

                video._reel6Handlers = {
                    ended: handleEnded,
                    timeupdate: handleTimeUpdate,
                    intervalo: intervaloVerificacion
                };

                function iniciarReproduccion() {
                    if (!video) return;
                    
                    video.muted = true;
                    
                    if (video.paused || video.ended) {
                        const playPromise = video.play();
                        if (playPromise !== undefined) {
                            playPromise.then(function() {
                                console.log('EACreel6 iniciado correctamente');
                            }).catch(function(error) {
                                console.error('Error al iniciar EACreel6:', error);
                            });
                        }
                    }
                }

                if (video.readyState >= 2) {
                    iniciarReproduccion();
                } else {
                    video.addEventListener('canplay', iniciarReproduccion, { once: true });
                    video.addEventListener('loadeddata', iniciarReproduccion, { once: true });
                    video.addEventListener('loadedmetadata', iniciarReproduccion, { once: true });
                }

                video.addEventListener('canplaythrough', iniciarReproduccion, { once: true });
            });
        }

        configurarAutoreproduccionReel6();

        setTimeout(configurarAutoreproduccionReel6, 300);
        setTimeout(configurarAutoreproduccionReel6, 800);
        setTimeout(configurarAutoreproduccionReel6, 1500);
        setTimeout(configurarAutoreproduccionReel6, 2500);

        window.addEventListener('load', function() {
            setTimeout(configurarAutoreproduccionReel6, 300);
            setTimeout(configurarAutoreproduccionReel6, 1000);
        });

        if (document.readyState === 'complete') {
            setTimeout(configurarAutoreproduccionReel6, 500);
        }
        
        const progress = document.getElementById('progress');
        function updateProgress() {
            const scrollTop = document.scrollingElement.scrollTop;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const p = docHeight > 0 ? (scrollTop / docHeight) : 0;
            if (progress) {
                progress.style.transform = `scaleX(${p})`;
            }
        }
        document.addEventListener('scroll', updateProgress, {passive: true});
        updateProgress();
        
        const zoomCards = Array.from(document.querySelectorAll('.zoom-card'));
        function updateZoom() {
            const mid = window.innerHeight / 2;
            zoomCards.forEach(card => {
                const r = card.getBoundingClientRect();
                const cardMid = r.top + r.height / 2;
                const dist = Math.abs(cardMid - mid);
                const threshold = window.innerHeight * 0.4;
                if (dist < threshold && r.top < window.innerHeight && r.bottom > 0) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });
        }
        document.addEventListener('scroll', updateZoom, {passive: true});
        updateZoom();
        
        const revealEls = Array.from(document.querySelectorAll('.reveal'));
        
        const videoContainer = document.querySelector('.video-services-container');
        if (videoContainer) {
           
            function checkVideoContainerVisibility() {
                const rect = videoContainer.getBoundingClientRect();
                const viewportHeight = window.innerHeight;
                
                if (rect.top < viewportHeight + 600 && rect.bottom > -600) {
                    videoContainer.classList.add('in-view');
                } else if (rect.top > viewportHeight + 600 || rect.bottom < -600) {
                    videoContainer.classList.remove('in-view');
                }
            }
            
            checkVideoContainerVisibility();
            
            document.addEventListener('scroll', checkVideoContainerVisibility, {passive: true});
            
            window.addEventListener('resize', checkVideoContainerVisibility, {passive: true});
            
            const videoIO = new IntersectionObserver((entries) => {
                for (const e of entries) {
                    if (e.isIntersecting) {
                        e.target.classList.add('in-view');
                    } else {
                        
                        const rect = e.target.getBoundingClientRect();
                        if (rect.top > window.innerHeight + 600 || rect.bottom < -600) {
                            e.target.classList.remove('in-view');
                        }
                    }
                }
            }, { rootMargin: '600px 0px 0px 0px', threshold: 0 });
            videoIO.observe(videoContainer);
        }
        
        const io = new IntersectionObserver((entries) => {
            for (const e of entries) {
                if (e.isIntersecting) {
                    e.target.classList.add('in-view');
                } else {
                    e.target.classList.remove('in-view');
                }
            }
        }, { rootMargin: '0px 0px -10% 0px', threshold: 0.15 });
        
        revealEls.forEach(el => {
            if (!el.classList.contains('video-services-container')) {
                io.observe(el);
            }
        });
        
        document.addEventListener('pointermove', (e) => {
            document.querySelectorAll('.thumb').forEach(th => {
                const r = th.getBoundingClientRect();
                const mx = ((e.clientX - r.left) / r.width) * 100;
                const my = ((e.clientY - r.top) / r.height) * 100;
                th.style.setProperty('--mx', mx + '%');
                th.style.setProperty('--my', my + '%');
            });
        }, {passive: true});
        
        const newsCarouselInner = document.getElementById('newsCarouselInner');
        if (newsCarouselInner) {
            const newsCards = newsCarouselInner.querySelectorAll('.news-card');
            const quantity = newsCards.length;
            
            if (quantity > 0) {
                
                newsCarouselInner.style.setProperty('--quantity', quantity);
                
                newsCards.forEach((card, index) => {
                    card.style.setProperty('--index', index);
                });
                
                newsCarouselInner.addEventListener('mouseenter', function() {
                    this.style.animationPlayState = 'paused';
                });
                
                newsCarouselInner.addEventListener('mouseleave', function() {
                    this.style.animationPlayState = 'running';
                });
            }
        }
        
        const mql = window.matchMedia('(prefers-reduced-motion: reduce)');
        const toggleMotion = () => {
            if (mql.matches) {
                document.removeEventListener('scroll', updateZoom);
            } else {
                document.addEventListener('scroll', updateZoom, {passive: true});
            }
        };
        if (mql.addEventListener) {
            mql.addEventListener('change', toggleMotion);
        }
    });
    </script>
</head>

<body>
    <div class="progress" id="progress"></div>
    <header>
        <div class="nav-wrapper">
            <div class="nav-bar">
                <div class="white-bar">
                    <div class="logo">
                        <a href="inicio.php"><img src="https://i.imgur.com/81P96p3.jpg" alt="E Logo" width="80"></a>
                    </div>
                </div>
                <div class="nav-trigger"></div>
                <nav class="nav-links" aria-label="Main Navigation">
                    <ul>
                        <li><a class="nav-link" href="dashboard/EAC.php">Conócenos</a></li>
                        <li><a class="nav-link" href="dashboard/servicios.php">Servicios</a></li>
                        <li><a class="nav-link" href="dashboard/index.php">Contáctanos</a></li>
                        <li><a class="nav-link" href="dashboard/agenda.php" onclick="showAccessModal(event)">Agendar Consulta</a></li>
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
                                    // Usuarios con id_rol 3 ven todo a través de menu.php
                                    $perfil_url = "menu.php?seccion=perfil";
                                    $configuracion_url = "menu.php?seccion=configuracion";
                                } elseif ($user_rol == 2) {
                                    $perfil_url = "panelAdmin.php?seccion=adminProfile";
                                    $configuracion_url = "panelAdmin.php?seccion=configuracion";
                                } else {
                                    // Por defecto o para administradores (id_rol == 1)
                                    $perfil_url = "panelAdmin.php?seccion=adminProfile";
                                }
                                ?>
                                <a class="nav-link" href="<?php echo $perfil_url; ?>">Perfil</a>
                                <a class="nav-link" href="<?php echo $configuracion_url; ?>">Configuración</a>
                                <a class="nav-link" href="dashboard/cerrar.php">Cerrar Sesión</a>
                            </div>
                        </li>
                        <?php else: ?>
                        <li><a class="nav-link" href="dashboard/login.php">Iniciar Sesión - Registro</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <section class="hero-section-eac">
        <div class="hero-bg-eac">
        <video 
            id="heroVideoEAC"
            autoplay 
            muted 
            loop 
            playsinline 
            preload="auto"
        >
            <source src="https://i.imgur.com/tLET91P.mp4" type="video/mp4">
        </video>
            <div class="hero-bg-overlay"></div>
        </div>
        <div class="hero-content-eac fade-in-eac">
            <div class="hero-badge-eac">EAC CONSTRUCCIONES</div>
            <h1>
                Transformamos Espacios en <span class="hero-gradient-eac">Experiencias Únicas</span>
            </h1>
            <p>
                Combinando funcionalidad, estética y sostenibilidad, creamos ambientes que inspiran y mejoran la calidad de vida
            </p>
            <div class="hero-actions-eac">
                <button class="btn-hero-eac btn-hero-primary-eac" onclick="window.location.href='dashboard/servicios.php'">
                    💎 Nuestros Servicios
                </button>
                <button class="btn-hero-eac btn-hero-outline-eac" onclick="showAccessModal(event); if(<?php echo isset($_SESSION['user_email']) ? 'true' : 'false'; ?>) window.location.href='dashboard/agenda.php';">
                    📲 Agendar Reunión
                </button>
            </div>
            <div class="hero-stats-eac">
                <div class="stat-item-eac">
                    <div class="stat-number-eac">15+</div>
                    <div class="stat-label-eac">Años de Experiencia</div>
                </div>
                <div class="stat-item-eac">
                    <div class="stat-number-eac">100+</div>
                    <div class="stat-label-eac">Proyectos Completados</div>
                </div>
                <div class="stat-item-eac">
                    <div class="stat-number-eac">100%</div>
                    <div class="stat-label-eac">Satisfacción del Cliente</div>
                </div>
                <div class="stat-item-eac">
                    <div class="stat-number-eac">24/7</div>
                    <div class="stat-label-eac">Soporte Disponible</div>
                </div>
            </div>
        </div>
        
        <div class="scroll-indicator-eac" onclick="scrollToInfiniteCarousel()">
            <span>Explorar</span>
            <div class="scroll-arrow-eac">↓</div>
        </div>
    </section>

    <div style="position: relative; width: 100%; height: 650px; margin: 4rem 0 20px 0; overflow: visible; padding-top: 20px;">
    <div id="infiniteCarousel" class="infinite-carousel">
        <div class="carousel-track" id="carouselTrack">

            </div>
        </div>

        <div class="carousel-caption" id="dynamicCaption">
            <div class="glowing-elements">
                <div class="glow-1"></div>
                <div class="glow-2"></div>
                <div class="glow-3"></div>
            </div>
            <div class="card-glare"></div>
            <div class="cyber-lines">
                <span></span>
                <span></span>
                <span></span>
                <span></span>
            </div>
            <div class="corner-elements">
                <span></span>
                <span></span>
                <span></span>
                <span></span>
            </div>
            <div class="scan-line"></div>
            <h5 id="captionTitle">Diseño Arquitectónico</h5>
            <p id="captionText">Transformamos tus ideas en realidad</p>
        </div>
    </div>

    <div id="imageModal" class="image-modal">
        <span id="closeModal" class="close-modal">&times;</span>
        <div class="modal-content">
            <img id="modalImage" src="" alt="">
        </div>
    </div>

    <main>
        <div class="video-services-container reveal">
            <?php echo $reels_html; ?>
        </div>

        <section class="testimonials-section">
            <div class="section-header reveal">
            <h2>Lo Que Dicen Nuestros Clientes</h2>
                <div class="gold-line"></div>
            </div>

            <div class="testimonials-container reveal">
                <div class="testimonial-card zoom-card">
                    <div class="blob"></div>
                    <div class="bg">
                        <div class="quote-icon">"</div>
                        <p class="testimonial-text">EAC transformó mi hogar en un espacio moderno y funcional. El equipo
                            mostró profesionalismo y creatividad en cada etapa del proyecto.</p>
                        <div class="client-info">
                            <div class="client-name">Juan Pérez</div>
                            <div class="client-project">Casa Residencial, Valencia</div>
                            <div class="client-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card zoom-card">
                    <div class="blob"></div>
                    <div class="bg">
                        <div class="quote-icon">"</div>
                        <p class="testimonial-text">Increíble atención al detalle en el diseño de nuestro local comercial.
                            Los renders fueron exactamente lo que imaginábamos y superaron nuestras expectativas.</p>
                        <div class="client-info">
                            <div class="client-name">María González</div>
                            <div class="client-project">Local Comercial, Naguanagua</div>
                            <div class="client-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card zoom-card">
                    <div class="blob"></div>
                    <div class="bg">
                        <div class="quote-icon">"</div>
                        <p class="testimonial-text">Su enfoque en la funcionalidad junto con el diseño estético dio como resultado espacios perfectos para nuestra empresa.</p>
                        <div class="client-info">
                            <div class="client-name">Carlos Rodríguez</div>
                            <div class="client-project">Oficinas Corporativas, San Diego</div>
                            <div class="client-rating">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="news-section">
            <div class="news-container">
                <div class="news-header">
                    <div class="news-header-content reveal">
                        <h2>"EAC Vitrina"<br>¡Noticias y Tendencias!</h2>
                            <div class="gold-line"></div>
                        <p class="news-subtitle">¡Mantente Actualizado con las Últimas Innovaciones!</p>
                    </div>
                    <a href="https://whatsapp.com/channel/0029VajMZxuBadme2IE5Qx0b" target="_blank" class="whatsapp-channel-link reveal">
                        <i class="fab fa-whatsapp"></i>
                        Únete a nuestro canal EAC Vitrina
                    </a>
                </div>

                <div class="news-grid">
                    <div class="news-carousel-wrapper">
                        <div class="news-carousel-inner" id="newsCarouselInner">
                            <?php echo $noticias_html; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    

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

    <?php 
    require_once 'includes/chatbase_config.php';
    require_once 'includes/chatbase_widget.php';
    ?>

</body>

</html>