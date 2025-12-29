<?php
require_once('modelo/conexion.php');

header('Content-Type: application/json');

// Cargar configuración de la API
$configPath = __DIR__ . '/../config/api_config.php';
if (file_exists($configPath)) {
    require_once($configPath);
} else {
    // Configuración por defecto si no existe el archivo
    define('API_DOLAR_BASE_URL', 'https://esjs-dolar-api.onrender.com');
    define('API_ENDPOINT_VENEZUELA', '');
    define('API_TIMEOUT', 10);
}

function obtenerTasasBCV() {
    // Intentar obtener tasas desde la API de Render
    // La API devuelve: {"dolar_BCV":"233,04580000","euro_BCV":"270,25622288","fecha_actualizacion":"..."}
    $apiUrl = function_exists('getApiUrl') 
        ? getApiUrl(API_ENDPOINT_VENEZUELA) 
        : (API_DOLAR_BASE_URL . (API_ENDPOINT_VENEZUELA ? '/' . ltrim(API_ENDPOINT_VENEZUELA, '/') : ''));
    
    // Usar la función del archivo de configuración si está disponible
    if (function_exists('fetchFromApi')) {
        $data = fetchFromApi(API_ENDPOINT_VENEZUELA);
    } else {
        // Fallback: usar file_get_contents directamente
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => API_TIMEOUT ?? 10,
                'header' => [
                    'Accept: application/json',
                    'User-Agent: PHP-TasaBCV/1.0'
                ]
            ]
        ]);
        
        $response = @file_get_contents($apiUrl, false, $context);
        $data = $response !== false ? json_decode($response, true) : false;
    }
    
    if ($data !== false && is_array($data)) {
        // La API devuelve los valores con coma como separador decimal
        // Necesitamos convertir a punto y luego a float
        
        $usdRate = null;
        $eurRate = null;
        
        // Obtener tasa del dólar BCV
        if (isset($data['dolar_BCV'])) {
            // Convertir coma a punto para el separador decimal
            $dolarValue = str_replace(',', '.', $data['dolar_BCV']);
            $usdRate = sprintf('%.8f', floatval($dolarValue));
        }
        
        // Obtener tasa del euro BCV
        if (isset($data['euro_BCV'])) {
            // Convertir coma a punto para el separador decimal
            $euroValue = str_replace(',', '.', $data['euro_BCV']);
            $eurRate = sprintf('%.8f', floatval($euroValue));
        }
        
        // Procesar fecha de actualización
        $fecha = date('Y-m-d H:i:s');
        if (isset($data['fecha_actualizacion'])) {
            // Intentar parsear la fecha del formato "11/11/2025, 10:42:59 p. m."
            $fechaStr = $data['fecha_actualizacion'];
            // Convertir formato español a formato estándar
            $fechaStr = str_replace([' a. m.', ' p. m.'], [' AM', ' PM'], $fechaStr);
            $fechaParsed = date_create_from_format('d/m/Y, h:i:s A', $fechaStr);
            if ($fechaParsed !== false) {
                $fecha = $fechaParsed->format('Y-m-d H:i:s');
            }
        }
        
        if ($usdRate !== null && $eurRate !== null) {
            // Debug: Imprimir los valores que se van a usar
            error_log("USD Rate desde API: " . $usdRate);
            error_log("EUR Rate desde API: " . $eurRate);
            error_log("Fecha actualización: " . $fecha);
            
            return [
                'usd' => $usdRate,
                'eur' => $eurRate,
                'fecha' => $fecha
            ];
        } elseif ($usdRate !== null) {
            // Si solo tenemos USD, usar valor de respaldo para EUR
            error_log("USD Rate desde API: " . $usdRate);
            error_log("EUR Rate no disponible, usando valor de respaldo");
            
            return [
                'usd' => $usdRate,
                'eur' => '270.25622288', // Valor de respaldo
                'fecha' => $fecha
            ];
        }
    }
    
    // Si falla la API, intentar usar archivo local como respaldo
    $jsonFile = __DIR__ . '/esjs-dolar-api-main/datos/ve/v1/dolares/index.json';
    
    if (file_exists($jsonFile)) {
        $jsonContent = file_get_contents($jsonFile);
        $data = json_decode($jsonContent, true);
        
        if ($data) {
            foreach ($data as $tasa) {
                if ($tasa['fuente'] === 'oficial') {
                    $usdRate = sprintf('%.8f', $tasa['promedio']);
                    $eurRate = '73.71';
                    
                    error_log("Usando datos locales como respaldo");
                    error_log("USD Rate: " . $usdRate);
                    error_log("EUR Rate: " . $eurRate);
                    
                    return [
                        'usd' => $usdRate,
                        'eur' => $eurRate,
                        'fecha' => date('Y-m-d H:i:s', strtotime($tasa['fechaActualizacion']))
                    ];
                }
            }
        }
    }
    
    // Si todo falla, usar valores de respaldo
    error_log("No se pudieron obtener tasas, usando valores de respaldo");
    return [
        'usd' => '67.63000000',
        'eur' => '73.71',
        'fecha' => date('Y-m-d H:i:s')
    ];
}

