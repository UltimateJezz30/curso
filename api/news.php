<?php
// /api/news.php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$SOURCES = [
  "https://www.archdaily.com/architecture-news",
  "https://www.architecturalrecord.com",
  "https://www.archpaper.com",
  "https://www.baunetz.de",
  "https://www.architecturaldigest.com",
  "https://frameweb.com/?modus=homepage",
  "https://metropolismag.com",
  "https://www.designboom.com/architecture/wallmakers-suspended-bridge-house-thatched-scales-parabolic-facade-india-10-30-2025",
  "https://www.dwell.com",
  "https://interiordesign.net/projects/striking-modular-home-designs",
  "https://studioanyo.com/modular-architecture",
  "https://www.houzz.es/ideabooks"
];

// Config
$CACHE_FILE = __DIR__ . "/../cache/news.json";
$CACHE_TTL_SECONDS = 3 * 60 * 60; // 3h
$MAX_PER_SOURCE = 10;             // límite por sitio

// Utilidades
function domain_of(string $url): string {
  $h = parse_url($url, PHP_URL_HOST) ?? '';
  return preg_replace('/^www\./', '', strtolower($h));
}

function http_get(string $url): ?string {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 18,
    CURLOPT_USERAGENT => 'ArquiNewsBot/1.0 (+https://example.com)',
    CURLOPT_ENCODING => 'gzip,deflate',
    CURLOPT_SSL_VERIFYPEER => true,
  ]);
  $html = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($html === false || $code >= 400) return null;
  return $html;
}

function extract_meta(array $html_and_url): ?array {
  [$html, $url] = $html_and_url;
  libxml_use_internal_errors(true);
  $dom = new DOMDocument();
  if (!$dom->loadHTML($html)) return null;
  $xp = new DOMXPath($dom);

  // Helpers
  $meta = function($prop, $attr='property') use ($xp) {
    $n = $xp->query("//meta[@$attr='$prop']/@content");
    return ($n && $n->length) ? trim($n->item(0)->nodeValue) : null;
  };
  $firstText = function($query) use ($xp) {
    $n = $xp->query($query);
    return ($n && $n->length) ? trim($n->item(0)->textContent) : null;
  };

  $title = $meta('og:title') ?: $firstText('//title');
  $desc  = $meta('og:description') ?: $meta('description','name') ?: '';
  $img   = $meta('og:image') ?: $meta('twitter:image','name') ?: '';
  $date  = $meta('article:published_time') ?: $meta('og:updated_time') ?: '';

  // Fallback de fecha
  if (!$date) {
    $d2 = $xp->query("//time[@datetime]/@datetime");
    if ($d2 && $d2->length) $date = trim($d2->item(0)->nodeValue);
  }

  // Normaliza fecha
  $ts = strtotime($date ?: 'now');
  $iso = date('c', $ts);

  // Categoría heurística
  $u = strtolower($url);
  $map = [
    'interior'  => 'Interiorismo',
    'paisaj'    => 'Paisajismo',
    'landscap'  => 'Paisajismo',
    'furniture' => 'Mobiliario',
    'mobili'    => 'Mobiliario',
    'commercial'=> 'Arquitectura Comercial',
    'retail'    => 'Arquitectura Comercial',
    'modular'   => 'Arquitectura Modular',
    'prefab'    => 'Arquitectura Modular',
    'project'   => 'Proyectos Arquitectónicos',
    'architecture' => 'Arquitectura',
  ];
  $category = 'Arquitectura';
  foreach ($map as $needle => $cat) {
    if (strpos($u, $needle) !== false) { $category = $cat; break; }
  }

  $article = [
    'id'       => substr(hash('sha256', $url), 0, 16),
    'source'   => domain_of($url),
    'url'      => $url,
    'title'    => $title ?: '(Sin título)',
    'excerpt'  => $desc,
    'image'    => $img,
    'date'     => $iso,
    'category' => $category,
  ];
  return $article;
}

