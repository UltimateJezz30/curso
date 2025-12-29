<?php
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

// Verificar la conexión a la base de datos
if (!isset($bd)) {
    require_once('modelo/conexion.php');
}

// Cargar configuración de la API
$configPath = __DIR__ . '/../config/api_config.php';
if (file_exists($configPath)) {
    require_once($configPath);
} else {
    define('API_DOLAR_BASE_URL', 'https://esjs-dolar-api.onrender.com');
    define('API_ENDPOINT_VENEZUELA', '');
    define('API_TIMEOUT', 10);
}

// Función para obtener precios de criptomonedas desde la API
function obtenerPreciosCripto() {
    // Usar CoinGecko API como alternativa (gratuita y confiable)
    // IDs de las criptomonedas en CoinGecko
    $crypto_ids = [
        'BTC' => 'bitcoin',
        'ETH' => 'ethereum',
        'BNB' => 'binancecoin',
        'XRP' => 'ripple',
        'USDT' => 'tether',
        'SOL' => 'solana',
        'TRX' => 'tron',
        'DOGE' => 'dogecoin',
        'ADA' => 'cardano',
        'LTC' => 'litecoin',
        'LINK' => 'chainlink',
        'AVAX' => 'avalanche-2',
        'USDC' => 'usd-coin',
        'XLM' => 'stellar'
    ];
    
    // Construir la URL con los IDs separados por comas
    $ids = implode(',', array_values($crypto_ids));
    $apiUrl = "https://api.coingecko.com/api/v3/simple/price?ids=$ids&vs_currencies=usd";
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => API_TIMEOUT ?? 10,
            'header' => [
                'Accept: application/json',
                'User-Agent: PHP-CryptoAPI/1.0'
            ]
        ]
    ]);
    
    $response = @file_get_contents($apiUrl, false, $context);
    
    if ($response === false) {
        return null;
    }
    
    $data = json_decode($response, true);
    
    if ($data && is_array($data)) {
        $precios = [];
        
        foreach ($crypto_ids as $symbol => $id) {
            if (isset($data[$id]) && isset($data[$id]['usd'])) {
                $precios[$symbol] = floatval($data[$id]['usd']);
            } else {
                $precios[$symbol] = null;
            }
        }
        
        return $precios;
    }
    
    return null;
}

// Función para obtener tasas en vivo desde la API
function obtenerTasasEnVivo() {
    $apiUrl = function_exists('getApiUrl') 
        ? getApiUrl(API_ENDPOINT_VENEZUELA) 
        : (API_DOLAR_BASE_URL . (API_ENDPOINT_VENEZUELA ? '/' . ltrim(API_ENDPOINT_VENEZUELA, '/') : ''));
    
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
    
    if ($response === false) {
        return null;
    }
    
    $data = json_decode($response, true);
    
    if ($data && is_array($data) && isset($data['dolar_BCV']) && isset($data['euro_BCV'])) {
        // Convertir comas a puntos para valores numéricos
        $dolarValue = str_replace(',', '.', $data['dolar_BCV']);
        $euroValue = str_replace(',', '.', $data['euro_BCV']);
        
        // Establecer zona horaria de Venezuela
        date_default_timezone_set('America/Caracas');

        // Procesar fecha
        $fecha = date('Y-m-d H:i:s');
        if (isset($data['fecha_actualizacion'])) {
            $fechaStr = $data['fecha_actualizacion'];
            $fechaStr = str_replace([' a. m.', ' p. m.'], [' AM', ' PM'], $fechaStr);
            $fechaParsed = date_create_from_format('d/m/Y, h:i:s A', $fechaStr);
            if ($fechaParsed !== false) {
                $fecha = $fechaParsed->format('Y-m-d H:i:s');
            }
        }
        
        return [
            'tasa_usd' => floatval($dolarValue),
            'tasa_eur' => floatval($euroValue),
            'fecha' => $fecha,
            'fuente' => isset($data['fuente']) ? $data['fuente'] : 'Banco Central de Venezuela',
            'ultima_consulta' => isset($data['ultima_consulta']) ? $data['ultima_consulta'] : ''
        ];
    }
    
    return null;
}

