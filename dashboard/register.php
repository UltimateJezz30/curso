<?php
session_start();
require_once '../modelo/conexion.php';
require_once 'oauth_config.php';
require_once '../includes/recaptcha_config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro</title>
    <?php include 'loader-assets.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED && defined('TURNSTILE_SITE_KEY') && TURNSTILE_SITE_KEY !== 'TU_TURNSTILE_SITE_KEY_AQUI'): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php endif; ?>
    <?php if (defined('GOOGLE_RECAPTCHA_ENABLED') && GOOGLE_RECAPTCHA_ENABLED && defined('GOOGLE_RECAPTCHA_SITE_KEY') && GOOGLE_RECAPTCHA_SITE_KEY !== 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI'): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?php echo GOOGLE_RECAPTCHA_SITE_KEY; ?>"></script>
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
    }
    header {
        display: flex;
        justify-content: center;
        padding: 1rem;
        background: transparent;
    }
    main {
        flex: 1;
        margin-top: 3rem;
        margin-bottom: 3rem;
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
    main {
        padding: 2rem 2rem;
        max-width: 1200px;
        margin: 3rem auto;
    }
    main h1 {
        margin-bottom: 1rem;
        font-size: 2rem;
        color: #4caf50;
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
        margin-top: auto;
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
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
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
        background-size: 80%;
        width: 100%;
        height: 100%;
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.25)) drop-shadow(0 -1px 2px rgba(255, 255, 255, 0.15)) drop-shadow(0 0 6px rgba(255, 255, 255, 0.3));
        transform: translateZ(8px);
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
    .main-section {
        padding-top: 5px;
        border: 1px solid #ccc;
        border-radius: 20px;
        padding: 20px 40px;
        background-color: rgba(255, 255, 255, 0.25);
        display: flex;
        justify-content: center;
        align-items: flex-start;
        width: fit-content;
        min-width: 300px;
        margin: 0 auto;
        position: relative;
        overflow: hidden;
        box-shadow: rgba(0, 0, 0, 0.4) 0px 2px 10px 0px,
            rgba(0, 0, 0, 0.5) 0px 2px 25px 0px;
    }
    .main-section::before {
        content: "";
        position: absolute;
        width: 25%;
        height: 150%;
        background: #C0C0C0;
        background: -webkit-linear-gradient(to right, #C0C0C0, #D4AF37, #DC143C);
        background: linear-gradient(to right, #C0C0C0, #D4AF37, #DC143C);
        animation: glowing 5s linear infinite;
        transform-origin: center;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 0;
    }
    .main-section > * {
        position: relative;
        z-index: 1;
    }
    @keyframes glowing {
        0% {
            transform: translate(-50%, -50%) rotate(0deg);
        }
        100% {
            transform: translate(-50%, -50%) rotate(360deg);
        }
    }
    .register-container {
        background-color: white;
        border: 2px solid rgba(255, 255, 255, 0.84);
        border-radius: 8px;
        padding: 45px;
        width: 100%;
        max-width: 550px;
        margin-top: 0;
        position: relative;
        height: auto;
        color: black;
        overflow: hidden;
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
    h2 {
        text-align: center;
        margin-top: 0;
        margin-bottom: 35px;
        color: #D4AF37;
        position: relative;
        z-index: 2;
    }
    .register-container input[type="email"],
    .register-container input[type="password"],
    .register-container input[type="text"],
    .register-container input[type="file"],
    .register-container select,
    .register-container input[type="date"] {
        width: 100%;
        padding: 10px;
        margin-bottom: 30px;
        border: 1px solid #ddd;
        border-radius: 50px;
        position: relative;
        z-index: 2;
    }
    .register-container button {
        width: 25%;
        padding: 10px;
        background-color: #D4AF37;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }
    .register-container button:hover {
        background-color: #D4AF37;
    }
    .password-container {
        display: flex;
        align-items: center;
        position: relative;
        margin-bottom: 30px;
        z-index: 2;
    }
    label[for="clave"] + .password-container {
        margin-bottom: 10px !important;
    }
    label[for="confirm_password"] + .password-container {
        margin-bottom: 10px !important;
    }
    label[for="telefono"] + div {
        margin-bottom: 10px !important;
        display: flex;
        align-items: center;
        width: 100%;
    }
    label[for="telefono"] + div input#telefono {
        margin-bottom: 10 !important;
    }
    label[for="telefono"] + div select#prefijo_movil {
        margin-bottom: 10 !important;
        height: 40px;
        line-height: 40px;
        padding: 10px;
    }
    .password-container input {
        width: 100%;
        padding: 10px 40px 10px 20px;
        border: 1px solid #ccc;
        border-radius: 50px;
        font-size: 16px;
        outline: none;
        margin-bottom: 0;
        height: 40px;
        line-height: 40px;
    }
    .password-container button {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        padding: 0;
        width: 24px;
        height: 24px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #666;
        line-height: 1;
        z-index: 3;
        margin-top: -15px;
    }
    .password-container button:hover {
        background: none;
    }
    .password-container button:hover i {
        color: #666;
    }
    .password-container button i {
        font-size: 16px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
    }
    button[type="submit"] {
        display: block;
        margin: 0 auto;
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
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition-duration: 1s;
        overflow: hidden;
        margin: 0;
        padding: 0;
        font-size: 16px;
        font-weight: bold;
        box-sizing: border-box;
    }
    .submit-btn::before {
        position: absolute;
        content: "ENVIAR";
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
    .submit-btn:active::before {
        transform: translate(-50%, -50%) scale(0.98);
    }
    .hidden-password {
        background-color: #ddd;
        color: #ddd;
        user-select: text !important;
        font-family: 'Caviar Dreams', sans-serif;
        padding: 5px;
        display: inline-block;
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
    .registration-info {
        text-align: center;
        margin-bottom: 5px;
    }
    .registration-info p {
        margin: 5px 0;
    }
    .recovery-info {
        text-align: center;
        margin-top: 5px;
    }
    .recovery-info p {
        margin: 0;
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

        <div class="main-section">
            <div class="register-container">
                <div class="animated-bar" id="animated-bar"></div>
                <h2>¡Registro de Usuario!</h2>
                <?php
            function checkDuplicateValue($field, $value, $bd) {
                $query = "SELECT COUNT(*) as count FROM usuario WHERE $field = ?";
                $stmt = $bd->prepare($query);
                $stmt->execute([$value]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                return $result['count'] > 0;
            }
            $error_messages = [];

            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                $email = $_POST['correo'] ?? '';
                $password = $_POST['clave'] ?? '';
                $telefono = $_POST['telefono'] ?? '';
                $documento_identidad = $_POST['documento_identidad'] ?? '';

                if (checkDuplicateValue('correo', $email, $bd)) {
                    $error_messages[] = "Este correo electrónico ya está registrado.";
                }
                if (checkDuplicateValue('clave', $password, $bd)) {
                    $error_messages[] = "Esta contraseña ya está en uso. Por favor, elija una diferente.";
                }
                if (checkDuplicateValue('telefono', $telefono, $bd)) {
                    $error_messages[] = "Este número de teléfono ya está registrado.";
                }
                if (checkDuplicateValue('documento_identidad', $documento_identidad, $bd)) {
                    $error_messages[] = "Este documento de identidad ya está registrado.";
                }
                if (empty($error_messages)) {
                }
            }
            ?>
                <?php if (!empty($error_messages)): ?>
                <div class="error-messages" style="color: red; margin-bottom: 15px;">
                    <?php foreach ($error_messages as $message): ?>
                    <p><?php echo htmlspecialchars($message); ?></p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
                <div class="success-message" style="color: green; margin-bottom: 15px; padding: 10px; background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px;">
                    <p><?php echo htmlspecialchars($_GET['message'] ?? 'Registro exitoso'); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['error']) && $_GET['error'] == '1'): ?>
                <div class="error-message" style="color: red; margin-bottom: 15px; padding: 10px; background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;">
                    <p><?php echo htmlspecialchars($_GET['message'] ?? 'Error en el registro'); ?></p>
                </div>
                <?php endif; ?>
                
                <div class="provider-buttons">
                    <a href="#" class="provider-btn hotmail-btn" onclick="return registerWithHotmail(event);">
                        <i class="fab fa-microsoft"></i>
                        Outlook
                    </a>
                    <a href="#" class="provider-btn gmail-btn" onclick="return registerWithGmail(event);">
                        <i class="fab fa-google"></i>
                        Google
                    </a>
                    <a href="#" class="provider-btn linkedin-btn" onclick="return registerWithLinkedIn(event);">
                        <i class="fab fa-linkedin"></i>
                        LinkedIn
                    </a>
                    <a href="#" class="provider-btn yahoo-btn" onclick="return registerWithYahoo(event);">
                        <i class="fab fa-yahoo"></i>
                        Yahoo
                    </a>
                </div>
                
                <div class="divider">
                    <span>o</span>
                </div>
                
                <form method="POST" action="../grabacion/grabaRegister.php" id="registerForm" enctype="multipart/form-data">

                    <label for="nombres" style="color: rgb(219, 208, 42);">Nombre(s):</label>
                    <input type="text" id="nombres" name="nombres" required placeholder="Ingrese su Nombre(s)"
                        pattern="[A-Za-zÁáÉéÍíÓóÚúÑñ\s\.,'-]+" 
                        onkeypress="return validateNameInput(event)"
                        style="width: 100%; padding: 10px; font-size: 16px;">

                    <label for="apellidos" style="color: rgb(219, 208, 42);">Apellido(s):</label>
                    <input type="text" id="apellidos" name="apellidos" required placeholder="Ingrese su Apellido(s)"
                        pattern="[A-Za-zÁáÉéÍíÓóÚúÑñ\s\.,'-]+" 
                        onkeypress="return validateNameInput(event)"
                        style="width: 100%; padding: 10px; font-size: 16px;">

                    <label for="correo" style="color: rgb(219, 208, 42);">Correo:</label>
                    <input type="email" id="correo" name="correo" required placeholder="Ingrese su E-mail"
                        style="width: 100%; padding: 10px; font-size: 16px;">

                    <label for="clave" style="color: rgb(219, 208, 42);">Contraseña:</label>
                    <div class="password-container">
                        <input type="password" id="clave" name="clave" required placeholder="Ingrese su Contraseña"
                            style="width: 100%; padding: 10px; font-size: 16px;">
                        <button type="button" onclick="togglePassword('clave', this)">
                            <i class="fas fa-eye" style="color: rgb(219, 208, 42);"></i>
                        </button>
                    </div>

                    <label for="confirm_password" style="color: rgb(219, 208, 42);">Confirmar Contraseña:</label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" name="confirm_password" required
                            placeholder="Confirme su Contraseña" style="width: 100%; padding: 10px; font-size: 16px;">
                        <button type="button" onclick="togglePassword('confirm_password', this)">
                            <i class="fas fa-eye" style="color: rgb(219, 208, 42);"></i>
                        </button>
                    </div>
                    <p id="confirm_password_error" style="color: red; display: none;">Las contraseñas no coinciden.</p>

                    <label for="fotoPerfil" style="color: rgb(219, 208, 42);">Imagen de Perfil:</label>
                    <input type="file" id="fotoPerfil" name="fotoPerfil" accept="image/*" required
                        style="width: 100%; padding: 10px; font-size: 16px; border: 1px solid #ddd; border-radius: 50px; background-color: white; margin-bottom: 30px;">

                    <label for="telefono" style="color: rgb(219, 208, 42);">Número de Teléfono:</label>
                    <div style="display: flex; align-items: center; width: 100%;">
                        <select id="prefijo_movil" name="prefijo_movil" required
                            style="width: 100px; margin-right: 10px;">
                            <option value="">...</option>
                            <option value="0412">0412</option>
                            <option value="0422">0422</option>
                            <option value="0414">0414</option>
                            <option value="0424">0424</option>
                            <option value="0416">0416</option>
                            <option value="0426">0426</option>
                            <option value="0212">0212</option>
                        </select>
                        <input type="text" id="telefono" name="telefono" required
                            placeholder="Ingrese su Número"
                            pattern="[0-9]+"
                            onkeypress="return validatePhoneInput(event)"
                            style="flex: 1; padding: 10px; font-size: 16px;">
                    </div>

                    <label for="fecha_nacimiento" style="color: rgb(219, 208, 42);">Fecha de Nacimiento:</label>
                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" required>

                    <label for="documento_identidad" style="color: rgb(219, 208, 42);">Documento de Identidad:</label>
                    <div style="display: flex; align-items: center; width: 100%;">
                        <select id="tipo_documento" name="tipo_documento" required
                            style="width: 100px; margin-right: 10px;">
                            <option value="">...</option>
                            <option value="V">V</option>
                            <option value="J">J</option>
                            <option value="E">E</option>
                        </select>
                        <input type="text" id="documento_identidad" name="documento_identidad" required
                            placeholder="Ingrese su Documento"
                            style="flex: 1; padding: 10px; font-size: 16px;">

                    </div>

                    <label for="direccion_completa" style="color: rgb(219, 208, 42);">Dirección:</label>
                    <input type="text" id="direccion_completa" name="direccion_completa" required
                        placeholder="Ingrese su Dirección Completa"
                        style="width: 100%; padding: 10px; font-size: 16px;">

                    <label for="source" style="color: rgb(219, 208, 42);">¿Cómo te enteraste de EAC Construcciones?</label>
                    <select id="source" name="source" required>
                        <option value="" style="color: rgb(219, 208, 42);">Seleccionar...</option>
                        <option value="tv" style="color: rgb(219, 208, 42);">Televisión</option>
                        <option value="radio" style="color: rgb(219, 208, 42);">Radio</option>
                        <option value="facebook" style="color: rgb(219, 208, 42);">Facebook</option>
                        <option value="instagram" style="color: rgb(219, 208, 42);">Instagram</option>
                        <option value="telegram" style="color: rgb(219, 208, 42);">Telegram</option>
                        <option value="twitter" style="color: rgb(219, 208, 42);">X</option>
                        <option value="whatsapp" style="color: rgb(219, 208, 42);">WhatsApp</option>
                        <option value="tiktok" style="color: rgb(219, 208, 42);">TikTok</option>
                        <option value="linkedin" style="color: rgb(219, 208, 42);">LinkedIn</option>
                        <option value="youtube" style="color: rgb(219, 208, 42);">YouTube</option>
                        <option value="websites" style="color: rgb(219, 208, 42);">Páginas Web Similares</option>
                        <option value="recomendacion" style="color: rgb(219, 208, 42);">Recomendaciones</option>
                        <option value="publicidad" style="color: rgb(219, 208, 42);">Publicidad</option>
                        <option value="otros" style="color: rgb(219, 208, 42);">Otros...</option>
                    </select>

                    <div style="margin-bottom: 10px;">
                        <label style="color: rgb(219, 208, 42);">
                            <input type="checkbox" name="terms" required> Al Registrarme, Confirmo ser Mayor de Edad y
                            Acepto los Términos y Condiciones, así como El Aviso de Privacidad del Presente Sitio.
                        </label>
                    </div>

                    <div style="margin-top: 20px; margin-bottom: 30px;">
                        <label style="color: rgb(219, 208, 42);">
                            <input type="checkbox" name="offers"> Deseo recibir Información y Notificaciones de EAC
                            Construcciones.
                        </label>
                    </div>

                    <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED && defined('TURNSTILE_SITE_KEY') && TURNSTILE_SITE_KEY !== 'TU_TURNSTILE_SITE_KEY_AQUI'): ?>
                    <div id="turnstile-container" style="margin: 20px 0; display: none; justify-content: center;"></div>
                    <?php endif; ?>
                    <div style="text-align: center; margin-top: 30px; margin-bottom: 20px;">
                        <button type="submit" class="submit-btn" id="submitBtn">ENVIAR</button>
                    </div>
                </form>
                <div class="registration-info">
                    <p style="color: rgb(219, 208, 42);">¿Ya estás Registrado?</p>
                    <p><a href="login.php">Inicia Sesión</a></p>
                </div>
                <div class="recovery-info">
                        <p><a href="recovery.php">¿Olvidaste tu Contraseña?</a></p>
                    </div>
            </div>
    </main>

    <script>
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

    // Función para habilitar copiar en campos de contraseña
    function enablePasswordCopy() {
        ['clave', 'confirm_password'].forEach(id => {
            const field = document.getElementById(id);
            
            if (field) {
                // Agregar listener para Ctrl+C
                field.addEventListener('keydown', function(e) {
                    if (e.ctrlKey && e.key === 'c') {
                        e.preventDefault();
                        e.stopPropagation();
                        copyToClipboard(field.value);
                        return false;
                    }
                });
                
                // Agregar listener para el evento copy (cuando se usa el menú contextual o Ctrl+C)
                field.addEventListener('copy', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    copyToClipboard(field.value);
                    return false;
                });
                
                // Permitir selección de texto incluso cuando está oculto
                field.addEventListener('focus', function() {
                    if (field.type === 'password' && field.value) {
                        // Seleccionar todo el texto cuando se enfoca
                        setTimeout(() => {
                            field.setSelectionRange(0, field.value.length);
                        }, 0);
                    }
                });
            }
        });
    }

    // Ejecutar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enablePasswordCopy);
    } else {
        enablePasswordCopy();
    }
    function validarCorreo() {
        var correo = document.getElementById("correo").value;
        var mensajeError = document.getElementById("correo_error");
        var correoRegex =
            /^[a-z0-9._%+-]+@(gmail\.com|hotmail\.es|hotmail\.com|outlook\.es|outlook\.com|yahoo\.es|yahoo\.com)$/;

        if (!correoRegex.test(correo)) {
            mensajeError.style.display = "block";
            mensajeError.innerText =
                "Correo inválido. Debe estar en minúsculas y terminar en @gmail.com, @hotmail.es, @hotmail.com, @outlook.es, @outlook.com, @yahoo.es o @yahoo.com.";
            return false;
        } else {
            mensajeError.style.display = "none";
            return true;
        }
    }
    function validatePassword() {
        const password = document.getElementById("clave").value;
        const confirmPassword = document.getElementById("confirm_password").value;
        const errorElement = document.getElementById("confirm_password_error");
        const submitButton = document.querySelector("button[type='submit']");
        const passwordPattern = /^(?=.*[A-Z])(?=.*[\W_]).{12,}$/;

        if (!password && !confirmPassword) {
            errorElement.style.display = "none";
            submitButton.disabled = false;
            return true;
        }
        if (!passwordPattern.test(password) && password !== "") {
            errorElement.textContent = "La Contraseña debe tener Mínimo 12 Caracteres, una MAYÚSCULA y un Símbolo.";
            errorElement.style.display = "block";
            submitButton.disabled = true;
            return false;
        }
        if (password !== confirmPassword && confirmPassword !== "") {
            errorElement.textContent = "Las contraseñas no coinciden.";
            errorElement.style.display = "block";
            submitButton.disabled = true;
            return false;
        }
        errorElement.style.display = "none";
        submitButton.disabled = false;
        return true;
    }
    document.getElementById("clave").addEventListener("input", validatePassword);
    document.getElementById("confirm_password").addEventListener("input", validatePassword);

    document.addEventListener("DOMContentLoaded", function() {
        const registerForm = document.getElementById('registerForm') || document.querySelector("form[method='POST']");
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
        
        if (registerForm && submitBtn && turnstileContainer) {
            
            registerForm.addEventListener("submit", function(event) {
                event.preventDefault();
                
                if (!validatePassword()) {
                    return false;
                }
                
                if (!checkTurnstileToken() || !turnstileCompleted) {
                    turnstileContainer.style.display = 'flex';
                    
                    if (turnstileWidgetId === null && typeof turnstile !== 'undefined') {
                        turnstileWidgetId = turnstile.render(turnstileContainer, {
                            sitekey: siteKey,
                            callback: function(token) {
                                turnstileCompleted = true;
                                submitBtn.style.opacity = '1';
                                submitBtn.disabled = false;
                                // Mantener el contenedor de Turnstile visible después de completarlo
                                // El usuario debe hacer clic nuevamente en ENVIAR para enviar el formulario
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
                } else {
                    // Si Turnstile ya está completado, enviar el formulario
                    enviarFormularioRegistro();
                }
            });
        }
        <?php else: ?>
        if (registerForm) {
            registerForm.addEventListener("submit", function(event) {
                event.preventDefault();
                if (!validatePassword()) {
                    return false;
                }
                // Enviar formulario por AJAX
                enviarFormularioRegistro();
            });
        }
        <?php endif; ?>
        
        // Funciones para controlar el loader
        function showLoader() {
            const loaderContainer = document.getElementById('loaderContainer');
            if (loaderContainer) {
                loaderContainer.style.display = 'flex';
            }
        }
        
        function hideLoader() {
            const loaderContainer = document.getElementById('loaderContainer');
            if (loaderContainer) {
                loaderContainer.style.display = 'none';
            }
        }
        
        // Función para enviar el formulario por AJAX
        function enviarFormularioRegistro() {
            const form = document.getElementById('registerForm') || document.querySelector("form[method='POST']");
            const submitBtn = document.getElementById('submitBtn');
            
            if (!form) {
                console.error('Formulario no encontrado');
                return;
            }
            
            const formData = new FormData(form);
            
            // Deshabilitar el botón mientras se procesa
            if (submitBtn) {
                submitBtn.disabled = true;
            }
            
            // Mostrar el loader completo
            showLoader();
            
            fetch('../grabacion/grabaRegister.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                // Verificar el status de la respuesta
                if (!response.ok) {
                    return response.text().then(text => {
                        console.error('Error HTTP:', response.status, text);
                        throw new Error(`Error del servidor: ${response.status}`);
                    });
                }
                
                // Verificar si la respuesta es JSON
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.includes("application/json")) {
                    return response.json();
                } else {
                    // Si no es JSON, leer como texto para ver qué error hay
                    return response.text().then(text => {
                        console.error('Respuesta no JSON:', text);
                        // Intentar parsear como JSON de todas formas
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error('El servidor no respondió con JSON válido. Respuesta: ' + text.substring(0, 200));
                        }
                    });
                }
            })
            .then(data => {
                // Ocultar el loader
                hideLoader();
                
                if (data && data.success) {
                    // Mostrar mensaje de éxito en la misma página
                    mostrarMensajeVerificacion(data.message, data.email);
                    // Limpiar el formulario
                    form.reset();
                } else {
                    // Mostrar mensaje de error
                    mostrarMensajeError(data?.message || 'Error al registrar. Por favor, inténtalo de nuevo.');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                }
            })
            .catch(error => {
                // Ocultar el loader en caso de error
                hideLoader();
                
                console.error('Error completo:', error);
                console.error('Mensaje de error:', error.message);
                
                // Mostrar mensaje de error más descriptivo
                let errorMessage = 'Error al conectar con el servidor. Por favor, verifica tu conexión e inténtalo de nuevo.';
                if (error.message) {
                    errorMessage += '\n\nDetalle: ' + error.message;
                }
                
                mostrarMensajeError(errorMessage);
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            });
        }
        
        // Función para mostrar el mensaje de verificación
        function mostrarMensajeVerificacion(mensaje, email) {
            const registerContainer = document.querySelector('.register-container');
            if (!registerContainer) {
                console.error('Contenedor de registro no encontrado');
                return;
            }
            
            // Ocultar el formulario y otros elementos
            const form = document.getElementById('registerForm') || document.querySelector("form[method='POST']");
            const h2Title = registerContainer.querySelector('h2');
            const animatedBar = registerContainer.querySelector('.animated-bar');
            const divider = registerContainer.querySelector('.divider');
            const providerButtons = registerContainer.querySelector('.provider-buttons');
            const registrationInfo = registerContainer.querySelector('.registration-info');
            const recoveryInfo = registerContainer.querySelector('.recovery-info');
            
            if (form) form.style.display = 'none';
            if (h2Title) h2Title.style.display = 'none';
            if (animatedBar) animatedBar.style.display = 'none';
            if (divider) divider.style.display = 'none';
            if (providerButtons) providerButtons.style.display = 'none';
            if (registrationInfo) registrationInfo.style.display = 'none';
            if (recoveryInfo) recoveryInfo.style.display = 'none';
            
            // Crear o actualizar el mensaje
            let mensajeDiv = document.getElementById('mensaje-verificacion');
            if (!mensajeDiv) {
                mensajeDiv = document.createElement('div');
                mensajeDiv.id = 'mensaje-verificacion';
                registerContainer.appendChild(mensajeDiv);
            }
            
            // Estilos para que el mensaje esté dentro del contenedor
            mensajeDiv.style.cssText = 'position: relative; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; text-align: center; margin: 20px 0;';
            
            mensajeDiv.innerHTML = `
                <div style="color: #28a745; font-size: 3em; margin-bottom: 20px;">
                    <i class="fas fa-envelope-circle-check"></i>
                </div>
                <h2 style="color: #D4AF37; margin-bottom: 20px; font-size: 1.5em;">Correo de Verificación Enviado</h2>
                <p style="color: #333; line-height: 1.6; margin-bottom: 20px;">${mensaje}</p>
                <p style="color: #666; font-size: 0.9em; margin-top: 20px;">Por favor, revisa tu bandeja de entrada (y la carpeta de spam) y haz clic en el enlace de confirmación.</p>
                <p style="color: #666; font-size: 0.9em; margin-top: 10px;"><strong>Correo:</strong> ${email || 'Tu correo registrado'}</p>
                <button id="btnCerrarMensaje" style="margin-top: 20px; padding: 10px 30px; background-color: #D4AF37; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 5px;">
                    ✔ Entendido
                </button>
            `;
            
            // Agregar event listener al botón para redirigir a login.php
            const btnCerrar = document.getElementById('btnCerrarMensaje');
            if (btnCerrar) {
                btnCerrar.addEventListener('click', function() {
                    window.location.href = 'login.php';
                });
            }
        }
        
        function cerrarMensaje() {
            // Redirigir al usuario a login.php
            window.location.href = 'login.php';
        }
        
        // Función para mostrar mensaje de error
        function mostrarMensajeError(mensaje) {
            const registerContainer = document.querySelector('.register-container');
            if (!registerContainer) {
                console.error('Contenedor de registro no encontrado');
                return;
            }
            
            // Crear o actualizar el mensaje
            let mensajeDiv = document.getElementById('mensaje-verificacion');
            if (!mensajeDiv) {
                mensajeDiv = document.createElement('div');
                mensajeDiv.id = 'mensaje-verificacion';
                registerContainer.appendChild(mensajeDiv);
            }
            
            // Estilos para que el mensaje esté dentro del contenedor
            mensajeDiv.style.cssText = 'position: relative; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; text-align: center; margin: 20px 0;';
            
            mensajeDiv.innerHTML = `
                <div style="color: #dc3545; font-size: 3em; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <h2 style="color: #dc3545; margin-bottom: 20px; font-size: 1.5em;">Error</h2>
                <p style="color: #333; line-height: 1.6; margin-bottom: 20px; white-space: pre-line;">${mensaje}</p>
                <button onclick="cerrarMensaje()" style="margin-top: 20px; padding: 10px 30px; background-color: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                    Cerrar
                </button>
            `;
        }
    });
    document.getElementById("correo").addEventListener("input", validarCorreo);

    function validarTelefono() {
        var telefono = document.getElementById("telefono").value;
        var mensajeError = document.getElementById("telefono_error");
        var telefonoRegex = /^(0414|0412|0424|0426|0241|0212|0416)\d{7}$/;

        if (!telefonoRegex.test(telefono)) {
            mensajeError.style.display = "block";
            mensajeError.innerText =
                "Número de teléfono inválido. Debe comenzar con uno de los siguientes códigos: 0414, 0412, 0424, 0426, 0241, 0212, 0416 y tener 11 dígitos.";
            return false;
        } else {
            mensajeError.style.display = "none";
            return true;
        }
    }
    document.getElementById("telefono").addEventListener("input", validarTelefono);

    function showAccessModal(event) {
        if (!<?php echo isset($_SESSION['user_email']) ? 'true' : 'false'; ?>) {
            event.preventDefault();
            alert('Si desea contratar un Servicio, debe \'Iniciar Sesión\' o \'Registrarse\'.');
            window.location.href = 'login.php?redirect=agenda.php';
        }
    }
    function validateNameInput(event) {
        const charCode = event.which || event.keyCode;
        const char = String.fromCharCode(charCode);
        const pattern = /^[A-Za-zÁáÉéÍíÓóÚúÑñ\s\.,'-]$/;
        
        if (!pattern.test(char)) {
            event.preventDefault();
            return false;
        }
        return true;
    }
    function validatePhoneInput(event) {
        const charCode = event.which || event.keyCode;
        const char = String.fromCharCode(charCode);
        const pattern = /^[0-9]$/;
        
        if (!pattern.test(char)) {
            event.preventDefault();
            return false;
        }
        return true;
    }
    
    function registerWithGmail(event) {
        if (event) {
            event.preventDefault();
        }
        
        const client_id = '<?php echo GOOGLE_CLIENT_ID; ?>';
        const redirect_uri = encodeURIComponent('<?php echo GOOGLE_REDIRECT_URI; ?>');
        const scope = encodeURIComponent('https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email');
        const response_type = 'code';
        const state = 'gmail_registration';
        
        if (!client_id || client_id === 'TU_GOOGLE_CLIENT_ID_AQUI' || client_id.trim() === '') {
            alert('Error: Debes configurar tu Client ID de Google.\n\n' +
                  'Para configurarlo:\n' +
                  '1. Ve a config_produccion.php\n' +
                  '2. Descomenta y completa las líneas:\n' +
                  '   define(\'GOOGLE_CLIENT_ID\', \'tu_client_id_aqui\');\n' +
                  '   define(\'GOOGLE_CLIENT_SECRET\', \'tu_client_secret_aqui\');\n\n' +
                  'Para obtener estos valores:\n' +
                  'https://console.cloud.google.com/ → APIs & Services → Credentials');
            return false;
        }
        
        <?php if (defined('GOOGLE_RECAPTCHA_ENABLED') && GOOGLE_RECAPTCHA_ENABLED && defined('GOOGLE_RECAPTCHA_SITE_KEY') && GOOGLE_RECAPTCHA_SITE_KEY !== 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI'): ?>
        // Ejecutar reCAPTCHA v3 antes de redirigir
        grecaptcha.ready(function() {
            grecaptcha.execute('<?php echo GOOGLE_RECAPTCHA_SITE_KEY; ?>', {action: 'register_with_gmail'}).then(function(token) {
                // Guardar el token en sessionStorage para verificación posterior
                sessionStorage.setItem('gmail_recaptcha_token', token);
                
                const authUrl = `https://accounts.google.com/o/oauth2/v2/auth?` +
                    `client_id=${client_id}&` +
                    `response_type=${response_type}&` +
                    `redirect_uri=${redirect_uri}&` +
                    `scope=${scope}&` +
                    `state=${state}&` +
                    `access_type=offline&` +
                    `prompt=consent`;

                const gmailWindow = window.open(
                    authUrl,
                    'GmailRegister',
                    'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
                );

                if (gmailWindow) {
                    window.addEventListener('message', function(event) {
                        if (event.data && event.data.type === 'gmail_registration_success') {
                            if (gmailWindow && !gmailWindow.closed) {
                                gmailWindow.close();
                            }
                            window.location.href = '../inicio.php';
                        } else if (event.data && event.data.type === 'gmail_registration_error') {
                            if (gmailWindow && !gmailWindow.closed) {
                                gmailWindow.close();
                            }
                            alert('Error: ' + event.data.message);
                        }
                    });
                    
                    const checkClosed = setInterval(() => {
                        if (gmailWindow.closed) {
                            clearInterval(checkClosed);
                            setTimeout(() => {
                                window.location.reload();
                            }, 500);
                        }
                    }, 1000);
                }
            }).catch(function(error) {
                console.error('Error en reCAPTCHA:', error);
                alert('Error en la verificación de seguridad. Por favor, inténtalo de nuevo.');
            });
        });
        <?php else: ?>
        // Redirigir a OAuth de Google para registro (sin reCAPTCHA)
        const authUrl = `https://accounts.google.com/o/oauth2/v2/auth?` +
            `client_id=${client_id}&` +
            `response_type=${response_type}&` +
            `redirect_uri=${redirect_uri}&` +
            `scope=${scope}&` +
            `state=${state}&` +
            `access_type=offline&` +
            `prompt=consent`;

        const gmailWindow = window.open(
            authUrl,
            'GmailRegister',
            'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
        );

        if (gmailWindow) {
            window.addEventListener('message', function(event) {
                if (event.data && event.data.type === 'gmail_registration_success') {
                    if (gmailWindow && !gmailWindow.closed) {
                        gmailWindow.close();
                    }
                    window.location.href = '../inicio.php';
                } else if (event.data && event.data.type === 'gmail_registration_error') {
                    if (gmailWindow && !gmailWindow.closed) {
                        gmailWindow.close();
                    }
                    alert('Error: ' + event.data.message);
                }
            });
            
            const checkClosed = setInterval(() => {
                if (gmailWindow.closed) {
                    clearInterval(checkClosed);
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            }, 1000);
        }
        <?php endif; ?>
        
        return false;
    }
    
    function registerWithHotmail(event) {
        if (event) {
            event.preventDefault();
        }
        
        const client_id = '<?php echo MICROSOFT_CLIENT_ID; ?>';
        const redirect_uri_raw = '<?php echo MICROSOFT_REDIRECT_URI; ?>';
        const redirect_uri = encodeURIComponent(redirect_uri_raw);
        const scope = encodeURIComponent('<?php echo implode(' ', MICROSOFT_SCOPES); ?>');
        const response_type = 'code';
        const state = 'hotmail_registration';
        
        if (!redirect_uri_raw || redirect_uri_raw.trim() === '') {
            alert('Error: El redirect_uri de Microsoft no está configurado.\n\n' +
                  'Por favor, verifica la configuración en config_produccion.php');
            return false;
        }
        
        <?php if (defined('GOOGLE_RECAPTCHA_ENABLED') && GOOGLE_RECAPTCHA_ENABLED && defined('GOOGLE_RECAPTCHA_SITE_KEY') && GOOGLE_RECAPTCHA_SITE_KEY !== 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI'): ?>
        // Ejecutar reCAPTCHA v3 antes de redirigir (usando Google reCAPTCHA para Outlook también)
        grecaptcha.ready(function() {
            grecaptcha.execute('<?php echo GOOGLE_RECAPTCHA_SITE_KEY; ?>', {action: 'register_with_outlook'}).then(function(token) {
                // Guardar el token en sessionStorage para verificación posterior
                sessionStorage.setItem('outlook_recaptcha_token', token);
                
                const authUrl = `<?php echo MICROSOFT_AUTH_URL; ?>?` +
                    `client_id=${client_id}&` +
                    `response_type=${response_type}&` +
                    `redirect_uri=${redirect_uri}&` +
                    `scope=${scope}&` +
                    `state=${state}&` +
                    `response_mode=query&` +
                    `prompt=select_account`;

                const hotmailWindow = window.open(
                    authUrl,
                    'HotmailRegister',
                    'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
                );

                if (hotmailWindow) {
                    window.addEventListener('message', function(event) {
                        if (event.data && (event.data.type === 'hotmail_registration_success' || event.data.type === 'hotmail_registration_error')) {
                            if (hotmailWindow && !hotmailWindow.closed) {
                                hotmailWindow.close();
                            }
                            
                            if (event.data.type === 'hotmail_registration_success') {
                                window.location.href = '../inicio.php';
                            } else {
                                alert('Error: ' + event.data.message);
                            }
                        }
                    });
                    
                    const checkClosed = setInterval(() => {
                        if (hotmailWindow.closed) {
                            clearInterval(checkClosed);
                            setTimeout(() => {
                                window.location.reload();
                            }, 500);
                        }
                    }, 1000);
                }
            }).catch(function(error) {
                console.error('Error en reCAPTCHA:', error);
                alert('Error en la verificación de seguridad. Por favor, inténtalo de nuevo.');
            });
        });
        <?php else: ?>
        // Redirigir a OAuth de Microsoft para registro (sin reCAPTCHA)
        const authUrl = `<?php echo MICROSOFT_AUTH_URL; ?>?` +
            `client_id=${client_id}&` +
            `response_type=${response_type}&` +
            `redirect_uri=${redirect_uri}&` +
            `scope=${scope}&` +
            `state=${state}&` +
            `response_mode=query&` +
            `prompt=select_account`;

        const hotmailWindow = window.open(
            authUrl,
            'HotmailRegister',
            'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
        );

        if (hotmailWindow) {
            window.addEventListener('message', function(event) {
                if (event.data && (event.data.type === 'hotmail_registration_success' || event.data.type === 'hotmail_registration_error')) {
                    if (hotmailWindow && !hotmailWindow.closed) {
                        hotmailWindow.close();
                    }
                    
                    if (event.data.type === 'hotmail_registration_success') {
                        window.location.href = '../inicio.php';
                    } else {
                        alert('Error: ' + event.data.message);
                    }
                }
            });
            
            const checkClosed = setInterval(() => {
                if (hotmailWindow.closed) {
                    clearInterval(checkClosed);
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            }, 1000);
        }
        <?php endif; ?>
        
        return false;
    }
    
    function registerWithYahoo(event) {
        if (event) {
            event.preventDefault();
        }
        
        const client_id = '<?php echo YAHOO_CLIENT_ID; ?>';
        const redirect_uri_raw = '<?php echo YAHOO_REDIRECT_URI; ?>';
        const redirect_uri = encodeURIComponent(redirect_uri_raw);
        const scope = 'openid profile email';
        const response_type = 'code';
        const state = 'yahoo_registration';
        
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
        
        if (!redirect_uri_raw || redirect_uri_raw.trim() === '') {
            alert('Error: El redirect_uri de Yahoo no está configurado.\n\n' +
                  'Por favor, verifica la configuración en config_produccion.php');
            return false;
        }
        
        if (redirect_uri_raw.includes('localhost') && !redirect_uri_raw.includes('ngrok') && !redirect_uri_raw.includes('127.0.0.1')) {
            const usarTunel = confirm(
                'ADVERTENCIA: Estás usando localhost para Yahoo OAuth.\n\n' +
                'Yahoo no puede acceder a localhost desde internet, por lo que OAuth no funcionará.\n\n' +
                'Opciones:\n' +
                '1. Usar ngrok o similar para crear un túnel HTTPS\n' +
                '2. Probar solo cuando esté desplegado en producción\n\n' +
                '¿Deseas continuar de todos modos? (Probablemente fallará)'
            );
            if (!usarTunel) {
                return false;
            }
        }
        
        const encoded_client_id = encodeURIComponent(client_id);
        const encoded_scope = encodeURIComponent(scope);
        const encoded_state = encodeURIComponent(state);
        
        const authUrl = `https://api.login.yahoo.com/oauth2/request_auth?` +
            `client_id=${encoded_client_id}&` +
            `redirect_uri=${redirect_uri}&` +
            `response_type=${response_type}&` +
            `scope=${encoded_scope}&` +
            `state=${encoded_state}`;
        
        console.log('Yahoo OAuth URL:', authUrl);
        console.log('Redirect URI (raw):', redirect_uri_raw);
        console.log('Redirect URI (encoded):', redirect_uri);
        console.log('Client ID:', client_id);
        
        if (redirect_uri_raw.includes('http://localhost') && redirect_uri_raw.includes('oauth_callback_yahoo')) {
            console.warn('ADVERTENCIA: La redirect_uri usa HTTP pero puede necesitar HTTPS según tu configuración en Yahoo Developer Network');
        }

        const yahooWindow = window.open(
            authUrl,
            'YahooRegister',
            'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
        );

        if (yahooWindow) {
            window.addEventListener('message', function(event) {
                if (event.data && event.data.type === 'yahoo_registration_success') {
                    if (yahooWindow && !yahooWindow.closed) {
                        yahooWindow.close();
                    }
                    window.location.href = '../inicio.php';
                } else if (event.data && event.data.type === 'yahoo_registration_error') {
                    if (yahooWindow && !yahooWindow.closed) {
                        yahooWindow.close();
                    }
                    alert('Error: ' + event.data.message);
                }
            });
            
            const checkClosed = setInterval(() => {
                if (yahooWindow.closed) {
                    clearInterval(checkClosed);
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            }, 1000);
        }
        
        return false;
    }
    
    function registerWithLinkedIn(event) {
        if (event) {
            event.preventDefault();
        }
        
        const client_id = '<?php echo LINKEDIN_CLIENT_ID; ?>';
        const redirect_uri_raw = '<?php echo LINKEDIN_REDIRECT_URI; ?>';
        const redirect_uri = encodeURIComponent(redirect_uri_raw);
        const scope = encodeURIComponent('<?php echo implode(' ', LINKEDIN_SCOPES); ?>');
        const response_type = 'code';
        const state = 'linkedin_registration';
        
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
        
        if (!redirect_uri_raw || redirect_uri_raw.trim() === '') {
            alert('Error: El redirect_uri de LinkedIn no está configurado.\n\n' +
                  'Por favor, verifica la configuración en config_produccion.php');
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
            'LinkedInRegister',
            'width=500,height=600,scrollbars=yes,resizable=yes,location=yes'
        );
        
        if (linkedinWindow) {
            window.addEventListener('message', function(event) {
                if (event.data && event.data.type === 'linkedin_registration_success') {
                    if (linkedinWindow && !linkedinWindow.closed) {
                        linkedinWindow.close();
                    }
                    window.location.href = '../inicio.php';
                } else if (event.data && event.data.type === 'linkedin_registration_error') {
                    if (linkedinWindow && !linkedinWindow.closed) {
                        linkedinWindow.close();
                    }
                    alert('Error: ' + event.data.message);
                }
            });
            
            const checkClosed = setInterval(() => {
                if (linkedinWindow.closed) {
                    clearInterval(checkClosed);
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }
            }, 1000);
        }
        
        return false;
    }
    
    function fillFormWithGmailData(userData) {
        document.getElementById('nombres').value = userData.nombres || '';
        document.getElementById('apellidos').value = userData.apellidos || '';
        document.getElementById('correo').value = userData.correo || '';
        document.getElementById('telefono').value = userData.telefono || '';
        document.getElementById('direccion_completa').value = userData.direccion_completa || '';

        const autoPassword = generateSecurePassword();
        document.getElementById('clave').value = autoPassword;
        document.getElementById('confirm_password').value = autoPassword;

        document.getElementById('nombres').style.backgroundColor = '#e8f5e8';
        document.getElementById('apellidos').style.backgroundColor = '#e8f5e8';
        document.getElementById('correo').style.backgroundColor = '#e8f5e8';
        document.getElementById('telefono').style.backgroundColor = '#e8f5e8';
        document.getElementById('direccion_completa').style.backgroundColor = '#e8f5e8';
        
        alert('Datos de Gmail cargados automáticamente. Puedes modificar cualquier campo si es necesario.');
    }
    
    function fillFormWithHotmailData(userData) {
        document.getElementById('nombres').value = userData.nombres || '';
        document.getElementById('apellidos').value = userData.apellidos || '';
        document.getElementById('correo').value = userData.correo || '';
        document.getElementById('telefono').value = userData.telefono || '';
        document.getElementById('direccion_completa').value = userData.direccion_completa || '';
        
        const autoPassword = generateSecurePassword();
        document.getElementById('clave').value = autoPassword;
        document.getElementById('confirm_password').value = autoPassword;

        document.getElementById('nombres').style.backgroundColor = '#e8f5e8';
        document.getElementById('apellidos').style.backgroundColor = '#e8f5e8';
        document.getElementById('correo').style.backgroundColor = '#e8f5e8';
        document.getElementById('telefono').style.backgroundColor = '#e8f5e8';
        document.getElementById('direccion_completa').style.backgroundColor = '#e8f5e8';
        
        alert('Datos de Hotmail cargados automáticamente. Puedes modificar cualquier campo si es necesario.');
    }
    
    function generateSecurePassword() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
        let password = '';
        for (let i = 0; i < 12; i++) {
            password += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return password;
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const bar = document.getElementById('animated-bar');
        const registerContainer = document.querySelector('.register-container');
        const allInputs = document.querySelectorAll('.register-container input, .register-container select');
        const sourceSelect = document.getElementById('source');
        
        if (!bar || !registerContainer) return;
        
        let inputs = Array.from(allInputs);
        if (sourceSelect) {
            const sourceIndex = inputs.indexOf(sourceSelect);
            if (sourceIndex !== -1) {
                inputs = inputs.slice(0, sourceIndex + 1);
            }
        }
        
        const defaultTitlePosition = '40px';
        const h2Title = document.querySelector('.register-container h2');
        
        // Función para calcular el ancho del texto del título
        function calculateTitleTextWidth() {
            if (!h2Title) return 0;
            
            // Crear un elemento temporal para medir el texto
            const tempSpan = document.createElement('span');
            tempSpan.style.visibility = 'hidden';
            tempSpan.style.position = 'absolute';
            tempSpan.style.whiteSpace = 'nowrap';
            tempSpan.style.fontSize = window.getComputedStyle(h2Title).fontSize;
            tempSpan.style.fontFamily = window.getComputedStyle(h2Title).fontFamily;
            tempSpan.style.fontWeight = window.getComputedStyle(h2Title).fontWeight;
            tempSpan.textContent = h2Title.textContent;
            
            document.body.appendChild(tempSpan);
            const width = tempSpan.offsetWidth;
            document.body.removeChild(tempSpan);
            
            // Agregar padding adicional para que cubra completamente el texto incluyendo los signos de exclamación
            return width + 30; // Aumentar el ancho en 30px para cubrir mejor el texto
        }
        
        // Función para ajustar la barra al tamaño del título
        function setBarToTitleSize() {
            const titleWidth = calculateTitleTextWidth();
            if (titleWidth > 0) {
                bar.style.width = titleWidth + 'px';
                bar.style.left = '50%';
                bar.style.transform = 'translateX(-50%)';
            }
        }
        
        if (h2Title) {
            h2Title.style.color = 'white';
            // Calcular y aplicar el ancho inicial
            setTimeout(() => {
                setBarToTitleSize();
            }, 100);
            
            // Recalcular si la ventana cambia de tamaño
            window.addEventListener('resize', () => {
                if (bar.style.top === defaultTitlePosition || bar.style.top === '40px') {
                    setBarToTitleSize();
                }
            });
        }
        
        const allLabels = document.querySelectorAll('.register-container label');
        allLabels.forEach(label => {
            
            if (!label.dataset.originalColor) {
                label.dataset.originalColor = window.getComputedStyle(label).color;
            }
        });
        
        /**
         * Calcula la posición de la barra sobre un input específico, incluyendo su label.
         * @param {HTMLElement} inputElement - El elemento input sobre el cual posicionar la barra.
         */
        function calculateBarPosition(inputElement) {
            const containerRect = registerContainer.getBoundingClientRect();
            const inputRect = inputElement.getBoundingClientRect();
            
            const inputId = inputElement.id;
            let label = document.querySelector(`label[for="${inputId}"]`);
            
            if (inputId === 'tipo_documento' && !label) {
                label = document.querySelector(`label[for="documento_identidad"]`);
            }
            
            if (inputId === 'prefijo_movil' && !label) {
                label = document.querySelector(`label[for="telefono"]`);
            }
            
            let relativeTop;
            let barHeight;
            
            if (label) {
                const labelRect = label.getBoundingClientRect();
                const labelTop = labelRect.top - containerRect.top;
                
                if (inputId === 'tipo_documento') {
                    const documentoInput = document.getElementById('documento_identidad');
                    if (documentoInput) {
                        const documentoRect = documentoInput.getBoundingClientRect();
                        const documentoBottom = documentoRect.bottom - containerRect.top;
                        relativeTop = labelTop - 5;
                        barHeight = (documentoBottom - labelTop) + 10;
                    } else {
                        const inputBottom = inputRect.bottom - containerRect.top;
                        relativeTop = labelTop - 5;
                        barHeight = (inputBottom - labelTop) + 10;
                    }
                } else if (inputId === 'prefijo_movil') {
                    
                    const telefonoInput = document.getElementById('telefono');
                    if (telefonoInput) {
                        const telefonoRect = telefonoInput.getBoundingClientRect();
                        const telefonoBottom = telefonoRect.bottom - containerRect.top;
                        relativeTop = labelTop - 5;
                        barHeight = (telefonoBottom - labelTop) + 10;
                    } else {
                        const inputBottom = inputRect.bottom - containerRect.top;
                        relativeTop = labelTop - 5;
                        barHeight = (inputBottom - labelTop) + 10;
                    }
                } else if (inputId === 'fotoPerfil') {
                    // Caso especial para fotoPerfil: calcula la posición de manera más estable
                    const inputBottom = inputRect.bottom - containerRect.top;
                    relativeTop = labelTop - 5;
                    barHeight = (inputBottom - labelTop) + 10;
                } else {
                    const inputBottom = inputRect.bottom - containerRect.top;
                    relativeTop = labelTop - 5;
                    barHeight = (inputBottom - labelTop) + 10;
                }
            } else {
                relativeTop = inputRect.top - containerRect.top - 8;
                barHeight = 64;
            }
            
            calculateBarPosition.barHeight = barHeight;
            
            return relativeTop + 'px';
        }
        
        /**
         * Maneja el evento focus/click para mover la barra al campo activo.
         * @param {HTMLElement} inputElement - El elemento input que recibió el focus/click.
         */
        function handleFocus(inputElement) {
            const position = calculateBarPosition(inputElement);
            const barHeight = calculateBarPosition.barHeight || 64;
            
            bar.style.top = position;
            
            bar.style.width = '120%';
            bar.style.left = '-10%';
            bar.style.transform = 'none';
            bar.style.height = barHeight + 'px';
            
            bar.style.opacity = '1';
            
            if (h2Title) {
                h2Title.style.color = '#D4AF37';
            }
            
            allLabels.forEach(label => {
                const originalColor = label.dataset.originalColor || 'black';
                label.style.color = originalColor;
            });
            
            const inputId = inputElement.id;
            let label = document.querySelector(`label[for="${inputId}"]`);
            
            if (inputId === 'tipo_documento' && !label) {
                label = document.querySelector(`label[for="documento_identidad"]`);
            }
            
            if (inputId === 'prefijo_movil' && !label) {
                label = document.querySelector(`label[for="telefono"]`);
            }
            
            if (label) {
                label.style.color = 'white';
                label.style.position = 'relative';
                label.style.zIndex = '10';
            }
        }
        
        let currentHoveredInput = null;
        let mouseLeaveTimeout = null;
        
        /**
         * Encuentra el input o label que está bajo el cursor en un punto dado.
         * @param {number} x - Coordenada X del mouse
         * @param {number} y - Coordenada Y del mouse
         * @returns {HTMLElement|null} - El input o null si no hay ninguno
         */
        function findInputUnderCursor(x, y) {
            for (const input of inputs) {
                const rect = input.getBoundingClientRect();
                if (x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom) {
                    return input;
                }
                
                const inputId = input.id;
                let label = document.querySelector(`label[for="${inputId}"]`);
                
                if (inputId === 'tipo_documento' && !label) {
                    label = document.querySelector(`label[for="documento_identidad"]`);
                }
                
                if (inputId === 'prefijo_movil' && !label) {
                    label = document.querySelector(`label[for="telefono"]`);
                }
                
                if (label) {
                    const labelRect = label.getBoundingClientRect();
                    if (x >= labelRect.left && x <= labelRect.right && y >= labelRect.top && y <= labelRect.bottom) {
                        return input;
                    }
                }
            }
            return null;
        }
        
        /**
         * Maneja el movimiento del mouse sobre el formulario.
         */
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
                    bar.style.top = defaultTitlePosition;
                    bar.style.height = '48px';
                    bar.style.opacity = '0.7';
                    setBarToTitleSize();
                    
                    if (h2Title) {
                        h2Title.style.color = 'white';
                    }
                    
                    allLabels.forEach(label => {
                        const originalColor = label.dataset.originalColor || 'black';
                        label.style.color = originalColor;
                        label.style.zIndex = '';
                    });
                }, 150);
            }
        }
        
        const form = document.querySelector('.register-container form');
        if (form) {
            form.addEventListener('mousemove', handleMouseMove);
            form.addEventListener('mouseleave', () => {
                
                if (mouseLeaveTimeout) {
                    clearTimeout(mouseLeaveTimeout);
                    mouseLeaveTimeout = null;
                }
                currentHoveredInput = null;
                bar.style.top = defaultTitlePosition;
                bar.style.height = '48px';
                bar.style.opacity = '0.7';
                setBarToTitleSize();
                
                if (h2Title) {
                    h2Title.style.color = 'white';
                }
                
                allLabels.forEach(label => {
                    const originalColor = label.dataset.originalColor || 'black';
                    label.style.color = originalColor;
                    label.style.zIndex = '';
                });
            });
        }
        
        inputs.forEach(input => {
            input.addEventListener('mouseenter', () => {
                if (mouseLeaveTimeout) {
                    clearTimeout(mouseLeaveTimeout);
                    mouseLeaveTimeout = null;
                }
                currentHoveredInput = input;
                handleFocus(input);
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