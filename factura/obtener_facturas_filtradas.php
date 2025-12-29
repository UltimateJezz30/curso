<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

if (!isset($bd)) {
    require_once('../modelo/conexion.php');
}

$fecha_inicio = isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : null;
$fecha_fin = isset($_POST['fecha_fin']) ? $_POST['fecha_fin'] : null;
$cliente = isset($_POST['cliente']) ? trim($_POST['cliente']) : null;

try {
    $query = "SELECT f.id_factura, f.fecha, f.costo_total as monto, f.medio_de_pago as metodo_pago,
              CONCAT(u.nombres, ' ', u.apellidos) as cliente
              FROM factura f
              JOIN usuario u ON f.documento_identidad = u.documento_identidad
              WHERE 1=1";
    
    $params = array();
    
    if ($fecha_inicio && $fecha_fin) {
        if (substr($fecha_inicio, 0, 10) === substr($fecha_fin, 0, 10)) {
            $query .= " AND DATE(f.fecha) = DATE(?)";
            $params[] = $fecha_inicio;
        } else {
            $query .= " AND f.fecha >= ? AND f.fecha <= ?";
            $params[] = $fecha_inicio;
            $params[] = $fecha_fin;
        }
    } else if ($fecha_inicio) {
        $query .= " AND f.fecha >= ?";
        $params[] = $fecha_inicio;
    } else if ($fecha_fin) {
        $query .= " AND f.fecha <= ?";
        $params[] = $fecha_fin;
    }
    
    if ($cliente) {
        $cliente = strtolower(trim($cliente));
        $query .= " AND (
            LOWER(CONCAT(u.nombres, ' ', u.apellidos)) LIKE ?
            OR LOWER(CONCAT(u.apellidos, ' ', u.nombres)) LIKE ?
            OR LOWER(u.nombres) LIKE ?
            OR LOWER(u.apellidos) LIKE ?
        )";
        $termino = "%$cliente%";
        $params[] = $termino;
        $params[] = $termino;
        $params[] = $termino;
        $params[] = $termino;
    }
    
    $query .= " ORDER BY f.fecha DESC";
    
    $stmt = $bd->prepare($query);
    $stmt->execute($params);
    $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($facturas as &$factura) {
        $factura['monto'] = number_format((float)$factura['monto'], 2, ',', '.') . ' Bs.';
        $factura['metodo_pago'] = ucfirst(str_replace('_', ' ', $factura['metodo_pago']));
    }
    
    echo json_encode($facturas);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>