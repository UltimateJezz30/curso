<?php
/**
 * Script para obtener noticias automáticamente de diferentes fuentes
 * Este script se ejecuta diariamente a las 6:00 AM hora de Venezuela
 */

require_once '../modelo/conexion.php';

class ObtenerNoticias {
    private $bd;
    private $timezone;
    
    public function __construct() {
        $this->bd = $GLOBALS['bd'];
        $this->timezone = new DateTimeZone('America/Caracas');
    }
    
    /**
     * Función principal para obtener y procesar noticias
     */
    public function ejecutar() {
        $inicio = microtime(true);
        $noticias_obtenidas = 0;
        $noticias_nuevas = 0;
        $errores = [];
        
        try {
            echo "Iniciando actualización de noticias...\n";
            
            // Obtener fuentes activas
            $fuentes = $this->obtenerFuentesActivas();
            
            foreach ($fuentes as $fuente) {
                try {
                    echo "Procesando fuente: {$fuente['nombre']}\n";
                    
                    $noticias_fuente = $this->obtenerNoticiasDeFuente($fuente);
                    $noticias_obtenidas += count($noticias_fuente);
                    
                    foreach ($noticias_fuente as $noticia) {
                        if ($this->guardarNoticia($noticia)) {
                            $noticias_nuevas++;
                        }
                    }
                    
                    // Actualizar timestamp de la fuente
                    $this->actualizarTimestampFuente($fuente['id']);
                    
                } catch (Exception $e) {
                    $errores[] = "Error en fuente {$fuente['nombre']}: " . $e->getMessage();
                    echo "Error en fuente {$fuente['nombre']}: " . $e->getMessage() . "\n";
                }
            }
            
            // Limpiar noticias antiguas (más de 30 días)
            $this->limpiarNoticiasAntiguas();
            
        } catch (Exception $e) {
            $errores[] = "Error general: " . $e->getMessage();
            echo "Error general: " . $e->getMessage() . "\n";
        }
        
        $duracion = round(microtime(true) - $inicio, 2);
        
        // Registrar log
        $this->registrarLog($noticias_obtenidas, $noticias_nuevas, $errores, $duracion);
        
        echo "Actualización completada. Noticias obtenidas: $noticias_obtenidas, Nuevas: $noticias_nuevas, Duración: {$duracion}s\n";
    }
    
    /**
     * Obtener fuentes activas de la base de datos
     */
    private function obtenerFuentesActivas() {
        $query = "SELECT * FROM fuentes_noticias WHERE activa = 1";
        $stmt = $this->bd->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Obtener noticias de una fuente específica
     */
    private function obtenerNoticiasDeFuente($fuente) {
        switch ($fuente['tipo']) {
            case 'rss':
                return $this->obtenerNoticiasRSS($fuente);
            case 'api':
                return $this->obtenerNoticiasAPI($fuente);
            case 'web':
                return $this->obtenerNoticiasWeb($fuente);
            default:
                throw new Exception("Tipo de fuente no soportado: " . $fuente['tipo']);
        }
    }
    
    /**
     * Obtener noticias de fuentes RSS
     */
    private function obtenerNoticiasRSS($fuente) {
        $noticias = [];
        
        // Usar cURL para obtener el feed RSS
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $fuente['url']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; EAC News Bot)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $xml_content = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code !== 200 || !$xml_content) {
            throw new Exception("No se pudo obtener el feed RSS de {$fuente['url']}");
        }
        
        // Parsear XML
        $xml = simplexml_load_string($xml_content);
        if (!$xml) {
            throw new Exception("Error al parsear el XML del feed RSS");
        }
        
        // Procesar items del RSS
        $items = $xml->channel->item ?? $xml->item ?? [];
        
        foreach ($items as $item) {
            $noticia = [
                'titulo' => (string)$item->title,
                'descripcion' => (string)$item->description,
                'url' => (string)$item->link,
                'imagen_url' => $this->extraerImagenRSS($item),
                'categoria' => $fuente['categoria'],
                'fuente' => $fuente['nombre'],
                'fecha_publicacion' => $this->parsearFechaRSS($item->pubDate ?? $item->published ?? ''),
                'trending' => $this->esTrending($item)
            ];
            
            $noticias[] = $noticia;
        }
        
