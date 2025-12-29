<?php
// Verificar si existe el archivo de configuración de producción
if (file_exists(__DIR__ . '/../config_produccion.php')) {
    require_once(__DIR__ . '/../config_produccion.php');
}

// Si PRODUCCION está definido y es true, usar credenciales de producción
// Si PRODUCCION es false o no está definido, usar credenciales locales
$isProd = (getenv('PRODUCCION') === 'true') || (defined('PRODUCCION') && PRODUCCION);
if ($isProd) {
    $host = getenv('DB_HOST') ?: (defined('DB_HOST') ? DB_HOST : 'localhost');
    $usuario = getenv('DB_USER') ?: (defined('DB_USER') ? DB_USER : 'root');
    $nombrebd = getenv('DB_NAME') ?: (defined('DB_NAME') ? DB_NAME : 'pedido');
    $contrasena = getenv('DB_PASS') ?: (defined('DB_PASS') ? DB_PASS : '');
} else {
    $host = 'localhost';
    $usuario = 'root';
    $nombrebd = 'pedido';
    $contrasena = '';
}

try {
    // Para InfinityFree, forzar conexión TCP/IP especificando el puerto
    // Si el host contiene un punto (.), es un hostname remoto, usar puerto 3306
    if (strpos($host, '.') !== false || $host !== 'localhost') {
        $dsn = "mysql:host=$host;port=3306;dbname=$nombrebd;charset=utf8mb4";
    } else {
        $dsn = "mysql:host=$host;dbname=$nombrebd;charset=utf8mb4";
    }
    $bd = new PDO($dsn, $usuario, $contrasena);
    $bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $bd->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Hacer disponible globalmente
    $GLOBALS['bd'] = $bd;
} catch(Exception $e) {
    // En producción, no mostrar errores de BD directamente
    if ($isProd) {
        error_log('Error de conexión a BD: ' . $e->getMessage());
        die('Error de conexión a la base de datos. Por favor, contacte al administrador.');
    } else {
        echo 'Error de conexión: ' . $e->getMessage();
    }
}
