<?php
session_start();
require_once('modelo/conexion.php');

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Verificar que se recibieron los datos necesarios
if (!isset($_POST['codigo_factura']) || !isset($_POST['metodo_pago']) || !isset($_POST['monto_total'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit();
}

try {
    // Iniciar transacción
    $bd->beginTransaction();

    // Actualizar la factura
    $query = "UPDATE factura SET 
              medio_de_pago = ?,
              costo_total = ?
              WHERE id_factura = ?";
    
    $stmt = $bd->prepare($query);
    $result = $stmt->execute([
        $_POST['metodo_pago'],
        $_POST['monto_total'],
        $_POST['codigo_factura']
    ]);

    if ($result) {
        $bd->commit();
        echo json_encode(['success' => true, 'message' => 'Factura actualizada correctamente']);
    } else {
        throw new Exception('Error al actualizar la factura');
    }

} catch (Exception $e) {
    $bd->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 