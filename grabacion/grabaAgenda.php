<?php
session_start();
require_once "../modelo/conexion.php";

if (!isset($_SESSION['user_email'])) {
    header("Location: ../dashboard/login.php?redirect=agenda.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_agenda = $_POST['id_agenda'];
    $documento_identidad = $_POST['documento_identidad'];
    $fecha_hora = $_POST['fecha_hora']; // Formato YYYY-MM-DDTHH:MM
    $descripcion = trim($_POST['descripcion']);
    $estatus = $_POST['estatus'];

    if (empty($documento_identidad) || empty($fecha_hora) || empty($descripcion)) {
        echo "Todos los campos son obligatorios.";
        exit();
    }

    $fecha = date('Y-m-d', strtotime($fecha_hora));
    $hora = date('H:i:s', strtotime($fecha_hora));

    try {
        $query = "INSERT INTO agenda (id_agenda, documento_identidad, fecha, descripcion, estatus, hora) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $bd->prepare($query);
        $stmt->execute([$id_agenda, $documento_identidad, $fecha, $descripcion, $estatus, $hora]);

        header("Location: ../dashboard/agenda.php?success=1");
        exit();
    } catch (PDOException $e) {
        echo "Error al guardar la agenda: " . $e->getMessage();
    }
} else {
    echo "Acceso no autorizado.";
}
?>