        return $noticias;
    }
    
    /**
     * Obtener noticias de APIs (como NewsAPI)
     */
    private function obtenerNoticiasAPI($fuente) {
        $noticias = [];
        $config = json_decode($fuente['configuracion'], true);
        
        if (!isset($config['api_key'])) {
            throw new Exception("API key no configurada para {$fuente['nombre']}");
        }
        
        // Construir URL de la API
        $url = $fuente['url'] . '?' . http_build_query([
            'apiKey' => $config['api_key'],
            'q' => $config['q'] ?? 'arquitectura',
            'language' => $config['language'] ?? 'es',
            'sortBy' => $config['sortBy'] ?? 'publishedAt',
            'pageSize' => 20
        ]);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code !== 200) {
            throw new Exception("Error en API: HTTP $http_code");
        }
        
        $data = json_decode($response, true);
        
        if (!$data || $data['status'] !== 'ok') {
            throw new Exception("Error en respuesta de API: " . ($data['message'] ?? 'Desconocido'));
        }
        
        foreach ($data['articles'] as $article) {
            $noticia = [
                'titulo' => $article['title'],
                'descripcion' => $article['description'],
                'url' => $article['url'],
                'imagen_url' => $article['urlToImage'],
                'categoria' => $fuente['categoria'],
                'fuente' => $article['source']['name'],
                'fecha_publicacion' => $this->parsearFechaAPI($article['publishedAt']),
                'trending' => $this->esTrendingAPI($article)
            ];
            
            $noticias[] = $noticia;
        }
        
        return $noticias;
    }
    
    /**
     * Obtener noticias de sitios web (scraping básico)
     */
    private function obtenerNoticiasWeb($fuente) {
        // Implementación básica para scraping web
        // En un entorno de producción, usaría herramientas como Goutte o similar
        return [];
    }
    
    /**
     * Extraer imagen de un item RSS
     */
    private function extraerImagenRSS($item) {
        // Buscar imagen en diferentes campos
        if (isset($item->enclosure) && $item->enclosure['type'] == 'image/jpeg') {
            return (string)$item->enclosure['url'];
        }
        
        if (isset($item->image)) {
            return (string)$item->image;
        }
        
        // Buscar en el contenido HTML
        $content = (string)$item->description;
        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $content, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Parsear fecha de RSS
     */
    private function parsearFechaRSS($fecha_string) {
        if (empty($fecha_string)) {
            return date('Y-m-d H:i:s');
        }
        
        $fecha = DateTime::createFromFormat('D, d M Y H:i:s T', $fecha_string);
        if (!$fecha) {
            $fecha = DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $fecha_string);
        }
        
        if (!$fecha) {
            $fecha = new DateTime();
        }
        
        $fecha->setTimezone($this->timezone);
        return $fecha->format('Y-m-d H:i:s');
    }
    
    /**
     * Parsear fecha de API
     */
    private function parsearFechaAPI($fecha_string) {
        $fecha = DateTime::createFromFormat('Y-m-d\TH:i:s\Z', $fecha_string);
        if (!$fecha) {
            $fecha = new DateTime();
        }
        
        $fecha->setTimezone($this->timezone);
        return $fecha->format('Y-m-d H:i:s');
    }
    
    /**
     * Determinar si una noticia es trending
     */
    private function esTrending($item) {
        $titulo = strtolower((string)$item->title);
        $palabras_trending = ['tendencia', 'trending', 'popular', 'viral', 'destacado', 'innovación', 'revolución'];
        
        foreach ($palabras_trending as $palabra) {
            if (strpos($titulo, $palabra) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Determinar si una noticia de API es trending
     */
    private function esTrendingAPI($article) {
        $titulo = strtolower($article['title']);
        $palabras_trending = ['tendencia', 'trending', 'popular', 'viral', 'destacado', 'innovación', 'revolución'];
        
        foreach ($palabras_trending as $palabra) {
            if (strpos($titulo, $palabra) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Guardar noticia en la base de datos
     */
    private function guardarNoticia($noticia) {
        // Verificar si la noticia ya existe
        $query = "SELECT id FROM noticias WHERE url = ? OR titulo = ?";
        $stmt = $this->bd->prepare($query);
        $stmt->execute([$noticia['url'], $noticia['titulo']]);
        
        if ($stmt->fetch()) {
            return false; // Ya existe
        }
        
        // Insertar nueva noticia
        $query = "INSERT INTO noticias (titulo, descripcion, url, imagen_url, categoria, fuente, fecha_publicacion, trending) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->bd->prepare($query);
        return $stmt->execute([
            $noticia['titulo'],
            $noticia['descripcion'],
            $noticia['url'],
            $noticia['imagen_url'],
            $noticia['categoria'],
            $noticia['fuente'],
            $noticia['fecha_publicacion'],
            $noticia['trending'] ? 1 : 0
        ]);
    }
    
    /**
     * Actualizar timestamp de la fuente
     */
    private function actualizarTimestampFuente($fuente_id) {
        $query = "UPDATE fuentes_noticias SET ultima_actualizacion = NOW() WHERE id = ?";
        $stmt = $this->bd->prepare($query);
        $stmt->execute([$fuente_id]);
    }
    
    /**
     * Limpiar noticias antiguas
     */
    private function limpiarNoticiasAntiguas() {
        $query = "DELETE FROM noticias WHERE fecha_publicacion < DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $stmt = $this->bd->prepare($query);
        $stmt->execute();
    }
    
    /**
     * Registrar log de actualización
     */
    private function registrarLog($noticias_obtenidas, $noticias_nuevas, $errores, $duracion) {
        $query = "INSERT INTO logs_actualizacion (noticias_obtenidas, noticias_nuevas, errores, duracion_segundos) 
                  VALUES (?, ?, ?, ?)";
        
        $stmt = $this->bd->prepare($query);
        $stmt->execute([
            $noticias_obtenidas,
            $noticias_nuevas,
            implode('; ', $errores),
            $duracion
        ]);
    }
}

// Ejecutar solo si se llama directamente
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $obtener_noticias = new ObtenerNoticias();
    $obtener_noticias->ejecutar();
}
?>

