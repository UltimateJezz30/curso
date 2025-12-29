<?php
/**
 * Configuración de Resend API para envío de correos electrónicos
 * 
 * INSTRUCCIONES:
 * 1. Ve a https://resend.com/
 * 2. Crea una cuenta gratuita
 * 3. Ve a "API Keys" en el dashboard
 * 4. Crea una nueva API Key
 * 5. Copia tu API Key y reemplaza 'TU_RESEND_API_KEY_AQUI' abajo
 * 6. Verifica tu dominio o usa el dominio de prueba de Resend
 * 
 * Ventajas de Resend:
 * - API moderna y fácil de usar
 * - 3,000 correos gratis al mes
 * - Alta tasa de entrega
 * - No requiere configuración SMTP compleja
 */

// API Key de Resend (privada, se usa en el backend)
// Reemplaza 'TU_RESEND_API_KEY_AQUI' con tu API Key de Resend
define('RESEND_API_KEY', 're_15NuHVfr_9Cr6H7ejyWm3mW2DNnyC8DxF');

// Email del remitente (debe estar verificado en Resend)
// OPCIÓN 1: Usar dominio de InfinityFree (RECOMENDADO si tu sitio está en InfinityFree)
// Una vez verificado en Resend, usa:
// define('RESEND_FROM_EMAIL', 'noreply@eacconstrucciones.infinityfreeapp.com');
// o
// define('RESEND_FROM_EMAIL', 'verificacion@eacconstrucciones.infinityfreeapp.com');
//
// OPCIÓN 2: Usar dominio de prueba (temporal, funciona sin verificación)
// define('RESEND_FROM_EMAIL', 'noreply@resend.dev');
//
// Por defecto, usar dominio de prueba hasta que verifiques tu dominio en Resend
define('RESEND_FROM_EMAIL', 'noreply@resend.dev');
define('RESEND_FROM_NAME', 'EAC Construcciones');

// Habilitar/deshabilitar Resend (true/false)
define('RESEND_ENABLED', true);

/**
 * Función para enviar correo usando Resend API
 * @param string $to Email del destinatario
 * @param string $subject Asunto del correo
 * @param string $htmlBody Cuerpo del correo en HTML
 * @return array|false Retorna la respuesta de la API o false en caso de error
 */
function enviarCorreoResend($to, $subject, $htmlBody) {
    if (!defined('RESEND_ENABLED') || !RESEND_ENABLED) {
        return false;
    }
    if (empty(RESEND_API_KEY) || RESEND_API_KEY === 'TU_RESEND_API_KEY_AQUI') {
        return false;
    }
    $payload = json_encode([
        'from' => RESEND_FROM_NAME . ' <' . RESEND_FROM_EMAIL . '>',
        'to' => [$to],
        'subject' => $subject,
        'html' => $htmlBody
    ]);
    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . RESEND_API_KEY
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $result = curl_exec($ch);
        if ($result === false) {
            curl_close($ch);
        } else {
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($status >= 200 && $status < 300) {
                return json_decode($result, true);
            }
        }
    }
    $context = stream_context_create([
        'http' => [
            'header' => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . RESEND_API_KEY
            ],
            'method' => 'POST',
            'content' => $payload,
            'timeout' => 10
        ]
    ]);
    $result = @file_get_contents('https://api.resend.com/emails', false, $context);
    if ($result === false) {
        return false;
    }
    return json_decode($result, true);
}

/**
 * Función para generar un token de verificación único
 * @return string Token único
 */
function generarTokenVerificacion() {
    return bin2hex(random_bytes(32));
}