// Obtener tasas en vivo desde la API
$tasa_actual = obtenerTasasEnVivo();

// Si se obtuvieron tasas de la API, guardarlas automáticamente en la base de datos
if ($tasa_actual !== null && isset($tasa_actual['tasa_usd']) && isset($tasa_actual['tasa_eur'])) {
    try {
        // Verificar si las tasas han cambiado antes de actualizar
        $query_check = "SELECT id_tasa, BCV, fecha FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1')";
        $stmt_check = $bd->query($query_check);
        $tasas_actuales = $stmt_check->fetchAll(PDO::FETCH_ASSOC);
        
        $tasa_usd_actual = 0;
        $tasa_eur_actual = 0;
        $fecha_actual_bd = '';
        
        foreach ($tasas_actuales as $tasa) {
            if ($tasa['id_tasa'] === 'BCVdolar1') {
                $tasa_usd_actual = floatval($tasa['BCV']);
                $fecha_actual_bd = $tasa['fecha'];
            } elseif ($tasa['id_tasa'] === 'BCVeuro1') {
                $tasa_eur_actual = floatval($tasa['BCV']);
            }
        }
        
        // Convertir la fecha de la API a formato date (solo fecha, sin hora)
        $fecha_para_bd = date('Y-m-d');
        if (!empty($tasa_actual['fecha'])) {
            $fecha_timestamp = strtotime($tasa_actual['fecha']);
            if ($fecha_timestamp !== false) {
                $fecha_para_bd = date('Y-m-d', $fecha_timestamp);
            }
        }
        
        // Actualizar solo si las tasas son diferentes o si la fecha es diferente
        $necesita_actualizar = false;
        
        // Verificar si las tasas han cambiado (con una tolerancia de 0.01 para evitar actualizaciones por redondeo)
        if (abs($tasa_actual['tasa_usd'] - $tasa_usd_actual) > 0.01 || 
            abs($tasa_actual['tasa_eur'] - $tasa_eur_actual) > 0.01 ||
            $fecha_actual_bd !== $fecha_para_bd) {
            $necesita_actualizar = true;
        }
        
        if ($necesita_actualizar) {
            // Actualizar tasa del dólar
            $query_update_usd = "UPDATE tasa SET BCV = ?, fecha = ? WHERE id_tasa = 'BCVdolar1'";
            $stmt_update_usd = $bd->prepare($query_update_usd);
            $stmt_update_usd->execute([
                number_format($tasa_actual['tasa_usd'], 2, '.', ''),
                $fecha_para_bd
            ]);
            
            // Actualizar tasa del euro
            $query_update_eur = "UPDATE tasa SET BCV = ?, fecha = ? WHERE id_tasa = 'BCVeuro1'";
            $stmt_update_eur = $bd->prepare($query_update_eur);
            $stmt_update_eur->execute([
                number_format($tasa_actual['tasa_eur'], 2, '.', ''),
                $fecha_para_bd
            ]);
            
            // Log para debugging (opcional)
            error_log("Tasas actualizadas en BD - USD: " . $tasa_actual['tasa_usd'] . ", EUR: " . $tasa_actual['tasa_eur'] . ", Fecha: " . $fecha_para_bd);
        }
    } catch (PDOException $e) {
        // Si hay error al guardar, registrar pero no interrumpir la visualización
        error_log("Error al guardar tasas en la base de datos: " . $e->getMessage());
    }
}

// Si falla la API, intentar obtener de la base de datos como respaldo
if ($tasa_actual === null) {
    $query = "SELECT * FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1')";
    $stmt = $bd->query($query);
    $tasas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $tasa_actual = [
        'tasa_usd' => 0,
        'tasa_eur' => 0,
        'fecha' => '',
        'fuente' => 'Base de datos (respaldo)',
        'ultima_consulta' => ''
    ];
    
    foreach ($tasas as $tasa) {
        if ($tasa['id_tasa'] === 'BCVdolar1') {
            $tasa_actual['tasa_usd'] = floatval($tasa['BCV']);
            $tasa_actual['fecha'] = $tasa['fecha'];
        } elseif ($tasa['id_tasa'] === 'BCVeuro1') {
            $tasa_actual['tasa_eur'] = floatval($tasa['BCV']);
        }
    }
}

