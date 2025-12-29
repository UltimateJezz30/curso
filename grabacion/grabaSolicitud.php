<?php
session_start();
require_once "../modelo/conexion.php";

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_solicitud = $_POST['id_solicitud'];
    $documento_identidad = $_POST['documento_identidad'];
    $fecha_recibida = $_POST['fecha'];
    $descripcion = $_POST['descripcion'];
    $direccion_obra = $_POST['direccion_obra'];

    $fecha_hora_partes = explode(' ', $fecha_recibida);
    if (count($fecha_hora_partes) !== 2) {
        echo json_encode(['success' => false, 'message' => 'Formato de fecha y hora inválido']);
        exit();
    }

    $fecha_partes = explode('/', $fecha_hora_partes[0]);
    if (count($fecha_partes) !== 3) {
        echo json_encode(['success' => false, 'message' => 'Formato de fecha inválido']);
        exit();
    }

    $fecha = $fecha_partes[2] . '-' . $fecha_partes[1] . '-' . $fecha_partes[0] . ' ' . $fecha_hora_partes[1] . ':00';

    if (empty($documento_identidad) || empty($fecha) || empty($descripcion) || empty($id_solicitud) || empty($direccion_obra)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
        exit();
    }

    try {
        $query = "INSERT INTO solicitud (id_solicitud, fecha, documento_identidad, descripcion, direccion_obra, estatus) VALUES (?, ?, ?, ?, ?, 'Pendiente')";
        $stmt = $bd->prepare($query);

        $resultado = $stmt->execute([$id_solicitud, $fecha, $documento_identidad, $descripcion, $direccion_obra]);

        if ($resultado) {
            echo json_encode(['success' => true, 'message' => 'Solicitud registrada con éxito']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al registrar la solicitud']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>