try {
    // Intentar obtener nuevas tasas
    $nuevasTasas = obtenerTasasBCV();
    
    if ($nuevasTasas) {
        // Actualizar las tasas en la base de datos
        $fecha_actual = $nuevasTasas['fecha'];
        
        // Debug: Imprimir los valores antes de actualizar
        error_log("Actualizando tasas en la base de datos:");
        error_log("USD: " . $nuevasTasas['usd']);
        error_log("EUR: " . $nuevasTasas['eur']);
        
        // Actualizar tasa del dólar
        $query = "UPDATE tasa SET BCV = ?, fecha = ? WHERE id_tasa = 'BCVdolar1'";
        $stmt = $bd->prepare($query);
        $stmt->execute([$nuevasTasas['usd'], $fecha_actual]);
        
        // Actualizar tasa del euro
        $query = "UPDATE tasa SET BCV = ?, fecha = ? WHERE id_tasa = 'BCVeuro1'";
        $stmt = $bd->prepare($query);
        $stmt->execute([$nuevasTasas['eur'], $fecha_actual]);
        
        // Verificar que se actualizaron correctamente
        $query = "SELECT * FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1')";
        $stmt = $bd->query($query);
        $tasas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Debug: Imprimir los valores después de actualizar
        error_log("Valores después de actualizar:");
        foreach ($tasas as $tasa) {
            error_log($tasa['id_tasa'] . ": " . $tasa['BCV']);
        }
        
        // Preparar respuesta con nuevos valores
        $response = [
            'success' => true,
            'usd' => [
                'rate' => $nuevasTasas['usd'],
                'fecha' => $fecha_actual
            ],
            'eur' => [
                'rate' => $nuevasTasas['eur'],
                'fecha' => $fecha_actual
            ]
        ];
    } else {
        // Si no se pudieron obtener nuevas tasas, usar las últimas de la base de datos
        $query = "SELECT id_tasa, BCV, fecha FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1')";
        $stmt = $bd->prepare($query);
        $stmt->execute();
        $tasas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $response = [
            'success' => false,
            'usd' => ['rate' => 0, 'fecha' => ''],
            'eur' => ['rate' => 0, 'fecha' => '']
        ];

        foreach ($tasas as $tasa) {
            if ($tasa['id_tasa'] === 'BCVdolar1') {
                $response['usd'] = [
                    'rate' => sprintf('%.8f', floatval($tasa['BCV'])),
                    'fecha' => $tasa['fecha']
                ];
            } elseif ($tasa['id_tasa'] === 'BCVeuro1') {
                $response['eur'] = [
                    'rate' => sprintf('%.8f', floatval($tasa['BCV'])),
                    'fecha' => $tasa['fecha']
                ];
            }
        }
    }

    echo json_encode($response);
} catch (PDOException $e) {
    error_log("Error en grabaTasa.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Error al procesar las tasas: ' . $e->getMessage()
    ]);
}
?> 