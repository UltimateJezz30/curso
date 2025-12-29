<?php
/**
 * Script para configurar el cron job automático
 * Este script debe ejecutarse una vez para configurar la tarea programada
 */

// Configuración del cron job para ejecutar a las 6:00 AM hora de Venezuela
$cron_command = "0 6 * * * /usr/bin/php " . realpath(__DIR__ . '/obtener_noticias.php') . " >> " . realpath(__DIR__ . '/../logs/noticias.log') . " 2>&1";

echo "=== CONFIGURACIÓN DE CRON JOB PARA NOTICIAS ===\n\n";
echo "Para configurar la actualización automática de noticias, ejecuta el siguiente comando:\n\n";
echo "crontab -e\n\n";
echo "Y agrega esta línea al final del archivo:\n\n";
echo $cron_command . "\n\n";
echo "Esto ejecutará el script diariamente a las 6:00 AM hora de Venezuela.\n\n";

// Crear directorio de logs si no existe
$logs_dir = __DIR__ . '/../logs';
if (!is_dir($logs_dir)) {
    mkdir($logs_dir, 0755, true);
    echo "Directorio de logs creado: $logs_dir\n";
}

// Crear archivo de configuración para el cron
$cron_config = "# Cron job para actualización automática de noticias EAC\n";
$cron_config .= "# Ejecuta diariamente a las 6:00 AM hora de Venezuela\n";
$cron_config .= $cron_command . "\n\n";
$cron_config .= "# Para verificar que funciona, puedes ejecutar manualmente:\n";
$cron_config .= "# php " . realpath(__DIR__ . '/obtener_noticias.php') . "\n";

file_put_contents(__DIR__ . '/cron_config.txt', $cron_config);

echo "Archivo de configuración creado: " . realpath(__DIR__ . '/cron_config.txt') . "\n";
echo "Puedes copiar el contenido de este archivo a tu crontab.\n\n";

// Verificar que el script principal existe
if (file_exists(__DIR__ . '/obtener_noticias.php')) {
    echo "✓ Script principal encontrado\n";
} else {
    echo "✗ Error: Script principal no encontrado\n";
}

// Verificar permisos
if (is_writable(__DIR__ . '/../logs/')) {
    echo "✓ Permisos de escritura en logs OK\n";
} else {
    echo "✗ Advertencia: Verifica permisos de escritura en el directorio logs\n";
}

echo "\n=== INSTRUCCIONES ADICIONALES ===\n";
echo "1. Configura tu API key de NewsAPI en la tabla 'fuentes_noticias'\n";
echo "2. Ejecuta el script SQL para crear las tablas necesarias\n";
echo "3. Prueba el script manualmente: php scripts/obtener_noticias.php\n";
echo "4. Configura el cron job con el comando mostrado arriba\n";
echo "5. Verifica los logs en: logs/noticias.log\n\n";

echo "=== CONFIGURACIÓN COMPLETADA ===\n";
?>

