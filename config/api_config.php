<?php
/**
 * Configuración de la API de Dólar
 * 
 * Este archivo contiene la configuración para conectarse a la API de dolarapi.com
 * hosteada en Render.
 * 
 * INSTRUCCIONES:
 * 1. Despliega la API en Render siguiendo la guía en GUIA_RENDER_API.md
 * 2. Reemplaza 'https://tu-api-dolar.onrender.com' con la URL de tu API desplegada
 * 3. Verifica que los endpoints sean correctos según la documentación de la API
 */

// URL base de la API hosteada en Render
// API desplegada en: https://esjs-dolar-api.onrender.com
define('API_DOLAR_BASE_URL', 'https://esjs-dolar-api.onrender.com');

// Endpoints de la API
// La API devuelve directamente los datos de Venezuela en la raíz
define('API_ENDPOINT_VENEZUELA', '');

// Timeout para las peticiones HTTP (en segundos)
define('API_TIMEOUT', 10);

// Habilitar modo debug (muestra logs adicionales)
define('API_DEBUG', false);

/**
 * Obtiene la URL completa de un endpoint
 * 
 * @param string $endpoint El endpoint a usar
 * @return string URL completa
 */
function getApiUrl($endpoint = '') {
    $baseUrl = rtrim(API_DOLAR_BASE_URL, '/');
    $endpoint = ltrim($endpoint, '/');
    return $endpoint ? $baseUrl . '/' . $endpoint : $baseUrl;
}

/**
 * Realiza una petición GET a la API
 * 
 * @param string $endpoint Endpoint a consultar
 * @return array|false Datos decodificados o false en caso de error
 */
function fetchFromApi($endpoint) {
    $url = getApiUrl($endpoint);
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => API_TIMEOUT,
            'header' => [
                'Accept: application/json',
                'User-Agent: PHP-TasaBCV/1.0'
            ]
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        if (API_DEBUG) {
            error_log("Error al conectar con la API: " . $url);
        }
        return false;
    }
    
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        if (API_DEBUG) {
            error_log("Error al decodificar JSON: " . json_last_error_msg());
        }
        return false;
    }
    
    return $data;
}

?>

