<?php
/**
 * Script de instalación del sistema de noticias automáticas
 * Ejecutar una vez para configurar todo el sistema
 */

require_once '../modelo/conexion.php';

echo "=== INSTALACIÓN DEL SISTEMA DE NOTICIAS AUTOMÁTICAS ===\n\n";

try {
    // 1. Crear las tablas de la base de datos
    echo "1. Creando tablas de base de datos...\n";
    
    $sql_file = __DIR__ . '/../modelo/noticias.sql';
    if (file_exists($sql_file)) {
        $sql_content = file_get_contents($sql_file);
        $statements = explode(';', $sql_content);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $bd->exec($statement);
            }
        }
        echo "✓ Tablas creadas correctamente\n";
    } else {
        echo "✗ Error: Archivo SQL no encontrado\n";
        exit(1);
    }
    
    // 2. Crear directorio de logs
    echo "\n2. Creando directorio de logs...\n";
    $logs_dir = __DIR__ . '/../logs';
    if (!is_dir($logs_dir)) {
        mkdir($logs_dir, 0755, true);
        echo "✓ Directorio de logs creado: $logs_dir\n";
    } else {
        echo "✓ Directorio de logs ya existe\n";
    }
    
    // 3. Verificar permisos
    echo "\n3. Verificando permisos...\n";
    if (is_writable($logs_dir)) {
        echo "✓ Permisos de escritura en logs OK\n";
    } else {
        echo "✗ Advertencia: Verifica permisos de escritura en el directorio logs\n";
    }
    
    // 4. Probar conexión a fuentes RSS
    echo "\n4. Probando conexión a fuentes RSS...\n";
    
    $fuentes_rss = [
        'ArchDaily' => 'https://www.archdaily.com/feed',
        'Dezeen' => 'https://www.dezeen.com/feed/',
        'Landscape Architecture Magazine' => 'https://landscapearchitecturemagazine.org/feed/',
        'Retail Design Blog' => 'https://www.retaildesignblog.net/feed/'
    ];
    
    foreach ($fuentes_rss as $nombre => $url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; EAC News Bot)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_NOBODY, true); // Solo HEAD request
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code == 200) {
            echo "✓ $nombre: Conectado\n";
        } else {
            echo "✗ $nombre: Error HTTP $http_code\n";
        }
    }
    
    // 5. Ejecutar prueba manual
    echo "\n5. Ejecutando prueba manual del sistema...\n";
    
    // Incluir y ejecutar el script de noticias
    require_once 'obtener_noticias.php';
    
    try {
        $obtener_noticias = new ObtenerNoticias();
        $obtener_noticias->ejecutar();
        echo "✓ Prueba manual ejecutada correctamente\n";
    } catch (Exception $e) {
        echo "✗ Error en prueba manual: " . $e->getMessage() . "\n";
    }
    
    // 6. Mostrar estadísticas
    echo "\n6. Estadísticas del sistema:\n";
    
    $query = "SELECT COUNT(*) as total FROM noticias";
    $stmt = $bd->prepare($query);
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "   Total de noticias en la base de datos: $total\n";
    
    $query = "SELECT COUNT(*) as fuentes FROM fuentes_noticias WHERE activa = 1";
    $stmt = $bd->prepare($query);
    $stmt->execute();
    $fuentes = $stmt->fetch(PDO::FETCH_ASSOC)['fuentes'];
    echo "   Fuentes de noticias activas: $fuentes\n";
    
    // 7. Instrucciones finales
    echo "\n=== INSTRUCCIONES FINALES ===\n";
    echo "1. Configura tu API key de NewsAPI en la tabla 'fuentes_noticias'\n";
    echo "2. Configura el cron job ejecutando: php scripts/configurar_cron.php\n";
    echo "3. El cron job debe ejecutarse diariamente a las 6:00 AM hora de Venezuela\n";
    echo "4. Para probar manualmente: php scripts/obtener_noticias_manual.php\n";
    echo "5. Los logs se guardan en: logs/noticias.log\n\n";
    
    echo "=== INSTALACIÓN COMPLETADA ===\n";
    echo "El sistema de noticias automáticas está listo para usar.\n";
    
} catch (Exception $e) {
    echo "✗ Error durante la instalación: " . $e->getMessage() . "\n";
    echo "Verifica la configuración de la base de datos.\n";
}
?>


