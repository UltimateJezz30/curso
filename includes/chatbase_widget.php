<?php
/**
 * Widget de Chatbase AI Agent
 * 
 * Este archivo incluye el código del widget de Chatbase
 * Se incluye en todas las páginas donde se necesita el asistente virtual
 */

// Verificar si Chatbase está habilitado
if (!defined('CHATBASE_ENABLED') || !CHATBASE_ENABLED) {
    return;
}

// Verificar si el ID del agente está configurado
if (!defined('CHATBASE_AGENT_ID') || empty(CHATBASE_AGENT_ID)) {
    return;
}
?>

<!-- Script oficial de Chatbase -->
<script>
    (function(){
        if(!window.chatbase){
            window.chatbase=(...arguments)=>{
                if(!window.chatbase.q){
                    window.chatbase.q=[]
                }
                window.chatbase.q.push(arguments)
            };
            window.chatbase=new Proxy(window.chatbase,{
                get(target,prop){
                    if(prop==="q"){
                        return target.q
                    }
                    return (...args)=>target(prop,...args)
                }
            })
        }
        const onLoad=function(){
            const script=document.createElement("script");
            script.src="https://www.chatbase.co/embed.min.js";
            script.id="<?php echo CHATBASE_AGENT_ID; ?>";
            script.domain="www.chatbase.co";
            document.body.appendChild(script);
            
            // Prevenir que el mensaje inicial aparezca automáticamente
            // Usar MutationObserver para detectar y ocultar el mensaje cuando aparezca
            const hideWelcomeMessage = function() {
                // Buscar cualquier elemento que contenga el texto del mensaje de bienvenida
                const walker = document.createTreeWalker(
                    document.body,
                    NodeFilter.SHOW_TEXT,
                    null,
                    false
                );
                
                let node;
                while (node = walker.nextNode()) {
                    const text = node.textContent.trim();
                    // Buscar el texto del mensaje de bienvenida
                    if (text.includes('Hola! Mucho gusto') || 
                        text.includes('mi nombre es May') || 
                        text.includes('Asistente Digital') ||
                        text.includes('Cómo puedo ayudarte')) {
                        // Encontrar el contenedor padre del mensaje
                        let parent = node.parentElement;
                        let found = false;
                        // Subir en el árbol DOM hasta encontrar un contenedor visible
                        while (parent && parent !== document.body) {
                            if (parent.offsetHeight > 0 && parent.offsetWidth > 0) {
                                // Ocultar el contenedor del mensaje
                                parent.style.display = 'none';
                                parent.style.visibility = 'hidden';
                                parent.style.opacity = '0';
                                parent.style.height = '0';
                                parent.style.overflow = 'hidden';
                                parent.style.pointerEvents = 'none';
                                found = true;
                                break;
                            }
                            parent = parent.parentElement;
                        }
                        if (found) break;
                    }
                }
                
                // También buscar elementos por clases comunes de mensajes
                const messageSelectors = [
                    '[class*="message"]',
                    '[class*="welcome"]',
                    '[class*="bubble"]',
                    '[class*="chat"]',
                    '[id*="message"]',
                    '[id*="welcome"]'
                ];
                
                messageSelectors.forEach(selector => {
                    try {
                        const elements = document.querySelectorAll(selector);
                        elements.forEach(el => {
                            const text = el.textContent || el.innerText || '';
                            if (text.includes('Hola! Mucho gusto') || 
                                text.includes('mi nombre es May') || 
                                text.includes('Asistente Digital')) {
                                el.style.display = 'none';
                                el.style.visibility = 'hidden';
                                el.style.opacity = '0';
                                el.style.height = '0';
                                el.style.overflow = 'hidden';
                                el.style.pointerEvents = 'none';
                            }
                        });
                    } catch(e) {}
                });
            };
            
            // Ejecutar inmediatamente y luego con delays
            setTimeout(hideWelcomeMessage, 100);
            setTimeout(hideWelcomeMessage, 500);
            setTimeout(hideWelcomeMessage, 1000);
            setTimeout(hideWelcomeMessage, 2000);
            setTimeout(hideWelcomeMessage, 3000);
            
            // Observar cambios en el DOM para detectar cuando aparece el mensaje
            const observer = new MutationObserver(function(mutations) {
                let shouldCheck = false;
                mutations.forEach(function(mutation) {
                    if (mutation.addedNodes.length) {
                        mutation.addedNodes.forEach(function(node) {
                            if (node.nodeType === 1) { // Element node
                                const text = node.textContent || '';
                                if (text.includes('Hola!') || text.includes('May') || text.includes('Asistente Digital')) {
                                    shouldCheck = true;
                                }
                            }
                        });
                    }
                });
                if (shouldCheck) {
                    hideWelcomeMessage();
                }
            });
            
            // Observar el body para detectar cuando se agrega el widget
            observer.observe(document.body, {
                childList: true,
                subtree: true,
                characterData: true
            });
            
            // Limpiar el observer después de 15 segundos
            setTimeout(function() {
                observer.disconnect();
            }, 15000);
        };
        if(document.readyState==="complete"){
            onLoad()
        }else{
            window.addEventListener("load",onLoad)
        }
    })();
</script>

<!-- CSS adicional para ocultar el mensaje inicial -->
<style>
    /* Ocultar mensaje inicial de bienvenida de Chatbase */
    /* Selectores generales para mensajes de chatbase */
    iframe[src*="chatbase"] ~ div[class*="message"],
    iframe[src*="chatbase"] ~ div[class*="welcome"],
    div[class*="chatbase"][class*="message"],
    div[class*="chatbase"][class*="welcome"],
    div[class*="chatbase"][class*="bubble"]:not([class*="user"]),
    div[id*="chatbase"][id*="message"],
    div[id*="chatbase"][id*="welcome"],
    /* Ocultar burbujas de mensaje que aparecen flotantes */
    [class*="message-bubble"],
    [class*="welcome-message"],
    [class*="chat-bubble"],
    [class*="initial-message"],
    /* Ocultar popups y tooltips de chatbase */
    [class*="chatbase"][class*="popup"],
    [class*="chatbase"][class*="tooltip"],
    [class*="chatbase"][class*="notification"] {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        height: 0 !important;
        width: 0 !important;
        overflow: hidden !important;
        pointer-events: none !important;
        position: absolute !important;
        left: -9999px !important;
        max-height: 0 !important;
        max-width: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
    }
</style>
