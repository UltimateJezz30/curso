<?php
/**
 * Configuración de Cloudflare Turnstile
 * 
 * INSTRUCCIONES:
 * 1. Ve a https://dash.cloudflare.com/?to=/:account/turnstile
 * 2. Crea un nuevo sitio
 * 3. Agrega tu dominio (localhost para desarrollo, tu dominio para producción)
 * 4. Copia tu Site Key y Secret Key aquí
 * 
 * Ventajas de Turnstile sobre reCAPTCHA:
 * - Más rápido y menos intrusivo
 * - No requiere interacción del usuario en la mayoría de casos
 * - Mejor privacidad
 * - Gratis e ilimitado
 */

// Site Key de Turnstile (pública, se usa en el frontend)
define('TURNSTILE_SITE_KEY', '0x4AAAAAACA_CKD0dvfmLumF');

// Secret Key de Turnstile (privada, se usa en el backend)
define('TURNSTILE_SECRET_KEY', '0x4AAAAAACA_CCrMYK8wER0V0BPvo3Y7kno');

// Habilitar/deshabilitar Turnstile (true/false)
define('TURNSTILE_ENABLED', true);

// Mantener compatibilidad con código antiguo que usa RECAPTCHA_*
define('RECAPTCHA_SITE_KEY', TURNSTILE_SITE_KEY);
define('RECAPTCHA_SECRET_KEY', TURNSTILE_SECRET_KEY);
define('RECAPTCHA_ENABLED', TURNSTILE_ENABLED);

/**
 * Configuración de Google reCAPTCHA v3
 * 
 * INSTRUCCIONES PARA GOOGLE CLOUD CONSOLE:
 * 
 * PASO 1: Crear un sitio reCAPTCHA v3
 * 1. Ve a https://www.google.com/recaptcha/admin/create
 * 2. Ingresa un nombre para tu sitio (ej: "EAC Login/Register")
 * 3. Selecciona "reCAPTCHA v3"
 * 4. Agrega tus dominios:
 *    - Para desarrollo: localhost
 *    - Para producción: tu-dominio.com
 * 5. Acepta los términos de servicio
 * 6. Haz clic en "Enviar"
 * 
 * PASO 2: Obtener las claves
 * 1. Después de crear el sitio, verás dos claves:
 *    - Site Key (clave pública) - se usa en el frontend
 *    - Secret Key (clave privada) - se usa en el backend
 * 2. Copia la Site Key y reemplaza 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI' arriba
 * 3. Copia la Secret Key y reemplaza 'TU_GOOGLE_RECAPTCHA_SECRET_KEY_AQUI' arriba
 * 
 * NOTA: Esta configuración se usa tanto para Google como para Outlook,
 * ya que ambos botones de OAuth utilizan reCAPTCHA v3 de Google Cloud Console.
 */

// Site Key de Google reCAPTCHA v3 (pública, se usa en el frontend)
// Reemplaza 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI' con tu Site Key de Google Cloud Console
define('GOOGLE_RECAPTCHA_SITE_KEY', 'TU_GOOGLE_RECAPTCHA_SITE_KEY_AQUI');

// Secret Key de Google reCAPTCHA v3 (privada, se usa en el backend)
// Reemplaza 'TU_GOOGLE_RECAPTCHA_SECRET_KEY_AQUI' con tu Secret Key de Google Cloud Console
define('GOOGLE_RECAPTCHA_SECRET_KEY', 'TU_GOOGLE_RECAPTCHA_SECRET_KEY_AQUI');

// Habilitar/deshabilitar Google reCAPTCHA v3 (true/false)
define('GOOGLE_RECAPTCHA_ENABLED', true);

/**
 * Función para verificar el token de Google reCAPTCHA v3
 * @param string $token El token de respuesta de reCAPTCHA v3
 * @param string $secret_key La clave secreta de reCAPTCHA v3
 * @return array|false Retorna los datos de la respuesta o false en caso de error
 */
function verifyGoogleRecaptcha($token, $secret_key) {
    if (empty($token)) {
        return false;
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $secret_key,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === false) {
        return false;
    }
    
    $response = json_decode($result, true);
    return $response;
}

/**
 * Función para verificar el token de Turnstile
 * @param string $token El token de respuesta de Turnstile
 * @param string $secret_key La clave secreta de Turnstile
 * @return array|false Retorna los datos de la respuesta o false en caso de error
 */
function verifyRecaptcha($token, $secret_key) {
    if (empty($token)) {
        return false;
    }
    
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $data = [
        'secret' => $secret_key,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === false) {
        return false;
    }
    
    $response = json_decode($result, true);
    return $response;
}

