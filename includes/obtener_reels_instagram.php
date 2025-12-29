<?php

require_once "modelo/conexion.php";

class InstagramReels {
    private $bd;
    private $instagram_username = 'esp.arquitectonicos_cc';
    
    public function __construct() {
        // Obtener conexión de BD, si no está disponible usar null
        $this->bd = isset($GLOBALS['bd']) ? $GLOBALS['bd'] : null;
    }

    public function obtenerReels($limite = 6) {
        $reels_db = $this->obtenerReelsDesdeBD($limite);
        if (!empty($reels_db)) {
            return $reels_db;
        }

        $reels_api = $this->obtenerReelsDesdeAPI();
        if (!empty($reels_api)) {
            return $reels_api;
        }

        return $this->obtenerReelsConfigurados();
    }

    private function obtenerReelsDesdeBD($limite) {
        if ($this->bd === null) {
            return [];
        }
        
        try {
            $stmt = $this->bd->query("SHOW TABLES LIKE 'instagram_reels'");
            if ($stmt->rowCount() == 0) {
                return [];
            }
            
            $query = "SELECT * FROM instagram_reels 
                     WHERE activo = 1 
                     ORDER BY fecha_publicacion DESC 
                     LIMIT ?";
            
            $stmt = $this->bd->prepare($query);
            $stmt->execute([$limite]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function obtenerReelsDesdeAPI() {

        if (!defined('INSTAGRAM_ACCESS_TOKEN') || !defined('INSTAGRAM_USER_ID')) {
            return [];
        }
        
        try {
            $url = "https://graph.instagram.com/" . INSTAGRAM_USER_ID . "/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink,timestamp&access_token=" . INSTAGRAM_ACCESS_TOKEN . "&limit=12";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200) {
                $data = json_decode($response, true);
                $reels = [];
                
                if (isset($data['data'])) {
                    foreach ($data['data'] as $media) {
                        if (in_array($media['media_type'], ['VIDEO', 'REELS'])) {
                            $reels[] = [
                                'id' => $media['id'],
                                'url_video' => $media['media_url'] ?? null,
                                'url_thumbnail' => $media['thumbnail_url'] ?? $media['media_url'] ?? null,
                                'permalink' => $media['permalink'],
                                'caption' => $media['caption'] ?? '',
                                'fecha_publicacion' => isset($media['timestamp']) ? date('Y-m-d H:i:s', strtotime($media['timestamp'])) : date('Y-m-d H:i:s'),
                                'tipo' => 'api'
                            ];
                        }
                    }
                }
                
                return $reels;
            }
            
        } catch (Exception $e) {
            error_log('Error obteniendo reels de Instagram API: ' . $e->getMessage());
        }
        
        return [];
    }

    private function obtenerReelsConfigurados() {
        if ($this->bd === null) {
            return null;
        }

        try {
            $stmt = $this->bd->query("SHOW TABLES LIKE 'config_instagram_reels'");
            if ($stmt->rowCount() > 0) {
                $query = "SELECT * FROM config_instagram_reels WHERE activo = 1 ORDER BY orden ASC LIMIT 6";
                $stmt = $this->bd->query($query);
                $reels = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($reels)) {
                    return $reels;
                }
            }
        } catch (Exception $e) {

        }

        return null;
    }

    public function generarHTMLReels($reels = null) {
        $html = '';

        $servicios = [
            ['icono' => 'fas fa-pencil-ruler', 'titulo' => 'Construcción', 'descripcion' => 'Ejecutamos con precisión cada detalle de tu obra.'],
            ['icono' => 'fas fa-tools', 'titulo' => 'Asesoramiento', 'descripcion' => 'Te guiamos en cada paso del proceso.'],
            ['icono' => 'fas fa-lightbulb', 'titulo' => 'Diseño Arquitectónico', 'descripcion' => 'Planos y renders de alta calidad para tus proyectos.']
        ];

        $video_files_izq = ['https://i.imgur.com/7INNMN4.mp4', 'https://i.imgur.com/WPyKZwo.mp4', 'https://i.imgur.com/SIq5753.mp4'];
        $video_files_der = ['https://i.imgur.com/HiTCbGy.mp4', 'https://i.imgur.com/kGIhJQF.mp4', 'https://i.imgur.com/C0BhHFr.mp4'];

        if (!empty($reels) && isset($reels[0]['url_video'])) {

            for ($i = 0; $i < 3; $i++) {
                if ($i >= count($servicios)) break;
                $servicio = $servicios[$i];
                $reel_izq = $reels[$i * 2] ?? null;
                $video_izq = $reel_izq ? ($reel_izq['url_video'] ?? $reel_izq['url_thumbnail'] ?? '') : ($video_files_izq[$i] ?? $video_files_izq[0]);
                $reel_der = $reels[($i * 2) + 1] ?? null;
                $video_der = $reel_der ? ($reel_der['url_video'] ?? $reel_der['url_thumbnail'] ?? '') : ($video_files_der[$i] ?? $video_files_der[0]);
                $is_reel6 = (strpos($video_der, 'C0BhHFr') !== false);
                $video_der_attrs = $is_reel6 ? 'autoplay muted' : 'autoplay muted loop';
                $video_der_class = $is_reel6 ? ' reel6-video' : '';
                
                $html .= '
                <div class="video-service-wrapper reveal">
                    <video src="' . htmlspecialchars($video_izq) . '" autoplay muted loop class="reveal"></video>
                    <div class="service zoom-card">
                        <i class="' . $servicio['icono'] . '"></i>
                        <div class="textBox">
                            <h3 class="head">' . htmlspecialchars($servicio['titulo']) . '</h3>
                            <p class="text">' . htmlspecialchars($servicio['descripcion']) . '</p>
                        </div>
                    </div>
                    <video src="' . htmlspecialchars($video_der) . '" ' . $video_der_attrs . ' class="' . trim($video_der_class) . ' reveal" data-reel6="' . ($is_reel6 ? 'true' : 'false') . '"></video>
                </div>';
            }
        } else {

            foreach ($servicios as $index => $servicio) {
                $video_izq = $video_files_izq[$index] ?? $video_files_izq[0];
                $video_der = $video_files_der[$index] ?? $video_files_der[0];
                $is_reel6 = (strpos($video_der, 'C0BhHFr') !== false);
                $video_der_attrs = $is_reel6 ? 'autoplay muted' : 'autoplay muted loop';
                $video_der_class = $is_reel6 ? ' reel6-video' : '';
                
                $html .= '
                <div class="video-service-wrapper reveal">
                    <video src="' . htmlspecialchars($video_izq) . '" autoplay muted loop class="reveal"></video>
                    <div class="service zoom-card">
                        <i class="' . $servicio['icono'] . '"></i>
                        <div class="textBox">
                            <h3 class="head">' . htmlspecialchars($servicio['titulo']) . '</h3>
                            <p class="text">' . htmlspecialchars($servicio['descripcion']) . '</p>
                        </div>
                    </div>
                    <video src="' . htmlspecialchars($video_der) . '" ' . $video_der_attrs . ' class="' . trim($video_der_class) . ' reveal" data-reel6="' . ($is_reel6 ? 'true' : 'false') . '"></video>
                </div>';
            }
        }
        
        return $html;
    }

    public function obtenerVideoURLDesdePermalink($permalink) {
        try {

            $oembed_url = 'https://api.instagram.com/oembed?url=' . urlencode($permalink);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $oembed_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200) {
                $data = json_decode($response, true);

                return $data['thumbnail_url'] ?? null;
            }
            
        } catch (Exception $e) {
            error_log('Error obteniendo video desde permalink: ' . $e->getMessage());
        }
        
        return null;
    }
}

?>
