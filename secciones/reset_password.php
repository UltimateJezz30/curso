<?php
session_start();
header('Content-Type: application/json');

// Verificar si hay una sesión activa
if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'No hay sesión activa']);
    exit;
}

// Verificar la conexión a la base de datos
if (!isset($bd)) {
    require_once('modelo/conexion.php');
}

// Verificar que se recibieron los datos necesarios
if (!isset($_POST['documento_identidad']) || !isset($_POST['nueva_clave'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$documento_identidad = $_POST['documento_identidad'];
$nueva_clave = password_hash($_POST['nueva_clave'], PASSWORD_DEFAULT);

try {
    // Actualizar la contraseña
    $query = "UPDATE usuario SET clave = ? WHERE documento_identidad = ? AND id_rol = 2";
    $stmt = $bd->prepare($query);
    
    if ($stmt->execute([$nueva_clave, $documento_identidad])) {
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Contraseña actualizada correctamente'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No se encontró el trabajador especificado'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar la contraseña'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error en la base de datos: ' . $e->getMessage()
    ]);
} 