function extract_article_links(string $source_url, int $limit): array {
  // Para páginas índice: busca enlaces a artículos
  $html = http_get($source_url);
  if (!$html) return [];
  libxml_use_internal_errors(true);
  $dom = new DOMDocument();
  if (!$dom->loadHTML($html)) return [];
  $xp = new DOMXPath($dom);

  // Estrategia: coger todos los <a> con og:type=article o patrones comunes
  $hrefs = [];
  foreach ($xp->query('//a[@href]') as $a) {
    $href = $a->getAttribute('href');
    if (preg_match('#^https?://#i', $href) !== 1) {
      // Hacer absoluto
      $base = parse_url($source_url);
      $scheme = $base['scheme'] ?? 'https';
      $host   = $base['host'] ?? '';
      if (strpos($href, '/') === 0) $href = "$scheme://$host$href";
      else $href = "$scheme://$host/" . ltrim($href, '/');
    }
    // Heurística para evitar navegación irrelevante
    if (preg_match('#/(20\d{2}|news|project|architecture|article|stories|magazine|projects?)/#i', $href)) {
      $hrefs[$href] = true;
    }
  }
  $links = array_slice(array_keys($hrefs), 0, $limit);
  return $links;
}

// Manejo de errores
function sendJsonResponse($data, $statusCode = 200) {
  http_response_code($statusCode);
  header('Content-Type: application/json; charset=UTF-8');
  header('Access-Control-Allow-Origin: *');
  header('Access-Control-Allow-Methods: GET, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type');
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

try {
  // 1) Cache válido
  $force = isset($_GET['refresh']);
  if (is_file($CACHE_FILE) && (time() - filemtime($CACHE_FILE) < $CACHE_TTL_SECONDS) && !$force) {
    $cached = file_get_contents($CACHE_FILE);
    if ($cached !== false) {
      echo $cached;
      exit;
    }
  }

  // 2) Recolecta artículos
  $all = [];
  $max_time = 30; // máximo 30 segundos para evitar timeouts
  $start_time = time();
  
  foreach ($SOURCES as $src) {
    if ((time() - $start_time) > $max_time) break; // Evitar timeout
    
    try {
      $links = extract_article_links($src, $MAX_PER_SOURCE);
      if (empty($links)) {
        // Si es un link a artículo individual, úsalo directo
        if (preg_match('#^https?://#', $src)) $links = [$src];
      }
      
      foreach ($links as $link) {
        if ((time() - $start_time) > $max_time) break; // Evitar timeout
        
        $html = http_get($link);
        if (!$html) continue;
        $art = extract_meta([$html, $link]);
        if ($art) $all[$art['id']] = $art;
        // Pequeño respiro para no golpear sitios
        usleep(180000);
      }
    } catch (Exception $e) {
      // Continuar con la siguiente fuente si hay error
      error_log("Error procesando fuente $src: " . $e->getMessage());
      continue;
    }
  }

  // Si no hay artículos nuevos pero hay caché, usar caché
  if (empty($all) && is_file($CACHE_FILE)) {
    $cached = file_get_contents($CACHE_FILE);
    if ($cached !== false) {
      echo $cached;
      exit;
    }
  }

  // 3) Ordena por fecha
  $articles = array_values($all);
  usort($articles, fn($a,$b) => strcmp($b['date'], $a['date']));

  // 4) Recorta y guarda
  $out = [
    'updated_at' => date('c'),
    'count' => count($articles),
    'articles' => $articles
  ];

  if (!is_dir(dirname($CACHE_FILE))) {
    @mkdir(dirname($CACHE_FILE), 0775, true);
  }
  
  if (is_dir(dirname($CACHE_FILE))) {
    @file_put_contents($CACHE_FILE, json_encode($out, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));
  }

  sendJsonResponse($out);
  
} catch (Exception $e) {
  // Si hay error, intentar devolver caché si existe
  if (is_file($CACHE_FILE)) {
    $cached = @file_get_contents($CACHE_FILE);
    if ($cached !== false) {
      echo $cached;
      exit;
    }
  }
  
  // Si no hay caché, devolver error
  sendJsonResponse([
    'updated_at' => date('c'),
    'count' => 0,
    'articles' => [],
    'error' => 'Error al obtener noticias: ' . $e->getMessage()
  ], 500);
}

