<?php
session_start();
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 1);

error_log("Iniciando actualización de estado de solicitud");

if (!isset($_SESSION['user_email'])) {
    error_log("No hay sesión activa");
    echo json_encode(['success' => false, 'message' => 'No hay sesión activa']);
    exit;
}

try {
    if (!isset($bd)) {
        error_log("Intentando conectar a la base de datos");
        require_once('../modelo/conexion.php');
        if (!isset($bd)) {
            throw new Exception("No se pudo establecer la conexión con la base de datos");
        }
    }
} catch (Exception $e) {
    error_log("Error de conexión: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
    exit;
}

if (!isset($_POST['id_solicitud']) || !isset($_POST['estatus'])) {
    error_log("Datos incompletos en la solicitud");
    error_log("POST recibido: " . print_r($_POST, true));
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$id_solicitud = $_POST['id_solicitud'];
$nuevo_estatus = $_POST['estatus'];

error_log("Procesando solicitud - ID: $id_solicitud, Nuevo estado: $nuevo_estatus");

$estatus_validos = ['Pendiente', 'Confirmada', 'Cancelada', 'Completada'];
if (!in_array($nuevo_estatus, $estatus_validos)) {
    error_log("Estado no válido: $nuevo_estatus");
    echo json_encode(['success' => false, 'message' => 'Estado no válido']);
    exit;
}

try {
    $query = "UPDATE solicitud SET estatus = ? WHERE id_solicitud = ?";
    $stmt = $bd->prepare($query);
    
    error_log("Ejecutando consulta: $query");
    error_log("Parámetros: " . print_r([$nuevo_estatus, $id_solicitud], true));
    
    if ($stmt->execute([$nuevo_estatus, $id_solicitud])) {
        if ($stmt->rowCount() > 0) {
            error_log("Actualización exitosa");
            echo json_encode([
                'success' => true, 
                'message' => 'Estado actualizado correctamente',
                'data' => [
                    'id_solicitud' => $id_solicitud,
                    'nuevo_estatus' => $nuevo_estatus
                ]
            ]);
        } else {
            error_log("No se encontró la solicitud con ID: $id_solicitud");
            echo json_encode([
                'success' => false,
                'message' => 'No se encontró la solicitud especificada'
            ]);
        }
    } else {
        $errorInfo = $stmt->errorInfo();
        error_log("Error en la ejecución: " . print_r($errorInfo, true));
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar: ' . $errorInfo[2]
        ]);
    }
} catch (PDOException $e) {
    error_log("Error de PDO: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error en la base de datos: ' . $e->getMessage()
    ]);
}