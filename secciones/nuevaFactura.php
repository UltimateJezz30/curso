<?php

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}
if (!isset($bd)) {
    require_once('modelo/conexion.php');
}

$configPath = __DIR__ . '/../config/api_config.php';
if (file_exists($configPath)) {
    require_once($configPath);
} else {
    define('API_TIMEOUT', 10);
}

function obtenerPreciosCripto() {
 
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

$query = "SELECT * FROM tasa WHERE id_tasa IN ('BCVdolar1', 'BCVeuro1')";
$stmt = $bd->query($query);
$tasas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tasa_bs = 0;
$tasa_eur = 0.91;

foreach ($tasas as $tasa) {
    if ($tasa['id_tasa'] === 'BCVdolar1') {
        $tasa_bs = $tasa['BCV'];
    }
}

$precios_cripto = obtenerPreciosCripto();
$solicitud_id = isset($_GET['solicitud_id']) ? $_GET['solicitud_id'] : null;
$cliente_nombre = isset($_GET['cliente']) ? urldecode($_GET['cliente']) : '';

$solicitud = null;
if ($solicitud_id) {
    $stmt = $bd->prepare("SELECT s.*, u.nombres, u.apellidos, u.documento_identidad, u.tipo_documento, u.telefono, u.correo, u.direccion_completa 
                         FROM solicitud s 
                         JOIN usuario u ON s.documento_identidad = u.documento_identidad 
                         WHERE s.id_solicitud = ?");
    $stmt->execute([$solicitud_id]);
    $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);

    $check_factura = $bd->prepare("SELECT id_factura FROM factura WHERE id_solicitud = ?");
    $check_factura->execute([$solicitud_id]);
    $factura_existente = $check_factura->fetch(PDO::FETCH_ASSOC);

    if ($factura_existente) {
        echo '<div class="mensaje error">
                <span>Ya existe una factura generada para esta solicitud: ' . $factura_existente['id_factura'] . '</span>
                <a href="factura/generaFactura.php?id_factura=' . $factura_existente['id_factura'] . '" target="_blank" class="btn-ver-factura">
                    <i class="fas fa-file-pdf"></i> Ver Factura PDF
                </a>
              </div>';
        exit();
    }
}
function generarCodigoFactura($bd) {
    $check_empty = $bd->query("SELECT COUNT(*) as total FROM factura");
    $result = $check_empty->fetch(PDO::FETCH_ASSOC);

    if ($result['total'] == 0) {
        return 'EACbill001';
    }

    $stmt = $bd->query("SELECT MAX(CAST(SUBSTRING(id_factura, 8) AS UNSIGNED)) as ultimo_numero FROM factura WHERE id_factura LIKE 'EACbill%'");
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $ultimo_numero = $resultado['ultimo_numero'] ?? 0;
    $nuevo_numero = $ultimo_numero + 1;
    return 'EACbill' . str_pad($nuevo_numero, 3, '0', STR_PAD_LEFT);
}
function obtenerIdServicio($id_solicitud) {
    $prefijo = strtoupper(preg_replace('/[0-9-]/', '', $id_solicitud));
    switch($prefijo) {
        case 'A':
            return 'EAC01';
        case 'I':
            return 'EAC03';
        case 'PRO':
            return 'EAC02';
        case 'P':
            return 'EAC04';
        case 'DCM':
            return 'EAC06';
        case 'AC':
            return 'EAC05';
        case 'AM':
            return 'EAC07';
        default:
            return '';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar_factura'])) {
    $id_factura = generarCodigoFactura($bd);
    $id_solicitud = $_POST['id_solicitud'];
    $id_servicio = obtenerIdServicio($id_solicitud);
    $documento_identidad = $_POST['documento_identidad'];
    $monto = $_POST['monto'];
    $fecha = date('Y-m-d');
    $metodo_pago = $_POST['metodo_pago'];
    $costo_total = $_POST['monto'];

    $id_tasa = null;
    switch($metodo_pago) {
        case 'efectivo_bs':
        case 'pago_movil':
        case 'transferencia':
            $id_tasa = 'BCVdolar1';
            break;
        case 'eur':
            $id_tasa = 'BCVeuro1';
            break;
        case 'bitcoin':
            $id_tasa = 'BCVbtc';
            break;
        case 'ethereum':
            $id_tasa = 'BCVeth';
            break;
        case 'binancecoin':
            $id_tasa = 'BCVbnb';
            break;
        case 'ripple':
            $id_tasa = 'BCVxrp';
            break;
        case 'tether':
            $id_tasa = 'BCVusdt';
            break;
        case 'solana':
            $id_tasa = 'BCVsol';
            break;
        case 'cardano':
            $id_tasa = 'BCVada';
            break;
        case 'dogecoin':
            $id_tasa = 'BCVdoge';
            break;
        case 'litecoin':
            $id_tasa = 'BCVltc';
            break;
        case 'tron':
            $id_tasa = 'BCVtrx';
            break;
        case 'usdcoin':
            $id_tasa = 'BCVusdc';
            break;
        case 'chainlink':
            $id_tasa = 'BCVlink';
            break;
        case 'avalanche':
            $id_tasa = 'BCVavax';
            break;
        case 'stellarlumens':
            $id_tasa = 'BCVxlm';
            break;
        default:
            $id_tasa = 'BCVdolar1';
    }
    try {
        $stmt = $bd->prepare("SELECT id_factura FROM factura WHERE id_solicitud = ?");
        $stmt->execute([$id_solicitud]);
        if ($stmt->rowCount() > 0) {
            $mensaje = "Ya existe una factura para esta solicitud.";
            $tipo_mensaje = "error";
        } else {
            $stmt = $bd->prepare("INSERT INTO factura (id_factura, documento_identidad, id_servicio, id_solicitud, fecha, medio_de_pago, costo_total, id_tasa) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id_factura, $documento_identidad, $id_servicio, $id_solicitud, $fecha, $metodo_pago, $costo_total, $id_tasa]);
            $mensaje = "Compra Exitosa";
            $tipo_mensaje = "success";
            $_SESSION['ultima_factura'] = $id_factura;
        }
    } catch (PDOException $e) {
        $mensaje = "Error al generar la factura: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}
?>

<link rel="stylesheet" href="css/nuevaFactura.css">

<div class="main-container">
    <div class="content-header">
        <h2><i class="fas fa-file-invoice"></i> Nota de Entrega</h2>
        <p>Complete los datos</p>
    </div>

    <?php if (isset($mensaje)): ?>
        <div class="mensaje <?php echo $tipo_mensaje; ?>">
            <span><?php echo $mensaje; ?></span>
            <?php if ($tipo_mensaje === 'success'): ?>
                <a href="factura/generaFactura.php?id_factura=<?php echo $_SESSION['ultima_factura']; ?>" target="_blank" class="btn-ver-factura">
                    <i class="fas fa-file-pdf"></i> Ver Factura PDF
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="container">
        <?php if ($solicitud): ?>
            <div id="mensaje-exito" style="display: none;" class="mensaje-exito">
                <div class="success-box">
                    <div class="success-content">
                        <p>Comprobante Generado Exitosamente</p>
                        <button onclick="verFactura()" class="btn-ver-factura">
                            <i class="fas fa-eye"></i> Ver PDF
                        </button>
                    </div>
                </div>
            </div>
            <div id="factura-form" class="factura-form">
                <div class="cliente-info">
                    <h4>Información del Cliente</h4>
                    <p><strong>Nombre:</strong> <?php echo $solicitud['nombres'] . ' ' . $solicitud['apellidos']; ?></p>
                    <p><strong>Documento:</strong> <?php echo $solicitud['tipo_documento'] . '-' . $solicitud['documento_identidad']; ?></p>
                    <p><strong>Teléfono:</strong> <?php echo $solicitud['telefono']; ?></p>
                    <p><strong>Correo:</strong> <?php echo $solicitud['correo']; ?></p>
                    <p><strong>Dirección:</strong> <?php echo $solicitud['direccion_obra']; ?></p>
                </div>

                <div class="servicio-info">
                    <h4>Información del Servicio</h4>
                    <p><strong>ID Solicitud:</strong> <?php echo $solicitud['id_solicitud']; ?></p>
                    <p><strong>ID Servicio:</strong> <?php echo obtenerIdServicio($solicitud['id_solicitud']); ?></p>
                </div>

                <form id="facturaForm" onsubmit="enviarFormulario(event)">
                    <input type="hidden" name="documento_identidad" id="documento_identidad" value="<?php echo htmlspecialchars($solicitud['documento_identidad']); ?>">
                    <input type="hidden" name="id_factura" id="id_factura" value="<?php echo htmlspecialchars(generarCodigoFactura($bd)); ?>">
                    <input type="hidden" name="id_servicio" id="id_servicio" value="<?php echo htmlspecialchars(obtenerIdServicio($solicitud['id_solicitud'])); ?>">
                    <input type="hidden" name="id_solicitud" id="id_solicitud" value="<?php echo htmlspecialchars($solicitud['id_solicitud']); ?>">
                    
                    <div class="form-group">
                        <label for="descripcion_solicitud">Descripción de la Solicitud:</label>
                        <textarea id="descripcion_solicitud" readonly><?php echo $solicitud['descripcion']; ?></textarea>
                    </div>

                    <div class="materiales-container">
                        <h4>Materiales</h4>
                        <div class="material-item">
                            <div class="form-group">
                                <label>Material:</label>
                                <input type="text" class="material-nombre" placeholder="Material" required>
                            </div>
                            <div class="form-group">
                                <label>Cantidad:</label>
                                <input type="number" class="material-cantidad" placeholder="Cantidad" min="0" step="1" required>
                            </div>
                            <div class="form-group">
                                <label>Precio Unitario:</label>
                                <input type="number" class="material-precio" placeholder="Precio Unitario" min="0" step="0.01" required>
                            </div>
                            <button type="button" class="btn-eliminar" onclick="eliminarMaterial(this)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <button type="button" class="btn-agregar" onclick="agregarMaterial()">
                        + Agregar Material
                    </button>

                    <div class="mano-obra-container">
                        <h4>Mano de Obra</h4>
                        <div class="form-group">
                            <label for="costo_mano_obra">Costo de Mano de Obra:</label>
                            <input type="number" id="costo_mano_obra" min="0" step="0.01" required>
                        </div>
                    </div>

                    <div class="resumen-costos">
                        <div class="costo-item">
                            <span>Costo Materiales (USD):</span>
                            <span>$ <span id="costo_materiales">0.00</span></span>
                        </div>
                        <div class="costo-item">
                            <span>Costo Mano de Obra (USD):</span>
                            <span>$<span id="costo_mano_obra_display">0.00</span></span>
                        </div>
                        <div class="costo-item total">
                            <span>Total (USD):</span>
                            <span>$ <span id="costo_total">0.00</span></span>
                        </div>
                    </div>

                    <div class="form-group form-group-inline">
                        <label for="metodo_pago">Método de Pago:</label>
                        <select id="metodo_pago" name="metodo_pago" onchange="actualizarMoneda()" required>
                            <option value="">Seleccione...</option>
                            <option value="efectivo_bs">Efectivo Bs.</option>
                            <option value="pago_movil">Pago Móvil</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="usd">USD</option>
                            <option value="eur">EUR</option>
                            <option value="zelle">Zelle</option>
                            <option value="bitcoin">BTC</option>
                            <option value="ethereum">ETH</option>
                            <option value="binancecoin">BNB</option>
                            <option value="tether">USDT</option>
                            <option value="ripple">XRP</option>
                            <option value="solana">SOL</option>
                            <option value="cardano">ADA</option>
                            <option value="dogecoin">DOGE</option>
                            <option value="litecoin">LTC</option>
                            <option value="tron">TRX</option>
                            <option value="usdcoin">USDC</option>
                            <option value="chainlink">LINK</option>
                            <option value="avalanche">AVAX</option>
                            <option value="stellarlumens">XLM</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="monto">Monto Total (<span id="moneda-label">USD</span>):</label>
                        <input type="number" id="monto" name="monto" readonly>
                    </div>

                    <div class="form-group">
                        <label for="descripcion">Nota Adicional:</label>
                        <textarea id="descripcion"></textarea>
                    </div>

                    <button type="submit" name="generar_factura" class="btn-generar">
                        <i class="fas fa-file-invoice"></i> Generar Comprobante
                    </button>
                </form>
            <?php else: ?>
                <p class="text-center">Seleccione una solicitud para generar una factura.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const tasaBs = <?php echo $tasa_bs; ?>;
const tasaEur = <?php echo $tasa_eur; ?>;
const preciosCripto = <?php echo json_encode($precios_cripto ?: []); ?>;

const cryptoMap = {
    'bitcoin': 'BTC',
    'ethereum': 'ETH',
    'binancecoin': 'BNB',
    'ripple': 'XRP',
    'tether': 'USDT',
    'solana': 'SOL',
    'tron': 'TRX',
    'dogecoin': 'DOGE',
    'cardano': 'ADA',
    'litecoin': 'LTC',
    'chainlink': 'LINK',
    'avalanche': 'AVAX',
    'usdcoin': 'USDC',
    'stellarlumens': 'XLM'
};

function actualizarMoneda() {
    const metodoPago = document.getElementById('metodo_pago').value;
    const monedaLabel = document.getElementById('moneda-label');
    const montoInput = document.getElementById('monto');
    let moneda = 'USD';
    let montoActual = parseFloat(document.getElementById('costo_total').textContent) || 0;
    let precioCrypto = null;
    let mostrarPrecioCrypto = false;
    let esCriptomoneda = false;

    switch(metodoPago) {
        case 'efectivo_bs':
        case 'pago_movil':
        case 'transferencia':
            moneda = 'Bs';
            montoActual = montoActual * tasaBs;
            break;
        case 'eur':
            moneda = 'EUR';
            montoActual = montoActual * tasaEur;
            break;
        case 'bitcoin':
            moneda = 'BTC';
            precioCrypto = preciosCripto['BTC'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'ethereum':
            moneda = 'ETH';
            precioCrypto = preciosCripto['ETH'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'binancecoin':
            moneda = 'BNB';
            precioCrypto = preciosCripto['BNB'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'ripple':
            moneda = 'XRP';
            precioCrypto = preciosCripto['XRP'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
           
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'tether':
            moneda = 'USDT';
            precioCrypto = preciosCripto['USDT'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'solana':
            moneda = 'SOL';
            precioCrypto = preciosCripto['SOL'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'cardano':
            moneda = 'ADA';
            precioCrypto = preciosCripto['ADA'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'dogecoin':
            moneda = 'DOGE';
            precioCrypto = preciosCripto['DOGE'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'litecoin':
            moneda = 'LTC';
            precioCrypto = preciosCripto['LTC'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'tron':
            moneda = 'TRX';
            precioCrypto = preciosCripto['TRX'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'usdcoin':
            moneda = 'USDC';
            precioCrypto = preciosCripto['USDC'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'chainlink':
            moneda = 'LINK';
            precioCrypto = preciosCripto['LINK'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'avalanche':
            moneda = 'AVAX';
            precioCrypto = preciosCripto['AVAX'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
        case 'stellarlumens':
            moneda = 'XLM';
            precioCrypto = preciosCripto['XLM'];
            mostrarPrecioCrypto = true;
            esCriptomoneda = true;
            
            if (precioCrypto !== null && precioCrypto !== undefined && precioCrypto > 0) {
                montoActual = montoActual / precioCrypto;
            }
            break;
    }
    
    monedaLabel.textContent = moneda;
    
    if (esCriptomoneda) {
        
        let decimales = 8;
        if (moneda === 'XRP' || moneda === 'BNB' || moneda === 'LINK' || moneda === 'AVAX') {
            decimales = 6;
        } else if (moneda === 'USDT' || moneda === 'USDC') {
            decimales = 2;
        } else if (moneda === 'DOGE' || moneda === 'TRX' || moneda === 'XLM' || moneda === 'ADA') {
            decimales = 4;
        } else if (moneda === 'LTC') {
            decimales = 6;
        }
        montoInput.value = montoActual.toFixed(decimales);
    } else {
        
        montoInput.value = montoActual.toFixed(2);
    }
    
    let precioInfo = document.getElementById('precio-crypto-info');
    if (mostrarPrecioCrypto && precioCrypto !== null && precioCrypto !== undefined) {
        if (!precioInfo) {
            precioInfo = document.createElement('div');
            precioInfo.id = 'precio-crypto-info';
            precioInfo.className = 'precio-crypto-info';
            precioInfo.style.cssText = 'margin-top: 10px; padding: 10px; background: #f0f8ff; border-radius: 4px; border-left: 4px solid #ecddab; font-size: 0.9em;';
            const metodoPagoGroup = document.querySelector('.form-group-inline');
            if (metodoPagoGroup) {
                metodoPagoGroup.parentNode.insertBefore(precioInfo, metodoPagoGroup.nextSibling);
            }
        }
        const montoUSD = parseFloat(document.getElementById('costo_total').textContent) || 0;
        let decimalesInfo = 8;
        if (moneda === 'XRP' || moneda === 'BNB' || moneda === 'LINK' || moneda === 'AVAX' || moneda === 'LTC') {
            decimalesInfo = 6;
        } else if (moneda === 'USDT' || moneda === 'USDC') {
            decimalesInfo = 2;
        } else if (moneda === 'DOGE' || moneda === 'TRX' || moneda === 'XLM' || moneda === 'ADA') {
            decimalesInfo = 4;
        }
        precioInfo.innerHTML = `
            <strong>Precio actual de ${moneda}:</strong> $${precioCrypto.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})} USD<br>
            <strong>Equivalente:</strong> ${montoUSD.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})} USD = ${montoActual.toLocaleString('es-VE', {minimumFractionDigits: decimalesInfo, maximumFractionDigits: decimalesInfo})} ${moneda}
        `;
        precioInfo.style.display = 'block';
    } else if (precioInfo) {
        precioInfo.style.display = 'none';
    } else if (mostrarPrecioCrypto && (precioCrypto === null || precioCrypto === undefined)) {
        if (!precioInfo) {
            precioInfo = document.createElement('div');
            precioInfo.id = 'precio-crypto-info';
            precioInfo.className = 'precio-crypto-info';
            precioInfo.style.cssText = 'margin-top: 10px; padding: 10px; background: #fff3cd; border-radius: 4px; border-left: 4px solid #ffc107; font-size: 0.9em;';
            const metodoPagoGroup = document.querySelector('.form-group-inline');
            if (metodoPagoGroup) {
                metodoPagoGroup.parentNode.insertBefore(precioInfo, metodoPagoGroup.nextSibling);
            }
        }
        precioInfo.innerHTML = `<strong>${moneda}:</strong> Precio no disponible en este momento.`;
        precioInfo.style.display = 'block';
    }
}

function calcularTotal() {
    let totalMateriales = 0;
    document.querySelectorAll('.material-item').forEach(item => {
        const cantidad = parseFloat(item.querySelector('.material-cantidad').value) || 0;
        const precio = parseFloat(item.querySelector('.material-precio').value) || 0;
        totalMateriales += cantidad * precio;
    });

    const costoManoObra = parseFloat(document.getElementById('costo_mano_obra').value) || 0;
    const costoTotal = totalMateriales + costoManoObra;

    document.getElementById('costo_materiales').textContent = totalMateriales.toFixed(2);
    document.getElementById('costo_mano_obra_display').textContent = costoManoObra.toFixed(2);
    document.getElementById('costo_total').textContent = costoTotal.toFixed(2);

    actualizarMoneda();
}

document.getElementById('costo_mano_obra').addEventListener('input', function() {
    calcularTotal();
});

function obtenerMateriales() {
    const materiales = [];
    document.querySelectorAll('.material-item').forEach(item => {
        const nombre = item.querySelector('.material-nombre').value.trim();
        const cantidad = item.querySelector('.material-cantidad').value;
        const precio = item.querySelector('.material-precio').value;
        if (nombre && cantidad && precio) {
            materiales.push(nombre);
        }
    });
    return materiales.join(', ');
}

function enviarFormulario(event) {
    event.preventDefault();
    
    const metodoPago = document.getElementById('metodo_pago').value;
    const costoManoObra = document.getElementById('costo_mano_obra').value;
    const monto = document.getElementById('monto').value;
    
    if (!metodoPago) {
        alert('Por favor, seleccione un método de pago');
        return;
    }
    
    if (!costoManoObra || parseFloat(costoManoObra) < 0) {
        alert('Por favor, ingrese el costo de mano de obra');
        return;
    }
    
    if (!monto || parseFloat(monto) <= 0) {
        alert('El monto total debe ser mayor a 0');
        return;
    }
    
    const materialesArray = [];
    const cantidadesArray = [];
    const preciosArray = [];
    
    document.querySelectorAll('.material-item').forEach(item => {
        const nombre = item.querySelector('.material-nombre').value.trim();
        const cantidadItem = parseFloat(item.querySelector('.material-cantidad').value) || 0;
        const precioItem = parseFloat(item.querySelector('.material-precio').value) || 0;
        
        if (nombre && cantidadItem > 0 && precioItem > 0) {
            materialesArray.push(nombre);
            cantidadesArray.push(cantidadItem);
            preciosArray.push(precioItem);
        }
    });
    
    const materialesJson = JSON.stringify(materialesArray);
    const cantidadesJson = JSON.stringify(cantidadesArray);
    const preciosJson = JSON.stringify(preciosArray);
    
    let totalCantidad = cantidadesArray.reduce((sum, qty) => sum + qty, 0);
    let precioPromedio = materialesArray.length > 0 ? (preciosArray.reduce((sum, price) => sum + price, 0) / materialesArray.length) : 0;
    
    const btnGenerar = event.target.querySelector('button[type="submit"]');
    if (btnGenerar) {
        btnGenerar.disabled = true;
        btnGenerar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';
    }

    const formData = new FormData(event.target);
    formData.append('materiales', materialesJson);
    formData.append('cantidades', cantidadesJson);
    formData.append('precios', preciosJson);
    formData.append('cantidad', totalCantidad.toString()); 
    formData.append('precio_unitario', precioPromedio.toFixed(2));
    formData.append('mano_de_obra', costoManoObra);
    formData.append('costo_total', monto);
    formData.append('metodo_pago', metodoPago);

    fetch('factura/grabaFactura.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        // Verificar el tipo de contenido antes de parsear JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.error('Respuesta no es JSON:', text);
                throw new Error('El servidor no respondió con JSON válido. Respuesta: ' + text.substring(0, 200));
            });
        }
        
        if (!response.ok) {
            return response.json().then(errorData => {
                throw new Error(errorData.message || 'Error en la respuesta del servidor: ' + response.status);
            });
        }
        
        return response.json();
    })
    .then(data => {
        if (data.success) {
            sessionStorage.setItem('factura_generada', 'true');
            sessionStorage.setItem('ultima_factura', data.factura_id);
            document.getElementById('mensaje-exito').style.display = 'block';
            document.getElementById('factura-form').style.display = 'none';
            
        } else if (data.error && data.factura_id) {
            
            sessionStorage.setItem('factura_generada', 'true');
            sessionStorage.setItem('ultima_factura', data.factura_id);
            document.getElementById('mensaje-exito').style.display = 'block';
            document.getElementById('factura-form').style.display = 'none';
            
        } else {
            alert('Error al generar la factura: ' + (data.message || 'Error desconocido'));
            if (btnGenerar) {
                btnGenerar.disabled = false;
                btnGenerar.innerHTML = '<i class="fas fa-file-invoice"></i> Generar Comprobante';
            }
        }
    })
    .catch(error => {
        console.error('Error completo:', error);
        console.error('Error stack:', error.stack);
        
        let mensajeError = 'Error al conectar con el servidor. Por favor, intente nuevamente.';
        if (error.message) {
            mensajeError += '\n\nDetalles: ' + error.message;
        }
        
        alert(mensajeError);
        if (btnGenerar) {
            btnGenerar.disabled = false;
            btnGenerar.innerHTML = '<i class="fas fa-file-invoice"></i> Generar Comprobante';
        }
    });
}
function verFactura() {
    window.open('factura/generaFactura.php?id_factura=' + sessionStorage.getItem('ultima_factura'), '_blank');
}
function eliminarMaterial(btn) {
    btn.closest('.material-item').remove();
    calcularTotal();
}
function agregarMaterial() {
    const container = document.querySelector('.materiales-container');
    const nuevoMaterial = document.querySelector('.material-item').cloneNode(true);
    
    nuevoMaterial.querySelectorAll('input').forEach(input => {
        input.value = '';
    });
    
    container.appendChild(nuevoMaterial);
}

window.onload = function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('solicitud_id')) {
        sessionStorage.removeItem('factura_generada');
        sessionStorage.removeItem('ultima_factura');
        document.getElementById('mensaje-exito').style.display = 'none';
        document.getElementById('factura-form').style.display = 'block';
    } else if (sessionStorage.getItem('factura_generada')) {
        document.getElementById('mensaje-exito').style.display = 'block';
        document.getElementById('factura-form').style.display = 'none';
    }

    const form = document.getElementById('facturaForm');
    if (form) {
        form.addEventListener('submit', enviarFormulario);
    }

    document.querySelectorAll('.material-cantidad, .material-precio').forEach(input => {
        input.addEventListener('input', calcularTotal);
    });
    
    document.getElementById('costo_mano_obra').addEventListener('input', calcularTotal);
    document.getElementById('metodo_pago').addEventListener('change', actualizarMoneda);

    calcularTotal();
};
</script>