$query_historial = "SELECT * FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1') ORDER BY fecha DESC LIMIT 10";
$stmt_historial = $bd->query($query_historial);
$historial_tasas = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);

// Reorganizar el historial para mostrar USD y EUR juntos
$historial_reorganizado = [];
$fechas = [];
foreach ($historial_tasas as $tasa) {
    if (!in_array($tasa['fecha'], $fechas)) {
        $fechas[] = $tasa['fecha'];
    }
}

foreach ($fechas as $fecha) {
    $registro = [
        'fecha' => $fecha,
        'tasa_usd' => 0,
        'tasa_eur' => 0
    ];
    
    foreach ($historial_tasas as $tasa) {
        if ($tasa['fecha'] === $fecha) {
            if ($tasa['id_tasa'] === 'BCVdolar1') {
                $registro['tasa_usd'] = $tasa['BCV'];
            } elseif ($tasa['id_tasa'] === 'BCVeuro1') {
                $registro['tasa_eur'] = $tasa['BCV'];
            }
        }
    }
    
    $historial_reorganizado[] = $registro;
}

// Obtener precios de criptomonedas
$precios_cripto = obtenerPreciosCripto();

// Si se obtuvieron precios de criptomonedas, guardarlos automáticamente en la base de datos
if ($precios_cripto !== null && is_array($precios_cripto)) {
    try {
        // Mapeo de símbolos de criptomonedas a IDs de tasa en la base de datos
        $crypto_tasa_map = [
            'BTC' => 'BCVbtc',
            'ETH' => 'BCVeth',
            'BNB' => 'BCVbnb',
            'XRP' => 'BCVxrp',
            'USDT' => 'BCVusdt',
            'SOL' => 'BCVsol',
            'TRX' => 'BCVtrx',
            'DOGE' => 'BCVdoge',
            'ADA' => 'BCVada',
            'LTC' => 'BCVltc',
            'LINK' => 'BCVlink',
            'AVAX' => 'BCVavax',
            'USDC' => 'BCVusdc',
            'XLM' => 'BCVxlm'
        ];
        
        // Obtener fecha actual para la base de datos
        $fecha_para_bd = date('Y-m-d');
        
        // Verificar tasas actuales de criptomonedas
        $ids_tasa = array_values($crypto_tasa_map);
        $placeholders = implode(',', array_fill(0, count($ids_tasa), '?'));
        $query_check = "SELECT id_tasa, BCV, fecha FROM tasa WHERE id_tasa IN ($placeholders)";
        $stmt_check = $bd->prepare($query_check);
        $stmt_check->execute($ids_tasa);
        $tasas_actuales = $stmt_check->fetchAll(PDO::FETCH_ASSOC);
        
        // Crear un array asociativo con las tasas actuales
        $tasas_actuales_map = [];
        foreach ($tasas_actuales as $tasa) {
            $tasas_actuales_map[$tasa['id_tasa']] = [
                'BCV' => floatval($tasa['BCV']),
                'fecha' => $tasa['fecha']
            ];
        }
        
        // Actualizar cada criptomoneda si el precio ha cambiado
        foreach ($crypto_tasa_map as $symbol => $id_tasa) {
            if (isset($precios_cripto[$symbol]) && $precios_cripto[$symbol] !== null) {
                $precio_actual = floatval($precios_cripto[$symbol]);
                $tasa_actual_bd = isset($tasas_actuales_map[$id_tasa]) ? $tasas_actuales_map[$id_tasa]['BCV'] : 0;
                $fecha_actual_bd = isset($tasas_actuales_map[$id_tasa]) ? $tasas_actuales_map[$id_tasa]['fecha'] : '0000-00-00';
                
                // Verificar si el precio ha cambiado (con tolerancia de 0.01) o si la fecha es diferente
                $necesita_actualizar = false;
                
                // Para criptomonedas con precios altos (BTC, ETH, SOL, AVAX), usar tolerancia mayor
                $tolerancia = ($symbol === 'BTC' || $symbol === 'ETH' || $symbol === 'SOL' || $symbol === 'AVAX') ? 10.0 : 0.01;
                
                if (abs($precio_actual - $tasa_actual_bd) > $tolerancia || 
                    $fecha_actual_bd !== $fecha_para_bd) {
                    $necesita_actualizar = true;
                }
                
                if ($necesita_actualizar) {
                    // Verificar si el registro existe, si no, insertarlo
                    $query_check_exist = "SELECT COUNT(*) as total FROM tasa WHERE id_tasa = ?";
                    $stmt_check_exist = $bd->prepare($query_check_exist);
                    $stmt_check_exist->execute([$id_tasa]);
                    $existe = $stmt_check_exist->fetch(PDO::FETCH_ASSOC)['total'] > 0;
                    
                    if ($existe) {
                        // Actualizar registro existente
                        $query_update = "UPDATE tasa SET BCV = ?, fecha = ? WHERE id_tasa = ?";
                        $stmt_update = $bd->prepare($query_update);
                        $stmt_update->execute([
                            number_format($precio_actual, 2, '.', ''),
                            $fecha_para_bd,
                            $id_tasa
                        ]);
                    } else {
                        // Insertar nuevo registro
                        $query_insert = "INSERT INTO tasa (id_tasa, BCV, fecha) VALUES (?, ?, ?)";
                        $stmt_insert = $bd->prepare($query_insert);
                        $stmt_insert->execute([
                            $id_tasa,
                            number_format($precio_actual, 2, '.', ''),
                            $fecha_para_bd
                        ]);
                    }
                    
                    // Log para debugging (opcional)
                    error_log("Tasa de criptomoneda actualizada en BD - $symbol ($id_tasa): " . $precio_actual . ", Fecha: " . $fecha_para_bd);
                }
            }
        }
    } catch (PDOException $e) {
        // Si hay error al guardar, registrar pero no interrumpir la visualización
        error_log("Error al guardar precios de criptomonedas en la base de datos: " . $e->getMessage());
    }
}
?>

