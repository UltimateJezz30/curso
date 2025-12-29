 <?php
session_start();
require_once('modelo/conexion.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Método no permitido']);
    exit;
}

function generarCodigoFactura($bd) {
    try {
        $stmt = $bd->query("SELECT id_factura FROM factura WHERE id_factura LIKE 'EACbill%' ORDER BY CAST(SUBSTRING(id_factura, 8) AS UNSIGNED) DESC LIMIT 1");
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$resultado) {
            return 'EACbill001';
        }
        
        $ultimo_id = $resultado['id_factura'];
        $ultimo_numero = intval(substr($ultimo_id, 7));
        $nuevo_numero = $ultimo_numero + 1;
        return 'EACbill' . str_pad($nuevo_numero, 3, '0', STR_PAD_LEFT);
    } catch (PDOException $e) {
        throw new Exception('Error al generar el código de factura');
    }
}

$documento_identidad = isset($_POST['documento_identidad']) ? $_POST['documento_identidad'] : '';
$id_servicio = isset($_POST['id_servicio']) ? $_POST['id_servicio'] : '';
$id_solicitud = isset($_POST['id_solicitud']) ? $_POST['id_solicitud'] : '';
$medio_de_pago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : null;
$costo_total = isset($_POST['costo_total']) ? floatval($_POST['costo_total']) : 0.00;
$materiales = isset($_POST['materiales']) ? $_POST['materiales'] : null;
$cantidad = isset($_POST['cantidad']) ? floatval($_POST['cantidad']) : 0;
$precio_unitario = isset($_POST['precio_unitario']) ? floatval($_POST['precio_unitario']) : 0.00;
$mano_de_obra = isset($_POST['mano_de_obra']) ? floatval($_POST['mano_de_obra']) : 0.00;

$id_tasa = 'BCVdolar1'; 
if ($medio_de_pago === 'eur') {
    $id_tasa = 'BCVeuro1';
}

try {
    // Generar el nuevo código de factura
    $id_factura = generarCodigoFactura($bd);
    
    // Verificar si el id_factura específico ya existe
    $check_stmt = $bd->prepare("SELECT id_factura FROM factura WHERE id_factura = ?");
    $check_stmt->execute([$id_factura]);
    
    if ($check_stmt->rowCount() > 0) {
        echo json_encode([
            'error' => true,
            'message' => 'Error: El número de factura ya existe'
        ]);
        exit;
    }

    // Si no existe, procedemos a insertar la nueva factura
    $query = "INSERT INTO factura (documento_identidad, id_factura, id_servicio, id_tasa, id_solicitud, 
              medio_de_pago, costo_total, fecha, materiales, cantidad, precio_unitario, mano_de_obra) 
              VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)";
    
    $stmt = $bd->prepare($query);
    
    $result = $stmt->execute([
        $documento_identidad,
        $id_factura,
        $id_servicio,
        $id_tasa,
        $id_solicitud,
        $medio_de_pago,
        $costo_total,
        $materiales,
        $cantidad,
        $precio_unitario,
        $mano_de_obra
    ]);

    if ($result) {
        $lastInsertId = $bd->lastInsertId();
        $query_update = "UPDATE solicitud SET estatus = 'Facturado' WHERE id_solicitud = ?";
        $stmt_update = $bd->prepare($query_update);
        $stmt_update->execute([$id_solicitud]);

        echo json_encode([
            'success' => true,
            'message' => 'Factura guardada exitosamente',
            'factura_id' => $id_factura
        ]);
    } else {
        throw new Exception('Error al guardar la factura');
    }
} catch (PDOException $e) {
    echo json_encode([
        'error' => true,
        'message' => 'Error en la base de datos: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
