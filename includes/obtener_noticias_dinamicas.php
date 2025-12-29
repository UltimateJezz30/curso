<?php
/**
 * Archivo para obtener noticias dinámicamente desde la API de Archenews
 * Se incluye en inicio.php para mostrar las noticias actualizadas
 * 
 * SISTEMA DE ACTUALIZACIÓN AUTOMÁTICA:
 * - Las noticias se actualizan automáticamente cada 4-6 horas
 * - El caché tiene una duración de 6 horas (21600 segundos)
 * - Cuando el caché tiene más de 4.8 horas, se intenta actualizar en segundo plano
 * - Cuando el caché tiene más de 5.7 horas, se fuerza una actualización inmediata
 * - Esto garantiza que las noticias siempre estén relativamente actualizadas
 * 
 * FLUJO DE ACTUALIZACIÓN:
 * 1. Usuario visita la página → Se verifica el caché
 * 2. Si el caché es válido (< 6 horas) → Se muestra el caché
 * 3. Si el caché tiene > 4.8 horas → Se inicia actualización en segundo plano
 * 4. Si el caché tiene > 5.7 horas → Se fuerza actualización inmediata
 * 5. Si el caché expiró (> 6 horas) → Se actualiza inmediatamente antes de mostrar
 */

require_once "modelo/conexion.php";

// Cargar configuración si existe
if (file_exists(__DIR__ . '/../config_produccion.php')) {
    require_once(__DIR__ . '/../config_produccion.php');
}

class NoticiasDinamicas {
    private $bd;
    private $cache_file;
    private $pipedream_api_url;
    private $archenews_api_url;
    private $cache_duration;
    
    public function __construct() {
        // Obtener conexión de BD, si no está disponible usar null
        $this->bd = isset($GLOBALS['bd']) ? $GLOBALS['bd'] : null;
        $this->cache_file = __DIR__ . '/../cache/archenews_noticias.json';
        $this->pipedream_api_url = defined('PIPEDREAM_API_URL') ? PIPEDREAM_API_URL : null;
        $this->archenews_api_url = 'https://archenews-api.onrender.com';
        $this->cache_duration = defined('PIPEDREAM_CACHE_DURATION') ? PIPEDREAM_CACHE_DURATION : 21600;
        
        // Crear directorio de caché si no existe
        $cache_dir = dirname($this->cache_file);
        if (!file_exists($cache_dir)) {
            mkdir($cache_dir, 0755, true);
        }
    }
    
    /**
     * Obtener noticias para mostrar en la página principal
     * Primero intenta obtenerlas de la API de Archenews, si falla usa la BD
     */
    public function obtenerNoticiasParaMostrar($limite = 6) {
        // Intentar obtener de Archenews API primero
        $noticias_archenews = $this->obtenerNoticiasDesdeArchenews($limite);
        
        if (!empty($noticias_archenews)) {
            return $noticias_archenews;
        }
        
        // Fallback a Pipedream API (si está configurada)
        $noticias_pipedream = $this->obtenerNoticiasDesdePipedream($limite);
        if (!empty($noticias_pipedream)) {
            return $noticias_pipedream;
        }
        
        // Fallback a base de datos
        if ($this->bd !== null) {
            try {
                $query = "SELECT * FROM noticias 
                         WHERE activa = 1 
                         ORDER BY trending DESC, fecha_publicacion DESC 
                         LIMIT ?";
                
                $stmt = $this->bd->prepare($query);
                $stmt->execute([$limite]);
                $noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($noticias)) {
                    return $noticias;
                }
            } catch (Exception $e) {
                // Continuar al fallback de ejemplo
            }
        }
        
