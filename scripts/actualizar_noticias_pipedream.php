<?php
/**
 * Script para actualizar noticias desde la API de Pipedream
 * Este script puede ejecutarse manualmente o configurarse en un cron job
 * para actualizar las noticias automáticamente
 * 
 * Uso:
 * - Manual: php scripts/actualizar_noticias_pipedream.php
 * - Cron: 0 *\/6 * * * php /ruta/al/proyecto/scripts/actualizar_noticias_pipedream.php
 *   (esto ejecuta el script cada 6 horas)
 */

// Cambiar al directorio del proyecto
chdir(__DIR__ . '/..');

require_once 'modelo/conexion.php';
require_once 'includes/obtener_noticias_dinamicas.php';

// Cargar configuración
if (file_exists('config_produccion.php')) {
    require_once 'config_produccion.php';
}

echo "====================================\n";
echo "Actualizador de Noticias Pipedream\n";
echo "====================================\n";
echo "Fecha/Hora: " . date('Y-m-d H:i:s') . "\n\n";

try {
    $noticias = new NoticiasDinamicas();
    
    // Forzar actualización eliminando el caché
    $cache_file = __DIR__ . '/../cache/pipedream_noticias.json';
    if (file_exists($cache_file)) {
        unlink($cache_file);
        echo "✓ Caché eliminado\n";
    }
    
    // Obtener noticias (esto forzará una nueva petición a la API)
    echo "Obteniendo noticias desde Pipedream API...\n";
    $noticias_obtenidas = $noticias->obtenerNoticiasParaMostrar(20);
    
    if (empty($noticias_obtenidas)) {
        echo "⚠ No se pudieron obtener noticias de la API de Pipedream\n";
        echo "Verifica que PIPEDREAM_API_URL esté configurado correctamente en config_produccion.php\n";
        exit(1);
    }
    
    echo "✓ Se obtuvieron " . count($noticias_obtenidas) . " noticias\n\n";
    
    // Mostrar resumen por categoría
    $por_categoria = [];
    foreach ($noticias_obtenidas as $noticia) {
        $cat = $noticia['categoria'];
        if (!isset($por_categoria[$cat])) {
            $por_categoria[$cat] = 0;
        }
        $por_categoria[$cat]++;
    }
    
    echo "Distribución por categoría:\n";
    foreach ($por_categoria as $categoria => $cantidad) {
        echo "  - $categoria: $cantidad\n";
    }
    
    echo "\n✓ Actualización completada exitosamente\n";
    exit(0);
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}
?>

