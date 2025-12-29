<?php
/**
 * Script para obtener noticias manualmente (para testing)
 * Uso: php scripts/obtener_noticias_manual.php
 */

require_once '../modelo/conexion.php';
require_once 'obtener_noticias.php';

echo "=== OBTENER NOTICIAS MANUALMENTE ===\n\n";

try {
    $obtener_noticias = new ObtenerNoticias();
    $obtener_noticias->ejecutar();
    
    echo "\n=== VERIFICAR NOTICIAS OBTENIDAS ===\n";
    
    // Mostrar las últimas noticias obtenidas
    $query = "SELECT * FROM noticias ORDER BY fecha_obtenida DESC LIMIT 5";
    $stmt = $bd->prepare($query);
    $stmt->execute();
    $noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($noticias)) {
        echo "No se encontraron noticias en la base de datos.\n";
    } else {
        echo "Últimas 5 noticias obtenidas:\n\n";
        foreach ($noticias as $i => $noticia) {
            echo ($i + 1) . ". " . $noticia['titulo'] . "\n";
            echo "   Fuente: " . $noticia['fuente'] . "\n";
            echo "   Categoría: " . $noticia['categoria'] . "\n";
            echo "   Fecha: " . $noticia['fecha_publicacion'] . "\n";
            echo "   URL: " . $noticia['url'] . "\n";
            if ($noticia['imagen_url']) {
                echo "   Imagen: " . $noticia['imagen_url'] . "\n";
            }
            echo "   Trending: " . ($noticia['trending'] ? 'Sí' : 'No') . "\n\n";
        }
    }
    
    // Mostrar estadísticas
    $query = "SELECT COUNT(*) as total FROM noticias WHERE activa = 1";
    $stmt = $bd->prepare($query);
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $query = "SELECT COUNT(*) as trending FROM noticias WHERE activa = 1 AND trending = 1";
    $stmt = $bd->prepare($query);
    $stmt->execute();
    $trending = $stmt->fetch(PDO::FETCH_ASSOC)['trending'];
    
    echo "=== ESTADÍSTICAS ===\n";
    echo "Total de noticias activas: $total\n";
    echo "Noticias trending: $trending\n";
    
    // Mostrar logs recientes
    $query = "SELECT * FROM logs_actualizacion ORDER BY fecha_ejecucion DESC LIMIT 3";
    $stmt = $bd->prepare($query);
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($logs)) {
        echo "\n=== LOGS RECIENTES ===\n";
        foreach ($logs as $log) {
            echo "Fecha: " . $log['fecha_ejecucion'] . "\n";
            echo "Noticias obtenidas: " . $log['noticias_obtenidas'] . "\n";
            echo "Noticias nuevas: " . $log['noticias_nuevas'] . "\n";
            echo "Duración: " . $log['duracion_segundos'] . "s\n";
            if ($log['errores']) {
                echo "Errores: " . $log['errores'] . "\n";
            }
            echo "---\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Verifica la configuración de la base de datos y las fuentes de noticias.\n";
}
?>