        // Último fallback: noticias de ejemplo
        return $this->obtenerNoticiasEjemplo();
    }
    
    /**
     * Obtener noticias desde la API de Archenews
     */
    private function obtenerNoticiasDesdeArchenews($limite = 6) {
        // Verificar caché primero
        $cached_data = $this->obtenerCache();
        
        // Si hay caché válido, devolverlo pero intentar actualizar en segundo plano si está cerca de expirar
        if ($cached_data !== null) {
            // Actualizar en segundo plano si el caché tiene más del 80% de su vida útil (4.8 horas de 6)
            $this->actualizarCacheEnSegundoPlano();
            return array_slice($cached_data, 0, $limite);
        }
        
        // Intentar diferentes endpoints de la API
        $endpoints = [
            '', // Raíz - puede devolver mensaje o artículos
            '/news', // Endpoint de noticias
            '/articles', // Endpoint alternativo
            '/all' // Endpoint para todas las noticias
        ];
        
        foreach ($endpoints as $endpoint) {
            try {
                $url = $this->archenews_api_url . $endpoint;
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Accept: application/json',
                    'Content-Type: application/json'
                ]);
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $error = curl_error($ch);
                curl_close($ch);
                
                if ($http_code !== 200 || !$response) {
                    continue; // Intentar siguiente endpoint
                }
                
                $data = json_decode($response, true);
                
                if (!$data) {
                    continue; // Intentar siguiente endpoint
                }
                
                // Si es solo un mensaje, continuar al siguiente endpoint
                if (isset($data['message']) && !isset($data[0])) {
                    continue;
                }
                
                // Si es un array de categorías (solo nombres), continuar
                if (isset($data['categorias']) && is_array($data['categorias']) && !isset($data[0])) {
                    continue;
                }
                
                // Procesar noticias de Archenews
                $noticias = $this->procesarNoticiasArchenews($data);
                
                if (!empty($noticias)) {
                    $this->guardarCache($noticias);
                    return array_slice($noticias, 0, $limite);
                }
                
            } catch (Exception $e) {
                error_log("Excepción al obtener noticias de Archenews API ($url): " . $e->getMessage());
                continue; // Intentar siguiente endpoint
            }
        }
        
        // Si ningún endpoint funcionó, intentar obtener por categorías
        return $this->obtenerNoticiasPorCategorias($limite);
    }
    
    /**
     * Intentar obtener noticias por categorías individuales
     */
    private function obtenerNoticiasPorCategorias($limite = 6) {
        $categorias = ['arquitectura', 'interiorismo', 'paisajismo', 'mobiliario', 
                      'arquitectura_comercial', 'proyectos', 'modular', 'urbanismo'];
        
        $todas_noticias = [];
        
        foreach ($categorias as $categoria) {
            try {
                $url = $this->archenews_api_url . '/news/' . $categoria;
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Accept: application/json'
                ]);
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($http_code === 200 && $response) {
                    $data = json_decode($response, true);
                    if ($data && is_array($data)) {
                        $noticias = $this->procesarNoticiasArchenews($data);
                        $todas_noticias = array_merge($todas_noticias, $noticias);
                        
                        // Si ya tenemos suficientes, salir
                        if (count($todas_noticias) >= $limite * 2) {
                            break;
                        }
                    }
                }
            } catch (Exception $e) {
                // Continuar con siguiente categoría
                continue;
            }
        }
        
        if (!empty($todas_noticias)) {
            // Ordenar por fecha y limitar
            usort($todas_noticias, function($a, $b) {
                return strtotime($b['fecha_publicacion']) - strtotime($a['fecha_publicacion']);
            });
            
            $this->guardarCache($todas_noticias);
            return array_slice($todas_noticias, 0, $limite);
        }
        
        return [];
    }
    
    /**
     * Procesar noticias de la API de Archenews y convertirlas al formato esperado
     */
    private function procesarNoticiasArchenews($data) {
        $noticias = [];
        
        // La API de Archenews puede devolver diferentes estructuras:
        // 1. Array de objetos con estructura {categoria, total, noticias: [...]}
        // 2. Array directo de artículos RSS parseados
        // 3. Objeto con propiedad 'data', 'news' o 'articles'
        
        // Opción 1: Estructura por categoría {categoria, total, noticias: [...]}
        if (isset($data['categoria']) && isset($data['noticias']) && is_array($data['noticias'])) {
            $categoria_nombre = $data['categoria'];
            foreach ($data['noticias'] as $articulo) {
                $noticia = $this->convertirNoticiaArchenews($articulo, $categoria_nombre);
                if ($noticia) {
                    $noticias[] = $noticia;
                }
            }
        }
        // Opción 2: Array de objetos con estructura {categoria, total, noticias: [...]}
        elseif (isset($data[0]) && is_array($data[0]) && isset($data[0]['categoria']) && isset($data[0]['noticias'])) {
            foreach ($data as $categoria_data) {
                if (isset($categoria_data['noticias']) && is_array($categoria_data['noticias'])) {
                    $categoria_nombre = $categoria_data['categoria'] ?? 'General';
                    foreach ($categoria_data['noticias'] as $articulo) {
                        $noticia = $this->convertirNoticiaArchenews($articulo, $categoria_nombre);
                        if ($noticia) {
                            $noticias[] = $noticia;
                        }
                    }
                }
            }
        }
        // Opción 3: Array directo de noticias (formato RSS parseado)
        elseif (isset($data[0]) && is_array($data[0]) && isset($data[0]['title'])) {
            $items = $data;
            foreach ($items as $item) {
                $noticia = $this->convertirNoticiaArchenews($item);
                if ($noticia) {
                    $noticias[] = $noticia;
                }
            }
        }
        // Opción 4: Objeto con propiedad 'data' o 'news' o 'articles'
        elseif (isset($data['data']) && is_array($data['data'])) {
            $items = $data['data'];
            foreach ($items as $item) {
                $noticia = $this->convertirNoticiaArchenews($item);
                if ($noticia) {
                    $noticias[] = $noticia;
                }
            }
        }
        elseif (isset($data['news']) && is_array($data['news'])) {
            $items = $data['news'];
            foreach ($items as $item) {
                $noticia = $this->convertirNoticiaArchenews($item);
                if ($noticia) {
                    $noticias[] = $noticia;
                }
            }
        }
        elseif (isset($data['articles']) && is_array($data['articles'])) {
            $items = $data['articles'];
            foreach ($items as $item) {
                $noticia = $this->convertirNoticiaArchenews($item);
                if ($noticia) {
                    $noticias[] = $noticia;
                }
            }
        }
        // Opción 5: Objeto con categorías (similar a Pipedream)
        elseif (isset($data['categories']) && is_array($data['categories'])) {
            foreach ($data['categories'] as $categoria => $articulos) {
                if (is_array($articulos)) {
                    foreach ($articulos as $articulo) {
                        $noticia = $this->convertirNoticiaArchenews($articulo, $categoria);
                        if ($noticia) {
                            $noticias[] = $noticia;
                        }
                    }
                }
            }
        }
        else {
            error_log("Estructura de datos de Archenews API no reconocida. Claves: " . json_encode(array_keys($data)));
            return [];
        }
        
        // Ordenar por fecha de publicación (más recientes primero)
        if (!empty($noticias)) {
            usort($noticias, function($a, $b) {
                return strtotime($b['fecha_publicacion']) - strtotime($a['fecha_publicacion']);
            });
        }
        
        return $noticias;
    }
    
    /**
     * Convertir una noticia de Archenews al formato esperado
     * La API devuelve artículos RSS parseados con estructura específica
     */
    private function convertirNoticiaArchenews($item, $categoria_default = null) {
        // La API de Archenews devuelve formato RSS parseado con estos campos:
        // title, link, pubDate, content:encoded, content:encodedSnippet, 
        // enclosure (array con url, type, length), categories (array), isoDate, creator, guid
        
        // Título
        $titulo = $item['title'] ?? $item['titulo'] ?? $item['headline'] ?? 'Sin título';
        
        // Descripción - usar content:encodedSnippet o contentSnippet si está disponible
        $descripcion = '';
        if (isset($item['content:encodedSnippet'])) {
            $descripcion = strip_tags($item['content:encodedSnippet']);
        } elseif (isset($item['contentSnippet'])) {
            $descripcion = strip_tags($item['contentSnippet']);
        } elseif (isset($item['content:encoded'])) {
            // Extraer texto del HTML
            $descripcion = strip_tags($item['content:encoded']);
            // Limitar a 200 caracteres
            if (strlen($descripcion) > 200) {
                $descripcion = substr($descripcion, 0, 200) . '...';
            }
        } else {
            $descripcion = $item['description'] ?? $item['descripcion'] ?? $item['summary'] ?? $item['excerpt'] ?? '';
        }
        
        // URL
        $url = $item['link'] ?? $item['url'] ?? $item['href'] ?? $item['guid'] ?? '#';
        
        // Imagen - la API usa 'enclosure' con estructura [url, type, length]
        $imagen_url = null;
        if (isset($item['enclosure']) && is_array($item['enclosure'])) {
            if (isset($item['enclosure']['url'])) {
                $imagen_url = $item['enclosure']['url'];
            } elseif (isset($item['enclosure'][0]) && is_string($item['enclosure'][0])) {
                $imagen_url = $item['enclosure'][0];
            }
        }
        // Fallback a otros campos de imagen
        if (!$imagen_url) {
            $imagen_url = $item['image'] ?? $item['image_url'] ?? $item['thumbnail'] ?? $item['img'] ?? null;
        }
        
        // Categoría - la API devuelve un array de categorías
        $categoria = 'General';
        if (isset($item['categories']) && is_array($item['categories']) && !empty($item['categories'])) {
            // Tomar la primera categoría
            $categoria = $item['categories'][0];
        } elseif ($categoria_default) {
            $categoria = $categoria_default;
        } else {
            $categoria = $item['category'] ?? $item['categoria'] ?? $item['tag'] ?? 'General';
        }
        
        // Fuente
        $fuente = $item['creator'] ?? $item['dc:creator'] ?? $item['source'] ?? $item['fuente'] ?? $item['site'] ?? 'Archenews';
        // Limpiar formato "nombre | sitio" si existe
        if (strpos($fuente, '|') !== false) {
            $fuente = trim(explode('|', $fuente)[1] ?? explode('|', $fuente)[0]);
        }
        
        // Parsear fecha - la API usa isoDate o pubDate
        $fecha_string = $item['isoDate'] ?? $item['pubDate'] ?? $item['date'] ?? $item['fecha'] ?? $item['publishedAt'] ?? $item['publicationDate'] ?? null;
        $fecha = $this->parsearFechaArchenews($fecha_string);
        
        // Mapeo de categorías en inglés a español
        $mapeo_categorias = [
            'architecture' => 'Arquitectura',
            'architectural icons' => 'Arquitectura',
            'architecture in new york' => 'Arquitectura',
            'architecture in the US' => 'Arquitectura',
            'architecture in japan' => 'Arquitectura',
            'architecture in the czech republic' => 'Arquitectura',
            'concrete architecture and design' => 'Arquitectura',
            'interiors' => 'Interiorismo',
            'interior' => 'Interiorismo',
            'residential architecture and interiors' => 'Interiorismo',
            'remodeling' => 'Remodelación',
            'renovation and restoration architecture and design' => 'Remodelación',
            'renovation' => 'Remodelación',
            'furniture' => 'Mobiliario',
            'landscaping' => 'Paisajismo',
            'construction' => 'Construcción',
            'design' => 'Diseño',
            'technology' => 'Tecnología',
            'commercial' => 'Locales Comerciales',
            'museums and galleries' => 'Arquitectura',
            'wood and timber architecture and design' => 'Arquitectura',
            'uncategorized' => 'General',
            'general' => 'General'
        ];
        
        // Normalizar categoría a minúsculas para el mapeo
        $categoria_lower = strtolower(trim($categoria));
        $categoria_es = $mapeo_categorias[$categoria_lower] ?? ucfirst($categoria);
        
        return [
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'url' => $url,
            'imagen_url' => $imagen_url,
            'categoria' => $categoria_es,
            'fuente' => $fuente,
            'fecha_publicacion' => $fecha,
            'trending' => isset($item['trending']) ? (int)$item['trending'] : 0
        ];
    }
    
    /**
     * Parsear fecha de Archenews API
     */
    private function parsearFechaArchenews($fecha_string) {
        if (empty($fecha_string)) {
            return date('Y-m-d H:i:s');
        }
        
        try {
            $fecha = new DateTime($fecha_string);
            return $fecha->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return date('Y-m-d H:i:s');
        }
    }
    
    /**
     * Obtener noticias desde la API de Pipedream (fallback)
     */
    private function obtenerNoticiasDesdePipedream($limite = 6) {
        // Verificar caché primero
        $cached_data = $this->obtenerCache();
        if ($cached_data !== null) {
            return array_slice($cached_data, 0, $limite);
        }
        
        // Intentar método 1: URL pública directa
        if (!empty($this->pipedream_api_url) && $this->pipedream_api_url !== 'https://YOUR_WORKFLOW_ID.m.pipedream.net') {
            $data = $this->invocarWorkflowPorURL();
            if ($data !== null) {
                $noticias = $this->procesarNoticiasPipedream($data);
                $this->guardarCache($noticias);
                return array_slice($noticias, 0, $limite);
            }
        }
        
        // Intentar método 2: API REST (si está configurada)
        if (defined('PIPEDREAM_API_KEY') && !empty(PIPEDREAM_API_KEY)) {
            $data = $this->invocarWorkflowPorAPI();
            if ($data !== null) {
                $noticias = $this->procesarNoticiasPipedream($data);
                $this->guardarCache($noticias);
                return array_slice($noticias, 0, $limite);
            }
        }
        
        return [];
    }
    
    /**
     * Invocar workflow usando URL pública directa
     */
    private function invocarWorkflowPorURL() {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $this->pipedream_api_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'Content-Type: application/json'
            ]);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($http_code !== 200 || !$response) {
                error_log("Error obteniendo noticias de Pipedream (URL): HTTP $http_code - $error");
                return null;
            }
            
            $data = json_decode($response, true);
            
            if (!$data || (isset($data['status']) && $data['status'] !== 'success')) {
                error_log("Respuesta inválida de Pipedream API (URL)");
                return null;
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log("Excepción al obtener noticias de Pipedream (URL): " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Invocar workflow usando API REST de Pipedream
     */
    private function invocarWorkflowPorAPI() {
        $api_key = PIPEDREAM_API_KEY;
        $workflow_id = defined('PIPEDREAM_WORKFLOW_ID') ? PIPEDREAM_WORKFLOW_ID : null;
        $project_id = defined('PIPEDREAM_PROJECT_ID') ? PIPEDREAM_PROJECT_ID : null;
        
        if (empty($workflow_id)) {
            error_log("PIPEDREAM_WORKFLOW_ID no está configurado");
            return null;
        }
        
        try {
            // Construir URL según si está en proyecto o no
            if (!empty($project_id)) {
                $url = "https://api.pipedream.com/v1/projects/{$project_id}/workflows/{$workflow_id}/invoke";
            } else {
                $url = "https://api.pipedream.com/v1/workflows/{$workflow_id}/invoke";
            }
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $api_key,
                'Accept: application/json',
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([]));
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            
            if ($http_code !== 200 || !$response) {
                error_log("Error obteniendo noticias de Pipedream (API REST): HTTP $http_code - $error");
                if ($response) {
                    error_log("Respuesta: " . substr($response, 0, 500));
                }
                return null;
            }
            
            $data = json_decode($response, true);
            
            // La respuesta de la API REST puede tener diferentes formatos
            // Si el workflow retorna datos directamente en el body, usarlos
            if (isset($data['data']) && is_array($data['data'])) {
                // Si la respuesta tiene estructura {data: {...}}
                return $data['data'];
            } elseif (isset($data['status']) && $data['status'] === 'success') {
                // Si ya viene en el formato esperado
                return $data;
            } else {
                // Intentar usar la respuesta directamente
                return $data;
            }
            
        } catch (Exception $e) {
            error_log("Excepción al obtener noticias de Pipedream (API REST): " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Procesar noticias de la API de Pipedream y convertirlas al formato esperado
     */
    private function procesarNoticiasPipedream($data) {
        $noticias = [];
        
        if (!isset($data['data']['categories'])) {
            return $noticias;
        }
        
        $categorias_pipedream = $data['data']['categories'];
        
        // Mapeo de categorías en inglés a español
        $mapeo_categorias = [
            'architecture' => 'Arquitectura',
            'remodeling' => 'Remodelación',
            'furniture' => 'Mobiliario',
            'landscaping' => 'Paisajismo',
            'construction' => 'Construcción',
            'uncategorized' => 'General'
        ];
        
        // Recorrer todas las categorías
        foreach ($categorias_pipedream as $categoria_en => $articulos) {
            if (!is_array($articulos)) {
                continue;
            }
            
            $categoria_es = $mapeo_categorias[$categoria_en] ?? $mapeo_categorias['uncategorized'];
            
            foreach ($articulos as $articulo) {
                // Parsear fecha
                $fecha = $this->parsearFechaPipedream($articulo['publicationDate'] ?? '');
                
                $noticia = [
                    'titulo' => $articulo['title'] ?? 'Sin título',
                    'descripcion' => $articulo['description'] ?? '',
                    'url' => $articulo['url'] ?? '',
                    'imagen_url' => null, // Pipedream no incluye imágenes por defecto
                    'categoria' => $categoria_es,
                    'fuente' => $articulo['source'] ?? 'Unknown',
                    'fecha_publicacion' => $fecha,
                    'trending' => 0 // Por defecto no trending, se puede ajustar según lógica
                ];
                
                $noticias[] = $noticia;
            }
        }
        
        // Ordenar por fecha de publicación (más recientes primero)
        usort($noticias, function($a, $b) {
            return strtotime($b['fecha_publicacion']) - strtotime($a['fecha_publicacion']);
        });
        
        return $noticias;
    }
    
    /**
     * Parsear fecha de Pipedream (ISO 8601)
     */
    private function parsearFechaPipedream($fecha_string) {
        if (empty($fecha_string)) {
            return date('Y-m-d H:i:s');
        }
        
        try {
            $fecha = new DateTime($fecha_string);
            return $fecha->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return date('Y-m-d H:i:s');
        }
    }
    
    /**
     * Obtener noticias del caché si aún son válidas
     * @return array|null Array de noticias o null si el caché expiró o no existe
     */
    private function obtenerCache() {
        if (!file_exists($this->cache_file)) {
            return null;
        }
        
        $file_time = filemtime($this->cache_file);
        $now = time();
        $cache_age = $now - $file_time;
        
        // Verificar si el caché expiró (6 horas por defecto)
        if ($cache_age > $this->cache_duration) {
            return null;
        }
        
        $content = file_get_contents($this->cache_file);
        $data = json_decode($content, true);
        
        return $data ?: null;
    }
    
    /**
     * Obtener la edad del caché en segundos
     * @return int|null Edad en segundos o null si no existe
     */
    private function obtenerEdadCache() {
        if (!file_exists($this->cache_file)) {
            return null;
        }
        
        $file_time = filemtime($this->cache_file);
        $now = time();
        
        return $now - $file_time;
    }
    
    /**
     * Actualizar el caché en segundo plano si está cerca de expirar
     * Esto asegura que las noticias se actualicen automáticamente
     * 
     * El sistema funciona así:
     * 1. Si el caché tiene menos de 4.8 horas (80% de 6 horas), se usa el caché existente
     * 2. Si el caché tiene más de 4.8 horas pero menos de 6 horas, se intenta actualizar en segundo plano
     * 3. Si el caché tiene más de 6 horas, se actualiza inmediatamente (síncrono)
     * 
     * Esto garantiza que las noticias se actualicen automáticamente cada 4-6 horas
     */
    private function actualizarCacheEnSegundoPlano() {
        $cache_age = $this->obtenerEdadCache();
        
        if ($cache_age === null) {
            return; // No hay caché, se actualizará en la siguiente petición
        }
        
        // Si el caché tiene más del 80% de su vida útil (4.8 horas de 6), actualizar
        if ($cache_age > ($this->cache_duration * 0.8)) {
            // Si está muy cerca de expirar (más del 95%), actualizar de forma síncrona
            if ($cache_age > ($this->cache_duration * 0.95)) {
                // Actualización síncrona (bloquea pero asegura que se actualice)
                $this->forzarActualizacionCache();
            } else {
                // Actualización asíncrona (no bloquea la respuesta)
                $this->actualizarCacheAsincrono();
            }
        }
    }
    
    /**
     * Forzar actualización del caché de forma síncrona
     * Se usa cuando el caché está muy cerca de expirar
     */
    private function forzarActualizacionCache() {
        try {
            // Limpiar caché para forzar nueva actualización
            if (file_exists($this->cache_file)) {
                unlink($this->cache_file);
            }
            
            // Obtener nuevas noticias (esto actualizará el caché)
            // Usar un límite mayor para tener más noticias en caché
            $this->obtenerNoticiasDesdeArchenews(20);
            
            error_log("Caché de noticias de Archenews actualizado forzosamente");
        } catch (Exception $e) {
            error_log("Error al forzar actualización de caché: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar el caché de forma asíncrona (no bloquea la respuesta al usuario)
     */
    private function actualizarCacheAsincrono() {
        // En Windows, usar start /B para ejecutar en segundo plano
        // En Linux/Unix, usar & para ejecutar en segundo plano
        $script_path = __DIR__ . '/../scripts/actualizar_noticias_archenews.php';
        
        // Crear script de actualización si no existe
        if (!file_exists($script_path)) {
            $this->crearScriptActualizacion($script_path);
        }
        
        // Ejecutar en segundo plano (no bloquea)
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            $command = "start /B php \"$script_path\" > NUL 2>&1";
            pclose(popen($command, 'r'));
        } else {
            // Linux/Unix
            $command = "php \"$script_path\" > /dev/null 2>&1 &";
            exec($command);
        }
    }
    
    /**
     * Crear script de actualización de noticias
     */
    private function crearScriptActualizacion($script_path) {
        $script_content = '<?php
/**
 * Script para actualizar noticias de Archenews en segundo plano
 * Este script se ejecuta automáticamente cuando el caché está cerca de expirar
 */

require_once __DIR__ . "/../modelo/conexion.php";
require_once __DIR__ . "/../includes/obtener_noticias_dinamicas.php";

try {
    $noticias_dinamicas = new NoticiasDinamicas();
    // Forzar actualización limpiando el caché primero
    $noticias_dinamicas->limpiarCache();
    // Obtener noticias (esto actualizará el caché)
    $noticias_dinamicas->obtenerNoticiasParaMostrar(20);
    error_log("Noticias de Archenews actualizadas exitosamente");
} catch (Exception $e) {
    error_log("Error al actualizar noticias de Archenews: " . $e->getMessage());
}
';
        
        $script_dir = dirname($script_path);
        if (!file_exists($script_dir)) {
            mkdir($script_dir, 0755, true);
        }
        
        file_put_contents($script_path, $script_content);
    }
    
    /**
     * Guardar noticias en caché
     */
    private function guardarCache($noticias) {
        file_put_contents($this->cache_file, json_encode($noticias, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    
    /**
     * Obtener noticias de ejemplo en caso de error
     */
    private function obtenerNoticiasEjemplo() {
        return [
            [
                'titulo' => 'Tendencias 2025: Minimalismo Sostenible en Hogares',
                'descripcion' => 'Descubre cómo el diseño minimalista se combina con materiales eco-friendly para crear espacios únicos y responsables con el medio ambiente.',
                'url' => 'https://www.archdaily.com/tag/sustainable-design',
                'imagen_url' => null,
                'categoria' => 'Interiorismo',
                'fuente' => 'ArchDaily',
                'fecha_publicacion' => date('Y-m-d H:i:s'),
                'trending' => 1
            ],
            [
                'titulo' => 'Jardines Verticales: La Revolución Verde Urbana',
                'descripcion' => 'Los jardines verticales están transformando las ciudades, creando pulmones verdes en espacios reducidos y mejorando la calidad del aire.',
                'url' => 'https://www.landscapearchitecturemagazine.org/category/urban-design/',
                'imagen_url' => null,
                'categoria' => 'Paisajismo',
                'fuente' => 'Landscape Architecture Magazine',
                'fecha_publicacion' => date('Y-m-d H:i:s'),
                'trending' => 0
            ],
            [
                'titulo' => 'Arquitectura Bioclimática: Diseño Inteligente para el Futuro',
                'descripcion' => 'Exploramos cómo la arquitectura bioclimática está revolucionando el diseño de edificios, optimizando el consumo energético y el confort.',
                'url' => 'https://www.archdaily.com/tag/bioclimatic-architecture',
                'imagen_url' => null,
                'categoria' => 'Arquitectura',
                'fuente' => 'ArchDaily',
                'fecha_publicacion' => date('Y-m-d H:i:s'),
                'trending' => 1
            ],
            [
                'titulo' => 'Mobiliario Modular: Flexibilidad y Estilo en un Solo Diseño',
                'descripcion' => 'Los muebles modulares están ganando popularidad por su versatilidad y capacidad de adaptarse a diferentes espacios y necesidades.',
                'url' => 'https://www.dezeen.com/tag/modular-furniture/',
                'imagen_url' => null,
                'categoria' => 'Mobiliario',
                'fuente' => 'Dezeen',
                'fecha_publicacion' => date('Y-m-d H:i:s'),
                'trending' => 0
            ],
            [
                'titulo' => 'Diseño de Locales: Experiencias que Venden',
                'descripcion' => 'Cómo el diseño de interiores puede influir en el comportamiento del cliente y aumentar las ventas en espacios comerciales.',
                'url' => 'https://www.retaildesignblog.net/category/commercial-interior-design/',
                'imagen_url' => null,
                'categoria' => 'Locales Comerciales',
                'fuente' => 'Retail Design Blog',
                'fecha_publicacion' => date('Y-m-d H:i:s'),
                'trending' => 0
            ],
            [
                'titulo' => 'Smart Homes: La Casa del Futuro es Hoy',
                'descripcion' => 'La domótica está transformando nuestros hogares, ofreciendo comodidad, seguridad y eficiencia energética como nunca antes.',
                'url' => 'https://www.archdaily.com/tag/smart-home',
                'imagen_url' => null,
                'categoria' => 'Tecnología',
                'fuente' => 'ArchDaily',
                'fecha_publicacion' => date('Y-m-d H:i:s'),
                'trending' => 1
            ]
        ];
    }
    
    /**
     * Obtener icono para la categoría
     */
    public function obtenerIconoCategoria($categoria) {
        $iconos = [
            'Interiorismo' => 'fas fa-home',
            'Paisajismo' => 'fas fa-seedling',
            'Arquitectura' => 'fas fa-building',
            'Mobiliario' => 'fas fa-couch',
            'Locales Comerciales' => 'fas fa-store',
            'Tecnología' => 'fas fa-lightbulb',
            'Construcción' => 'fas fa-hammer',
            'Remodelación' => 'fas fa-tools',
            'General' => 'fas fa-newspaper',
            'Diseño' => 'fas fa-palette'
        ];
        
        return $iconos[$categoria] ?? 'fas fa-newspaper';
    }
    
    /**
     * Formatear fecha para mostrar
     */
    public function formatearFecha($fecha) {
        $fecha_obj = new DateTime($fecha);
        $ahora = new DateTime();
        $diferencia = $ahora->diff($fecha_obj);
        
        if ($diferencia->days == 0) {
            return 'Hoy';
        } elseif ($diferencia->days == 1) {
            return 'Ayer';
        } elseif ($diferencia->days < 7) {
            return 'Hace ' . $diferencia->days . ' días';
        } else {
            return $fecha_obj->format('d M Y');
        }
    }
    
    /**
     * Generar HTML para una noticia
     */
    public function generarHTMLNoticia($noticia) {
        $icono = $this->obtenerIconoCategoria($noticia['categoria']);
        $fecha_formateada = $this->formatearFecha($noticia['fecha_publicacion']);
        $trending_badge = $noticia['trending'] ? '<span class="trending-badge">Trending</span>' : '';
        
        // Manejar imagen
        $imagen_html = '';
        if ($noticia['imagen_url'] && filter_var($noticia['imagen_url'], FILTER_VALIDATE_URL)) {
            $imagen_html = '<img src="' . htmlspecialchars($noticia['imagen_url']) . '" alt="' . htmlspecialchars($noticia['titulo']) . '" style="width: 100%; height: 100%; object-fit: cover;">';
        } else {
            $imagen_html = '<i class="' . $icono . '"></i>';
        }
        
        return '
        <div class="news-card">
            <div class="news-image">
                ' . $imagen_html . '
                <div class="news-category">' . htmlspecialchars($noticia['categoria']) . '</div>
            </div>
            <div class="news-content">
                <h3 class="news-title">' . htmlspecialchars($noticia['titulo']) . ' ' . $trending_badge . '</h3>
                <p class="news-excerpt">' . htmlspecialchars($noticia['descripcion']) . '</p>
                <div class="news-meta">
                    <div class="news-date">
                        <i class="fas fa-calendar-alt"></i>
                        ' . $fecha_formateada . '
                    </div>
                    <a href="' . htmlspecialchars($noticia['url']) . '" target="_blank" class="read-more">Leer más</a>
                </div>
            </div>
        </div>';
    }
    
    /**
     * Generar HTML completo para todas las noticias
     */
    public function generarHTMLCompleto($limite = 6) {
        $noticias = $this->obtenerNoticiasParaMostrar($limite);
        $html = '';
        
        foreach ($noticias as $noticia) {
            $html .= $this->generarHTMLNoticia($noticia);
        }
        
        return $html;
    }
    
    /**
     * Limpiar el caché de noticias (útil para forzar actualización)
     */
    public function limpiarCache() {
        if (file_exists($this->cache_file)) {
            unlink($this->cache_file);
            return true;
        }
        return false;
    }
}
?>


