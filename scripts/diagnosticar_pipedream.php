<?php
/**
 * Script de diagnóstico para verificar la integración con Pipedream
 * Ejecuta este script para ver qué está fallando
 */

// Cambiar al directorio del proyecto
chdir(__DIR__ . '/..');

require_once 'modelo/conexion.php';
require_once 'includes/obtener_noticias_dinamicas.php';

// Cargar configuración
if (file_exists('config_produccion.php')) {
    require_once 'config_produccion.php';
}

echo "===========================================\n";
echo "Diagnóstico de Integración Pipedream\n";
echo "===========================================\n\n";

// Verificar configuración
echo "1. Verificando configuración...\n";
if (!defined('PIPEDREAM_API_URL')) {
    echo "   ✗ PIPEDREAM_API_URL no está definida\n";
    echo "   → Abre config_produccion.php y configura la URL\n\n";
} else {
    $url = PIPEDREAM_API_URL;
    echo "   ✓ PIPEDREAM_API_URL está definida\n";
    echo "   URL: $url\n";
    
    if ($url === 'https://YOUR_WORKFLOW_ID.m.pipedream.net') {
        echo "   ⚠ ADVERTENCIA: La URL es el placeholder por defecto\n";
        echo "   → Debes reemplazarla con tu URL real de Pipedream\n\n";
    } else {
        echo "   ✓ URL parece estar configurada\n\n";
    }
}

// Verificar caché
echo "2. Verificando sistema de caché...\n";
$cache_file = __DIR__ . '/../cache/pipedream_noticias.json';
if (file_exists($cache_file)) {
    $cache_time = filemtime($cache_file);
    $cache_age = time() - $cache_time;
    $cache_duration = defined('PIPEDREAM_CACHE_DURATION') ? PIPEDREAM_CACHE_DURATION : 21600;
    
    echo "   ✓ Archivo de caché existe\n";
    echo "   Fecha: " . date('Y-m-d H:i:s', $cache_time) . "\n";
    echo "   Edad: " . round($cache_age / 60, 2) . " minutos\n";
    
    if ($cache_age > $cache_duration) {
        echo "   ⚠ El caché ha expirado (más de " . ($cache_duration / 3600) . " horas)\n";
    } else {
        echo "   ✓ El caché está vigente\n";
    }
    
    $cache_content = file_get_contents($cache_file);
    $cache_data = json_decode($cache_content, true);
    if ($cache_data) {
        echo "   Noticias en caché: " . count($cache_data) . "\n";
    }
} else {
    echo "   ✗ No existe archivo de caché\n";
    echo "   → Se intentará obtener datos frescos de la API\n";
}
echo "\n";

// Verificar directorio de caché
echo "3. Verificando permisos del directorio cache...\n";
$cache_dir = __DIR__ . '/../cache';
if (!file_exists($cache_dir)) {
    echo "   ⚠ El directorio cache no existe, se intentará crear...\n";
    if (mkdir($cache_dir, 0755, true)) {
        echo "   ✓ Directorio creado exitosamente\n";
    } else {
        echo "   ✗ No se pudo crear el directorio\n";
    }
} else {
    echo "   ✓ Directorio cache existe\n";
    
    if (is_writable($cache_dir)) {
        echo "   ✓ El directorio es escribible\n";
    } else {
        echo "   ✗ El directorio NO es escribible\n";
        echo "   → Cambia los permisos con: chmod 755 cache/\n";
    }
}
echo "\n";

// Probar obtención de noticias
echo "4. Probando obtención de noticias...\n";
try {
    $noticias = new NoticiasDinamicas();
    
    // Limpiar caché para forzar actualización
    echo "   Limpiando caché para forzar actualización...\n";
    $noticias->limpiarCache();
    
    echo "   Obteniendo noticias...\n";
    $resultado = $noticias->obtenerNoticiasParaMostrar(10);
    
    if (empty($resultado)) {
        echo "   ✗ No se obtuvieron noticias\n";
        echo "   → Verifica que la URL de Pipedream esté correcta\n";
        echo "   → Verifica que el workflow de Pipedream esté ejecutándose\n";
    } else {
        echo "   ✓ Se obtuvieron " . count($resultado) . " noticias\n\n";
        
        echo "   Muestra de noticias obtenidas:\n";
        foreach (array_slice($resultado, 0, 3) as $index => $noticia) {
            $num = $index + 1;
            echo "   $num. {$noticia['titulo']}\n";
            echo "      Categoría: {$noticia['categoria']}\n";
            echo "      Fuente: {$noticia['fuente']}\n";
            echo "      Fecha: {$noticia['fecha_publicacion']}\n\n";
        }
        
        // Verificar distribución por categoría
        $categorias = [];
        foreach ($resultado as $noticia) {
            $cat = $noticia['categoria'];
            $categorias[$cat] = ($categorias[$cat] ?? 0) + 1;
        }
        
        echo "   Distribución por categoría:\n";
        foreach ($categorias as $cat => $cant) {
            echo "      - $cat: $cant\n";
        }
    }
    
} catch (Exception $e) {
    echo "   ✗ Error al obtener noticias:\n";
    echo "   " . $e->getMessage() . "\n";
    echo "   " . $e->getTraceAsString() . "\n";
}
echo "\n";

// Probar conexión a la API directamente
if (defined('PIPEDREAM_API_URL') && PIPEDREAM_API_URL !== 'https://YOUR_WORKFLOW_ID.m.pipedream.net') {
    echo "5. Probando conexión directa a la API de Pipedream...\n";
    $url = PIPEDREAM_API_URL;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($http_code === 200 && $response) {
        echo "   ✓ Conexión exitosa (HTTP $http_code)\n";
        $data = json_decode($response, true);
        if ($data && isset($data['status']) && $data['status'] === 'success') {
            echo "   ✓ Respuesta válida de la API\n";
            if (isset($data['meta']['totalArticles'])) {
                echo "   Total de artículos: " . $data['meta']['totalArticles'] . "\n";
            }
        } else {
            echo "   ⚠ La respuesta no tiene el formato esperado\n";
            echo "   Primeros 200 caracteres: " . substr($response, 0, 200) . "...\n";
        }
    } else {
        echo "   ✗ Error de conexión\n";
        echo "   HTTP Code: $http_code\n";
        if ($error) {
            echo "   Error cURL: $error\n";
        }
        if ($response) {
            echo "   Respuesta: " . substr($response, 0, 200) . "...\n";
        }
    }
} else {
    echo "5. Omitido: URL de Pipedream no configurada\n";
}
echo "\n";

echo "===========================================\n";
echo "Diagnóstico completado\n";
echo "===========================================\n";
?>

