<?php
session_start();
require_once('../modelo/conexion.php');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['error' => true, 'message' => 'No autorizado']);
    exit();
}

$fecha_inicial = $_GET['fecha_inicial'] ?? null;
$fecha_final = $_GET['fecha_final'] ?? null;

if (!$fecha_inicial || !$fecha_final) {
    echo json_encode(['error' => true, 'message' => 'Fechas no proporcionadas']);
    exit();
}

try {
    $query = "SELECT f.*, u.nombres, u.apellidos 
             FROM factura f 
             INNER JOIN usuario u ON f.documento_identidad = u.documento_identidad 
             WHERE DATE(f.fecha) BETWEEN :fecha_inicial AND :fecha_final 
             ORDER BY f.fecha DESC";
    
    $stmt = $bd->prepare($query);
    $stmt->execute([
        ':fecha_inicial' => $fecha_inicial,
        ':fecha_final' => $fecha_final
    ]);
    
    $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $resultados = [];
    $total_subtotal = 0;
    $total_iva = 0;
    $total_facturas = 0;
    
    foreach ($facturas as $factura) {
        $subtotal = $factura['costo_total'] / 1.16;
        $iva = $factura['costo_total'] - $subtotal;
        
        $resultados[] = [
            'codigo_factura' => $factura['id_factura'],
            'fecha_emision' => date('d/m/Y', strtotime($factura['fecha'])),
            'cliente' => $factura['nombres'] . ' ' . $factura['apellidos'],
            'metodo_pago' => $factura['medio_de_pago'],
            'monto_total' => $factura['costo_total'],
            'subtotal' => $subtotal,
            'iva' => $iva
        ];
        
        $total_subtotal += $subtotal;
        $total_iva += $iva;
        $total_facturas += $factura['costo_total'];
    }
    
    echo json_encode([
        'success' => true,
        'facturas' => $resultados,
        'totales' => [
            'subtotal' => $total_subtotal,
            'iva' => $total_iva,
            'total' => $total_facturas
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => true, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?> 