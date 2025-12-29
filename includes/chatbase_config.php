<?php
/**
 * Configuración del Chatbase AI Agent
 * 
 * INSTRUCCIONES:
 * 1. Después de crear tu agente en Chatbase, obtén el código de embed
 * 2. Reemplaza 'TU_CHATBASE_ID_AQUI' con el ID de tu agente
 * 3. El widget se mostrará automáticamente en todas las páginas configuradas
 */

// ID del agente de Chatbase
define('CHATBASE_AGENT_ID', 'Mx7oTHIyRTm3O3DtcLLzk');

// Habilitar/deshabilitar el widget (true/false)
define('CHATBASE_ENABLED', true);

// Posición del widget: 'bottom-right', 'bottom-left', 'top-right', 'top-left'
define('CHATBASE_POSITION', 'bottom-right');

// Z-index del widget (asegúrate de que sea menor que otros elementos flotantes si es necesario)
define('CHATBASE_Z_INDEX', 9998); // Un poco menor que WhatsApp (9999)

// Color del botón (color principal de EAC)
define('CHATBASE_BUTTON_COLOR', '#D4AF37');

// Mensaje de bienvenida personalizado (opcional)
define('CHATBASE_WELCOME_MESSAGE', '¡Hola! Soy el asistente virtual de EAC. ¿En qué puedo ayudarte hoy?');