<div class="content-header">
    <h2><i class="fas fa-dollar-sign"></i> Tasa del BCV</h2>
    <p>Tasas de cambio en tiempo real</p>
</div>

<style>
    .tasas-container {
        padding: 20px;
        max-width: 1200px;
        margin: 0 auto;
    }
    .tasas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .tasa-card {
        background: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        text-align: center;
    }
    .tasa-valor {
        font-size: 2.5em;
        font-weight: bold;
        color: #2c3e50;
        margin: 15px 0;
    }
    .tasa-label {
        color: #666;
        font-size: 1.1em;
        margin-bottom: 10px;
    }
    .tasa-actualizacion {
        font-size: 0.9em;
        color: #888;
    }
    .tasa-en-vivo {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.85em;
        color: #ecddab;
        font-weight: 600;
        margin-top: 5px;
    }
    .tasa-en-vivo .pulse {
        width: 8px;
        height: 8px;
        background-color: #ecddab;
        border-radius: 50%;
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0% {
            opacity: 1;
            transform: scale(1);
        }
        50% {
            opacity: 0.5;
            transform: scale(1.2);
        }
        100% {
            opacity: 1;
            transform: scale(1);
        }
    }
    .tasa-fuente {
        font-size: 0.8em;
        color: #999;
        margin-top: 5px;
        font-style: italic;
    }
    .historial-container {
        background: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .historial-titulo {
        color: #2c3e50;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #ecddab;
    }
    .tabla-historial {
        width: 100%;
        border-collapse: collapse;
    }
    .tabla-historial th,
    .tabla-historial td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    .tabla-historial th {
        background: #f5f5f5;
        font-weight: bold;
        color: #333;
    }
    .tabla-historial tr:hover {
        background: #f9f9f9;
    }
    .mensaje {
        padding: 10px;
        margin: 10px 0;
        border-radius: 4px;
        text-align: center;
    }
    .mensaje.success {
        background-color: rgba(236, 221, 171, 0.2);
        color: #ecddab;
        border: 1px solid #ecddab;
    }
    .mensaje.error {
        background-color: #f2dede;
        color: #a94442;
        border: 1px solid #ebccd1;
    }
    .mensaje.warning {
        background-color: #fcf8e3;
        color: #8a6d3b;
        border: 1px solid #faebcc;
    }
    .crypto-prices-container {
        margin-top: 30px;
        padding: 20px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .crypto-prices-title {
        color: #2c3e50;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #ecddab;
        font-size: 1.2em;
    }
    .crypto-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 15px;
    }
    .crypto-box {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .crypto-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .crypto-box.btc {
        background: linear-gradient(135deg, #f7931a 0%, #ffb347 100%);
    }
    .crypto-box.eth {
        background: linear-gradient(135deg, #627eea 0%, #8b9ef5 100%);
    }
    .crypto-box.bnb {
        background: linear-gradient(135deg, #f3ba2f 0%, #f9d71c 100%);
    }
    .crypto-box.xrp {
        background: linear-gradient(135deg, #23292f 0%, #3d4a5c 100%);
    }
    .crypto-box.usdt {
        background: linear-gradient(135deg, #ecddab 0%, #d4af37 100%);
    }
    .crypto-box.sol {
        background: linear-gradient(135deg, #14f195 0%, #9945ff 100%);
    }
    .crypto-box.trx {
        background: linear-gradient(135deg, #ef0027 0%, #ff6b35 100%);
    }
    .crypto-box.doge {
        background: linear-gradient(135deg, #c2a633 0%, #f2d648 100%);
    }
    .crypto-box.ada {
        background: linear-gradient(135deg, #0033ad 0%, #1fc7d4 100%);
    }
    .crypto-box.ltc {
        background: linear-gradient(135deg, #345d9d 0%, #bfbbbb 100%);
    }
    .crypto-box.link {
        background: linear-gradient(135deg, #375bd2 0%, #5fb3d3 100%);
    }
    .crypto-box.avax {
        background: linear-gradient(135deg, #e84142 0%, #ff6b6b 100%);
    }
    .crypto-box.usdc {
        background: linear-gradient(135deg, #2775ca 0%, #5e9fd4 100%);
    }
    .crypto-box.xlm {
        background: linear-gradient(135deg, #7d00ff 0%, #b77fff 100%);
    }
    .crypto-symbol {
        font-size: 1.1em;
        font-weight: bold;
        color: #fff;
        margin-bottom: 8px;
        text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    .crypto-price {
        font-size: 1.3em;
        font-weight: bold;
        color: #fff;
        text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    .crypto-price.na {
        font-size: 0.9em;
        opacity: 0.8;
    }
</style>

<div class="tasas-container">
    
    <div class="tasas-grid">
        <div class="tasa-card">
            <div class="tasa-label">USD - Dólar Estadounidense</div>
            <div class="tasa-valor">Bs. <?php echo number_format($tasa_actual['tasa_usd'], 2); ?></div>
            <div class="tasa-en-vivo">
                <span class="pulse"></span>
                <span>Tasas en vivo</span>
            </div>
            <div class="tasa-actualizacion">
                Actualizado: <?php echo $tasa_actual['fecha'] ? date('d/m/Y H:i:s', strtotime($tasa_actual['fecha'])) : 'N/A'; ?>
            </div>
            <?php if (isset($tasa_actual['fuente'])): ?>
            <div class="tasa-fuente"><?php echo htmlspecialchars($tasa_actual['fuente']); ?></div>
            <?php endif; ?>
        </div>
        <div class="tasa-card">
            <div class="tasa-label">EUR - Euro</div>
            <div class="tasa-valor">Bs. <?php echo number_format($tasa_actual['tasa_eur'], 2); ?></div>
            <div class="tasa-en-vivo">
                <span class="pulse"></span>
                <span>Tasas en vivo</span>
            </div>
            <div class="tasa-actualizacion">
                Actualizado: <?php echo $tasa_actual['fecha'] ? date('d/m/Y H:i:s', strtotime($tasa_actual['fecha'])) : 'N/A'; ?>
            </div>
            <?php if (isset($tasa_actual['fuente'])): ?>
            <div class="tasa-fuente"><?php echo htmlspecialchars($tasa_actual['fuente']); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="historial-container">
        <h3 class="historial-titulo">Historial de Tasas</h3>
        <div style="overflow-x: auto;">
            <table class="tabla-historial">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>USD</th>
                        <th>EUR</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial_reorganizado as $tasa): ?>
                        <tr>
                            <td><?php echo $tasa['fecha']; ?></td>
                            <td>Bs. <?php echo number_format($tasa['tasa_usd'], 2); ?></td>
                            <td>Bs. <?php echo number_format($tasa['tasa_eur'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($precios_cripto !== null): ?>
    <div class="crypto-prices-container">
        <h3 class="crypto-prices-title"><i class="fas fa-coins"></i> Precios de Criptomonedas</h3>
        <div class="crypto-grid">
            <?php 
            $crypto_info = [
                'BTC' => ['name' => 'Bitcoin', 'class' => 'btc'],
                'ETH' => ['name' => 'Ethereum', 'class' => 'eth'],
                'BNB' => ['name' => 'Binance Coin', 'class' => 'bnb'],
                'XRP' => ['name' => 'Ripple', 'class' => 'xrp'],
                'USDT' => ['name' => 'Tether', 'class' => 'usdt'],
                'SOL' => ['name' => 'Solana', 'class' => 'sol'],
                'TRX' => ['name' => 'Tron', 'class' => 'trx'],
                'DOGE' => ['name' => 'Dogecoin', 'class' => 'doge'],
                'ADA' => ['name' => 'Cardano', 'class' => 'ada'],
                'LTC' => ['name' => 'Litecoin', 'class' => 'ltc'],
                'LINK' => ['name' => 'Chainlink', 'class' => 'link'],
                'AVAX' => ['name' => 'Avalanche', 'class' => 'avax'],
                'USDC' => ['name' => 'USD Coin', 'class' => 'usdc'],
                'XLM' => ['name' => 'Stellar Lumens', 'class' => 'xlm']
            ];
            foreach ($crypto_info as $symbol => $info): 
                $precio = isset($precios_cripto[$symbol]) ? $precios_cripto[$symbol] : null;
            ?>
                <div class="crypto-box <?php echo $info['class']; ?>">
                    <div class="crypto-symbol"><?php echo htmlspecialchars($symbol); ?></div>
                    <div class="crypto-price <?php echo $precio === null ? 'na' : ''; ?>">
                        <?php 
                        if ($precio !== null) {
                            echo '$ ' . number_format($precio, 2, '.', ',');
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>

const AUTO_REFRESH_INTERVAL = 5 * 60 * 1000;
const API_URL = 'https://esjs-dolar-api.onrender.com';

function actualizarTasasAutomatico() {
    fetch(API_URL)
        .then(response => response.json())
        .then(data => {
            if (data && data.dolar_BCV && data.euro_BCV) {
                
                const dolarValue = parseFloat(data.dolar_BCV.replace(',', '.'));
                const euroValue = parseFloat(data.euro_BCV.replace(',', '.'));
                
                const tasaCards = document.querySelectorAll('.tasa-card');
                if (tasaCards.length >= 2) {
                    
                    const usdValor = tasaCards[0].querySelector('.tasa-valor');
                    if (usdValor) {
                        usdValor.textContent = 'Bs. ' + dolarValue.toLocaleString('es-VE', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                    
                    const eurValor = tasaCards[1].querySelector('.tasa-valor');
                    if (eurValor) {
                        eurValor.textContent = 'Bs. ' + euroValue.toLocaleString('es-VE', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    }
                    
                    if (data.fecha_actualizacion) {
                        const fechaElements = document.querySelectorAll('.tasa-actualizacion');
                        fechaElements.forEach(el => {
                            const fechaStr = data.fecha_actualizacion;
                            const fechaFormateada = fechaStr.replace(' a. m.', ' AM').replace(' p. m.', ' PM');
                            el.textContent = 'Actualizado: ' + fechaFormateada;
                        });
                    }
                }
            }
        })
        .catch(error => {
            console.error('Error al actualizar tasas automáticamente:', error);
        });
}

setInterval(actualizarTasasAutomatico, AUTO_REFRESH_INTERVAL);

</script> 