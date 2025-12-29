<?php
// Configuración
$outputFile = __DIR__ . '/esjs-dolar-api-main/datos/ve/v1/dolares/index.json';
$logFile = __DIR__ . '/actualizacion_tasas.log';

// Función para escribir en el log
function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

// Función para obtener las tasas del BCV
function obtenerTasasBCV() {
    $urls = [
        'https://pydolarvenezuela-api.vercel.app/api/v1/dollar/bcv',  // Primera opción: API directa del BCV
        'https://api.exchangerate-api.com/v4/latest/USD',             // Segunda opción: Exchange Rate API
        'https://s3.amazonaws.com/dolartoday/data.json'               // Tercera opción: DolarToday
    ];

    $tasas = ['usd' => null, 'eur' => null];

    foreach ($urls as $url) {
        try {
            writeLog("Intentando obtener tasa desde: " . $url);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response && $httpCode == 200) {
                $data = json_decode($response, true);

                // API de BCV directa
                if (isset($data['price'])) {
                    $tasas['usd'] = floatval($data['price']);
                    $tasas['eur'] = $tasas['usd'] * 1.098; // Tasa EUR/USD aproximada
                    return $tasas;
                }
                
                // Exchange Rate API
                if (isset($data['rates']['VES'])) {
                    $tasas['usd'] = floatval($data['rates']['VES']);
                    $tasas['eur'] = $tasas['usd'] * 1.098;
                    return $tasas;
                }
                
                // DolarToday
                if (isset($data['USD']['transferencia'])) {
                    $tasas['usd'] = floatval($data['USD']['transferencia']);
                    $tasas['eur'] = $tasas['usd'] * 1.098;
                    return $tasas;
                }
            }
        } catch (Exception $e) {
            writeLog("Error al consultar $url: " . $e->getMessage());
            continue;
        }
    }
    
    return null;
}

try {
    require_once('modelo/conexion.php');
    
    // Obtener las tasas actuales
    $tasas = obtenerTasasBCV();
    
    if ($tasas === null) {
        writeLog("No se pudo obtener las tasas de ninguna fuente");
        exit(1);
    }

    // Actualizar las tasas en la base de datos
    $query_update_usd = "UPDATE tasa SET BCV = ?, fecha = CURRENT_DATE() WHERE id_tasa = 'BCVdolar1'";
    $stmt_update_usd = $bd->prepare($query_update_usd);
    $stmt_update_usd->execute([$tasas['usd']]);

    $query_update_eur = "UPDATE tasa SET BCV = ?, fecha = CURRENT_DATE() WHERE id_tasa = 'BCVeuro1'";
    $stmt_update_eur = $bd->prepare($query_update_eur);
    $stmt_update_eur->execute([$tasas['eur']]);

    writeLog("Tasas actualizadas exitosamente - USD: " . $tasas['usd'] . ", EUR: " . $tasas['eur']);
    
    // Redirigir de vuelta a la página de tasas
    header("Location: secciones/TasaBCV.php");
    exit();

} catch (Exception $e) {
    writeLog("Error al actualizar las tasas: " . $e->getMessage());
    exit(1);
}
?>