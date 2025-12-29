<?php
header('Content-Type: application/json');

if (!isset($_SESSION)) {
    session_start();
}

if (!isset($bd)) {
    require_once('../modelo/conexion.php');
}

$response = array('success' => false, 'message' => '');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_servicio']) && isset($_POST['nuevo_estatus'])) {
        $id_servicio = $_POST['id_servicio'];
        $nuevo_estatus = $_POST['nuevo_estatus'];
        
        // Validar el estatus
        if (!in_array($nuevo_estatus, ['Activo', 'Inactivo'])) {
            throw new Exception('Estado no válido');
        }

        // Actualizar el estado del servicio
        $query = "UPDATE servicios SET estatus = ? WHERE id_servicio = ?";
        $stmt = $bd->prepare($query);
        
        if ($stmt->execute([$nuevo_estatus, $id_servicio])) {
            $response['success'] = true;
            $response['message'] = 'Estado actualizado correctamente';
        } else {
            throw new Exception('Error al actualizar el estado en la base de datos');
        }
    } else {
        throw new Exception('Datos incompletos o método no válido');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit();
?> 