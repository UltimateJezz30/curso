<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Verificación de Configuración</title>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;} .error{color:red;} .warning{color:orange;} ul{line-height:1.8;}</style></head><body>";
echo "<h1>🔍 Verificación de Configuración para Producción</h1>";

$errores = [];
$advertencias = [];
$ok = [];

if (file_exists('config_produccion.php')) {
    require_once 'config_produccion.php';
    $ok[] = "✓ Archivo config_produccion.php existe";

    if (defined('PRODUCCION')) {
        if (PRODUCCION) {
            $ok[] = "✓ Modo PRODUCCIÓN activado";

            if (defined('DOMINIO_BASE') && strpos(DOMINIO_BASE, 'localhost') === false) {
                $ok[] = "✓ Dominio configurado: " . DOMINIO_BASE;
            } else {
                $errores[] = "✗ Dominio aún apunta a localhost en modo producción";
            }
        } else {
            $advertencias[] = "⚠ Modo DESARROLLO (PRODUCCION = false). Cambia a true para producción.";
        }
    }
} else {
    $advertencias[] = "⚠ Archivo config_produccion.php no existe (se usará configuración por defecto)";
}

if (file_exists('modelo/conexion.php')) {
    try {
        require_once 'modelo/conexion.php';
        if (isset($bd) && $bd instanceof PDO) {
            $ok[] = "✓ Conexión a base de datos exitosa";

            $tablas_requeridas = ['usuario', 'factura', 'solicitud', 'agenda', 'servicios', 'tasa'];
            foreach ($tablas_requeridas as $tabla) {
                try {
                    $stmt = $bd->query("SELECT COUNT(*) FROM $tabla LIMIT 1");
                    $ok[] = "✓ Tabla '$tabla' existe";
                } catch (Exception $e) {
                    $errores[] = "✗ Tabla '$tabla' no existe o no es accesible";
                }
            }
        } else {
            $errores[] = "✗ No se pudo establecer conexión a la base de datos";
        }
    } catch (Exception $e) {
        $errores[] = "✗ Error de conexión: " . $e->getMessage();
    }
} else {
    $errores[] = "✗ Archivo modelo/conexion.php no encontrado";
}

$archivos_oauth = [
    'dashboard/oauth_config.php',
    'dashboard/oauth_callback.php',
    'dashboard/oauth_callback_google.php'
];

foreach ($archivos_oauth as $archivo) {
    if (file_exists($archivo)) {
        $ok[] = "✓ Archivo $archivo existe";
    } else {
        $errores[] = "✗ Archivo $archivo no encontrado";
    }
}

$directorios = ['css', 'js', 'img', 'vendor', 'factura', 'dashboard', 'modelo'];
foreach ($directorios as $dir) {
    if (is_dir($dir)) {
        $ok[] = "✓ Directorio $dir/ existe";
    } else {
        $advertencias[] = "⚠ Directorio $dir/ no encontrado";
    }
}

if (file_exists('.htaccess')) {
    $ok[] = "✓ Archivo .htaccess existe";
} else {
    $advertencias[] = "⚠ Archivo .htaccess no existe (recomendado para seguridad)";
}

$carpetas_escritura = ['img/perfiles'];
foreach ($carpetas_escritura as $carpeta) {
    if (is_dir($carpeta)) {
        if (is_writable($carpeta)) {
            $ok[] = "✓ Carpeta $carpeta/ tiene permisos de escritura";
        } else {
            $advertencias[] = "⚠ Carpeta $carpeta/ necesita permisos de escritura";
        }
    }
}

echo "<h2>Resultados:</h2>";
echo "<ul>";

foreach ($ok as $item) {
    echo "<li class='ok'>$item</li>";
}

foreach ($advertencias as $item) {
    echo "<li class='warning'>$item</li>";
}

foreach ($errores as $item) {
    echo "<li class='error'>$item</li>";
}

echo "</ul>";

if (empty($errores)) {
    echo "<h2 style='color:green;'>✅ La configuración parece correcta para producción</h2>";
} else {
    echo "<h2 style='color:red;'>❌ Hay errores que deben corregirse antes de subir</h2>";
}

echo "<hr>";
echo "<h3>Próximos pasos:</h3>";
echo "<ol>";
echo "<li>Configura <strong>config_produccion.php</strong> con tu dominio real</li>";
echo "<li>Actualiza las credenciales de base de datos</li>";
echo "<li>Configura OAuth en Google Cloud Console y Azure Portal</li>";
echo "<li>Exporta la base de datos desde phpMyAdmin local</li>";
echo "<li>Sube todos los archivos al servidor vía FTP/cPanel</li>";
echo "<li>Importa la base de datos en el servidor</li>";
echo "<li>Verifica que todo funcione correctamente</li>";
echo "</ol>";

echo "<p><em>Lee <strong>GUIA_PRODUCCION.md</strong> para instrucciones detalladas.</em></p>";
echo "</body></html>";
?>
