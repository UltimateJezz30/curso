<?php
session_start();
require_once "../modelo/conexion.php";

if (!isset($_SESSION['user_email'])) {
    echo "<script>
        alert('Si desea contratar un Servicio, debe 'Iniciar Sesión' ó 'Registrarse'.');
        window.location.href = 'login.php?redirect=solicitud.php';
    </script>";
    exit();
}

$user_email = $_SESSION['user_email'];
$query = "SELECT documento_identidad FROM usuario WHERE correo = ?";
$stmt = $bd->prepare($query);
$stmt->execute([$user_email]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
$documento_identidad = $usuario['documento_identidad'] ?? '';
$direccion_completa = $usuario['direccion_completa'] ?? '';

function getLastNumber($serviceCode) {
    global $bd;

    $query = "SELECT MAX(CAST(SUBSTRING(id_solicitud, -3) AS UNSIGNED)) as last_num 
              FROM solicitud 
              WHERE id_solicitud LIKE ?";
    $stmt = $bd->prepare($query);
    $stmt->execute([$serviceCode . "%"]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && !is_null($result['last_num'])) {
        return $result['last_num'] + 1;
    }
    
    return 1;
}

$serviceCodes = [
    "A" => getLastNumber("A"),
    "I" => getLastNumber("I"),
    "PRO" => getLastNumber("PRO"),
    "P" => getLastNumber("P"),
    "DCM" => getLastNumber("DCM"),
    "AC" => getLastNumber("AC"),
    "AM" => getLastNumber("AM")
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud de Servicio</title>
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
        body {
            display: flex;
            flex-direction: column;
            align-items: center; 
            justify-content: center; 
            height: 100%; 
            overflow: hidden;
            background-color: rgb(219, 208, 42);
            font-family: 'Caviar Dreams', sans-serif;
        }
        .container {
            width: 100%; 
            max-width: 500px; 
            padding: 15px 15px 0px 15px; 
            box-sizing: border-box;
            height: auto; 
            overflow: hidden !important; 
            background-color: rgb(219, 208, 42);
            margin: 20px auto;
            position: relative;
            z-index: 1;
        }
        textarea {
            resize: vertical;
            height: 180px; 
            width: 96%;
            margin-top: 5px;
            margin-bottom: 10px;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-family: 'Caviar Dreams', sans-serif;
            font-size: 14px;
            background-color: #fff;
        }
        h2 {
            margin: 0; 
            padding: 0; 
            text-align: center; 
        }
        input {
            margin-top: 5px;
            margin-left: 65.5px;
            margin-right: 52.5px;
        }
        .boton-elegante {
            padding: 15px 30px;
            border: 2px solid #2c2c2c;
            background-color: #1a1a1a;
            color: #ffffff;
            font-size: 1.2rem;
            cursor: pointer;
            border-radius: 30px;
            transition: all 0.4s ease;
            outline: none;
            position: relative;
            overflow: hidden;
            font-weight: bold;
        }
        .boton-elegante::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(
                circle,
                rgba(255, 255, 255, 0.25) 0%,
                rgba(255, 255, 255, 0) 70%
            );
            transform: scale(0);
            transition: transform 0.5s ease;
        }
        .boton-elegante:hover::after {
            transform: scale(4);
        }
        .boton-elegante:hover {
            border-color: #666666;
            background: #292929;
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
    /* Reducir el tamaño del botón flotante también */
    button[class*="chatbase"],
    div[class*="chatbase-button"],
    #chatbase-button {
        width: 56px !important;
        height: 56px !important;
    }
    /* Ocultar el botón del chatbot dentro del contenedor */
    .container button[class*="chatbase"],
    .container div[class*="chatbase-button"],
    .container #chatbase-button,
    .container iframe[src*="chatbase"],
    .container div[id*="chatbase"],
    .container div[class*="chatbase"],
    .container #chatbase-widget,
    .container .chatbase-widget {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
        position: absolute !important;
        left: -9999px !important;
        width: 0 !important;
        height: 0 !important;
    }
    /* Ocultar TODOS los botones de chatbase inmediatamente - antes de que se rendericen */
    button[class*="chatbase"],
    div[class*="chatbase-button"],
    #chatbase-button,
    [id*="chatbase-button"],
    [class*="chatbase-button"],
    button[id*="chatbase"],
    div[id*="chatbase-button"] {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        pointer-events: none !important;
        position: fixed !important;
        left: -9999px !important;
        width: 0 !important;
        height: 0 !important;
        max-width: 0 !important;
        max-height: 0 !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
    }
    /* Zona de exclusión para el chatbot - ocultar si está en el área del contenedor */
    body {
        position: relative;
    }
    /* Forzar que cualquier elemento de chatbase que esté cerca del contenedor se oculte */
    .container::after {
        content: '';
        position: absolute;
        bottom: 0;
        right: 0;
        width: 100px;
        height: 100px;
        z-index: 9999;
        pointer-events: none;
    }
    /* Ocultar específicamente botones flotantes de chatbase en el área del contenedor */
    .container {
        z-index: 10 !important;
    }
    </style>
    <!-- Script para interceptar el chatbot ANTES de que se renderice -->
    <script>
        // Interceptar la creación del widget de Chatbase ANTES de que se cargue
        (function() {
            // Sobrescribir cualquier función de chatbase que pueda crear el botón
            if (window.chatbase) {
                const originalChatbase = window.chatbase;
                window.chatbase = function() {
                    // Interceptar y no ejecutar
                    return;
                };
            }
            
            // Interceptar la creación de elementos antes de que se agreguen al DOM
            const originalAppendChild = Element.prototype.appendChild;
            Element.prototype.appendChild = function(child) {
                if (child && (
                    (child.className && typeof child.className === 'string' && child.className.includes('chatbase')) ||
                    (child.id && typeof child.id === 'string' && child.id.includes('chatbase')) ||
                    (child.tagName === 'IFRAME' && child.src && child.src.includes('chatbase'))
                )) {
                    // Ocultar inmediatamente antes de agregar al DOM
                    if (child.style) {
                        child.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; position: fixed !important; left: -9999px !important; width: 0 !important; height: 0 !important;';
                    }
                }
                return originalAppendChild.call(this, child);
            };
            
            const originalInsertBefore = Element.prototype.insertBefore;
            Element.prototype.insertBefore = function(newNode, referenceNode) {
                if (newNode && (
                    (newNode.className && typeof newNode.className === 'string' && newNode.className.includes('chatbase')) ||
                    (newNode.id && typeof newNode.id === 'string' && newNode.id.includes('chatbase')) ||
                    (newNode.tagName === 'IFRAME' && newNode.src && newNode.src.includes('chatbase'))
                )) {
                    // Ocultar inmediatamente antes de insertar
                    if (newNode.style) {
                        newNode.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; position: fixed !important; left: -9999px !important; width: 0 !important; height: 0 !important;';
                    }
                }
                return originalInsertBefore.call(this, newNode, referenceNode);
            };
        })();
    </script>
</head>
<body>

<div class="container">
    <h2 id="modal-title">
        Solicitud de Servicio 
        <span id="request-code" style="font-weight: normal; margin-left: 10px;"></span>
    </h2>
    <textarea id="service-description" placeholder="Escribe aquí los detalles del servicio..." required></textarea>
    <div style="display: flex; justify-content: space-between; margin-top: -5px;">
        <input type="text" id="documento_identidad" placeholder="Documento de Identidad" value="<?php echo htmlspecialchars($documento_identidad); ?>" readonly style="width: 15%;">
        <input type="text" id="fecha_hora" placeholder="Fecha" readonly style="width: 30%;">
    </div>

    <?php
    $stmt = $bd->prepare("SELECT direccion_completa FROM usuario WHERE correo = ?");
    $stmt->execute([$_SESSION['user_email']]);
    $direccion_usuario = $stmt->fetchColumn();
    ?>
    <div style="display: flex; align-items: center; margin: 5px 0; gap: 10px;">
        <input type="text" id="direccion_registrada" value="<?php echo htmlspecialchars($direccion_usuario); ?>" readonly style="width: 70%; margin-top: 5px; margin-bottom: 5px;" placeholder="Dirección registrada">
        <input type="checkbox" id="usar_direccion_registrada" style="margin-left: 5px;">
    </div>

    <input type="text" id="direccion_obra" placeholder="Dirección de la obra" 
       value="" required style="width: 70%; margin-top: 5px; margin-bottom: 25px;">
       
    <button onclick="submitService()" class="boton-elegante" style="display: block; margin: 15px auto 0 auto;">Enviar</button>
</div>

<script>
    const serviceCounters = <?php echo json_encode($serviceCodes); ?>;

    function actualizarFechaHora() {
        const now = new Date();
        const dia = String(now.getDate()).padStart(2, '0');
        const mes = String(now.getMonth() + 1).padStart(2, '0');
        const año = now.getFullYear();
        const hora = String(now.getHours()).padStart(2, '0');
        const minutos = String(now.getMinutes()).padStart(2, '0');
        const fechaFormateada = `${dia}/${mes}/${año} ${hora}:${minutos}`;
        document.getElementById('fecha_hora').value = fechaFormateada;
    }

    actualizarFechaHora();
    setInterval(actualizarFechaHora, 60000);

    document.getElementById('usar_direccion_registrada').addEventListener('change', function() {
        const direccionRegistrada = document.getElementById('direccion_registrada');
        const direccionObra = document.getElementById('direccion_obra');
        
        if (this.checked) {
            direccionObra.value = direccionRegistrada.value;
            direccionObra.readOnly = true;
        } else {
            direccionObra.value = '';
            direccionObra.readOnly = false;
        }
    });

    function openModal(serviceName) {
        const serviceCodes = {
            "Arquitectura": "A",
            "Interiores": "I",
            "Proyectos": "PRO",
            "Paisajismo": "P",
            "Diseño y Confección de Mobiliario": "DCM",
            "Arquitectura Comercial": "AC",
            "Arquitectura Modular": "AM"
        };

        const serviceCode = serviceCodes[serviceName] || "UNKNOWN";
        const currentNumber = serviceCounters[serviceCode];
        const formattedNumber = String(currentNumber).padStart(3, '0');
        const requestCode = `${serviceCode}${formattedNumber}`;

        document.getElementById('request-code').innerText = requestCode;
    }

    const urlParams = new URLSearchParams(window.location.search);
    const serviceName = urlParams.get('service');

    if (serviceName) {
        openModal(serviceName);
    }

    function submitService() {
        const documentoIdentidad = document.getElementById('documento_identidad').value;
        const fechaHora = document.getElementById('fecha_hora').value;
        const serviceDescription = document.getElementById('service-description').value;
        const requestCode = document.getElementById('request-code').innerText;
        const direccionObra = document.getElementById('direccion_obra').value;

        if (!documentoIdentidad || !fechaHora || !serviceDescription || !requestCode || !direccionObra) {
            alert('Por favor, complete todos los campos');
            return;
        }

        const xhr = new XMLHttpRequest();
        xhr.open("POST", "../grabacion/grabaSolicitud.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        alert(response.message);
                        document.getElementById('documento_identidad').value = '';
                        document.getElementById('service-description').value = '';
                        document.getElementById('direccion_obra').value = '';
                        setTimeout(() => {
                            window.parent.closeModal();
                        }, 1000);
                    } else {
                        alert(response.message);
                    }
                } catch (e) {
                    alert('Error en la respuesta del servidor');
                }
            }
        };
        xhr.send(`documento_identidad=${encodeURIComponent(documentoIdentidad)}&fecha=${encodeURIComponent(fechaHora)}&descripcion=${encodeURIComponent(serviceDescription)}&id_solicitud=${encodeURIComponent(requestCode)}&direccion_obra=${encodeURIComponent(direccionObra)}`);
    }

    // Función para ocultar TODOS los botones de chatbase inmediatamente
    function hideAllChatbaseButtons() {
        const allChatbaseSelectors = [
            'button[class*="chatbase"]',
            'div[class*="chatbase-button"]',
            '#chatbase-button',
            '[id*="chatbase-button"]',
            '[class*="chatbase-button"]',
            'button[id*="chatbase"]',
            'div[id*="chatbase-button"]',
            'iframe[src*="chatbase"]',
            'div[id*="chatbase"]',
            'div[class*="chatbase"]',
            '[id*="chatbase"]',
            '[class*="chatbase"]'
        ];
        
        allChatbaseSelectors.forEach(selector => {
            try {
                const elements = document.querySelectorAll(selector);
                elements.forEach(el => {
                    // Ocultar inmediatamente sin verificar posición
                    el.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; position: fixed !important; left: -9999px !important; width: 0 !important; height: 0 !important; max-width: 0 !important; max-height: 0 !important; overflow: hidden !important;';
                });
            } catch(e) {
                // Ignorar errores de selectores
            }
        });
    }

    // Ocultar el botón del chatbot dentro del contenedor o superpuesto a él
    function hideChatbotInContainer() {
        const container = document.querySelector('.container');
        if (!container) {
            // Si no hay contenedor, ocultar todos los botones
            hideAllChatbaseButtons();
            return;
        }
        
        const containerRect = container.getBoundingClientRect();
        
        // Buscar todos los elementos de chatbase en toda la página
        const allChatbaseSelectors = [
            'button[class*="chatbase"]',
            'div[class*="chatbase-button"]',
            '#chatbase-button',
            '[id*="chatbase-button"]',
            '[class*="chatbase-button"]',
            'button[id*="chatbase"]',
            'div[id*="chatbase-button"]',
            'iframe[src*="chatbase"]',
            'div[id*="chatbase"]',
            'div[class*="chatbase"]',
            '[id*="chatbase"]',
            '[class*="chatbase"]'
        ];
        
        allChatbaseSelectors.forEach(selector => {
            try {
                const elements = document.querySelectorAll(selector);
                elements.forEach(el => {
                    // Verificar si el elemento está dentro del contenedor en el DOM
                    if (container.contains(el)) {
                        el.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; position: absolute !important; left: -9999px !important; width: 0 !important; height: 0 !important;';
                        return;
                    }
                    
                    // Verificar si el elemento está visualmente superpuesto al contenedor
                    const elRect = el.getBoundingClientRect();
                    const isOverlapping = !(
                        elRect.right < containerRect.left ||
                        elRect.left > containerRect.right ||
                        elRect.bottom < containerRect.top ||
                        elRect.top > containerRect.bottom
                    );
                    
                    // Si está superpuesto, ocultarlo inmediatamente
                    if (isOverlapping) {
                        el.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; position: fixed !important; left: -9999px !important; width: 0 !important; height: 0 !important;';
                    }
                });
            } catch(e) {
                // Ignorar errores de selectores
            }
        });
    }

    // Ejecutar INMEDIATAMENTE antes de que se renderice cualquier cosa
    hideAllChatbaseButtons();
    hideChatbotInContainer();
    
    // Ejecutar múltiples veces con delays muy cortos para interceptar antes del render
    setTimeout(hideAllChatbaseButtons, 0);
    setTimeout(hideAllChatbaseButtons, 10);
    setTimeout(hideAllChatbaseButtons, 50);
    setTimeout(hideChatbotInContainer, 0);
    setTimeout(hideChatbotInContainer, 10);
    setTimeout(hideChatbotInContainer, 50);
    setTimeout(hideChatbotInContainer, 100);
    setTimeout(hideChatbotInContainer, 200);
    setTimeout(hideChatbotInContainer, 300);
    setTimeout(hideChatbotInContainer, 500);
    setTimeout(hideChatbotInContainer, 1000);

    // Verificación continua cada 100ms para interceptar antes del render
    const continuousCheck = setInterval(() => {
        hideAllChatbaseButtons();
        hideChatbotInContainer();
    }, 100);
    
    // Detener la verificación continua después de 30 segundos
    setTimeout(() => {
        clearInterval(continuousCheck);
    }, 30000);

    // Observar cambios en el DOM para ocultar el chatbot INMEDIATAMENTE cuando aparece
    const observer = new MutationObserver(function(mutations) {
        let shouldCheck = false;
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === 1) { // Element node
                        const className = node.className || '';
                        const id = node.id || '';
                        if (className.includes('chatbase') || id.includes('chatbase')) {
                            // Ocultar inmediatamente sin esperar
                            if (node.style) {
                                node.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important; position: fixed !important; left: -9999px !important; width: 0 !important; height: 0 !important;';
                            }
                            shouldCheck = true;
                        }
                    }
                });
            }
        });
        if (shouldCheck) {
            hideAllChatbaseButtons();
            hideChatbotInContainer();
        }
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class', 'id', 'style']
    });
    
    // También observar cuando cambia el tamaño de la ventana
    window.addEventListener('resize', hideChatbotInContainer);
    window.addEventListener('scroll', hideChatbotInContainer);
</script>

<?php 
require_once '../includes/chatbase_config.php';
require_once '../includes/chatbase_widget.php';
?>

</body>
</html> 